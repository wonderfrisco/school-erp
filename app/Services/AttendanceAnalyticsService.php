<?php

namespace App\Services;

use App\Models\{SchoolClass, Student, Term};
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceAnalyticsService
{
    /**
     * Calendar heatmap data for a class in a term.
     * Returns an array keyed by 'YYYY-MM-DD' => ['pct' => 0-100, 'present' => n, 'total' => n].
     */
    public function getClassHeatmap(int $classId, Term $term): array
    {
        $rows = DB::table('attendances')
            ->where('class_id', $classId)
            ->where('term_id', $term->id)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->selectRaw('date, status, COUNT(*) as cnt')
            ->groupBy('date', 'status')
            ->get()
            ->groupBy(fn($r) => Carbon::parse($r->date)->format('Y-m-d'));

        $heatmap = [];
        foreach ($rows as $date => $statuses) {
            $total   = $statuses->sum('cnt');
            $present = $statuses->where('status', 'present')->sum('cnt');
            $heatmap[$date] = [
                'present' => $present,
                'absent'  => $statuses->where('status', 'absent')->sum('cnt'),
                'late'    => $statuses->where('status', 'late')->sum('cnt'),
                'excused' => $statuses->where('status', 'excused')->sum('cnt'),
                'total'   => $total,
                'pct'     => $total > 0 ? (int) round(($present / $total) * 100) : 0,
            ];
        }

        return $heatmap;
    }

    /**
     * Per-student heatmap for individual student across a term.
     * Returns ['YYYY-MM-DD' => 'present'|'absent'|'late'|'excused'|null].
     */
    public function getStudentHeatmap(int $studentId, Term $term): array
    {
        return DB::table('attendances')
            ->where('student_id', $studentId)
            ->where('term_id', $term->id)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->pluck('status', 'date')
            ->mapWithKeys(fn($status, $date) => [
                Carbon::parse($date)->format('Y-m-d') => $status,
            ])
            ->all();
    }

    /**
     * At-risk students: those whose attendance % is declining week-on-week
     * OR already below the threshold.
     *
     * @return Collection  each item: { student, pct, trend, present_days, total_days }
     */
    public function getAtRiskStudents(Term $term, int $threshold = 75): Collection
    {
        $totalDays = (int) (DB::table('attendances')
            ->where('term_id', $term->id)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->selectRaw('COUNT(DISTINCT date) as days')
            ->value('days') ?? 0);

        if ($totalDays === 0) return collect();

        // Get last two weeks separately to detect declining trend
        $weekAgo      = today()->subWeek();
        $twoWeeksAgo  = today()->subWeeks(2);

        $allStats = DB::table('attendances')
            ->where('term_id', $term->id)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->selectRaw('student_id,
                SUM(status="present") as present_all,
                SUM(status="present" AND date >= ?) as present_week1,
                SUM(status="present" AND date >= ? AND date < ?) as present_week2,
                SUM(date >= ?) as total_week1,
                SUM(date >= ? AND date < ?) as total_week2',
                [$weekAgo, $twoWeeksAgo, $weekAgo, $weekAgo, $twoWeeksAgo, $weekAgo]
            )
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        $studentIds = $allStats->keys();
        return Student::whereIn('id', $studentIds)
            ->with('class')
            ->get()
            ->map(function ($student) use ($allStats, $totalDays) {
                $s           = $allStats[$student->id];
                $presentDays = (int) $s->present_all;
                $pct         = (int) round(($presentDays / $totalDays) * 100);

                $pct1 = $s->total_week1 > 0
                    ? round(($s->present_week1 / $s->total_week1) * 100) : null;
                $pct2 = $s->total_week2 > 0
                    ? round(($s->present_week2 / $s->total_week2) * 100) : null;

                $trend = 'stable';
                if ($pct1 !== null && $pct2 !== null) {
                    if ($pct1 < $pct2 - 10) $trend = 'declining';
                    elseif ($pct1 > $pct2 + 10) $trend = 'improving';
                }

                return (object)[
                    'student'      => $student,
                    'pct'          => $pct,
                    'trend'        => $trend,
                    'present_days' => $presentDays,
                    'total_days'   => $totalDays,
                ];
            })
            ->filter(fn($r) => $r->pct < $threshold || $r->trend === 'declining')
            ->sortBy('pct')
            ->values();
    }

    /**
     * Class-vs-class comparison for a term.
     * Returns array keyed by class name => ['pct' => n, 'present' => n, 'total' => n].
     */
    public function getClassComparison(int $termId): array
    {
        return DB::table('attendances')
            ->where('term_id', $termId)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->join('classes', 'attendances.class_id', '=', 'classes.id')
            ->selectRaw('classes.name as class_name, status, COUNT(*) as cnt')
            ->groupBy('classes.name', 'status')
            ->get()
            ->groupBy('class_name')
            ->map(function ($rows) {
                $total   = $rows->sum('cnt');
                $present = $rows->where('status', 'present')->sum('cnt');
                return [
                    'total'   => $total,
                    'present' => $present,
                    'absent'  => $rows->where('status', 'absent')->sum('cnt'),
                    'late'    => $rows->where('status', 'late')->sum('cnt'),
                    'excused' => $rows->where('status', 'excused')->sum('cnt'),
                    'pct'     => $total > 0 ? (int) round(($present / $total) * 100) : 0,
                ];
            })
            ->sortByDesc('pct')
            ->all();
    }

    /**
     * Monthly attendance trend for a term (all students).
     * Returns ['YYYY-MM' => ['present' => n, 'absent' => n, 'late' => n, 'excused' => n]].
     */
    public function getMonthlyTrend(int $termId): array
    {
        return DB::table('attendances')
            ->where('term_id', $termId)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->selectRaw("DATE_FORMAT(date, '%Y-%m') as month, status, COUNT(*) as cnt")
            ->groupBy('month', 'status')
            ->orderBy('month')
            ->get()
            ->groupBy('month')
            ->map(fn($rows) => [
                'present' => $rows->where('status', 'present')->sum('cnt'),
                'absent'  => $rows->where('status', 'absent')->sum('cnt'),
                'late'    => $rows->where('status', 'late')->sum('cnt'),
                'excused' => $rows->where('status', 'excused')->sum('cnt'),
            ])
            ->all();
    }

    /**
     * Attendance vs exam score correlation for a class/term.
     * Returns array of { student_name, pct, exam_score }.
     */
    public function getAttendancePerformanceCorrelation(int $classId, Term $term): array
    {
        $totalDays = (int) (DB::table('attendances')
            ->where('class_id', $classId)
            ->where('term_id', $term->id)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->selectRaw('COUNT(DISTINCT date) as days')
            ->value('days') ?? 0);

        if ($totalDays === 0) return [];

        $attendance = DB::table('attendances')
            ->where('class_id', $classId)
            ->where('term_id', $term->id)
            ->where('period', 0)
            ->where('attendee_type', 'student')
            ->selectRaw('student_id, ROUND(SUM(status="present") / ? * 100) as att_pct', [$totalDays])
            ->groupBy('student_id')
            ->pluck('att_pct', 'student_id');

        $grades = DB::table('grades')
            ->where('class_id', $classId)
            ->where('term_id', $term->id)
            ->selectRaw('student_id, AVG(total_score) as avg_score')
            ->groupBy('student_id')
            ->pluck('avg_score', 'student_id');

        $studentIds = $attendance->keys()->intersect($grades->keys());
        $students   = Student::whereIn('id', $studentIds)->pluck('full_name', 'id');

        return $studentIds->map(fn($id) => [
            'name'      => $students[$id] ?? 'Unknown',
            'att_pct'   => (int) $attendance[$id],
            'avg_score' => round((float) $grades[$id], 1),
        ])->values()->all();
    }

    /**
     * Build a week-by-week summary for a student over the term (for the parent portal).
     * Returns array of { week_start, present, absent, late, excused, pct }.
     */
    public function getStudentWeeklyBreakdown(int $studentId, Term $term): array
    {
        $records = DB::table('attendances')
            ->where('student_id', $studentId)
            ->where('term_id', $term->id)
            ->where('period', 0)
            ->where('attendee_type', 'student')
            ->selectRaw('YEARWEEK(date, 1) as yw, status, COUNT(*) as cnt')
            ->groupBy('yw', 'status')
            ->orderBy('yw')
            ->get()
            ->groupBy('yw');

        return $records->map(function ($rows, $yw) {
            $total   = $rows->sum('cnt');
            $present = $rows->where('status', 'present')->sum('cnt');
            // Parse the YEARWEEK back to a display string
            $year = (int) substr((string) $yw, 0, 4);
            $week = (int) substr((string) $yw, 4);
            $weekStart = Carbon::now()->setISODate($year, $week)->startOfWeek()->format('d M');

            return [
                'week'    => $weekStart,
                'present' => $present,
                'absent'  => $rows->where('status', 'absent')->sum('cnt'),
                'late'    => $rows->where('status', 'late')->sum('cnt'),
                'excused' => $rows->where('status', 'excused')->sum('cnt'),
                'total'   => $total,
                'pct'     => $total > 0 ? (int) round(($present / $total) * 100) : 0,
            ];
        })->values()->all();
    }
}
