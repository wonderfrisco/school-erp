<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookBorrowing;
use App\Models\BookCopy;
use App\Models\Staff;
use App\Models\Student;
use App\Services\BookCopyService;
use App\Services\LibraryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The lending desk: scan an ID card to pick the borrower, then scan books.
 * A book that is out comes back; a book on the shelf goes out to the borrower.
 */
class LibraryDeskController extends Controller
{
    public function __construct(private LibraryService $library, private BookCopyService $copies) {}

    public function index(): View
    {
        $this->authorize('issue_books');
        $school = current_school();

        return view('admin.library.desk', [
            'defaultDays' => (int) $school?->getSetting('library_max_borrow_days', $school?->library_max_borrow_days ?? 14),
            'currency' => $school?->currency() ?? 'GHS',
            'methods' => BookBorrowing::FINE_METHODS,
        ]);
    }

    /** Type-ahead for students and staff. */
    public function search(Request $request): JsonResponse
    {
        $this->authorize('issue_books');
        $q = trim((string) $request->q);
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $students = Student::where('is_active', true)
            ->where(fn ($w) => $w->where('full_name', 'like', "%{$q}%")->orWhere('index_number', 'like', "%{$q}%")->orWhere('student_id_number', 'like', "%{$q}%"))
            ->with('class:id,name')->limit(8)->get(['id', 'full_name', 'index_number', 'class_id'])
            ->map(fn ($s) => ['type' => 'student', 'id' => $s->id, 'name' => $s->full_name, 'sub' => trim(($s->class?->name ?? '').' · '.($s->index_number ?? ''), ' ·')]);
        $staff = Staff::where(fn ($w) => $w->where('full_name', 'like', "%{$q}%")->orWhere('staff_number', 'like', "%{$q}%"))
            ->limit(5)->get(['id', 'full_name', 'staff_number'])
            ->map(fn ($s) => ['type' => 'staff', 'id' => $s->id, 'name' => $s->full_name, 'sub' => 'Staff · '.($s->staff_number ?? '')]);

        return response()->json($students->concat($staff)->values());
    }

    public function borrower(Request $request): JsonResponse
    {
        $this->authorize('issue_books');
        $data = $request->validate(['type' => 'required|in:student,staff', 'id' => 'required|integer']);
        $summary = $this->summary($data['type'], (int) $data['id']);

        return $summary ? response()->json(['borrower' => $summary]) : response()->json(['message' => 'Borrower not found.'], 404);
    }

    /** Everything scanned at the desk comes here: ID cards and books. */
    public function scan(Request $request): JsonResponse
    {
        $this->authorize('issue_books');
        $data = $request->validate([
            'code' => 'required|string|max:120',
            'borrower_type' => 'nullable|in:student,staff',
            'borrower_id' => 'nullable|integer',
            'days' => 'nullable|integer|min:1|max:90',
            'condition' => 'nullable|in:good,fair,damaged,lost',
        ]);
        $code = trim($data['code']);
        $type = $data['borrower_type'] ?? null;
        $id = isset($data['borrower_id']) ? (int) $data['borrower_id'] : null;

        // 1. An ID card (QR "STUDENT:<index>:<school>" / "STAFF:<number>:<school>")
        if ($who = $this->borrowerFromCard($code)) {
            return response()->json(['action' => 'borrower', 'borrower' => $this->summary($who[0], $who[1])]);
        }

        // 2. A book
        $found = $this->copies->resolve($code);
        if ($found['copy'] || $found['book']) {
            return $this->handleBook($found['copy'], $found['book'], $type, $id, $data);
        }

        // 3. A typed index / staff number
        if ($who = $this->borrowerFromNumber($code)) {
            return response()->json(['action' => 'borrower', 'borrower' => $this->summary($who[0], $who[1])]);
        }

        return response()->json(['action' => 'not_found', 'message' => "Nothing matches “{$code}”. Scan a book label or an ID card."], 404);
    }

