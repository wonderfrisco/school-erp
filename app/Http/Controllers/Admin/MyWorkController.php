<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\LessonPlan;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\StaffSubject;
use App\Models\Student;
use App\Models\Term;
use App\Services\AcademicCalendarService;
use App\Services\AtRiskService;
use Illuminate\View\View;

/**
 * A teacher's own to-do list: score sheets to fill, today's register,
 * report-card remarks and lesson plans.
 */
class MyWorkController extends Controller
{
    public function index(AcademicCalendarService $calendar, AtRiskService $atRisk): View
    {
        $user  = auth()->user();
        $staff = $user->staffProfile;
        $year  = AcademicYear::current();
        $term  = Term::where('is_active', true)->first();

        $sheets = collect();
        if ($staff && $year) {
            $pairs = StaffSubject::with(['subject:id,name', 'class:id,name'])
                ->where('staff_id', $staff->id)->where('academic_year_id', $year->id)
                ->get(['id', 'subject_id', 'class_id']);

            $counts = $term && $pairs->isNotEmpty()
                ? Grade::where('term_id', $term->id)->where('academic_year_id', $year->id)
                    ->whereIn('class_id', $pairs->pluck('class_id')->unique())
                    ->whereIn('subject_id', $pairs->pluck('subject_id')->unique())
                    ->selectRaw('class_id, subject_id, COUNT(*) as n, SUM(CASE WHEN is_locked = 1 THEN 1 ELSE 0 END) as locked')
                    ->groupBy('class_id', 'subject_id')->get()
                    ->keyBy(fn ($r) => $r->class_id.'-'.$r->subject_id)
                : collect();
            $sizes = Student::where('is_active', true)->whereIn('class_id', $pairs->pluck('class_id')->unique())
                ->selectRaw('class_id, COUNT(*) as n')->groupBy('class_id')->pluck('n', 'class_id');

            $sheets = $pairs->map(function ($p) use ($counts, $sizes, $term, $year) {
                $c = $counts->get($p->class_id.'-'.$p->subject_id);
                $n = (int) ($c->n ?? 0);
                $size = (int) ($sizes[$p->class_id] ?? 0);
                return (object) [
                    'class'   => $p->class?->name ?? '—',
                    'subject' => $p->subject?->name ?? '—',
                    'entered' => $n,
                    'size'    => $size,
                    'locked'  => $n > 0 && (int) ($c->locked ?? 0) >= $n,
                    'url'     => $term ? route('admin.grades.entry', ['class_id' => $p->class_id, 'subject_id' => $p->subject_id, 'term_id' => $term->id, 'academic_year_id' => $year->id]) : null,
                ];
            })->sortBy(fn ($s) => [$s->locked ? 1 : 0, $s->size ? $s->entered / $s->size : 1])->values();
        }

        // Class teacher duties.
        $myClass = $staff?->class_id ? SchoolClass::find($staff->class_id, ['id', 'name']) : null;
        $register = null;
        $remarks = null;
        $risk = null;
        if ($myClass) {
            $isSchoolDay = $calendar->isSchoolDay(today());
            $register = (object) [
                'school_day' => $isSchoolDay,
                'reason'     => $isSchoolDay ? null : $calendar->closureReason(today()),
                'taken'      => Attendance::where('class_id', $myClass->id)->whereDate('date', today())->where('attendee_type', 'student')->exists(),
                'url'        => route('admin.attendance.mark', ['class_id' => $myClass->id]),
            ];
            if ($term) {
                $cards = ReportCard::where('class_id', $myClass->id)->where('term_id', $term->id);
                $remarks = (object) [
                    'total'   => (clone $cards)->count(),
                    'missing' => (clone $cards)->where(fn ($q) => $q->whereNull('class_teacher_remark')->orWhere('class_teacher_remark', ''))->count(),
                    'url'     => route('admin.reports.index', ['class_id' => $myClass->id, 'term_id' => $term->id]),
                ];
                $risk = (object) [
                    'count' => $atRisk->find($term, $myClass->id)->count(),
                    'url'   => route('admin.reports.at-risk', ['class_id' => $myClass->id, 'term_id' => $term->id]),
                ];
            }
        }

        $plans = LessonPlan::where('teacher_id', $user->id)
            ->when($term, fn ($q) => $q->where('term_id', $term->id))
            ->whereIn('status', ['draft', 'returned'])
            ->orderByRaw("CASE WHEN status = 'returned' THEN 0 ELSE 1 END")
            ->orderBy('week_start_date')
            ->limit(10)->get(['id', 'title', 'status', 'week_number', 'week_start_date']);

        return view('admin.my-work', compact('staff', 'year', 'term', 'sheets', 'myClass', 'register', 'remarks', 'risk', 'plans'));
    }
}
