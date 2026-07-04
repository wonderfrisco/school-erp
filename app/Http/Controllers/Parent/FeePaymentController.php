<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\FeePaymentController as StudentFeePaymentController;
use App\Models\{Student, FeePayment, Guardian, Term};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Http, Log, Session};
use Illuminate\Support\Str;

class FeePaymentController extends Controller
{
    private function activeStudent(): Student
    {
        $userId    = Auth::guard('parent_portal')->id();
        $guardians = Guardian::where('user_id', $userId)->with('student.school')->get();
        $activeGId = Session::get('active_child_guardian_id', $guardians->first()?->id);
        $guardian   = $guardians->firstWhere('id', $activeGId) ?? $guardians->first();
        abort_unless($guardian?->student, 403);
        return $guardian->student;
    }

    private function gatewayFor(object $school): string
    {
        return $school->getSetting('default_payment_gateway', 'paystack');
    }

    private function paystackSecretFor(object $school): string
    {
        $key = $school->getSetting('paystack_secret_key', '');
        return $key ?: config('services.paystack.secret_key', '');
    }

    private function hubtelCredentials(object $school): array
    {
        return [
            'id'     => $school->getSetting('hubtel_client_id', ''),
            'secret' => $school->getSetting('hubtel_client_secret', ''),
        ];
    }

    public function initialize(Request $request)
    {
        $student = $this->activeStudent();
        $school  = $student->school;

        $request->validate([
            'amount'          => 'required|numeric|min:1',
            'term_id'         => 'required|exists:terms,id',
            'email'           => 'required|email',
            'fee_category_id' => 'nullable|exists:fee_categories,id',
        ]);

        $termId     = (int) $request->input('term_id');
        $amount     = round((float) $request->input('amount'), 2);
        $categoryId = $request->input('fee_category_id') ?: null;

        $breakdown = StudentFeePaymentController::categoryBreakdown($student, $termId);
        if ($breakdown['balance'] <= 0) {
            return back()->with('info', 'No outstanding balance for this term.');
        }

        $amount = min($amount, $breakdown['balance']);

        $term      = Term::with('academicYear')->findOrFail($termId);
        $gateway   = $this->gatewayFor($school);
        $reference = 'PFEE-' . $student->id . '-' . strtoupper(Str::random(8));

        FeePayment::updateOrCreate(
            ['student_id' => $student->id, 'term_id' => $termId, 'status' => 'pending'],
            [
                'school_id'        => $student->school_id,
                'academic_year_id' => $term->academic_year_id,
                'fee_category_id'  => $categoryId,
                'reference'        => $reference,
                'amount'           => $amount,
                'gateway'          => $gateway,
                'status'           => 'pending',
            ]
        );

        $email = $request->input('email');

        return match ($gateway) {
            'hubtel' => $this->initializeHubtel($student, $school, $reference, $amount, $email),
            default  => $this->initializePaystack($student, $school, $reference, $amount, $email),
        };
    }

    private function initializePaystack(Student $student, object $school, string $reference, float $amount, string $email)
    {
        $secretKey = $this->paystackSecretFor($school);
        if (empty($secretKey)) return back()->withErrors(['payment' => 'Payment gateway not configured.']);

        try {
            $response = Http::timeout(15)->withToken($secretKey)
                ->post('https://api.paystack.co/transaction/initialize', [
                    'email'        => $email,
                    'amount'       => (int) round($amount * 100),
                    'reference'    => $reference,
                    'currency'     => 'GHS',
                    'callback_url' => route('parent.fees.pay.callback'),
                    'metadata'     => ['type' => 'parent_fee_payment', 'student_id' => $student->id],
                ]);
        } catch (\Throwable $e) {
            Log::error('Parent fee Paystack error', ['error' => $e->getMessage()]);
            return back()->withErrors(['payment' => 'Could not connect to payment gateway.']);
        }

        if ($response->successful() && $response->json('status')) {
            return redirect()->away($response->json('data.authorization_url'));
        }

        return back()->withErrors(['payment' => ($response->json('message') ?? 'Payment failed.') . ' Please try again.']);
    }

