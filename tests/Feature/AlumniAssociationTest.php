<?php

namespace Tests\Feature;

use App\Jobs\SendAlumniBulkSmsJob;
use App\Models\Alumni;
use App\Models\AlumniDue;
use App\Models\AlumniDuePayment;
use App\Models\AlumniOfficer;
use App\Models\AlumniYearGroup;
use App\Models\School;
use App\Models\User;
use App\Services\AlumniDuesService;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FakeSmsService;
use Tests\TestCase;

/** Alumni Phase 3: year groups, association officers and dues. */
class AlumniAssociationTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'sk_test_assoc';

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

    private function due(array $attrs = []): AlumniDue
    {
        return AlumniDue::create(array_merge([
            'school_id'   => $this->school->id,
            'title'       => '2026 annual dues',
            'amount'      => 100,
            'period_year' => 2026,
            'is_active'   => true,
        ], $attrs));
    }

    private function loginAs(Alumni $alumni): void
    {
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => $alumni->index_number]);
        $this->post(route('alumni.verify.post', 'test-shs'), ['code' => $this->sms->lastCode()]);
        $this->assertAuthenticated('alumni_portal');
    }

    private function enableOnline(): void
    {
        $this->school->setSetting('alumni_paystack_subaccount', 'ACCT_assoc123');
    }

    // ── Admin pages and permissions ──────────────────────────────

    public function test_admin_pages_render(): void
    {
        $this->alumnus();
        $due = $this->due();

        $this->actingAs($this->admin);
        $this->get(route('admin.alumni.year-groups.index'))->assertOk()->assertSee('Class of 2020');
        $this->get(route('admin.alumni.year-groups.show', '2020'))->assertOk()->assertSee('Person');
        $this->get(route('admin.alumni.association.index'))->assertOk()->assertSee('Online dues payment is off');
        $this->get(route('admin.alumni.dues.index'))->assertOk()->assertSee('2026 annual dues');
        $this->get(route('admin.alumni.dues.create'))->assertOk();
        $this->get(route('admin.alumni.dues.show', $due))->assertOk()->assertSee('Who owes');
        $this->get(route('admin.alumni.dues.edit', $due))->assertOk();
    }

    public function test_dues_pages_show_progress_search_and_form_preview(): void
    {
        $this->actingAs($this->admin);
        $payer = $this->alumnus(['full_name' => 'Paid Person']);
        $this->alumnus(['full_name' => 'Owing Person']);
        $this->alumnus(['full_name' => 'Other Debtor']);
        $due = $this->due();
        app(AlumniDuesService::class)->recordOffline($due, $payer, 40, 'cash', null, $this->admin);

        $this->get(route('admin.alumni.dues.index'))->assertOk()
            ->assertSee('Collections, last 6 months')->assertSee('How alumni pay')->assertSee('Paid Person');
        $this->get(route('admin.alumni.dues.show', $due))->assertOk()
            ->assertSee('Part paid')->assertSee('Record a payment')->assertSee('3 people');
        $this->get(route('admin.alumni.dues.show', [$due, 'q' => 'Owing']))->assertOk()
            ->assertSee('Owing Person')->assertSee('1 person match');
        $this->get(route('admin.alumni.dues.edit', $due))->assertOk()
            ->assertSee('amount is locked')->assertSee('Expected if everyone pays');
        $this->get(route('admin.alumni.dues.create'))->assertOk()->assertDontSee('amount is locked');
    }

    public function test_staff_without_permission_cannot_manage_dues(): void
    {
        $due = $this->due();

        $this->actingAs($this->teacher);
        $this->get(route('admin.alumni.dues.index'))->assertForbidden();
        $this->get(route('admin.alumni.dues.show', $due))->assertForbidden();
        $this->post(route('admin.alumni.dues.store'), ['title' => 'x', 'amount' => 5, 'period_year' => 2026])->assertForbidden();
        $this->get(route('admin.alumni.year-groups.index'))->assertForbidden();
    }

    public function test_year_group_details_and_leaders(): void
    {
        $leader = $this->alumnus(['graduation_year' => '2018']);
        $other  = $this->alumnus(['graduation_year' => '2019']);

        $this->actingAs($this->admin);
        $this->put(route('admin.alumni.year-groups.update', '2018'), ['whatsapp_link' => 'https://evil.example.com/x'])
            ->assertSessionHasErrors('whatsapp_link');
        $this->put(route('admin.alumni.year-groups.update', '2018'), ['name' => 'Golden Class', 'whatsapp_link' => 'https://chat.whatsapp.com/AbC123'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Golden Class', AlumniYearGroup::where('graduation_year', '2018')->value('name'));

        $this->post(route('admin.alumni.year-groups.leaders.store', '2018'), ['alumni_id' => $other->id, 'position' => 'Leader'])
            ->assertNotFound(); // not in that year group
        $this->post(route('admin.alumni.year-groups.leaders.store', '2018'), ['alumni_id' => $leader->id, 'position' => 'Year Group Leader'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('alumni_officers', ['alumni_id' => $leader->id, 'graduation_year' => '2018']);
    }

    public function test_year_group_pages_show_reach_flags_and_member_filters(): void
    {
        $this->alumnus(['full_name' => 'Ama Confirmed', 'graduation_year' => '2017', 'contact_verified_at' => now()]);
        $this->alumnus(['full_name' => 'Kofi Unconfirmed', 'graduation_year' => '2017']);
        $this->alumnus(['full_name' => 'Yaw Nophone', 'graduation_year' => '2017', 'phone_number' => null]);

        $this->actingAs($this->admin);
        $this->get(route('admin.alumni.year-groups.index'))->assertOk()
            ->assertSee('No leader')->assertSee('No WhatsApp link')->assertSee('<b>33%</b> confirmed', false);

        $this->get(route('admin.alumni.year-groups.show', ['year' => '2017', 'reach' => 'no_phone']))->assertOk()
            ->assertSee('Yaw Nophone')->assertSee('1 match')->assertSee('Year group setup');
        $this->get(route('admin.alumni.year-groups.show', ['year' => '2017', 'q' => 'Kofi']))->assertOk()
            ->assertSee('Kofi Unconfirmed')->assertSee('1 match');
    }

    public function test_association_page_shows_board_vacancies_and_unled_classes(): void
    {
        $this->actingAs($this->admin);
        $pres = $this->alumnus(['full_name' => 'Board President', 'graduation_year' => '2010']);
        $this->alumnus(['graduation_year' => '2012']);
        AlumniOfficer::create(['alumni_id' => $pres->id, 'position' => 'President', 'ends_on' => now()->addDays(20)]);

        $this->get(route('admin.alumni.association.index'))->assertOk()
            ->assertSee('Board President')
            ->assertSee('Vice President')->assertSee('Vacant')
            ->assertSee('Classes without a leader')
            ->assertSee('Terms ending soon')
            ->assertSee('Add an executive');
    }

    public function test_association_officers_and_end_term(): void
    {
        $president = $this->alumnus(['index_number' => 'PRES1']);

        $this->actingAs($this->admin);
        $this->post(route('admin.alumni.association.officers.store'), ['index_number' => 'NOPE', 'position' => 'President'])
            ->assertSessionHasErrors('index_number');
        $this->post(route('admin.alumni.association.officers.store'), ['index_number' => 'PRES1', 'position' => 'President', 'starts_on' => now()->subYear()->toDateString()])
            ->assertSessionHasNoErrors();

        $officer = AlumniOfficer::firstOrFail();
        $this->assertNull($officer->graduation_year);
        $this->assertTrue($officer->isCurrent());

        $this->post(route('admin.alumni.association.officers.end', $officer));
        $this->assertFalse($officer->fresh()->isCurrent());
        $this->assertSame(1, AlumniOfficer::count()); // kept for the record
    }

    public function test_payment_account_settings(): void
    {
        $this->actingAs($this->admin);
        $this->put(route('admin.alumni.association.settings'), ['payment_account' => 1, 'alumni_paystack_subaccount' => 'not-a-code'])
            ->assertSessionHasErrors('alumni_paystack_subaccount');
        $this->put(route('admin.alumni.association.settings'), ['payment_account' => 1, 'alumni_paystack_subaccount' => 'ACCT_abc123', 'alumni_association_name' => 'OSA'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(app(AlumniDuesService::class)->onlineEnabled($this->school->fresh()));

        $this->put(route('admin.alumni.association.settings'), []);
        $this->assertSame('false', $this->school->fresh()->getSetting('alumni_welcome_sms'));
    }

    // ── Who owes ─────────────────────────────────────────────────

    public function test_report_and_owing_list_by_year_group(): void
    {
        $paid    = $this->alumnus(['graduation_year' => '2015']);
        $partial = $this->alumnus(['graduation_year' => '2015']);
        $owes    = $this->alumnus(['graduation_year' => '2016']);
        $this->alumnus(['graduation_year' => '2010']);                          // outside the range
        $this->alumnus(['graduation_year' => '2015', 'status' => 'inactive']);  // not charged

        $due = $this->due(['from_year' => '2015', 'to_year' => '2016']);
        $svc = app(AlumniDuesService::class);
        $svc->recordOffline($due, $paid, 100, 'cash', null, $this->admin);
        $svc->recordOffline($due, $partial, 40, 'momo', null, $this->admin);

        $report = $svc->report($due);
        $this->assertSame(3, $report['totals']['members']);
        $this->assertSame(1, $report['totals']['paid_full']);
        $this->assertSame(2, $report['totals']['owing']);
        $this->assertEquals(140.0, $report['totals']['collected']);

        $y2015 = $report['years']->firstWhere('year', '2015');
        $this->assertSame(1, $y2015['part_paid']);

        $owing = $svc->owingQuery($due)->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$partial->id, $owes->id], $owing);
        $this->assertSame([$owes->id], $svc->owingQuery($due, '2016')->pluck('id')->all());
    }

    public function test_admin_records_offline_payment_up_to_balance(): void
    {
        $a   = $this->alumnus(['index_number' => 'OFF1']);
        $due = $this->due();

        $this->actingAs($this->admin);
        $this->post(route('admin.alumni.dues.payments.store', $due), ['index_number' => 'OFF1', 'amount' => 150, 'method' => 'cash'])
            ->assertSessionHasErrors('amount');
        $this->post(route('admin.alumni.dues.payments.store', $due), ['index_number' => 'OFF1', 'amount' => 60, 'method' => 'online'])
            ->assertSessionHasErrors('method');
        $this->post(route('admin.alumni.dues.payments.store', $due), ['index_number' => 'OFF1', 'amount' => 60, 'method' => 'bank', 'note' => 'slip 42'])
            ->assertSessionHasNoErrors();

        $p = AlumniDuePayment::firstOrFail();
        $this->assertSame('success', $p->status);
        $this->assertStringStartsWith('AD-', $p->receipt_number);
        $this->assertSame($this->admin->id, $p->recorded_by);
        $this->assertEquals(40.0, app(AlumniDuesService::class)->balance($due, $a));
    }

    public function test_due_with_payments_cannot_be_deleted_or_repriced(): void
    {
        $a   = $this->alumnus();
        $due = $this->due();
        app(AlumniDuesService::class)->recordOffline($due, $a, 100, 'cash', null, $this->admin);

        $this->actingAs($this->admin);
        $this->delete(route('admin.alumni.dues.destroy', $due))->assertSessionHasErrors('due');
        $this->put(route('admin.alumni.dues.update', $due), ['title' => 'x', 'amount' => 200, 'period_year' => 2026, 'is_active' => 1])
            ->assertSessionHasErrors('amount');
        $this->assertDatabaseHas('alumni_dues', ['id' => $due->id, 'amount' => 100]);
    }

    public function test_reminder_goes_only_to_people_who_owe(): void
    {
        Queue::fake();
        $paid = $this->alumnus(['phone_number' => '0244111111']);
        $this->alumnus(['phone_number' => '0244222222']);
        $due = $this->due();
        app(AlumniDuesService::class)->recordOffline($due, $paid, 100, 'cash', null, $this->admin);

        $this->actingAs($this->admin)->post(route('admin.alumni.dues.remind', $due), ['message' => 'Please pay'])
            ->assertSessionHasNoErrors();

        Queue::assertPushed(SendAlumniBulkSmsJob::class, fn ($job) => $job->phones === ['+233244222222']);
    }

    public function test_owing_export_is_csv(): void
    {
        $this->alumnus(['full_name' => 'Owing Person']);
        $due = $this->due();

        $response = $this->actingAs($this->admin)->get(route('admin.alumni.dues.owing.export', $due));
        $response->assertOk();
        $this->assertStringContainsString('Owing Person', $response->streamedContent());
    }

    // ── Portal ───────────────────────────────────────────────────

    public function test_portal_year_group_page_shows_own_group_only(): void
    {
        $me = $this->alumnus(['graduation_year' => '2018']);
        AlumniYearGroup::create(['school_id' => $this->school->id, 'graduation_year' => '2018', 'whatsapp_link' => 'https://chat.whatsapp.com/MINE']);
        AlumniYearGroup::create(['school_id' => $this->school->id, 'graduation_year' => '2019', 'whatsapp_link' => 'https://chat.whatsapp.com/THEIRS']);
        $leader = $this->alumnus(['graduation_year' => '2018', 'full_name' => 'Leader Lady']);
        AlumniOfficer::create(['school_id' => $this->school->id, 'alumni_id' => $leader->id, 'position' => 'Year Group Leader', 'graduation_year' => '2018']);

        $this->loginAs($me);
        $this->get(route('alumni.year-group', 'test-shs'))
            ->assertOk()
            ->assertSee('chat.whatsapp.com/MINE')
            ->assertDontSee('THEIRS')
            ->assertSee('Leader Lady');
    }

    public function test_portal_dues_page_without_online_payment(): void
    {
        $me = $this->alumnus(['graduation_year' => '2018']);
        $this->due(['title' => 'Old group levy', 'from_year' => '2000', 'to_year' => '2005']);
        $this->due(['title' => 'Everyone dues']);

        $this->loginAs($me);
        $this->get(route('alumni.dues', 'test-shs'))
            ->assertOk()
            ->assertSee('Everyone dues')
            ->assertDontSee('Old group levy')
            ->assertSee('Pay through your year group leader');
    }

    public function test_online_payment_goes_to_association_subaccount_and_is_verified(): void
    {
        $this->enableOnline();
        $me  = $this->alumnus();
        $due = $this->due();

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc']]),
            'api.paystack.co/transaction/verify/*'   => function ($request) {
                $ref = basename(parse_url($request->url(), PHP_URL_PATH));

                return Http::response(['status' => true, 'data' => [
                    'id' => 555, 'status' => 'success', 'reference' => $ref, 'amount' => 10000, 'currency' => 'GHS', 'channel' => 'mobile_money',
                ]]);
            },
        ]);

        $this->loginAs($me);
        $this->post(route('alumni.dues.pay', ['test-shs', $due]))->assertRedirect('https://checkout.paystack.com/abc');

        Http::assertSent(fn ($r) => str_contains($r->url(), 'initialize')
            && $r['subaccount'] === 'ACCT_assoc123'
            && $r['bearer'] === 'subaccount'
            && $r['transaction_charge'] === 0
            && $r['amount'] === 10000);

        $payment = AlumniDuePayment::firstOrFail();
        $this->assertStringStartsWith('ALM-', $payment->reference);
        $this->assertSame('pending', $payment->status);

        $this->get(route('alumni.dues.callback', ['test-shs', 'reference' => $payment->reference]))
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame('success', $payment->status);
        $this->assertSame('555', $payment->transaction_id);
        $this->assertNotNull($payment->receipt_number);

        $this->get(route('alumni.dues.receipt', ['test-shs', $payment]))->assertOk()->assertSee($payment->receipt_number);
        $this->get(route('alumni.dues', 'test-shs'))->assertSee('Paid');
    }

    public function test_callback_does_not_trust_unpaid_or_short_payment(): void
    {
        $this->enableOnline();
        $me  = $this->alumnus();
        $due = $this->due();
        $payment = AlumniDuePayment::create([
            'school_id' => $this->school->id, 'alumni_due_id' => $due->id, 'alumni_id' => $me->id,
            'reference' => 'ALM-1-SHORT', 'amount' => 100, 'method' => 'online', 'gateway' => 'paystack', 'status' => 'pending',
        ]);
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => [
            'status' => 'success', 'reference' => 'ALM-1-SHORT', 'amount' => 100, 'currency' => 'GHS',
        ]])]);

        $this->get(route('alumni.dues.callback', ['test-shs', 'reference' => 'ALM-1-SHORT']));

        $this->assertSame('failed', $payment->fresh()->status);
    }

    public function test_signed_webhook_confirms_dues_payment_once(): void
    {
        $me  = $this->alumnus();
        $due = $this->due();
        $payment = AlumniDuePayment::create([
            'school_id' => $this->school->id, 'alumni_due_id' => $due->id, 'alumni_id' => $me->id,
            'reference' => 'ALM-1-HOOK', 'amount' => 100, 'method' => 'online', 'gateway' => 'paystack', 'status' => 'pending',
        ]);

        $body = json_encode(['event' => 'charge.success', 'data' => ['id' => 9, 'status' => 'success', 'reference' => 'ALM-1-HOOK', 'amount' => 10000, 'currency' => 'GHS']]);
        $send = fn () => $this->call('POST', '/paystack/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, self::SECRET),
        ], $body);

        $send()->assertOk();
        $receipt = $payment->fresh()->receipt_number;
        $this->assertSame('success', $payment->fresh()->status);

        $send()->assertOk();
        $this->assertSame($receipt, $payment->fresh()->receipt_number);
    }

    public function test_alumnus_cannot_pay_due_for_another_year_group_or_see_others_receipt(): void
    {
        $this->enableOnline();
        $me    = $this->alumnus(['graduation_year' => '2020']);
        $other = $this->alumnus(['graduation_year' => '2020']);
        $due   = $this->due(['from_year' => '2000', 'to_year' => '2005']);
        $open  = $this->due();
        $theirs = app(AlumniDuesService::class)->recordOffline($open, $other, 100, 'cash', null, $this->admin);

        $this->loginAs($me);
        $this->post(route('alumni.dues.pay', ['test-shs', $due]))->assertNotFound();
        $this->get(route('alumni.dues.receipt', ['test-shs', $theirs]))->assertNotFound();
    }

    public function test_fully_paid_due_cannot_be_paid_again(): void
    {
        $this->enableOnline();
        $me  = $this->alumnus();
        $due = $this->due();
        app(AlumniDuesService::class)->recordOffline($due, $me, 100, 'cash', null, $this->admin);
        Http::fake();

        $this->loginAs($me);
        $this->post(route('alumni.dues.pay', ['test-shs', $due]))->assertSessionHasErrors('payment');
        Http::assertNothingSent();
    }
}
