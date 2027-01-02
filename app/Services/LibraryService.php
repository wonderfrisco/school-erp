<?php

namespace App\Services;

use App\Models\{Book, BookBorrowing, BookCopy, BookReservation, DisciplineOffense, DisciplineRecord, FinanceCategory, FinancePayment, Guardian, Student, User};
use Illuminate\Support\Facades\{Cache, DB, Log, Mail};

class LibraryService
{
    public function calculateFine(BookBorrowing $borrowing, ?string $conditionAtReturn = null): float
    {
        $school = current_school();
        $rate   = (float) ($school?->getSetting('library_fine_per_day', $school?->library_fine_rate ?? 1));

        // Overdue fine
        $overdueFine = 0.0;
        if (!$borrowing->returned_date && $borrowing->due_date?->isPast()) {
            $daysOverdue = $borrowing->days_overdue; // school days only when the calendar setting is on
            $overdueFine = round($daysOverdue * $rate, 2);
        }

        // Replacement/damage fine based on return condition
        $conditionFine = 0.0;
        $condition = $conditionAtReturn ?? $borrowing->condition_at_return;
        if (in_array($condition, ['lost', 'damaged'])) {
            $book = $borrowing->book ?? Book::find($borrowing->book_id);
            if ($book) {
                $replacementCost = (float) ($book->replacement_cost ?? 0);
                if ($replacementCost <= 0) {
                    $replacementCost = (float) ($book->acquisition_cost ?? 0);
                }
                // Lost = full replacement; damaged = 50% of replacement
                $conditionFine = $condition === 'lost' ? $replacementCost : round($replacementCost * 0.5, 2);
            }
        }

        return $overdueFine + $conditionFine;
    }

    public function canBorrow(int $studentId): array
    {
        $school = current_school();
        $maxBooks = (int) ($school?->getSetting('library_max_books_per_student', 3) ?? 3);
        $blockOnFine = $school?->getSetting('library_block_on_unpaid_fine', 'true') === 'true';

        $activeBorrows = BookBorrowing::where('student_id', $studentId)->whereNull('returned_date')->count();
        $unpaidFines = BookBorrowing::where('student_id', $studentId)->fineOwing()->sum('fine_amount');

        $errors = [];
        if ($activeBorrows >= $maxBooks) {
            $errors[] = "Student already has {$activeBorrows} book(s). Max is {$maxBooks}.";
        }
        if ($blockOnFine && $unpaidFines > 0) {
            $errors[] = "Student has unpaid fines of " . number_format($unpaidFines, 2) . ". Must pay before borrowing.";
        }

        return ['allowed' => empty($errors), 'errors' => $errors, 'active' => $activeBorrows, 'fines' => $unpaidFines];
    }

    public function renewBorrowing(BookBorrowing $borrowing): array
    {
        $school = current_school();
        $maxRenewals = (int) ($school?->getSetting('library_max_renewals', 2) ?? 2);
        $renewDays = (int) ($school?->getSetting('library_renew_days', 7) ?? 7);

        if ($borrowing->returned_date) return ['success' => false, 'error' => 'Book already returned.'];
        if ($borrowing->renewed_count >= $maxRenewals) return ['success' => false, 'error' => "Max renewals ({$maxRenewals}) reached."];
        if ($borrowing->is_overdue) return ['success' => false, 'error' => 'Cannot renew overdue book. Return and pay fine first.'];

        $newDue = $borrowing->due_date->copy()->addDays($renewDays);
        $borrowing->update([
            'due_date' => $newDue,
            'renewed_count' => $borrowing->renewed_count + 1,
            'renewed_at' => now(),
        ]);

        return ['success' => true, 'new_due' => $newDue->format('d M Y'), 'renewals_left' => $maxRenewals - $borrowing->renewed_count];
    }

    public const UNDO_RETURN_WINDOW_SECONDS = 60;

    /** Default loan length for a title: its own limit, else the school's. */
    public function loanDays(Book $book): int
    {
        $school = current_school();

        return (int) ($book->max_borrow_days ?? $school?->getSetting('library_max_borrow_days', $school?->library_max_borrow_days ?? 14));
    }

