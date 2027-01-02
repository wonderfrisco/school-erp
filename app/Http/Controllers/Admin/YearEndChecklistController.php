<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\StaffSubject;
use App\Models\Student;
use App\Models\StudentEnrolment;
use App\Models\Term;
use App\Models\TimetableSlot;
use App\Services\AtRiskService;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Everything to finish before closing the academic year, worked out from
 * the data — nothing is ticked by hand.
 */
class YearEndChecklistController extends Controller
{
    public function index(AtRiskService $atRisk): View
    {
        $u = auth()->user();
        abort_unless($u && ($u->can('manage_academic_years') || $u->can('promote_students') || $u->can('generate_reports')), 403);

        $year = AcademicYear::current();
        $steps = [];
        $lastTerm = $year ? Term::where('academic_year_id', $year->id)->orderByDesc('start_date')->first() : null;
        $next = $year?->end_date
            ? AcademicYear::where('start_date', '>', $year->start_date)->orderBy('start_date')->first()
            : null;

        $link = fn (string $name, array $p = []) => Route::has($name) ? route($name, $p) : null;

        if (!$year || !$lastTerm) {
            return view('admin.academic.year-end', ['year' => $year, 'lastTerm' => $lastTerm, 'next' => $next, 'steps' => [], 'done' => 0]);
        }

        $classIds = SchoolClass::where('is_active', true)->pluck('id');
        $tq = fn ($q) => $q->where('term_id', $lastTerm->id)->where('academic_year_id', $year->id);

        // 1. Scores entered for every class subject.
        $expected = ClassSubject::whereIn('class_id', $classIds)->get(['class_id', 'subject_id'])
            ->map(fn ($r) => $r->class_id.'-'.$r->subject_id)->unique();
        $entered = Grade::where($tq)->whereIn('class_id', $classIds)->select('class_id', 'subject_id')->distinct()->get()
            ->map(fn ($r) => $r->class_id.'-'.$r->subject_id)->unique();
        $missing = $expected->diff($entered)->count();
        $steps[] = ['title' => "Scores entered for {$lastTerm->name}", 'status' => $expected->isEmpty() ? 'info' : ($missing === 0 ? 'done' : 'todo'),
            'detail' => $expected->isEmpty() ? 'No subjects are assigned to classes yet.' : ($missing === 0 ? 'Every class subject has scores.' : "{$missing} of {$expected->count()} class subjects have no scores yet."),
            'link' => $link('admin.grades.index'), 'action' => 'Score entry'];

        // 2. Scores locked.
        $unlocked = Grade::where($tq)->where('is_locked', false)->select('class_id', 'subject_id')->distinct()->get()->count();
        $steps[] = ['title' => 'Scores locked', 'status' => $entered->isEmpty() ? 'info' : ($unlocked === 0 ? 'done' : 'todo'),
            'detail' => $entered->isEmpty() ? 'No scores entered yet.' : ($unlocked === 0 ? 'No class subject can still be edited.' : "{$unlocked} class subject(s) are still open for editing. Lock them once teachers are finished."),
            'link' => $link('admin.grades.index'), 'action' => 'Lock scores'];

        // 3–5. Report cards.
        $students = Student::where('is_active', true)->whereIn('class_id', $classIds)->count();
        $cards = ReportCard::where($tq);
        $generated = (clone $cards)->whereNotNull('file_path')->count();
        $published = (clone $cards)->whereNotNull('published_at')->count();
        $noRemark  = (clone $cards)->where(fn ($q) => $q->whereNull('class_teacher_remark')->orWhere('class_teacher_remark', ''))->count();
        $cardCount = (clone $cards)->count();
        $steps[] = ['title' => 'Class teacher remarks written', 'status' => $cardCount === 0 ? 'info' : ($noRemark === 0 ? 'done' : 'todo'),
            'detail' => $cardCount === 0 ? 'No report cards for this term yet.' : ($noRemark === 0 ? 'Every report card has a class teacher remark.' : "{$noRemark} report card(s) have no class teacher remark. Use “Suggest remarks” on the report cards page."),
            'link' => $link('admin.reports.index', ['term_id' => $lastTerm->id]), 'action' => 'Report cards'];
        $steps[] = ['title' => 'Report cards generated', 'status' => $students === 0 ? 'info' : ($generated >= $students ? 'done' : 'todo'),
            'detail' => "{$generated} of {$students} active students have a report card for {$lastTerm->name}.",
            'link' => $link('admin.reports.index', ['term_id' => $lastTerm->id]), 'action' => 'Report cards'];
        $steps[] = ['title' => 'Report cards published', 'status' => $generated === 0 ? 'info' : ($published >= $generated ? 'done' : 'todo'),
            'detail' => "{$published} of {$generated} generated report cards are released to students and parents.",
            'link' => $link('admin.reports.index', ['term_id' => $lastTerm->id]), 'action' => 'Publish'];

        // 6. At-risk letters (information).
        $risk = $atRisk->find($lastTerm)->count();
        $steps[] = ['title' => 'Students at risk followed up', 'status' => 'info',
            'detail' => $risk ? "{$risk} student(s) are failing several subjects or dropped sharply. Print letters for their parents." : 'No students flagged.',
            'link' => $link('admin.reports.at-risk', ['term_id' => $lastTerm->id]), 'action' => 'At-risk list'];

        // 7–8. Next year and its terms.
        $termsWanted = max(1, (int) (current_school()?->getSetting('academic_terms_per_year', 3) ?: 3));
        $nextTerms = $next ? Term::where('academic_year_id', $next->id)->count() : 0;
        $steps[] = ['title' => 'Next academic year created', 'status' => $next ? 'done' : 'todo',
            'detail' => $next ? "{$next->name} exists." : 'Create next year before promoting students.',
            'link' => $link('admin.academic.years'), 'action' => 'Academic years'];
        $steps[] = ['title' => 'Terms set up for next year', 'status' => !$next ? 'todo' : ($nextTerms >= $termsWanted ? 'done' : 'todo'),
            'detail' => $next ? "{$nextTerms} of {$termsWanted} terms created for {$next->name}, with start and end dates." : 'Waiting for next year.',
            'link' => $link('admin.academic.years'), 'action' => 'Academic years'];

        // 9. Promotion.
        $promoted = $next ? StudentEnrolment::where('academic_year_id', $next->id)->count() : 0;
        $steps[] = ['title' => 'Students promoted', 'status' => !$next ? 'todo' : ($promoted > 0 ? 'done' : 'todo'),
            'detail' => $promoted > 0 ? "{$promoted} student(s) are enrolled for {$next->name}." : 'Nobody is enrolled for next year yet.',
            'link' => $link('admin.academic.promotion'), 'action' => 'Promotion'];

        // 10. Graduation of final-year classes.
        $finalIds = SchoolClass::where('is_active', true)->get(['id', 'level', 'level_number'])
            ->groupBy('level')
            ->flatMap(fn ($g) => $g->where('level_number', $g->max('level_number'))->pluck('id'));
        $finalLeft = Student::where('is_active', true)->whereIn('class_id', $finalIds)->count();
        $steps[] = ['title' => 'Final-year students graduated', 'status' => $finalLeft === 0 ? 'done' : 'todo',
            'detail' => $finalLeft === 0 ? 'No active students are left in final-year classes.' : "{$finalLeft} student(s) are still active in final-year classes.",
            'link' => $link('admin.academic.graduation'), 'action' => 'Graduation'];

        // 11. Teacher subject assignments for next year.
        $assigned = $next ? StaffSubject::where('academic_year_id', $next->id)->count() : 0;
        $steps[] = ['title' => 'Teachers assigned to subjects for next year', 'status' => !$next ? 'todo' : ($assigned > 0 ? 'done' : 'todo'),
            'detail' => $assigned > 0 ? "{$assigned} teacher–subject–class assignment(s) for {$next->name}." : 'No teaching assignments for next year yet, so teachers cannot enter scores.',
            'link' => $link('admin.timetable.teacher-assignments'), 'action' => 'Assignments'];

        // 12. Timetable for next year's first term.
        $firstNext = $next ? Term::where('academic_year_id', $next->id)->orderBy('start_date')->first() : null;
        $slots = $firstNext ? TimetableSlot::where('term_id', $firstNext->id)->count() : 0;
        $steps[] = ['title' => 'Timetable ready for next term', 'status' => !$firstNext ? 'todo' : ($slots > 0 ? 'done' : 'todo'),
            'detail' => $firstNext ? ($slots > 0 ? "{$slots} lessons on the timetable for {$firstNext->name}." : "No timetable yet for {$firstNext->name}.") : 'Waiting for next year’s terms.',
            'link' => $link('admin.timetable.index'), 'action' => 'Timetable'];

        $done = collect($steps)->where('status', 'done')->count();

        return view('admin.academic.year-end', compact('year', 'lastTerm', 'next', 'steps', 'done'));
    }
}
