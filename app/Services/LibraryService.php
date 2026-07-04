<?php

namespace App\Services;

use App\Models\{Book, BookBorrowing, DisciplineOffense, DisciplineRecord, FinanceCategory, FinancePayment, Guardian, Student, User};
use Illuminate\Support\Facades\{Log, Mail};

class LibraryService
{
    public function calculateFine(BookBorrowing $borrowing, ?string $conditionAtReturn = null): float
    {
        $school = current_school();
        $rate   = (float) ($school?->getSetting('library_fine_per_day', $school?->library_fine_rate ?? 1));

        // Overdue fine
        $overdueFine = 0.0;
        if (!$borrowing->returned_date && $borrowing->due_date?->isPast()) {
            $daysOverdue = $borrowing->due_date->diffInDays(today(), true);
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
        $unpaidFines = BookBorrowing::where('student_id', $studentId)
            ->where('fine_amount', '>', 0)->where('fine_paid', false)->where('fine_waived', false)
            ->sum('fine_amount');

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

    public function waiveFine(BookBorrowing $borrowing, string $reason): void
    {
        $borrowing->update(['fine_waived' => true, 'fine_waiver_reason' => $reason]);
    }

    public function payFine(BookBorrowing $borrowing): void
    {
        $borrowing->update(['fine_paid' => true]);

        if (!$borrowing->student_id || $borrowing->fine_amount <= 0) return;

        $school = current_school();
        $term = \App\Models\Term::where('is_active', true)->first();
        if (!$term) return;

        $category = FinanceCategory::firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Library Fines', 'type' => 'income'],
            ['is_active' => true]
        );

        FinancePayment::create([
            'school_id' => $school->id,
            'finance_category_id' => $category->id,
            'term_id' => $term->id,
            'academic_year_id' => $term->academic_year_id,
            'receipt_number' => 'LIB-' . str_pad($borrowing->id, 6, '0', STR_PAD_LEFT) . '-' . now()->format('His'),
            'student_id' => $borrowing->student_id,
            'payer_name' => $borrowing->student?->full_name ?? 'Student',
            'amount' => $borrowing->fine_amount,
            'payment_method' => 'cash',
            'payment_date' => today(),
            'notes' => "Library fine — {$borrowing->book?->title}",
            'recorded_by' => auth()->id(),
        ]);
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
