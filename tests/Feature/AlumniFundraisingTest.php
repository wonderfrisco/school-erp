<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\AlumniDonation;
use App\Models\AlumniProject;
use App\Models\School;
use App\Models\User;
use App\Services\AlumniDonationService;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeSmsService;
use Tests\TestCase;

/** Alumni Phase 4: fundraising projects and donations. */
class AlumniFundraisingTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'sk_test_give';

    protected School $school;
    protected User $admin;
    protected User $teacher;
    protected FakeSmsService $sms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);

        $this->sms = new FakeSmsService();
        $this->app->instance(SmsService::class, $this->sms);

        $this->school = School::factory()->create(['is_active' => true, 'slug' => 'test-shs', 'email' => 'office@test-shs.edu.gh']);
        $this->school->setSetting('paystack_secret_key', self::SECRET);

        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
        $this->teacher = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->teacher->assignRole('class_teacher');
    }

    private function alumnus(array $attrs = []): Alumni
    {
        static $n = 0;
        $n++;

        return Alumni::create(array_merge([
            'school_id'       => $this->school->id,
            'full_name'       => "Person {$n}",
            'index_number'    => "IDX{$n}",
            'graduation_year' => '2020',
            'phone_number'    => '02440000'.str_pad((string) $n, 2, '0', STR_PAD_LEFT),
            'status'          => 'active',
        ], $attrs));
    }

    private function project(array $attrs = []): AlumniProject
    {
        return AlumniProject::create(array_merge([
            'school_id'     => $this->school->id,
            'title'         => 'New ICT lab',
            'target_amount' => 1000,
            'status'        => 'active',
        ], $attrs));
    }

    private function loginAs(Alumni $alumni): void
    {
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => $alumni->index_number]);
        $this->post(route('alumni.verify.post', 'test-shs'), ['code' => $this->sms->lastCode()]);
        $this->assertAuthenticated('alumni_portal');
    }

    private function gift(AlumniProject $project, ?Alumni $alumni, float $amount, bool $anonymous = false): AlumniDonation
    {
        return app(AlumniDonationService::class)->recordOffline($project, $alumni, $alumni ? null : 'Kofi Ventures Ltd', null, $amount, 'cash', $anonymous, null, $this->admin);
    }

    // ── Admin ────────────────────────────────────────────────────

    public function test_fundraising_pages_show_progress_pace_givers_and_search(): void
    {
        $this->actingAs($this->admin);
        $project = $this->project(['ends_on' => now()->addDays(9)->toDateString()]);
        $big = $this->alumnus(['full_name' => 'Generous Giver']);
        $this->gift($project, $big, 300);
        $this->gift($project, null, 100);

        $this->get(route('admin.alumni.fundraising.index'))->assertOk()
            ->assertSee('Top alumni givers')->assertSee('Generous Giver')->assertSee('40%', false);
        $this->get(route('admin.alumni.fundraising.show', $project))->assertOk()
            ->assertSee('Largest gifts')->assertSee('10 days left')->assertSee('a day')->assertSee('Copy portal link');
        $this->get(route('admin.alumni.fundraising.show', [$project, 'q' => 'Kofi Ventures']))->assertOk()
            ->assertSee('1 gift match');
        $this->get(route('admin.alumni.fundraising.edit', $project))->assertOk()->assertSee('How alumni will see it');
    }

    public function test_admin_pages_render_and_project_is_created(): void
    {
        $this->actingAs($this->admin);
        $this->get(route('admin.alumni.fundraising.index'))->assertOk()->assertSee('No projects yet');
        $this->get(route('admin.alumni.fundraising.create'))->assertOk();

        $this->post(route('admin.alumni.fundraising.store'), [
            'title' => 'Dormitory renovation', 'target_amount' => 50000, 'status' => 'active', 'show_donor_wall' => 1,
            'starts_on' => '2026-12-01', 'ends_on' => '2026-11-01',
        ])->assertSessionHasErrors('ends_on');

        $this->post(route('admin.alumni.fundraising.store'), [
            'title' => 'Dormitory renovation', 'target_amount' => 50000, 'status' => 'active', 'show_donor_wall' => 1,
        ])->assertSessionHasNoErrors();

        $project = AlumniProject::firstOrFail();
        $this->assertTrue($project->show_donor_wall);
        $this->assertFalse($project->show_amounts);

        $this->get(route('admin.alumni.fundraising.show', $project))->assertOk()->assertSee('Dormitory renovation');
        $this->get(route('admin.alumni.fundraising.edit', $project))->assertOk();
        $this->get(route('admin.alumni.fundraising.index'))->assertOk()->assertSee('Dormitory renovation');
    }

    public function test_staff_without_permission_are_forbidden(): void
    {
        $project = $this->project();

        $this->actingAs($this->teacher);
        $this->get(route('admin.alumni.fundraising.index'))->assertForbidden();
        $this->get(route('admin.alumni.fundraising.show', $project))->assertForbidden();
        $this->post(route('admin.alumni.fundraising.donations.store', $project), ['donor_name' => 'x', 'amount' => 5, 'method' => 'cash'])->assertForbidden();
    }

    public function test_admin_records_donations_from_alumni_and_others(): void
    {
        $a = $this->alumnus(['index_number' => 'GIVER1']);
        $project = $this->project();

        $this->actingAs($this->admin);
        $this->post(route('admin.alumni.fundraising.donations.store', $project), ['amount' => 10, 'method' => 'cash'])
            ->assertSessionHasErrors('donor_name');
        $this->post(route('admin.alumni.fundraising.donations.store', $project), ['index_number' => 'NOPE', 'amount' => 10, 'method' => 'cash'])
            ->assertSessionHasErrors('index_number');
        $this->post(route('admin.alumni.fundraising.donations.store', $project), ['index_number' => 'GIVER1', 'amount' => 250, 'method' => 'bank'])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.alumni.fundraising.donations.store', $project), ['donor_name' => 'Ama Stores', 'amount' => 100, 'method' => 'momo', 'is_anonymous' => 1])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, AlumniDonation::successful()->count());
        $this->assertStringStartsWith('DN-', AlumniDonation::first()->receipt_number);
        $this->assertSame($a->id, AlumniDonation::first()->alumni_id);

        $totals = app(AlumniDonationService::class)->totals($project);
        $this->assertEquals(350.0, $totals['raised']);
        $this->assertSame(2, $totals['donors']);

        $csv = $this->get(route('admin.alumni.fundraising.donations.export', $project));
        $csv->assertOk();
        $this->assertStringContainsString('Ama Stores', $csv->streamedContent());
    }

    public function test_giving_by_year_group(): void
    {
        $project = $this->project();
        $other   = $this->project(['title' => 'Bus']);
        $a2015   = $this->alumnus(['graduation_year' => '2015']);
        $b2015   = $this->alumnus(['graduation_year' => '2015']);
        $c2018   = $this->alumnus(['graduation_year' => '2018']);

        $this->gift($project, $a2015, 100);
        $this->gift($project, $a2015, 50);
        $this->gift($project, $b2015, 25);
        $this->gift($project, $c2018, 500);
        $this->gift($project, null, 1000);   // not an alumnus — not in the year breakdown
        $this->gift($other, $c2018, 70);

        $rows = app(AlumniDonationService::class)->givingByYear($project)->keyBy('graduation_year');
        $this->assertEquals(175.0, $rows['2015']->total);
        $this->assertSame(2, $rows['2015']->donors);
        $this->assertSame(3, $rows['2015']->donations);
        $this->assertEquals(500.0, $rows['2018']->total);

        $all = app(AlumniDonationService::class)->givingByYear();
        $this->assertSame('2018', $all->first()->graduation_year);
        $this->assertEquals(570.0, $all->first()->total);
    }

    public function test_project_with_donations_cannot_be_deleted(): void
    {
        $project = $this->project();
        $this->gift($project, null, 10);

        $this->actingAs($this->admin)->delete(route('admin.alumni.fundraising.destroy', $project))->assertSessionHasErrors('project');
        $this->assertDatabaseHas('alumni_projects', ['id' => $project->id]);

        $empty = $this->project(['title' => 'Empty']);
        $this->actingAs($this->admin)->delete(route('admin.alumni.fundraising.destroy', $empty))->assertRedirect();
        $this->assertDatabaseMissing('alumni_projects', ['id' => $empty->id]);
    }

    // ── Portal ───────────────────────────────────────────────────

    public function test_portal_lists_published_projects_only(): void
    {
        $me = $this->alumnus();
        $this->project(['title' => 'Open project']);
        $draft = $this->project(['title' => 'Secret draft', 'status' => 'draft']);

        $this->loginAs($me);
        $this->get(route('alumni.giving', 'test-shs'))->assertOk()->assertSee('Open project')->assertDontSee('Secret draft');
        $this->get(route('alumni.giving.show', ['test-shs', $draft]))->assertNotFound();
    }

    public function test_donor_wall_respects_anonymity_and_amount_setting(): void
    {
        $me      = $this->alumnus();
        $named   = $this->alumnus(['full_name' => 'Named Donor']);
        $hidden  = $this->alumnus(['full_name' => 'Hidden Donor']);
        $project = $this->project();
        $this->gift($project, $named, 123.45);
        $this->gift($project, $hidden, 77, anonymous: true);

        $this->loginAs($me);
        $this->get(route('alumni.giving.show', ['test-shs', $project]))
            ->assertOk()
            ->assertSee('Named Donor')
            ->assertSee('Anonymous')
            ->assertDontSee('Hidden Donor')
            ->assertDontSee('123.45');

        $project->update(['show_amounts' => true]);
        $this->get(route('alumni.giving.show', ['test-shs', $project]))->assertSee('123.45');

        $project->update(['show_donor_wall' => false]);
        $this->get(route('alumni.giving.show', ['test-shs', $project]))->assertDontSee('Named Donor');
    }

    public function test_online_gift_goes_to_subaccount_and_is_verified(): void
    {
        $this->school->setSetting('alumni_paystack_subaccount', 'ACCT_give1');
        $me      = $this->alumnus();
        $project = $this->project();

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/give']]),
            'api.paystack.co/transaction/verify/*'   => function ($request) {
                $ref = basename(parse_url($request->url(), PHP_URL_PATH));

                return Http::response(['status' => true, 'data' => [
                    'id' => 777, 'status' => 'success', 'reference' => $ref, 'amount' => 25000, 'currency' => 'GHS', 'channel' => 'mobile_money',
                ]]);
            },
        ]);

        $this->loginAs($me);
        $this->post(route('alumni.giving.donate', ['test-shs', $project]), ['amount' => 0.5])->assertSessionHasErrors('amount');
        $this->post(route('alumni.giving.donate', ['test-shs', $project]), ['amount' => 250, 'is_anonymous' => 1, 'message' => 'For the future'])
            ->assertRedirect('https://checkout.paystack.com/give');

        Http::assertSent(fn ($r) => str_contains($r->url(), 'initialize')
            && $r['subaccount'] === 'ACCT_give1' && $r['bearer'] === 'subaccount' && $r['amount'] === 25000);

        $donation = AlumniDonation::firstOrFail();
        $this->assertStringStartsWith('ALD-', $donation->reference);
        $this->assertTrue($donation->is_anonymous);
        $this->assertSame('pending', $donation->status);

        $this->get(route('alumni.giving.callback', ['test-shs', 'reference' => $donation->reference]))->assertSessionHas('success');
        $donation->refresh();
        $this->assertSame('success', $donation->status);
        $this->assertStringStartsWith('DN-', $donation->receipt_number);

        $this->get(route('alumni.giving.receipt', ['test-shs', $donation]))->assertOk()->assertSee($donation->receipt_number);
        $this->get(route('alumni.giving', 'test-shs'))->assertSee('My gifts');
    }

    public function test_callback_rejects_short_payment(): void
    {
        $me = $this->alumnus();
        $donation = AlumniDonation::create([
            'school_id' => $this->school->id, 'alumni_project_id' => $this->project()->id, 'alumni_id' => $me->id,
            'reference' => 'ALD-1-SHORT', 'amount' => 250, 'method' => 'online', 'gateway' => 'paystack', 'status' => 'pending',
        ]);
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => [
            'status' => 'success', 'reference' => 'ALD-1-SHORT', 'amount' => 100, 'currency' => 'GHS',
        ]])]);

        $this->get(route('alumni.giving.callback', ['test-shs', 'reference' => 'ALD-1-SHORT']));

        $this->assertSame('failed', $donation->fresh()->status);
    }

    public function test_signed_webhook_confirms_donation_once(): void
    {
        $me = $this->alumnus();
        $donation = AlumniDonation::create([
            'school_id' => $this->school->id, 'alumni_project_id' => $this->project()->id, 'alumni_id' => $me->id,
            'reference' => 'ALD-1-HOOK', 'amount' => 40, 'method' => 'online', 'gateway' => 'paystack', 'status' => 'pending',
        ]);
        $body = json_encode(['event' => 'charge.success', 'data' => ['id' => 3, 'status' => 'success', 'reference' => 'ALD-1-HOOK', 'amount' => 4000, 'currency' => 'GHS']]);
        $send = fn () => $this->call('POST', '/paystack/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, self::SECRET),
        ], $body);

        $send()->assertOk();
        $receipt = $donation->fresh()->receipt_number;
        $this->assertSame('success', $donation->fresh()->status);

        $send()->assertOk();
        $this->assertSame($receipt, $donation->fresh()->receipt_number);
    }

    public function test_closed_or_ended_project_refuses_gifts_and_receipts_are_private(): void
    {
        $this->school->setSetting('alumni_paystack_subaccount', 'ACCT_give1');
        $me     = $this->alumnus();
        $other  = $this->alumnus();
        $closed = $this->project(['status' => 'closed']);
        $ended  = $this->project(['ends_on' => today()->subDay()]);
        $theirs = $this->gift($this->project(), $other, 20);
        Http::fake();

        $this->loginAs($me);
        $this->post(route('alumni.giving.donate', ['test-shs', $closed]), ['amount' => 50])->assertSessionHasErrors('payment');
        $this->post(route('alumni.giving.donate', ['test-shs', $ended]), ['amount' => 50])->assertSessionHasErrors('payment');
        Http::assertNothingSent();

        $this->get(route('alumni.giving.receipt', ['test-shs', $theirs]))->assertNotFound();
    }

    public function test_without_subaccount_portal_explains_how_to_give(): void
    {
        $me = $this->alumnus();
        $project = $this->project();

        $this->loginAs($me);
        $this->get(route('alumni.giving.show', ['test-shs', $project]))->assertOk()->assertSee('Online giving is not available yet');
    }
}
