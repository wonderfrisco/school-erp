<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\{Student, AdmissionPayment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Http, Log};
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    private function gatewayFor(object $school): string
    {
        return $school->getSetting('default_payment_gateway', 'paystack');
    }

    private function paystackSecretFor(object $school): string
    {
        $key = $school->getSetting('paystack_secret_key', '');
        return $key ?: config('services.paystack.secret_key', '');
    }

    private function paystackPublicFor(object $school): string
    {
        $key = $school->getSetting('paystack_public_key', '');
        return $key ?: config('services.paystack.public_key', '');
    }

    private function hubtelCredentials(object $school): array
    {
        return [
            'id'     => $school->getSetting('hubtel_client_id', ''),
            'secret' => $school->getSetting('hubtel_client_secret', ''),
        ];
    }

    private function resolveFee(Student $student): float
    {
        $school = $student->school ?? $student->load('school')->school;
        $fee    = (float) ($school?->admission_fee ?? 0);
        return $fee > 0 ? $fee : (float) config('school-erp.documents.admission_fee', 50.00);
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

        $paid = AdmissionPayment::where('student_id', $student->id)->where('status', 'success')->exists();
        if ($paid) {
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
                    'merchantAccountNumber' => $creds['id'],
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

    /** Callback after payment redirect (both gateways) */
    public function callback(Request $request)
    {
        if ($request->has('clientReference')) {
            return $this->callbackHubtel($request);
        }
        return $this->callbackPaystack($request);
    }

    private function callbackPaystack(Request $request)
    {
        $reference = $request->query('reference') ?? $request->query('trxref');

        if (!$reference) {
            return redirect()->route('student.login')
                ->withErrors(['index_number' => 'Invalid payment reference. Please log in and try again.']);
        }

        $payment = AdmissionPayment::where('reference', $reference)->first();
        if (!$payment) {
            Log::warning('Paystack callback: payment record not found', ['reference' => $reference]);
            return redirect()->route('student.login')->with('info', 'Payment received — please log in to continue.');
        }

        // Get the school from the payment record to read the correct secret key
        $school    = $payment->student?->school;
        $secretKey = $school ? $this->paystackSecretFor($school)
                             : config('services.paystack.secret_key', '');

        try {
            $response = Http::timeout(15)
                ->withToken($secretKey)
                ->get("https://api.paystack.co/transaction/verify/{$reference}");
        } catch (\Throwable $e) {
            Log::error('Paystack verify connection error', ['error' => $e->getMessage()]);
            return redirect()->route('student.login')->with('info', 'Payment received — please log in to continue.');
        }

        $data   = $response->json('data') ?? [];
        $status = $data['status'] ?? 'failed';

        if ($status === 'success') {
            $payment->update([
                'status'         => 'success',
                'transaction_id' => $data['id'] ?? null,
                'channel'        => $data['channel'] ?? null,
                'paystack_data'  => $data,
                'paid_at'        => now(),
            ]);

            $student = $payment->student;
            if ($student && $student->admission_status === 'imported') {
                $student->update(['admission_status' => 'form_pending']);
            }

            $user = Auth::guard('student_portal')->user();
            if (!$user && $student?->user) {
                Auth::guard('student_portal')->login($student->user);
                $request->session()->regenerate();
            }

            Auth::guard('student_portal')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('student.login')
                ->with('success', 'Payment of ' . school_currency() . ' ' . number_format($payment->amount, 2) . ' confirmed! Please log in again to complete your admission form.');
        }

        $payment->update(['status' => 'failed', 'paystack_data' => $data]);
        return redirect()->route('student.login')
            ->withErrors(['index_number' => 'Payment was not successful. Please log in and try again.']);
    }

    private function callbackHubtel(Request $request)
    {
        $reference = $request->query('clientReference');
        $status    = strtolower($request->query('status', ''));

        if (!$reference) {
            return redirect()->route('student.login')
                ->withErrors(['index_number' => 'Invalid payment reference. Please log in and try again.']);
        }

        $payment = AdmissionPayment::where('reference', $reference)->first();

        if (!$payment) {
            Log::warning('Hubtel callback: payment record not found', ['reference' => $reference]);
            return redirect()->route('student.login')->with('info', 'Payment received — please log in to continue.');
        }

        if ($status === 'successful') {
            $payment->update([
                'status'         => 'success',
                'transaction_id' => $request->query('transactionId'),
                'channel'        => 'hubtel',
                'paid_at'        => now(),
            ]);

            $student = $payment->student;
            if ($student && $student->admission_status === 'imported') {
                $student->update(['admission_status' => 'form_pending']);
            }

            $user = Auth::guard('student_portal')->user();
            if (!$user && $student?->user) {
                Auth::guard('student_portal')->login($student->user);
                $request->session()->regenerate();
            }

            Auth::guard('student_portal')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('student.login')
                ->with('success', 'Payment of ' . school_currency() . ' ' . number_format($payment->amount, 2) . ' confirmed! Please log in again to complete your admission form.');
        }

        $payment->update(['status' => 'failed']);
        return redirect()->route('student.login')
            ->withErrors(['index_number' => 'Payment was not successful. Please log in and try again.']);
    }

    /** Server-to-server webhook (Paystack + Hubtel) — handles both admission and fee payments */
    public function webhook(Request $request)
    {
        // Hubtel server-to-server callback
        if ($request->has('Data') || $request->has('data')) {
            $reference = $request->input('Data.ClientReference') ?? $request->input('data.ClientReference');
            $status    = strtolower($request->input('Data.Status') ?? $request->input('ResponseCode', ''));
            $txId      = $request->input('Data.TransactionId') ?? $request->input('data.TransactionId');

            if ($reference && in_array($status, ['successful', '0000'])) {
                if (str_starts_with($reference, 'FEE-')) {
                    $this->webhookFeePayment($reference, $txId, 'hubtel');
                } else {
                    $this->webhookAdmissionPayment($reference, $txId);
                }
            }

            return response('OK', 200);
        }

        // Paystack server-to-server webhook
        $rawBody   = $request->getContent();
        $reference = $request->input('data.reference');

        // Resolve the payment record (either admission or fee) to get the school's secret key
        $payment = null;
        $school  = null;
        if ($reference) {
            if (str_starts_with($reference, 'FEE-')) {
                $payment = \App\Models\FeePayment::where('reference', $reference)->first();
            } else {
                $payment = AdmissionPayment::where('reference', $reference)->first();
            }
            $school = $payment?->student?->school;
        }

        $secretKey = $school ? $this->paystackSecretFor($school)
                             : config('services.paystack.secret_key', '');

        $hash = hash_hmac('sha512', $rawBody, $secretKey);
        if ($hash !== $request->header('x-paystack-signature')) {
            Log::warning('Paystack webhook signature mismatch');
            return response('Invalid signature', 400);
        }

        if ($request->input('event') === 'charge.success') {
            $data = $request->input('data');
            if ($payment && $payment->status !== 'success') {
                if ($payment instanceof \App\Models\FeePayment) {
                    $receiptNum = 'ONL-' . str_pad($payment->student_id, 4, '0', STR_PAD_LEFT)
                                . '-' . now()->format('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4));
                    $payment->update([
                        'status'         => 'success',
                        'transaction_id' => $data['id'] ?? null,
                        'channel'        => $data['channel'] ?? null,
                        'gateway_data'   => $data,
                        'receipt_number' => $receiptNum,
                        'paid_at'        => now(),
                    ]);
                    app(FeePaymentController::class)->createFinanceRecordFromWebhook($payment, $data['channel'] ?? null);
                } else {
                    $payment->update([
                        'status'         => 'success',
                        'transaction_id' => $data['id'] ?? null,
                        'channel'        => $data['channel'] ?? null,
                        'paystack_data'  => $data,
                        'paid_at'        => now(),
                    ]);
                    $student = $payment->student;
                    if ($student && $student->admission_status === 'imported') {
                        $student->update(['admission_status' => 'form_pending']);
                    }
                }
                Log::info('Paystack webhook processed', ['reference' => $reference, 'type' => $payment instanceof \App\Models\FeePayment ? 'fee' : 'admission']);
            }
        }

        return response('OK', 200);
    }

    private function webhookAdmissionPayment(string $reference, ?string $txId): void
    {
        $payment = AdmissionPayment::where('reference', $reference)->first();
        if ($payment && $payment->status !== 'success') {
            $payment->update([
                'status'         => 'success',
                'transaction_id' => $txId,
                'channel'        => 'hubtel',
                'paid_at'        => now(),
            ]);
            $student = $payment->student;
            if ($student && $student->admission_status === 'imported') {
                $student->update(['admission_status' => 'form_pending']);
            }
            Log::info('Hubtel webhook: admission payment', ['reference' => $reference]);
        }
    }

    private function webhookFeePayment(string $reference, ?string $txId, string $channel): void
    {
        $payment = \App\Models\FeePayment::where('reference', $reference)->first();
        if ($payment && $payment->status !== 'success') {
            $receiptNum = 'ONL-' . str_pad($payment->student_id, 4, '0', STR_PAD_LEFT)
                        . '-' . now()->format('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4));
            $payment->update([
                'status'         => 'success',
                'transaction_id' => $txId,
                'channel'        => $channel,
                'receipt_number' => $receiptNum,
                'paid_at'        => now(),
            ]);

            // Create FinancePayment so admin dashboard picks it up
            app(FeePaymentController::class)->createFinanceRecordFromWebhook($payment, $channel);

            Log::info('Hubtel webhook: fee payment', ['reference' => $reference]);
        }
    }
}