    /**
     * Lend a title (or one specific copy) to a student or member of staff.
     * Picks a copy off the shelf when none is given.
     *
     * @return array{success: bool, message: string, borrowing?: BookBorrowing}
     */
    public function lend(Book $book, string $borrowerType, int $borrowerId, string $dueDate, ?BookCopy $copy = null, ?string $condition = null, bool $checkRules = true): array
    {
        if ($copy && $copy->book_id !== $book->id) {
            return ['success' => false, 'message' => 'That copy belongs to a different book.'];
        }
        if ($borrowerType === 'student' && ! Student::whereKey($borrowerId)->where('is_active', true)->exists()) {
            return ['success' => false, 'message' => 'This student is not active (left, graduated or suspended), so they cannot borrow.'];
        }
        if ($borrowerType === 'staff' && ! \App\Models\Staff::whereKey($borrowerId)->exists()) {
            return ['success' => false, 'message' => 'Staff member not found.'];
        }
        if ($checkRules && $borrowerType === 'student') {
            $check = $this->canBorrow($borrowerId);
            if (! $check['allowed']) {
                return ['success' => false, 'message' => implode(' ', $check['errors'])];
            }
        }
        if ($checkRules) {
            $maxDue = today()->addDays($this->loanDays($book))->toDateString();
            if ($dueDate > $maxDue) {
                return ['success' => false, 'message' => 'Maximum borrow period is '.$this->loanDays($book).' days.'];
            }
        }
        // Don't make a book due on a weekend, holiday or break.
        if (\App\Services\AcademicCalendarService::libraryUsesSchoolDays()) {
            $dueDate = app(AcademicCalendarService::class)->nextSchoolDay(\Carbon\Carbon::parse($dueDate))->toDateString();
        }

        try {
            $borrowing = DB::transaction(function () use ($book, $borrowerType, $borrowerId, $dueDate, $copy, $condition) {
                $book = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();
                if ($copy) {
                    $copy = BookCopy::whereKey($copy->id)->lockForUpdate()->first();
                    if (! $copy || $copy->status !== BookCopy::AVAILABLE) {
                        throw new \RuntimeException($copy?->status === BookCopy::ON_LOAN ? 'That copy is already out on loan.' : 'That copy is not on the shelf ('.($copy?->status_label ?? 'missing').').');
                    }
                } else {
                    $copy = BookCopy::where('book_id', $book->id)->where('status', BookCopy::AVAILABLE)->orderBy('copy_number')->lockForUpdate()->first();
                    if (! $copy && $book->available_copies < 1) {
                        throw new \RuntimeException('No copies available.');
                    }
                }

                $borrowing = BookBorrowing::create([
                    'school_id' => $book->school_id,
                    'book_id' => $book->id,
                    'book_copy_id' => $copy?->id,
                    'borrower_type' => $borrowerType,
                    $borrowerType.'_id' => $borrowerId,
                    'borrowed_date' => today(),
                    'due_date' => $dueDate,
                    'issued_by' => auth()->id(),
                    'condition_at_issue' => $condition ?? 'good',
                ]);
                $copy?->update(['status' => BookCopy::ON_LOAN]);

                return $borrowing;
            });
        } catch (\RuntimeException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }

        app(AuditService::class)->log('book_borrowing.issued', $borrowing, null, ['copy' => $borrowing->copy?->accession_number, 'due' => $dueDate]);

        return ['success' => true, 'message' => 'Book issued successfully.', 'borrowing' => $borrowing];
    }

