<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\{Student, FeePayment, FeeCategory, FeeSchedule, FinanceCategory, FinancePayment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Http, Log};
use Illuminate\Support\Str;

class FeePaymentController extends Controller
{
    // ── Helpers ───────────────────────────────────────────────────

    private function currentStudent(): Student
    {
        $user = Auth::guard('student_portal')->user();
        return Student::where('user_id', $user->id)->with('school')->firstOrFail();
    }

    private function gatewayFor(object $school): string
    {
        return $school->getSetting('default_payment_gateway', 'paystack');
    }

    private function paystackSecretFor(object $school): string
    {
        $key = $school->getSetting('paystack_secret_key', '');
        return $key ?: config('services.paystack.secret_key', env('PAYSTACK_SECRET_KEY', ''));
    }

    private function hubtelCredentials(object $school): array
    {
        return [
            'id'     => $school->getSetting('hubtel_client_id', ''),
            'secret' => $school->getSetting('hubtel_client_secret', ''),
        ];
    }

    /**
     * Build per-category breakdown: what's billed, what's paid, what remains.
     * Returns collection sorted by: compulsory first, then smallest remaining first.
     */
    public static function categoryBreakdown(Student $student, int $termId): array
    {
        $schedules = FeeSchedule::where('term_id', $termId)
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('class_id', $student->class_id)->orWhereNull('class_id'))
            ->with('feeCategory')
            ->get();

        // Manual payments without a fee_payment_id (office payments)
        $manualPaid = FinancePayment::where('student_id', $student->id)
            ->where('term_id', $termId)
            ->whereNull('fee_payment_id')
            ->active()
            ->sum('amount');

        // Online payments — load allocations
        $onlineAllocations = DB::table('finance_payments')
            ->whereNotNull('fee_payment_id')
            ->where('student_id', $student->id)
            ->where('term_id', $termId)
            ->whereNull('voided_at')
            ->select('finance_category_id', DB::raw('SUM(amount) as total'))
            ->groupBy('finance_category_id')
            ->pluck('total', 'finance_category_id');

        $items = [];
        $totalBilled = 0;
        $totalPaid   = 0;

        foreach ($schedules as $sch) {
            $cat = $sch->feeCategory;
            if (!$cat) continue;

            $finCat = FinanceCategory::where('school_id', $student->school_id)
                ->where('name', $cat->name)->first();
            $paidForCat = $finCat ? (float) ($onlineAllocations[$finCat->id] ?? 0) : 0;

            $billed    = (float) $sch->amount;
            $remaining = max(0, $billed - $paidForCat);

            $items[] = [
                'fee_category_id' => $cat->id,
                'name'            => $cat->name,
                'billed'          => $billed,
                'paid'            => $paidForCat,
                'remaining'       => $remaining,
                'is_compulsory'   => (bool) $cat->is_compulsory,
            ];

            $totalBilled += $billed;
            $totalPaid   += $paidForCat;
        }

        // Add unallocated manual payments to total paid
        $totalPaid += (float) $manualPaid;

        // Sort: compulsory first, then smallest remaining first
        usort($items, function ($a, $b) {
            if ($a['is_compulsory'] !== $b['is_compulsory']) {
                return $b['is_compulsory'] <=> $a['is_compulsory'];
            }
            return $a['remaining'] <=> $b['remaining'];
        });

