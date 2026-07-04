<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AcademicYear, Book, BookBorrowing, BookCategory, LibraryBudget, LibraryStockAudit, LibraryStockAuditItem};
use App\Services\AuditService;
use Illuminate\Http\Request;

class LibraryAdminController extends Controller {
    public function __construct(private AuditService $audit) {}

    public function settings() {
        $this->authorize('manage_library');
        $school = current_school();
        $settings = [
            'library_max_borrow_days'       => $school?->getSetting('library_max_borrow_days', $school?->library_max_borrow_days ?? 14),
            'library_fine_per_day'          => $school?->getSetting('library_fine_per_day', $school?->library_fine_rate ?? 1),
            'library_max_books_per_student' => $school?->getSetting('library_max_books_per_student', 3),
            'library_max_renewals'          => $school?->getSetting('library_max_renewals', 2),
            'library_renew_days'            => $school?->getSetting('library_renew_days', 7),
            'library_block_on_unpaid_fine'  => $school?->getSetting('library_block_on_unpaid_fine', 'true'),
            'library_overdue_reminder_days' => $school?->getSetting('library_overdue_reminder_days', '3,7,14'),
        ];
        $currency = $school?->currency() ?? 'GHS';

        $currentState = [
            'active_borrowings' => BookBorrowing::whereNull('returned_date')->count(),
            'overdue_count'     => BookBorrowing::whereNull('returned_date')->whereDate('due_date', '<', today())->count(),
            'unpaid_fines'      => (float) BookBorrowing::where('fine_amount', '>', 0)->where('fine_paid', false)->where('fine_waived', false)->sum('fine_amount'),
            'total_books'       => Book::where('is_active', true)->count(),
        ];

        return view('admin.library.settings', compact('settings', 'currency', 'currentState'));
    }

    public function updateSettings(Request $request) {
        $this->authorize('manage_library');
        $school = current_school();

        $data = $request->validate([
            'library_max_borrow_days' => 'required|integer|min:1|max:90',
            'library_fine_per_day' => 'required|numeric|min:0|max:1000',
            'library_max_books_per_student' => 'required|integer|min:1|max:20',
            'library_max_renewals' => 'required|integer|min:0|max:10',
            'library_renew_days' => 'required|integer|min:1|max:30',
            'library_block_on_unpaid_fine' => 'required|in:true,false',
            'library_overdue_reminder_days' => ['nullable', 'string', function ($attribute, $value, $fail) {
                if ($value === '' || $value === null) return;
                foreach (explode(',', $value) as $part) {
                    $part = trim($part);
                    if (!ctype_digit($part) || (int) $part < 1 || (int) $part > 90) {
                        $fail('Overdue Reminder Schedule must be a comma-separated list of whole numbers between 1 and 90 (e.g. 3,7,14).');
                        return;
                    }
                }
            }],
        ]);

        $before = [];
        foreach ($data as $key => $value) {
            $before[$key] = $school->getSetting($key);
            $school->setSetting($key, (string) $value);
        }

        $this->audit->log('library_settings.updated', $school, $before, $data);

        return $this->respond($request, true, 'Library settings saved.');
    }

    // ── Stock Audit ──────────────────────────────────────────────────

    public function stockAudits() {
        $this->authorize('manage_library');
        $audits = LibraryStockAudit::with('conductor')
            ->withCount(['items as total_items_count', 'items as checked_items_count' => fn($q) => $q->whereNotNull('found_quantity')])
            ->orderByDesc('audit_date')->paginate(15);

        // Trend vs the previous completed audit, computed in list order (no N+1: tiny table).
        $completedInOrder = LibraryStockAudit::where('status', 'completed')->orderBy('audit_date')->pluck('total_missing', 'id');
        $ids = $completedInOrder->keys()->values();
        $previousMissing = [];
        foreach ($ids as $i => $id) {
            $previousMissing[$id] = $i > 0 ? $completedInOrder[$ids[$i - 1]] : null;
        }
        $audits->getCollection()->each(function ($a) use ($previousMissing) {
            $a->missing_trend = $previousMissing[$a->id] ?? null;
        });

        // Summary stats
        $lastCompleted = LibraryStockAudit::where('status', 'completed')->orderByDesc('audit_date')->first(['audit_date']);
        $daysSinceLast = $lastCompleted ? (int) today()->diffInDays($lastCompleted->audit_date, false) * -1 : null;
        $stats = [
            'total'             => LibraryStockAudit::count(),
            'completed'         => LibraryStockAudit::where('status', 'completed')->count(),
            'last_date'         => $lastCompleted?->audit_date,
            'days_since'        => $daysSinceLast,
            'total_missing_all' => (int) LibraryStockAudit::where('status', 'completed')->sum('total_missing'),
        ];

        // Last audited per category for drawer context
        $lastAuditedByCat = LibraryStockAudit::where('status', 'completed')
            ->selectRaw('scope_category, MAX(audit_date) as last_date')
            ->groupBy('scope_category')
            ->pluck('last_date', 'scope_category');

        $categories     = BookCategory::orderBy('name')->pluck('name');
        $hasActiveAudit = LibraryStockAudit::where('status', 'in_progress')->exists();
        $activeAudit    = $hasActiveAudit ? LibraryStockAudit::where('status', 'in_progress')->first() : null;

        return view('admin.library.stock-audits', compact('audits', 'categories', 'hasActiveAudit', 'activeAudit', 'stats', 'lastAuditedByCat'));
    }