    /**
     * Return one loan. Row-locked so a double click can't return it twice.
     * Lost / damaged copies leave the shelf; the next reservation is told it's ready.
     *
     * @return array{success: bool, message: string, borrowing?: BookBorrowing, fine?: float}
     */
    public function returnBorrowing(int $borrowingId, ?string $condition): array
    {
        try {
            $result = DB::transaction(function () use ($borrowingId, $condition) {
                $locked = BookBorrowing::whereKey($borrowingId)->lockForUpdate()->first();
                if (! $locked || $locked->returned_date) {
                    throw new \RuntimeException('ALREADY_RETURNED');
                }

                $fine = $this->calculateFine($locked, $condition);
                $locked->update([
                    'returned_date' => today(),
                    'fine_amount' => $fine,
                    'returned_to' => auth()->id(),
                    'condition_at_return' => $condition,
                ]);

                // The copy goes back on the shelf, or off it for good when lost / damaged.
                // Set the copy first so the quantity change below finds the copies already in line.
                $gone = in_array($condition, ['lost', 'damaged'], true);
                if ($locked->book_copy_id) {
                    BookCopy::whereKey($locked->book_copy_id)->update(['status' => $gone ? $condition : BookCopy::AVAILABLE]);
                }
                if ($gone) {
                    $book = Book::find($locked->book_id);
                    if ($book && $book->quantity > 0) {
                        $book->decrement('quantity');
                    }
                }

                if ($fine > 0 && $locked->student_id) {
                    try {
                        $student = Student::find($locked->student_id);
                        $bookObj = Book::find($locked->book_id);
                        if ($student && $bookObj) {
                            $currency = current_school()?->currency() ?? 'GHS';
                            $smsMsg = $gone
                                ? "{$student->full_name}, you have been charged {$currency} ".number_format($fine, 2)." for a {$condition} library book: {$bookObj->title}. Please settle with the library."
                                : "{$student->full_name}, you have an overdue fine of {$currency} ".number_format($fine, 2)." for \"{$bookObj->title}\". Please settle with the library.";
                            app(SmsService::class)->send($student->phone ?? '', $smsMsg, current_school());
                        }
                    } catch (\Throwable) { /* SMS failure must not abort the return */ }
                }

                $next = BookReservation::nextInQueue($locked->book_id);
                if ($next) {
                    $next->update(['status' => 'ready', 'notified_at' => now(), 'expires_at' => now()->addDays(3)]);
                }

                return ['borrowing' => $locked, 'fine' => $fine, 'reservation' => $next];
            });
        } catch (\RuntimeException) {
            return ['success' => false, 'message' => 'Already returned (possibly by someone else just now).'];
        }

        app(AuditService::class)->log('book_borrowing.returned', $result['borrowing'], null, [
            'fine_amount' => $result['fine'],
            'condition_at_return' => $condition,
        ]);

        Cache::put("book_return_undo_{$borrowingId}", ['reservation_id' => $result['reservation']?->id], now()->addSeconds(self::UNDO_RETURN_WINDOW_SECONDS));

        $currency = current_school()?->currency() ?? 'GHS';
        $msg = $result['fine'] > 0 ? "Book returned. Fine: {$currency} ".number_format($result['fine'], 2) : 'Book returned successfully.';
        if ($result['reservation']) {
            $msg .= ' Next student in reservation queue has been notified.';
        }

        return ['success' => true, 'message' => $msg, 'borrowing' => $result['borrowing'], 'fine' => (float) $result['fine']];
    }

    /** Put a just-returned loan back out (wrong book clicked). */
    public function undoReturn(BookBorrowing $borrowing): bool
    {
        $cacheKey = "book_return_undo_{$borrowing->id}";
        $undoData = Cache::get($cacheKey);
        if ($undoData === null || ! $borrowing->returned_date) {
            return false;
        }
        if ($borrowing->fine_paid) {
            return false; // money was taken on this return; reverse the payment first
        }

        DB::transaction(function () use ($borrowing, $undoData) {
            $gone = in_array($borrowing->condition_at_return, ['lost', 'damaged'], true);
            $borrowing->update(['returned_date' => null, 'fine_amount' => 0, 'returned_to' => null, 'condition_at_return' => null]);
            if ($borrowing->book_copy_id) {
                BookCopy::whereKey($borrowing->book_copy_id)->update(['status' => BookCopy::ON_LOAN]);
            }
            if ($gone) {
                Book::find($borrowing->book_id)?->increment('quantity');
            }
            if ($undoData['reservation_id']) {
                BookReservation::whereKey($undoData['reservation_id'])->update(['status' => 'waiting', 'notified_at' => null, 'expires_at' => null]);
            }
        });
        Cache::forget($cacheKey);

        return true;
    }

