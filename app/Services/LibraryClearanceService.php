<?php

namespace App\Services;

use App\Models\BookBorrowing;
use Illuminate\Support\Collection;

/**
 * Whether students owe the library anything: books still out, or fines not
 * paid or waived. Used before a student leaves (graduate / withdraw / transfer)
 * and for the class clearance list.
 */
class LibraryClearanceService
{
    public function required(): bool
    {
        return current_school()?->getSetting('library_clearance_required', 'false') === 'true';
    }

    /**
     * What each student still owes. Only students with something outstanding are returned.
     *
     * @param  iterable<int>  $studentIds
     * @return Collection<int, array{loans: Collection, fines: float, fine_rows: Collection}>  keyed by student id
     */
    public function outstanding(iterable $studentIds): Collection
    {
        $ids = collect($studentIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        $rows = BookBorrowing::with(['book:id,title', 'copy:id,accession_number'])
            ->whereIn('student_id', $ids)
            ->where(fn ($q) => $q->whereNull('returned_date')
                ->orWhere(fn ($f) => $f->where('fine_amount', '>', 0)->where('fine_paid', false)->where('fine_waived', false)))
            ->orderBy('due_date')
            ->get();

        return $rows->groupBy('student_id')->map(function (Collection $items) {
            $loans = $items->whereNull('returned_date')->values();
            $fineRows = $items->filter(fn ($b) => $b->fine_amount > 0 && ! $b->fine_paid && ! $b->fine_waived)->values();

            return ['loans' => $loans, 'fines' => (float) $fineRows->sum('fine_amount'), 'fine_rows' => $fineRows];
        });
    }

    /** One line a person can read, e.g. "2 books not returned and GHS 15.00 in fines". */
    /** Whether report cards are held back in the portals until library items are cleared (off by default). */
    public function withholdsReportCards($school = null): bool
    {
        $school ??= current_school();
        return $school?->getSetting('report_card_withhold_library', 'false') === 'true';
    }

    /**
     * Why this student's results are held back in the student / parent portal,
     * or null when they may see them. Staff access is never affected.
     */
    public function reportCardHold(\App\Models\Student $student): ?string
    {
        if (! $this->withholdsReportCards($student->school)) {
            return null;
        }
        $owed = $this->outstanding([$student->id])->get($student->id);
        if (! $owed) {
            return null;
        }

        return 'Results are held back until library items are cleared: '.$this->summary($owed).'. Please see the school library.';
    }

    public function summary(array $owed): string
    {
        $parts = [];
        $n = $owed['loans']->count();
        if ($n) {
            $parts[] = $n.' '.($n === 1 ? 'book' : 'books').' not returned';
        }
        if ($owed['fines'] > 0) {
            $parts[] = (current_school()?->currency() ?? 'GHS').' '.number_format($owed['fines'], 2).' in unpaid fines';
        }

        return implode(' and ', $parts);
    }
}