    public function startStockAudit(Request $request) {
        $this->authorize('manage_library');

        if (LibraryStockAudit::where('status', 'in_progress')->exists()) {
            return $this->respond($request, false, 'An audit is already in progress. Finish or cancel it before starting a new one.');
        }

        $data = $request->validate([
            'category' => 'nullable|string|max:100',
            'notes'    => 'nullable|string|max:1000',
        ]);

        $books = Book::when($data['category'] ?? null, fn($q) => $q->where('category', $data['category']))
            ->orderBy('title')->get();

        if ($books->isEmpty()) {
            return $this->respond($request, false, 'No books match that category.');
        }

        $audit = LibraryStockAudit::create([
            'school_id'      => auth()->user()->school_id,
            'audit_date'     => today(),
            'conducted_by'   => auth()->id(),
            'status'         => 'in_progress',
            'scope_category' => $data['category'] ?? null,
            'notes'          => $data['notes'] ?? null,
            'total_expected' => $books->sum('quantity'),
        ]);

        foreach ($books as $book) {
            LibraryStockAuditItem::create([
                'audit_id' => $audit->id,
                'book_id' => $book->id,
                'expected_quantity' => $book->quantity,
            ]);
        }

        $this->audit->log('library_stock_audit.started', $audit, null, ['scope_category' => $audit->scope_category, 'titles' => $books->count()]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'redirect' => route('admin.library.stock-audits.show', $audit)]);
        }
        return redirect()->route('admin.library.stock-audits.show', $audit)->with('success', 'Stock audit started.');
    }

    public function cancelStockAudit(Request $request, LibraryStockAudit $audit) {
        $this->authorize('manage_library');
        if ($audit->status !== 'in_progress') {
            return $this->respond($request, false, 'Only an in-progress audit can be cancelled.');
        }
        $audit->update(['status' => 'cancelled']);
        $this->audit->log('library_stock_audit.cancelled', $audit);
        return $this->respond($request, true, 'Audit cancelled.');
    }

    public function showStockAudit(Request $request, LibraryStockAudit $audit) {
        $this->authorize('manage_library');
        $items = $audit->items()->with('book')
            ->when($request->filter === 'unchecked', fn($q) => $q->whereNull('found_quantity'))
            ->when($request->search, fn($q) => $q->whereHas('book', fn($b) => $b->where('title', 'like', '%' . $request->search . '%')))
            ->get()
            ->sortBy(fn($item) => $item->book?->title ?? '')
            ->values();

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('admin.library._stock-audit-items', compact('audit', 'items'))->render(),
            ]);
        }

        return view('admin.library.stock-audit-detail', compact('audit', 'items'));
    }

    public function updateStockAuditNotes(Request $request, LibraryStockAudit $audit) {
        $this->authorize('manage_library');
        if ($audit->status !== 'in_progress') {
            return response()->json(['message' => 'Only an in-progress audit can be edited.'], 422);
        }
        $data = $request->validate(['notes' => 'nullable|string|max:1000']);
        $audit->update(['notes' => $data['notes'] ?? null]);
        return response()->json(['message' => 'Notes saved.']);
    }

    public function updateStockAuditItem(Request $request, LibraryStockAuditItem $item) {
        $this->authorize('manage_library');
        $data = $request->validate([
            'found_quantity' => 'required|integer|min:0',
            'condition' => 'required|in:good,damaged,missing',
            'notes' => 'nullable|string|max:255',
        ]);
        $item->update($data);
        return $this->respond($request, true, 'Item updated.');
    }

    public function markRemainingStockAuditItemsGood(Request $request, LibraryStockAudit $audit) {
        $this->authorize('manage_library');
        $count = $audit->items()->whereNull('found_quantity')->count();
        $audit->items()->whereNull('found_quantity')->get()->each(fn($item) =>
            $item->update(['found_quantity' => $item->expected_quantity, 'condition' => 'good'])
        );
        return $this->respond($request, true, "{$count} remaining book(s) marked as found in good condition.");
    }

    public function completeStockAudit(Request $request, LibraryStockAudit $audit) {
        $this->authorize('manage_library');
        $items = $audit->items;

        $audit->update([
            'status' => 'completed',
            'total_found' => $items->sum('found_quantity'),
            'total_missing' => $items->where('condition', 'missing')->count(),
            'total_damaged' => $items->where('condition', 'damaged')->count(),
        ]);

        $this->audit->log('library_stock_audit.completed', $audit, null, [
            'missing' => $audit->total_missing, 'damaged' => $audit->total_damaged,
        ]);

        return redirect()->route('admin.library.stock-audits')->with('success', 'Stock audit completed.');
    }

    /**
     * Write the audit's findings back to the live catalogue: missing books have
     * their quantity reduced by 1 each (down to a floor of 0). Damaged books are
     * left as-is — they're still physically present, just flagged in the notes.
     * One-shot: cannot be reapplied once adjustments_applied_at is set.
     */
    public function applyStockAuditAdjustments(Request $request, LibraryStockAudit $audit) {
        $this->authorize('manage_library');
        if ($audit->status !== 'completed') {
            return $this->respond($request, false, 'Only a completed audit can be applied to the catalogue.');
        }
        if ($audit->adjustments_applied_at) {
            return $this->respond($request, false, 'These adjustments were already applied on ' . $audit->adjustments_applied_at->format('d M Y') . '.');
        }

        $missingItems = $audit->items()->where('condition', 'missing')->with('book')->get();
        $adjusted = 0;
        foreach ($missingItems as $item) {
            $book = $item->book;
            if (!$book) continue;
            $book->update(['quantity' => max(0, $book->quantity - 1)]);
            $adjusted++;
        }

        $audit->update(['adjustments_applied_at' => now()]);
        $this->audit->log('library_stock_audit.adjustments_applied', $audit, null, ['books_adjusted' => $adjusted]);

        return $this->respond($request, true, "Catalogue updated — {$adjusted} book(s) reduced by 1 copy for missing items.");
    }

    public function exportStockAudit(LibraryStockAudit $audit) {
        $this->authorize('manage_library');

        $spreadsheet = (new \App\Exports\StockAuditExport($audit))->build();
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            'stock_audit_' . $audit->audit_date->toDateString() . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    // ── Budget ───────────────────────────────────────────────────────

    public function budget() {
        $this->authorize('manage_library');
        $budgets = LibraryBudget::with('academicYear')->orderByDesc('created_at')->get();
        $years = AcademicYear::orderByDesc('start_date')->get();

        $totals = [
            'allocated' => (float) $budgets->sum('allocated_amount'),
            'spent' => (float) $budgets->sum(fn($b) => $b->spent()),
        ];
        $totals['remaining'] = max(0, $totals['allocated'] - $totals['spent']);

        return view('admin.library.budget', compact('budgets', 'years', 'totals'));
    }

    private function validateBudgetRequest(Request $request): array
    {
        $data = $request->validate([
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'allocated_amount' => 'required|numeric|min:0',
            'period_start' => 'nullable|date',
            'period_end' => 'nullable|date|after_or_equal:period_start',
            'notes' => 'nullable|string|max:500',
        ]);

        // A General (no-year) budget has no other way to scope its spend window,
        // so it must supply an explicit date range — otherwise spent() would sum
        // all-time acquisition cost and collide with any other General budget.
        if (empty($data['academic_year_id']) && (empty($data['period_start']) || empty($data['period_end']))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'period_start' => 'A start and end date are required for a General (no-year) allocation.',
            ]);
        }

        if (!empty($data['academic_year_id'])) {
            $data['period_start'] = null;
            $data['period_end'] = null;
        }

        return $data;
    }

    public function storeBudget(Request $request) {
        $this->authorize('manage_library');
        $data = $this->validateBudgetRequest($request);
        $data['school_id'] = auth()->user()->school_id;
        LibraryBudget::create($data);
        return $this->respond($request, true, 'Budget allocation added.');
    }

    public function updateBudget(Request $request, LibraryBudget $budget) {
        $this->authorize('manage_library');
        $data = $this->validateBudgetRequest($request);
        $budget->update($data);
        return $this->respond($request, true, 'Budget allocation updated.');
    }

    public function destroyBudget(Request $request, LibraryBudget $budget) {
        $this->authorize('manage_library');
        $budget->delete();
        return $this->respond($request, true, 'Budget allocation removed.');
    }
}