    public function waiveFine(BookBorrowing $borrowing, string $reason): array
    {
        return DB::transaction(function () use ($borrowing, $reason) {
            $locked = BookBorrowing::whereKey($borrowing->id)->lockForUpdate()->first();
            if (! $locked || $locked->fine_amount <= 0) {
                return ['success' => false, 'message' => 'There is no fine on this loan.'];
            }
            if ($locked->fine_paid) {
                return ['success' => false, 'message' => 'This fine has been paid. Reverse the payment first.'];
            }
            if ($locked->fine_waived) {
                return ['success' => false, 'message' => 'This fine was already waived.'];
            }
            $locked->update(['fine_waived' => true, 'fine_waiver_reason' => $reason, 'fine_waived_at' => now(), 'fine_waived_by' => auth()->id()]);

            return ['success' => true, 'message' => 'Fine waived.'];
        });
    }

    /**
     * Take payment for a fine: records who took it, how, and posts it to the
     * school's income (Library Fines) with a receipt number.
     *
     * @return array{success: bool, message: string, payment?: FinancePayment}
     */
    public function payFine(BookBorrowing $borrowing, string $method = 'cash', ?string $reference = null, ?string $note = null): array
    {
        if (! array_key_exists($method, BookBorrowing::FINE_METHODS)) {
            return ['success' => false, 'message' => 'Choose how the fine was paid.'];
        }
        $school = current_school();
        $term = \App\Models\Term::where('is_active', true)->first();
        if (! $term) {
            return ['success' => false, 'message' => 'Set the current term (Academic › Terms) before taking fine payments, so the money lands in the right term.'];
        }

        return DB::transaction(function () use ($borrowing, $method, $reference, $note, $school, $term) {
            $locked = BookBorrowing::with(['book', 'student', 'staff'])->whereKey($borrowing->id)->lockForUpdate()->first();
            if (! $locked || $locked->fine_amount <= 0) {
                return ['success' => false, 'message' => 'There is no fine on this loan.'];
            }
            if ($locked->fine_paid) {
                return ['success' => false, 'message' => 'This fine is already paid (receipt '.$locked->fine_receipt_number.').'];
            }
            if ($locked->fine_waived) {
                return ['success' => false, 'message' => 'This fine was waived, so there is nothing to pay.'];
            }

            $category = FinanceCategory::firstOrCreate(
                ['school_id' => $school->id, 'name' => 'Library Fines', 'type' => 'income'],
                ['is_active' => true]
            );

            // LIB-000123, then LIB-000123-2 if that payment was reversed and taken again.
            $base = 'LIB-'.str_pad((string) $locked->id, 6, '0', STR_PAD_LEFT);
            $earlier = FinancePayment::where(fn ($q) => $q->where('receipt_number', $base)->orWhere('receipt_number', 'like', $base.'-%'))->count();
            $receipt = $earlier ? $base.'-'.($earlier + 1) : $base;

            $payment = FinancePayment::create([
                'school_id' => $school->id,
                'finance_category_id' => $category->id,
                'term_id' => $term->id,
                'academic_year_id' => $term->academic_year_id,
                'receipt_number' => $receipt,
                'student_id' => $locked->student_id,
                'staff_id' => $locked->staff_id,
                'payer_name' => $locked->borrower_name !== '—' ? $locked->borrower_name : 'Library user',
                'amount' => $locked->fine_amount,
                'payment_method' => $method,
                'payment_date' => today(),
                'notes' => trim('Library fine — '.($locked->book?->title ?? 'book').($reference ? " · Ref {$reference}" : '').($note ? " · {$note}" : '')),
                'recorded_by' => auth()->id(),
            ]);

            $locked->update([
                'fine_paid' => true, 'finance_payment_id' => $payment->id, 'fine_receipt_number' => $receipt,
                'fine_payment_method' => $method, 'fine_payment_reference' => $reference,
                'fine_paid_at' => now(), 'fine_paid_by' => auth()->id(),
            ]);

            return ['success' => true, 'message' => 'Fine paid. Receipt '.$receipt.'.', 'payment' => $payment];
        });
    }

