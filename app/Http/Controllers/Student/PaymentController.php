<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\{Student, AdmissionPayment, AlumniDonation, AlumniDuePayment, FeePayment, PtaDuePayment};
use App\Services\AlumniDonationService;
use App\Services\AlumniDuesService;
use App\Services\PaymentGatewayService;
use App\Services\PtaDuesPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Http, Log};
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function __construct(private PaymentGatewayService $gateways) {}

    private function gatewayFor(object $school): string
    {
        return $this->gateways->gatewayFor($school);
    }

    private function paystackSecretFor(object $school): string
    {
        return $this->gateways->paystackSecret($school);
    }

    private function paystackPublicFor(object $school): string
    {
        return $this->gateways->paystackPublic($school);
    }

    private function hubtelCredentials(object $school): array
    {
        return $this->gateways->hubtelCredentials($school);
    }

    private function resolveFee(Student $student): float
    {
        $school = $student->school ?? $student->load('school')->school;

        return app(\App\Services\AdmissionFeeService::class)->fee($school);
    }

    private function currentStudent(): Student
    {
        $user = Auth::guard('student_portal')->user();
        return Student::where('user_id', $user->id)->with('school')->firstOrFail();
    }

    /** Show the payment page */
    public function show()
    {
        $student = $this->currentStudent();

        // Already paid, or the school charges no admission fee: move on.
        if (app(\App\Services\AdmissionFeeService::class)->isSettled($student)) {
            return app(AuthController::class)->redirectStudentByStatus($student);
        }

        $school = $student->school;

        return view('student.payment', [
            'student'          => $student,
            'feeGhs'           => $this->resolveFee($student),
            'gateway'          => $this->gatewayFor($school),
            'paystackPublicKey'=> $this->paystackPublicFor($school),
        ]);
    }

    /** Route to the correct gateway */
    public function initialize(Request $request)
    {
        $student = $this->currentStudent();

        // Nothing to pay: never start a gateway charge for a free admission.
        if (! app(\App\Services\AdmissionFeeService::class)->isRequired($student->school)) {
            return app(AuthController::class)->redirectStudentByStatus($student);
        }

        $gateway = $this->gatewayFor($student->school);

        return match ($gateway) {
            'hubtel' => $this->initializeHubtel($request, $student),
            default  => $this->initializePaystack($request, $student),
        };
    }

    private function initializePaystack(Request $request, Student $student)
    {
        $school     = $student->school;
        $secretKey  = $this->paystackSecretFor($school);

        if (empty($secretKey)) {
            return back()->withErrors(['payment' =>
                'Payment is not yet configured. Please contact the admissions office or try again later.'
            ]);
        }

        $request->validate(['email' => 'required|email'], [
            'email.required' => 'Please enter your email address.',
            'email.email'    => 'Please enter a valid email address.',
        ]);

        $email = $request->input('email');
        if (empty($student->email)) {
            $student->update(['email' => $email]);
        }

        $feeGhs    = $this->resolveFee($student);
        $reference = 'ADM-' . $student->id . '-' . strtoupper(Str::random(8));

        AdmissionPayment::updateOrCreate(
            ['student_id' => $student->id, 'status' => 'pending'],
            ['school_id' => $student->school_id, 'reference' => $reference, 'amount' => $feeGhs, 'status' => 'pending']
        );

        try {
            $response = Http::timeout(15)
                ->withToken($secretKey)
                ->post('https://api.paystack.co/transaction/initialize', [
                    'email'        => $email,
                    'amount'       => (int) round($feeGhs * 100),
                    'reference'    => $reference,
                    'currency'     => 'GHS',
                    'callback_url' => route('student.payment.callback'),
                    'metadata'     => [
                        'student_id'   => $student->id,
                        'index_number' => $student->index_number,
                        'school_id'    => $student->school_id,
                        'student_name' => $student->full_name,
                    ],
                ]);
        } catch (\Throwable $e) {
            Log::error('Paystack connection error', ['error' => $e->getMessage()]);
            return back()->withErrors(['payment' =>
                'Could not connect to payment gateway. Please check your internet connection and try again.'
            ]);
        }

        if ($response->successful() && $response->json('status')) {
            return redirect()->away($response->json('data.authorization_url'));
        }

        $errMsg = $response->json('message') ?? 'Payment initialization failed.';
        Log::error('Paystack initialization failed', ['status' => $response->status(), 'response' => $response->json()]);
        return back()->withErrors(['payment' => $errMsg . ' Please try again or contact support.']);
    }

    private function initializeHubtel(Request $request, Student $student)
    {
        $creds = $this->hubtelCredentials($student->school);

        if (empty($creds['id']) || empty($creds['secret'])) {
            return back()->withErrors(['payment' =>
                'Payment is not yet configured. Please contact the admissions office or try again later.'
            ]);
        }

        $request->validate(['email' => 'required|email'], [
            'email.required' => 'Please enter your email address.',
            'email.email'    => 'Please enter a valid email address.',
        ]);

        $email = $request->input('email');
        if (empty($student->email)) {
            $student->update(['email' => $email]);
        }

        $feeGhs    = $this->resolveFee($student);
        $reference = 'ADM-' . $student->id . '-' . strtoupper(Str::random(8));

        AdmissionPayment::updateOrCreate(
            ['student_id' => $student->id, 'status' => 'pending'],
            ['school_id' => $student->school_id, 'reference' => $reference, 'amount' => $feeGhs, 'status' => 'pending']
        );

        try {
            $response = Http::timeout(15)
                ->withBasicAuth($creds['id'], $creds['secret'])
                ->post('https://payproxyapi.hubtel.com/items/initiate', [
                    'totalAmount'           => $feeGhs,
                    'description'           => 'Admission Processing Fee',
                    'callbackUrl'           => route('paystack.webhook'),
                    'returnUrl'             => route('student.payment.callback'),
                    'cancellationUrl'       => route('student.payment'),
                    'merchantAccountNumber' => $creds['merchant'],
                    'clientReference'       => $reference,
                ]);
        } catch (\Throwable $e) {
            Log::error('Hubtel connection error', ['error' => $e->getMessage()]);
            return back()->withErrors(['payment' =>
                'Could not connect to payment gateway. Please check your internet connection and try again.'
            ]);
        }

        if ($response->successful() && strtolower($response->json('status') ?? '') === 'success') {
            return redirect()->away($response->json('data.checkoutUrl'));
        }

        $errMsg = $response->json('message') ?? $response->json('Message') ?? 'Payment initialization failed.';
        Log::error('Hubtel initialization failed', [
            'status'   => $response->status(),
            'body'     => $response->body(),
            'clientId' => $creds['id'],
        ]);
        return back()->withErrors(['payment' => $errMsg . ' Please try again or contact support.']);
    }

    /**
     * Where the gateway sends the payer's browser back to. The query string is
     * only used to find the reference: whether it was paid is asked of the
     * gateway itself, server to server.
     */
    public function callback(Request $request)
    {
        $reference = $request->query('clientReference') ?? $request->query('reference') ?? $request->query('trxref');

        if (!$reference) {
            return redirect()->route('student.login')
                ->withErrors(['index_number' => 'Invalid payment reference. Please log in and try again.']);
        }

        $payment = AdmissionPayment::where('reference', $reference)->first();
        if (!$payment) {
            Log::warning('Admission payment callback: record not found', ['reference' => $reference]);
            return redirect()->route('student.login')->with('info', 'Payment received — please log in to continue.');
        }

        $school  = $this->gateways->schoolOf($payment);
        $gateway = $request->has('clientReference') ? 'hubtel' : 'paystack';

        if ($payment->status !== 'success') {
            $result = $school
                ? $this->gateways->verify($school, $gateway, $reference, (float) $payment->amount)
                : $this->gateways->verifyPaystack(null, $reference, (float) $payment->amount);

            if ($result->isError()) {
                // No answer from the gateway: change nothing; the webhook (or a retry) will settle it.
                return redirect()->route('student.login')
                    ->with('info', 'We are confirming your payment with the payment provider. Please log in again in a few minutes.');
            }

            if ($result->isUnpaid()) {
                $payment->update(['status' => 'failed', 'paystack_data' => $result->data ?: null]);
                return redirect()->route('student.login')
                    ->withErrors(['index_number' => 'Payment was not successful. Please log in and try again.']);
            }

            $this->confirmAdmissionPayment($payment, $result->transactionId, $result->channel ?? $gateway, $result->data);
        }

        // Paid: send them back through login so the session picks up the new admission status.
        Auth::guard('student_portal')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('student.login')
            ->with('success', 'Payment of ' . school_currency() . ' ' . number_format($payment->amount, 2) . ' confirmed! Please log in again to complete your admission form.');
    }

    /**
     * Server-to-server notifications from both gateways, for admission and fee payments.
     *  - Paystack: the body is trusted only with a valid HMAC signature, and the
     *    amount/reference inside it must match our record.
     *  - Hubtel: the body is NOT signed, so it is only a hint — the transaction
     *    is looked up with Hubtel's status API before anything changes.
     */
    public function webhook(Request $request)
    {
        if ($request->has('Data') || $request->has('data.ClientReference')) {
            return $this->hubtelWebhook($request);
        }

        $rawBody   = $request->getContent();
        $reference = (string) $request->input('data.reference', '');
        $payment   = $reference !== '' ? $this->gateways->findPayment($reference) : null;
        $school    = $payment ? $this->gateways->schoolOf($payment) : null;

        $expected = hash_hmac('sha512', $rawBody, $this->gateways->paystackSecret($school));
        if (!hash_equals($expected, (string) $request->header('x-paystack-signature'))) {
            Log::warning('Paystack webhook signature mismatch', ['reference' => $reference]);
            return response('Invalid signature', 400);
        }

        if ($request->input('event') === 'charge.success' && $payment && $payment->status !== 'success') {
            $result = $this->gateways->checkPaystackData((array) $request->input('data'), $reference, (float) $payment->amount);
            if ($result->isPaid()) {
                $this->confirm($payment, $result->transactionId, $result->channel, $result->data);
                Log::info('Paystack webhook processed', ['reference' => $reference]);
            }
        }

        return response('OK', 200);
    }

    private function hubtelWebhook(Request $request)
    {
        $reference = (string) ($request->input('Data.ClientReference') ?? $request->input('data.ClientReference') ?? '');
        $payment   = $reference !== '' ? $this->gateways->findPayment($reference) : null;
        $school    = $payment ? $this->gateways->schoolOf($payment) : null;

        if ($payment && $school && $payment->status !== 'success') {
            $result = $this->gateways->verifyHubtel($school, $reference, (float) $payment->amount);
            if ($result->isPaid()) {
                $this->confirm($payment, $result->transactionId, 'hubtel', $result->data);
                Log::info('Hubtel webhook: payment confirmed', ['reference' => $reference]);
            } else {
                Log::warning('Hubtel webhook: status check did not confirm payment', ['reference' => $reference, 'state' => $result->state]);
            }
        }

        // Always 200 so Hubtel does not retry forever; nothing changes without a confirmed status.
        return response('OK', 200);
    }

    private function confirm(AdmissionPayment|FeePayment|AlumniDuePayment|AlumniDonation|PtaDuePayment $payment, ?string $txId, ?string $channel, array $data): void
    {
        match (true) {
            $payment instanceof FeePayment       => app(FeePaymentController::class)->confirmOnlinePayment($payment, $txId, $channel, $data),
            $payment instanceof AlumniDuePayment => app(AlumniDuesService::class)->confirm($payment, $txId, $channel, $data),
            $payment instanceof AlumniDonation   => app(AlumniDonationService::class)->confirm($payment, $txId, $channel, $data),
            $payment instanceof PtaDuePayment    => app(PtaDuesPaymentService::class)->confirm($payment, $txId, $channel, $data),
            default                              => $this->confirmAdmissionPayment($payment, $txId, $channel, $data),
        };
    }

    /**
     * Mark an admission payment paid exactly once, even if the browser return
     * and the webhook arrive at the same moment. Returns false if it was
     * already confirmed.
     */
    public function confirmAdmissionPayment(AdmissionPayment $payment, ?string $txId, ?string $channel, array $data = []): bool
    {
        return DB::transaction(function () use ($payment, $txId, $channel, $data) {
            $locked = AdmissionPayment::withoutGlobalScopes()->lockForUpdate()->find($payment->id);
            if (!$locked || $locked->status === 'success') {
                return false;
            }

            $locked->update([
                'status'         => 'success',
                'transaction_id' => $txId,
                'channel'        => $channel,
                'paystack_data'  => $data ?: null,
                'paid_at'        => now(),
            ]);

            $student = $locked->student;
            if ($student && $student->admission_status === 'imported') {
                $student->update(['admission_status' => 'form_pending']);
            }

            $payment->setRawAttributes($locked->getAttributes(), true);

            return true;
        });
    }
}
