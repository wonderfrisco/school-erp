<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Support\Facades\DB;

/**
 * A student's results term by term: average, total, subjects, class position.
 * Used on the report card, the student / parent portals, and the at-risk list.
 */
class StudentProgressService
{
    /**
     * Up to $limit terms with grades, oldest first, ending at $upToTermId
     * (inclusive) when given.
     *
     * @return array<int, array{term_id:int, year_id:int, label:string, short:string, average:float, total:float, subjects:int, failed:int, position:?int, class_size:int, current:bool}>
     */
    public function history(Student $student, ?int $upToTermId = null, int $limit = 6): array
    {
        $rows = Grade::where('student_id', $student->id)
            ->where(fn ($q) => $q->whereNull('subject_remark')->orWhere('subject_remark', '!=', 'Absent'))
            ->select('term_id', 'academic_year_id', 'class_id')
            ->selectRaw('AVG(total_score) as avg_score, SUM(total_score) as sum_score, COUNT(*) as n')
            ->selectRaw('SUM(CASE WHEN total_score < ? THEN 1 ELSE 0 END) as failed', [$student->school?->passMark() ?? $this->passMark()])
            ->groupBy('term_id', 'academic_year_id', 'class_id')
            ->get();
        if ($rows->isEmpty()) return [];

        $terms = Term::with('academicYear:id,name')
            ->whereIn('id', $rows->pluck('term_id')->unique())
            ->get()->keyBy('id');

        // One row per term (a mid-term class move keeps the class with most subjects).
        $byTerm = $rows->groupBy('term_id')->map(fn ($g) => $g->sortByDesc('n')->first());

        $ordered = $byTerm
            ->filter(fn ($r) => $terms->has($r->term_id))
            ->sortBy(fn ($r) => $terms[$r->term_id]->start_date?->timestamp ?? 0)
            ->values();

        if ($upToTermId && ($cut = $ordered->search(fn ($r) => (int) $r->term_id === $upToTermId)) !== false) {
            $ordered = $ordered->slice(0, $cut + 1)->values();
        }
        $ordered = $ordered->slice(-$limit)->values();

        return $ordered->map(function ($r) use ($terms, $student, $upToTermId, $ordered) {
            $term = $terms[$r->term_id];
            [$pos, $size] = $this->position($student->id, (int) $r->class_id, (int) $r->term_id, (int) $r->academic_year_id);
            $yearName = $term->academicYear?->name ?? '';
            return [
                'term_id'    => (int) $r->term_id,
                'year_id'    => (int) $r->academic_year_id,
                'label'      => trim($term->name . ' ' . $yearName),
                'short'      => str_replace('Term ', 'T', $term->name) . ($yearName ? ' ' . substr($yearName, 2, 2) . '/' . substr($yearName, -2) : ''),
                'average'    => round((float) $r->avg_score, 1),
                'total'      => round((float) $r->sum_score, 1),
                'subjects'   => (int) $r->n,
                'failed'     => (int) $r->failed,
                'position'   => $pos,
                'class_size' => $size,
                'current'    => $upToTermId ? (int) $r->term_id === $upToTermId : $r === $ordered->last(),
            ];
        })->all();
    }

    /** [position, class size] by total of scores in that class and term. */
    public function position(int $studentId, int $classId, int $termId, int $yearId): array
    {
        $aggs = DB::table('grades')
            ->where('class_id', $classId)->where('term_id', $termId)->where('academic_year_id', $yearId)
            ->selectRaw('student_id, SUM(total_score) as agg')
            ->groupBy('student_id')
            ->pluck('agg', 'student_id');
        $mine = $aggs->get($studentId);
        if ($mine === null) return [null, $aggs->count()];
        return [$aggs->filter(fn ($a) => $a > $mine)->count() + 1, $aggs->count()];
    }

    /** Change in average from the previous term (null if there is none). */
    public static function trend(array $history): ?float
    {
        $n = count($history);
        if ($n < 2) return null;
        return round($history[$n - 1]['average'] - $history[$n - 2]['average'], 1);
    }

    private function passMark(): int
    {
        return current_school()?->passMark() ?? (int) config('school-erp.grading.pass_mark', 50);
    }
}
