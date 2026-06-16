<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\{Student, AdmissionPayment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Http, Log};
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    private string $secretKey;

    public function __construct()
    {
        $this->secretKey = config('services.paystack.secret_key', env('PAYSTACK_SECRET_KEY', ''));
    }

    /** Resolve the admission fee from the school record, falling back to env. */
    private function resolveFee(Student $student): float
    {
        $school = $student->school ?? $student->load('school')->school;
        $fee    = (float) ($school?->admission_fee ?? 0);
        return $fee > 0 ? $fee : (float) env('ADMISSION_FEE_GHS', 50.00);
    }

    /** Show the payment page */
    public function show()
    {
        $user    = Auth::guard('student_portal')->user();
        $student = Student::where('user_id', $user->id)->with('school')->firstOrFail();

        // Already paid? redirect based on status
        $paid = AdmissionPayment::where('student_id', $student->id)->where('status','success')->exists();
        if ($paid) {
            return app(AuthController::class)->redirectStudentByStatus($student);
        }

        return view('student.payment', [
            'student'          => $student,
            'feeGhs'           => $this->resolveFee($student),
            'paystackPublicKey'=> config('services.paystack.public_key', env('PAYSTACK_PUBLIC_KEY','')),
        ]);
    }

    /** Initialize Paystack transaction and redirect */
    public function initialize(Request $request)
    {
        // Guard: no secret key configured
        if (empty($this->secretKey)) {
            return back()->withErrors(['payment' =>
                'Payment is not yet configured. Please contact the admissions office or try again later.'
            ]);
        }

        $request->validate([
            'email' => 'required|email',
        ], ['email.required' => 'Please enter your email address.', 'email.email' => 'Please enter a valid email address.']);

        $user    = Auth::guard('student_portal')->user();
        $student = Student::where('user_id', $user->id)->with('school')->firstOrFail();

        $feeGhs     = $this->resolveFee($student);
        $reference  = 'ADM-' . $student->id . '-' . strtoupper(Str::random(8));
        $amountKobo = (int) round($feeGhs * 100);

        // Use email from form — user-provided and validated
        $email = $request->input('email');

        // Save email to student record if not set
        if (empty($student->email)) {
            $student->update(['email' => $email]);
        }

        // Store pending payment record
        AdmissionPayment::updateOrCreate(
            ['student_id' => $student->id, 'status' => 'pending'],
            [
                'school_id' => $student->school_id,
                'reference' => $reference,
                'amount'    => $feeGhs,
                'status'    => 'pending',
            ]
        );

        // Initialize via Paystack API
        try {
            $response = Http::timeout(15)
                ->withToken($this->secretKey)
                ->post('https://api.paystack.co/transaction/initialize', [
                    'email'        => $email,
                    'amount'       => $amountKobo,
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
            $authUrl = $response->json('data.authorization_url');
            return redirect()->away($authUrl);
        }

        $errMsg = $response->json('message') ?? 'Payment initialization failed.';
        Log::error('Paystack initialization failed', [
            'status'   => $response->status(),
            'response' => $response->json(),
        ]);
        return back()->withErrors(['payment' => $errMsg . ' Please try again or contact support.']);
    }

    /** Paystack callback after payment — runs outside auth middleware (SameSite cookie) */
    public function callback(Request $request)
    {
        $reference = $request->get('reference') ?? $request->get('trxref');

        if (!$reference) {
            return redirect()->route('student.login')
                ->withErrors(['index_number' => 'Invalid payment reference. Please log in and try again.']);
        }

        // Verify with Paystack
        try {
            $response = Http::timeout(15)
                ->withToken($this->secretKey)
                ->get("https://api.paystack.co/transaction/verify/{$reference}");
        } catch (\Throwable $e) {
            Log::error('Paystack verify connection error', ['error' => $e->getMessage()]);
            return redirect()->route('student.login')
                ->with('info', 'Payment received — please log in to continue.');
        }

        $data    = $response->json('data') ?? [];
        $status  = $data['status'] ?? 'failed';
        $payment = AdmissionPayment::where('reference', $reference)->first();

        if (!$payment) {
            Log::warning('Paystack callback: payment record not found', ['reference' => $reference]);
            return redirect()->route('student.login')
                ->with('info', 'Payment received — please log in to continue.');
        }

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
                $student->update(['admission_status' => 'form_pending']); // model boot guard prevents downgrade
            }

            // Try to re-authenticate if session was lost during redirect
            $user = Auth::guard('student_portal')->user();
            if (!$user && $student) {
                $user = $student->user;
                if ($user) {
                    Auth::guard('student_portal')->login($user);
                    $request->session()->regenerate();
                }
            }

            // Log out and send to login page
            Auth::guard('student_portal')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('student.login')
                ->with('success', 'Payment of '.school_currency().' ' . number_format($payment->amount, 2) . ' confirmed! Please log in again to complete your admission form.');
        }

        $payment->update(['status' => 'failed', 'paystack_data' => $data]);
        return redirect()->route('student.login')
            ->withErrors(['index_number' => 'Payment was not successful. Please log in and try again.']);
    }

    /** Paystack webhook (server-to-server) */
    public function webhook(Request $request)
    {
        // Verify webhook signature
        $hash = hash_hmac('sha512', $request->getContent(), $this->secretKey);
        if ($hash !== $request->header('x-paystack-signature')) {
            Log::warning('Paystack webhook signature mismatch');
            return response('Invalid signature', 400);
        }

        $event = $request->input('event');
        $data  = $request->input('data');

        if ($event === 'charge.success') {
            $reference = $data['reference'] ?? null;
            $payment   = AdmissionPayment::where('reference', $reference)->first();

            if ($payment && $payment->status !== 'success') {
                $payment->update([
                    'status'         => 'success',
                    'transaction_id' => $data['id'] ?? null,
                    'channel'        => $data['channel'] ?? null,
                    'paystack_data'  => $data,
                    'paid_at'        => now(),
                ]);

                $student = $payment->student;
                if ($student && $student->admission_status === 'imported') {
                    $student->update(['admission_status' => 'form_pending']); // model boot guard prevents downgrade
                }

                Log::info('Paystack webhook processed', ['reference' => $reference]);
            }
        }

        return response('OK', 200);
    }
}
