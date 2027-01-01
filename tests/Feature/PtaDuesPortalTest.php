<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\PtaDue;
use App\Models\PtaDuePayment;
use App\Models\PtaMember;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** PTA dues on the parent and student portals, and paying them online. */
class PtaDuesPortalTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'sk_test_pta';

    /** @return array{School, User, PtaMember, Term} */
    private function family(): array
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true, 'email' => 'office@school.test']);
        $year = \App\Models\AcademicYear::factory()->create(['school_id' => $school->id]);
        $t1 = Term::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'Term 1', 'is_active' => true]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent', 'is_active' => true, 'email' => 'guardian-1@no-email.invalid']);
        $student = Student::factory()->create(['school_id' => $school->id, 'admission_status' => 'admitted', 'is_active' => true]);
        Guardian::create(['school_id' => $school->id, 'student_id' => $student->id, 'user_id' => $parent->id, 'name' => 'Test Parent',
            'phone_number' => '0240000001', 'relationship' => 'father', 'priority' => 'primary']);
        $member = PtaMember::create(['school_id' => $school->id, 'user_id' => $parent->id, 'status' => 'active', 'role' => 'member', 'joined_at' => now()]);

        return [$school, $parent, $member, $t1];
    }

    private function fakePaystack(int $paidPesewas): void
    {
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/pta']]),
            'api.paystack.co/transaction/verify/*' => fn ($request) => Http::response(['status' => true, 'data' => [
                'id' => 777, 'status' => 'success', 'reference' => basename(parse_url($request->url(), PHP_URL_PATH)),
                'amount' => $paidPesewas, 'currency' => 'GHS', 'channel' => 'mobile_money',
            ]]),
        ]);
    }

    public function test_parents_pay_all_their_pta_dues_online_oldest_first(): void
    {
        [$school, $parent, $member, $t1] = $this->family();
        $school->setSetting('paystack_secret_key', self::SECRET);
        $t2 = Term::factory()->create(['school_id' => $school->id, 'academic_year_id' => $t1->academic_year_id, 'name' => 'Term 2']);
        $old = PtaDue::create(['school_id' => $school->id, 'member_id' => $member->id, 'term_id' => $t1->id, 'amount' => 300, 'paid_amount' => 100, 'status' => 'partial']);
        $new = PtaDue::create(['school_id' => $school->id, 'member_id' => $member->id, 'term_id' => $t2->id, 'amount' => 300, 'paid_amount' => 0, 'status' => 'unpaid']);
        $this->fakePaystack(50000);

        // dashboard and Fees page offer it
        $this->actingAs($parent, 'parent_portal')->get(route('parent.dashboard'))->assertOk()
            ->assertSee('PTA Dues')->assertSee('500.00')->assertSee('Pay GHS 500.00 online');
        $this->get(route('parent.fees'))->assertOk()->assertSee('Pay GHS 500.00 online');

        // checkout for everything owed, to the school's account (no PTA subaccount), with the school's email
        $this->post(route('parent.pta.pay'))->assertRedirect('https://checkout.paystack.com/pta');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'initialize') && $r['amount'] === 50000
            && $r['email'] === 'office@school.test' && ! isset($r['subaccount']) && $r['metadata']['type'] === 'pta_dues');
        $payment = PtaDuePayment::firstOrFail();
        $this->assertStringStartsWith('PTA-', $payment->reference);

        // back from Paystack: checked, then put on the dues oldest first
        $this->get(route('parent.pta.pay.callback', ['reference' => $payment->reference]))->assertRedirect(route('parent.fees'));
        $payment->refresh();
        $this->assertSame('success', $payment->status);
        $this->assertSame('500.00', $payment->applied_amount);
        $this->assertStringStartsWith('PTAR-', $payment->receipt_number);
        foreach ([$old, $new] as $d) {
            $d->refresh();
            $this->assertSame('paid', $d->status);
            $this->assertEquals(300, $d->paid_amount);
            $this->assertSame('online', $d->payment_method);
        }
        $this->followingRedirects()->get(route('parent.pta.pay.callback', ['reference' => $payment->reference]))
            ->assertSee('is confirmed')->assertDontSee('Pay GHS');   // returning twice changes nothing

        // nothing left to pay
        $this->post(route('parent.pta.pay'))->assertSessionHas('error');
    }

    public function test_short_or_unconfirmed_payments_do_not_touch_dues_and_the_webhook_confirms_once(): void
    {
        [$school, $parent, $member, $t1] = $this->family();
        $school->setSetting('paystack_secret_key', self::SECRET);
        $school->setSetting('pta_paystack_subaccount', 'ACCT_pta123');
        $due = PtaDue::create(['school_id' => $school->id, 'member_id' => $member->id, 'term_id' => $t1->id, 'amount' => 300, 'paid_amount' => 0, 'status' => 'unpaid']);

        // the PTA's own subaccount takes the money and the fee
        $this->fakePaystack(100);   // Paystack says only GHS 1 was paid
        $this->actingAs($parent, 'parent_portal')->post(route('parent.pta.pay'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'initialize') && $r['subaccount'] === 'ACCT_pta123' && $r['bearer'] === 'subaccount');
        $short = PtaDuePayment::firstOrFail();
        $this->get(route('parent.pta.pay.callback', ['reference' => $short->reference]))->assertSessionHas('error');
        $this->assertSame('failed', $short->fresh()->status);
        $this->assertSame('unpaid', $due->fresh()->status);

        // a signed webhook confirms exactly once
        $hook = PtaDuePayment::create(['school_id' => $school->id, 'member_id' => $member->id, 'reference' => 'PTA-1-HOOK', 'amount' => 300, 'status' => 'pending']);
        $body = json_encode(['event' => 'charge.success', 'data' => ['id' => 9, 'status' => 'success', 'reference' => 'PTA-1-HOOK', 'amount' => 30000, 'currency' => 'GHS']]);
        $send = fn () => $this->call('POST', '/paystack/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, self::SECRET),
        ], $body);
        $send()->assertOk();
        $send()->assertOk();
        $this->assertSame('success', $hook->fresh()->status);
        $this->assertEquals(300, $due->fresh()->paid_amount);
        $this->assertSame('paid', $due->fresh()->status);

        // switched off in PTA settings: no button, and a direct post is refused
        PtaDue::create(['school_id' => $school->id, 'member_id' => $member->id, 'term_id' => $t1->id, 'amount' => 50, 'paid_amount' => 0, 'status' => 'unpaid']);
        $school->setSetting('pta_online_dues', '0');
        $this->get(route('parent.fees'))->assertOk()->assertSee('PTA dues')->assertDontSee('online</span>', false);
        $this->post(route('parent.pta.pay'))->assertSessionHas('error');
    }

    public function test_pta_dues_show_on_the_parent_and_student_fees_pages(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true]);
        $year = \App\Models\AcademicYear::factory()->create(['school_id' => $school->id]);
        $term = Term::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'Term 1', 'is_active' => true]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent', 'is_active' => true]);
        $studentUser = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $studentUser->assignRole('student');
        $student = Student::factory()->create(['school_id' => $school->id, 'user_id' => $studentUser->id, 'admission_status' => 'admitted', 'is_active' => true]);
        Guardian::create(['school_id' => $school->id, 'student_id' => $student->id, 'user_id' => $parent->id, 'name' => 'Test Parent',
            'phone_number' => '0240000001', 'relationship' => 'father', 'priority' => 'primary']);
        $member = PtaMember::create(['school_id' => $school->id, 'user_id' => $parent->id, 'status' => 'active', 'role' => 'member', 'joined_at' => now()]);

        // nothing owed: no PTA card
        $this->actingAs($parent, 'parent_portal')->get(route('parent.fees'))->assertOk()->assertDontSee('PTA dues');

        PtaDue::create(['school_id' => $school->id, 'member_id' => $member->id, 'term_id' => $term->id, 'amount' => 300, 'paid_amount' => 100, 'status' => 'partial']);

        $this->get(route('parent.fees'))->assertOk()
            ->assertSee('PTA dues')->assertSee('200.00')->assertSee('100.00 paid of')
            ->assertDontSee('â€', false);

        $this->app['auth']->shouldUse('web');
        $this->actingAs($studentUser, 'student_portal')->get(route('student.fees'))->assertOk()
            ->assertSee('PTA dues')->assertSee('Owed by your parent or guardian to the PTA')->assertSee('200.00');
    }

    public function test_pta_finance_lists_online_payments_and_checks_pending_ones_with_paystack(): void
    {
        [$school, $parent, $member, $t1] = $this->family();
        $school->setSetting('paystack_secret_key', self::SECRET);
        $admin = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $admin->assignRole('school_admin');
        $due = PtaDue::create(['school_id' => $school->id, 'member_id' => $member->id, 'term_id' => $t1->id, 'amount' => 300, 'paid_amount' => 0, 'status' => 'unpaid']);
        $this->fakePaystack(30000);

        $this->actingAs($admin)->get(route('admin.pta.finance'))->assertOk()->assertSee('No online payments yet');

        // the parent paid but never came back to the site: it waits, and staff can ask Paystack
        $pending = PtaDuePayment::create(['school_id' => $school->id, 'member_id' => $member->id, 'user_id' => $parent->id,
            'reference' => 'PTA-1-LOST', 'amount' => 300, 'status' => 'pending']);
        $this->get(route('admin.pta.finance'))->assertSee('Waiting for Paystack')->assertSee(route('admin.pta.online-payments.check', $pending), false);
        $this->post(route('admin.pta.online-payments.check', $pending))->assertSessionHas('success');
        $this->assertSame('paid', $due->fresh()->status);

        $receipt = $pending->fresh()->receipt_number;
        $this->get(route('admin.pta.finance'))->assertOk()
            ->assertSee('1 payment')->assertSee($receipt)->assertSee('Mobile money')->assertSee('GHS 300 online')
            ->assertDontSee('Waiting for Paystack');
    }

    public function test_dues_reminder_tells_parents_how_to_pay_online(): void
    {
        [$school, $parent, $member, $t1] = $this->family();
        $school->setSetting('paystack_secret_key', self::SECRET);
        $due = PtaDue::create(['school_id' => $school->id, 'member_id' => $member->id, 'term_id' => $t1->id, 'amount' => 300, 'paid_amount' => 100, 'status' => 'partial']);
        Bus::fake([\App\Jobs\SendPtaSmsBatchJob::class]);

        $this->assertSame(1, app(\App\Services\PtaService::class)->sendDuesReminder($school->id, null, $school));
        Bus::assertDispatched(\App\Jobs\SendPtaSmsBatchJob::class, function ($job) {
            $text = $job->items[0][1];

            return str_contains($text, 'Your PTA dues balance is GHS 200.00.')
                && str_contains($text, 'Paid so far: GHS 100.00.')
                && str_contains($text, 'Pay online (MoMo/card): '.preg_replace('#^https?://#', '', route('parent.login')).' - sign in with this phone number.')
                && ! str_contains($text, 'https://');
        });

        // online payment off: office only
        $school->setSetting('pta_online_dues', '0');
        \App\Models\PtaDue::whereKey($due->id)->update(['reminder_sent' => false]);
        Bus::fake([\App\Jobs\SendPtaSmsBatchJob::class]);
        app(\App\Services\PtaService::class)->sendDuesReminder($school->id, null, $school);
        Bus::assertDispatched(\App\Jobs\SendPtaSmsBatchJob::class, fn ($job) => str_contains($job->items[0][1], 'Please pay at the school office')
            && ! str_contains($job->items[0][1], 'online'));
    }

    public function test_parents_scan_the_qr_code_confirm_their_phone_and_pay_without_signing_in(): void
    {
        [$school, $parent, $member, $t1] = $this->family();
        $school->setSetting('paystack_secret_key', self::SECRET);
        $due = PtaDue::create(['school_id' => $school->id, 'member_id' => $member->id, 'term_id' => $t1->id, 'amount' => 300, 'paid_amount' => 0, 'status' => 'unpaid']);
        $parent->update(['phone' => '0240000001']);
        $sms = new \ArrayObject;
        $this->mock(\App\Services\SmsService::class, fn ($m) => $m->shouldReceive('send')->andReturnUsing(function ($phone, $message) use ($sms) {
            $sms[] = [$phone, $message];

            return true;
        }));
        $this->fakePaystack(30000);

        // staff see the QR code and poster in Finance
        $admin = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $admin->assignRole('school_admin');
        $this->actingAs($admin)->get(route('admin.pta.finance'))->assertOk()->assertSee('Pay by QR code');
        $this->get(route('admin.pta.pay-poster'))->assertOk()->assertSee('Pay your PTA dues')->assertSee('<svg', false);
        $token = $school->fresh()->getSetting('pta_pay_token');
        $this->assertSame(20, strlen($token));
        auth()->logout();
        $this->app['auth']->shouldUse('web');

        // an unknown number: same reply, no SMS, nothing revealed
        $this->get(route('pta.pay', $token))->assertOk()->assertSee('Your phone number')->assertDontSee($parent->name);
        $this->post(route('pta.pay.send', $token), ['phone' => '0209999999'])->assertSessionHas('success');
        $this->assertCount(0, $sms);
        $this->post(route('pta.pay.verify', $token), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->post(route('pta.pay.restart', $token));

        // the parent's number: a code by SMS, then their dues
        $this->post(route('pta.pay.send', $token), ['phone' => '024 000 0001'])->assertSessionHas('success');
        $this->assertCount(1, $sms);
        preg_match('/\b(\d{6})\b/', $sms[0][1], $code);
        $this->get(route('pta.pay', $token))->assertSee('Enter your code')->assertDontSee($parent->name);
        $this->post(route('pta.pay.verify', $token), ['code' => $code[1]]);
        $this->get(route('pta.pay', $token))->assertOk()->assertSee($parent->name)->assertSee('Pay GHS 300.00');

        // pay: Paystack comes back to the public receipt page
        $this->post(route('pta.pay.start', $token))->assertRedirect('https://checkout.paystack.com/pta');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'initialize') && $r['callback_url'] === route('pta.pay.done', $token));
        $payment = PtaDuePayment::firstOrFail();
        $this->get(route('pta.pay.done', [$token, 'reference' => $payment->reference]))->assertOk()
            ->assertSee('Payment confirmed')->assertSee($payment->fresh()->receipt_number);
        $this->assertSame('paid', $due->fresh()->status);

        // a wrong token is a 404; a new link retires the old one
        $this->get('/pta/pay/'.str_repeat('x', 20))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.pta.pay-link'))->assertSessionHas('success');
        $this->get(route('pta.pay', $token))->assertNotFound();
    }
}