    /** Undo a fine payment taken by mistake: the income entry is voided, the fine is owed again. */
    public function reverseFinePayment(BookBorrowing $borrowing, string $reason): array
    {
        return DB::transaction(function () use ($borrowing, $reason) {
            $locked = BookBorrowing::whereKey($borrowing->id)->lockForUpdate()->first();
            if (! $locked || ! $locked->fine_paid) {
                return ['success' => false, 'message' => 'This fine is not marked as paid.'];
            }
            if ($locked->finance_payment_id) {
                FinancePayment::whereKey($locked->finance_payment_id)->whereNull('voided_at')
                    ->update(['voided_at' => now(), 'voided_by' => auth()->id(), 'void_reason' => 'Library fine reversed: '.$reason]);
            }
            $receipt = $locked->fine_receipt_number;
            $locked->update([
                'fine_paid' => false, 'finance_payment_id' => null, 'fine_receipt_number' => null,
                'fine_payment_method' => null, 'fine_payment_reference' => null, 'fine_paid_at' => null, 'fine_paid_by' => null,
            ]);

            return ['success' => true, 'message' => 'Payment reversed'.($receipt ? " (receipt {$receipt} voided)" : '').'. The fine is owed again.'];
        });
    }

    public function checkChronicOverdue(int $studentId): void
    {
        $school = current_school();
        $threshold = (int) ($school?->getSetting('library_discipline_threshold_days', 30) ?? 30);

        $chronicallyOverdue = BookBorrowing::where('student_id', $studentId)
            ->whereNull('returned_date')
            ->where('due_date', '<', now()->subDays($threshold))
            ->with('book')
            ->get();

        if ($chronicallyOverdue->isEmpty()) return;

        foreach ($chronicallyOverdue as $borrow) {
            $alreadyRecorded = DisciplineRecord::where('student_id', $studentId)
                ->where('description', 'like', "%{$borrow->book->title}%")
                ->where('description', 'like', '%library%')
                ->exists();
            if ($alreadyRecorded) continue;

            $offense = DisciplineOffense::firstOrCreate(
                ['name' => 'Failure to Return Library Book'],
                ['severity' => 'minor', 'is_active' => true]
            );

            $librarian = User::where('school_id', $school->id)
                ->whereHas('roles', fn($q) => $q->where('name', 'librarian'))
                ->first() ?? User::where('school_id', $school->id)->where('role', 'admin')->first();
            if (!$librarian) continue;

            DisciplineRecord::create([
                'school_id' => $school->id,
                'student_id' => $studentId,
                'discipline_offense_id' => $offense->id,
                'severity' => 'minor',
                'incident_date' => today(),
                'description' => "Failed to return library book '{$borrow->book->title}' after {$threshold}+ days overdue.",
                'reported_by' => $librarian->id,
                'status' => 'open',
            ]);
        }
    }

    public function sendOverdueNotifications(): int
    {
        $school = current_school();
        $sms = new SmsService();
        $sent = 0;

        $overdue = BookBorrowing::whereNull('returned_date')
            ->where('due_date', '<', today())
            ->whereNull('overdue_sms_sent_at')
            ->with(['book', 'student.guardians'])
            ->limit(50)->get();

        foreach ($overdue as $borrow) {
            $student = $borrow->student;
            if (!$student) continue;

            $daysOverdue = $borrow->due_date->diffInDays(today(), true);
            $fine = $daysOverdue * (float) ($school?->library_fine_rate ?? 1);
            $bookTitle = $borrow->book?->title ?? 'a book';

            $message = "Dear Parent/Guardian, your ward {$student->full_name} has an overdue library book: '{$bookTitle}'. "
                . "Due date was {$borrow->due_date->format('d M Y')} ({$daysOverdue} days overdue). "
                . ($fine > 0 ? "Current fine: " . ($school?->currency() ?? 'GHS') . " " . number_format($fine, 2) . ". " : '')
                . "Please return it immediately. - {$school?->name}";

            foreach ($student->guardians as $guardian) {
                if ($guardian->phone_number) {
                    $sms->send($guardian->phone_number, $message, $school);
                }
                if ($guardian->email) {
                    try {
                        Mail::raw($message, function ($msg) use ($guardian, $student, $school) {
                            $msg->to($guardian->email)->subject("Overdue Library Book - {$student->full_name}");
                            if ($school?->email) $msg->replyTo($school->email);
                        });
                    } catch (\Throwable $e) {
                        Log::warning("Library overdue email failed: {$e->getMessage()}");
                    }
                }
            }

            $borrow->update(['overdue_sms_sent_at' => now()]);

            // In-app notification to librarians
            NotificationService::sendToRole('librarian', 'library_overdue',
                "Overdue: {$bookTitle}",
                "{$student->full_name} has not returned '{$bookTitle}' ({$daysOverdue} days overdue).",
                ['priority' => $daysOverdue > 14 ? 'danger' : 'warning', 'module' => 'library', 'icon' => 'alert']);

            // Escalate to discipline if chronically overdue
            $this->checkChronicOverdue($student->id);

            $sent++;
        }

        return $sent;
    }

