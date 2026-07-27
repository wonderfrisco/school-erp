<?php

namespace App\Http\Controllers\Admin;

use App\Exports\EmisExport;
use App\Exports\FinanceExpensesExport;
use App\Exports\FinancePaymentsExport;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\FeeCategory;
use App\Models\FeePaymentPlan;
use App\Models\FeePaymentPlanTranche;
use App\Models\FeeSchedule;
use App\Models\FinanceBudget;
use App\Models\FinanceCategory;
use App\Models\FinanceExpense;
use App\Models\FinancePayment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\AuditService;
use App\Services\FeePaymentPlanService;
use App\Services\FinanceService;
use App\Services\NotificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class FinanceController extends Controller
{
    public function __construct(
        private FinanceService $finance,
        private AuditService $audit,
        private FeePaymentPlanService $planService,
    ) {}

    // ── Shared helpers ─────────────────────────────────────────────────────

    private function termsJson($terms): string
    {
        return $terms->map(fn ($t) => [
            'id' => $t->id,
            'year_id' => $t->academic_year_id,
            'name' => $t->name,
            'active' => (bool) $t->is_active,
        ])->values()->toJson();
    }

    // ── Finance Dashboard ──────────────────────────────────────────────────

    public function index(Request $request)
    {
        $this->authorize('view_finance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $termsJson = $this->termsJson($terms);
        $categories = FinanceCategory::where('is_active', true)->orderBy('type')->orderBy('name')->get();

        $activeTerm = $terms->firstWhere('is_active', true);
        $selectedTerm = $request->has('term_id')
            ? ($request->term_id ? Term::with('academicYear')->find($request->term_id) : null)
            : $activeTerm;
        $yearId = $selectedTerm?->academic_year_id
            ?? ($request->year_id ?: $academicYears->firstWhere('is_active', true)?->id);

        $summary = $selectedTerm
            ? $this->finance->getTermSummary(auth()->user()->school_id, $selectedTerm->id)
            : ['total_income' => 0, 'total_expense' => 0];

        $payments = FinancePayment::with(['category', 'student', 'recordedBy', 'voidedBy'])
            ->when($selectedTerm, fn ($q) => $q->where('term_id', $selectedTerm->id))
            ->when($request->search, fn ($q) => $q->where(function ($qq) use ($request) {
                $s = str_replace(['%', '_'], ['\\%', '\\_'], $request->search);
                $qq->where('payer_name', 'like', "%{$s}%")
                    ->orWhere('receipt_number', 'like', "%{$s}%")
                    ->orWhereHas('student', fn ($sq) => $sq->where('full_name', 'like', "%{$s}%"));
            }))
            ->when($request->category_id, fn ($q) => $q->where('finance_category_id', $request->category_id))
            ->when($request->method, fn ($q) => $q->where('payment_method', $request->method))
            ->when($request->status === 'voided', fn ($q) => $q->voided())
            ->when($request->status !== 'voided', fn ($q) => $q->active())
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $expenses = FinanceExpense::with(['category', 'recordedBy'])
            ->when($selectedTerm, fn ($q) => $q->where('term_id', $selectedTerm->id))
            ->when($request->exp_search, fn ($q) => $q->where('description', 'like', "%{$request->exp_search}%"))
            ->when($request->exp_cat, fn ($q) => $q->where('finance_category_id', $request->exp_cat))
            ->when($request->exp_method, fn ($q) => $q->where('payment_method', $request->exp_method))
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
                ->map(fn ($r) => ['name' => $r->category?->name ?? 'Uncategorised', 'total' => (float) $r->total])
            : collect();

        // Students for the payment form (active, for this school)
        $students = Student::where('is_active', true)->orderBy('full_name')->get(['id', 'full_name', 'index_number']);

        $voidedCount = $selectedTerm ? FinancePayment::voided()->where('term_id', $selectedTerm->id)->count() : 0;
        $todayIncome = $selectedTerm ? FinancePayment::active()->where('term_id', $selectedTerm->id)->whereDate('payment_date', today())->sum('amount') : 0;

        return view('admin.finance.index', compact(
            'academicYears', 'terms', 'termsJson', 'yearId',
            'categories', 'activeTerm', 'selectedTerm', 'summary',
            'payments', 'expenses', 'expenseByCategory', 'students',
            'voidedCount', 'todayIncome'
        ));
    }

    public function storePayment(Request $request)
    {
        $this->authorize('record_payments');

        $data = $request->validate([
            'finance_category_id' => 'required|exists:finance_categories,id',
            'term_id' => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'payer_name' => 'required|string|max:255',
            'student_id' => 'nullable|exists:students,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:'.implode(',', array_keys(FinancePayment::PAYMENT_METHODS)),
            'payment_date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:500',
            'plan_tranche_id' => 'nullable|exists:fee_payment_plan_tranches,id',
        ]);

        $trancheId = $data['plan_tranche_id'] ?? null;
        unset($data['plan_tranche_id']);

        // Validate tranche belongs to this student
        $tranche = null;
        if ($trancheId) {
            $tranche = FeePaymentPlanTranche::with('plan')->findOrFail($trancheId);
            abort_if((int) $tranche->plan->student_id !== (int) ($data['student_id'] ?? 0), 422, 'Tranche does not belong to this student.');
            abort_if($tranche->isSettled(), 422, 'This tranche is already settled.');
        }

        $data['school_id'] = auth()->user()->school_id;
        $payment = $this->finance->recordPayment($data);

        // Link to payment plan tranche if selected
        if ($tranche) {
            $this->planService->payTranche($tranche, $payment);
        }

        // Notify finance admins
        $currency = current_school()?->currency() ?? 'GHS';
        NotificationService::sendToRole('admin', 'payment_received', 'Payment Received',
            "{$currency} ".number_format($payment->amount, 2)." from {$payment->payer_name}. Receipt: {$payment->receipt_number}",
            ['priority' => 'success', 'module' => 'finance', 'icon' => 'currency', 'action_url' => route('admin.finance.index')]);

        return back()->with('success', "Payment recorded. Receipt: {$payment->receipt_number}");
    }

    public function voidPayment(Request $request, FinancePayment $payment)
    {
        $this->authorize('void_payments');

        $request->validate([
            'void_reason' => 'required|string|max:500',
        ]);

        if ($payment->isVoided()) {
            return back()->withErrors(['error' => 'Payment is already voided.']);
        }

        $payment->update([
            'voided_at' => now(),
            'voided_by' => auth()->id(),
            'void_reason' => $request->void_reason,
        ]);

        $this->audit->log('finance.payment_voided', $payment, null, [
            'receipt' => $payment->receipt_number,
            'amount' => $payment->amount,
            'reason' => $request->void_reason,
        ], "Voided {$payment->receipt_number}: {$request->void_reason}");

        NotificationService::sendToSchoolAdmins('payment_voided', 'Payment Voided',
            "Receipt {$payment->receipt_number} ({$payment->amount}) voided by ".auth()->user()->name.". Reason: {$request->void_reason}",
            ['priority' => 'danger', 'module' => 'finance', 'icon' => 'alert']);

        // Revert any tranche that was paid via this receipt
        $this->planService->handlePaymentVoided($payment);

        return back()->with('success', "Receipt {$payment->receipt_number} has been voided.");
    }

    public function storeExpense(Request $request)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'finance_category_id' => 'required|exists:finance_categories,id',
            'term_id' => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'description' => 'required|string|max:500',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:'.implode(',', array_keys(FinancePayment::PAYMENT_METHODS)),
            'expense_date' => 'required|date|before_or_equal:today',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $data['school_id'] = auth()->user()->school_id;

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->file('attachment')
                ->store("finance/{$data['school_id']}/expenses", 'private');
        }

        $expense = $this->finance->recordExpense($data);

        return back()->with('success', school_currency().' '.number_format($expense->amount, 2).' expense recorded.');
    }

    public function updateExpense(Request $request, FinanceExpense $expense)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'finance_category_id' => 'required|exists:finance_categories,id',
            'description' => 'required|string|max:500',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:'.implode(',', array_keys(FinancePayment::PAYMENT_METHODS)),
            'expense_date' => 'required|date|before_or_equal:today',
        ]);

        $old = $expense->only(['description', 'amount', 'payment_method', 'finance_category_id']);
        $expense->update($data);
        $this->audit->log('finance.expense_updated', $expense, $old, $expense->only(['description', 'amount', 'payment_method', 'finance_category_id']));

        return back()->with('success', 'Expense updated.');
    }

    public function destroyExpense(FinanceExpense $expense)
    {
        $this->authorize('manage_finance');
        $this->audit->log('finance.expense_deleted', $expense, [
            'description' => $expense->description,
            'amount' => $expense->amount,
            'method' => $expense->payment_method,
        ]);
        $expense->delete();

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
            + ($payment->student ? 1 : 0)
            + ($payment->notes ? 1 : 0);
        $heightPt = 30 * 2.835           // header block
                  + 3 * 2.835           // rules/dash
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
            'name' => 'required|string|max:150',
            'type' => 'required|in:income,expense',
            'description' => 'nullable|string|max:500',
        ]);

        $cat = FinanceCategory::create(array_merge($data, [
            'school_id' => auth()->user()->school_id,
            'is_active' => true,
        ]));

        $this->audit->log('finance.category_created', $cat, null, $data);

        return back()->with('success', "Category '{$data['name']}' created.");
    }

    public function updateCategory(Request $request, FinanceCategory $category)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
        ]);

        $old = $category->only(['name', 'description']);
        $category->update($data);
        $this->audit->log('finance.category_updated', $category, $old, $data);

        return back()->with('success', 'Category updated.');
    }

    public function toggleCategory(FinanceCategory $category)
    {
        $this->authorize('manage_finance');
        $category->update(['is_active' => ! $category->is_active]);
        $this->audit->log('finance.category_toggled', $category, null, ['is_active' => $category->is_active]);

        return back()->with('success', $category->is_active ? 'Category activated.' : 'Category deactivated.');
    }

    public function destroyCategory(FinanceCategory $category)
    {
        $this->authorize('manage_finance');

        if ($category->payments()->exists() || $category->expenses()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete a category that has transactions. Deactivate it instead.']);
        }

        $this->audit->log('finance.category_deleted', $category, ['name' => $category->name, 'type' => $category->type]);
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    // ── Reports ────────────────────────────────────────────────────────────

    public function reports(Request $request)
    {
        $this->authorize('view_finance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $termsJson = $this->termsJson($terms);

        $allTerms = $request->term_id === 'all';
        $activeTerm = $terms->firstWhere('is_active', true);
        $selectedTerm = (! $allTerms && $request->term_id)
            ? Term::with('academicYear')->find($request->term_id)
            : ($allTerms ? null : $activeTerm);
        $yearId = $request->year_id
            ?? $selectedTerm?->academic_year_id
            ?? $academicYears->firstWhere('is_active', true)?->id;
        $termId = $allTerms ? 'all' : ($selectedTerm?->id ?? null);
        $selectedYear = $academicYears->firstWhere('id', $yearId);

        // Determine which term IDs to query
        $termIds = [];
        if ($allTerms && $yearId) {
            $termIds = $terms->where('academic_year_id', $yearId)->pluck('id')->toArray();
        } elseif ($selectedTerm) {
            $termIds = [$selectedTerm->id];
        }

        $incomeByCategory = $expenseByCategory = $dailyIncome = $monthlyCollection = collect();
        $topPayers = collect();
        $totalIncome = $totalExpense = 0;

        if (! empty($termIds)) {
            $termScope = fn ($q) => $q->whereIn('term_id', $termIds);

            $incomeByCategory = FinancePayment::active()
                ->where($termScope)
                ->selectRaw('finance_category_id, SUM(amount) as total')
                ->groupBy('finance_category_id')
                ->with('category')
                ->get();

            $expenseByCategory = FinanceExpense::query()
                ->where($termScope)
                ->selectRaw('finance_category_id, SUM(amount) as total')
                ->groupBy('finance_category_id')
                ->with('category')
                ->get();

            $dailyIncome = FinancePayment::active()
                ->where($termScope)
                ->selectRaw('payment_date, SUM(amount) as total')
                ->groupBy('payment_date')
                ->orderBy('payment_date')
                ->get();

            $monthlyCollection = FinancePayment::active()
                ->where($termScope)
                ->selectRaw("DATE_FORMAT(payment_date, '%Y-%m') as month, SUM(amount) as total")
                ->groupBy('month')
                ->orderBy('month')
                ->get();

            $totalIncome = $incomeByCategory->sum('total');
            $totalExpense = $expenseByCategory->sum('total');

            $paidMap = FinancePayment::active()
                ->where($termScope)
                ->whereNotNull('student_id')
                ->selectRaw('student_id, SUM(amount) as paid')
                ->groupBy('student_id')
                ->pluck('paid', 'student_id');

            if ($paidMap->isNotEmpty()) {
                $topPayers = Student::whereIn('id', $paidMap->keys())
                    ->with('class')
                    ->get()
                    ->map(fn ($s) => [
                        'student' => $s,
                        'paid' => (float) ($paidMap[$s->id] ?? 0),
                    ])
                    ->sortByDesc('paid')
                    ->take(10)
                    ->values();
            }
        }

        return view('admin.finance.reports', compact(
            'academicYears', 'terms', 'termsJson', 'yearId',
            'selectedTerm', 'selectedYear', 'termId',
            'incomeByCategory', 'expenseByCategory', 'dailyIncome',
            'monthlyCollection', 'totalIncome', 'totalExpense', 'topPayers'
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
        $term = $this->resolveExportTerm($request);
        $filters = $this->resolveExportFilters($request);

        $spreadsheet = (new FinancePaymentsExport($term, $filters))->build();

        $writer = new Xlsx($spreadsheet);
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
        $term = $this->resolveExportTerm($request);
        $filters = $this->resolveExportFilters($request);

        $payments = $this->buildPaymentQuery($term, $filters)->get();
        $school = current_school();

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
            'exp_cat' => $request->exp_cat,
            'exp_method' => $request->exp_method,
        ], fn ($v) => $v !== null && $v !== '');

        $spreadsheet = (new FinanceExpensesExport($term, $filters))->build();
        $writer = new Xlsx($spreadsheet);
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
            'exp_cat' => $request->exp_cat,
            'exp_method' => $request->exp_method,
        ], fn ($v) => $v !== null && $v !== '');

        $search = $filters['exp_search'] ?? null;
        $categoryId = $filters['exp_cat'] ?? null;
        $method = $filters['exp_method'] ?? null;

        $expenses = FinanceExpense::with(['category', 'recordedBy'])
            ->when($term, fn ($q) => $q->where('term_id', $term->id))
            ->when($search, fn ($q) => $q->where('description', 'like', "%{$search}%"))
            ->when($categoryId, fn ($q) => $q->where('finance_category_id', $categoryId))
            ->when($method, fn ($q) => $q->where('payment_method', $method))
            ->orderBy('expense_date')->orderBy('id')
            ->get();

        $slug = $term ? str_replace([' ', '/'], '-', strtolower($term->name)) : 'all-terms';

        $school = current_school();

        $pdf = Pdf::loadView('admin.finance.exports.expenses-pdf', compact('term', 'expenses', 'school'))
            ->setPaper('A4', 'landscape')
            ->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        return $pdf->download("finance-expenses-{$slug}.pdf");
    }

    public function bulkVoid(Request $request): RedirectResponse
    {
        $this->authorize('void_payments');

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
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
                'voided_at' => now(),
                'voided_by' => auth()->id(),
                'void_reason' => $request->void_reason,
            ]);
            $this->audit->log('finance.payment_voided', $payment, null, [
                'receipt' => $payment->receipt_number,
                'amount' => $payment->amount,
                'reason' => $request->void_reason,
            ]);
        }

        $this->audit->log('finance.bulk_void', null, null, [
            'count' => $payments->count(),
            'ids' => $payments->pluck('id')->toArray(),
        ], "Bulk voided {$payments->count()} payment(s)");

        return back()->with('success', "{$payments->count()} payment(s) voided successfully.");
    }

    private function resolveExportFilters(Request $request): array
    {
        return array_filter([
            'search' => $request->search,
            'category_id' => $request->category_id,
            'method' => $request->method,
            'status' => $request->status,
            'ids' => $request->has('ids') ? $request->input('ids') : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    private function buildPaymentQuery(?Term $term, array $filters = [])
    {
        $search = $filters['search'] ?? null;
        $categoryId = $filters['category_id'] ?? null;
        $method = $filters['method'] ?? null;
        $status = $filters['status'] ?? null;
        $ids = $filters['ids'] ?? null;

        return FinancePayment::with(['category', 'student'])
            ->when($ids, fn ($q) => $q->whereIn('id', $ids))
            ->when(! $ids && $term, fn ($q) => $q->where('term_id', $term->id))
            ->when($search, fn ($q) => $q
                ->where(fn ($q2) => $q2
                    ->where('payer_name', 'like', "%{$search}%")
                    ->orWhere('receipt_number', 'like', "%{$search}%")
                    ->orWhereHas('student', fn ($s) => $s->where('full_name', 'like', "%{$search}%"))))
            ->when($categoryId, fn ($q) => $q->where('finance_category_id', $categoryId))
            ->when($method, fn ($q) => $q->where('payment_method', $method))
            ->when($status === 'voided', fn ($q) => $q->voided())
            ->when($status !== 'voided', fn ($q) => $q->active())
            ->orderBy('payment_date')
            ->orderBy('id');
    }

    // ── Fee Schedules ──────────────────────────────────────────────────────

    public function feeSchedules(Request $request)
    {
        $this->authorize('manage_finance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $termsJson = $this->termsJson($terms);
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $feeCategories = FeeCategory::where('is_active', true)->orderBy('name')->get();

        $activeTerm = $terms->firstWhere('is_active', true);
        $selectedTerm = $request->term_id ? Term::with('academicYear')->find($request->term_id) : $activeTerm;
        $yearId = $selectedTerm?->academic_year_id ?? $academicYears->firstWhere('is_active', true)?->id;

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
            'fee_category_id' => 'required|exists:fee_categories,id',
            'class_id' => 'nullable|exists:classes,id',
            'term_id' => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'amount' => 'required|numeric|min:0.01',
            'due_date' => 'nullable|date',
        ]);

        $data['school_id'] = auth()->user()->school_id;
        $schedule = FeeSchedule::create($data);
        $this->audit->log('finance.fee_schedule_created', $schedule, null, $data);

        return back()->with('success', 'Fee schedule added.');
    }

    public function updateFeeSchedule(Request $request, FeeSchedule $schedule)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'due_date' => 'nullable|date',
        ]);

        $old = $schedule->only(['amount', 'due_date']);
        $schedule->update($data);
        $this->audit->log('finance.fee_schedule_updated', $schedule, $old, $data);

        return back()->with('success', 'Fee schedule updated.');
    }

    public function destroyFeeSchedule(FeeSchedule $schedule)
    {
        $this->authorize('manage_finance');
        $this->audit->log('finance.fee_schedule_deleted', $schedule, ['amount' => $schedule->amount, 'category' => $schedule->feeCategory?->name]);
        $schedule->delete();

        return back()->with('success', 'Fee schedule removed.');
    }

    public function copyFeeSchedule(Request $request)
    {
        $this->authorize('manage_finance');

        $request->validate([
            'from_term_id' => 'required|exists:terms,id',
            'to_term_id' => 'required|exists:terms,id|different:from_term_id',
        ]);

        $toTerm = Term::findOrFail($request->to_term_id);
        $fromTerm = Term::findOrFail($request->from_term_id);

        $source = FeeSchedule::where('term_id', $fromTerm->id)->get();

        if ($source->isEmpty()) {
            return back()->withErrors(['error' => "No fee schedules found in {$fromTerm->name} to copy."]);
        }

        $schoolId = auth()->user()->school_id;
        $copied = 0;

        DB::transaction(function () use ($source, $toTerm, $schoolId, &$copied) {
            foreach ($source as $sch) {
                $exists = FeeSchedule::where('term_id', $toTerm->id)
                    ->where('fee_category_id', $sch->fee_category_id)
                    ->where('class_id', $sch->class_id)
                    ->exists();

                if (! $exists) {
                    FeeSchedule::create([
                        'school_id' => $schoolId,
                        'fee_category_id' => $sch->fee_category_id,
                        'class_id' => $sch->class_id,
                        'term_id' => $toTerm->id,
                        'academic_year_id' => $toTerm->academic_year_id,
                        'amount' => $sch->amount,
                        'due_date' => $sch->due_date,
                        'is_active' => true,
                    ]);
                    $copied++;
                }
            }
        });

        $this->audit->log('finance.fee_schedule_copied', null, null, [
            'from' => $fromTerm->name,
            'to' => $toTerm->name,
            'count' => $copied,
        ], "Copied {$copied} fee schedule(s) from {$fromTerm->name} to {$toTerm->name}");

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
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:20',
            'description' => 'nullable|string|max:500',
            'is_compulsory' => 'boolean',
        ]);

        $data['school_id'] = auth()->user()->school_id;
        $data['is_compulsory'] = $request->boolean('is_compulsory', true);
        $cat = FeeCategory::create($data);
        $this->audit->log('finance.fee_category_created', $cat, null, $data);

        return back()->with('success', "Fee category '{$data['name']}' created.");
    }

    public function updateFeeCategory(Request $request, FeeCategory $feeCategory)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:20',
            'description' => 'nullable|string|max:500',
            'is_compulsory' => 'boolean',
        ]);

        $data['is_compulsory'] = $request->boolean('is_compulsory', true);
        $old = $feeCategory->only(['name', 'code', 'description', 'is_compulsory']);
        $feeCategory->update($data);
        $this->audit->log('finance.fee_category_updated', $feeCategory, $old, $data);

        return back()->with('success', 'Fee category updated.');
    }

    public function toggleFeeCategory(FeeCategory $feeCategory)
    {
        $this->authorize('manage_finance');
        $feeCategory->update(['is_active' => ! $feeCategory->is_active]);
        $this->audit->log('finance.fee_category_toggled', $feeCategory, null, ['is_active' => $feeCategory->is_active]);

        return back()->with('success', $feeCategory->is_active ? 'Fee category activated.' : 'Fee category deactivated.');
    }

    public function destroyFeeCategory(FeeCategory $feeCategory)
    {
        $this->authorize('manage_finance');

        if ($feeCategory->schedules()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete a fee category that is used in fee schedules. Deactivate it instead.']);
        }

        $this->audit->log('finance.fee_category_deleted', $feeCategory, ['name' => $feeCategory->name]);
        $feeCategory->delete();

        return back()->with('success', 'Fee category deleted.');
    }

    // ── Activity Log ──────────────────────────────────────────────────────

    public function activityLog(Request $request)
    {
        $this->authorize('view_audit_logs');

        $query = AuditLog::where('action', 'like', 'finance.%')
            ->with('user')
            ->orderByDesc('created_at');

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('description', 'like', "%{$s}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%"))
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.receipt')) LIKE ?", ["%{$s}%"])
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.payer')) LIKE ?", ["%{$s}%"]);
            });
        }

        // Action group filter (maps group name to action prefixes)
        if ($request->filled('group') && $request->group !== 'all') {
            $groupActions = match ($request->group) {
                'payments' => ['finance.payment_recorded', 'finance.online_payment'],
                'expenses' => ['finance.expense_recorded', 'finance.expense_updated', 'finance.expense_deleted'],
                'voids' => ['finance.payment_voided', 'finance.bulk_void'],
                'changes' => ['finance.category_created', 'finance.category_updated', 'finance.category_toggled', 'finance.category_deleted',
                    'finance.fee_schedule_created', 'finance.fee_schedule_updated', 'finance.fee_schedule_deleted', 'finance.fee_schedule_copied',
                    'finance.fee_category_created', 'finance.fee_category_updated', 'finance.fee_category_toggled', 'finance.fee_category_deleted'],
                default => [],
            };
            if (! empty($groupActions)) {
                $query->whereIn('action', $groupActions);
            }
        }

        $logs = $query->paginate(30)->withQueryString();

        // Summary stats via aggregate queries (no Eloquent hydration)
        $statsBase = $this->activityLogQuery($request);
        if ($request->filled('search')) {
            $s = str_replace(['%', '_'], ['\\%', '\\_'], $request->search);
            $statsBase->where(function ($q) use ($s) {
                $q->where('description', 'like', "%{$s}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%"));
            });
        }

        $actionCounts = (clone $statsBase)->reorder()->selectRaw('action, COUNT(*) as cnt')
            ->groupBy('action')->pluck('cnt', 'action');

        $payActions = ['finance.payment_recorded', 'finance.online_payment'];
        $expActions = ['finance.expense_recorded'];
        $voidActions = ['finance.payment_voided', 'finance.bulk_void'];

        $payAmt = (clone $statsBase)->whereIn('action', $payActions)
            ->selectRaw("SUM(CAST(JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.amount')) AS DECIMAL(12,2))) as total")->value('total') ?? 0;
        $expAmt = (clone $statsBase)->whereIn('action', $expActions)
            ->selectRaw("SUM(CAST(JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.amount')) AS DECIMAL(12,2))) as total")->value('total') ?? 0;
        $voidAmt = (clone $statsBase)->where('action', 'finance.payment_voided')
            ->selectRaw("SUM(CAST(JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.amount')) AS DECIMAL(12,2))) as total")->value('total') ?? 0;

        $stats = [
            'total' => $actionCounts->sum(),
            'payments' => collect($payActions)->sum(fn ($a) => $actionCounts[$a] ?? 0),
            'pay_amt' => (float) $payAmt,
            'expenses' => collect($expActions)->sum(fn ($a) => $actionCounts[$a] ?? 0),
            'exp_amt' => (float) $expAmt,
            'voids' => collect($voidActions)->sum(fn ($a) => $actionCounts[$a] ?? 0),
            'void_amt' => (float) $voidAmt,
        ];

        $users = User::whereIn('id',
            AuditLog::where('action', 'like', 'finance.%')
                ->distinct()->pluck('user_id')->filter()
        )->orderBy('name')->get(['id', 'name']);

        return view('admin.finance.activity-log', compact('logs', 'users', 'stats'));
    }

    private function activityLogQuery(Request $request)
    {
        $q = AuditLog::where('action', 'like', 'finance.%')
            ->with('user')
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->action))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->orderByDesc('created_at');

        if ($request->filled('group') && $request->group !== 'all') {
            $groupActions = match ($request->group) {
                'payments' => ['finance.payment_recorded', 'finance.online_payment'],
                'expenses' => ['finance.expense_recorded', 'finance.expense_updated', 'finance.expense_deleted'],
                'voids' => ['finance.payment_voided', 'finance.bulk_void'],
                'changes' => ['finance.category_created', 'finance.category_updated', 'finance.category_toggled', 'finance.category_deleted',
                    'finance.fee_schedule_created', 'finance.fee_schedule_updated', 'finance.fee_schedule_deleted', 'finance.fee_schedule_copied',
                    'finance.fee_category_created', 'finance.fee_category_updated', 'finance.fee_category_toggled', 'finance.fee_category_deleted'],
                default => [],
            };
            if (! empty($groupActions)) {
                $q->whereIn('action', $groupActions);
            }
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $q->where(function ($qq) use ($s) {
                $qq->where('description', 'like', "%{$s}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%"));
            });
        }

        return $q;
    }

    private static function formatAuditDetails(array $vals, array $old, array $new, string $cur): string
    {
        $fieldLabels = [
            'amount' => 'Amount', 'description' => 'Description', 'method' => 'Method',
            'payment_method' => 'Method', 'receipt' => 'Receipt', 'receipt_number' => 'Receipt',
            'payer' => 'Payer', 'payer_name' => 'Payer', 'student' => 'Student',
            'reason' => 'Reason', 'void_reason' => 'Reason', 'name' => 'Name',
            'gateway' => 'Gateway', 'channel' => 'Channel', 'category' => 'Category',
            'count' => 'Count', 'from' => 'From', 'to' => 'To',
        ];

        $parts = [];
        foreach ($vals as $k => $v) {
            if (str_starts_with($k, '_') || in_array($k, ['student_id', 'finance_category_id', 'fee_category_id', 'ids'])) {
                continue;
            }
            $label = $fieldLabels[$k] ?? null;
            if (! $label) {
                continue;
            }

            $fmtVal = is_array($v) ? json_encode($v) : (string) $v;
            if ($k === 'amount' && is_numeric($v)) {
                $fmtVal = $cur.' '.number_format((float) $v, 2);
            }
            if (in_array($k, ['payment_method', 'method']) && ! is_array($v)) {
                $fmtVal = FinancePayment::PAYMENT_METHODS[$v] ?? ucfirst(str_replace('_', ' ', $v));
            }

            if (isset($old[$k]) && isset($new[$k]) && $old[$k] !== $new[$k]) {
                $oldFmt = (string) $old[$k];
                if ($k === 'amount' && is_numeric($old[$k])) {
                    $oldFmt = $cur.' '.number_format((float) $old[$k], 2);
                }
                if (in_array($k, ['payment_method', 'method']) && ! is_array($old[$k])) {
                    $oldFmt = FinancePayment::PAYMENT_METHODS[$old[$k]] ?? ucfirst(str_replace('_', ' ', $old[$k]));
                }
                $parts[] = "{$label}: {$oldFmt} → {$fmtVal}";
            } else {
                $parts[] = "{$label}: {$fmtVal}";
            }
        }

        return implode("\n", $parts);
    }

    private static function auditActionLabel(string $action): string
    {
        return match ($action) {
            'finance.payment_recorded' => 'Payment Recorded',
            'finance.payment_voided' => 'Payment Voided',
            'finance.bulk_void' => 'Bulk Void',
            'finance.expense_recorded' => 'Expense Recorded',
            'finance.expense_updated' => 'Expense Updated',
            'finance.expense_deleted' => 'Expense Deleted',
            'finance.online_payment' => 'Online Payment',
            'finance.category_created' => 'Category Created',
            'finance.category_updated' => 'Category Updated',
            'finance.category_toggled' => 'Category Toggled',
            'finance.category_deleted' => 'Category Deleted',
            'finance.fee_schedule_created' => 'Fee Schedule Created',
            'finance.fee_schedule_updated' => 'Fee Schedule Updated',
            'finance.fee_schedule_deleted' => 'Fee Schedule Deleted',
            'finance.fee_schedule_copied' => 'Fee Schedule Copied',
            'finance.fee_category_created' => 'Fee Category Created',
            'finance.fee_category_updated' => 'Fee Category Updated',
            'finance.fee_category_toggled' => 'Fee Category Toggled',
            'finance.fee_category_deleted' => 'Fee Category Deleted',
            'finance.receipt_viewed' => 'Receipt Viewed',
            default => Str::title(str_replace(['finance.', '_'], ['', ' '], $action)),
        };
    }

    public function exportActivityExcel(Request $request)
    {
        $this->authorize('view_finance');

        $logs = $this->activityLogQuery($request)->limit(2000)->get();
        $school = current_school();
        $cur = school_currency();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Activity Log');
        $sheet->setShowGridlines(false);

        $lastCol = 'F';

        // Row 1 — School name banner (green)
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($school->name ?? 'SCHOOL'));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        // Row 2 — Subtitle strip
        $sheet->mergeCells("A2:{$lastCol}2");
        $subtitle = 'Finance Activity Log     |     Generated: '.now()->format('d M Y, H:i').'     |     '.$logs->count().' records';
        $sheet->setCellValue('A2', $subtitle);
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '065F46']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Row 3 — Spacer
        $sheet->getRowDimension(3)->setRowHeight(8);

        // Row 4 — Column headers (dark)
        $headers = ['#', 'Date & Time', 'Action', 'User', 'Description', 'Details'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue(chr(65 + $i).'4', $h);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F2937']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        // Freeze panes
        $sheet->freezePane('B5');

        // Column widths
        $widths = [5, 22, 24, 18, 40, 55];
        foreach ($widths as $i => $w) {
            $sheet->getColumnDimension(chr(65 + $i))->setWidth($w);
        }

        // Data rows
        $row = 5;
        foreach ($logs as $i => $log) {
            $new = $log->new_values ?? [];
            $old = $log->old_values ?? [];
            $vals = ! empty($new) ? $new : $old;
            $details = self::formatAuditDetails($vals, $old, $new, $cur);

            // S/N
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->getStyle("A{$row}")->applyFromArray([
                'font' => ['color' => ['rgb' => '9CA3AF'], 'size' => 9],
                'alignment' => ['horizontal' => 'center'],
            ]);

            $sheet->setCellValue("B{$row}", $log->created_at->format('d M Y, H:i:s'));
            $sheet->setCellValue("C{$row}", self::auditActionLabel($log->action));
            $sheet->setCellValue("D{$row}", $log->user?->name ?? 'System');
            $sheet->setCellValue("E{$row}", $log->description ?? '');
            $sheet->setCellValue("F{$row}", rtrim($details, '; '));

            // Alternating row tint
            if ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F0FDF4']],
                ]);
            }

            $row++;
        }

        $lastRow = $row - 1;

        // Data font + wrap + vertical alignment
        $sheet->getStyle("B5:{$lastCol}{$lastRow}")->getFont()->setSize(9);
        $sheet->getStyle("E5:F{$lastRow}")->getAlignment()->setWrapText(true)->setVertical('top');
        $sheet->getStyle("A5:D{$lastRow}")->getAlignment()->setVertical('top');

        // Borders
        $sheet->getStyle("A4:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => 'E5E7EB']],
                'outline' => ['borderStyle' => 'medium', 'color' => ['rgb' => '059669']],
            ],
        ]);

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            'finance-activity-log-'.now()->format('Y-m-d').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function exportActivityPdf(Request $request)
    {
        $this->authorize('view_finance');

        $logs = $this->activityLogQuery($request)->limit(500)->get();
        $school = current_school();

        $pdf = Pdf::loadView('admin.finance.exports.activity-log-pdf', compact('logs', 'school'))
            ->setPaper('A4', 'landscape')
            ->setOptions(['isHtml5ParserEnabled' => true]);

        return $pdf->download('finance-activity-log-'.now()->format('Y-m-d').'.pdf');
    }

    // ── Student Ledger ─────────────────────────────────────────────────────

    public function studentLedger(Request $request)
    {
        $this->authorize('view_finance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $termsJson = $this->termsJson($terms);
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $classIds = $classes->pluck('id');
        $schoolId = auth()->user()->school_id;

        // ── Resolve term / year ────────────────────────────────────────
        // term_id present but empty string  → "All Terms" mode for the selected year
        // term_id absent entirely           → default to the active term
        $termIdParam = $request->input('term_id');
        // Use query->has() (Symfony ParameterBag) — reliable key-existence check
        // even when TrimStrings/ConvertEmptyStringsToNull middleware processes the input.
        $allTermsMode = ! $termIdParam && $request->query->has('term_id');

        if ($termIdParam) {
            $selectedTerm = Term::with('academicYear')->find($termIdParam);
            $yearId = $selectedTerm?->academic_year_id ?? $academicYears->firstWhere('is_active', true)?->id;
        } elseif ($allTermsMode) {
            $selectedTerm = null;
            $yearId = (int) $request->year_id ?: $academicYears->firstWhere('is_active', true)?->id;
        } else {
            $selectedTerm = $terms->firstWhere('is_active', true);
            $yearId = $selectedTerm?->academic_year_id ?? $academicYears->firstWhere('is_active', true)?->id;
        }

        $selectedYear = $yearId ? $academicYears->firstWhere('id', $yearId) : null;
        $selectedClassId = $request->class_id;
        $statusFilter = $request->payment_status ?? 'all';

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

        $ledger = collect();
        $summary = ['students' => 0, 'billed' => 0, 'paid' => 0, 'balance' => 0, 'defaulters' => 0, 'rate' => 0];
        $feeBreakdown = collect();
        $statusCounts = ['all' => 0, 'paid' => 0, 'partial' => 0, 'unpaid' => 0];
        $classOverview = collect();

        if ($scopeTermIds->isNotEmpty()) {

            // ── Class overview (no class selected) ─────────────────────
            if (! $selectedClassId) {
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
                    $count = (int) ($studentCounts[$cls->id] ?? 0);
                    $billedPerHead = (float) $globalFees + (float) ($classFeeMap[$cls->id] ?? 0);
                    $totalBilled = $billedPerHead * $count;
                    $totalPaid = (float) ($paidPerClass[$cls->id] ?? 0);
                    $rate = $totalBilled > 0 ? min(100, round(($totalPaid / $totalBilled) * 100)) : 0;

                    return [
                        'class' => $cls,
                        'students' => $count,
                        'billed' => $totalBilled,
                        'paid' => $totalPaid,
                        'balance' => max(0, $totalBilled - $totalPaid),
                        'rate' => $rate,
                    ];
                })->filter(fn ($r) => $r['students'] > 0 || $r['billed'] > 0)->values();
            }

            // ── Per-class ledger (specific term + class selected) ───────
            if ($selectedClassId && $selectedTerm) {
                $students = Student::where('is_active', true)
                    ->where(fn ($q) => $q
                        ->whereHas('enrolments', fn ($e) => $e
                            ->where('class_id', $selectedClassId)
                            ->where('academic_year_id', $termYearId))
                        ->orWhere(fn ($q2) => $q2
                            ->where('class_id', $selectedClassId)
                            ->where('academic_year_id', $termYearId))
                    )
                    ->orderBy('full_name')
                    ->get();

                $schedules = FeeSchedule::where('term_id', $selectedTerm->id)
                    ->where('is_active', true)
                    ->where(fn ($q) => $q->where('class_id', $selectedClassId)->orWhereNull('class_id'))
                    ->with('feeCategory')
                    ->get();

                $totalBilled = $schedules->sum('amount');

                $paidMap = FinancePayment::active()
                    ->where('term_id', $selectedTerm->id)
                    ->whereIn('student_id', $students->pluck('id'))
                    ->selectRaw('student_id, SUM(amount) as total')
                    ->groupBy('student_id')
                    ->pluck('total', 'student_id');

                $fullLedger = $students->map(fn ($s) => [
                    'student' => $s,
                    'billed' => (float) $totalBilled,
                    'paid' => (float) ($paidMap[$s->id] ?? 0),
                    'balance' => (float) $totalBilled - (float) ($paidMap[$s->id] ?? 0),
                ])->sortByDesc('balance')->values();

                $totalPaidAll = $fullLedger->sum('paid');
                $totalBilledAll = $fullLedger->sum('billed');

                $summary = [
                    'students' => $fullLedger->count(),
                    'billed' => $totalBilledAll,
                    'paid' => $totalPaidAll,
                    'balance' => $fullLedger->sum('balance'),
                    'defaulters' => $fullLedger->filter(fn ($r) => $r['balance'] > 0)->count(),
                    'rate' => $totalBilledAll > 0 ? min(100, round(($totalPaidAll / $totalBilledAll) * 100)) : 0,
                ];

                $statusCounts = [
                    'all' => $fullLedger->count(),
                    'paid' => $fullLedger->filter(fn ($r) => $r['balance'] <= 0)->count(),
                    'partial' => $fullLedger->filter(fn ($r) => $r['balance'] > 0 && $r['paid'] > 0)->count(),
                    'unpaid' => $fullLedger->filter(fn ($r) => $r['paid'] <= 0 && $r['billed'] > 0)->count(),
                ];

                $ledger = match ($statusFilter) {
                    'paid' => $fullLedger->filter(fn ($r) => $r['balance'] <= 0)->values(),
                    'partial' => $fullLedger->filter(fn ($r) => $r['balance'] > 0 && $r['paid'] > 0)->values(),
                    'unpaid' => $fullLedger->filter(fn ($r) => $r['paid'] <= 0 && $r['billed'] > 0)->values(),
                    default => $fullLedger,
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
            ->where(fn ($q) => $q
                ->whereHas('enrolments', fn ($e) => $e->where('class_id', $classId)->where('academic_year_id', $termYearId))
                ->orWhere(fn ($q2) => $q2->where('class_id', $classId)->where('academic_year_id', $termYearId))
            )
            ->orderBy('full_name')
            ->get();

        $totalBilled = FeeSchedule::where('term_id', $term->id)
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('class_id', $classId)->orWhereNull('class_id'))
            ->sum('amount');

        $paidMap = FinancePayment::active()
            ->where('term_id', $term->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->selectRaw('student_id, SUM(amount) as total')
            ->groupBy('student_id')
            ->pluck('total', 'student_id');

        $filename = 'ledger-'.$term->name.'.csv';

        return response()->streamDownload(function () use ($students, $totalBilled, $paidMap) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Student', 'Index No.', 'Billed ('.school_currency().')', 'Paid ('.school_currency().')', 'Balance ('.school_currency().')', 'Status']);
            foreach ($students as $s) {
                $paid = (float) ($paidMap[$s->id] ?? 0);
                $balance = $totalBilled - $paid;
                $status = $balance <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid');
                fputcsv($out, [
                    $s->full_name, $s->index_number,
                    number_format($totalBilled, 2), number_format($paid, 2), number_format($balance, 2), $status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    // ══════════════════════════════════════════════════════════════════
    // Payment Plans
    // ══════════════════════════════════════════════════════════════════

    public function plans(Request $request)
    {
        $this->authorize('view_finance');

        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $activeTerm = $terms->firstWhere('is_active', true);
        $selectedTerm = $request->term_id ? Term::find($request->term_id) : $activeTerm;
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $plans = FeePaymentPlan::with(['student.class_', 'tranches'])
            ->when($selectedTerm, fn ($q) => $q->where('term_id', $selectedTerm->id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->class_id, fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('class_id', $request->class_id)))
            ->when($request->search, fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('full_name', 'like', "%{$request->search}%")
                ->orWhere('index_number', 'like', "%{$request->search}%")
            ))
            ->orderByDesc('created_at')
            ->paginate(25)->withQueryString();

        // Summary stats
        $statsQuery = FeePaymentPlan::when($selectedTerm, fn ($q) => $q->where('term_id', $selectedTerm->id));
        $stats = [
            'total' => (clone $statsQuery)->count(),
            'active' => (clone $statsQuery)->where('status', 'active')->count(),
            'completed' => (clone $statsQuery)->where('status', 'completed')->count(),
            'outstanding' => (clone $statsQuery)->where('status', 'active')->sum(DB::raw('total_amount - paid_amount')),
            'overdue' => FeePaymentPlanTranche::where('status', 'overdue')
                ->whereHas('plan', fn ($q) => $selectedTerm ? $q->where('term_id', $selectedTerm->id) : $q)
                ->count(),
        ];

        return view('admin.finance.plans', compact('plans', 'terms', 'selectedTerm', 'classes', 'stats'));
    }

    public function createPlan()
    {
        $this->authorize('manage_finance');

        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $students = Student::where('is_active', true)->with('class_')->orderBy('full_name')->get(['id', 'full_name', 'index_number', 'class_id']);

        return view('admin.finance.create-plan', compact('terms', 'students'));
    }

    public function storePlan(Request $request)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'term_id' => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'total_amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:1000',
            'tranches' => 'required|array|min:1|max:12',
            'tranches.*.amount' => 'required|numeric|min:0.01',
            'tranches.*.due_date' => 'required|date',
        ]);

        // Guard: no active plan for this student+term
        $exists = FeePaymentPlan::where('student_id', $data['student_id'])
            ->where('term_id', $data['term_id'])
            ->where('status', 'active')
            ->exists();

        if ($exists) {
            return back()->withErrors(['student_id' => 'This student already has an active payment plan for the selected term.'])->withInput();
        }

        $tranches = collect($data['tranches'])->values()->map(fn ($t, $i) => [
            'tranche_number' => $i + 1,
            'amount' => $t['amount'],
            'due_date' => $t['due_date'],
        ])->all();

        $plan = $this->planService->create([
            'student_id' => $data['student_id'],
            'term_id' => $data['term_id'],
            'academic_year_id' => $data['academic_year_id'],
            'total_amount' => $data['total_amount'],
            'notes' => $data['notes'] ?? null,
        ], $tranches);

        return redirect()->route('admin.finance.plan', $plan)->with('success', 'Payment plan created successfully.');
    }

    public function planDetail(FeePaymentPlan $plan)
    {
        $this->authorize('view_finance');
        $plan->load(['student.class_', 'tranches.payment', 'term.academicYear', 'createdBy']);
        $categories = FinanceCategory::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.finance.plan-detail', compact('plan', 'categories'));
    }

    public function payTranche(Request $request, FeePaymentPlanTranche $tranche)
    {
        $this->authorize('record_payments');

        $tranche->load('plan.student');
        abort_if($tranche->isSettled(), 422, 'Tranche is already settled.');

        $data = $request->validate([
            'finance_category_id' => 'required|exists:finance_categories,id',
            'payment_method' => 'required|in:'.implode(',', array_keys(FinancePayment::PAYMENT_METHODS)),
            'payment_date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:500',
        ]);

        $student = $tranche->plan->student;

        $data = array_merge($data, [
            'school_id' => auth()->user()->school_id,
            'term_id' => $tranche->plan->term_id,
            'academic_year_id' => $tranche->plan->academic_year_id,
            'student_id' => $student->id,
            'payer_name' => $student->full_name,
            'amount' => $tranche->amount,
        ]);

        $payment = $this->finance->recordPayment($data);
        $this->planService->payTranche($tranche, $payment);

        return back()->with('success', "Tranche {$tranche->tranche_number} marked paid. Receipt: {$payment->receipt_number}");
    }

    public function waiveTranche(Request $request, FeePaymentPlanTranche $tranche)
    {
        $this->authorize('manage_finance');
        abort_if($tranche->isSettled(), 422, 'Tranche is already settled.');

        $request->validate(['notes' => 'nullable|string|max:500']);
        $tranche->markWaived($request->notes);

        return back()->with('success', "Tranche {$tranche->tranche_number} waived.");
    }

    public function cancelPlan(Request $request, FeePaymentPlan $plan)
    {
        $this->authorize('manage_finance');
        abort_if(! $plan->isActive(), 422, 'Only active plans can be cancelled.');

        $request->validate(['reason' => 'required|string|max:500']);
        $this->planService->cancel($plan, $request->reason);

        return redirect()->route('admin.finance.plans')->with('success', 'Payment plan cancelled.');
    }

    // ── AJAX helpers ──────────────────────────────────────────────────────

    public function suggestPlanTotal(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'term_id' => 'required|exists:terms,id',
            'year_id' => 'required|exists:academic_years,id',
        ]);

        $suggested = FeePaymentPlan::suggestTotal(
            $request->student_id,
            $request->term_id,
            $request->year_id
        );

        return response()->json(['suggested' => $suggested]);
    }

    public function previewAutoSplit(Request $request): JsonResponse
    {
        $request->validate([
            'total' => 'required|numeric|min:1',
            'installments' => 'required|integer|min:1|max:12',
            'first_due' => 'required|date',
            'interval' => 'nullable|integer|min:1|max:90',
        ]);

        $tranches = FeePaymentPlan::autoSplit(
            (float) $request->total,
            (int) $request->installments,
            Carbon::parse($request->first_due),
            (int) ($request->interval ?? 30)
        );

        return response()->json(['tranches' => $tranches]);
    }

    public function studentActivePlan(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'term_id' => 'required|exists:terms,id',
        ]);

        $plan = FeePaymentPlan::with('tranches')
            ->where('student_id', $request->student_id)
            ->where('term_id', $request->term_id)
            ->where('status', 'active')
            ->first();

        if (! $plan) {
            return response()->json(['plan' => null]);
        }

        return response()->json([
            'plan' => [
                'id' => $plan->id,
                'tranches' => $plan->tranches->whereIn('status', ['pending', 'overdue'])->values()->map(fn ($t) => [
                    'id' => $t->id,
                    'tranche_number' => $t->tranche_number,
                    'amount' => $t->amount,
                    'due_date' => $t->due_date->format('d M Y'),
                    'status' => $t->status,
                ]),
            ],
        ]);
    }

    // ── Budget vs. Actual ──────────────────────────────────────────────────

    public function budgets(Request $request)
    {
        $this->authorize('manage_finance');

        $school = current_school();
        $terms = Term::orderByDesc('id')->with('academicYear')->get();

        $budgets = FinanceBudget::with(['term.academicYear', 'lines'])
            ->when($request->term_id, fn ($q) => $q->where('term_id', $request->term_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.finance.budgets.index', compact('budgets', 'terms'));
    }

    public function createBudget()
    {
        $this->authorize('manage_finance');

        $terms = Term::orderByDesc('id')->with('academicYear')->get();
        $categories = FinanceCategory::where('type', 'expense')->where('is_active', true)->orderBy('name')->get();

        return view('admin.finance.budgets.create', compact('terms', 'categories'));
    }

    public function storeBudget(Request $request)
    {
        $this->authorize('manage_finance');

        $data = $request->validate([
            'term_id' => 'required|exists:terms,id',
            'title' => 'required|string|max:200',
            'notes' => 'nullable|string|max:2000',
            'lines' => 'required|array|min:1',
            'lines.*.label' => 'required|string|max:200',
            'lines.*.finance_category_id' => 'nullable|exists:finance_categories,id',
            'lines.*.budgeted_amount' => 'required|numeric|min:0',
            'lines.*.notes' => 'nullable|string|max:500',
        ]);

        $term = Term::findOrFail($data['term_id']);
        $school = current_school();

        $budget = FinanceBudget::create([
            'school_id' => $school->id,
            'term_id' => $data['term_id'],
            'academic_year_id' => $term->academic_year_id,
            'title' => $data['title'],
            'notes' => $data['notes'] ?? null,
            'status' => 'draft',
            'created_by' => auth()->id(),
        ]);

        foreach ($data['lines'] as $line) {
            $budget->lines()->create([
                'finance_category_id' => $line['finance_category_id'] ?: null,
                'label' => $line['label'],
                'budgeted_amount' => $line['budgeted_amount'],
                'notes' => $line['notes'] ?? null,
            ]);
        }

        return redirect()->route('admin.finance.budgets.show', $budget)
            ->with('success', 'Budget created successfully.');
    }

    public function budgetDetail(FinanceBudget $budget)
    {
        $this->authorize('manage_finance');

        $budget->load(['term.academicYear', 'createdBy', 'lines.category']);

        $catIds = $budget->lines->pluck('finance_category_id')->filter();
        $actuals = FinanceExpense::where('school_id', $budget->school_id)
            ->where('term_id', $budget->term_id)
            ->whereIn('finance_category_id', $catIds)
            ->selectRaw('finance_category_id, SUM(amount) as total')
            ->groupBy('finance_category_id')
            ->pluck('total', 'finance_category_id');

        $lines = $budget->lines->map(function ($line) use ($actuals) {
            $actual = (float) ($actuals[$line->finance_category_id] ?? 0);
            $line->actual = $actual;
            $line->variance = $line->budgeted_amount - $actual;
            $line->overspent = $line->variance < 0;
            $line->pct_used = $line->budgeted_amount > 0
                ? min(round($actual / $line->budgeted_amount * 100, 1), 999)
                : 0;

            return $line;
        });

        $totalBudgeted = $lines->sum('budgeted_amount');
        $totalActual = $lines->sum('actual');
        $totalVariance = $totalBudgeted - $totalActual;
        $totalPct = $totalBudgeted > 0 ? min(round($totalActual / $totalBudgeted * 100, 1), 999) : 0;

        return view('admin.finance.budgets.show', compact(
            'budget', 'lines', 'totalBudgeted', 'totalActual', 'totalVariance', 'totalPct'
        ));
    }

    public function activateBudget(FinanceBudget $budget)
    {
        $this->authorize('manage_finance');
        $budget->activate();

        return back()->with('success', 'Budget activated.');
    }

    public function closeBudget(FinanceBudget $budget)
    {
        $this->authorize('manage_finance');
        $budget->close();

        return back()->with('success', 'Budget closed.');
    }

    public function destroyBudget(FinanceBudget $budget)
    {
        $this->authorize('manage_finance');
        abort_if(! $budget->isDraft(), 422, 'Only draft budgets can be deleted.');

        $budget->delete();

        return redirect()->route('admin.finance.budgets')
            ->with('success', 'Budget deleted.');
    }

    // ── EMIS Export ────────────────────────────────────────────────────────

    public function emis(Request $request)
    {
        $this->authorize('manage_finance');

        $school = current_school();
        $academicYears = AcademicYear::orderByDesc('id')->get();
        $selectedYear = $request->year_id
            ? $academicYears->find($request->year_id)
            : $school->activeAcademicYear();

        $enrollment = Student::when($selectedYear, fn ($q) => $q->where('academic_year_id', $selectedYear->id))
            ->selectRaw('gender_id, COUNT(*) as cnt')
            ->groupBy('gender_id')
            ->pluck('cnt', 'gender_id');

        $staffCount = Staff::where('status', 'active')->count();

        return view('admin.finance.emis', compact(
            'school', 'academicYears', 'selectedYear', 'enrollment', 'staffCount'
        ));
    }

    public function emisExport(Request $request)
    {
        $this->authorize('manage_finance');

        $school = current_school();
        $year = $request->year_id ? AcademicYear::find($request->year_id) : $school->activeAcademicYear();
        $name = $year ? "{$year->name} EMIS" : 'EMIS';

        $filename = 'EMIS_'.str_replace([' ', '/'], '_', $school->name)
            .'_'.now()->format('Ymd').'.xlsx';

        return Excel::download(new EmisExport($school, $year), $filename);
    }
}