    private function handleBook(?BookCopy $copy, Book $book, ?string $type, ?int $id, array $data): JsonResponse
    {
        $condition = $data['condition'] ?? null;
        $label = $copy ? "{$book->title} (copy {$copy->accession_number})" : $book->title;

        // Which open loan does this scan close?
        $loan = null;
        if ($copy && $copy->status === BookCopy::ON_LOAN) {
            $loan = BookBorrowing::whereNull('returned_date')->where('book_copy_id', $copy->id)->first();
        } elseif (! $copy && $type && $id) {
            $loan = BookBorrowing::whereNull('returned_date')->where('book_id', $book->id)->where($type.'_id', $id)->orderBy('due_date')->first();
        }

        if ($loan) {
            $holder = [$loan->borrower_type, (int) ($loan->student_id ?? $loan->staff_id)];
            $result = $this->library->returnBorrowing($loan->id, $condition);
            if (! $result['success']) {
                return response()->json(['action' => 'error', 'message' => $result['message']], 422);
            }
            $fresh = $result['borrowing']->fresh();
            $someoneElse = $type && $id && [$type, $id] !== $holder;

            return response()->json([
                'action' => 'returned',
                'message' => 'Returned: '.$label.($someoneElse ? ' — it was on loan to '.$fresh->borrower_name.', not the borrower on screen.' : '.'),
                'fine' => $result['fine'],
                'borrowing_id' => $fresh->id,
                'undo_url' => route('admin.library.return.undo', $fresh),
                'pay_url' => $result['fine'] > 0 ? route('admin.library.pay-fine', $fresh) : null,
                'borrower' => $this->summary(...($someoneElse ? [$type, $id] : $holder)),
            ]);
        }

        if ($copy && $copy->status !== BookCopy::AVAILABLE) {
            return response()->json(['action' => 'error', 'message' => "This copy is marked “{$copy->status_label}”. Put it back on the shelf from the book's Copies list before lending it."], 422);
        }
        if (! $type || ! $id) {
            return response()->json(['action' => 'need_borrower', 'message' => "{$label} is on the shelf. Scan the borrower's ID card (or search for them) first, then scan the book again."], 422);
        }

        $days = (int) ($data['days'] ?? $this->library->loanDays($book));
        $days = min($days, $this->library->loanDays($book));
        $result = $this->library->lend($book, $type, $id, today()->addDays($days)->toDateString(), $copy);
        if (! $result['success']) {
            return response()->json(['action' => 'error', 'message' => $result['message'], 'borrower' => $this->summary($type, $id)], 422);
        }
        $b = $result['borrowing']->load('copy');

        return response()->json([
            'action' => 'lent',
            'message' => 'Lent: '.$book->title.($b->copy ? " (copy {$b->copy->accession_number})" : '').' — due '.$b->due_date->format('D d M'),
            'borrower' => $this->summary($type, $id),
        ]);
    }

    /** @return array{0: string, 1: int}|null */
    private function borrowerFromCard(string $code): ?array
    {
        if (! preg_match('/^(STUDENT|STAFF):([^:]+)(?::.*)?$/i', $code, $m)) {
            return null;
        }
        $ref = trim($m[2]);
        if (strtoupper($m[1]) === 'STUDENT') {
            $s = Student::where(fn ($q) => $q->where('index_number', $ref)->orWhere('student_id_number', $ref))->first()
                ?? (ctype_digit($ref) ? Student::find((int) $ref) : null);

            return $s ? ['student', $s->id] : null;
        }
        $s = Staff::where('staff_number', $ref)->first() ?? (ctype_digit($ref) ? Staff::find((int) $ref) : null);

        return $s ? ['staff', $s->id] : null;
    }

    /** @return array{0: string, 1: int}|null */
    private function borrowerFromNumber(string $code): ?array
    {
        $s = Student::where(fn ($q) => $q->where('index_number', $code)->orWhere('student_id_number', $code))->first();
        if ($s) {
            return ['student', $s->id];
        }
        $st = Staff::where('staff_number', $code)->first();

        return $st ? ['staff', $st->id] : null;
    }

    private function summary(string $type, int $id): ?array
    {
        $person = $type === 'student' ? Student::with('class:id,name')->find($id) : Staff::find($id);
        if (! $person) {
            return null;
        }

        $loans = BookBorrowing::with(['book:id,title', 'copy:id,accession_number'])
            ->whereNull('returned_date')->where($type.'_id', $id)->orderBy('due_date')->get()
            ->map(fn ($b) => [
                'id' => $b->id, 'title' => $b->book?->title ?? '—', 'copy' => $b->copy?->accession_number,
                'due' => $b->due_date?->format('d M'), 'overdue' => $b->is_overdue,
            ]);
        $fineRows = BookBorrowing::with('book:id,title')->where($type.'_id', $id)->fineOwing()->get()
            ->map(fn ($b) => ['id' => $b->id, 'title' => $b->book?->title ?? '—', 'amount' => (float) $b->fine_amount, 'pay_url' => route('admin.library.pay-fine', $b)]);
        $check = $type === 'student' ? $this->library->canBorrow($id) : ['allowed' => true, 'errors' => []];

        return [
            'type' => $type, 'id' => $person->id, 'name' => $person->full_name,
            'sub' => $type === 'student' ? trim(($person->class?->name ?? '').' · '.($person->index_number ?? ''), ' ·') : 'Staff · '.($person->staff_number ?? ''),
            'active' => $type === 'student' ? (bool) $person->is_active : true,
            'loans' => $loans, 'fines' => $fineRows, 'fines_total' => (float) $fineRows->sum('amount'),
            'allowed' => $check['allowed'], 'errors' => $check['errors'],
        ];
    }
}
