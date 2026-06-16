<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\FeeCategory;
use App\Models\FeeSchedule;
use App\Models\FinanceCategory;
use App\Models\FinanceExpense;
use App\Models\FinancePayment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use App\Services\AuditService;
use App\Services\FinanceService;
use Illuminate\Http\Request;
use App\Exports\FinanceExpensesExport;
use App\Exports\FinancePaymentsExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FinanceController extends Controller
{
    public function __construct(
        private FinanceService $finance,
        private AuditService $audit,
    ) {}

    // ── Shared helpers ─────────────────────────────────────────────────────

    private function termsJson($terms): string
    {
        return $terms->map(fn($t) => [
            'id'      => $t->id,
            'year_id' => $t->academic_year_id,
            'name'    => $t->name,
            'active'  => (bool) $t->is_active,
        ])->values()->toJson();
    }

    // ── Finance Dashboard ──────────────────────────────────────────────────

    public function index(Request $request)
    {
        $this->authorize('view_finance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms         = Term::with('academicYear')->orderByDesc('id')->get();
        $termsJson     = $this->termsJson($terms);
        $categories    = FinanceCategory::where('is_active', true)->orderBy('type')->orderBy('name')->get();

        $activeTerm   = $terms->firstWhere('is_active', true);
        $selectedTerm = $request->has('term_id')
            ? ($request->term_id ? Term::with('academicYear')->find($request->term_id) : null)
            : $activeTerm;
        $yearId = $selectedTerm?->academic_year_id
            ?? ($request->year_id ?: $academicYears->firstWhere('is_active', true)?->id);

        $summary = $selectedTerm
            ? $this->finance->getTermSummary(auth()->user()->school_id, $selectedTerm->id)
            : ['total_income' => 0, 'total_expense' => 0];

        // Only count non-voided payments in summary
        if ($selectedTerm) {
            $summary['total_income'] = FinancePayment::active()
                ->where('term_id', $selectedTerm->id)
                ->sum('amount');
        }

        $payments = FinancePayment::with(['category', 'student', 'recordedBy', 'voidedBy'])
            ->when($selectedTerm, fn($q) => $q->where('term_id', $selectedTerm->id))
            ->when($request->search, fn($q) => $q
                ->where('payer_name', 'like', "%{$request->search}%")
                ->orWhere('receipt_number', 'like', "%{$request->search}%")
                ->orWhereHas('student', fn($sq) => $sq->where('full_name', 'like', "%{$request->search}%")))
            ->when($request->category_id, fn($q) => $q->where('finance_category_id', $request->category_id))
            ->when($request->method, fn($q) => $q->where('payment_method', $request->method))
            ->when($request->status === 'voided', fn($q) => $q->voided())
            ->when($request->status !== 'voided', fn($q) => $q->active())
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $expenses = FinanceExpense::with(['category', 'recordedBy'])
            ->when($selectedTerm, fn($q) => $q->where('term_id', $selectedTerm->id))
            ->when($request->exp_search, fn($q) => $q->where('description', 'like', "%{$request->exp_search}%"))
            ->when($request->exp_cat,    fn($q) => $q->where('finance_category_id', $request->exp_cat))
            ->when($request->exp_method, fn($q) => $q->where('payment_method', $request->exp_method))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(25, ['*'], 'exp_page')
            ->withQueryString();

        $expenseByCategory = $selectedTerm
            ? FinanceExpense::with('category')
                ->where('term_id', $selectedTerm->id)
                ->selectRaw('finance_category_id, SUM(amount) as total')
                ->groupBy('finance_category_id')
                ->orderByDesc('total')
                ->limit(5)
                ->get()
                ->map(fn($r) => ['name' => $r->category?->name ?? 'Uncategorised', 'total' => (float) $r->total])
            : collect();

        // Students for the payment form (active, for this school)
        $students = Student::where('is_active', true)->orderBy('full_name')->get(['id', 'full_name', 'index_number']);

        return view('admin.finance.index', compact(
            'academicYears', 'terms', 'termsJson', 'yearId',
            'categories', 'activeTerm', 'selectedTerm', 'summary',
            'payments', 'expenses', 'expenseByCategory', 'students'
        ));
    }

    public function storePayment(Request $request)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'finance_category_id' => 'required|exists:finance_categories,id',
            'term_id'             => 'required|exists:terms,id',
            'academic_year_id'    => 'required|exists:academic_years,id',
            'payer_name'          => 'required|string|max:255',
            'student_id'          => 'nullable|exists:students,id',
            'amount'              => 'required|numeric|min:0.01',
            'payment_method'      => 'required|in:' . implode(',', array_keys(FinancePayment::PAYMENT_METHODS)),
            'payment_date'        => 'required|date|before_or_equal:today',
            'notes'               => 'nullable|string|max:500',
        ]);

        $data['school_id'] = auth()->user()->school_id;
        $payment = $this->finance->recordPayment($data);

        return back()->with('success', "Payment recorded. Receipt: {$payment->receipt_number}");
    }

    public function voidPayment(Request $request, FinancePayment $payment)
    {
        $this->authorize('manage_finance');

        $request->validate([
            'void_reason' => 'required|string|max:500',
        ]);

        if ($payment->isVoided()) {
            return back()->withErrors(['error' => 'Payment is already voided.']);
        }

        $payment->update([
            'voided_at'   => now(),
            'voided_by'   => auth()->id(),
            'void_reason' => $request->void_reason,
        ]);

        $this->audit->log('finance.payment_voided', $payment);

        return back()->with('success', "Receipt {$payment->receipt_number} has been voided.");
    }

    public function storeExpense(Request $request)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'finance_category_id' => 'required|exists:finance_categories,id',
            'term_id'             => 'required|exists:terms,id',
            'academic_year_id'    => 'required|exists:academic_years,id',
            'description'         => 'required|string|max:500',
            'amount'              => 'required|numeric|min:0.01',
            'payment_method'      => 'required|in:' . implode(',', array_keys(FinancePayment::PAYMENT_METHODS)),
            'expense_date'        => 'required|date|before_or_equal:today',
            'attachment'          => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $data['school_id'] = auth()->user()->school_id;

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->file('attachment')
                ->store("finance/{$data['school_id']}/expenses", 'private');
        }

        $expense = $this->finance->recordExpense($data);

        return back()->with('success', school_currency() . ' ' . number_format($expense->amount, 2) . ' expense recorded.');
    }

    public function updateExpense(Request $request, FinanceExpense $expense)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'finance_category_id' => 'required|exists:finance_categories,id',
            'description'         => 'required|string|max:500',
            'amount'              => 'required|numeric|min:0.01',
            'payment_method'      => 'required|in:' . implode(',', array_keys(FinancePayment::PAYMENT_METHODS)),
            'expense_date'        => 'required|date|before_or_equal:today',
        ]);

        $expense->update($data);
        $this->audit->log('finance.expense_updated', $expense);

        return back()->with('success', 'Expense updated.');
    }

    public function destroyExpense(FinanceExpense $expense)
    {
        $this->authorize('manage_finance');
        $expense->delete();
        $this->audit->log('finance.expense_deleted', $expense);

        return back()->with('success', 'Expense deleted.');
    }

    public function serveReceipt(FinancePayment $payment)
    {
        $this->authorize('view_finance');

        $payment->load(['student', 'category', 'term.academicYear', 'recordedBy']);
        $school = current_school();

        $this->audit->log('finance.receipt_viewed', $payment);

        // Row count drives height: header ~30mm + rules + each row ~6mm + amount + sig + footer
        $rowCount = 4 // payer, category, term, year, method (always present)
            + ($payment->student   ? 1 : 0)
            + ($payment->notes     ? 1 : 0);
        $heightPt = 30 * 2.835           // header block
                  + 3  * 2.835           // rules/dash
                  + $rowCount * 6 * 2.835 // data rows
                  + 15 * 2.835           // amount block
                  + 10 * 2.835           // signature
                  + 14 * 2.835           // footer + double rule
                  + 10 * 2.835;          // bottom breathing room

        $pdf = Pdf::loadView('admin.finance.receipt-pdf', compact('payment', 'school'))
            ->setPaper([0, 0, 226.77, round($heightPt)], 'portrait')
            ->setOptions(['margin_top' => 0, 'margin_right' => 0, 'margin_bottom' => 0, 'margin_left' => 0, 'isHtml5ParserEnabled' => true]);

        $filename = "receipt-{$payment->receipt_number}.pdf";
        return $pdf->stream($filename);
    }

    // ── Finance Categories ─────────────────────────────────────────────────

    public function categories()
    {
        $this->authorize('manage_finance');
        $categories = FinanceCategory::orderBy('type')->orderBy('name')->get();
        return view('admin.finance.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'name'        => 'required|string|max:150',
            'type'        => 'required|in:income,expense',
            'description' => 'nullable|string|max:500',
        ]);

        FinanceCategory::create(array_merge($data, [
            'school_id' => auth()->user()->school_id,
            'is_active' => true,
        ]));

        return back()->with('success', "Category '{$data['name']}' created.");
    }

    public function updateCategory(Request $request, FinanceCategory $category)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'name'        => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
        ]);

        $category->update($data);

        return back()->with('success', "Category updated.");
    }

    public function toggleCategory(FinanceCategory $category)
    {
        $this->authorize('manage_finance');
        $category->update(['is_active' => !$category->is_active]);

        return back()->with('success', $category->is_active ? 'Category activated.' : 'Category deactivated.');
    }

    public function destroyCategory(FinanceCategory $category)
    {
        $this->authorize('manage_finance');

        if ($category->payments()->exists() || $category->expenses()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete a category that has transactions. Deactivate it instead.']);
        }

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    // ── Reports ────────────────────────────────────────────────────────────

    public function reports(Request $request)
    {
        $this->authorize('view_finance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms         = Term::with('academicYear')->orderByDesc('id')->get();
        $termsJson     = $this->termsJson($terms);

        $activeTerm   = $terms->firstWhere('is_active', true);
        $selectedTerm = $request->term_id ? Term::with('academicYear')->find($request->term_id) : $activeTerm;
        $yearId       = $selectedTerm?->academic_year_id ?? $academicYears->firstWhere('is_active', true)?->id;
        $termId       = $selectedTerm?->id;

        $incomeByCategory = $expenseByCategory = $dailyIncome = $monthlyCollection = collect();
        $topDefaulters    = collect();
        $totalIncome      = $totalExpense = 0;

        if ($termId) {
            $incomeByCategory = FinancePayment::active()
                ->where('term_id', $termId)
                ->selectRaw('finance_category_id, SUM(amount) as total')
                ->groupBy('finance_category_id')
                ->with('category')
                ->get();

            $expenseByCategory = FinanceExpense::where('term_id', $termId)
                ->selectRaw('finance_category_id, SUM(amount) as total')
                ->groupBy('finance_category_id')
                ->with('category')
                ->get();

            $dailyIncome = FinancePayment::active()
                ->where('term_id', $termId)
                ->selectRaw('payment_date, SUM(amount) as total')
                ->groupBy('payment_date')
                ->orderBy('payment_date')
                ->get();

            $monthlyCollection = FinancePayment::active()
                ->where('term_id', $termId)
                ->selectRaw("DATE_FORMAT(payment_date, '%Y-%m') as month, SUM(amount) as total")
                ->groupBy('month')
                ->orderBy('month')
                ->get();

            $totalIncome  = $incomeByCategory->sum('total');
            $totalExpense = $expenseByCategory->sum('total');

            // Top defaulters: students with outstanding balances in any class this term
            $paidMap = FinancePayment::active()
                ->where('term_id', $termId)
                ->whereNotNull('student_id')
                ->selectRaw('student_id, SUM(amount) as paid')
                ->groupBy('student_id')
                ->pluck('paid', 'student_id');

            if ($paidMap->isNotEmpty()) {
                $topDefaulters = Student::whereIn('id', $paidMap->keys())
                    ->with('class')
                    ->get()
                    ->map(fn($s) => [
                        'student' => $s,
                        'paid'    => (float) ($paidMap[$s->id] ?? 0),
                    ])
                    ->sortByDesc('paid')
                    ->take(10)
                    ->values();
            }
        }

        return view('admin.finance.reports', compact(
            'academicYears', 'terms', 'termsJson', 'yearId',
            'selectedTerm', 'termId',
            'incomeByCategory', 'expenseByCategory', 'dailyIncome',
            'monthlyCollection', 'totalIncome', 'totalExpense', 'topDefaulters'
        ));
    }

    /** Resolve export term: specific term, null (All Terms), or active term fallback. */
    private function resolveExportTerm(Request $request): ?Term
    {
        if ($request->has('term_id')) {
            return $request->term_id ? Term::find($request->term_id) : null;
        }
        return Term::where('is_active', true)->first();
    }

    public function exportExcel(Request $request)
    {
        $this->authorize('export_finance');
        $term    = $this->resolveExportTerm($request);
        $filters = $this->resolveExportFilters($request);

        $spreadsheet = (new FinancePaymentsExport($term, $filters))->build();

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->setIncludeCharts(true);

        $slug = $term ? str_replace([' ', '/'], '-', strtolower($term->name)) : 'all-terms';

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            "finance-payments-{$slug}.xlsx",
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function exportPdf(Request $request)
    {
        $this->authorize('export_finance');
        $term    = $this->resolveExportTerm($request);
        $filters = $this->resolveExportFilters($request);

        $payments = $this->buildPaymentQuery($term, $filters)->get();
        $school   = current_school();

        $slug = $term ? str_replace([' ', '/'], '-', strtolower($term->name)) : 'all-terms';

        $pdf = Pdf::loadView('admin.finance.exports.payments-pdf', compact('term', 'payments', 'school'))
            ->setPaper('A4', 'landscape')
            ->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        return $pdf->download("finance-payments-{$slug}.pdf");
    }

    public function exportExpensesExcel(Request $request)
    {
        $this->authorize('export_finance');
        $term = $this->resolveExportTerm($request);
        $filters = array_filter([
            'exp_search' => $request->exp_search,
            'exp_cat'    => $request->exp_cat,
            'exp_method' => $request->exp_method,
        ], fn($v) => $v !== null && $v !== '');

        $spreadsheet = (new FinanceExpensesExport($term, $filters))->build();
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->setIncludeCharts(true);
        $slug = $term ? str_replace([' ', '/'], '-', strtolower($term->name)) : 'all-terms';

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            "finance-expenses-{$slug}.xlsx",
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function exportExpensesPdf(Request $request)
    {
        $this->authorize('export_finance');
        $term = $this->resolveExportTerm($request);
        $filters = array_filter([
            'exp_search' => $request->exp_search,
            'exp_cat'    => $request->exp_cat,
            'exp_method' => $request->exp_method,
        ], fn($v) => $v !== null && $v !== '');

        $search     = $filters['exp_search'] ?? null;
        $categoryId = $filters['exp_cat']    ?? null;
        $method     = $filters['exp_method'] ?? null;

        $expenses = \App\Models\FinanceExpense::with(['category', 'recordedBy'])
            ->when($term,       fn($q) => $q->where('term_id', $term->id))
            ->when($search,     fn($q) => $q->where('description', 'like', "%{$search}%"))
            ->when($categoryId, fn($q) => $q->where('finance_category_id', $categoryId))
            ->when($method,     fn($q) => $q->where('payment_method', $method))
            ->orderBy('expense_date')->orderBy('id')
            ->get();

        $slug = $term ? str_replace([' ', '/'], '-', strtolower($term->name)) : 'all-terms';

        $school = current_school();

        $pdf = Pdf::loadView('admin.finance.exports.expenses-pdf', compact('term', 'expenses', 'school'))
            ->setPaper('A4', 'landscape')
            ->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        return $pdf->download("finance-expenses-{$slug}.pdf");
    }

    public function bulkVoid(Request $request): \Illuminate\Http\RedirectResponse
    {
        $this->authorize('manage_finance');

        $request->validate([
            'ids'         => 'required|array|min:1',
            'ids.*'       => 'integer',
            'void_reason' => 'required|string|max:500',
        ]);

        $schoolId = auth()->user()->school_id;
        $payments = FinancePayment::whereIn('id', $request->ids)
            ->where('school_id', $schoolId)
            ->whereNull('voided_at')
            ->get();

        if ($payments->isEmpty()) {
            return back()->withErrors(['error' => 'No active payments found to void.']);
        }

        foreach ($payments as $payment) {
            $payment->update([
                'voided_at'   => now(),
                'voided_by'   => auth()->id(),
                'void_reason' => $request->void_reason,
            ]);
            $this->audit->log('finance.payment_voided', $payment);
        }

        return back()->with('success', "{$payments->count()} payment(s) voided successfully.");
    }

    private function resolveExportFilters(Request $request): array
    {
        return array_filter([
            'search'      => $request->search,
            'category_id' => $request->category_id,
            'method'      => $request->method,
            'status'      => $request->status,
            'ids'         => $request->has('ids') ? $request->input('ids') : null,
        ], fn($v) => $v !== null && $v !== '');
    }

    private function buildPaymentQuery(?Term $term, array $filters = [])
    {
        $search     = $filters['search']      ?? null;
        $categoryId = $filters['category_id'] ?? null;
        $method     = $filters['method']      ?? null;
        $status     = $filters['status']      ?? null;
        $ids        = $filters['ids']         ?? null;

        return FinancePayment::with(['category', 'student'])
            ->when($ids,             fn($q) => $q->whereIn('id', $ids))
            ->when(!$ids && $term,   fn($q) => $q->where('term_id', $term->id))
            ->when($search,          fn($q) => $q
                ->where(fn($q2) => $q2
                    ->where('payer_name',      'like', "%{$search}%")
                    ->orWhere('receipt_number','like', "%{$search}%")
                    ->orWhereHas('student',    fn($s) => $s->where('full_name', 'like', "%{$search}%"))))
            ->when($categoryId,      fn($q) => $q->where('finance_category_id', $categoryId))
            ->when($method,          fn($q) => $q->where('payment_method', $method))
            ->when($status === 'voided', fn($q) => $q->voided())
            ->when($status !== 'voided', fn($q) => $q->active())
            ->orderBy('payment_date')
            ->orderBy('id');
    }

    // ── Fee Schedules ──────────────────────────────────────────────────────

    public function feeSchedules(Request $request)
    {
        $this->authorize('manage_finance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms         = Term::with('academicYear')->orderByDesc('id')->get();
        $termsJson     = $this->termsJson($terms);
        $classes       = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $feeCategories = FeeCategory::where('is_active', true)->orderBy('name')->get();

        $activeTerm   = $terms->firstWhere('is_active', true);
        $selectedTerm = $request->term_id ? Term::with('academicYear')->find($request->term_id) : $activeTerm;
        $yearId       = $selectedTerm?->academic_year_id ?? $academicYears->firstWhere('is_active', true)?->id;

        $schedules = $selectedTerm
            ? FeeSchedule::where('term_id', $selectedTerm->id)
                ->with(['feeCategory', 'class'])
                ->orderByRaw('class_id IS NULL DESC')
                ->orderBy('class_id')
                ->get()
            : collect();

        return view('admin.finance.fee-schedules', compact(
            'academicYears', 'terms', 'termsJson', 'yearId',
            'classes', 'feeCategories', 'selectedTerm', 'schedules'
        ));
    }

    public function storeFeeSchedule(Request $request)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'fee_category_id'  => 'required|exists:fee_categories,id',
            'class_id'         => 'nullable|exists:classes,id',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'amount'           => 'required|numeric|min:0.01',
            'due_date'         => 'nullable|date',
        ]);

        $data['school_id'] = auth()->user()->school_id;
        FeeSchedule::create($data);

        return back()->with('success', 'Fee schedule added.');
    }

    public function updateFeeSchedule(Request $request, FeeSchedule $schedule)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'amount'   => 'required|numeric|min:0.01',
            'due_date' => 'nullable|date',
        ]);

        $schedule->update($data);

        return back()->with('success', 'Fee schedule updated.');
    }

    public function destroyFeeSchedule(FeeSchedule $schedule)
    {
        $this->authorize('manage_finance');
        $schedule->delete();

        return back()->with('success', 'Fee schedule removed.');
    }

    public function copyFeeSchedule(Request $request)
    {
        $this->authorize('manage_finance');

        $request->validate([
            'from_term_id' => 'required|exists:terms,id',
            'to_term_id'   => 'required|exists:terms,id|different:from_term_id',
        ]);

        $toTerm   = Term::findOrFail($request->to_term_id);
        $fromTerm = Term::findOrFail($request->from_term_id);

        $source = FeeSchedule::where('term_id', $fromTerm->id)->get();

        if ($source->isEmpty()) {
            return back()->withErrors(['error' => "No fee schedules found in {$fromTerm->name} to copy."]);
        }

        $schoolId = auth()->user()->school_id;
        $copied   = 0;

        DB::transaction(function () use ($source, $toTerm, $schoolId, &$copied) {
            foreach ($source as $sch) {
                $exists = FeeSchedule::where('term_id', $toTerm->id)
                    ->where('fee_category_id', $sch->fee_category_id)
                    ->where('class_id', $sch->class_id)
                    ->exists();

                if (!$exists) {
                    FeeSchedule::create([
                        'school_id'        => $schoolId,
                        'fee_category_id'  => $sch->fee_category_id,
                        'class_id'         => $sch->class_id,
                        'term_id'          => $toTerm->id,
                        'academic_year_id' => $toTerm->academic_year_id,
                        'amount'           => $sch->amount,
                        'due_date'         => $sch->due_date,
                        'is_active'        => true,
                    ]);
                    $copied++;
                }
            }
        });

        return back()->with('success', "{$copied} fee schedule(s) copied to {$toTerm->name}.");
    }

    // ── Fee Categories ─────────────────────────────────────────────────────

    public function feeCategoryIndex()
    {
        $this->authorize('view_finance');
        $categories = FeeCategory::orderBy('name')->get();
        return view('admin.finance.fee-categories', compact('categories'));
    }

    public function storeFeeCategory(Request $request)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'name'          => 'required|string|max:100',
            'code'          => 'nullable|string|max:20',
            'description'   => 'nullable|string|max:500',
            'is_compulsory' => 'boolean',
        ]);

        $data['school_id']    = auth()->user()->school_id;
        $data['is_compulsory'] = $request->boolean('is_compulsory', true);
        FeeCategory::create($data);

        return back()->with('success', "Fee category '{$data['name']}' created.");
    }

    public function updateFeeCategory(Request $request, FeeCategory $feeCategory)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'name'          => 'required|string|max:100',
            'code'          => 'nullable|string|max:20',
            'description'   => 'nullable|string|max:500',
            'is_compulsory' => 'boolean',
        ]);

        $data['is_compulsory'] = $request->boolean('is_compulsory', true);
        $feeCategory->update($data);

        return back()->with('success', 'Fee category updated.');
    }

    public function toggleFeeCategory(FeeCategory $feeCategory)
    {
        $this->authorize('manage_finance');
        $feeCategory->update(['is_active' => !$feeCategory->is_active]);

        return back()->with('success', $feeCategory->is_active ? 'Fee category activated.' : 'Fee category deactivated.');
    }

    public function destroyFeeCategory(FeeCategory $feeCategory)
    {
        $this->authorize('manage_finance');

        if ($feeCategory->schedules()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete a fee category that is used in fee schedules. Deactivate it instead.']);
        }

        $feeCategory->delete();

        return back()->with('success', 'Fee category deleted.');
    }

    // ── Student Ledger ─────────────────────────────────────────────────────

    public function studentLedger(Request $request)
    {
        $this->authorize('view_finance');

        $academicYears   = AcademicYear::orderByDesc('id')->get();
        $terms           = Term::with('academicYear')->orderByDesc('id')->get();
        $termsJson       = $this->termsJson($terms);
        $classes         = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $classIds        = $classes->pluck('id');
        $schoolId        = auth()->user()->school_id;

        // ── Resolve term / year ────────────────────────────────────────
        // term_id present but empty string  → "All Terms" mode for the selected year
        // term_id absent entirely           → default to the active term
        $termIdParam  = $request->input('term_id');
        // Use query->has() (Symfony ParameterBag) — reliable key-existence check
        // even when TrimStrings/ConvertEmptyStringsToNull middleware processes the input.
        $allTermsMode = !$termIdParam && $request->query->has('term_id');

        if ($termIdParam) {
            $selectedTerm = Term::with('academicYear')->find($termIdParam);
            $yearId       = $selectedTerm?->academic_year_id ?? $academicYears->firstWhere('is_active', true)?->id;
        } elseif ($allTermsMode) {
            $selectedTerm = null;
            $yearId       = (int) $request->year_id ?: $academicYears->firstWhere('is_active', true)?->id;
        } else {
            $selectedTerm = $terms->firstWhere('is_active', true);
            $yearId       = $selectedTerm?->academic_year_id ?? $academicYears->firstWhere('is_active', true)?->id;
        }

        $selectedYear    = $yearId ? $academicYears->firstWhere('id', $yearId) : null;
        $selectedClassId = $request->class_id;
        $statusFilter    = $request->payment_status ?? 'all';

        // Term IDs to scope queries against
        $scopeTermIds = $selectedTerm
            ? collect([$selectedTerm->id])
            : ($allTermsMode && $yearId
                ? $terms->where('academic_year_id', $yearId)->pluck('id')
                : collect());

        $termYearId = $selectedTerm?->academic_year_id ?? $yearId;

        // CSV export (requires a specific term)
        if ($request->export === 'csv' && $selectedTerm && $selectedClassId) {
            return $this->exportLedgerCsv($selectedTerm, $selectedClassId);
        }

        $ledger        = collect();
        $summary       = ['students' => 0, 'billed' => 0, 'paid' => 0, 'balance' => 0, 'defaulters' => 0, 'rate' => 0];
        $feeBreakdown  = collect();
        $statusCounts  = ['all' => 0, 'paid' => 0, 'partial' => 0, 'unpaid' => 0];
        $classOverview = collect();

        if ($scopeTermIds->isNotEmpty()) {

            // ── Class overview (no class selected) ─────────────────────
            if (!$selectedClassId) {
                $studentCounts = DB::table('student_enrolments')
                    ->where('academic_year_id', $termYearId)
                    ->whereIn('class_id', $classIds)
                    ->selectRaw('class_id, COUNT(*) as cnt')
                    ->groupBy('class_id')
                    ->pluck('cnt', 'class_id');

                $studentCountsFallback = DB::table('students')
                    ->where('is_active', true)
                    ->where('academic_year_id', $termYearId)
                    ->whereIn('class_id', $classIds)
                    ->selectRaw('class_id, COUNT(*) as cnt')
                    ->groupBy('class_id')
                    ->pluck('cnt', 'class_id');

                $studentCounts = $studentCountsFallback->merge($studentCounts);

                $globalFees = FeeSchedule::whereIn('term_id', $scopeTermIds)
                    ->where('is_active', true)
                    ->whereNull('class_id')
                    ->sum('amount');

                $classFeeMap = FeeSchedule::whereIn('term_id', $scopeTermIds)
                    ->where('is_active', true)
                    ->whereNotNull('class_id')
                    ->whereIn('class_id', $classIds)
                    ->selectRaw('class_id, SUM(amount) as total')
                    ->groupBy('class_id')
                    ->pluck('total', 'class_id');

                $paidPerClass = DB::table('finance_payments')
                    ->join('students', 'finance_payments.student_id', '=', 'students.id')
                    ->where('finance_payments.school_id', $schoolId)
                    ->whereIn('finance_payments.term_id', $scopeTermIds)
                    ->whereNull('finance_payments.voided_at')
                    ->whereNotNull('finance_payments.student_id')
                    ->whereIn('students.class_id', $classIds)
                    ->selectRaw('students.class_id, SUM(finance_payments.amount) as total')
                    ->groupBy('students.class_id')
                    ->pluck('total', 'class_id');

                $classOverview = $classes->map(function ($cls) use ($studentCounts, $globalFees, $classFeeMap, $paidPerClass) {
                    $count         = (int) ($studentCounts[$cls->id] ?? 0);
                    $billedPerHead = (float) $globalFees + (float) ($classFeeMap[$cls->id] ?? 0);
                    $totalBilled   = $billedPerHead * $count;
                    $totalPaid     = (float) ($paidPerClass[$cls->id] ?? 0);
                    $rate          = $totalBilled > 0 ? min(100, round(($totalPaid / $totalBilled) * 100)) : 0;
                    return [
                        'class'    => $cls,
                        'students' => $count,
                        'billed'   => $totalBilled,
                        'paid'     => $totalPaid,
                        'balance'  => max(0, $totalBilled - $totalPaid),
                        'rate'     => $rate,
                    ];
                })->filter(fn($r) => $r['students'] > 0 || $r['billed'] > 0)->values();
            }

            // ── Per-class ledger (specific term + class selected) ───────
            if ($selectedClassId && $selectedTerm) {
                $students = Student::where('is_active', true)
                    ->where(fn($q) => $q
                        ->whereHas('enrolments', fn($e) => $e
                            ->where('class_id', $selectedClassId)
                            ->where('academic_year_id', $termYearId))
                        ->orWhere(fn($q2) => $q2
                            ->where('class_id', $selectedClassId)
                            ->where('academic_year_id', $termYearId))
                    )
                    ->orderBy('full_name')
                    ->get();

                $schedules = FeeSchedule::where('term_id', $selectedTerm->id)
                    ->where('is_active', true)
                    ->where(fn($q) => $q->where('class_id', $selectedClassId)->orWhereNull('class_id'))
                    ->with('feeCategory')
                    ->get();

                $totalBilled = $schedules->sum('amount');

                $paidMap = FinancePayment::active()
                    ->where('term_id', $selectedTerm->id)
                    ->whereIn('student_id', $students->pluck('id'))
                    ->selectRaw('student_id, SUM(amount) as total')
                    ->groupBy('student_id')
                    ->pluck('total', 'student_id');

                $fullLedger = $students->map(fn($s) => [
                    'student' => $s,
                    'billed'  => (float) $totalBilled,
                    'paid'    => (float) ($paidMap[$s->id] ?? 0),
                    'balance' => (float) $totalBilled - (float) ($paidMap[$s->id] ?? 0),
                ])->sortByDesc('balance')->values();

                $totalPaidAll   = $fullLedger->sum('paid');
                $totalBilledAll = $fullLedger->sum('billed');

                $summary = [
                    'students'   => $fullLedger->count(),
                    'billed'     => $totalBilledAll,
                    'paid'       => $totalPaidAll,
                    'balance'    => $fullLedger->sum('balance'),
                    'defaulters' => $fullLedger->filter(fn($r) => $r['balance'] > 0)->count(),
                    'rate'       => $totalBilledAll > 0 ? min(100, round(($totalPaidAll / $totalBilledAll) * 100)) : 0,
                ];

                $statusCounts = [
                    'all'     => $fullLedger->count(),
                    'paid'    => $fullLedger->filter(fn($r) => $r['balance'] <= 0)->count(),
                    'partial' => $fullLedger->filter(fn($r) => $r['balance'] > 0 && $r['paid'] > 0)->count(),
                    'unpaid'  => $fullLedger->filter(fn($r) => $r['paid'] <= 0 && $r['billed'] > 0)->count(),
                ];

                $ledger = match($statusFilter) {
                    'paid'    => $fullLedger->filter(fn($r) => $r['balance'] <= 0)->values(),
                    'partial' => $fullLedger->filter(fn($r) => $r['balance'] > 0 && $r['paid'] > 0)->values(),
                    'unpaid'  => $fullLedger->filter(fn($r) => $r['paid'] <= 0 && $r['billed'] > 0)->values(),
                    default   => $fullLedger,
                };

                $feeBreakdown = $schedules;
            }
        }

        return view('admin.finance.student-ledger', compact(
            'academicYears', 'terms', 'termsJson', 'yearId',
            'classes', 'selectedTerm', 'selectedClassId',
            'ledger', 'summary', 'feeBreakdown',
            'statusCounts', 'statusFilter', 'classOverview',
            'allTermsMode', 'selectedYear'
        ));
    }

    private function exportLedgerCsv($term, $classId)
    {
        $termYearId = $term->academic_year_id ?? AcademicYear::current()?->id;

        $students = Student::where('is_active', true)
            ->where(fn($q) => $q
                ->whereHas('enrolments', fn($e) => $e->where('class_id', $classId)->where('academic_year_id', $termYearId))
                ->orWhere(fn($q2) => $q2->where('class_id', $classId)->where('academic_year_id', $termYearId))
            )
            ->orderBy('full_name')
            ->get();

        $totalBilled = FeeSchedule::where('term_id', $term->id)
            ->where('is_active', true)
            ->where(fn($q) => $q->where('class_id', $classId)->orWhereNull('class_id'))
            ->sum('amount');

        $paidMap = FinancePayment::active()
            ->where('term_id', $term->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->selectRaw('student_id, SUM(amount) as total')
            ->groupBy('student_id')
            ->pluck('total', 'student_id');

        $filename = 'ledger-' . $term->name . '.csv';

        return response()->streamDownload(function () use ($students, $totalBilled, $paidMap) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Student', 'Index No.', 'Billed (' . school_currency() . ')', 'Paid (' . school_currency() . ')', 'Balance (' . school_currency() . ')', 'Status']);
            foreach ($students as $s) {
                $paid    = (float) ($paidMap[$s->id] ?? 0);
                $balance = $totalBilled - $paid;
                $status  = $balance <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid');
                fputcsv($out, [
                    $s->full_name, $s->index_number,
                    number_format($totalBilled, 2), number_format($paid, 2), number_format($balance, 2), $status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
