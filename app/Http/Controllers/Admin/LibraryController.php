<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{AcademicYear, Book, BookBorrowing, BookCategory, BookReservation, LibraryBudget, LibraryStockAudit, LibraryStockAuditItem, SchoolClass, Student, Staff};
use App\Services\{AuditService, DashboardService, LibraryService};
use Illuminate\Http\Request;
use Carbon\Carbon;

class LibraryController extends Controller {
    public function __construct(private AuditService $audit, private LibraryService $library) {}

    public function index() {
        $this->authorize('view_library');

        $data = app(DashboardService::class)->librarianData();
        $data['unpaidFines'] = BookBorrowing::where('fine_amount', '>', 0)->where('fine_paid', false)->where('fine_waived', false)->sum('fine_amount');

        return view('admin.library.index', $data);
    }

    public function books(Request $request) {
        $this->authorize('view_library');

        $sort = in_array($request->sort, ['title', 'author', 'category', 'quantity', 'accession_number']) ? $request->sort : 'title';
        $direction = $request->direction === 'desc' ? 'desc' : 'asc';
        $perPage = (int) $request->input('per_page', config('school-erp.pagination', 20));
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;

        $books = Book::when($request->search, fn($q) => $q->where('title', 'like', "%{$request->search}%")->orWhere('author', 'like', "%{$request->search}%")->orWhere('isbn', 'like', "%{$request->search}%")->orWhere('category', 'like', "%{$request->search}%")->orWhere('barcode', 'like', "%{$request->search}%"))
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->withCount('activeBorrowings')
            ->orderBy($sort, $direction)
            ->paginate($perPage)->withQueryString();
        $categoryList = BookCategory::orderBy('name')->get(['id', 'name']);
        $categories = $categoryList->pluck('name');

        $stats = [
            'total_books' => Book::count(),
            'total_copies' => (int) Book::sum('quantity'),
            'borrowed' => BookBorrowing::whereNull('returned_date')->count(),
            'categories' => $categories->count(),
        ];
        $stats['available_copies'] = max(0, $stats['total_copies'] - $stats['borrowed']);

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('admin.library._books-table', compact('books', 'sort', 'direction', 'categories'))->render(),
                'categoryList' => $categoryList,
                'stats' => $stats,
                'categories' => $categories,
            ]);
        }

        return view('admin.library.books', compact('books', 'categories', 'categoryList', 'stats', 'sort', 'direction', 'perPage'));
    }

    public function storeCategory(Request $request) {
        $this->authorize('manage_books');
        $schoolId = auth()->user()->school_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', \Illuminate\Validation\Rule::unique('book_categories')->where('school_id', $schoolId)],
        ]);

        $category = BookCategory::create(['school_id' => $schoolId, 'name' => $data['name']]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Category added.', 'category' => $category]);
        }
        return back()->with('success', 'Category added.');
    }

    public function updateCategory(Request $request, BookCategory $category) {
        $this->authorize('manage_books');
        $schoolId = auth()->user()->school_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', \Illuminate\Validation\Rule::unique('book_categories')->where('school_id', $schoolId)->ignore($category->id)],
        ]);

        $oldName = $category->name;
        $category->update(['name' => $data['name']]);
        Book::where('school_id', $schoolId)->where('category', $oldName)->update(['category' => $data['name']]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Category renamed.', 'category' => $category]);
        }
        return back()->with('success', 'Category renamed.');
    }

    public function destroyCategory(Request $request, BookCategory $category) {
        $this->authorize('manage_books');
        $inUse = Book::where('school_id', $category->school_id)->where('category', $category->name)->count();
        if ($inUse > 0) {
            return $this->respond($request, false, "Cannot delete — {$inUse} book(s) still use this category.");
        }

        $category->delete();
        return $this->respond($request, true, 'Category deleted.');
    }

    public function downloadBooksTemplate() {
        $this->authorize('manage_books');
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\BookImportTemplate(current_school()?->name ?? ''),
            'book_import_template.xlsx'
        );
    }

    private const IMPORT_PREVIEW_LIMIT = 200;

    /**
     * Step 1 of the import flow: parse the uploaded file, classify every row
     * (missing fields, duplicates, unrecognised categories, malformed ISBNs,
     * defaulted quantity), and cache the full parsed row set under a token.
     * Nothing is written to the database here.
     */
    public function previewImportBooks(Request $request) {
        $this->authorize('manage_books');
        $request->validate(['file' => 'required|file|mimes:csv,xlsx,xls|max:5120']);

        $schoolId = auth()->user()->school_id;
        $rawRows = \Maatwebsite\Excel\Facades\Excel::toArray(new \App\Imports\BooksImport(), $request->file('file'))[0] ?? [];
        $rows = $this->normalizeBookRows($rawRows);

        $existingIsbns = Book::where('school_id', $schoolId)->whereNotNull('isbn')->where('isbn', '!=', '')
            ->pluck('isbn')->map(fn($v) => $this->normalizeIsbn($v))->filter()->flip();
        $existingTitleAuthors = Book::where('school_id', $schoolId)
            ->get(['title', 'author'])
            ->map(fn($b) => strtolower(trim($b->title)) . '|' . strtolower(trim($b->author)))
            ->flip();
        $existingCategoriesLower = BookCategory::where('school_id', $schoolId)->pluck('name')
            ->map(fn($n) => strtolower(trim($n)))->flip();

        $classified = [];
        $summary = ['ready' => 0, 'duplicate' => 0, 'error' => 0, 'new_categories' => 0];
        $newCategoryNames = [];

        foreach ($rows as $row) {
            $item = $this->classifyImportRow($row, $existingIsbns, $existingTitleAuthors, $existingCategoriesLower);
            if ($item['status'] === 'blank') continue; // empty template row — not part of the preview

            $summary[$item['status']]++;
            if ($item['category_new']) $newCategoryNames[strtolower($item['category'])] = true;
            $classified[] = $item;
        }
        $summary['new_categories'] = count($newCategoryNames);

        $token = (string) \Illuminate\Support\Str::uuid();
        \Illuminate\Support\Facades\Cache::put("book_import_{$schoolId}_{$token}", $rows, now()->addMinutes(15));

        return response()->json([
            'token' => $token,
            'total' => count($classified),
            'truncated' => count($classified) > self::IMPORT_PREVIEW_LIMIT,
            'rows' => array_slice($classified, 0, self::IMPORT_PREVIEW_LIMIT),
            'summary' => $summary,
        ]);
    }

    /**
     * Step 2: commit the previously-previewed rows (looked up by token, not
     * re-uploaded). Auto-creates any category names not already in the
     * managed list.
     */
    public function confirmImportBooks(Request $request) {
        $this->authorize('manage_books');
        $request->validate(['token' => 'required|string']);

        $schoolId = auth()->user()->school_id;
        $cacheKey = "book_import_{$schoolId}_{$request->token}";
        $rows = \Illuminate\Support\Facades\Cache::get($cacheKey);

        if ($rows === null) {
            return $this->respond($request, false, 'This preview has expired. Please re-upload the file.');
        }

        $existingCategories = BookCategory::where('school_id', $schoolId)->pluck('name', 'name')
            ->mapWithKeys(fn($name) => [strtolower(trim($name)) => $name]);
        $lastAccession = (int) Book::where('school_id', $schoolId)->max('accession_number');
        $saved = 0;
        $newCategories = 0;
        $errors = [];

        foreach ($rows as $i => $row) {
            $title = trim($row['title'] ?? '');
            $author = trim($row['author'] ?? '');
            if ($title === '' && $author === '') {
                continue; // blank template row — skip silently
            }
            if ($title === '' || $author === '') {
                $errors[] = 'Row ' . ($i + 2) . ': title and author are required.';
                continue;
            }

            $category = trim((string) ($row['category'] ?? ''));
            if ($category !== '' && !$existingCategories->has(strtolower($category))) {
                BookCategory::create(['school_id' => $schoolId, 'name' => $category]);
                $existingCategories->put(strtolower($category), $category);
                $newCategories++;
            }

            $lastAccession++;
            Book::create([
                'school_id' => $schoolId,
                'title' => $title,
                'author' => $author,
                'isbn' => $row['isbn'] ?? null,
                'category' => $category !== '' ? $category : null,
                'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                'shelf_location' => $row['shelf_location'] ?? null,
                'publisher' => $row['publisher'] ?? null,
                'year_published' => $row['year_published'] ?? null,
                'accession_number' => str_pad($lastAccession, 5, '0', STR_PAD_LEFT),
                'barcode' => 'BK' . $schoolId . str_pad($lastAccession, 6, '0', STR_PAD_LEFT),
            ]);
            $saved++;
        }

        \Illuminate\Support\Facades\Cache::forget($cacheKey);

        $message = "{$saved} book(s) imported.";
        if ($newCategories > 0) {
            $message .= " {$newCategories} new categor" . ($newCategories === 1 ? 'y' : 'ies') . " created.";
        }
        if (count($errors)) {
            $message .= ' ' . count($errors) . ' row(s) skipped: ' . implode(' ', array_slice($errors, 0, 3)) . (count($errors) > 3 ? ' …' : '');
        }

        return $this->respond($request, $saved > 0, $message);
    }

    private function normalizeIsbn(?string $isbn): ?string
    {
        $isbn = preg_replace('/[^0-9Xx]/', '', (string) $isbn);
        return $isbn !== '' ? strtoupper($isbn) : null;
    }

    /**
     * Classify a single normalized import row for the preview step: missing
     * fields, duplicate of an existing book, unrecognised category, malformed
     * ISBN, and whether quantity was left blank (and so will default to 1).
     */
    private function classifyImportRow(array $row, $existingIsbns, $existingTitleAuthors, $existingCategoriesLower): array
    {
        $title = trim((string) ($row['title'] ?? ''));
        $author = trim((string) ($row['author'] ?? ''));
        $isbnRaw = trim((string) ($row['isbn'] ?? ''));
        $category = trim((string) ($row['category'] ?? ''));
        $quantityRaw = $row['quantity'] ?? null;

        $issues = [];
        $status = 'ready';

        if ($title === '' && $author === '') {
            return [
                'title' => $title, 'author' => $author, 'isbn' => $isbnRaw, 'category' => $category,
                'quantity' => null, 'status' => 'blank', 'issues' => [], 'category_new' => false,
                'isbn_invalid' => false, 'quantity_defaulted' => false,
            ];
        }

        if ($title === '' || $author === '') {
            $issues[] = 'Missing ' . ($title === '' ? 'title' : 'author');
            $status = 'error';
        }

        $isbnNormalized = $this->normalizeIsbn($isbnRaw);
        $isbnInvalid = $isbnRaw !== '' && !in_array(strlen($isbnNormalized ?? ''), [10, 13], true);
        if ($isbnInvalid) $issues[] = 'ISBN format looks off';

        $isDuplicate = false;
        if ($isbnNormalized && isset($existingIsbns[$isbnNormalized])) {
            $isDuplicate = true;
        } elseif ($title !== '' && $author !== '' && isset($existingTitleAuthors[strtolower($title) . '|' . strtolower($author)])) {
            $isDuplicate = true;
        }
        if ($isDuplicate) {
            $issues[] = 'Already in catalog';
            if ($status !== 'error') $status = 'duplicate';
        }

        $categoryNew = $category !== '' && !isset($existingCategoriesLower[strtolower($category)]);
        if ($categoryNew) $issues[] = 'New category — will be created';

        $quantityDefaulted = $quantityRaw === null || trim((string) $quantityRaw) === '';
        if ($quantityDefaulted) $issues[] = 'Quantity defaulted to 1';

        return [
            'title' => $title, 'author' => $author, 'isbn' => $isbnRaw, 'category' => $category,
            'quantity' => $quantityDefaulted ? 1 : (int) $quantityRaw,
            'status' => $status, 'issues' => $issues,
            'category_new' => $categoryNew, 'isbn_invalid' => $isbnInvalid, 'quantity_defaulted' => $quantityDefaulted,
        ];
    }

    /**
     * Our styled import template puts the real header row at row 4 (after the school
     * name banner and subtitle), so WithHeadingRow's fixed row-1 assumption mis-keys
     * everything. Scan row values for the 'title' marker to find the real header,
     * then re-key subsequent rows against it. Plain single-row CSV/Excel uploads have
     * no such marker among their data values, so they pass through already correctly
     * keyed by WithHeadingRow.
     */
    private function normalizeBookRows(array $rawRows): array
    {
        $headerIdx = null;
        $headerCols = [];

        foreach ($rawRows as $i => $row) {
            $values = array_values((array) $row);
            foreach ($values as $cell) {
                if (is_string($cell) && strtolower(trim($cell)) === 'title') {
                    $headerIdx = $i;
                    $headerCols = $values;
                    break 2;
                }
            }
        }

        if ($headerIdx === null) return $rawRows;

        $normalized = [];
        foreach (array_slice($rawRows, $headerIdx + 1) as $row) {
            $values = array_values((array) $row);
            $assoc = [];
            foreach ($headerCols as $k => $key) {
                $col = \Illuminate\Support\Str::slug((string) $key, '_');
                if ($col === '') continue;
                $assoc[$col] = $values[$k] ?? null;
            }
            $normalized[] = $assoc;
        }

        return $normalized;
    }

    public function bookHistory(Book $book) {
        $this->authorize('view_library');
        $history = $book->borrowings()
            ->with(['student:id,full_name,index_number', 'staff:id,full_name'])
            ->orderByDesc('borrowed_date')
            ->limit(50)
            ->get()
            ->map(fn($b) => [
                'borrower' => $b->student->full_name ?? $b->staff->full_name ?? '—',
                'borrowed_date' => $b->borrowed_date?->format('d M Y'),
                'due_date' => $b->due_date?->format('d M Y'),
                'returned_date' => $b->returned_date?->format('d M Y'),
                'status' => $b->returned_date ? 'Returned' : ($b->due_date?->isPast() ? 'Overdue' : 'Borrowed'),
                'fine' => (float) $b->fine_amount,
            ]);

        return response()->json(['book' => $book->only(['title', 'author', 'accession_number', 'barcode']), 'history' => $history]);
    }

    public function bookEditData(Book $book) {
        $this->authorize('manage_books');
        $payload = $book->only(['id', 'title', 'author', 'isbn', 'category', 'quantity', 'shelf_location', 'publisher', 'year_published', 'description', 'max_borrow_days', 'acquisition_cost', 'replacement_cost', 'vendor']);
        $payload['acquisition_date'] = $book->acquisition_date?->format('Y-m-d');
        $payload['cover_image_url']  = $book->cover_image ? \Illuminate\Support\Facades\Storage::url($book->cover_image) : null;
        return response()->json($payload);
    }

    public function issueForm() {
        $this->authorize('issue_books');
        $school = current_school();
        $defaultMaxBorrowDays = (int) ($school?->getSetting('library_max_borrow_days', $school?->library_max_borrow_days ?? 14));

        $books = Book::where('quantity', '>', 0)
            ->withCount('activeBorrowings')
            ->orderBy('title')->get()
            ->map(fn($b) => [
                'id' => $b->id,
                'title' => $b->title,
                'author' => $b->author,
                'available' => max(0, $b->quantity - $b->active_borrowings_count),
                'max_borrow_days' => $b->max_borrow_days ?? $defaultMaxBorrowDays,
            ]);

        return view('admin.library.issue', compact('books', 'defaultMaxBorrowDays'));
    }

    public function checkEligibility(Request $request) {
        $this->authorize('issue_books');
        $request->validate(['student_id' => 'required|integer|exists:students,id']);
        return response()->json($this->library->canBorrow((int) $request->student_id));
    }

    public function returnForm(Request $request) {
        $this->authorize('issue_books');

        $active = BookBorrowing::whereNull('returned_date')
            ->with(['book', 'student', 'staff'])
            ->when($request->search, function ($q) use ($request) {
                $term = $request->search;
                $q->where(function ($q2) use ($term) {
                    $q2->whereHas('book', fn($b) => $b->where('title', 'like', "%{$term}%")->orWhere('barcode', 'like', "%{$term}%"))
                       ->orWhereHas('student', fn($s) => $s->where('full_name', 'like', "%{$term}%"))
                       ->orWhereHas('staff', fn($s) => $s->where('full_name', 'like', "%{$term}%"));
                });
            })
            ->orderByRaw('(due_date < ?) desc', [today()->toDateString()])
            ->orderBy('due_date')
            ->paginate(20)->withQueryString();

        $overdueNow = BookBorrowing::whereNull('returned_date')->where('due_date', '<', today())
            ->with(['book:id,title', 'student:id,full_name', 'staff:id,full_name'])
            ->orderBy('due_date')->limit(6)->get();
        $overdueCount = BookBorrowing::whereNull('returned_date')->where('due_date', '<', today())->count();
        $returnedTodayCount = BookBorrowing::whereDate('returned_date', today())->count();

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('admin.library._return-list', compact('active'))->render(),
                'total' => $active->total(),
                'overdue_count' => $overdueCount,
                'returned_today_count' => $returnedTodayCount,
                'overdue_now' => $overdueNow->map(fn($ob) => [
                    'title' => $ob->book?->title ?? '—',
                    'borrower' => $ob->student?->full_name ?? $ob->staff?->full_name ?? '—',
                    'days' => $ob->due_date->diffInDays(today(), true),
                ]),
            ]);
        }

        return view('admin.library.return-form', compact('active', 'overdueNow', 'overdueCount', 'returnedTodayCount'));
    }

    /**
     * Librarian scans/types a book barcode; look up the matching active
     * borrowing so the return can be confirmed without scrolling/searching.
     */
    public function lookupByBarcode(Request $request) {
        $this->authorize('issue_books');
        $request->validate(['barcode' => 'required|string']);

        $borrowing = BookBorrowing::whereNull('returned_date')
            ->whereHas('book', fn($b) => $b->where('barcode', $request->barcode))
            ->with(['book', 'student', 'staff'])
            ->first();

        if (!$borrowing) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'borrowing' => [
                'id' => $borrowing->id,
                'book_title' => $borrowing->book?->title,
                'borrower' => $borrowing->student?->full_name ?? $borrowing->staff?->full_name ?? '—',
                'due_date' => $borrowing->due_date?->format('d M Y'),
                'is_overdue' => $borrowing->is_overdue,
                'fine_preview' => $this->library->calculateFine($borrowing),
            ],
        ]);
    }

    public function exportReturnsLog(Request $request) {
        $this->authorize('issue_books');
        $from = $request->date('from') ?? today();
        $to = $request->date('to') ?? today();

        $spreadsheet = (new \App\Exports\ReturnsLogExport($from, $to))->build();
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        $filename = 'returns_log_' . $from->toDateString() . '_to_' . $to->toDateString() . '.xlsx';

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function storeBook(Request $request) {
        $this->authorize('manage_books');
        $data = $request->validate([
            'isbn' => 'nullable|string|max:20', 'title' => 'required|string|max:255',
            'author' => 'required|string|max:255', 'category' => 'nullable|string|max:100',
            'quantity' => 'required|integer|min:1', 'shelf_location' => 'nullable|string|max:50',
            'publisher' => 'nullable|string|max:255',
            'year_published' => 'nullable|integer|min:1800|max:' . date('Y'),
            'description' => 'nullable|string|max:1000',
            'max_borrow_days' => 'nullable|integer|min:1|max:90',
            'cover_image' => 'nullable|image|max:2048',
            'acquisition_date' => 'nullable|date',
            'acquisition_cost' => 'nullable|numeric|min:0',
            'replacement_cost' => 'nullable|numeric|min:0',
            'vendor' => 'nullable|string|max:200',
        ]);

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('library/covers', 'public');
        }

        $schoolId = auth()->user()->school_id;
        $lastAccession = Book::where('school_id', $schoolId)->max('accession_number');
        $nextAccession = $lastAccession ? ((int) $lastAccession) + 1 : 1;
        $data['accession_number'] = str_pad($nextAccession, 5, '0', STR_PAD_LEFT);
        $data['barcode'] = 'BK' . $schoolId . str_pad($nextAccession, 6, '0', STR_PAD_LEFT);

        Book::create(array_merge($data, ['school_id' => $schoolId]));
        return $this->respond($request, true, 'Book added to catalog.');
    }

    public function updateBook(Request $request, Book $book) {
        $this->authorize('manage_books');
        $data = $request->validate([
            'isbn' => 'nullable|string|max:20', 'title' => 'required|string|max:255',
            'author' => 'required|string|max:255', 'category' => 'nullable|string|max:100',
            'quantity' => 'required|integer|min:1', 'shelf_location' => 'nullable|string|max:50',
            'publisher' => 'nullable|string|max:255',
            'year_published' => 'nullable|integer|min:1800|max:' . date('Y'),
            'description' => 'nullable|string|max:1000',
            'max_borrow_days' => 'nullable|integer|min:1|max:90',
            'cover_image' => 'nullable|image|max:2048',
            'acquisition_date' => 'nullable|date',
            'acquisition_cost' => 'nullable|numeric|min:0',
            'replacement_cost' => 'nullable|numeric|min:0',
            'vendor' => 'nullable|string|max:200',
        ]);

        if ($request->hasFile('cover_image')) {
            if ($book->cover_image) \Illuminate\Support\Facades\Storage::disk('public')->delete($book->cover_image);
            $data['cover_image'] = $request->file('cover_image')->store('library/covers', 'public');
        }

        $book->update($data);
        return $this->respond($request, true, 'Book updated.');
    }

    public function destroyBook(Request $request, Book $book) {
        $this->authorize('manage_books');
        if ($book->activeBorrowings()->count() > 0) {
            return $this->respond($request, false, 'Cannot delete — book has active borrowings.');
        }
        $book->delete();
        return $this->respond($request, true, 'Book removed from catalog.');
    }

    public function bulkDestroyBooks(Request $request) {
        $this->authorize('manage_books');
        $data = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer']);

        $books = Book::whereIn('id', $data['ids'])->withCount('activeBorrowings')->get();
        $deleted = 0;
        $skipped = 0;
        foreach ($books as $book) {
            if ($book->active_borrowings_count > 0) {
                $skipped++;
                continue;
            }
            $book->delete();
            $deleted++;
        }

        $message = "{$deleted} book(s) deleted.";
        if ($skipped) $message .= " {$skipped} skipped (active borrowings).";

        return $this->respond($request, $deleted > 0, $message);
    }

    public function bulkUpdateBooksCategory(Request $request) {
        $this->authorize('manage_books');
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'category' => 'nullable|string|max:100',
        ]);

        $schoolId = auth()->user()->school_id;
        $category = trim((string) ($data['category'] ?? ''));

        if ($category !== '' && !BookCategory::where('school_id', $schoolId)->where('name', $category)->exists()) {
            BookCategory::create(['school_id' => $schoolId, 'name' => $category]);
        }

        $count = Book::whereIn('id', $data['ids'])->update(['category' => $category !== '' ? $category : null]);

        return $this->respond($request, true, "{$count} book(s) updated.");
    }

    /**
     * Books page interactions are AJAX-driven (live search/filter/CRUD without page
     * reloads). Respond with JSON when the client asked for it; fall back to a normal
     * redirect+flash otherwise so the routes still work without JS.
     */
    private function respond(Request $request, bool $success, string $message)
    {
        if ($request->wantsJson()) {
            return response()->json(['success' => $success, 'message' => $message], $success ? 200 : 422);
        }

        return back()->with($success ? 'success' : 'error', $message);
    }

    public function borrow(Request $request) {
        $this->authorize('issue_books');
        $data = $request->validate([
            'book_id' => 'required|exists:books,id',
            'borrower_type' => 'required|in:student,staff',
            'borrower_id' => 'required|integer',
            'due_date' => 'required|date|after:today',
            'condition_at_issue' => 'nullable|in:new,good,fair',
        ]);

        $book = Book::findOrFail($data['book_id']);
        if (!$book->is_available) {
            return $this->respond($request, false, 'No copies available.');
        }

        if ($data['borrower_type'] === 'student') {
            $check = $this->library->canBorrow($data['borrower_id']);
            if (!$check['allowed']) {
                return $this->respond($request, false, implode(' ', $check['errors']));
            }
        }

        $school = current_school();
        $maxDays = $book->max_borrow_days ?? $school?->getSetting('library_max_borrow_days', $school?->library_max_borrow_days ?? 14);
        $maxDue = now()->addDays((int) $maxDays)->toDateString();
        if ($data['due_date'] > $maxDue) {
            return $this->respond($request, false, "Maximum borrow period is {$maxDays} days.");
        }

        BookBorrowing::create([
            'school_id' => $school->id,
            'book_id' => $data['book_id'],
            'borrower_type' => $data['borrower_type'],
            $data['borrower_type'] . '_id' => $data['borrower_id'],
            'borrowed_date' => today(),
            'due_date' => $data['due_date'],
            'issued_by' => auth()->id(),
            'condition_at_issue' => $data['condition_at_issue'] ?? 'good',
        ]);

        return $this->respond($request, true, 'Book issued successfully.');
    }

    private const UNDO_RETURN_WINDOW_SECONDS = 60;

    public function returnBook(Request $request, BookBorrowing $borrowing) {
        $this->authorize('issue_books');
        $request->validate(['condition_at_return' => 'nullable|in:new,good,fair,damaged,lost']);

        $result = $this->processReturn($borrowing->id, $request->condition_at_return);
        if (!$result['success']) {
            return $this->respond($request, false, $result['message']);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $result['message'], 'borrowing_id' => $borrowing->id, 'undo_window' => self::UNDO_RETURN_WINDOW_SECONDS]);
        }
        return back()->with('success', $result['message']);
    }

    public function bulkReturnBooks(Request $request) {
        $this->authorize('issue_books');
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'condition_at_return' => 'nullable|in:new,good,fair,damaged,lost',
        ]);

        $returned = 0;
        $errors = [];
        foreach ($data['ids'] as $id) {
            $result = $this->processReturn((int) $id, $data['condition_at_return'] ?? null);
            if ($result['success']) {
                $returned++;
            } else {
                $errors[] = "#{$id}: {$result['message']}";
            }
        }

        $message = "{$returned} book(s) returned.";
        if (count($errors)) {
            $message .= ' ' . count($errors) . ' skipped: ' . implode(' ', array_slice($errors, 0, 3)) . (count($errors) > 3 ? ' …' : '');
        }

        return $this->respond($request, $returned > 0, $message);
    }

    /**
     * Core "return one borrowing" logic, shared by the single-row Return
     * button and the bulk-return action. Transaction-safe against
     * concurrent/double-submit returns via a row lock.
     */
    private function processReturn(int $borrowingId, ?string $condition): array
    {
        try {
            $result = \Illuminate\Support\Facades\DB::transaction(function () use ($borrowingId, $condition) {
                // Re-fetch under a row lock so two concurrent "Return" clicks (or a
                // double-submit) can't both process the same borrowing.
                $locked = BookBorrowing::whereKey($borrowingId)->lockForUpdate()->first();
                if (!$locked || $locked->returned_date) {
                    throw new \RuntimeException('ALREADY_RETURNED');
                }

                $fine = $this->library->calculateFine($locked, $condition);
                $locked->update([
                    'returned_date'       => today(),
                    'fine_amount'         => $fine,
                    'returned_to'         => auth()->id(),
                    'condition_at_return' => $condition,
                ]);

                // Decrement copy count for lost or damaged-beyond-use returns
                if (in_array($condition, ['lost', 'damaged'])) {
                    $book = Book::find($locked->book_id);
                    if ($book && $book->quantity > 0) {
                        $book->decrement('quantity');
                    }
                }

                // Fine notification via SMS
                if ($fine > 0 && $locked->student_id) {
                    try {
                        $student  = \App\Models\Student::find($locked->student_id);
                        $bookObj  = Book::find($locked->book_id);
                        if ($student && $bookObj) {
                            $currency = current_school()?->currency() ?? 'GHS';
                            $smsMsg = in_array($condition, ['lost','damaged'])
                                ? "{$student->full_name}, you have been charged {$currency} " . number_format($fine, 2) . " for a {$condition} library book: {$bookObj->title}. Please settle with the library."
                                : "{$student->full_name}, you have an overdue fine of {$currency} " . number_format($fine, 2) . " for \"{$bookObj->title}\". Please settle with the library.";
                            app(\App\Services\SmsService::class)->send($student->phone ?? '', $smsMsg, current_school());
                        }
                    } catch (\Throwable) { /* SMS failure must not abort return */ }
                }

                $next = BookReservation::nextInQueue($locked->book_id);
                if ($next) {
                    $next->update(['status' => 'ready', 'notified_at' => now(), 'expires_at' => now()->addDays(3)]);
                }

                return ['borrowing' => $locked, 'fine' => $fine, 'reservation' => $next];
            });
        } catch (\RuntimeException $e) {
            return ['success' => false, 'message' => 'Already returned (possibly by someone else just now).'];
        }

        $this->audit->log('book_borrowing.returned', $result['borrowing'], null, [
            'fine_amount'         => $result['fine'],
            'condition_at_return' => $condition,
        ]);

        \Illuminate\Support\Facades\Cache::put(
            "book_return_undo_{$borrowingId}",
            ['reservation_id' => $result['reservation']?->id],
            now()->addSeconds(self::UNDO_RETURN_WINDOW_SECONDS)
        );

        $currency = current_school()?->currency() ?? 'GHS';
        $msg = $result['fine'] > 0 ? "Book returned. Fine: {$currency} " . number_format($result['fine'], 2) : 'Book returned successfully.';
        if ($result['reservation']) $msg .= ' Next student in reservation queue has been notified.';

        return ['success' => true, 'message' => $msg];
    }

    /**
     * Reverse a return made within the last UNDO_RETURN_WINDOW_SECONDS —
     * covers the "wrong book clicked" mistake at a busy circulation desk.
     */
    public function undoReturn(Request $request, BookBorrowing $borrowing) {
        $this->authorize('issue_books');
        $cacheKey = "book_return_undo_{$borrowing->id}";
        $undoData = \Illuminate\Support\Facades\Cache::get($cacheKey);

        if ($undoData === null) {
            return $this->respond($request, false, 'Undo window has expired.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($borrowing, $undoData) {
            $borrowing->update([
                'returned_date' => null,
                'fine_amount' => 0,
                'returned_to' => null,
                'condition_at_return' => null,
            ]);

            if ($undoData['reservation_id']) {
                BookReservation::whereKey($undoData['reservation_id'])->update([
                    'status' => 'waiting', 'notified_at' => null, 'expires_at' => null,
                ]);
            }
        });

        \Illuminate\Support\Facades\Cache::forget($cacheKey);
        $this->audit->log('book_borrowing.return_undone', $borrowing);

        return $this->respond($request, true, 'Return undone — book is active again.');
    }

    public function renewBorrowing(Request $request, BookBorrowing $borrowing) {
        $this->authorize('issue_books');
        $result = $this->library->renewBorrowing($borrowing);

        if (!$result['success']) return $this->respond($request, false, $result['error']);
        $this->audit->log('book_borrowing.renewed', $borrowing, null, ['new_due' => $result['new_due']]);
        return $this->respond($request, true, "Renewed. New due date: {$result['new_due']}. Renewals left: {$result['renewals_left']}");
    }

    public function payFine(Request $request, BookBorrowing $borrowing) {
        $this->authorize('issue_books');
        $this->library->payFine($borrowing);
        $this->audit->log('book_borrowing.fine_paid', $borrowing, null, ['fine_amount' => $borrowing->fine_amount]);
        return $this->respond($request, true, 'Fine marked as paid.');
    }

    public function waiveFine(Request $request, BookBorrowing $borrowing) {
        $this->authorize('manage_fines');
        $request->validate(['reason' => 'required|string|max:255']);
        $this->library->waiveFine($borrowing, $request->reason);
        $this->audit->log('book_borrowing.fine_waived', $borrowing, null, ['reason' => $request->reason, 'fine_amount' => $borrowing->fine_amount]);
        return $this->respond($request, true, 'Fine waived.');
    }

    public function studentHistory(Student $student) {
        $this->authorize('view_library');
        $history = $this->library->studentHistory($student->id);
        return view('admin.library.student-history', compact('student', 'history'));
    }

    public function overdueList(Request $request) {
        $this->authorize('view_library');
        $school = current_school();
        $fineRate = (float) ($school?->getSetting('library_fine_per_day', $school?->library_fine_rate ?? 1));

        $overdue = BookBorrowing::with(['book', 'student', 'staff'])
            ->whereNull('returned_date')
            ->where('due_date', '<', today())
            ->when($request->search, function ($q) use ($request) {
                $term = $request->search;
                $q->where(function ($q2) use ($term) {
                    $q2->whereHas('book', fn($b) => $b->where('title', 'like', "%{$term}%")->orWhere('barcode', 'like', "%{$term}%"))
                       ->orWhereHas('student', fn($s) => $s->where('full_name', 'like', "%{$term}%"))
                       ->orWhereHas('staff', fn($s) => $s->where('full_name', 'like', "%{$term}%"));
                });
            })
            ->orderBy('due_date')
            ->paginate(20)->withQueryString();

        $overdue->getCollection()->transform(function ($b) use ($fineRate) {
            $b->days_overdue = $b->due_date->diffInDays(today(), true);
            $b->current_fine = $b->days_overdue * $fineRate;
            return $b;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('admin.library._overdue-list', compact('overdue'))->render(),
                'total' => $overdue->total(),
            ]);
        }

        return view('admin.library.overdue', compact('overdue'));
    }

    public function sendOverdueNotifications(Request $request) {
        $this->authorize('issue_books');
        $sent = $this->library->sendOverdueNotifications();
        return $this->respond($request, true, "{$sent} overdue notification(s) sent to parents.");
    }

    public function exportOverdueList(Request $request) {
        $this->authorize('view_library');
        $school = current_school();
        $fineRate = (float) ($school?->getSetting('library_fine_per_day', $school?->library_fine_rate ?? 1));

        $spreadsheet = (new \App\Exports\OverdueBooksExport($fineRate))->build();
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            'overdue_books_' . today()->toDateString() . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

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

    public function searchStudents(Request $request) {
        $this->authorize('view_library');
        $students = Student::where('is_active', true)
            ->where(function ($q) use ($request) {
                $q->where('full_name', 'like', "%{$request->q}%")
                  ->orWhere('index_number', 'like', "%{$request->q}%");
            })
            ->with('class:id,name')
            ->limit(10)->get(['id', 'full_name', 'index_number', 'class_id']);

        return response()->json($students->map(fn($s) => [
            'id' => $s->id, 'name' => $s->full_name,
            'index' => $s->index_number, 'class' => $s->class?->name,
        ]));
    }

    private function finesTabQuery(string $tab)
    {
        $query = BookBorrowing::with(['book', 'student', 'staff'])->where('fine_amount', '>', 0);

        return match ($tab) {
            'collected' => $query->where('fine_paid', true)->orderByDesc('updated_at'),
            'waived' => $query->where('fine_waived', true)->orderByDesc('updated_at'),
            default => $query->where('fine_paid', false)->where('fine_waived', false)->orderByDesc('fine_amount'),
        };
    }

    public function finesReport(Request $request) {
        $this->authorize('view_library');
        $tab = in_array($request->tab, ['unpaid', 'collected', 'waived']) ? $request->tab : 'unpaid';

        $rows = $this->finesTabQuery($tab)
            ->when($request->search, function ($q) use ($request) {
                $term = $request->search;
                $q->where(function ($q2) use ($term) {
                    $q2->whereHas('book', fn($b) => $b->where('title', 'like', "%{$term}%"))
                       ->orWhereHas('student', fn($s) => $s->where('full_name', 'like', "%{$term}%"))
                       ->orWhereHas('staff', fn($s) => $s->where('full_name', 'like', "%{$term}%"));
                });
            })
            ->paginate(20)->withQueryString();

        $totalUnpaid = (float) $this->finesTabQuery('unpaid')->sum('fine_amount');
        $totalCollected = (float) $this->finesTabQuery('collected')->sum('fine_amount');
        $totalWaived = (float) $this->finesTabQuery('waived')->sum('fine_amount');

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('admin.library._fines-table', compact('rows', 'tab'))->render(),
                'total' => $rows->total(),
                'total_unpaid' => $totalUnpaid,
                'total_collected' => $totalCollected,
                'total_waived' => $totalWaived,
            ]);
        }

        return view('admin.library.fines', compact('rows', 'tab', 'totalUnpaid', 'totalCollected', 'totalWaived'));
    }

    public function exportFines(Request $request) {
        $this->authorize('view_library');
        $tab = in_array($request->tab, ['unpaid', 'collected', 'waived']) ? $request->tab : 'unpaid';
        $rows = $this->finesTabQuery($tab)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Borrower', 'Type', 'Book', 'Due Date', 'Fine', 'Waiver Reason']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->student?->full_name ?? $r->staff?->full_name,
                    $r->borrower_type,
                    $r->book?->title,
                    $r->due_date?->format('Y-m-d'),
                    number_format((float) $r->fine_amount, 2),
                    $r->fine_waiver_reason ?? '—',
                ]);
            }
            fclose($out);
        }, "library_fines_{$tab}_" . today()->toDateString() . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportExcel(Request $request) {
        $this->authorize('view_library');

        $books = Book::when($request->search, fn($q) => $q->where('title', 'like', "%{$request->search}%")->orWhere('author', 'like', "%{$request->search}%")->orWhere('isbn', 'like', "%{$request->search}%"))
            ->withCount('activeBorrowings')
            ->orderBy('title')
            ->limit(2000)
            ->get();

        $school = current_school();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Book Catalog');
        $sheet->setShowGridlines(false);
        $lastCol = 'I';
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($school->name ?? 'SCHOOL'));
        $sheet->getStyle('A1')->applyFromArray(['font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '059669']], 'alignment' => ['horizontal' => 'center', 'vertical' => 'center']]);
        $sheet->getRowDimension(1)->setRowHeight(34);
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Library Book Catalog     |     Generated: ' . now()->format('d M Y, H:i') . '     |     ' . $books->count() . ' books');
        $sheet->getStyle('A2')->applyFromArray(['font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '065F46']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']], 'alignment' => ['horizontal' => 'center']]);
        $sheet->getRowDimension(2)->setRowHeight(22);
        $sheet->getRowDimension(3)->setRowHeight(8);
        $headers = ['#', 'Title', 'Author', 'ISBN', 'Category', 'Publisher', 'Year', 'Quantity', 'Shelf'];
        foreach ($headers as $i => $h) $sheet->setCellValue(chr(65 + $i) . '4', $h);
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray(['font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F2937']], 'alignment' => ['horizontal' => 'center', 'vertical' => 'center']]);
        $sheet->getRowDimension(4)->setRowHeight(22);
        $sheet->freezePane('B5');
        $widths = [5, 35, 25, 16, 16, 22, 8, 10, 12];
        foreach ($widths as $i => $w) $sheet->getColumnDimension(chr(65 + $i))->setWidth($w);
        $row = 5;
        foreach ($books as $i => $b) {
            $sheet->setCellValue("A{$row}", $i + 1); $sheet->setCellValue("B{$row}", $b->title);
            $sheet->setCellValue("C{$row}", $b->author);
            $sheet->setCellValueExplicit("D{$row}", $b->isbn, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("E{$row}", $b->category); $sheet->setCellValue("F{$row}", $b->publisher);
            $sheet->setCellValue("G{$row}", $b->year_published); $sheet->setCellValue("H{$row}", $b->quantity);
            $sheet->setCellValue("I{$row}", $b->shelf_location);
            if ($i % 2 === 1) $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray(['fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F0FDF4']]]);
            $row++;
        }
        $sheet->getStyle("A5:{$lastCol}" . max($row - 1, 5))->getFont()->setSize(9);
        $sheet->getStyle("A4:{$lastCol}" . max($row - 1, 5))->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => 'E5E7EB']], 'outline' => ['borderStyle' => 'medium', 'color' => ['rgb' => '059669']]]]);
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        return response()->streamDownload(fn() => $writer->save('php://output'), 'library-catalog-' . now()->format('Y-m-d') . '.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    // ── Reservations / Hold Queue ──────────────────────────────────

    public function reservations(Request $request) {
        $this->authorize('view_library');

        $reservations = BookReservation::with(['book', 'student'])
            ->whereIn('status', ['waiting', 'ready'])
            ->when($request->search, function ($q) use ($request) {
                $term = $request->search;
                $q->where(function ($q2) use ($term) {
                    $q2->whereHas('book', fn($b) => $b->where('title', 'like', "%{$term}%"))
                       ->orWhereHas('student', fn($s) => $s->where('full_name', 'like', "%{$term}%"));
                });
            })
            ->orderBy('status')->orderBy('created_at')
            ->paginate(20)->withQueryString();

        // Queue position per book, among still-waiting reservations only.
        $positions = [];
        foreach (BookReservation::where('status', 'waiting')->orderBy('created_at')->get(['id', 'book_id']) as $w) {
            $positions[$w->book_id] = ($positions[$w->book_id] ?? 0) + 1;
            $positions["res_{$w->id}"] = $positions[$w->book_id];
        }
        $reservations->getCollection()->each(function ($r) use ($positions) {
            $r->queue_position = $positions["res_{$r->id}"] ?? null;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('admin.library._reservations-list', compact('reservations'))->render(),
                'total' => $reservations->total(),
            ]);
        }

        // Books with zero available copies — the only ones reservation makes sense for.
        $reservableBooks = Book::withCount('activeBorrowings')->get()
            ->filter(fn($b) => max(0, $b->quantity - $b->active_borrowings_count) <= 0)
            ->map(fn($b) => ['id' => $b->id, 'title' => $b->title, 'author' => $b->author])
            ->values();

        $preselectBookId = $request->integer('book_id') ?: null;

        return view('admin.library.reservations', compact('reservations', 'reservableBooks', 'preselectBookId'));
    }

    public function storeReservation(Request $request) {
        $this->authorize('issue_books');
        $data = $request->validate([
            'book_id' => 'required|exists:books,id',
            'student_id' => 'required|exists:students,id',
        ]);

        $book = Book::findOrFail($data['book_id']);
        if ($book->is_available) {
            return $this->respond($request, false, 'Book has available copies — issue it directly instead of reserving.');
        }

        $exists = BookReservation::where('book_id', $data['book_id'])
            ->where('student_id', $data['student_id'])
            ->whereIn('status', ['waiting', 'ready'])->exists();
        if ($exists) {
            return $this->respond($request, false, 'Student already has a reservation for this book.');
        }

        BookReservation::create([
            'school_id' => auth()->user()->school_id,
            'book_id' => $data['book_id'],
            'student_id' => $data['student_id'],
            'status' => 'waiting',
        ]);

        $position = BookReservation::waitlistCount($data['book_id']);
        return $this->respond($request, true, "Reservation added. Position in queue: {$position}.");
    }

    public function cancelReservation(Request $request, BookReservation $reservation) {
        $this->authorize('issue_books');
        $reservation->update(['status' => 'cancelled']);
        return $this->respond($request, true, 'Reservation cancelled.');
    }

    public function fulfillReservation(Request $request, BookReservation $reservation) {
        $this->authorize('issue_books');
        $book = $reservation->book;
        $check = $this->library->canBorrow($reservation->student_id);
        if (!$check['allowed']) {
            return $this->respond($request, false, implode(' ', $check['errors']));
        }

        $school = current_school();
        $maxDays = $book->max_borrow_days ?? $school?->getSetting('library_max_borrow_days', $school?->library_max_borrow_days ?? 14);

        BookBorrowing::create([
            'school_id' => $school->id,
            'book_id' => $book->id,
            'borrower_type' => 'student',
            'student_id' => $reservation->student_id,
            'borrowed_date' => today(),
            'due_date' => now()->addDays((int) $maxDays)->toDateString(),
            'issued_by' => auth()->id(),
        ]);

        $reservation->update(['status' => 'collected', 'collected_at' => now()]);
        return $this->respond($request, true, 'Reservation fulfilled — book issued to student.');
    }

    // ── Bulk Issue ───────────────────────────────────────────────────

    public function bulkIssueForm() {
        $this->authorize('issue_books');
        $school = current_school();
        $defaultMaxBorrowDays = (int) ($school?->getSetting('library_max_borrow_days', $school?->library_max_borrow_days ?? 14));
        $maxBooksPerStudent = (int) ($school?->getSetting('library_max_books_per_student', 3) ?? 3);
        $blockOnFine = $school?->getSetting('library_block_on_unpaid_fine', 'true') === 'true';

        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $years = AcademicYear::orderByDesc('start_date')->get(['id', 'name']);
        $activeYearId = AcademicYear::current()?->id;

        $books = Book::where('quantity', '>', 0)
            ->withCount('activeBorrowings')
            ->orderBy('title')->get()
            ->map(fn($b) => [
                'id' => $b->id,
                'title' => $b->title,
                'author' => $b->author,
                'available' => max(0, $b->quantity - $b->active_borrowings_count),
                'max_borrow_days' => $b->max_borrow_days ?? $defaultMaxBorrowDays,
            ])->values();

        return view('admin.library.bulk-issue', compact(
            'classes', 'books', 'defaultMaxBorrowDays', 'years', 'activeYearId', 'maxBooksPerStudent', 'blockOnFine'
        ));
    }

    public function previewBulkIssue(Request $request) {
        $this->authorize('issue_books');
        $data = $request->validate([
            'book_id' => 'required|exists:books,id',
            'class_id' => 'required|exists:classes,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
        ]);

        $book = Book::findOrFail($data['book_id']);
        $activeYearId = AcademicYear::current()?->id;
        $academicYearId = isset($data['academic_year_id']) ? (int) $data['academic_year_id'] : null;
        $students = Student::forClassYear((int) $data['class_id'], $academicYearId, $activeYearId)
            ->orderBy('full_name')->get(['id', 'full_name', 'index_number']);

        $roster = $students->map(function ($s) {
            $check = $this->library->canBorrow($s->id);
            return [
                'id' => $s->id,
                'name' => $s->full_name,
                'index' => $s->index_number,
                'eligible' => $check['allowed'],
                'reason' => $check['allowed'] ? null : implode(' ', $check['errors']),
            ];
        });

        return response()->json([
            'book' => ['id' => $book->id, 'title' => $book->title, 'available' => $book->available_copies],
            'students' => $roster,
            'eligible_count' => $roster->where('eligible', true)->count(),
        ]);
    }

    public function bulkIssue(Request $request) {
        $this->authorize('issue_books');
        $data = $request->validate([
            'book_id' => 'required|exists:books,id',
            'class_id' => 'required|exists:classes,id',
            'due_date' => 'required|date|after:today',
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'integer|exists:students,id',
        ]);

        $book = Book::findOrFail($data['book_id']);
        $studentIds = $data['student_ids'];

        $available = $book->available_copies;
        $requested = count($studentIds);
        if ($available < $requested) {
            return $this->respond($request, false, "Only {$available} copies available, but {$requested} student(s) selected.");
        }

        $school = current_school();
        $issued = 0;
        $skipped = [];

        $students = Student::whereIn('id', $studentIds)->pluck('full_name', 'id');

        foreach ($studentIds as $studentId) {
            $check = $this->library->canBorrow($studentId);
            if (!$check['allowed']) {
                $skipped[] = ['id' => $studentId, 'name' => $students[$studentId] ?? "#{$studentId}", 'reason' => implode(' ', $check['errors'])];
                continue;
            }

            BookBorrowing::create([
                'school_id' => $school->id,
                'book_id' => $book->id,
                'borrower_type' => 'student',
                'student_id' => $studentId,
                'borrowed_date' => today(),
                'due_date' => $data['due_date'],
                'issued_by' => auth()->id(),
            ]);
            $issued++;
        }

        $msg = "{$issued} book(s) issued.";
        if (!empty($skipped)) $msg .= ' ' . count($skipped) . ' student(s) skipped.';

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'issued' => $issued, 'skipped' => $skipped]);
        }
        return redirect()->route('admin.library.index')->with('success', $msg);
    }

    // ── Reading Analytics ────────────────────────────────────────────

    public function analytics(Request $request) {
        $this->authorize('view_library');

        $from = $request->date('from');
        $to   = $request->date('to');
        $months = (int) ($request->input('months', 6));
        $months = in_array($months, [3, 6, 12, 24]) ? $months : 6;

        $borrowingQuery = fn() => BookBorrowing::when($from, fn($q) => $q->whereDate('borrowed_date', '>=', $from))
                                               ->when($to,   fn($q) => $q->whereDate('borrowed_date', '<=', $to));

        $mostBorrowed = Book::withCount(['borrowings' => fn($q) => $q
                ->when($from, fn($q) => $q->whereDate('borrowed_date', '>=', $from))
                ->when($to,   fn($q) => $q->whereDate('borrowed_date', '<=', $to))])
            ->orderByDesc('borrowings_count')->limit(10)->get();

        $leastBorrowed = Book::withCount(['borrowings' => fn($q) => $q
                ->when($from, fn($q) => $q->whereDate('borrowed_date', '>=', $from))
                ->when($to,   fn($q) => $q->whereDate('borrowed_date', '<=', $to))])
            ->having('borrowings_count', '>', 0)
            ->orderBy('borrowings_count')->limit(10)->get();

        $neverBorrowed = Book::where('is_active', true)->doesntHave('borrowings')->count();

        $byCategory = Book::withoutGlobalScope('school')
            ->selectRaw('COALESCE(bc.name, b.category, \'Uncategorised\') as cat_name, COUNT(*) as book_count, SUM(b.quantity) as copies')
            ->from('books as b')
            ->leftJoin('book_categories as bc', 'bc.id', '=', 'b.book_category_id')
            ->where('b.school_id', auth()->user()->school_id)
            ->groupBy('cat_name')->orderByDesc('book_count')->get();

        $monthlyTrend = $borrowingQuery()
            ->when(!$from && !$to, fn($q) => $q->where('borrowed_date', '>=', now()->subMonths($months)))
            ->selectRaw("DATE_FORMAT(borrowed_date, '%Y-%m') as month, COUNT(*) as count")
            ->groupBy('month')->orderBy('month')->pluck('count', 'month');

        $topReaders = $borrowingQuery()
            ->selectRaw('student_id, COUNT(*) as borrow_count')
            ->whereNotNull('student_id')
            ->groupBy('student_id')->orderByDesc('borrow_count')->limit(10)
            ->with('student:id,full_name')->get();

        $avgBorrowDuration = $borrowingQuery()
            ->whereNotNull('returned_date')
            ->selectRaw('AVG(DATEDIFF(returned_date, borrowed_date)) as avg_days')->value('avg_days');

        $totalBorrowings = $borrowingQuery()->count();

        $returnedOnTime = $borrowingQuery()->whereNotNull('returned_date')
            ->whereColumn('returned_date', '<=', 'due_date')->count();
        $returnedLate   = $borrowingQuery()->whereNotNull('returned_date')
            ->whereColumn('returned_date', '>', 'due_date')->count();
        $stillActive    = $borrowingQuery()->whereNull('returned_date')->count();
        $returnRate     = $totalBorrowings > 0 ? round($returnedOnTime / $totalBorrowings * 100) : 0;

        $overdueRate = $borrowingQuery()->whereNull('returned_date')
            ->where('due_date', '<', today())->count();

        // Borrowings by day of week (1=Sun … 7=Sat in MySQL)
        $byWeekdayRaw = $borrowingQuery()
            ->selectRaw("DAYOFWEEK(borrowed_date) as dow, COUNT(*) as cnt")
            ->groupBy('dow')->orderBy('dow')->pluck('cnt', 'dow');
        $dayNames = [1=>'Sun',2=>'Mon',3=>'Tue',4=>'Wed',5=>'Thu',6=>'Fri',7=>'Sat'];
        $byWeekday = collect(range(1,7))->mapWithKeys(fn($d) => [$dayNames[$d] => (int)($byWeekdayRaw[$d] ?? 0)]);

        $dateFrom = $from?->format('Y-m-d');
        $dateTo   = $to?->format('Y-m-d');

        return view('admin.library.analytics', compact(
            'mostBorrowed', 'leastBorrowed', 'neverBorrowed', 'byCategory',
            'monthlyTrend', 'topReaders', 'avgBorrowDuration', 'totalBorrowings',
            'returnRate', 'returnedOnTime', 'returnedLate', 'stillActive',
            'overdueRate', 'byWeekday', 'months', 'dateFrom', 'dateTo'
        ));
    }

    // ── Accession Register ────────────────────────────────────────────

    public function accessionRegister(Request $request) {
        $this->authorize('view_library');

        $sort = in_array($request->sort, ['accession_number', 'title', 'author', 'quantity', 'acquisition_date', 'acquisition_cost']) ? $request->sort : 'accession_number';
        $direction = $request->direction === 'desc' ? 'desc' : 'asc';

        $duplicateAccessions = Book::whereNotNull('accession_number')
            ->selectRaw('accession_number, COUNT(*) as cnt')
            ->groupBy('accession_number')->having('cnt', '>', 1)
            ->pluck('accession_number');

        $books = Book::when($request->search, function ($q) use ($request) {
                $term = $request->search;
                $q->where(fn($q2) => $q2
                    ->where('title', 'like', "%{$term}%")
                    ->orWhere('author', 'like', "%{$term}%")
                    ->orWhere('isbn', 'like', "%{$term}%")
                    ->orWhere('accession_number', 'like', "%{$term}%")
                    ->orWhere('vendor', 'like', "%{$term}%"));
            })
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->when($request->from, fn($q) => $q->whereDate('acquisition_date', '>=', $request->from))
            ->when($request->to, fn($q) => $q->whereDate('acquisition_date', '<=', $request->to))
            ->orderBy($sort, $direction)
            ->paginate(25)->withQueryString();

        $books->getCollection()->each(fn($b) => $b->is_duplicate_accession = $b->accession_number && $duplicateAccessions->contains($b->accession_number));

        $summary = [
            'titles' => Book::count(),
            'copies' => (int) Book::sum('quantity'),
            'total_cost' => (float) Book::sum('acquisition_cost'),
            'missing_acquisition' => Book::whereNull('acquisition_date')->whereNull('acquisition_cost')->whereNull('vendor')->count(),
            'duplicate_count' => $duplicateAccessions->count(),
        ];

        $categories = Book::whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('admin.library._accession-register-table', compact('books', 'sort', 'direction'))->render(),
                'total' => $books->total(),
            ]);
        }

        return view('admin.library.accession-register', compact('books', 'sort', 'direction', 'summary', 'categories'));
    }

    public function exportAccessionPdf() {
        $this->authorize('view_library');
        $school = current_school();
        $books = Book::orderBy('accession_number')->orderBy('title')->get();
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.library.accession-pdf', compact('books', 'school'))
            ->setPaper('a4', 'landscape');
        return $pdf->download('accession-register-' . now()->format('Y-m-d') . '.pdf');
    }

    public function exportAccessionExcel() {
        $this->authorize('view_library');

        $spreadsheet = (new \App\Exports\AccessionRegisterExport())->build();
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            'accession_register_' . now()->toDateString() . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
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
        $years = \App\Models\AcademicYear::orderByDesc('start_date')->get();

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

    // ── Reading Certificate ──────────────────────────────────────────

    public function readingCertificate(Student $student) {
        $this->authorize('view_library');
        $school = current_school();

        $term = \App\Models\Term::where('is_active', true)->first();
        $count = BookBorrowing::where('student_id', $student->id)
            ->when($term, fn($q) => $q->where('borrowed_date', '>=', $term->start_date))
            ->count();

        if ($count === 0) {
            return back()->with('error', 'Student has no borrowing record for this term.');
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.library.reading-certificate-pdf', [
            'student' => $student, 'school' => $school, 'term' => $term, 'count' => $count,
            'logoPath' => $school?->logo ? public_path('storage/' . $school->logo) : null,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('reading-certificate-' . \Str::slug($student->full_name) . '.pdf');
    }
}
