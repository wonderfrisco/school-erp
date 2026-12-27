<?php

namespace Tests\Feature;

use App\Http\Controllers\Student\FeePaymentController;
use App\Models\AcademicYear;
use App\Models\FeePayment;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use App\Services\PaymentGatewayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'sk_test_secret';

    protected School $school;
    protected Student $student;
    protected Term $term;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create(['is_active' => true]);
        $this->school->setSetting('paystack_secret_key', self::SECRET);
        $this->school->setSetting('hubtel_client_id', 'hub-id');
        $this->school->setSetting('hubtel_client_secret', 'hub-secret');
        $this->school->setSetting('hubtel_merchant_account', '2017101');

        $year          = AcademicYear::factory()->create(['school_id' => $this->school->id]);
        $this->term    = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id]);
        $this->student = Student::factory()->create(['school_id' => $this->school->id]);
    }

    private function feePayment(string $reference, string $gateway = 'paystack', float $amount = 150): FeePayment
    {
        return FeePayment::create([
            'school_id'        => $this->school->id,
            'student_id'       => $this->student->id,
            'term_id'          => $this->term->id,
            'academic_year_id' => $this->term->academic_year_id,
            'reference'        => $reference,
            'amount'           => $amount,
            'gateway'          => $gateway,
            'status'           => 'pending',
        ]);
    }

    private function fakeHubtel(string $status, float $amount, string $reference): void
    {
        Http::fake(['api-txnstatus.hubtel.com/*' => Http::response([
            'responseCode' => '0000',
            'data'         => ['status' => $status, 'amount' => $amount, 'clientReference' => $reference, 'transactionId' => 'HTX1'],
        ])]);
    }

    private function fakePaystack(array $data): void
    {
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => $data])]);
    }

    private function postPaystackWebhook(array $payload, ?string $secret = self::SECRET)
    {
        $body = json_encode($payload);

        return $this->call('POST', '/paystack/webhook', [], [], [], [
            'CONTENT_TYPE'              => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, $secret),
        ], $body);
    }

    // ── Hubtel return URL ────────────────────────────────────────────────

    public function test_hubtel_return_url_claiming_success_is_not_trusted(): void
    {
        $payment = $this->feePayment('FEE-1-HUBFORGE', 'hubtel');
        $this->fakeHubtel('Unpaid', 0, 'FEE-1-HUBFORGE');

        $this->get(route('student.fees.pay.callback', ['clientReference' => 'FEE-1-HUBFORGE', 'status' => 'successful']));

        $this->assertNotSame('success', $payment->fresh()->status);
        $this->assertNull($payment->fresh()->receipt_number);
    }

    public function test_hubtel_paid_status_confirms_once(): void
    {
        $payment = $this->feePayment('FEE-1-HUBPAID', 'hubtel');
        $this->fakeHubtel('Paid', 150, 'FEE-1-HUBPAID');

        $this->get(route('student.fees.pay.callback', ['clientReference' => 'FEE-1-HUBPAID']));
        $first = $payment->fresh();
        $this->assertSame('success', $first->status);
        $this->assertNotNull($first->receipt_number);

        // Webhook arriving afterwards must not re-confirm or change the receipt.
        $this->postJson('/paystack/webhook', ['Data' => ['ClientReference' => 'FEE-1-HUBPAID']])->assertOk();
        $this->assertSame($first->receipt_number, $payment->fresh()->receipt_number);
    }

    public function test_hubtel_underpayment_is_not_confirmed(): void
    {
        $payment = $this->feePayment('FEE-1-HUBLOW', 'hubtel', 150);
        $this->fakeHubtel('Paid', 1, 'FEE-1-HUBLOW');

        $this->get(route('student.fees.pay.callback', ['clientReference' => 'FEE-1-HUBLOW']));

        $this->assertSame('failed', $payment->fresh()->status);
    }

    public function test_hubtel_unreachable_leaves_payment_pending(): void
    {
        $payment = $this->feePayment('FEE-1-HUBDOWN', 'hubtel');
        Http::fake(['api-txnstatus.hubtel.com/*' => Http::response('Forbidden', 403)]);

        $this->get(route('student.fees.pay.callback', ['clientReference' => 'FEE-1-HUBDOWN', 'status' => 'successful']))
            ->assertSessionHas('info');

        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_hubtel_webhook_is_checked_with_status_api(): void
    {
        $payment = $this->feePayment('PFEE-1-HUBHOOK', 'hubtel');
        $status = fn (string $s) => ['responseCode' => '0000', 'data' => ['status' => $s, 'amount' => 150, 'clientReference' => 'PFEE-1-HUBHOOK']];
        Http::fake(['api-txnstatus.hubtel.com/*' => Http::sequence()->push($status('Unpaid'))->push($status('Paid'))]);

        $this->postJson('/paystack/webhook', ['Data' => ['ClientReference' => 'PFEE-1-HUBHOOK', 'Status' => 'Success']])
            ->assertOk();
        $this->assertSame('pending', $payment->fresh()->status);

        $this->postJson('/paystack/webhook', ['Data' => ['ClientReference' => 'PFEE-1-HUBHOOK']])->assertOk();
        $this->assertSame('success', $payment->fresh()->status);
    }

    public function test_hubtel_uses_merchant_account_not_client_id(): void
    {
        $this->feePayment('FEE-1-HUBMERCH', 'hubtel');
        $this->fakeHubtel('Paid', 150, 'FEE-1-HUBMERCH');

        $this->get(route('student.fees.pay.callback', ['clientReference' => 'FEE-1-HUBMERCH']));

        Http::assertSent(fn ($request) => str_contains($request->url(), '/transactions/2017101/status'));
    }

    // ── Paystack ─────────────────────────────────────────────────────────

    public function test_paystack_callback_rejects_amount_mismatch(): void
    {
        $payment = $this->feePayment('FEE-1-PSLOW');
        $this->fakePaystack(['status' => 'success', 'reference' => 'FEE-1-PSLOW', 'amount' => 100, 'currency' => 'GHS']);

        $this->get(route('student.fees.pay.callback', ['reference' => 'FEE-1-PSLOW']));

        $this->assertSame('failed', $payment->fresh()->status);
    }

    public function test_paystack_callback_confirms_full_payment(): void
    {
        $payment = $this->feePayment('FEE-1-PSOK');
        $this->fakePaystack(['id' => 99, 'status' => 'success', 'reference' => 'FEE-1-PSOK', 'amount' => 15000, 'currency' => 'GHS', 'channel' => 'mobile_money']);

        $this->get(route('student.fees.pay.callback', ['reference' => 'FEE-1-PSOK']))->assertSessionHas('success');

        $fresh = $payment->fresh();
        $this->assertSame('success', $fresh->status);
        $this->assertSame('99', $fresh->transaction_id);
        $this->assertSame('mobile_money', $fresh->channel);
    }

    public function test_parent_callback_uses_same_verification(): void
    {
        $payment = $this->feePayment('PFEE-1-PARENT', 'hubtel');
        $this->fakeHubtel('Unpaid', 0, 'PFEE-1-PARENT');

        $this->get(route('parent.fees.pay.callback', ['clientReference' => 'PFEE-1-PARENT', 'status' => 'successful']));

        $this->assertNotSame('success', $payment->fresh()->status);
    }

    public function test_paystack_webhook_requires_valid_signature(): void
    {
        $payment = $this->feePayment('PFEE-1-PSHOOK');
        $payload = ['event' => 'charge.success', 'data' => ['id' => 7, 'status' => 'success', 'reference' => 'PFEE-1-PSHOOK', 'amount' => 15000, 'currency' => 'GHS']];

        $this->postPaystackWebhook($payload, 'wrong-secret')->assertStatus(400);
        $this->assertSame('pending', $payment->fresh()->status);

        // Correct signature, no CSRF token: accepted (route is CSRF-exempt), PFEE reference recognised.
        $this->postPaystackWebhook($payload)->assertOk();
        $this->assertSame('success', $payment->fresh()->status);
    }

    public function test_signed_paystack_webhook_with_short_amount_is_ignored(): void
    {
        $payment = $this->feePayment('FEE-1-PSHOOKLOW');

        $this->postPaystackWebhook(['event' => 'charge.success', 'data' => ['status' => 'success', 'reference' => 'FEE-1-PSHOOKLOW', 'amount' => 100, 'currency' => 'GHS']])
            ->assertOk();

        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_confirm_online_payment_is_idempotent(): void
    {
        $payment = $this->feePayment('FEE-1-TWICE');
        $controller = app(FeePaymentController::class);

        $this->assertTrue($controller->confirmOnlinePayment($payment, 'T1', 'card', []));
        $receipt = $payment->fresh()->receipt_number;

        $this->assertFalse($controller->confirmOnlinePayment(FeePayment::find($payment->id), 'T2', 'card', []));
        $this->assertSame($receipt, $payment->fresh()->receipt_number);
        $this->assertSame('T1', $payment->fresh()->transaction_id);
    }

    public function test_find_payment_recognises_all_prefixes(): void
    {
        $this->feePayment('FEE-1-A');
        $this->feePayment('PFEE-1-B');
        $gateways = app(PaymentGatewayService::class);

        $this->assertNotNull($gateways->findPayment('FEE-1-A'));
        $this->assertNotNull($gateways->findPayment('PFEE-1-B'));
        $this->assertNull($gateways->findPayment('XYZ-1'));
    }
}
