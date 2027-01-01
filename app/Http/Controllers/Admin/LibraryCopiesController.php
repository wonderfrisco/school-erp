<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Services\AuditService;
use App\Services\BookCopyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Physical copies of a title, their barcode labels, and the ISBN duplicate check. */
class LibraryCopiesController extends Controller
{
    public const MAX_LABELS = 1000;

    public function __construct(private BookCopyService $copies, private AuditService $audit) {}

    public function index(Book $book): JsonResponse
    {
        $this->authorize('view_library');

        $rows = $book->copies()->with('activeBorrowing.student:id,full_name', 'activeBorrowing.staff:id,full_name')->get()
            ->map(fn (BookCopy $c) => [
                'id' => $c->id, 'copy_number' => $c->copy_number, 'accession' => $c->accession_number, 'barcode' => $c->barcode,
                'status' => $c->status, 'status_label' => $c->status_label, 'notes' => $c->notes,
                'labelled' => (bool) $c->labelled_at,
                'borrower' => $c->activeBorrowing?->borrower_name, 'due' => $c->activeBorrowing?->due_date?->format('d M Y'),
            ]);

        return response()->json([
            'book' => $book->only(['id', 'title', 'author', 'quantity', 'accession_number']),
            'copies' => $rows,
            'statuses' => collect(BookCopy::SETTABLE)->mapWithKeys(fn ($s) => [$s => BookCopy::LABELS[$s]]),
        ]);
    }

    public function store(Request $request, Book $book): JsonResponse
    {
        $this->authorize('manage_books');
        $data = $request->validate(['count' => 'required|integer|min:1|max:'.BookCopyService::MAX_ADD]);
        $added = $this->copies->addCopies($book, (int) $data['count']);
        $this->audit->log('book.copies_added', $book, null, ['count' => $added]);

        return response()->json(['success' => true, 'message' => "{$added} ".($added === 1 ? 'copy' : 'copies')." added to “{$book->title}”. Print their labels next.", 'quantity' => $book->fresh()->quantity]);
    }

    public function update(Request $request, BookCopy $copy): JsonResponse
    {
        $this->authorize('manage_books');
        $data = $request->validate([
            'status' => 'required|in:'.implode(',', BookCopy::SETTABLE),
            'notes' => 'nullable|string|max:255',
        ]);
        $before = $copy->status;
        try {
            $this->copies->setStatus($copy, $data['status'], $data['notes'] ?? null);
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        $this->audit->log('book_copy.status_changed', $copy, ['status' => $before], ['status' => $data['status'], 'notes' => $data['notes'] ?? null]);

        return response()->json(['success' => true, 'message' => "Copy {$copy->accession_number}: ".BookCopy::LABELS[$data['status']].'.']);
    }

    /** Is a book with this ISBN already in the catalogue? (so a scan adds copies instead of a duplicate title) */
    public function isbnCheck(Request $request): JsonResponse
    {
        $this->authorize('manage_books');
        $isbn = preg_replace('/[^0-9X]/i', '', (string) $request->isbn);
        if (strlen($isbn) < 10) {
            return response()->json(['book' => null]);
        }
        $book = Book::where(fn ($q) => $q->where('isbn', $isbn)->orWhere('isbn', (string) $request->isbn))->first(['id', 'title', 'author', 'quantity']);

        return response()->json(['book' => $book]);
    }

    /**
     * Printable label sheet. Choose books (or leave empty for every copy not yet
     * labelled), a sheet layout, and where on a used sheet to start.
     */
    public function labels(Request $request): View
    {
        $this->authorize('manage_books');
        $data = $request->validate([
            'book_ids' => 'nullable|array', 'book_ids.*' => 'integer',
            'copy_ids' => 'nullable|array', 'copy_ids.*' => 'integer',
            'only_new' => 'nullable|boolean',
            'layout' => 'nullable|in:24,40',
            'start' => 'nullable|integer|min:1|max:40',
        ]);
        $onlyNew = $request->has('only_new') ? $request->boolean('only_new') : empty($data['book_ids']) && empty($data['copy_ids']);
        $layout = (int) ($data['layout'] ?? 24);

        $query = BookCopy::with('book:id,title,author,shelf_location,category')
            ->whereIn('status', BookCopy::ON_SHELF)
            ->when(! empty($data['copy_ids']), fn ($q) => $q->whereIn('id', $data['copy_ids']))
            ->when(! empty($data['book_ids']), fn ($q) => $q->whereIn('book_id', $data['book_ids']))
            ->when($onlyNew, fn ($q) => $q->whereNull('labelled_at'))
            ->orderBy('book_id')->orderBy('copy_number');
        $total = (clone $query)->count();
        $copies = $query->limit(self::MAX_LABELS)->get();

        return view('admin.library.labels', [
            'copies' => $copies, 'total' => $total, 'layout' => $layout,
            'start' => min((int) ($data['start'] ?? 1), $layout), 'onlyNew' => $onlyNew,
            'school' => current_school(), 'filters' => $data, 'max' => self::MAX_LABELS,
        ]);
    }

    public function markLabelled(Request $request): JsonResponse
    {
        $this->authorize('manage_books');
        $data = $request->validate(['copy_ids' => 'required|array|min:1|max:'.self::MAX_LABELS, 'copy_ids.*' => 'integer']);
        $n = BookCopy::whereIn('id', $data['copy_ids'])->whereNull('labelled_at')->update(['labelled_at' => now()]);

        return response()->json(['success' => true, 'message' => "{$n} ".($n === 1 ? 'label' : 'labels').' marked as printed.']);
    }
}
