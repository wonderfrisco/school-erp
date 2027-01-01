<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Program;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Stream;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Services\AlumniService;
use App\Services\AuditService;
use App\Services\EnrolmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class AcademicController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private EnrolmentService $enrolment,
        private AlumniService $alumni,
    ) {}

    // ─── Academic Years ───────────────────────────────────────────────────

    public function years()
    {
        $this->authorize('manage_academic_years');
        $years = AcademicYear::with(['terms' => fn($q) => $q->orderBy('name')])
            ->orderByDesc('id')->get();

        $termIds     = $years->flatMap(fn($y) => $y->terms->pluck('id'));
        $gradeCounts = $termIds->isNotEmpty()
            ? DB::table('grades')
                ->whereIn('term_id', $termIds)
                ->groupBy('term_id')
                ->selectRaw('term_id, COUNT(*) as cnt')
                ->pluck('cnt', 'term_id')
            : collect();

        return view('admin.academic.years', compact('years', 'gradeCounts'));
    }

    public function updateYear(Request $request, AcademicYear $year)
    {
        $this->authorize('manage_academic_years');
        $data = $request->validate([
            'name'       => [
                'required', 'string', 'max:20',
                \Illuminate\Validation\Rule::unique('academic_years')
                    ->where('school_id', $year->school_id)
                    ->ignore($year->id),
            ],
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after:start_date',
        ], [
            'name.unique' => 'Another academic year named ":input" already exists for your school. Each academic year must have a unique name.',
        ]);
        $year->update($data);
        $this->audit->log('academic_year.updated', $year);
        return back()->with('success', "Academic year {$year->name} updated.");
    }

    public function destroyYear(AcademicYear $year)
    {
        $this->authorize('manage_academic_years');
        if ($year->terms()->count() > 0) {
            return back()->withErrors(['delete' => "Cannot delete {$year->name} — remove all terms first."]);
        }
        $name = $year->name;
        $year->delete();
        $this->audit->log('academic_year.deleted', null, null, ['name' => $name]);
        return back()->with('success', "Academic year {$name} deleted.");
    }

    public function updateTerm(Request $request, Term $term)
    {
        $this->authorize('manage_terms');
        $data = $request->validate([
            'start_date'     => 'required|date',
            'end_date'       => 'required|date|after:start_date',
            'reopening_date' => 'nullable|date|after:end_date',
        ]);
        $term->update($data);
        $this->audit->log('term.updated', $term);
        return back()->with('success', "{$term->name} updated.");
    }

    public function destroyTerm(Term $term)
    {
        $this->authorize('manage_terms');
        $gradeCount = DB::table('grades')->where('term_id', $term->id)->count();
        if ($gradeCount > 0) {
            return back()->withErrors(['delete' => "Cannot delete {$term->name} — {$gradeCount} grade record(s) exist for this term."]);
        }
        $termName = $term->name;
        $term->delete();
        $this->audit->log('term.deleted', null, null, ['name' => $termName]);
        return back()->with('success', "{$termName} deleted.");
    }

    public function storeYear(Request $request)
    {
        $this->authorize('manage_academic_years');
        $schoolId = auth()->user()->school_id;
        $data = $request->validate([
            'name'       => [
                'required', 'string', 'max:20',
                \Illuminate\Validation\Rule::unique('academic_years')->where('school_id', $schoolId),
            ],
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after:start_date',
        ], [
            'name.unique' => 'An academic year named ":input" already exists for your school. Each academic year must have a unique name.',
        ]);
        $data['school_id'] = $schoolId;
        $year = AcademicYear::create($data);
        $this->audit->log('academic_year.created', $year);
        return back()->with('success', "Academic year {$year->name} created.");
    }

    public function activateYear(AcademicYear $year)
    {
        $this->authorize('manage_academic_years');
        $year->activate();
        $this->audit->log('academic_year.activated', $year);
        return back()->with('success', "{$year->name} is now the active academic year.");
    }

    public function storeTerm(Request $request, AcademicYear $year)
    {
        $this->authorize('manage_terms');
        $data = $request->validate([
            'name'           => 'required|in:Term 1,Term 2,Term 3',
            'start_date'     => 'required|date',
            'end_date'       => 'required|date|after:start_date',
            'reopening_date' => 'nullable|date|after:end_date',
        ]);
        $term = Term::create(array_merge($data, ['academic_year_id' => $year->id]));
        $this->audit->log('term.created', $term);
        return back()->with('success', "{$term->name} created.");
    }

    public function activateTerm(Term $term)
    {
        $this->authorize('manage_terms');
        $schoolId = auth()->user()->school_id;
        DB::transaction(function () use ($term, $schoolId) {
            Term::whereHas('academicYear', fn($q) => $q->where('school_id', $schoolId))
                ->update(['is_active' => false]);
            $term->update(['is_active' => true]);
        });
        $this->audit->log('term.activated', $term);
        return back()->with('success', "{$term->name} is now active.");
    }

    // ─── Classes & Streams ────────────────────────────────────────────────

    public function classes(Request $request)
    {
        $this->authorize('manage_classes');
        $activeYearId = AcademicYear::current()?->id;

        // year_id in URL → user selected a specific year; empty string → All Years; absent → active year
        $yearFilter = $request->has('year_id')
            ? ($request->integer('year_id') ?: null)
            : $activeYearId;

        $academicYears = AcademicYear::orderByDesc('start_date')->get(['id', 'name', 'is_active']);

        // Student counts are scoped to the selected year so capacity/over-capacity
        // reflects the chosen cohort, not all-time enrolment.
        $classes = SchoolClass::query()->accessibleBy(auth()->user())
            ->withCount(['students as students_count' => fn($q) => $q
                ->where('is_active', true)
                ->when($yearFilter, fn($q) => $q->where('academic_year_id', $yearFilter))
            ])
            ->with(['streams', 'program', 'classSubjects' => fn($q) => $q->with('subject')])
            ->orderByRaw("FIELD(level, 'primary', 'jhs', 'shs')")
            ->orderBy('level_number')
            ->orderBy('name')
            ->get();

        $programs = \App\Models\Program::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $subjects = \App\Models\Subject::where('is_active', true)->orderBy('type')->orderBy('name')->get();

        $stats = [
            'total_classes'  => $classes->count(),
            'total_students' => $classes->sum('students_count'),
            'total_capacity' => $classes->sum('capacity'),
            'incomplete'     => $classes->filter(fn($c) => $c->classSubjects->isEmpty())->count(),
        ];

        return view('admin.academic.classes', compact(
            'classes', 'programs', 'subjects', 'stats',
            'academicYears', 'yearFilter', 'activeYearId'
        ));
    }

    /** Abort 403 if the current user may not access this class. */
    private function guardClass(SchoolClass $class): void
    {
        abort_unless($class->accessibleBy(auth()->user()), 403,
            'You are not authorised to access this class.');
    }

    /**
     * Class roster detail page — lists students in a class with year/gender/
     * boarding/search filters. Readable by any view_students role;
     * a class teacher is scoped to their own class via guardClass().
     */
    public function showClass(SchoolClass $class, Request $request)
    {
        $this->authorize('view_students');
        $this->guardClass($class);

        $activeYearId = AcademicYear::current()?->id;
        $yearFilter   = $request->has('year_id')
            ? ($request->integer('year_id') ?: null)
            : $activeYearId;

        $students = Student::where('class_id', $class->id)
            ->where('is_active', true)
            ->when($yearFilter,                         fn($q) => $q->where('academic_year_id', $yearFilter))
            ->when($request->filled('gender'),          fn($q) => $q->where('gender_id', \App\Models\Gender::idFrom($request->gender)))
            ->when($request->filled('boarding_status'), fn($q) => $q->where('status', $request->boarding_status))
            ->when($request->filled('search'),          fn($q) => $q->where(fn($sq) =>
                $sq->where('full_name', 'like', '%' . $request->search . '%')
                   ->orWhere('index_number', 'like', '%' . $request->search . '%')
            ))
            ->orderBy('full_name')
            ->paginate(config('school-erp.pagination.default', 20))
            ->appends([
                'year_id'         => $yearFilter ?? '',
                'gender'          => $request->input('gender', ''),
                'boarding_status' => $request->input('boarding_status', ''),
                'search'          => $request->input('search', ''),
            ]);

        $filteredCount = $students->total();

        $academicYears = AcademicYear::where('school_id', $class->school_id)
                             ->orderByDesc('start_date')->get(['id', 'name', 'is_active']);
        // Load subjects grouped by type for the subjects card
        $class->loadMissing(['classSubjects' => fn($q) => $q->with('subject')->orderBy('sort_order')]);

        // `program` is a string column on classes; resolve the FK name as a fallback.
        $programName   = $class->getAttributes()['program'] ?: \App\Models\Program::find($class->program_id)?->name;

        return view('admin.academic.class-show', compact(
            'class', 'students', 'academicYears',
            'yearFilter', 'activeYearId', 'filteredCount', 'programName'
        ));
    }

    /** Move a student to a different stream within the same class. */
    public function reassignStream(Request $request, SchoolClass $class): \Illuminate\Http\RedirectResponse
    {
        $this->authorize('manage_classes');
        $this->guardClass($class);

        $request->validate([
            'student_id' => 'required|exists:students,id',
            'stream_id'  => 'nullable|exists:streams,id',
        ]);

        $student = Student::where('class_id', $class->id)->findOrFail($request->student_id);

        // A chosen stream must belong to this class.
        if ($request->filled('stream_id')) {
            Stream::where('class_id', $class->id)->findOrFail($request->integer('stream_id'));
        }

        $student->update(['stream_id' => $request->integer('stream_id') ?: null]);
        $this->audit->log('student.stream_reassigned', $student, null, [
            'class'     => $class->name,
            'stream_id' => $request->integer('stream_id') ?: null,
        ]);

        return back()->with('success', "{$student->full_name}'s stream updated.");
    }

    /** Download the (filtered) class roster as Excel or PDF. */
    public function downloadClassList(SchoolClass $class, Request $request, string $format = 'excel')
    {
        $this->authorize('view_students');
        $this->guardClass($class);

        $activeYearId = AcademicYear::current()?->id;
        $yearFilter   = $request->has('year_id')
            ? ($request->integer('year_id') ?: null)
            : $activeYearId;

        $students = Student::where('class_id', $class->id)
            ->where('is_active', true)
            ->when($yearFilter,                         fn($q) => $q->where('academic_year_id', $yearFilter))
            ->when($request->filled('gender'),          fn($q) => $q->where('gender_id', \App\Models\Gender::idFrom($request->gender)))
            ->when($request->filled('boarding_status'), fn($q) => $q->where('status', $request->boarding_status))
            ->when($request->filled('search'),          fn($q) => $q->where(fn($sq) =>
                $sq->where('full_name', 'like', '%' . $request->search . '%')
                   ->orWhere('index_number', 'like', '%' . $request->search . '%')
            ))
            ->with(['guardians'])
            ->orderBy('full_name')
            ->get();

        $slug   = str_replace([' ', '/'], '_', strtolower($class->name));
        $school = $class->school ?? current_school();

        if ($format === 'pdf') {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
                'admin.academic.class-list-pdf',
                compact('class', 'students', 'school')
            )->setPaper('A4', 'portrait');
            return $pdf->download("class_{$slug}_list.pdf");
        }

        return Excel::download(
            new \App\Exports\ClassStudentsExport($students, $class, $school?->name ?? ''),
            "class_{$slug}.xlsx"
        );
    }

    public function storeClass(Request $request)
    {
        $this->authorize('manage_classes');
        $schoolId = auth()->user()->school_id;
        $data = $request->validate([
            'name'         => ['required','string','max:50',
                               \Illuminate\Validation\Rule::unique('classes')->where('school_id', $schoolId)],
            'level'        => 'required|in:primary,jhs,shs',
            'level_number' => 'required|integer|min:1|max:6',
            'capacity'     => 'nullable|integer|min:1|max:200',
            'program_id'   => 'nullable|exists:programs,id',
        ], ['name.unique' => 'A class with this name already exists.']);
        $data['school_id'] = $schoolId;
        $class = SchoolClass::create($data);

        // Attach subjects from form
        $this->syncClassSubjects($class, $request);

        $this->audit->log('class.created', $class);
        return back()->with('success', "Class {$class->name} created successfully.");
    }

    public function updateClass(\Illuminate\Http\Request $request, SchoolClass $class)
    {
        $this->authorize('manage_classes');
        $this->guardClass($class);

        $data = $request->validate([
            'name'         => ['required','string','max:50',
                               \Illuminate\Validation\Rule::unique('classes')->where('school_id', $class->school_id)->ignore($class->id)],
            'level'        => 'required|in:primary,jhs,shs',
            'level_number' => 'required|integer|min:1|max:6',
            'capacity'     => 'nullable|integer|min:1|max:500',
            'program_id'   => 'nullable|exists:programs,id',
            'is_active'    => 'boolean',
        ], ['name.unique' => 'A class with this name already exists.']);

        $data['is_active'] = $request->boolean('is_active', true);
        $class->update($data);
        $this->audit->log('class.updated', $class);

        return back()->with('success', "Class updated.");
    }

    public function destroyClass(SchoolClass $class)
    {
        $this->authorize('manage_classes');
        $this->guardClass($class);

        if ($class->students()->count() > 0) {
            return back()->withErrors(['delete' => 'Cannot delete this class — students are assigned to it.']);
        }

        $class->delete();
        $this->audit->log('class.deleted', null, null, ['name' => $class->name]);
        return back()->with('success', 'Class deleted.');
    }

    public function updateClassSubjects(\Illuminate\Http\Request $request, SchoolClass $class)
    {
        $this->authorize('manage_classes');
        $this->guardClass($class);
        $this->syncClassSubjects($class, $request);
        return back()->with('success', "Subjects updated for {$class->name}.");
    }

    private function syncClassSubjects(SchoolClass $class, \Illuminate\Http\Request $request): void
    {
        $subjects   = $request->input('subjects', []);       // [subject_id => type]
        $groups     = $request->input('subject_group', []);  // [subject_id => group_name]
        $orders     = $request->input('subject_order', []);  // [subject_id => sort_order]

        // Delete existing
        \App\Models\ClassSubject::where('class_id', $class->id)->delete();

        foreach ($subjects as $subjectId => $type) {
            if (!in_array($type, ['core', 'elective_mandatory', 'elective_group'])) continue;
            \App\Models\ClassSubject::create([
                'class_id'      => $class->id,
                'subject_id'    => (int) $subjectId,
                'subject_type'  => $type,
                'elective_group'=> $type === 'elective_group' ? ($groups[$subjectId] ?? 'A') : null,
                'sort_order'    => (int) ($orders[$subjectId] ?? 0),
            ]);
        }
    }

    public function storeStream(Request $request, SchoolClass $class)
    {
        $this->authorize('manage_classes');
        $this->guardClass($class);
        $data = $request->validate(['name' => 'required|string|max:100']);
        $stream = $class->streams()->create(array_merge($data, [
            'school_id' => $class->school_id,
            'is_active' => true,
        ]));
        $this->audit->log('stream.created', $stream);
        return back()->with('success', "Stream {$stream->name} added to {$class->name}.");
    }

    public function destroyStream(SchoolClass $class, Stream $stream)
    {
        $this->authorize('manage_classes');
        $this->guardClass($class);

        if ($stream->class_id !== $class->id) {
            abort(403);
        }

        if ($stream->students()->count() > 0) {
            return back()->withErrors(['delete' => "Cannot delete stream \"{$stream->name}\" — students are assigned to it."]);
        }

        $name = $stream->name;
        $stream->delete();
        $this->audit->log('stream.deleted', null, null, ['name' => $name, 'class' => $class->name]);
        return back()->with('success', "Stream \"{$name}\" removed from {$class->name}.");
    }

    // ─── Subjects ────────────────────────────────────────────────────────

    public function subjects()
    {
        $this->authorize('manage_subjects');
        $subjects    = Subject::with('department', 'coordinator')
            ->withCount('classSubjects') // how many classes use this subject
            ->orderBy('type')->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $staff       = Staff::with('user')->where('status', 'active')->orderBy('full_name')->get();
        $programs    = Program::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $coordinatorOptions = Staff::pickerOptions($staff, $subjects->pluck('coordinator'));
        return view('admin.academic.subjects', compact('subjects', 'departments', 'staff', 'programs', 'coordinatorOptions'));
    }

    public function storeSubject(Request $request)
    {
        $this->authorize('manage_subjects');
        $schoolId = auth()->user()->school_id;
        $data = $request->validate([
            'name'          => ['required','string','max:150',
                               \Illuminate\Validation\Rule::unique('subjects')->where('school_id', $schoolId)],
            'code'          => 'required|string|max:20',
            'type'          => 'required|in:core,elective',
            'level'         => 'required|in:primary,jhs,shs,all',
            'program'       => 'nullable|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'coordinator_id'=> 'nullable|exists:users,id',
        ], ['name.unique' => 'A subject with this name already exists.']);
        $subject = Subject::create(array_merge($data, ['school_id' => $schoolId, 'is_active' => true]));
        $this->audit->log('subject.created', $subject);
        return back()->with('success', "Subject {$subject->name} created.");
    }

    public function updateSubject(Request $request, Subject $subject)
    {
        $this->authorize('manage_subjects');
        $data = $request->validate([
            'name'          => ['required','string','max:150',
                               \Illuminate\Validation\Rule::unique('subjects')->where('school_id', $subject->school_id)->ignore($subject->id)],
            'code'          => 'required|string|max:20',
            'type'          => 'required|in:core,elective',
            'level'         => 'required|in:primary,jhs,shs,all',
            'program'       => 'nullable|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'coordinator_id'=> 'nullable|exists:users,id',
        ], ['name.unique' => 'A subject with this name already exists.']);
        $subject->update($data);
        $this->audit->log('subject.updated', $subject);
        return back()->with('success', "Subject {$subject->name} updated.");
    }

    public function destroySubject(Subject $subject)
    {
        $this->authorize('manage_subjects');

        $gradeCount = $subject->grades()->count();
        if ($gradeCount > 0) {
            return back()->withErrors([
                'delete' => "Cannot delete \"{$subject->name}\" — {$gradeCount} grade record(s) exist for this subject. Deactivate it instead to hide it without losing data.",
            ]);
        }

        $name = $subject->name;

        DB::transaction(function () use ($subject) {
            // Safe to remove: these are assignment links, not historical records
            $subject->staffAssignments()->delete();
            \App\Models\ClassSubject::where('subject_id', $subject->id)->delete();
            $subject->delete();
        });

        $this->audit->log('subject.deleted', null, null, ['name' => $name]);
        return back()->with('success', "Subject \"{$name}\" deleted.");
    }

    public function toggleSubject(Subject $subject)
    {
        $this->authorize('manage_subjects');
        $subject->update(['is_active' => !$subject->is_active]);
        $label = $subject->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "Subject {$subject->name} {$label}.");
    }

    // ─── Student Promotion ────────────────────────────────────────────────

    public function promotionPreview(Request $request)
    {
        $this->authorize('promote_students');

        $schoolId   = current_school()?->id;
        $activeYear = AcademicYear::current();

        // Default FROM year to active; allow override so the FROM class dropdown
        // shows the correct year-scoped counts immediately on first render.
        $fromYearId = $request->filled('from_year_id')
            ? $request->integer('from_year_id')
            : $activeYear?->id;

        // Load classes the current user can access (respects class_teacher scope)
        // and scope counts to the selected FROM year so numbers are correct on load.
        $classes = SchoolClass::query()
            ->accessibleBy(auth()->user())
            ->where('is_active', true)
            ->withCount(['students as students_count' => fn($q) => $q
                ->where('is_active', true)
                ->when($fromYearId, fn($q) => $q->where('academic_year_id', $fromYearId))
            ])
            ->with('program')
            ->orderByRaw("FIELD(level, 'primary', 'jhs', 'shs')")
            ->orderBy('level_number')
            ->orderBy('name')
            ->get();

        // Band grouping for the class dropdowns
        $bands         = $classes->map(fn($c) => ['key' => $c->bandKey(), 'label' => $c->bandLabel(), 'order' => $c->bandOrder()])
                             ->unique('key')->sortBy('order')->values();
        $classesByBand = $classes->groupBy(fn($c) => $c->bandKey());

        $academicYears = AcademicYear::where('school_id', $schoolId)
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'is_active', 'start_date']);

        // Suggest the year immediately after the active year as the promotion target
        $nextYear = $activeYear
            ? AcademicYear::where('school_id', $schoolId)
                ->where('start_date', '>', $activeYear->start_date)
                ->orderBy('start_date')
                ->first(['id', 'name'])
            : null;

        // Last 10 promotion audit entries for the history section
        $history = AuditLog::where('action', 'students.promoted')
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->with('user')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('admin.academic.promotion',
            compact('classes', 'bands', 'classesByBand', 'activeYear', 'academicYears', 'nextYear', 'history', 'fromYearId'));
    }

    /**
     * AJAX: return per-class student counts for a given academic year (used to update the From Class dropdown).
     */
    public function classCountsByYear(Request $request): \Illuminate\Http\JsonResponse
    {
        $this->authorize('promote_students');
        $yearId = $request->filled('year_id') ? $request->integer('year_id') : null;

        $counts = Student::where('is_active', true)
            ->when($yearId, fn($q) => $q->where('academic_year_id', $yearId))
            ->selectRaw('class_id, COUNT(*) as cnt')
            ->groupBy('class_id')
            ->pluck('cnt', 'class_id');

        return response()->json($counts);
    }

    /**
     * AJAX: return student list for a given class (used by the preview panel).
     */
    public function previewPromotion(Request $request)
    {
        $this->authorize('promote_students');
        $request->validate([
            'from_class_id' => 'required|exists:classes,id',
            'from_year_id'  => 'nullable|integer|exists:academic_years,id',
        ]);

        $students = Student::where('class_id', $request->from_class_id)
            ->where('is_active', true)
            ->when($request->filled('from_year_id'), fn($q) =>
                $q->where('academic_year_id', $request->integer('from_year_id'))
            )
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'index_number', 'academic_year_id']);

        $owed = app(\App\Services\LibraryClearanceService::class)->outstanding($students->pluck('id'));

        return response()->json([
            'students' => $students, 'count' => $students->count(),
            'library_owing' => $students->filter(fn ($s) => $owed->has($s->id))->pluck('full_name')->values(),
        ]);
    }

    /**
     * Execute one or more from→to class promotions.
     * Accepts either single (from_class_id/to_class_id) or batch (pairs[]).
     */
    public function executePromotion(Request $request)
    {
        $this->authorize('promote_students');

        // Normalise into a unified pairs array
        if ($request->has('pairs')) {
            $request->validate([
                'pairs'                  => 'required|array|min:1',
                'pairs.*.from_class_id'  => 'required|exists:classes,id',
                'pairs.*.to_class_id'    => 'required|exists:classes,id',
            ]);
            $pairs = $request->pairs;
        } else {
            $request->validate([
                'from_class_id' => 'required|exists:classes,id',
                'to_class_id'   => 'required|exists:classes,id',
            ]);
            $pairs = [['from_class_id' => $request->from_class_id, 'to_class_id' => $request->to_class_id]];
        }

        // Year selection: from_year_id filters WHICH students move;
        // target_year_id determines which year they land in.
        $fromYearId   = $request->integer('from_year_id') ?: null;
        $targetYearId = $request->integer('target_year_id') ?: AcademicYear::current()?->id;

        // Guard: FROM and INTO year must not be the same — it would move students
        // into the year they are already in, doing nothing useful.
        if ($fromYearId && $targetYearId && $fromYearId === $targetYearId) {
            return back()->withErrors(['year' => 'The "Promoting FROM year" and "Promoting INTO year" cannot be the same. Please select different years.']);
        }

        // Guard: deduplicate pairs — identical from→to combinations are no-ops
        // but still run expensive reconciliation.  Keep only the first occurrence.
        $seenPairs = [];
        $pairs = array_filter($pairs, function ($pair) use (&$seenPairs) {
            $key = $pair['from_class_id'] . '-' . $pair['to_class_id'];
            if (isset($seenPairs[$key])) return false;
            $seenPairs[$key] = true;
            return true;
        });
        $pairs = array_values($pairs);

        if (empty($pairs)) {
            return back()->withErrors(['pairs' => 'No valid class pairs to promote.']);
        }

        $fromYear   = $fromYearId   ? AcademicYear::find($fromYearId)   : null;
        $targetYear = $targetYearId ? AcademicYear::find($targetYearId) : null;

        $totalMoved = 0;
        $summary    = [];

        DB::transaction(function () use ($pairs, $fromYearId, $targetYearId, $fromYear, $targetYear, &$totalMoved, &$summary) {
            foreach ($pairs as $pair) {
                $fromId = (int) $pair['from_class_id'];
                $toId   = (int) $pair['to_class_id'];

                if ($fromId === $toId) continue;

                $fromClass = SchoolClass::find($fromId);
                $toClass   = SchoolClass::find($toId);
                if (!$fromClass || !$toClass) continue;

                // Collect student IDs — optionally filtered to a specific source year
                $studentIds = Student::where('class_id', $fromId)
                    ->where('is_active', true)
                    ->when($fromYearId, fn($q) => $q->where('academic_year_id', $fromYearId))
                    ->pluck('id')
                    ->toArray();

                if (empty($studentIds)) continue;

                Student::whereIn('id', $studentIds)
                    ->update([
                        'class_id'         => $toId,
                        'stream_id'        => null,
                        'academic_year_id' => $targetYearId,
                    ]);

                if ($targetYearId) {
                    $this->enrolment->promoteAll($studentIds, $toId, $fromClass->school_id, $targetYearId);
                }

                // Reconcile each student's subject assignments for the new class:
                // removes stale subjects, updates class_id, auto-adds core/mandatory,
                // preserves individual elective_group choices.
                $this->enrolment->reconcileSubjectsOnPromotion($studentIds, $toId);

                $count = count($studentIds);
                $this->audit->log('students.promoted', null,
                    [
                        'from_class' => $fromClass->name,
                        'from_year'  => $fromYear?->name ?? 'All years',
                    ],
                    [
                        'to_class'    => $toClass->name,
                        'target_year' => $targetYear?->name ?? '—',
                        'count'       => $count,
                    ]
                );

                $totalMoved += $count;
                $summary[]   = "{$fromClass->name} → {$toClass->name} ({$count} students)";
            }
        });

        if ($totalMoved === 0) {
            return back()->with('info', 'No students were moved. Classes may already be empty.');
        }

        $msg = $totalMoved.' student'.($totalMoved !== 1 ? 's' : '').' promoted: '.implode(', ', $summary);
        return back()->with('success', $msg);
    }

    // ─── Student Graduation ───────────────────────────────────────────────

    public function graduationPage()
    {
        $this->authorize('graduate_students');

        $schoolId = current_school()?->id;

        // Only final-year classes are eligible for graduation.
        // For SHS schools that means level=shs, level_number=3.
        // The highest level_number per level is determined dynamically so this
        // also works if the school runs JHS (level_number=3) or Primary (level_number=6).
        $maxLevelNumbers = SchoolClass::where('is_active', true)
            ->selectRaw('level, MAX(level_number) as max_num')
            ->groupBy('level')
            ->pluck('max_num', 'level');

        $classes = SchoolClass::where('is_active', true)
            ->where(function ($q) use ($maxLevelNumbers) {
                foreach ($maxLevelNumbers as $level => $maxNum) {
                    $q->orWhere(fn($s) => $s->where('level', $level)->where('level_number', $maxNum));
                }
            })
            ->withCount(['students' => fn($q) => $q->where('is_active', true)])
            ->with('program')
            ->orderByRaw("FIELD(level, 'primary', 'jhs', 'shs')")
            ->orderBy('level_number')
            ->orderBy('name')
            ->get();

        $activeYear    = AcademicYear::current();
        $academicYears = AcademicYear::where('school_id', $schoolId)
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'is_active', 'start_date']);

        $history = AuditLog::where('action', 'students.graduated')
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->with('user')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('admin.academic.graduation',
            compact('classes', 'activeYear', 'academicYears', 'history'));
    }

    /**
     * AJAX: return student list for a class + year (graduation preview).
     * Reuses the same request shape as previewPromotion.
     */
    public function previewGraduation(Request $request): \Illuminate\Http\JsonResponse
    {
        $this->authorize('graduate_students');
        $request->validate([
            'from_class_id' => 'required|exists:classes,id',
            'from_year_id'  => 'nullable|integer|exists:academic_years,id',
        ]);

        $students = Student::where('class_id', $request->from_class_id)
            ->where('is_active', true)
            ->when($request->filled('from_year_id'), fn($q) =>
                $q->where('academic_year_id', $request->integer('from_year_id'))
            )
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'index_number', 'academic_year_id']);

        $owed = app(\App\Services\LibraryClearanceService::class)->outstanding($students->pluck('id'));

        return response()->json([
            'students' => $students, 'count' => $students->count(),
            'library_owing' => $students->filter(fn ($s) => $owed->has($s->id))->pluck('full_name')->values(),
        ]);
    }

    public function executeGraduation(Request $request)
    {
        $this->authorize('graduate_students');

        $request->validate([
            'class_id'      => 'required|exists:classes,id',
            'from_year_id'  => 'nullable|integer|exists:academic_years,id',
        ]);

        $class        = SchoolClass::findOrFail($request->class_id);
        $fromYearId   = $request->integer('from_year_id') ?: null;
        $fromYear     = $fromYearId ? AcademicYear::find($fromYearId) : null;

        // Derive a 4-digit graduation year from the academic year name (e.g. "2024/2025" → 2025)
        $gradYear = $fromYear
            ? (int) substr(trim($fromYear->name), -4)
            : (int) date('Y');

        $students = Student::where('class_id', $class->id)
            ->where('is_active', true)
            ->when($fromYearId, fn($q) => $q->where('academic_year_id', $fromYearId))
            ->with('program')
            ->get();

        if ($students->isEmpty()) {
            return back()->with('info', 'No active students match the selected criteria.');
        }

        // Library clearance: books still out or fines unpaid.
        $clearance = app(\App\Services\LibraryClearanceService::class);
        $owing = $students->whereIn('id', $clearance->outstanding($students->pluck('id'))->keys()->all());
        if ($owing->isNotEmpty() && $clearance->required()) {
            $names = $owing->take(5)->pluck('full_name')->implode(', ').($owing->count() > 5 ? ' and '.($owing->count() - 5).' more' : '');

            return back()->withErrors(['class_id' => "{$owing->count()} student(s) in {$class->name} still owe the library ({$names}). Clear them at Library › Clearance first, or turn off the clearance rule in Library settings."]);
        }

        DB::transaction(function () use ($students, $gradYear, $class, $fromYear) {
            $studentIds = $students->pluck('id')->toArray();

            Student::whereIn('id', $studentIds)->update([
                'admission_status' => AdmissionStatus::Graduated->value,
                'is_active'        => false,
            ]);

            $this->enrolment->graduateAll($studentIds);

            // Every graduate becomes an alumnus automatically (record + portal account).
            foreach ($students as $student) {
                $this->alumni->createFromGraduation($student, $gradYear);
            }

            $this->audit->log('students.graduated', null,
                [
                    'class'     => $class->name,
                    'from_year' => $fromYear?->name ?? 'All years',
                ],
                [
                    'count'          => count($studentIds),
                    'grad_year'      => $gradYear,
                    'alumni_created' => true,
                ]
            );
        });

        $count = $students->count();
        $msg   = "{$count} student" . ($count !== 1 ? 's' : '') . " graduated from {$class->name}.";
        $msg  .= ' They are now alumni and have been invited to the alumni portal.';
        if ($owing->isNotEmpty()) {
            $msg .= " Note: {$owing->count()} of them still owe the library — see Library › Clearance.";
        }
        return back()->with('success', $msg);
    }
}
