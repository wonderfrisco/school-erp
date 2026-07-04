<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{AcademicYear, Book, BookBorrowing, BookReservation, SchoolClass, Student};
use App\Services\{AuditService, LibraryService};
use Illuminate\Http\Request;

class LibraryCirculationController extends Controller {
    public function __construct(private AuditService $audit, private LibraryService $library) {}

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
}
