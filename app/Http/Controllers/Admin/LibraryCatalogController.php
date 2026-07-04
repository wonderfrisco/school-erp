<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Book, BookBorrowing, BookCategory};
use Illuminate\Http\Request;

class LibraryCatalogController extends Controller {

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
}
