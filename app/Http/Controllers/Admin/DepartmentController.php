<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AcademicYear, CoordinatorSubject, Department, Grade, SchoolClass, Staff, StaffSubject, Student, Subject, Term};
use Illuminate\Support\Facades\{Cache, DB};
use App\Traits\HasGradeScope;
use App\Services\{AuditService, SmsService};
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    use HasGradeScope;

    public function __construct(private AuditService $audit) {}

    public function index()
    {
        $this->authorize('manage_subjects');
        $departments = Department::with(['hod', 'subjects'])
            ->withCount('subjects')
            ->orderBy('name')
            ->get();
        $staff = Staff::with('user')->where('status', 'active')->orderBy('full_name')->get();

        // Searchable HOD picker. hod_id is a user id, so staff without a login
        // account are listed but can't be picked.
        $hodOptions = $staff->map(fn ($s) => [
            'id'       => $s->user_id ?: 'staff-' . $s->id,
            'name'     => $s->full_name,
            'sub'      => collect([$s->staff_number, $s->department])->filter()->implode(' · ') ?: 'Staff',
            'disabled' => ! $s->user_id,
        ]);
        // Keep a current HOD selectable even if they aren't in the list above,
        // so editing a department never clears its HOD by accident.
        $listed = $staff->pluck('user_id')->filter()->all();
        foreach ($departments->pluck('hod')->filter()->unique('id') as $u) {
            if (! in_array($u->id, $listed, true)) {
                $hodOptions->push(['id' => $u->id, 'name' => $u->name, 'sub' => 'Current HOD', 'disabled' => false]);
            }
        }
        $hodOptions = $hodOptions->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();

        return view('admin.departments.index', compact('departments', 'staff', 'hodOptions'));
    }

    public function store(Request $request)
    {
        $this->authorize('manage_subjects');
        $schoolId = auth()->user()->school_id;
        $data = $request->validate([
            'name'        => ['required','string','max:100',
                              \Illuminate\Validation\Rule::unique('departments')->where('school_id', $schoolId)],
            'description' => 'nullable|string|max:500',
            'hod_id'      => 'nullable|exists:users,id',
        ], ['name.unique' => 'A department with this name already exists.']);
        $data['school_id'] = $schoolId;
        $dept = Department::create($data);
        $this->audit->log('department.created', $dept);
        return back()->with('success', "Department \"{$dept->name}\" created.");
    }

    public function update(Request $request, Department $department)
    {
        $this->authorize('manage_subjects');
        $data = $request->validate([
            'name'        => ['required','string','max:100',
                              \Illuminate\Validation\Rule::unique('departments')->where('school_id', $department->school_id)->ignore($department->id)],
            'description' => 'nullable|string|max:500',
            'hod_id'      => 'nullable|exists:users,id',
            'is_active'   => 'boolean',
        ], ['name.unique' => 'A department with this name already exists.']);
        $data['is_active'] = $request->boolean('is_active', true);
        $department->update($data);
        $this->audit->log('department.updated', $department);
        return back()->with('success', "Department \"{$department->name}\" updated.");
    }

    public function destroy(Department $department)
    {
        $this->authorize('manage_subjects');
        if ($department->subjects()->count() > 0) {
            return back()->withErrors(['delete' => "Cannot delete \"{$department->name}\" — it has subjects assigned to it."]);
        }
        $name = $department->name;
        $department->delete();
        $this->audit->log('department.deleted', null, null, ['name' => $name]);
        return back()->with('success', "Department \"{$name}\" deleted.");
    }

    // ── Results by Subject ────────────────────────────────────────────────

    public function subjectResults(Request $request)
    {
        $this->authorize('view_subject_results');

        [
            'class_id'                => $scopeClassId,
            'dept_id'                 => $scopeDeptId,
            'coordinator_subject_ids' => $coordinatorSubjectIds,
        ] = $this->getUserScope();

        // Build department list scoped to the role
        if ($coordinatorSubjectIds !== null) {
            // Subject coordinators see only their assigned subjects (grouped by dept)
            $departments = Department::with(['subjects' => fn($q) => $q->whereIn('id', $coordinatorSubjectIds)])
                ->whereHas('subjects', fn($q) => $q->whereIn('id', $coordinatorSubjectIds))
                ->orderBy('name')->get();
        } elseif ($scopeDeptId) {
            $departments = Department::with('subjects')->where('id', $scopeDeptId)->get();
        } else {
            $departments = Department::with('subjects')->orderBy('name')->get();
        }

        $terms   = Term::with('academicYear')->orderByDesc('id')->get();
        $years   = AcademicYear::orderByDesc('id')->get();

        // Class teachers only see their own class; others get band-ordered list
        $classes = $scopeClassId
            ? SchoolClass::where('id', $scopeClassId)->get()
            : SchoolClass::where('is_active', true)
                ->orderByRaw("FIELD(level, 'primary', 'jhs', 'shs')")
                ->orderBy('level_number')->orderBy('name')->get();

        $bands         = $classes->map(fn($c) => ['key' => $c->bandKey(), 'label' => $c->bandLabel(), 'order' => $c->bandOrder()])
                             ->unique('key')->sortBy('order')->values();
        $classesByBand = $classes->groupBy(fn($c) => $c->bandKey());

        // Enforce scope
        if ($scopeClassId && $request->filled('class_id') && (int) $request->class_id !== $scopeClassId) {
            abort(403, 'You can only view results for your own class.');
        }
        if ($coordinatorSubjectIds !== null && $request->filled('subject_id')) {
            if (!in_array((int) $request->subject_id, $coordinatorSubjectIds)) {
                abort(403, 'You are not assigned to coordinate this subject.');
            }
        } elseif ($scopeDeptId && $request->filled('subject_id')) {
            $subDept = Subject::find($request->subject_id)?->department_id;
            if ($subDept && (int) $subDept !== $scopeDeptId) {
                abort(403, 'You can only view subjects in your department.');
            }
        }

        $subject = $grades = $class = $term = $academicYear = $analytics = null;

        if ($request->filled(['subject_id', 'class_id', 'term_id', 'academic_year_id'])) {
            $subject      = Subject::with('department')->findOrFail($request->subject_id);
            $class        = SchoolClass::findOrFail($request->class_id);
            $term         = Term::with('academicYear')->findOrFail($request->term_id);
            $academicYear = AcademicYear::findOrFail($request->academic_year_id);

            $grades = Grade::where('subject_id', $subject->id)
                ->where('class_id', $class->id)
                ->where('term_id', $term->id)
                ->where('academic_year_id', $academicYear->id)
                ->with('student')
                ->orderBy('total_score', 'desc')
                ->get()
                ->map(function ($g, $i) {
                    $g->rank = $i + 1;
                    return $g;
                });

            if ($grades->count() > 0) {
                $scores = $grades->pluck('total_score');
                $analytics = [
                    'count'     => $grades->count(),
                    'average'   => round($scores->avg(), 1),
                    'highest'   => $scores->max(),
                    'lowest'    => $scores->min(),
                    'pass_rate' => round($grades->where('total_score', '>=', config('school-erp.grading.pass_mark', 50))->count() / $grades->count() * 100, 1),
                    'grade_dist'=> $grades->groupBy('grade')->map->count()->sortKeys(),
                ];
            }
        }

        $scopeCoordinatorIds = $coordinatorSubjectIds;
        $passMark = current_school()?->passMark() ?? config('school-erp.grading.pass_mark', 50);

        return view('admin.grades.subject-results', compact(
            'departments', 'classes', 'bands', 'classesByBand', 'terms', 'years',
            'subject', 'class', 'term', 'academicYear', 'grades', 'analytics',
            'scopeClassId', 'scopeDeptId', 'scopeCoordinatorIds', 'passMark'
        ));
    }

    // ── Results by Department ─────────────────────────────────────────────

    public function departmentResults(Request $request)
    {
        $this->authorize('view_dept_results');

        ['dept_id' => $scopeDeptId] = $this->getUserScope();

        // HODs only see their own department
        $departments = $scopeDeptId
            ? Department::where('id', $scopeDeptId)->get()
            : Department::orderBy('name')->get();

        // Block access to other departments
        if ($scopeDeptId && $request->filled('department_id') && (int) $request->department_id !== $scopeDeptId) {
            abort(403, 'You can only view results for your own department.');
        }

        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $years = AcademicYear::orderByDesc('id')->get();

        $department = $term = $academicYear = $subjectRows = $topStudents = $classSummary = null;

        if ($request->filled(['department_id', 'term_id', 'academic_year_id'])) {
            $department   = Department::with('subjects', 'hod')->findOrFail($request->department_id);
            $term         = Term::with('academicYear')->findOrFail($request->term_id);
            $academicYear = AcademicYear::findOrFail($request->academic_year_id);

            $subjectIds = $department->subjects->pluck('id');

            // Per-subject summary across all classes
            $subjectRows = Grade::whereIn('subject_id', $subjectIds)
                ->where('term_id', $term->id)
                ->where('academic_year_id', $academicYear->id)
                ->selectRaw('subject_id, class_id, COUNT(*) as students, AVG(total_score) as average, MAX(total_score) as highest, MIN(total_score) as lowest,
                    SUM(CASE WHEN total_score >= '.config('school-erp.grading.pass_mark',50).' THEN 1 ELSE 0 END) as passed')
                ->groupBy('subject_id', 'class_id')
                ->with('subject', 'class')
                ->get();

            // Per-class average across department subjects
            $classSummary = Grade::whereIn('subject_id', $subjectIds)
                ->where('term_id', $term->id)
                ->where('academic_year_id', $academicYear->id)
                ->selectRaw('class_id, AVG(total_score) as average, COUNT(DISTINCT student_id) as students, COUNT(*) as entries')
                ->groupBy('class_id')
                ->with('class')
                ->orderByDesc('average')
                ->get();

            // Top performers in department
            $topStudents = Grade::whereIn('subject_id', $subjectIds)
                ->where('term_id', $term->id)
                ->where('academic_year_id', $academicYear->id)
                ->selectRaw('student_id, AVG(total_score) as average, COUNT(*) as subjects_taken')
                ->groupBy('student_id')
                ->orderByDesc('average')
                ->take(10)
                ->with('student.class')
                ->get();
        }

        $passMark = current_school()?->passMark() ?? config('school-erp.grading.pass_mark', 50);

        return view('admin.grades.department-results', compact(
            'departments', 'terms', 'years',
            'department', 'term', 'academicYear',
            'subjectRows', 'classSummary', 'topStudents',
            'scopeDeptId', 'passMark'
        ));
    }

    // ── Subject Progress ─────────────────────────────────────────────────
    // For each subject in the dept: per-class stats + term-over-term trend.

    public function subjectProgress(Request $request)
    {
        $this->authorize('view_subject_progress');

        ['dept_id' => $scopeDeptId] = $this->getUserScope();

        $departments = $scopeDeptId
            ? Department::where('id', $scopeDeptId)->get()
            : Department::orderBy('name')->get();

        $terms   = Term::with('academicYear')->orderByDesc('id')->get();
        $years   = AcademicYear::orderByDesc('id')->get();

        $deptId       = $request->department_id ?? $scopeDeptId;
        $termId       = $request->term_id       ?? Term::where('is_active', true)->value('id');
        $yearId       = $request->year_id        ?? AcademicYear::current()?->id;

        // Enforce HOD scope
        if ($scopeDeptId && $deptId && (int)$deptId !== $scopeDeptId) {
            abort(403, 'You can only view your own department.');
        }

        $department  = $deptId   ? Department::with('subjects')->find($deptId) : null;
        $selectedTerm = $termId  ? Term::with('academicYear')->find($termId)   : null;
        $selectedYear = $yearId  ? AcademicYear::find($yearId)                 : null;

        $subjectStats = collect();

        if ($department && $termId && $yearId) {
            $subjectIds = $department->subjects->pluck('id');

            // Current term stats per subject
            $current = Grade::whereIn('subject_id', $subjectIds)
                ->where('term_id', $termId)
                ->where('academic_year_id', $yearId)
                ->selectRaw('subject_id, class_id,
                    COUNT(DISTINCT student_id)               as students,
                    ROUND(AVG(total_score),1)                as average,
                    MAX(total_score)                         as highest,
                    MIN(total_score)                         as lowest,
                    SUM(CASE WHEN total_score>='.config('school-erp.grading.pass_mark',50).' THEN 1 ELSE 0 END) as passed')
                ->groupBy('subject_id', 'class_id')
                ->with('subject', 'class')
                ->get()
                ->groupBy('subject_id');

            // Previous term for trend comparison
            $prevTerm = Term::where('academic_year_id', $yearId)
                ->where('id', '<', $termId)
                ->orderByDesc('id')->first()
                ?? Term::where('id', '<', $termId)->orderByDesc('id')->first();

            $previous = collect();
            if ($prevTerm) {
                $previous = Grade::whereIn('subject_id', $subjectIds)
                    ->where('term_id', $prevTerm->id)
                    ->selectRaw('subject_id, ROUND(AVG(total_score),1) as average,
                        SUM(CASE WHEN total_score>='.config('school-erp.grading.pass_mark',50).' THEN 1 ELSE 0 END)*100.0/COUNT(*) as pass_rate')
                    ->groupBy('subject_id')
                    ->get()
                    ->keyBy('subject_id');
            }

            // Grade distribution per subject (all classes combined)
            $gradeDistAll = Grade::whereIn('subject_id', $subjectIds)
                ->where('term_id', $termId)
                ->where('academic_year_id', $yearId)
                ->selectRaw('subject_id, grade, COUNT(*) as cnt')
                ->groupBy('subject_id', 'grade')
                ->get()
                ->groupBy('subject_id');

            foreach ($department->subjects->sortBy('name') as $subject) {
                $rows    = $current->get($subject->id, collect());
                $prev    = $previous->get($subject->id);
                $dist    = $gradeDistAll->get($subject->id, collect())->keyBy('grade');
                $total   = $rows->sum('students');
                $passed  = $rows->sum('passed');
                $avg     = $total > 0 ? round($rows->sum(fn($r) => $r->average * $r->students) / $total, 1) : null;
                $prevAvg = $prev ? (float)$prev->average : null;
                $trend   = ($avg !== null && $prevAvg !== null)
                    ? ($avg > $prevAvg + 0.5 ? 'up' : ($avg < $prevAvg - 0.5 ? 'down' : 'stable'))
                    : null;

                $subjectStats->push([
                    'subject'   => $subject,
                    'classes'   => $rows->sortBy(fn($r) => $r->class?->name),
                    'total'     => $total,
                    'avg'       => $avg,
                    'prev_avg'  => $prevAvg,
                    'trend'     => $trend,
                    'pass_rate' => $total > 0 ? round($passed / $total * 100, 1) : null,
                    'highest'   => $rows->max('highest'),
                    'lowest'    => $rows->min('lowest'),
                    'dist'      => $dist,
                    'has_data'  => $total > 0,
                ]);
            }
        }

        $passMark = current_school()?->passMark() ?? config('school-erp.grading.pass_mark', 50);

        return view('admin.grades.subject-progress', compact(
            'departments', 'terms', 'years',
            'department', 'selectedTerm', 'selectedYear',
            'subjectStats', 'scopeDeptId',
            'deptId', 'termId', 'yearId', 'passMark'
        ));
    }

    // ── Department Progress ───────────────────────────────────────────────
    // Aggregated department view: subject ranking, class ranking, term trends.

    public function deptProgress(Request $request)
    {
        $this->authorize('view_dept_progress');

        ['dept_id' => $scopeDeptId] = $this->getUserScope();

        $departments = $scopeDeptId
            ? Department::where('id', $scopeDeptId)->get()
            : Department::orderBy('name')->get();

        $years = AcademicYear::orderByDesc('id')->get();

        $deptId = $request->department_id ?? $scopeDeptId;
        $yearId = $request->year_id        ?? AcademicYear::current()?->id;

        if ($scopeDeptId && $deptId && (int)$deptId !== $scopeDeptId) {
            abort(403, 'You can only view your own department.');
        }

        $department   = $deptId ? Department::with('subjects')->find($deptId) : null;
        $selectedYear = $yearId ? AcademicYear::find($yearId)                 : null;

        $subjectRanking = $classRanking = $termTrends = $overallStats = null;

        if ($department && $yearId) {
            $subjectIds = $department->subjects->pluck('id');

            // All terms for selected year (for trend chart)
            $allTerms = Term::where('academic_year_id', $yearId)->orderBy('id')->get();

            // Per-term overall dept average
            $termTrends = $allTerms->map(function ($term) use ($subjectIds) {
                $avg = Grade::whereIn('subject_id', $subjectIds)
                    ->where('term_id', $term->id)
                    ->avg('total_score');
                $pass = Grade::whereIn('subject_id', $subjectIds)
                    ->where('term_id', $term->id)
                    ->where('total_score', '>=', config('school-erp.grading.pass_mark', 50))
                    ->count();
                $total = Grade::whereIn('subject_id', $subjectIds)
                    ->where('term_id', $term->id)
                    ->count();
                return [
                    'term'      => $term,
                    'avg'       => $avg ? round($avg, 1) : null,
                    'pass_rate' => $total > 0 ? round($pass / $total * 100, 1) : null,
                    'entries'   => $total,
                ];
            });

            // Active term stats
            $activeTerm   = Term::where('is_active', true)->first();
            $activeTermId = $activeTerm?->id;

            if ($activeTermId) {
                // Subject ranking (active term)
                $subjectRanking = Grade::whereIn('subject_id', $subjectIds)
                    ->where('term_id', $activeTermId)
                    ->selectRaw('subject_id,
                        ROUND(AVG(total_score),1) as average,
                        COUNT(DISTINCT student_id) as students,
                        SUM(CASE WHEN total_score>='.config('school-erp.grading.pass_mark',50).' THEN 1 ELSE 0 END)*100.0/COUNT(*) as pass_rate,
                        MAX(total_score) as highest, MIN(total_score) as lowest')
                    ->groupBy('subject_id')
                    ->with('subject')
                    ->orderByDesc('average')
                    ->get();

                // Class ranking within dept (active term)
                $classRanking = Grade::whereIn('subject_id', $subjectIds)
                    ->where('term_id', $activeTermId)
                    ->selectRaw('class_id,
                        ROUND(AVG(total_score),1) as average,
                        COUNT(DISTINCT student_id) as students,
                        SUM(CASE WHEN total_score>='.config('school-erp.grading.pass_mark',50).' THEN 1 ELSE 0 END)*100.0/COUNT(*) as pass_rate')
                    ->groupBy('class_id')
                    ->with('class.program')
                    ->orderByDesc('average')
                    ->get();

                // Overall dept stats
                $entries = Grade::whereIn('subject_id', $subjectIds)
                    ->where('term_id', $activeTermId)->count();
                $overallStats = [
                    'avg'       => $entries > 0
                        ? round(Grade::whereIn('subject_id', $subjectIds)->where('term_id', $activeTermId)->avg('total_score'), 1)
                        : null,
                    'pass_rate' => $entries > 0
                        ? round(Grade::whereIn('subject_id', $subjectIds)->where('term_id', $activeTermId)->where('total_score', '>=', config('school-erp.grading.pass_mark', 50))->count() / $entries * 100, 1)
                        : null,
                    'entries'   => $entries,
                    'subjects'  => $subjectRanking->count(),
                    'classes'   => $classRanking->count(),
                ];
            }
        }

        $passMark = current_school()?->passMark() ?? config('school-erp.grading.pass_mark', 50);

        return view('admin.grades.dept-progress', compact(
            'departments', 'years',
            'department', 'selectedYear',
            'subjectRanking', 'classRanking', 'termTrends', 'overallStats',
            'scopeDeptId', 'deptId', 'yearId', 'passMark'
        ));
    }

    // ── Grade Progress (unified tab page) ────────────────────────────────
    // Merges Entry Status, Subject Progress, Dept Progress into one URL.
    // Active tab is selected via ?tab=entry|subjects|departments.

    public function gradeProgress(Request $request)
    {
        $user = auth()->user();
        $canEntry    = $user->can('view_entry_status');
        $canSubjects = $user->can('view_subject_progress');
        $canDepts    = $user->can('view_dept_progress');

        abort_unless($canEntry || $canSubjects || $canDepts, 403);

        // Determine active tab — fall back to first permitted one
        $tab = $request->input('tab', 'entry');
        if ($tab === 'entry'       && !$canEntry)    $tab = $canSubjects ? 'subjects' : 'departments';
        if ($tab === 'subjects'    && !$canSubjects) $tab = $canEntry    ? 'entry'    : 'departments';
        if ($tab === 'departments' && !$canDepts)    $tab = $canEntry    ? 'entry'    : 'subjects';

        // Delegate to the matching existing method but swap its view for the unified one
        // Each method still returns a View; we capture its data via a custom approach:
        // — clone the request, call the method, extract view data, re-render with progress view.
        $viewData = match($tab) {
            'subjects'    => $this->subjectProgressData($request),
            'departments' => $this->deptProgressData($request),
            default       => $this->entryStatusData($request),
        };

        return view('admin.grades.progress', array_merge($viewData, [
            'tab'         => $tab,
            'canEntry'    => $canEntry,
            'canSubjects' => $canSubjects,
            'canDepts'    => $canDepts,
        ]));
    }

    /** Extract entry-status data without rendering a view. */
    private function entryStatusData(Request $request): array
    {
        $response = $this->subjectEntryStatus($request);
        // If it's a View (normal case), extract data; if redirect (super_admin), return minimal stub
        return ($response instanceof \Illuminate\Contracts\View\View)
            ? $response->getData()
            : ['superAdminNoSchool' => true, 'terms' => collect(), 'years' => collect(),
               'isAdmin' => false, 'isHod' => false, 'isCoordinator' => false, 'isSubjectTeacher' => false,
               'labels' => [], 'departments' => collect(), 'filterDeptId' => null,
               'termId' => null, 'yearId' => null, 'filterStatus' => null, 'sortBy' => null,
               'overallStats' => null, 'subjectData' => [], 'hodTeacherSummary' => null];
    }

    /** Extract subject-progress data without rendering a view. */
    private function subjectProgressData(Request $request): array
    {
        $response = $this->subjectProgress($request);
        return ($response instanceof \Illuminate\Contracts\View\View)
            ? $response->getData()
            : ['departments' => collect(), 'terms' => collect(), 'years' => collect(),
               'department' => null, 'selectedTerm' => null, 'selectedYear' => null,
               'subjectStats' => collect(), 'scopeDeptId' => null,
               'deptId' => null, 'termId' => null, 'yearId' => null, 'passMark' => 50];
    }

    /** Extract dept-progress data without rendering a view. */
    private function deptProgressData(Request $request): array
    {
        $response = $this->deptProgress($request);
        return ($response instanceof \Illuminate\Contracts\View\View)
            ? $response->getData()
            : ['departments' => collect(), 'years' => collect(),
               'department' => null, 'selectedYear' => null,
               'subjectRanking' => null, 'classRanking' => null,
               'termTrends' => null, 'overallStats' => null,
               'scopeDeptId' => null, 'deptId' => null, 'yearId' => null, 'passMark' => 50];
    }

    // ── Subject Entry Status ──────────────────────────────────────────────
    // Monitoring page: who has entered, who hasn't, % complete per subject+class.
    // Coordinator sees their coordinated subjects. HOD sees all dept subjects.

    public function subjectEntryStatus(Request $request)
    {
        $this->authorize('view_entry_status');

        $scope   = $this->getUserScope();
        $context = $this->getUserRoleContext(); // 'admin'|'hod'|'coordinator'|'subject_teacher'|null

        abort_unless($context, 403);

        $isAdmin          = $context === 'admin';
        $isHod            = $context === 'hod';
        $isCoordinator    = $context === 'coordinator';
        $isSubjectTeacher = $context === 'subject_teacher';

        $terms  = Term::with('academicYear')->orderByDesc('id')->get();
        $years  = AcademicYear::orderByDesc('id')->get();
        $yearId = $request->year_id ?? AcademicYear::current()?->id;
        // Default term: the active term for the selected year, else the globally active term
        $termId = $request->term_id
            ?? Term::where('academic_year_id', $yearId)->where('is_active', true)->value('id')
            ?? Term::where('is_active', true)->value('id');
        // Group terms by academic_year_id for the client-side cascade
        $termsByYear = $terms
            ->groupBy('academic_year_id')
            ->map(fn($g) => $g->map(fn($t) => ['id' => $t->id, 'name' => $t->name])->values())
            ->toArray();

        // ── Labels computed in controller — no role logic in the view ───
        $labels = [
            'done'     => $isSubjectTeacher ? 'Entered'         : 'Submitted',
            'pending'  => $isSubjectTeacher ? 'Not Entered Yet' : 'Yet to Submit',
            'overview' => $isAdmin          ? 'School-wide Teacher Overview'
                        : ($isHod           ? 'Department Teacher Overview'
                        :                     'Subject Teacher Overview'),
        ];

        // ── Resolve subjects + teacher-restriction map per role context ─
        $departments  = $isAdmin ? Department::orderBy('name')->get() : collect();
        $filterDeptId = $isAdmin ? ($request->department_id ?: null) : null;
        $teacherPairsMap = null; // only set for subject_teacher
        $currentStaff    = null; // only set for subject_teacher

        if ($isSubjectTeacher) {
            $pairs = $scope['subject_class_pairs'] ?? collect();
            $subjectIds = $pairs->pluck('subject_id')->unique();
            $subjects   = Subject::whereIn('id', $subjectIds)->with('department')->orderBy('name')->get();
            $teacherPairsMap = $pairs->groupBy('subject_id')
                ->map(fn($p) => $p->pluck('class_id')->all());
            $currentStaff = auth()->user()->staffProfile;

        } elseif ($isCoordinator) {
            $subjectIds = collect($scope['coordinator_subject_ids'] ?? []);
            $subjects   = Subject::whereIn('id', $subjectIds)->with('department')->orderBy('name')->get();

        } elseif ($isAdmin) {
            $user = auth()->user();
            // super_admin has no school_id — guard with a notice instead of empty page
            if ($user->hasRole('super_admin') && !$user->school_id) {
                return view('admin.grades.subject-entry-status', array_merge(
                    $this->emptyStatusData(),
                    compact('isAdmin','isHod','isCoordinator','isSubjectTeacher','labels',
                            'departments','filterDeptId','terms','years','termId','yearId')
                ) + ['superAdminNoSchool' => true]);
            }
            $subjectQuery = Subject::with('department')->orderBy('name');
            if ($filterDeptId) $subjectQuery->where('department_id', $filterDeptId);
            $subjects   = $subjectQuery->get();
            $subjectIds = $subjects->pluck('id');

        } else { // HOD
            $subjectIds = Subject::where('department_id', $scope['dept_id'])->pluck('id');
            $subjects   = Subject::whereIn('id', $subjectIds)->with('department')->orderBy('name')->get();
        }

        $schoolId  = current_school()?->id;
        $cacheBase = "entry_status_{$schoolId}_{$termId}_{$yearId}";
        $cacheTtl  = 120; // 2 minutes — short enough to reflect new grade entries promptly

        // ── Batch query 1: grade counts — cached ────────────────────────
        $gradeCounts = collect();
        if ($termId && $yearId && $subjectIds->isNotEmpty()) {
            $gradeKey    = $cacheBase . '_grades_' . md5($subjectIds->implode(','));
            $gradeCounts = Cache::remember($gradeKey, $cacheTtl, fn() =>
                Grade::where('term_id', $termId)
                    ->where('academic_year_id', $yearId)
                    ->whereIn('subject_id', $subjectIds)
                    ->selectRaw('subject_id, class_id, COUNT(*) as cnt, MAX(updated_at) as last_entry')
                    ->groupBy('subject_id', 'class_id')
                    ->get()
                    ->groupBy(fn($r) => $r->subject_id.'_'.$r->class_id)
            );
        }

        // ── Batch query 2: enrolled student counts — cached ─────────────
        $enrolledCounts = collect();
        if ($subjectIds->isNotEmpty()) {
            $enrollKey      = $cacheBase . '_enrolled_' . md5($subjectIds->implode(','));
            $enrolledCounts = Cache::remember($enrollKey, $cacheTtl, fn() =>
                DB::table('student_subjects')
                    ->join('students', 'students.id', '=', 'student_subjects.student_id')
                    ->where('students.is_active', true)
                    ->where('students.school_id', $schoolId)
                    ->whereIn('student_subjects.subject_id', $subjectIds)
                    ->selectRaw('student_subjects.subject_id, students.class_id, COUNT(*) as cnt')
                    ->groupBy('student_subjects.subject_id', 'students.class_id')
                    ->get()
                    ->groupBy(fn($r) => $r->subject_id.'_'.$r->class_id)
            );
        }

        // ── Batch query 3: teacher assignments — cached ─────────────────
        $staffAssignments = collect();
        if (!$isSubjectTeacher && $yearId && $subjectIds->isNotEmpty()) {
            $staffKey         = $cacheBase . '_staff_' . md5($subjectIds->implode(','));
            $staffAssignments = Cache::remember($staffKey, $cacheTtl, fn() =>
                StaffSubject::withoutGlobalScope('school')
                    ->where('academic_year_id', $yearId)
                    ->whereIn('subject_id', $subjectIds)
                    ->with(['staff:id,user_id,staff_number,full_name,phone_number', 'staff.user:id,name'])
                    ->get()
                    ->groupBy(fn($r) => $r->subject_id.'_'.$r->class_id)
            );
        }

        // ── Batch query 4: classes per subject — cached ─────────────────
        $classKey    = "entry_status_classes_{$schoolId}_" . md5($subjectIds->implode(','));
        $activeClasses = Cache::remember($classKey, 300, fn() =>
            SchoolClass::where('is_active', true)
                ->whereHas('classSubjects', fn($q) => $q->whereIn('subject_id', $subjectIds))
                ->with(['classSubjects' => fn($q) => $q->whereIn('subject_id', $subjectIds)])
                ->orderBy('level_number')->orderBy('name')
                ->get()
        );

        $subjectClassMap = [];
        foreach ($activeClasses as $cls) {
            foreach ($cls->classSubjects as $cs) {
                $subjectClassMap[$cs->subject_id][] = $cls;
            }
        }

        // ── Build per-subject data ──────────────────────────────────────
        $subjectData       = [];
        $totalEnrolled     = 0;
        $totalEntered      = 0;

        foreach ($subjects as $subject) {
            $classes = $subjectClassMap[$subject->id] ?? [];

            if ($isSubjectTeacher && $teacherPairsMap) {
                $allowed = $teacherPairsMap[$subject->id] ?? [];
                $classes = array_filter($classes, fn($c) => in_array($c->id, $allowed));
            }

            $subjectEnrolled = 0;
            $subjectEntered  = 0;
            $classRows       = [];
            $teachersDone    = [];
            $teachersPending = [];

            foreach ($classes as $class) {
                $key      = $subject->id.'_'.$class->id;
                $enrolled = (int) ($enrolledCounts->get($key)?->first()?->cnt ?? 0);
                $gradeRow = $gradeCounts->get($key);
                $entered  = $gradeRow ? (int)($gradeRow->first()->cnt ?? 0) : 0;
                $lastEntry = $gradeRow ? $gradeRow->first()->last_entry : null;
                $pending  = max(0, $enrolled - $entered);
                $pct      = $enrolled > 0 ? (int) round($entered / $enrolled * 100) : 0;
                $status   = match(true) {
                    $enrolled > 0 && $entered >= $enrolled => 'complete',
                    $entered > 0                           => 'partial',
                    default                                => 'none',
                };

                $entry = [
                    'subject'    => $subject,
                    'class'      => $class,
                    'enrolled'   => $enrolled,
                    'entered'    => $entered,
                    'pending'    => $pending,
                    'pct'        => $pct,
                    'last_entry' => $lastEntry ? \Carbon\Carbon::parse($lastEntry) : null,
                    'status'     => $status,
                ];

                if ($isSubjectTeacher) {
                    $row = array_merge($entry, ['staff' => $currentStaff]);
                    if ($entered > 0) $teachersDone[] = $row; else $teachersPending[] = $row;
                    $classRows[] = array_merge($entry, ['teachers' => collect()]);
                } else {
                    $teachers = $staffAssignments->get($key, collect());
                    if ($teachers->isEmpty()) {
                        $teachersPending[] = array_merge($entry, ['staff' => null]);
                    } else {
                        foreach ($teachers as $ts) {
                            $row = array_merge($entry, ['staff' => $ts->staff]);
                            if ($entered > 0) $teachersDone[] = $row; else $teachersPending[] = $row;
                        }
                    }
                    $classRows[] = array_merge($entry, ['teachers' => $teachers]);
                }

                $subjectEnrolled += $enrolled;
                $subjectEntered  += $entered;
            }

            $subjectData[] = [
                'subject'          => $subject,
                'classes'          => $classRows,
                'enrolled'         => $subjectEnrolled,
                'entered'          => $subjectEntered,
                'pending'          => $subjectEnrolled - $subjectEntered,
                'pct'              => $subjectEnrolled > 0 ? (int) round($subjectEntered / $subjectEnrolled * 100) : 0,
                'teachers_done'    => $teachersDone,
                'teachers_pending' => $teachersPending,
            ];

            $totalEnrolled += $subjectEnrolled;
            $totalEntered  += $subjectEntered;
        }

        usort($subjectData, fn($a, $b) => $a['pct'] <=> $b['pct']);

        // Overall stats always reflect the full (unfiltered) data set
        $overallStats = [
            'subjects'    => count($subjectData),
            'enrolled'    => $totalEnrolled,
            'entered'     => $totalEntered,
            'pending'     => $totalEnrolled - $totalEntered,
            'pct'         => $totalEnrolled > 0 ? (int) round($totalEntered / $totalEnrolled * 100) : 0,
            'complete'    => count(array_filter($subjectData, fn($s) => $s['pct'] === 100 && $s['enrolled'] > 0)),
            'not_started' => count(array_filter($subjectData, fn($s) => $s['entered'] === 0 && $s['enrolled'] > 0)),
        ];

        // Apply display filter after computing overall stats
        $filterStatus = $request->get('filter');
        if ($filterStatus === 'not_started') {
            $subjectData = array_values(array_filter($subjectData, fn($s) => $s['entered'] === 0 && $s['enrolled'] > 0));
        } elseif ($filterStatus === 'complete') {
            $subjectData = array_values(array_filter($subjectData, fn($s) => $s['pct'] === 100 && $s['enrolled'] > 0));
        }

        // Teacher summary for admin, HOD, and coordinator
        $hodTeacherSummary = ($isHod || $isAdmin || $isCoordinator)
            ? $this->buildTeacherSummary($subjectData)
            : null;

        // Sort teacher summary by request param (default: worst first by pending)
        $sortBy = $request->get('sort', 'pending');
        if ($hodTeacherSummary) {
            usort($hodTeacherSummary, function ($a, $b) use ($sortBy) {
                return match($sortBy) {
                    'name'    => strcmp($a['staff']?->full_name ?? '', $b['staff']?->full_name ?? ''),
                    'entered' => $b['entered'] <=> $a['entered'],
                    'pct'     => ($b['enrolled'] > 0 ? $b['entered'] / $b['enrolled'] : 0)
                              <=> ($a['enrolled'] > 0 ? $a['entered'] / $a['enrolled'] : 0),
                    default   => $b['pending'] <=> $a['pending'],
                };
            });
        }

        $selectedTerm = $termId ? Term::with('academicYear')->find($termId) : null;
        $selectedYear = $yearId ? AcademicYear::find($yearId) : null;

        // CSV export for teacher summary
        if ($request->get('export') === 'csv' && $hodTeacherSummary !== null) {
            return $this->exportTeacherCsv($hodTeacherSummary, $selectedTerm, $selectedYear);
        }

        return view('admin.grades.subject-entry-status', compact(
            'subjectData', 'overallStats', 'hodTeacherSummary', 'labels',
            'departments', 'filterDeptId',
            'terms', 'years', 'termsByYear', 'selectedTerm', 'selectedYear',
            'termId', 'yearId',
            'isAdmin', 'isHod', 'isCoordinator', 'isSubjectTeacher',
            'sortBy', 'filterStatus'
        ));
    }

    public function sendGradeReminder(Request $request, SmsService $sms)
    {
        $this->authorize('send_sms');

        $data = $request->validate([
            'staff_ids'          => 'required|array|min:1',
            'staff_ids.*'        => 'required|integer|exists:staff,id',
            'pending_combos'     => 'nullable|array',
            'pending_combos.*'   => 'array',
            'pending_combos.*.*' => 'string|max:150',
            'term_id'            => 'nullable|integer|exists:terms,id',
            'year_id'            => 'nullable|integer|exists:academic_years,id',
            'message'            => 'nullable|string|max:320',
        ]);

        $term      = isset($data['term_id']) ? Term::find($data['term_id'])         : null;
        $year      = isset($data['year_id']) ? AcademicYear::find($data['year_id']) : null;
        $school    = auth()->user()->school;
        $termLabel = trim(($term?->name ?? '') . ($year ? ' (' . $year->name . ')' : ''));
        $deadline  = $term?->end_date ? $term->end_date->format('d M Y') : null;

        $staffList = Staff::whereIn('id', $data['staff_ids'])
            ->whereNotNull('phone_number')
            ->where('phone_number', '!=', '')
            ->get()
            ->keyBy('id');

        // Default template — from config so it can be changed without a deploy
        $defaultTemplate = "Hi {name}, you have {count} grade entries pending ({subjects}) for {term}. Deadline: {deadline}. Please submit. Thank you — {school}.";
        $template        = !empty($data['message']) ? trim($data['message']) : $defaultTemplate;

        // Validate that any custom message only uses known placeholders
        $validPlaceholders = config('school-erp.sms.grade_reminder_placeholders', []);
        if (!empty($data['message'])) {
            preg_match_all('/\{[a-z_]+\}/', $data['message'], $found);
            $unknown = array_diff($found[0] ?? [], $validPlaceholders);
            if (!empty($unknown)) {
                return back()
                    ->withInput()
                    ->withErrors(['message' => 'Unknown placeholder(s): ' . implode(', ', $unknown) . '. Valid: ' . implode(', ', $validPlaceholders)]);
            }
        }

        $pendingCombos = $data['pending_combos'] ?? [];
        $sent = 0; $failed = 0;
        $skipped = count($data['staff_ids']) - $staffList->count();

        foreach ($data['staff_ids'] as $staffId) {
            $staff = $staffList->get($staffId);
            if (!$staff) continue;

            $firstName   = explode(' ', trim($staff->full_name))[0];
            $combos      = array_values(array_unique(array_filter($pendingCombos[$staffId] ?? [])));
            $count       = count($combos);
            $subjectList = $count > 0
                ? implode(', ', array_slice($combos, 0, 3)) . ($count > 3 ? ' +' . ($count - 3) . ' more' : '')
                : '(see assignments)';

            // Always resolve placeholders — works for both default and custom templates
            $message = str_replace(
                ['{name}', '{count}', '{subjects}', '{deadline}', '{school}', '{term}'],
                [
                    $firstName,
                    $count ?: '?',
                    $subjectList,
                    $deadline      ?? '(check with admin)',
                    $school?->name ?? '',
                    $termLabel,
                ],
                $template
            );

            $sms->send($staff->phone_number, $message, $school) ? $sent++ : $failed++;
        }

        $this->audit->log('grade_reminder.sent', null, null, [
            'recipients' => $sent,
            'term'       => $term?->name,
            'year'       => $year?->name,
        ]);

        $msg = "Reminder sent to {$sent} " . ($sent === 1 ? 'teacher' : 'teachers') . '.';
        if ($skipped > 0) $msg .= " {$skipped} skipped (no phone number).";
        if ($failed > 0)  $msg .= " {$failed} failed to deliver.";

        return back()->with('success', $msg);
    }

    // ── Private helpers ───────────────────────────────────────────────────

    /** Aggregate all teachers from subjectData into a ranked summary. */
    private function buildTeacherSummary(array $subjectData): array
    {
        $map = [];
        foreach ($subjectData as $sd) {
            foreach (array_merge($sd['teachers_done'], $sd['teachers_pending']) as $te) {
                if (!$te['staff']) continue;
                $sid = $te['staff']->id;
                if (!isset($map[$sid])) {
                    $map[$sid] = ['staff'=>$te['staff'],'entered'=>0,'enrolled'=>0,'pending'=>0,'combos'=>[]];
                }
                $map[$sid]['entered']  += $te['entered'];
                $map[$sid]['enrolled'] += $te['enrolled'];
                $map[$sid]['pending']  += $te['pending'];
                $map[$sid]['combos'][]  = $te['subject']->name.' · '.$te['class']->name;
            }
        }
        uasort($map, fn($a, $b) => $b['pending'] <=> $a['pending']);
        return array_values($map);
    }

    private function exportTeacherCsv(array $summary, $term, $year): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $filename = 'entry-status'
            . ($term ? '-' . str_replace(' ', '_', $term->name) : '')
            . ($year ? '-' . str_replace('/', '-', $year->name) : '')
            . '.csv';

        return response()->streamDownload(function () use ($summary) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Teacher', 'Staff No.', 'Assignments', 'Grades Entered', 'Enrolled', 'Pending', '% Done', 'Status']);
            foreach ($summary as $te) {
                $pct    = $te['enrolled'] > 0 ? (int) round($te['entered'] / $te['enrolled'] * 100) : 0;
                $status = $pct === 100 ? 'Complete' : ($pct > 0 ? 'Partial' : 'Not Started');
                fputcsv($out, [
                    $te['staff']?->full_name ?? '',
                    $te['staff']?->staff_number ?? '',
                    implode('; ', array_unique($te['combos'])),
                    $te['entered'],
                    $te['enrolled'],
                    $te['pending'],
                    $pct . '%',
                    $status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** Zero-data structure for cases where no subjects can be shown (e.g. super_admin with no school). */
    private function emptyStatusData(): array
    {
        return [
            'subjectData'       => [],
            'overallStats'      => ['subjects'=>0,'enrolled'=>0,'entered'=>0,'pending'=>0,'pct'=>0,'complete'=>0,'not_started'=>0],
            'hodTeacherSummary' => null,
            'scopeDeptId'       => null,
            'superAdminNoSchool'=> false,
        ];
    }
}
