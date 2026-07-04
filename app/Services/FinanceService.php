<?php
namespace App\Services;
use App\Events\PaymentRecorded;
use App\Models\{FinancePayment,FinanceExpense,School};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FinanceService {
    public function recordPayment(array $data): FinancePayment {
        return DB::transaction(function() use ($data) {
            $payment = FinancePayment::create(array_merge($data, [
                'receipt_number' => $this->generateReceiptNumber($data['school_id']),
                'recorded_by'    => Auth::id(),
            ]));

            // Generate PDF receipt — 80mm wide thermal paper, height sized to content
            $school = School::find($data['school_id']);
            $payment->load(['student', 'category', 'term.academicYear', 'recordedBy']);
            $rowCount = 4 + ($payment->student ? 1 : 0) + (!empty($data['notes']) ? 1 : 0);
            $heightPt = round((30 + 3 + $rowCount * 6 + 15 + 10 + 14 + 10) * 2.835);
            $pdf = Pdf::loadView('admin.finance.receipt-pdf', compact('payment', 'school'))
                ->setPaper([0, 0, 226.77, $heightPt], 'portrait')
                ->setOptions(['margin_top' => 0, 'margin_right' => 0, 'margin_bottom' => 0, 'margin_left' => 0, 'isHtml5ParserEnabled' => true]);
            $path = "finance/{$data['school_id']}/receipts/{$payment->receipt_number}.pdf";
            Storage::put($path, $pdf->output());
            $payment->update(['receipt_path' => $path]);

            app(AuditService::class)->log('finance.payment_recorded', $payment, null, [
                'amount'     => $payment->amount,
                'method'     => $payment->payment_method,
                'receipt'    => $payment->receipt_number,
                'payer'      => $payment->payer_name,
                'student_id' => $payment->student_id,
            ]);

            event(new PaymentRecorded($payment));

            return $payment;
        });
    }

    public function recordExpense(array $data): FinanceExpense {
        return DB::transaction(function() use ($data) {
            $expense = FinanceExpense::create(array_merge($data, [
                'recorded_by' => Auth::id(),
            ]));
            app(AuditService::class)->log('finance.expense_recorded', $expense, null, [
                'amount'      => $expense->amount,
                'description' => $expense->description,
                'method'      => $expense->payment_method,
            ]);
            return $expense;
        });
    }

    public function getTermSummary(int $schoolId, int $termId): array {
        return [
            'total_income'  => FinancePayment::active()->where('school_id',$schoolId)->where('term_id',$termId)->sum('amount'),
            'total_expense' => FinanceExpense::where('school_id',$schoolId)->where('term_id',$termId)->sum('amount'),
        ];
    }

    private function generateReceiptNumber(int $schoolId): string {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($schoolId) {
            $school = \App\Models\School::find($schoolId);
            $prefix = $school?->getSetting('receipt_prefix', 'RCP') ?? 'RCP';
            $year = now()->year;
            $last = FinancePayment::withoutSchoolScope()
                ->where('school_id', $schoolId)
                ->where('receipt_number', 'like', "{$prefix}-{$year}-%")
                ->lockForUpdate()
                ->orderByDesc('id')->value('receipt_number');
            $parts = $last ? explode('-', $last) : [];
            $seq   = $parts ? (int)end($parts) + 1 : 1;
            return sprintf('%s-%d-%05d', $prefix, $year, $seq);
        });
    }
}
