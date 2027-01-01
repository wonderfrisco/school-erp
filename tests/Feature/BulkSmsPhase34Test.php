<?php

namespace Tests\Feature;

use App\Jobs\SendSmsCampaignChunkJob;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SmsCampaign;
use App\Models\SmsCampaignRecipient;
use App\Models\SmsOptOut;
use App\Models\SmsSavedAudience;
use App\Models\Student;
use App\Models\User;
use App\Services\SmsService;
use App\Services\SmsWriterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Bulk SMS phases 3 and 4: delivery reports, resend, balance, do-not-text
 * list, approval, scheduling and cancel, saved audiences, WhatsApp-first
 * channel and AI writing help.
 */
class BulkSmsPhase34Test extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private SchoolClass $f1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true, 'name' => 'Labone SHS', 'sms_gateway' => 'arkesel', 'sms_api_key' => 'k']);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'phone' => '0244000999']);
        $this->admin->assignRole('school_admin');
        $this->f1 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '1 Sci A', 'level_number' => 1, 'is_active' => true]);
        config(['app.url' => 'https://skuul.test']);
    }

    /** Arkesel fake: sends succeed with an id per number; balance and reports as given. */
    private function fakeArkesel(int $balance = 100000, array $reports = []): void
    {
        Http::swap(new Factory);
        Http::fake([
            'sms.arkesel.com/api/v2/sms/send' => fn (HttpRequest $r) => Http::response(['status' => 'success',
                'data' => array_map(fn ($n) => ['recipient' => ltrim($n, '+'), 'id' => 'msg-'.substr($n, -4)], $r['recipients'])]),
            'sms.arkesel.com/api/v2/clients/balance-details' => Http::response(['status' => 'success', 'data' => ['sms_balance' => $balance, 'main_balance' => 'GHS 20.00']]),
            'sms.arkesel.com/api/v2/sms/message-reports' => Http::response(['status' => 'success', 'data' => $reports]),
        ]);
    }

    private function parent(string $name, string $phone): Student
    {
        $s = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'admission_status' => 'admitted',
            'full_name' => $name, 'class_id' => $this->f1->id, 'contact' => null]);
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'name' => "Parent of $name",
            'phone_number' => $phone, 'relationship' => 'father', 'priority' => 'primary']);

        return $s;
    }

    private function send(User $as, array $extra = [], string $message = 'PTA meeting on Saturday.')
    {
        return $this->actingAs($as)->postJson(route('admin.communication.sms.campaigns.store'),
            ['audience' => ['group' => 'parents'], 'message' => $message] + $extra);
    }

    /** Someone who may send SMS but is not an approver (a school can grant send_sms to other roles). */
    private function clerk(): User
    {
        $u = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $u->assignRole('assistant_headmaster');
        $u->givePermissionTo('send_sms');

        return $u;
    }

    public function test_delivery_reports_arrive_by_callback_and_by_the_sync_command(): void
    {
        $this->parent('Kofi', '0244111111');
        $this->parent('Yaw', '0244222222');
        $this->parent('Esi', '0244333333');
        $this->fakeArkesel(reports: ['msg-2222' => ['senderID' => 'SCHOOL', 'message_status' => 'NOT_DELIVERED'], 'msg-3333' => ['status' => 'SUBMITTED']]);

        $this->send($this->admin)->assertOk();
        $campaign = SmsCampaign::firstOrFail();
        $this->assertSame(['msg-1111', 'msg-2222', 'msg-3333'], $campaign->recipients()->orderBy('phone')->pluck('provider_id')->all());
        $token = $this->school->fresh()->getSetting('sms_webhook_token');
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/sms/send')
            && str_ends_with((string) $r['callback_url'], '/webhooks/sms/arkesel/'.$token));

        // Arkesel calls back for Kofi; a wrong token is refused.
        $this->get('/webhooks/sms/arkesel/'.$token.'?sms_id=msg-1111&status=DELIVERED')->assertOk();
        $this->get('/webhooks/sms/arkesel/'.str_repeat('x', 40).'?sms_id=msg-2222&status=DELIVERED')->assertNotFound();
        $this->assertSame([1, 0], [$campaign->fresh()->delivered_count, $campaign->fresh()->undelivered_count]);

        // The scheduled check picks up the rest (only messages over two minutes old).
        SmsCampaignRecipient::query()->update(['sent_at' => now()->subMinutes(5)]);
        $this->artisan('sms:sync-delivery')->assertSuccessful();
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'message-reports') && $r['msg_ids'] === ['msg-2222', 'msg-3333']);
        $campaign->refresh();
        $this->assertSame([1, 1, 1, 50], [$campaign->delivered_count, $campaign->undelivered_count, $campaign->awaitingReportCount(), $campaign->deliveredPercent()]);

        $this->actingAs($this->admin)->get(route('admin.communication.sms.campaigns.show', [$campaign, 'status' => 'undelivered']))
            ->assertOk()->assertSee('Delivered to phones')->assertSee('Parent of Yaw')->assertDontSee('Parent of Kofi')
            ->assertSee('Resend to 1 not reached');
        $this->getJson(route('admin.communication.sms.campaigns.status', $campaign))->assertJson(['delivered' => 1, 'undelivered' => 1, 'awaiting' => 1]);
    }

    public function test_resend_goes_only_to_failed_and_undelivered_and_skips_opt_outs(): void
    {
        $this->parent('Kofi', '0244111111');
        $this->parent('Yaw', '0244222222');
        $this->parent('Esi', '0244333333');
        $this->fakeArkesel();
        $this->send($this->admin, message: 'Hi {first_name}')->assertOk();
        $campaign = SmsCampaign::firstOrFail();
        $campaign->recipients()->where('phone', '+233244222222')->update(['status' => 'failed']);
        $campaign->recipients()->where('phone', '+233244333333')->update(['delivery_status' => 'EXPIRED']);
        $campaign->recipients()->where('phone', '+233244111111')->update(['delivery_status' => 'NOT_DELIVERED']);
        SmsOptOut::create(['school_id' => $this->school->id, 'phone' => '+233244111111']);

        $this->actingAs($this->admin)->post(route('admin.communication.sms.campaigns.resend', $campaign))->assertRedirect();

        $retry = SmsCampaign::whereNotNull('parent_campaign_id')->firstOrFail();
        $this->assertSame($campaign->id, $retry->parent_campaign_id);
        $this->assertSame(['Hi Esi' => 'sent', 'Hi Yaw' => 'sent'], $retry->recipients()->orderBy('message')->pluck('status', 'message')->all());
        $this->assertStringStartsWith('Resend: ', $retry->audience_label);
    }

    public function test_balance_is_shown_and_a_send_it_cannot_cover_is_blocked(): void
    {
        $this->parent('Kofi', '0244111111');
        $this->parent('Yaw', '0244222222');
        $this->fakeArkesel(balance: 1);

        $this->actingAs($this->admin)->postJson(route('admin.communication.sms.preview'), ['audience' => ['group' => 'parents'], 'message' => 'Hi'])
            ->assertJson(['credits' => 2, 'balance' => ['credits' => 1]]);
        $this->send($this->admin)->assertStatus(422)->assertJsonFragment(['message' => 'Not enough SMS credits: this needs 2 and the account has 1. Top up with your SMS provider, or send to fewer people.']);
        $this->assertSame(0, SmsCampaign::count());
    }

    public function test_do_not_text_list_is_skipped_in_every_audience(): void
    {
        $this->parent('Kofi', '0244111111');
        $this->parent('Yaw', '0244222222');
        $this->fakeArkesel();

        $this->actingAs($this->admin)->post(route('admin.communication.sms.opt-outs.store'), ['phones' => "0244 111 111\nnonsense", 'reason' => 'Asked to stop'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame('+233244111111', SmsOptOut::value('phone'));

        $preview = $this->actingAs($this->admin)->postJson(route('admin.communication.sms.preview'), ['audience' => ['group' => 'parents'], 'message' => 'Hi'])->json();
        $this->assertSame([1, 'On the do-not-text list'], [$preview['count'], $preview['skipped'][0]['reason']]);
        $custom = $this->actingAs($this->admin)->postJson(route('admin.communication.sms.preview'), ['audience' => ['group' => 'custom', 'phones' => '0244111111, 0244555555'], 'message' => 'Hi'])->json();
        $this->assertSame(1, $custom['count']);

        $this->actingAs($this->admin)->get(route('admin.communication.sms.opt-outs'))->assertOk()->assertSee('+233244111111')->assertSee('Asked to stop');
        $this->actingAs($this->admin)->delete(route('admin.communication.sms.opt-outs.destroy', SmsOptOut::first()))->assertRedirect();
        $this->assertSame(0, SmsOptOut::count());
    }

    public function test_big_sends_by_non_approvers_wait_for_approval(): void
    {
        $this->parent('Kofi', '0244111111');
        $this->parent('Yaw', '0244222222');
        $this->fakeArkesel();
        $this->school->setSetting('sms_approval_threshold', '2');
        $clerk = $this->clerk();

        $this->actingAs($clerk)->postJson(route('admin.communication.sms.preview'), ['audience' => ['group' => 'parents'], 'message' => 'Hi'])
            ->assertJson(['needs_approval' => true]);
        $this->send($clerk)->assertOk();
        $campaign = SmsCampaign::firstOrFail();
        $this->assertSame(['pending_approval', 0], [$campaign->status, $campaign->sent_count]);
        Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), '/sms/send'));

        $this->actingAs($clerk)->get(route('admin.communication.sms.campaigns.show', $campaign))->assertOk()
            ->assertSee('Waiting for approval')->assertDontSee('Approve and send');
        $this->actingAs($clerk)->post(route('admin.communication.sms.campaigns.approve', $campaign))->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.communication.sms.campaigns.show', $campaign))->assertSee('Approve and send');
        $this->actingAs($this->admin)->post(route('admin.communication.sms.campaigns.approve', $campaign))->assertRedirect();
        $campaign->refresh();
        $this->assertSame(['completed', 2, $this->admin->id], [$campaign->status, $campaign->sent_count, $campaign->approved_by]);

        // Under the limit, or sent by an approver: no approval needed.
        $this->send($this->admin)->assertOk();
        $this->assertSame('completed', SmsCampaign::latest('id')->first()->status);
    }

    public function test_a_rejected_broadcast_sends_nothing(): void
    {
        $this->parent('Kofi', '0244111111');
        $this->fakeArkesel();
        $this->school->setSetting('sms_approval_threshold', '1');
        $this->send($this->clerk())->assertOk();
        $campaign = SmsCampaign::firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.communication.sms.campaigns.reject', $campaign), ['note' => 'Wrong date'])->assertRedirect();
        $campaign->refresh();
        $this->assertSame(['rejected', 'Wrong date', 0], [$campaign->status, $campaign->review_note, $campaign->pendingCount()]);
        $this->assertSame(['cancelled'], $campaign->recipients()->pluck('status')->all());
        Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), '/sms/send'));
    }

    public function test_scheduled_broadcast_waits_and_can_be_cancelled(): void
    {
        $this->parent('Kofi', '0244111111');
        $this->parent('Yaw', '0244222222');
        $this->fakeArkesel();
        Queue::fake();
        $when = now()->addDay()->setTime(7, 30);

        $this->send($this->admin, ['scheduled_for' => $when->format('Y-m-d\TH:i')])->assertOk();
        $campaign = SmsCampaign::firstOrFail();
        $this->assertSame('scheduled', $campaign->status);
        $this->assertTrue($campaign->scheduled_for->equalTo($when));
        Queue::assertPushed(SendSmsCampaignChunkJob::class, fn ($job) => $job->delay !== null);
        $this->send($this->admin, ['scheduled_for' => now()->subHour()->format('Y-m-d\TH:i')])->assertStatus(422);

        $this->actingAs($this->admin)->get(route('admin.communication.sms.campaigns.show', $campaign))->assertSee('Scheduled to start sending')->assertSee('Cancel broadcast');
        $this->actingAs($this->admin)->post(route('admin.communication.sms.campaigns.cancel', $campaign))->assertRedirect()->assertSessionHas('success');
        $campaign->refresh();
        $this->assertSame(['cancelled', 100, 0], [$campaign->status, $campaign->progressPercent(), $campaign->pendingCount()]);

        // When the delayed job finally runs, it sends nothing.
        (new SendSmsCampaignChunkJob($campaign->id, $campaign->recipients()->pluck('id')->all()))
            ->handle(app(SmsService::class), app(\App\Services\WhatsAppService::class));
        Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), '/sms/send'));
        $this->assertSame(['cancelled', 'cancelled'], $campaign->recipients()->pluck('status')->all());
    }

    public function test_saved_audiences_can_be_saved_listed_and_deleted(): void
    {
        $this->fakeArkesel();
        $audience = ['group' => 'parents', 'levels' => [1], 'residence' => 'Boarding', 'primary_only' => true];
        $id = $this->actingAs($this->admin)->postJson(route('admin.communication.sms.audiences.store'), ['name' => 'Form 1 boarders', 'audience' => $audience])
            ->assertOk()->json('id');
        // Saving the same name again updates it.
        $this->actingAs($this->admin)->postJson(route('admin.communication.sms.audiences.store'), ['name' => 'Form 1 boarders', 'audience' => ['group' => 'staff']])->assertOk();
        $this->assertSame(1, SmsSavedAudience::count());
        $this->assertSame('staff', SmsSavedAudience::first()->audience['group']);

        $this->actingAs($this->admin)->get(route('admin.communication.index'))->assertOk()->assertSee('Form 1 boarders')->assertSee('Saved audiences');
        $this->actingAs($this->admin)->deleteJson(route('admin.communication.sms.audiences.destroy', $id))->assertOk();
        $this->assertSame(0, SmsSavedAudience::count());
    }

    public function test_whatsapp_first_falls_back_to_sms(): void
    {
        $this->parent('Kofi', '0244111111');
        $this->parent('Yaw', '0244222222');
        foreach (['whatsapp_enabled' => 'true', 'whatsapp_phone_number_id' => '123', 'whatsapp_access_token' => 'tok', 'whatsapp_broadcast_template' => 'school_notice'] as $k => $v) {
            $this->school->setSetting($k, $v);
        }
        Http::swap(new Factory);
        Http::fake([
            // WhatsApp refuses Yaw's number outright; Kofi's is accepted.
            'graph.facebook.com/*' => fn (HttpRequest $r) => $r['to'] === '+233244222222'
                ? Http::response(['error' => ['message' => 'bad']], 400)
                : Http::response(['messages' => [['id' => 'wamid.KOFI']]]),
            'sms.arkesel.com/api/v2/sms/send' => fn (HttpRequest $r) => Http::response(['status' => 'success',
                'data' => array_map(fn ($n) => ['recipient' => ltrim($n, '+'), 'id' => 'msg-'.substr($n, -4)], $r['recipients'])]),
            'sms.arkesel.com/*' => Http::response(['status' => 'success', 'data' => ['sms_balance' => 1000]]),
        ]);

        $this->actingAs($this->admin)->get(route('admin.communication.index'))->assertSee('WhatsApp first, SMS if not on WhatsApp');
        $this->send($this->admin, ['channel' => 'whatsapp_sms'])->assertOk();
        $campaign = SmsCampaign::firstOrFail();
        $this->assertSame([2, 1, 'completed'], [$campaign->sent_count, $campaign->whatsapp_count, $campaign->status]);
        $this->assertSame(['+233244111111' => 'whatsapp', '+233244222222' => 'sms'], $campaign->recipients()->orderBy('phone')->pluck('channel', 'phone')->all());
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/sms/send') && $r['recipients'] === ['+233244222222']);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'graph.facebook.com') && $r['template']['components'][0]['parameters'][0]['text'] === 'PTA meeting on Saturday.');

        // Later Meta reports Kofi's WhatsApp failed (e.g. not on WhatsApp): he gets the SMS.
        $token = app(SmsService::class)->webhookToken($this->school->fresh());
        $this->get("/webhooks/sms/whatsapp/{$token}?hub_mode=subscribe&hub_verify_token={$token}&hub_challenge=42")->assertOk()->assertSee('42');
        $this->get("/webhooks/sms/whatsapp/{$token}?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=42")->assertForbidden();
        $this->postJson("/webhooks/sms/whatsapp/{$token}", ['entry' => [['changes' => [['value' => ['statuses' => [['id' => 'wamid.KOFI', 'status' => 'failed']]]]]]]])->assertOk();

        $campaign->refresh();
        $this->assertSame([2, 0, 'completed'], [$campaign->sent_count, $campaign->whatsapp_count, $campaign->status]);
        $kofi = $campaign->recipients()->where('phone', '+233244111111')->first();
        $this->assertSame(['sent', 'sms', 'msg-1111'], [$kofi->status, $kofi->channel, $kofi->provider_id]);
        // WhatsApp sends are logged (the model used to point at a table that doesn't exist).
        $this->assertSame(2, \App\Models\WhatsAppLog::count());
    }

    public function test_ai_writing_help_rewrites_and_keeps_placeholders(): void
    {
        $this->fakeArkesel();
        // Hidden without a key.
        config(['services.anthropic.key' => null]);
        $this->actingAs($this->admin)->get(route('admin.communication.index'))->assertDontSee('Shorten to one SMS');
        $this->actingAs($this->admin)->postJson(route('admin.communication.sms.ai'), ['message' => 'Hi {first_name}', 'action' => 'shorten'])
            ->assertStatus(422)->assertJson(['message' => 'AI writing help is not set up for this school.']);

        config(['services.anthropic.key' => 'test-key']);
        $fake = new class extends SmsWriterService {
            public array $replies = [];
            public array $prompts = [];

            protected function callModel(string $system, string $prompt): array
            {
                $this->prompts[] = $prompt;

                return array_shift($this->replies) ?? [];
            }
        };
        $this->app->instance(SmsWriterService::class, $fake);
        $this->actingAs($this->admin)->get(route('admin.communication.index'))->assertSee('Shorten to one SMS')->assertSee('Dagbani');

        $fake->replies = [['text' => 'Mema wo akye {first_name}', 'note' => 'Have a Twi speaker check it.']];
        $this->actingAs($this->admin)->postJson(route('admin.communication.sms.ai'), ['message' => 'Good morning {first_name}', 'action' => 'translate', 'language' => 'twi'])
            ->assertOk()->assertJson(['text' => 'Mema wo akye {first_name}', 'note' => 'Have a Twi speaker check it.']);
        $this->assertStringContainsString('Twi (Asante)', $fake->prompts[0]);
        $this->assertStringContainsString('<draft>', $fake->prompts[0]);

        // A suggestion that loses a placeholder is retried once, then refused.
        $fake->replies = [['text' => 'Hi Kofi', 'note' => ''], ['text' => 'Hello', 'note' => '']];
        $this->actingAs($this->admin)->postJson(route('admin.communication.sms.ai'), ['message' => 'Hi {first_name}', 'action' => 'friendly'])
            ->assertStatus(422)->assertJsonFragment(['message' => 'The AI suggestion changed the {placeholders}, so it was not used. Try again, or edit by hand.']);

        $this->actingAs($this->admin)->postJson(route('admin.communication.sms.ai'), ['message' => 'Hi', 'action' => 'translate'])->assertStatus(422); // language required
    }
}