        return [
            'items'       => $items,
            'totalBilled' => $totalBilled,
            'totalPaid'   => $totalPaid,
            'balance'     => max(0, $totalBilled - $totalPaid),
        ];
    }

    // ── Initialize ───────────────────────────────────────────────

    public function initialize(Request $request)
    {
        $student = $this->currentStudent();
        $school  = $student->school;

        $request->validate([
            'amount'          => 'required|numeric|min:' . (school_setting('partial_payment_minimum', 1)),
            'term_id'         => 'required|exists:terms,id',
            'email'           => 'required|email',
            'fee_category_id' => 'nullable|exists:fee_categories,id',
        ]);

        $termId     = (int) $request->input('term_id');
        $amount     = round((float) $request->input('amount'), 2);
        $categoryId = $request->input('fee_category_id') ?: null;

        $breakdown = self::categoryBreakdown($student, $termId);
        if ($breakdown['balance'] <= 0) {
            return back()->with('info', 'No outstanding balance for this term.');
        }

        $amount = min($amount, $breakdown['balance']);

        $term      = \App\Models\Term::with('academicYear')->findOrFail($termId);
        $gateway   = $this->gatewayFor($school);
        $reference = 'FEE-' . $student->id . '-' . strtoupper(Str::random(8));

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
        if (empty($secretKey)) {
            return back()->withErrors(['payment' => 'Payment gateway not configured. Please contact the school.']);
        }

        try {
            $response = Http::timeout(15)
                ->withToken($secretKey)
                ->post('https://api.paystack.co/transaction/initialize', [
                    'email'        => $email,
                    'amount'       => (int) round($amount * 100),
                    'reference'    => $reference,
                    'currency'     => 'GHS',
                    'callback_url' => route('student.fees.pay.callback'),
                    'metadata'     => [
                        'type'         => 'fee_payment',
                        'student_id'   => $student->id,
                        'school_id'    => $student->school_id,
                        'student_name' => $student->full_name,
                    ],
                ]);
        } catch (\Throwable $e) {
            Log::error('Fee payment Paystack error', ['error' => $e->getMessage()]);
            return back()->withErrors(['payment' => 'Could not connect to payment gateway. Please try again.']);
        }

        if ($response->successful() && $response->json('status')) {
            return redirect()->away($response->json('data.authorization_url'));
        }

        Log::error('Fee payment Paystack init failed', ['status' => $response->status(), 'response' => $response->json()]);
        return back()->withErrors(['payment' => ($response->json('message') ?? 'Payment initialization failed.') . ' Please try again.']);
    }

    private function initializeHubtel(Student $student, object $school, string $reference, float $amount, string $email)
    {
        $creds = $this->hubtelCredentials($school);
        if (empty($creds['id']) || empty($creds['secret'])) {
            return back()->withErrors(['payment' => 'Payment gateway not configured. Please contact the school.']);
        }

        try {
            $response = Http::timeout(15)
                ->withBasicAuth($creds['id'], $creds['secret'])
                ->post('https://payproxyapi.hubtel.com/items/initiate', [
                    'totalAmount'           => $amount,
                    'description'           => 'School Fee Payment',
                    'callbackUrl'           => route('paystack.webhook'), // shared webhook handles both Paystack & Hubtel
                    'returnUrl'             => route('student.fees.pay.callback'),
                    'cancellationUrl'       => route('student.fees'),
                    'merchantAccountNumber' => $creds['id'],
                    'clientReference'       => $reference,
                ]);
        } catch (\Throwable $e) {
            Log::error('Fee payment Hubtel error', ['error' => $e->getMessage()]);
            return back()->withErrors(['payment' => 'Could not connect to payment gateway. Please try again.']);
        }

        if ($response->successful() && strtolower($response->json('status') ?? '') === 'success') {
            return redirect()->away($response->json('data.checkoutUrl'));
        }

        Log::error('Fee payment Hubtel init failed', ['status' => $response->status(), 'body' => $response->body()]);
        return back()->withErrors(['payment' => ($response->json('message') ?? 'Payment initialization failed.') . ' Please try again.']);
    }

    // ── Callbacks ────────────────────────────────────────────────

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
            return redirect()->route('student.fees')->withErrors(['payment' => 'Invalid payment reference.']);
        }

        $payment = FeePayment::where('reference', $reference)->first();
        if (!$payment) {
            return redirect()->route('student.fees')->with('info', 'Payment received — your balance will update shortly.');
        }

        $school    = $payment->student?->school;
        $secretKey = $school ? $this->paystackSecretFor($school)
                             : config('services.paystack.secret_key', env('PAYSTACK_SECRET_KEY', ''));

        try {
            $response = Http::timeout(15)
                ->withToken($secretKey)
                ->get("https://api.paystack.co/transaction/verify/{$reference}");
        } catch (\Throwable $e) {
            Log::error('Fee payment verify error', ['error' => $e->getMessage()]);
            return redirect()->route('student.fees')->with('info', 'Payment received — your balance will update shortly.');
        }

        $data   = $response->json('data') ?? [];
        $status = $data['status'] ?? 'failed';

        if ($status === 'success' && $payment->status !== 'success') {
            $this->markSuccess($payment, $data['id'] ?? null, $data['channel'] ?? null, $data);

            $msg = 'Payment of ' . school_currency() . ' ' . number_format($payment->amount, 2) . ' confirmed!';

            return redirect()->route('student.fees', ['term_id' => $payment->term_id])
                ->with('success', $msg);
        }

        if ($payment->status === 'success') {
            return redirect()->route('student.fees', ['term_id' => $payment->term_id])
                ->with('success', 'Payment already confirmed.');
        }

        $payment->update(['status' => 'failed', 'gateway_data' => $data]);
        return redirect()->route('student.fees', ['term_id' => $payment->term_id])
            ->withErrors(['payment' => 'Payment was not successful. Please try again.']);
    }

    private function callbackHubtel(Request $request)
    {
        $reference = $request->query('clientReference');
        $status    = strtolower($request->query('status', ''));

        if (!$reference) {
            return redirect()->route('student.fees')->withErrors(['payment' => 'Invalid payment reference.']);
        }

        $payment = FeePayment::where('reference', $reference)->first();
        if (!$payment) {
            return redirect()->route('student.fees')->with('info', 'Payment received — your balance will update shortly.');
        }

        if ($status === 'successful' && $payment->status !== 'success') {
            $this->markSuccess($payment, $request->query('transactionId'), 'hubtel', null);
            return redirect()->route('student.fees', ['term_id' => $payment->term_id])
                ->with('success', 'Payment of ' . school_currency() . ' ' . number_format($payment->amount, 2) . ' confirmed!');
        }

        if ($payment->status !== 'success') {
            $payment->update(['status' => 'failed']);
        }
        return redirect()->route('student.fees', ['term_id' => $payment->term_id])
            ->withErrors(['payment' => 'Payment was not successful. Please try again.']);
    }

    // ── Mark Success + Allocate ──────────────────────────────────

    private function markSuccess(FeePayment $payment, ?string $txId, ?string $channel, ?array $data): void
    {
        $receiptNum = 'ONL-' . str_pad($payment->student_id, 4, '0', STR_PAD_LEFT)
                    . '-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));

        $payment->update([
            'status'         => 'success',
            'transaction_id' => $txId,
            'channel'        => $channel,
            'gateway_data'   => $data,
            'receipt_number' => $receiptNum,
            'paid_at'        => now(),
        ]);

        try {
            $this->allocateAndCreateFinanceRecords($payment, $channel);
        } catch (\Throwable $e) {
            Log::error('Failed to allocate fee payment', [
                'fee_payment_id' => $payment->id,
                'error'          => $e->getMessage(),
            ]);
        }

        try {
            app(\App\Services\AuditService::class)->log('finance.online_payment', $payment, null, [
                'amount'   => $payment->amount,
                'gateway'  => $payment->gateway,
                'channel'  => $channel,
                'receipt'  => $receiptNum,
                'student'  => $payment->student?->full_name,
            ], "Online payment of " . number_format($payment->amount, 2) . " via " . ucfirst($payment->gateway));
        } catch (\Throwable $e) {}
    }

    public function createFinanceRecordFromWebhook(FeePayment $payment, ?string $channel): void
    {
        try {
            $this->allocateAndCreateFinanceRecords($payment, $channel);
        } catch (\Throwable $e) {
            Log::error('Webhook: failed to allocate fee payment', [
                'fee_payment_id' => $payment->id,
                'error'          => $e->getMessage(),
            ]);
        }
    }

    /**
     * Smart allocation: spread payment across fee categories.
     * Creates one FinancePayment per category that receives money.
     */
    private function allocateAndCreateFinanceRecords(FeePayment $payment, ?string $channel): void
    {
        if (FinancePayment::where('fee_payment_id', $payment->id)->exists()) {
            return;
        }

        $student   = $payment->student;
        $method    = $this->mapChannelToMethod($channel, $payment->gateway);
        $breakdown = self::categoryBreakdown($student, $payment->term_id);
        $items     = $breakdown['items'];

        // Build allocation order: if a specific category was chosen, put it first
        if ($payment->fee_category_id) {
            usort($items, function ($a, $b) use ($payment) {
                $aSelected = $a['fee_category_id'] == $payment->fee_category_id ? 0 : 1;
                $bSelected = $b['fee_category_id'] == $payment->fee_category_id ? 0 : 1;
                if ($aSelected !== $bSelected) return $aSelected <=> $bSelected;
                if ($a['is_compulsory'] !== $b['is_compulsory']) return $b['is_compulsory'] <=> $a['is_compulsory'];
                return $a['remaining'] <=> $b['remaining'];
            });
        }

        $amountLeft   = (float) $payment->amount;
        $allocations  = [];
        $receiptBase  = $payment->receipt_number;

        foreach ($items as $i => $item) {
            if ($amountLeft <= 0) break;
            if ($item['remaining'] <= 0) continue;

            $allocate  = min($item['remaining'], $amountLeft);
            $amountLeft -= $allocate;

            $finCat = FinanceCategory::firstOrCreate(
                ['school_id' => $payment->school_id, 'name' => $item['name']],
                ['type' => 'income', 'is_active' => true]
            );

            $receiptNum = count($items) > 1
                ? $receiptBase . '-' . ($i + 1)
                : $receiptBase;

            FinancePayment::create([
                'school_id'           => $payment->school_id,
                'finance_category_id' => $finCat->id,
                'term_id'             => $payment->term_id,
                'academic_year_id'    => $payment->academic_year_id,
                'receipt_number'      => $receiptNum,
                'payer_name'          => $student?->full_name,
                'student_id'          => $payment->student_id,
                'amount'              => $allocate,
                'payment_method'      => $method,
                'payment_date'        => $payment->paid_at ?? now(),
                'notes'               => 'Online payment via ' . ucfirst($payment->gateway)
                                       . ' (Ref: ' . $payment->reference . ')',
                'fee_payment_id'      => $payment->id,
                'recorded_by'         => $student?->user_id ?? 1,
            ]);

            $allocations[] = [
                'category' => $item['name'],
                'amount'   => $allocate,
            ];
        }

        // Store allocation breakdown on the fee payment for display
        $payment->update([
            'gateway_data' => array_merge($payment->gateway_data ?? [], [
                '_allocations' => $allocations,
            ]),
        ]);
    }

    private function describeAllocations(FeePayment $payment): array
    {
        return FinancePayment::where('fee_payment_id', $payment->id)
            ->with('category')
            ->get()
            ->map(fn ($fp) => [
                'category' => $fp->category?->name ?? 'Fee Payment',
                'amount'   => (float) $fp->amount,
            ])
            ->toArray();
    }

    public function receipt(FeePayment $payment)
    {
        $student = $this->currentStudent();
        if ($payment->student_id !== $student->id || $payment->status !== 'success') {
            abort(403);
        }

        $allocations = FinancePayment::where('fee_payment_id', $payment->id)->with('category')->get();
        $school = $student->school;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('student.fee-receipt-pdf', compact('payment', 'allocations', 'student', 'school'))
            ->setPaper([0, 0, 226.77, 600], 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true]);

        return $pdf->stream("receipt-{$payment->receipt_number}.pdf");
    }

    private function mapChannelToMethod(?string $channel, string $gateway): string
    {
        $ch = strtolower($channel ?? '');

        if (in_array($ch, ['card', 'visa', 'mastercard'])) return 'card';
        if (in_array($ch, ['mobile_money', 'momo', 'mtn', 'vodafone', 'airteltigo'])) return 'mobile_money';
        if (in_array($ch, ['bank', 'bank_transfer'])) return 'bank_transfer';

        return $gateway === 'hubtel' ? 'mobile_money' : 'mobile_money';
    }
}
