<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Support\Collection;

/**
 * Students who need help: failing several subjects this term, or whose
 * average fell sharply since the previous term.
 */
class AtRiskService
{
    public function failCount(): int
    {
        return max(1, (int) (current_school()?->getSetting('at_risk_fail_count') ?? config('school-erp.grading.at_risk_fail_count', 3)));
    }

    public function dropPoints(): float
    {
        return max(1, (float) (current_school()?->getSetting('at_risk_drop_points') ?? config('school-erp.grading.at_risk_drop_points', 10)));
    }

    /** The term before $term (by start date), or null. */
    public function previousTerm(Term $term): ?Term
    {
        return Term::where('start_date', '<', $term->start_date)->orderByDesc('start_date')->first();
    }

    /**
     * @return Collection<int, object{student: Student, average: float, previous: ?float, drop: ?float, failed: Collection, subjects: int, reasons: array}>
     */
    public function find(Term $term, ?int $classId = null, ?int $failCount = null, ?float $dropPoints = null): Collection
    {
        $passMark   = current_school()?->passMark() ?? 50;
        $failCount  ??= $this->failCount();
        $dropPoints ??= $this->dropPoints();

        $grades = Grade::with('subject:id,name')
            ->where('term_id', $term->id)
            ->where('academic_year_id', $term->academic_year_id)
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->where(fn ($q) => $q->whereNull('subject_remark')->orWhere('subject_remark', '!=', 'Absent'))
            ->get(['id', 'student_id', 'subject_id', 'class_id', 'total_score']);
        if ($grades->isEmpty()) return collect();

        $prevAvg = collect();
        if ($prev = $this->previousTerm($term)) {
            $prevAvg = Grade::where('term_id', $prev->id)
                ->whereIn('student_id', $grades->pluck('student_id')->unique())
                ->where(fn ($q) => $q->whereNull('subject_remark')->orWhere('subject_remark', '!=', 'Absent'))
                ->selectRaw('student_id, AVG(total_score) as a')
                ->groupBy('student_id')
                ->pluck('a', 'student_id');
        }

        $flagged = [];
        foreach ($grades->groupBy('student_id') as $sid => $rows) {
            $avg    = round((float) $rows->avg('total_score'), 1);
            $failed = $rows->filter(fn ($g) => (float) $g->total_score < $passMark)->sortBy('total_score')->values();
            $prevA  = $prevAvg->has($sid) ? round((float) $prevAvg[$sid], 1) : null;
            $drop   = $prevA !== null ? round($prevA - $avg, 1) : null;

            $reasons = [];
            if ($failed->count() >= $failCount) $reasons[] = 'fail';
            if ($drop !== null && $drop >= $dropPoints) $reasons[] = 'drop';
            if (!$reasons) continue;

            $flagged[$sid] = (object) [
                'average'  => $avg,
                'previous' => $prevA,
                'drop'     => $drop,
                'failed'   => $failed,
                'subjects' => $rows->count(),
                'reasons'  => $reasons,
            ];
        }
        if (!$flagged) return collect();

        $students = Student::with(['class:id,name', 'primaryGuardian', 'guardians'])
            ->whereIn('id', array_keys($flagged))
            ->get()->keyBy('id');

        return collect($flagged)
            ->filter(fn ($r, $sid) => $students->has($sid))
            ->map(function ($r, $sid) use ($students) {
                $r->student = $students[$sid];
                return $r;
            })
            ->sortBy([fn ($a, $b) => $b->failed->count() <=> $a->failed->count(), fn ($a, $b) => $a->average <=> $b->average])
            ->values();
    }
}