    /**
     * Day-offset reminder schedule (e.g. "3,7,14" → remind at 3, 7, and 14 days
     * overdue). Runs across all schools — CLI/scheduled context has no logged-in
     * user, so current_school() is unavailable; each borrowing's own school is
     * loaded explicitly instead (HasSchoolTenant's global scope is also inactive
     * here, which is what lets this command see every school's borrowings).
     */
    public function sendScheduledOverdueReminders(): int
    {
        $sms = new SmsService();
        $sent = 0;

        $overdue = BookBorrowing::whereNull('returned_date')
            ->where('due_date', '<', today())
            ->with(['book', 'student.guardians', 'school'])
            ->get();

        foreach ($overdue as $borrow) {
            $student = $borrow->student;
            $school = $borrow->school;
            if (!$student || !$school) continue;

            $thresholds = $this->reminderThresholds($school);
            if (empty($thresholds)) continue;

            $daysOverdue = (int) $borrow->due_date->diffInDays(today(), true);

            $dueThreshold = null;
            foreach ($thresholds as $t) {
                if ($daysOverdue >= $t && ($borrow->last_reminder_day_sent === null || $t > $borrow->last_reminder_day_sent)) {
                    $dueThreshold = $t;
                }
            }
            if ($dueThreshold === null) continue;

            $fine = $this->calculateFine($borrow);
            $bookTitle = $borrow->book?->title ?? 'a book';

            $message = "Dear Parent/Guardian, your ward {$student->full_name} has an overdue library book: '{$bookTitle}'. "
                . "Due date was {$borrow->due_date->format('d M Y')} ({$daysOverdue} days overdue). "
                . ($fine > 0 ? "Current fine: " . ($school->currency() ?? 'GHS') . " " . number_format($fine, 2) . ". " : '')
                . "Please return it immediately. - {$school->name}";

            foreach ($student->guardians as $guardian) {
                if ($guardian->phone_number) {
                    $sms->send($guardian->phone_number, $message, $school);
                }
                if ($guardian->email) {
                    try {
                        Mail::raw($message, function ($msg) use ($guardian, $student, $school) {
                            $msg->to($guardian->email)->subject("Overdue Library Book - {$student->full_name}");
                            if ($school->email) $msg->replyTo($school->email);
                        });
                    } catch (\Throwable $e) {
                        Log::warning("Library scheduled reminder email failed: {$e->getMessage()}");
                    }
                }
            }

            $borrow->update(['last_reminder_day_sent' => $dueThreshold]);
            $sent++;
        }

        return $sent;
    }

    public function reminderThresholds(?\App\Models\School $school = null): array
    {
        $school ??= current_school();
        $raw = $school?->getSetting('library_overdue_reminder_days', '3,7,14') ?? '';
        $values = array_filter(array_map('trim', explode(',', $raw)), fn($v) => $v !== '' && ctype_digit($v));
        $ints = array_values(array_unique(array_map('intval', $values)));
        sort($ints);
        return $ints;
    }

    public function studentHistory(int $studentId): array
    {
        $borrows = BookBorrowing::where('student_id', $studentId)
            ->with('book')
            ->orderByDesc('borrowed_date')
            ->get();

        $totalBorrowed = $borrows->count();
        $currentlyBorrowed = $borrows->whereNull('returned_date')->count();
        $totalFines = $borrows->sum('fine_amount');
        $unpaidFines = $borrows->where('fine_paid', false)->where('fine_waived', false)->where('fine_amount', '>', 0)->sum('fine_amount');
        $lateReturns = $borrows->filter(fn($b) => $b->returned_date && $b->returned_date->gt($b->due_date))->count();

        return compact('borrows', 'totalBorrowed', 'currentlyBorrowed', 'totalFines', 'unpaidFines', 'lateReturns');
    }
}
