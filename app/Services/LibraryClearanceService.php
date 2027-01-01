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