    private function initializeHubtel(Student $student, object $school, string $reference, float $amount, string $email)
    {
        $creds = $this->hubtelCredentials($school);
        if (empty($creds['id']) || empty($creds['secret'])) return back()->withErrors(['payment' => 'Payment gateway not configured.']);

        try {
            $response = Http::timeout(15)->withBasicAuth($creds['id'], $creds['secret'])
                ->post('https://payproxyapi.hubtel.com/items/initiate', [
                    'totalAmount'           => $amount,
                    'description'           => 'School Fee Payment (Parent)',
                    'callbackUrl'           => route('paystack.webhook'),
                    'returnUrl'             => route('parent.fees.pay.callback'),
                    'cancellationUrl'       => route('parent.fees'),
                    'merchantAccountNumber' => $creds['id'],
                    'clientReference'       => $reference,
                ]);
        } catch (\Throwable $e) {
            Log::error('Parent fee Hubtel error', ['error' => $e->getMessage()]);
            return back()->withErrors(['payment' => 'Could not connect to payment gateway.']);
        }

        if ($response->successful() && strtolower($response->json('status') ?? '') === 'success') {
            return redirect()->away($response->json('data.checkoutUrl'));
        }

        return back()->withErrors(['payment' => ($response->json('message') ?? 'Payment failed.') . ' Please try again.']);
    }

    public function callback(Request $request)
    {
        if ($request->has('clientReference')) {
            $reference = $request->query('clientReference');
            $status    = strtolower($request->query('status', ''));
        } else {
            $reference = $request->query('reference') ?? $request->query('trxref');
            $status    = null;
        }

        if (!$reference) return redirect()->route('parent.fees')->withErrors(['payment' => 'Invalid payment reference.']);

        $payment = FeePayment::where('reference', $reference)->first();
        if (!$payment) return redirect()->route('parent.fees')->with('info', 'Payment received — balance will update shortly.');

        // Hubtel callback
        if ($request->has('clientReference')) {
            if ($status === 'successful' && $payment->status !== 'success') {
                app(StudentFeePaymentController::class)->createFinanceRecordFromWebhook($payment, 'hubtel');
                $payment->update(['status' => 'success', 'transaction_id' => $request->query('transactionId'), 'channel' => 'hubtel', 'paid_at' => now(), 'receipt_number' => 'ONL-' . str_pad($payment->student_id, 4, '0', STR_PAD_LEFT) . '-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4))]);
                app(StudentFeePaymentController::class)->createFinanceRecordFromWebhook($payment->fresh(), 'hubtel');
                return redirect()->route('parent.fees', ['term_id' => $payment->term_id])->with('success', 'Payment of ' . school_currency() . ' ' . number_format($payment->amount, 2) . ' confirmed!');
            }
            $payment->update(['status' => 'failed']);
            return redirect()->route('parent.fees', ['term_id' => $payment->term_id])->withErrors(['payment' => 'Payment was not successful.']);
        }

        // Paystack callback — verify
        $school    = $payment->student?->school;
        $secretKey = $school ? $this->paystackSecretFor($school) : config('services.paystack.secret_key', '');

        try {
            $response = Http::timeout(15)->withToken($secretKey)
                ->get("https://api.paystack.co/transaction/verify/{$reference}");
        } catch (\Throwable $e) {
            return redirect()->route('parent.fees')->with('info', 'Payment received — balance will update shortly.');
        }

        $data   = $response->json('data') ?? [];
        $pStatus = $data['status'] ?? 'failed';

        if ($pStatus === 'success' && $payment->status !== 'success') {
            $receiptNum = 'ONL-' . str_pad($payment->student_id, 4, '0', STR_PAD_LEFT) . '-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
            $payment->update([
                'status' => 'success', 'transaction_id' => $data['id'] ?? null,
                'channel' => $data['channel'] ?? null, 'gateway_data' => $data,
                'receipt_number' => $receiptNum, 'paid_at' => now(),
            ]);
            app(StudentFeePaymentController::class)->createFinanceRecordFromWebhook($payment->fresh(), $data['channel'] ?? null);
            return redirect()->route('parent.fees', ['term_id' => $payment->term_id])->with('success', 'Payment of ' . school_currency() . ' ' . number_format($payment->amount, 2) . ' confirmed!');
        }

        if ($payment->status === 'success') {
            return redirect()->route('parent.fees', ['term_id' => $payment->term_id])->with('success', 'Payment already confirmed.');
        }

        $payment->update(['status' => 'failed', 'gateway_data' => $data]);
        return redirect()->route('parent.fees', ['term_id' => $payment->term_id])->withErrors(['payment' => 'Payment was not successful.']);
    }
}
