<?php
namespace App\Http\Controllers\Admin;

use App\Events\GradeSubmitted;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\{StoreGradeRequest, UnlockGradesRequest};
use App\Traits\HasGradeScope;
use App\Models\{AcademicYear, Grade, SchoolClass, Student, Subject, Term};
use App\Services\{AuditService, GradingService};
use App\Exports\GradesImportTemplate;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class GradeController extends Controller
{
    use HasGradeScope;

    public function __construct(
        private GradingService $gradingService,
        private AuditService   $audit,
    ) {}

    // ── INDEX (selector) ─────────────────────────────────────────────────
    public function index()
    {
        $this->authorize('view_grades');

        [
            'class_id'            => $scopeClassId,
            'subject_class_pairs' => $subjectClassPairs,
        ] = $this->getUserScope();

        // Subject teachers see only classes they're assigned to
        if ($subjectClassPairs !== null) {
            $allowedClassIds = $subjectClassPairs->pluck('class_id')->unique()->values()->all();
            $classes = SchoolClass::where('is_active', true)
                ->whereIn('id', $allowedClassIds)
                ->with(['program', 'classSubjects.subject'])
                ->withCount(['students' => fn($q) => $q->where('is_active', true)])
                ->orderBy('level_number')->orderBy('name')->get();
        } else {
            $classes = SchoolClass::where('is_active', true)
                ->when($scopeClassId, fn($q) => $q->where('id', $scopeClassId))
                ->with(['program', 'classSubjects.subject'])
                ->withCount(['students' => fn($q) => $q->where('is_active', true)])
                ->orderBy('level_number')->orderBy('name')->get();
        }

        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $years = AcademicYear::orderByDesc('id')->get();

        // Terms grouped by academic_year_id for the client-side year→term cascade.
        $termsByYear = $terms
            ->groupBy('academic_year_id')
            ->map(fn($g) => $g->map(fn($t) => [
                'id'        => $t->id,
                'name'      => $t->name,
                'is_active' => (bool) $t->is_active,
            ])->values())
            ->toArray();

        // For subject teachers, narrow each class's subject list to only their assignments
        $classSubjectsMap = $classes->mapWithKeys(fn($cls) => [
            $cls->id => $cls->classSubjects
                ->when($subjectClassPairs !== null, fn($col) => $col->filter(
                    fn($cs) => $subjectClassPairs->contains(
                        fn($pair) => (int)$pair->subject_id === (int)$cs->subject_id
                                  && (int)$pair->class_id   === (int)$cls->id
                    )
                ))
                ->map(fn($cs) => ['id' => $cs->subject_id, 'name' => $cs->subject->name, 'type' => $cs->subject_type])
                ->sortBy('name')->values()->toArray(),
        ])->toArray();

        $activeTerm = Term::where('is_active', true)->first();
        $activeYear = AcademicYear::current();
        $gradeStats = null;
        $classData  = [];
        $overallProgress = null;

        // Single aggregation query — replaces all per-class N+1 queries
        $termGrades = collect();
        if ($activeTerm && $activeYear) {
            $termGrades = Grade::where('term_id', $activeTerm->id)
                ->where('academic_year_id', $activeYear->id)
                ->selectRaw('class_id, subject_id,
                    COUNT(*) as entry_count,
                    SUM(CASE WHEN is_locked=1 THEN 1 ELSE 0 END) as locked_count')
                ->groupBy('class_id', 'subject_id')
                ->get()
                ->groupBy('class_id');

            $gradeStats = [
                'total_entries' => $termGrades->flatten(1)->sum('entry_count'),
                'locked'        => $termGrades->flatten(1)->sum('locked_count'),
                'classes_done'  => $termGrades->keys()->count(),
                'avg_score'     => round(
                    Grade::where('term_id', $activeTerm->id)
                        ->where('academic_year_id', $activeYear->id)
                        ->avg('total_score') ?? 0, 1
                ),
            ];
        }

        $totalSubjectsSchool  = 0;
        $gradedSubjectsSchool = 0;

        foreach ($classes as $class) {
            $classGrades = $termGrades->get($class->id, collect());
            $subjectData = [];

            foreach ($class->classSubjects->sortBy(fn($cs) => $cs->subject?->name) as $cs) {
                if (!$cs->subject) continue;
                $row        = $classGrades->firstWhere('subject_id', $cs->subject_id);
                $hasEntries = $row && $row->entry_count > 0;
                $isLocked   = $row && $row->locked_count > 0;

                $subjectData[] = [
                    'subject_id'   => $cs->subject_id,
                    'subject_name' => $cs->subject->name,
                    'subject_type' => $cs->subject_type,
                    'entry_count'  => (int) ($row?->entry_count ?? 0),
                    'has_entries'  => $hasEntries,
                    'is_locked'    => $isLocked,
                ];

                $totalSubjectsSchool++;
                if ($hasEntries) $gradedSubjectsSchool++;
            }

            $total  = count($subjectData);
            $graded = count(array_filter($subjectData, fn($s) => $s['has_entries']));
            $locked = count(array_filter($subjectData, fn($s) => $s['is_locked']));
            $pct    = $total > 0 ? round($graded / $total * 100) : 0;

            $status = match(true) {
                $total === 0       => 'none',
                $locked === $total => 'all_locked',
                $graded === $total => 'complete',
                $graded > 0        => 'partial',
                default            => 'none',
            };

            $classData[$class->id] = [
                'subjects'        => $subjectData,
                'total_subjects'  => $total,
                'graded_subjects' => $graded,
                'locked_subjects' => $locked,
                'student_count'   => $class->students_count,
                'pct'             => $pct,
                'status'          => $status,
            ];
        }

        $overallProgress = $activeTerm ? [
            'total'  => $totalSubjectsSchool,
            'graded' => $gradedSubjectsSchool,
            'pct'    => $totalSubjectsSchool > 0
                ? round($gradedSubjectsSchool / $totalSubjectsSchool * 100)
                : 0,
        ] : null;

        return view('admin.grades.index', compact(
            'classes', 'terms', 'years', 'termsByYear', 'classSubjectsMap',
            'activeTerm', 'activeYear', 'gradeStats', 'classData', 'overallProgress',
            'scopeClassId', 'subjectClassPairs'
        ));
    }

    // ── ENTRY SHEET ───────────────────────────────────────────────────────
    public function entry(Request $request)
    {
        $this->authorize('enter_grades');

        if (!$request->filled('class_id') || !$request->filled('subject_id') || !$request->filled('term_id') || !$request->filled('academic_year_id')) {
            return redirect()->route('admin.grades.index')->with('info', 'Please select a class, subject, term, and academic year.');
        }

        $class        = SchoolClass::with('program')->findOrFail($request->class_id);
        $subject      = Subject::findOrFail($request->subject_id);
        $term         = Term::with('academicYear')->findOrFail($request->term_id);
        $academicYear = AcademicYear::findOrFail($request->academic_year_id);

        // Subject-teacher scope: must be assigned to this subject+class combo
        ['subject_class_pairs' => $subjectClassPairs] = $this->getUserScope();
        if ($subjectClassPairs !== null) {
            $isAssigned = $subjectClassPairs->contains(fn($pair) =>
                (int)$pair->subject_id === $subject->id &&
                (int)$pair->class_id   === $class->id
            );
            if (!$isAssigned) {
                abort(403, 'You are not assigned to teach this subject in this class.');
            }
        }

        $activeYearId     = AcademicYear::current()?->id;
        $isHistoricalYear = (int) $academicYear->id !== (int) $activeYearId;

        $students = $this->gradeSheetStudentsQuery(
            $class->id, $academicYear->id, $activeYearId, $subject->id
        )->orderBy('full_name')->get();

        // Fallback: student_subjects may be incomplete for imported/legacy students.
        // If the subject-filtered query returns nothing, retry WITHOUT the subject filter
        // using the same year-scoping logic (gradeSheetStudentsQuery with no subjectId).
        // This shows all year-valid students so grades can still be entered.
        // A warning banner is shown in the view to prompt fixing the subject assignments.
        $subjectEnrollmentMissing = false;
        if ($students->isEmpty() && !$isHistoricalYear) {
            $allClassStudents = $this->gradeSheetStudentsQuery(
                $class->id, $academicYear->id, $activeYearId
                // no subjectId — skips subject filter but keeps all year-scoping checks
            )->orderBy('full_name')->get();
            if ($allClassStudents->isNotEmpty()) {
                $students = $allClassStudents;
                $subjectEnrollmentMissing = true;
            }
        }

        $existingGrades = Grade::where('class_id', $class->id)
            ->where('subject_id', $subject->id)
            ->where('term_id', $term->id)
            ->where('academic_year_id', $academicYear->id)
            ->get()->keyBy('student_id');

        $isLocked = $existingGrades->contains('is_locked', true);

        // School grading settings — resolved once, used in analytics, view, and JS constants
        $school      = current_school();
        $passMark    = $school?->passMark()   ?? config('school-erp.grading.pass_mark',   50);
        $caWeight    = $school?->caWeight()   ?? config('school-erp.grading.ca_weight',   30);
        $examWeight  = $school?->examWeight() ?? config('school-erp.grading.exam_weight', 70);
        $topTierMin  = $school?->performanceTiers()[0]['min'] ?? 65;

        // Subject analytics
        $analytics = null;
        if ($existingGrades->count() > 0) {
            $scores    = $existingGrades->pluck('total_score');
            $analytics = [
                'count'    => $existingGrades->count(),
                'average'  => round($scores->avg(), 1),
                'highest'  => $scores->max(),
                'lowest'   => $scores->min(),
                'pass_rate'=> round($existingGrades->where('total_score', '>=', $passMark)->count() / $existingGrades->count() * 100, 1),
                'grade_dist'=> $existingGrades->groupBy('grade')->map->count()->sortKeys(),
            ];
        }

        $gradeColors = collect(GradingService::getGradeScale())
            ->mapWithKeys(fn($s) => [$s['grade'] => $this->gradingService->getGradeColor($s['grade'])]);

        // Find the next subject in this class that has no grade entries yet
        $class->load(['classSubjects.subject']);
        $nextSubject = $class->classSubjects
            ->sortBy(fn($cs) => $cs->subject?->name)
            ->first(function ($cs) use ($subject, $term, $academicYear, $class) {
                if ($cs->subject_id === $subject->id) return false;
                return !Grade::where('class_id', $class->id)
                    ->where('subject_id', $cs->subject_id)
                    ->where('term_id', $term->id)
                    ->where('academic_year_id', $academicYear->id)
                    ->exists();
            });
        $nextSubject = $nextSubject?->subject;

        // Build grade scale for JS — uses school settings so browser feedback matches server
        $rawScale      = $school?->gradeScale() ?? config('school-erp.grading.grade_scale');
        $gradeScaleJs  = json_encode(array_map(fn($s) => [
            'min'    => (int)$s['min'],
            'max'    => (int)$s['max'],
            'grade'  => $s['grade'],
            'remark' => $s['label'] ?? $s['remark'] ?? '',
            'color'  => match(true) {
                str_starts_with($s['grade'], 'A')               => 'badge-green',
                str_starts_with($s['grade'], 'B')               => 'badge-green',
                str_starts_with($s['grade'], 'C')               => 'badge-blue',
                in_array($s['grade'], ['D7','E8'])               => 'badge-yellow',
                default                                          => 'badge-red',
            },
        ], $rawScale));

        $components = $school?->assessmentComponents() ?? [];
        $viewData = compact(
            'class','subject','term','academicYear',
            'students','existingGrades','isLocked','analytics','gradeColors','nextSubject',
            'passMark','caWeight','examWeight','topTierMin','gradeScaleJs','components',
            'subjectEnrollmentMissing'
        );

        // AJAX requests receive just the self-contained fragment (no layout).
        // Direct URL access (bookmark, post-save redirect) gets the full layout.
        if ($request->ajax()) {
            return view('admin.grades._entry-fragment', $viewData);
        }

        return view('admin.grades.entry', $viewData);
    }

    // ── SAVE GRADES ───────────────────────────────────────────────────────
    public function store(StoreGradeRequest $request)
    {
        $this->authorize('enter_grades');

        $data = $request->validated();
        $parts = current_school()?->assessmentComponents() ?? [];

        // Security: only save grades for students who actually belong to this
        // class in this academic year. For historical years the subject-enrollment
        // filter is skipped because student_subjects reflects current assignments only.
        $validStudentIds = $this->gradeSheetStudentsQuery(
            $data['class_id'], $data['academic_year_id'], AcademicYear::current()?->id, $data['subject_id']
        )->pluck('id')->flip(); // O(1) lookup set

        $saved = 0;

        foreach ($data['grades'] as $studentId => $scores) {
            if (!$validStudentIds->has($studentId)) continue;

            $isLocked = Grade::where('student_id', $studentId)
                ->where('subject_id', $data['subject_id'])
                ->where('term_id', $data['term_id'])
                ->where('is_locked', true)->exists();
            if ($isLocked) continue;

            $payload = [
                'student_id'       => $studentId,
                'subject_id'       => $data['subject_id'],
                'class_id'         => $data['class_id'],
                'term_id'          => $data['term_id'],
                'academic_year_id' => $data['academic_year_id'],
                'class_score'      => $scores['class_score'] ?? 0,
                'exam_score'       => $scores['exam_score'] ?? 0,
                'subject_remark'   => $scores['remark'] ?? null,
            ];
            if ($parts) {
                $raw = (array) ($scores['components'] ?? []);
                // Nothing typed for this student yet — don't create an empty grade.
                if (!array_filter($raw, fn ($v) => $v !== null && $v !== '')) continue;
                $payload['components'] = $raw;
            }
            $this->gradingService->saveGrade($payload);
            $saved++;
        }

        if ($saved > 0) {
            event(new GradeSubmitted(
                subjectId:      (int) $data['subject_id'],
                classId:        (int) $data['class_id'],
                termId:         (int) $data['term_id'],
                academicYearId: (int) $data['academic_year_id'],
                submittedBy:    auth()->id(),
                count:          $saved,
            ));

            $this->audit->log('grades.saved', null, null, [
                'subject_id'       => $data['subject_id'],
                'class_id'         => $data['class_id'],
                'term_id'          => $data['term_id'],
                'academic_year_id' => $data['academic_year_id'],
                'count'            => $saved,
            ]);
        }

        // AJAX callers (Save & Next in no-reload mode) receive JSON
        if ($request->ajax()) {
            return response()->json([
                'status'   => 'success',
                'saved'    => $saved,
                'redirect' => $request->input('_redirect'),
            ]);
        }

        $redirect = $request->input('_redirect');
        $target   = $redirect ? redirect($redirect) : back();
        return $target->with('success', "{$saved} grade(s) saved successfully.");
    }

    // ── AUTO-SAVE (single row, AJAX) ─────────────────────────────────────
    public function autosave(Request $request)
    {
        $this->authorize('enter_grades');

        $school  = current_school();
        $caMax   = $school?->caWeight()   ?? config('school-erp.grading.ca_weight',   30);
        $examMax = $school?->examWeight() ?? config('school-erp.grading.exam_weight', 70);

        $request->validate([
            'student_id'       => 'required|exists:students,id',
            'class_id'         => 'required|exists:classes,id',
            'subject_id'       => 'required|exists:subjects,id',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'class_score'      => "nullable|numeric|min:0|max:{$caMax}",
            'exam_score'       => "nullable|numeric|min:0|max:{$examMax}",
            'components'       => 'nullable|array',
            'components.*'     => 'nullable|numeric|min:0',
        ]);
        $parts = $school?->assessmentComponents() ?? [];

        // Subject-teacher scope: must be assigned to this subject+class combo
        ['subject_class_pairs' => $subjectClassPairs] = $this->getUserScope();
        if ($subjectClassPairs !== null) {
            $isAssigned = $subjectClassPairs->contains(fn($pair) =>
                (int)$pair->subject_id === (int)$request->subject_id &&
                (int)$pair->class_id   === (int)$request->class_id
            );
            if (!$isAssigned) {
                return response()->json(['status' => 'error', 'message' => 'You are not assigned to teach this subject in this class.'], 403);
            }
        }

        // Security: verify the student belongs to this class/year before saving.
        // Historical years skip the subject-enrollment filter (same reason as entry()).
        $studentBelongs = $this->gradeSheetStudentsQuery(
            (int) $request->class_id,
            (int) $request->academic_year_id,
            AcademicYear::current()?->id,
            (int) $request->subject_id
        )->where('id', $request->student_id)->exists();

        if (!$studentBelongs) {
            return response()->json(['status' => 'error', 'message' => 'Student does not belong to this class.'], 403);
        }

        $isLocked = Grade::where('student_id', $request->student_id)
            ->where('subject_id', $request->subject_id)
            ->where('term_id', $request->term_id)
            ->where('is_locked', true)->exists();

        if ($isLocked) {
            return response()->json(['status' => 'error', 'message' => 'Grade is locked'], 403);
        }

        $isAbsent = $request->boolean('is_absent');
        $remark   = $isAbsent ? 'Absent' : ($request->input('notes') ?? null);

        $payload = [
            'student_id'       => $request->student_id,
            'subject_id'       => $request->subject_id,
            'class_id'         => $request->class_id,
            'term_id'          => $request->term_id,
            'academic_year_id' => $request->academic_year_id,
            'class_score'      => $isAbsent ? 0 : ($request->class_score ?? 0),
            'exam_score'       => $isAbsent ? 0 : ($request->exam_score ?? 0),
            'subject_remark'   => $remark,
        ];
        if ($parts && ($isAbsent || $request->has('components'))) {
            $payload['components'] = $isAbsent ? [] : (array) $request->input('components', []);
        }
        $grade = $this->gradingService->saveGrade($payload);

        return response()->json([
            'status'      => 'success',
            'total_score' => $grade->class_score + $grade->exam_score,
            'grade'       => $grade->grade,
            'remark'      => $grade->remark,
            'is_absent'   => $isAbsent,
            'class_score' => (float) $grade->class_score,
            'exam_score'  => (float) $grade->exam_score,
        ]);
    }

    // ── CLASS RESULTS OVERVIEW ────────────────────────────────────────────
    public function classResults(Request $request)
    {
        $this->authorize('view_class_results');

        ['class_id' => $scopeClassId] = $this->getUserScope();

        // Class teachers only see their own class
        $classes = $scopeClassId
            ? SchoolClass::where('id', $scopeClassId)->get()
            : SchoolClass::where('is_active', true)
                ->orderByRaw("FIELD(level, 'primary', 'jhs', 'shs')")
                ->orderBy('level_number')->orderBy('name')->get();

        // Block access to other classes
        if ($scopeClassId && $request->filled('class_id') && (int) $request->class_id !== $scopeClassId) {
            abort(403, 'You can only view results for your own class.');
        }

        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $years = AcademicYear::orderByDesc('id')->get();

        $bands         = $classes->map(fn($c) => ['key'=>$c->bandKey(),'label'=>$c->bandLabel(),'order'=>$c->bandOrder()])
                            ->unique('key')->sortBy('order')->values();
        $classesByBand = $classes->groupBy(fn($c) => $c->bandKey());
        $bandMap       = $classes->mapWithKeys(fn($c) => [$c->id => $c->bandKey()])->toArray();
        $termsByYear   = $terms->groupBy('academic_year_id')
                            ->map(fn($g) => $g->map(fn($t) => ['id'=>$t->id,'name'=>$t->name])->values())
                            ->toArray();

        if (!$request->filled('class_id') || !$request->filled('term_id') || !$request->filled('academic_year_id')) {
            $class = $term = $academicYear = $summary = null;
            return view('admin.grades.class-results', compact(
                'classes','terms','years','bands','classesByBand','bandMap','termsByYear',
                'class','term','academicYear','summary','scopeClassId'
            ));
        }

        $class        = SchoolClass::with('program')->findOrFail($request->class_id);
        $term         = Term::with('academicYear')->findOrFail($request->term_id);
        $academicYear = AcademicYear::findOrFail($request->academic_year_id);

        $summary = $this->gradingService->getClassSummary($class->id, $term->id, $academicYear->id);

        if (!empty($summary)) {
            $this->gradingService->recalculatePositions($class->id, $term->id, $academicYear->id);
            $summary = $this->gradingService->getClassSummary($class->id, $term->id, $academicYear->id);
        }

        return view('admin.grades.class-results', compact(
            'class','term','academicYear','summary','classes','terms','years',
            'bands','classesByBand','bandMap','termsByYear','scopeClassId'
        ));
    }

    // ── STUDENT TRANSCRIPT ────────────────────────────────────────────────
    public function transcript(Request $request, Student $student)
    {
        $this->authorize('view_grades');

        $years      = AcademicYear::orderByDesc('id')->get();
        $yearId     = $request->academic_year_id;
        $transcript = $this->gradingService->getStudentTranscript($student->id, $yearId ?: null);
        $student->load(['class','school','academicYear']);

        return view('admin.grades.transcript', compact('student','transcript','years','yearId'));
    }

    // ── ANALYTICS DASHBOARD ───────────────────────────────────────────────
    public function analytics(Request $request)
    {
        $this->authorize('view_grade_analytics');
        $request->session()->forget('errors');

        ['class_id' => $scopeClassId, 'dept_id' => $scopeDeptId] = $this->getUserScope();

        $terms   = Term::with('academicYear')->orderByDesc('id')->get();
        $years   = AcademicYear::orderByDesc('id')->get();
        $classes = $scopeClassId
            ? SchoolClass::where('id', $scopeClassId)->get()
            : SchoolClass::where('is_active', true)->orderBy('name')->get();

        $termId   = $request->filled('term_id') ? (int) $request->term_id : null;
        $yearId   = $request->filled('year_id') ? (int) $request->year_id : AcademicYear::current()?->id;
        $schoolId = current_school()->id;

        // HOD: restrict to department subject IDs
        $deptSubjectIds = $scopeDeptId
            ? Subject::where('department_id', $scopeDeptId)->pluck('id')
            : null;

        // Shared base query — term is optional (null = all terms in the selected year)
        $base = fn() => Grade::when($termId, fn($q) => $q->where('term_id', $termId))
            ->where('academic_year_id', $yearId)
            ->where('school_id', $schoolId)
            ->when($scopeClassId,   fn($q) => $q->where('class_id', $scopeClassId))
            ->when($deptSubjectIds, fn($q) => $q->whereIn('subject_id', $deptSubjectIds));

        $gradeDist = $base()
            ->selectRaw('grade, count(*) as count')
            ->groupBy('grade')->orderBy('grade')->pluck('count','grade');

        $topStudents = $base()
            ->selectRaw('student_id, SUM(total_score) as total, AVG(total_score) as average, COUNT(*) as subjects')
            ->groupBy('student_id')->orderByDesc('average')->take(10)
            ->with('student.class')->get();

        $subjectAverages = $base()
            ->selectRaw('subject_id, AVG(total_score) as average, COUNT(*) as students, MAX(total_score) as highest, MIN(total_score) as lowest')
            ->groupBy('subject_id')->orderByDesc('average')->with('subject')->get();

        $classAverages = $base()
            ->selectRaw('class_id, AVG(total_score) as average, COUNT(DISTINCT student_id) as students')
            ->groupBy('class_id')->with('class.program')->orderByDesc('average')->get();

        $selectedTerm = $termId ? Term::find($termId) : null;
        $selectedYear = $yearId ? AcademicYear::find($yearId) : null;

        return view('admin.grades.analytics', compact(
            'terms','years','classes','termId','yearId',
            'gradeDist','topStudents','subjectAverages','classAverages',
            'selectedTerm','selectedYear','scopeClassId','scopeDeptId'
        ));
    }

    // ── IMPORT ────────────────────────────────────────────────────────────
    public function import(Request $request)
    {
        $this->authorize('import_grades');

        $request->validate([
            'excel_file'       => 'required|file|mimes:xlsx,xls|max:10240',
            'class_id'         => 'required|exists:classes,id',
            'subject_id'       => 'required|exists:subjects,id',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        $sheets   = Excel::toArray(new \App\Imports\GradesImport(), $request->file('excel_file'));
        $dataRows = array_slice($sheets[0] ?? [], 4); // skip 4 header rows (banner, info, spacer, col-headers)

        // ── 1. Verify hidden metadata sheet ──────────────────────────────────
        $metaRows = $sheets[1] ?? [];
        if (empty($metaRows)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This file is not a valid grade template. Please download a fresh template.',
            ], 422);
        }

        $meta = [];
        foreach ($metaRows as $row) {
            if (!empty($row[0])) $meta[(string)$row[0]] = $row[1];
        }

        // ID match check
        $idMismatch =
            ((int)($meta['class_id']         ?? 0) !== (int)$request->class_id)        ||
            ((int)($meta['subject_id']        ?? 0) !== (int)$request->subject_id)       ||
            ((int)($meta['term_id']           ?? 0) !== (int)$request->term_id)          ||
            ((int)($meta['academic_year_id']  ?? 0) !== (int)$request->academic_year_id);

        if ($idMismatch) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This template was downloaded for a different class, subject, term, or academic year. Please download a fresh template for this grade sheet.',
            ], 422);
        }

        // ── 2. HMAC signature verification ───────────────────────────────────
        $expectedSignature = hash_hmac(
            'sha256',
            implode('|', [$request->class_id, $request->subject_id, $request->term_id, $request->academic_year_id]),
            (string) config('app.key')
        );
        $fileSignature = (string)($meta['signature'] ?? '');

        if (!hash_equals($expectedSignature, $fileSignature)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This template has been tampered with and cannot be imported. Please download a fresh template.',
            ], 422);
        }

        // ── 3. Student index cross-validation ────────────────────────────────
        $fileIndexNumbers = collect($dataRows)
            ->map(fn($row) => trim((string)($row[1] ?? '')))
            ->filter()
            ->values();

        if ($fileIndexNumbers->isNotEmpty()) {
            $enrolledIndexNumbers = $this->gradeSheetStudentsQuery(
                (int) $request->class_id,
                (int) $request->academic_year_id,
                AcademicYear::current()?->id,
                (int) $request->subject_id
            )->pluck('index_number')->map(fn($n) => trim($n));

            $foreignIndexes = $fileIndexNumbers->diff($enrolledIndexNumbers);

            if ($foreignIndexes->isNotEmpty()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'This file contains students not enrolled in the selected class/subject: '
                        . $foreignIndexes->implode(', ')
                        . '. Please download a fresh template.',
                ], 422);
            }
        }

        $result = $this->gradingService->importGrades(
            $dataRows,
            $request->class_id, $request->subject_id,
            $request->term_id,  $request->academic_year_id
        );

        return response()->json(['status' => 'success', 'data' => $result]);
    }

    // ── LOCK / UNLOCK ─────────────────────────────────────────────────────
    public function lock(Request $request)
    {
        $this->authorize('lock_grades');

        $termId = $request->term_id;
        $yearId = $request->academic_year_id;
        $total  = 0;

        // Bulk mode: JS sends selections as JSON string [{"class_id":X,"subject_id":Y},...]
        if ($request->filled('selections_json') && $request->_bulk) {
            $request->validate([
                'term_id'          => 'required|exists:terms,id',
                'academic_year_id' => 'required|exists:academic_years,id',
                'selections_json'  => 'required|string',
            ]);

            $pairs = json_decode($request->selections_json, true) ?? [];

            abort_if(empty($pairs), 422, 'No subjects selected.');

            // Group by class_id → [class_id => [subject_id, ...]]
            $groups = collect($pairs)
                ->groupBy('class_id')
                ->map(fn($g) => $g->pluck('subject_id')->map('intval')->all());

            foreach ($groups as $classId => $subjectIds) {
                $total += $this->gradingService->lockGrades((int)$classId, (int)$termId, (int)$yearId, $subjectIds);
            }
        } else {
            // Single-class mode (per-row button or Lock All)
            $request->validate([
                'class_id'         => 'required|exists:classes,id',
                'term_id'          => 'required|exists:terms,id',
                'academic_year_id' => 'required|exists:academic_years,id',
                'subject_ids'      => 'nullable|array',
                'subject_ids.*'    => 'integer|exists:subjects,id',
            ]);
            $subjectIds = $request->filled('subject_ids') ? array_map('intval', $request->subject_ids) : null;
            $total = $this->gradingService->lockGrades(
                (int)$request->class_id, (int)$termId, (int)$yearId, $subjectIds
            );
        }

        return back()->with('success', "{$total} grade(s) locked. Positions and analytics recalculated.");
    }

    public function unlock(UnlockGradesRequest $request)
    {
        $this->authorize('unlock_grades');

        $data   = $request->validated();
        $termId = (int)$data['term_id'];
        $yearId = (int)$data['academic_year_id'];
        $just   = $data['justification'];
        $total  = 0;

        // Bulk mode: JS sends selections as JSON string
        if ($request->filled('selections_json') && $request->_bulk) {
            $pairs = json_decode($request->selections_json, true) ?? [];

            $groups = collect($pairs)
                ->groupBy('class_id')
                ->map(fn($g) => $g->pluck('subject_id')->map('intval')->all());

            foreach ($groups as $classId => $subjectIds) {
                $total += $this->gradingService->unlockGrades((int)$classId, $termId, $yearId, $just, $subjectIds);
            }
        } else {
            $subjectIds = $request->filled('subject_ids') ? array_map('intval', $request->subject_ids) : null;
            $total = $this->gradingService->unlockGrades(
                (int)$data['class_id'], $termId, $yearId, $just, $subjectIds
            );
        }

        return back()->with('success', "{$total} grade(s) unlocked.");
    }

    // ── RECALCULATE POSITIONS ─────────────────────────────────────────────
    public function recalculate(Request $request)
    {
        $this->authorize('lock_grades');

        $request->validate([
            'class_id'         => 'required|exists:classes,id',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        // Component mode: rebuild CA / exam from the stored parts first, so a
        // change to the weights in settings reaches marks already entered.
        $rebuilt = $this->gradingService->rebuildFromComponents(
            (int) $request->class_id, (int) $request->term_id, (int) $request->academic_year_id
        );

        $this->gradingService->recalculatePositions(
            $request->class_id, $request->term_id, $request->academic_year_id
        );

        // Recalc subject analytics
        $subjects = Grade::where('class_id', $request->class_id)
            ->where('term_id', $request->term_id)
            ->where('academic_year_id', $request->academic_year_id)
            ->distinct()->pluck('subject_id');

        foreach ($subjects as $sid) {
            $this->gradingService->recalculateSubjectAnalytics(
                $request->class_id, $sid, $request->term_id, $request->academic_year_id
            );
        }

        return back()->with('success', 'Positions and analytics recalculated successfully.'
            . ($rebuilt ? " {$rebuilt} score(s) were worked out again from their parts." : ''));
    }

    // ── TRANSCRIPT SEARCH ────────────────────────────────────────────────
    public function transcriptSearch(Request $request)
    {
        $this->authorize('view_grades');

        $query    = $request->input('q', '');
        $yearId   = $request->input('year_id');
        $students = collect();

        if (mb_strlen(trim($query)) >= 2) {
            $students = Student::where('is_active', true)
                ->where('admission_status', 'admitted')
                ->where(function ($q) use ($query) {
                    $q->where('full_name',    'like', "%{$query}%")
                      ->orWhere('index_number', 'like', "%{$query}%");
                })
                ->with(['class', 'program'])
                ->orderBy('full_name')
                ->limit(30)
                ->get();
        }

        // JSON branch for live AJAX search
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($students->map(fn($s) => [
                'id'           => $s->id,
                'full_name'    => $s->full_name,
                'index_number' => $s->index_number,
                'class_name'   => $s->class?->name,
                'program_name' => $s->program?->name,
                'url'          => route('admin.grades.transcript', $s)
                    . ($yearId ? '?academic_year_id='.$yearId : ''),
                'initial'      => strtoupper(substr($s->full_name, 0, 1)),
            ]));
        }

        $years = AcademicYear::orderByDesc('id')->get();

        return view('admin.grades.transcript-search', compact('students', 'query', 'years', 'yearId'));
    }

    // ── LOCK OVERVIEW ─────────────────────────────────────────────────────
    public function lockOverview(Request $request)
    {
        $this->authorize('lock_grades');

        ['class_id' => $scopeClassId] = $this->getUserScope();

        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $years = AcademicYear::orderByDesc('id')->get();

        $termId = $request->term_id ?? Term::where('is_active', true)->value('id');
        $yearId = $request->year_id ?? AcademicYear::current()?->id;

        $gradeData = collect();
        if ($termId && $yearId) {
            $query = Grade::where('term_id', $termId)
                ->where('academic_year_id', $yearId)
                ->selectRaw('class_id, subject_id,
                    COUNT(*)                                              as total,
                    SUM(CASE WHEN is_locked = 1 THEN 1 ELSE 0 END)       as locked_count,
                    MAX(locked_at)                                         as last_locked')
                ->groupBy('class_id', 'subject_id')
                ->with(['class', 'subject']);

            if ($scopeClassId) {
                $query->where('class_id', $scopeClassId);
            }

            $gradeData = $query->get()->groupBy('class_id');
        }

        $selectedTerm = $termId ? Term::find($termId) : null;
        $selectedYear = $yearId ? AcademicYear::find($yearId) : null;

        return view('admin.grades.lock-overview', compact(
            'terms', 'years', 'termId', 'yearId',
            'gradeData', 'selectedTerm', 'selectedYear', 'scopeClassId'
        ));
    }

    // ── GRADE IMPORT TEMPLATE ─────────────────────────────────────────────
    public function downloadTemplate(Request $request)
    {
        $this->authorize('enter_grades');

        $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'term_id'          => 'required|exists:terms,id',
            'class_id'         => 'required|exists:classes,id',
            'subject_id'       => 'required|exists:subjects,id',
        ]);

        $class        = SchoolClass::findOrFail($request->class_id);
        $subject      = Subject::findOrFail($request->subject_id);
        $term         = Term::findOrFail($request->term_id);
        $academicYear = AcademicYear::findOrFail($request->academic_year_id);
        $school       = current_school();

        $students = $this->gradeSheetStudentsQuery(
            $class->id, $academicYear->id, AcademicYear::current()?->id, $subject->id
        )->orderBy('full_name')->get(['id', 'full_name', 'index_number']);

        $rows = $students->map(fn($s) => [$s->index_number, $s->full_name])->toArray();

        $filename = 'grades_' . ($subject->code ?? 'subject') . '_' . now()->format('Ymd') . '.xlsx';

        return Excel::download(
            new GradesImportTemplate(
                $rows,
                (int) $request->class_id,
                (int) $request->subject_id,
                (int) $request->term_id,
                (int) $request->academic_year_id,
                $school?->name ?? '',
                $academicYear->name,
                $term->name,
                $class->name,
                $subject->name,
                $school?->caWeight() ?? 30,
                $school?->examWeight() ?? 70,
                $school?->assessmentComponents() ?? [],
            ),
            $filename
        );
    }

    // ── EXPORT CLASS RESULTS ──────────────────────────────────────────────
    public function exportClass(Request $request)
    {
        $this->authorize('export_grades');

        $request->validate([
            'class_id'         => 'required|exists:classes,id',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        return Excel::download(
            new \App\Exports\ClassResultsExport(
                $request->class_id, $request->term_id, $request->academic_year_id
            ),
            'class-results-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    // ── PRIVATE HELPERS ───────────────────────────────────────────────────

    /**
     * Build the student query for any grade sheet action (entry, store, autosave, import, template).
     *
     * Membership is resolved from THREE sources so no student ever disappears from a grade sheet:
     *
     *   1. Current class_id + is_active  — students sitting in the class right now (new intake)
     *   2. student_enrolments record     — students who were recorded in this class this year
     *                                      via promotion or sync (most reliable for historical)
     *   3. Existing grade record         — students who were graded for this class/year,
     *                                      regardless of current class_id or enrolment records
     *                                      (covers imported data, mid-year promotions, legacy entries)
     *
     * Subject filtering:
     *   - Current year: additionally filter by student_subjects enrollment OR existing grade for the
     *     subject. student_subjects may be incomplete for imported/legacy students, so the grades
     *     fallback ensures those students still appear if they have been graded before.
     *   - Historical year: skip subject filter entirely — student_subjects only reflects current
     *     assignments; filtering by it for past years excludes legitimately enrolled students
     *     whose subject list was updated during later promotions.
     */
    private function gradeSheetStudentsQuery(
        int $classId,
        int $academicYearId,
        ?int $activeYearId,
        ?int $subjectId = null
    ): \Illuminate\Database\Eloquent\Builder {
        $isHistorical = (int) $academicYearId !== (int) $activeYearId;
        $schoolId     = current_school()?->id ?? auth()->user()?->school_id;

        // ── Build membership query ───────────────────────────────────────────────
        //
        // students.academic_year_id is set on admission and updated on each promotion.
        // However it may be stale when the school has not run year-end promotion yet —
        // students stay in the class with last year's academic_year_id.
        //
        // Strategy:
        //   • If the class already has students tagged with the selected year
        //     (academic_year_id = selected), the year has been rolled over — show ONLY
        //     those students (plus any promoted-away students still visible via enrolments
        //     or grades). This prevents old-year students from leaking into new-year sheets.
        //
        //   • If NO students in the class are tagged with the selected year yet, the year
        //     has not been rolled over — fall back to all active students in the class so
        //     grade entry is not blocked.
        //
        //   For historical (non-active) years, always use enrolments + grades only.
        // ─────────────────────────────────────────────────────────────────────────

        if (!$isHistorical) {
            // Check 1: are there any students in this class tagged with the selected year?
            $yearRolledOver = Student::where('school_id', $schoolId)
                ->where('class_id', $classId)
                ->where('academic_year_id', $academicYearId)
                ->where('is_active', true)
                ->exists();

            // Check 2: do enrolment records or grade records already exist for this
            // class + year? If so, those promoted-away students must be shown even
            // though they are no longer sitting in the class. This prevents the
            // fallback from returning the NEW intake that replaced them.
            $hasHistoricalRecords = !$yearRolledOver && (
                \DB::table('student_enrolments')
                    ->where('class_id', $classId)
                    ->where('academic_year_id', $academicYearId)
                    ->exists()
                || \DB::table('grades')
                    ->where('class_id', $classId)
                    ->where('academic_year_id', $academicYearId)
                    ->exists()
            );

            // Check 3: do the active students in this class belong to a LATER academic year?
            // Year names are in "YYYY/YYYY" format and sort correctly as strings.
            // If "2025/2026" students are sitting in the class and we are accessing "2024/2025",
            // those students must NOT be shown — they are a newer intake, not stale records.
            // The fallback (all-class) is only safe when current students are from the same
            // or an earlier year (i.e., the year has simply not been rolled over yet).
            $newerYearStudentsInClass = !$yearRolledOver && !$hasHistoricalRecords
                && \DB::table('students')
                    ->join('academic_years', 'students.academic_year_id', '=', 'academic_years.id')
                    ->where('students.school_id', $schoolId)
                    ->where('students.class_id', $classId)
                    ->where('students.is_active', 1)
                    ->whereNotNull('students.academic_year_id')
                    ->where('students.academic_year_id', '!=', $academicYearId)
                    ->whereRaw(
                        'academic_years.name > (SELECT name FROM academic_years WHERE id = ?)',
                        [$academicYearId]
                    )
                    ->exists();

            $query = Student::query()
                ->where('school_id', $schoolId)
                ->where(function ($q) use ($classId, $academicYearId, $yearRolledOver, $hasHistoricalRecords, $newerYearStudentsInClass) {
                    if ($yearRolledOver) {
                        // Year has been rolled over — show only students tagged with this year
                        $q->where(fn($a) => $a
                            ->where('class_id', $classId)
                            ->where('academic_year_id', $academicYearId)
                            ->where('is_active', true)
                        );
                    } elseif ($hasHistoricalRecords || $newerYearStudentsInClass) {
                        // Either grades/enrolments exist for a past period (promoted-away students),
                        // or the class is now occupied by a newer intake — do NOT use the all-class
                        // fallback. Only enrolments/grades for the selected year are valid sources.
                        $q->whereRaw('1 = 0'); // no-op; orWhereHas clauses below become the leads
                    } else {
                        // No year-tagged students, no records, no newer intake present.
                        // Year not rolled over yet — show all active students so entry is not blocked.
                        $q->where(fn($a) => $a
                            ->where('class_id', $classId)
                            ->where('is_active', true)
                        );
                    }
                    // Always include promoted-away students who have explicit records for this year
                    $q->orWhereHas('enrolments', fn($e) => $e
                        ->where('class_id', $classId)
                        ->where('academic_year_id', $academicYearId)
                    );
                    $q->orWhereHas('grades', fn($g) => $g
                        ->where('class_id', $classId)
                        ->where('academic_year_id', $academicYearId)
                    );
                });

            // Subject filter for active year
            if ($subjectId) {
                $query->where(fn($or) => $or
                    ->whereHas('subjects', fn($s) => $s->where('subjects.id', $subjectId))
                    ->orWhereHas('grades', fn($g) => $g
                        ->where('class_id', $classId)
                        ->where('academic_year_id', $academicYearId)
                        ->where('subject_id', $subjectId)
                    )
                );
            }
        } else {
            // Historical year — only records explicitly tied to this class + year
            $query = Student::query()
                ->where('school_id', $schoolId)
                ->where(fn($q) => $q
                    ->whereHas('enrolments', fn($e) => $e
                        ->where('class_id', $classId)
                        ->where('academic_year_id', $academicYearId)
                    )
                    ->orWhereHas('grades', fn($g) => $g
                        ->where('class_id', $classId)
                        ->where('academic_year_id', $academicYearId)
                    )
                );
        }

        return $query;
    }
}
