<?php

namespace App\Http\Controllers\Admin;

use App\Events\AttendanceRecorded;
use App\Exports\AttendanceExport;
use App\Http\Controllers\Controller;
use App\Models\{AcademicYear, Attendance, AttendanceAlert, AttendanceExcuse, SchoolClass, SchoolHoliday, Staff, Student, Term};
use App\Services\{AttendanceAnalyticsService, AttendanceService, AuditService};
use Carbon\Carbon;
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService          $attendanceService,
        private readonly AttendanceAnalyticsService $analyticsService,
        private readonly AuditService               $audit,
    ) {}

    // ── Index ────────────────────────────────────────────────────────────────

    public function index(): View
    {
        $this->authorize('view_attendance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $activeYear    = $academicYears->firstWhere('is_active', true) ?? AcademicYear::current();
        $classes       = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $terms         = Term::with('academicYear')->orderByDesc('id')->get();

        $enrolledCounts = collect();
        if ($activeYear) {
            $classIds = $classes->pluck('id');

            $fromEnrolments = DB::table('student_enrolments')
                ->where('academic_year_id', $activeYear->id)
                ->whereIn('class_id', $classIds)
                ->selectRaw('class_id, COUNT(*) as cnt')
                ->groupBy('class_id')
                ->pluck('cnt', 'class_id');

            $fromStudents = DB::table('students')
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->where('school_id', current_school()->id)
                ->where('academic_year_id', $activeYear->id)
                ->whereIn('class_id', $classIds)
                ->selectRaw('class_id, COUNT(*) as cnt')
                ->groupBy('class_id')
                ->pluck('cnt', 'class_id');

            $enrolledCounts = $fromStudents->merge($fromEnrolments);
        }

        $todayAttendance = Attendance::whereIn('class_id', $classes->pluck('id'))
            ->whereDate('date', today())
            ->where('attendee_type', 'student')
            ->selectRaw('class_id, status, COUNT(*) as count')
            ->groupBy('class_id', 'status')
            ->get()
            ->groupBy('class_id');

        $openAlertsCount    = AttendanceAlert::open()->count();
        $pendingExcusesCount = AttendanceExcuse::where('status', 'pending')->count();

        return view('admin.attendance.index', compact(
            'classes', 'terms', 'academicYears', 'activeYear',
            'enrolledCounts', 'todayAttendance', 'openAlertsCount', 'pendingExcusesCount'
        ));
    }

    // ── Mark Register ────────────────────────────────────────────────────────

    public function mark(Request $request): View|RedirectResponse
    {
        $this->authorize('mark_attendance');

        if ($request->isMethod('GET')) {
            $request->validate([
                'class_id' => 'required|exists:classes,id',
                'term_id'  => 'required|exists:terms,id',
                'date'     => 'required|date',
            ]);

            $class    = SchoolClass::findOrFail($request->class_id);
            $term     = Term::with('academicYear')->findOrFail($request->term_id);
            $termYear = $term->academic_year_id ?? AcademicYear::current()?->id;
            $activeYearId = AcademicYear::current()?->id;

            $students = Student::where('is_active', true)
                ->where(fn($q) => $q
                    ->whereHas('enrolments', fn($e) => $e
                        ->where('class_id', $class->id)
                        ->where('academic_year_id', $termYear)
                    )
                    ->orWhere(fn($q2) => $q2
                        ->where('class_id', $class->id)
                        ->where('academic_year_id', $activeYearId)
                    )
                )
                ->orderBy('full_name')
                ->get();

            $period    = (int) $request->get('period', 0);
            $dateCarbon = Carbon::parse($request->date);

            $existingAttendance = Attendance::where('class_id', $class->id)
                ->whereDate('date', $dateCarbon)
                ->where('period', $period)
                ->where('attendee_type', 'student')
                ->with('editLogs')
                ->get()
                ->keyBy('student_id');

            // Subjects for period-mode selector
            $subjects = \App\Models\Subject::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code']);

            $currentDate = $dateCarbon;
            $prevDate    = $dateCarbon->copy()->subDay();
            while ($prevDate->isWeekend()) $prevDate->subDay();
            $nextDate = $dateCarbon->copy()->addDay();
            while ($nextDate->isWeekend()) $nextDate->addDay();
            $canGoNext = $nextDate->lte(today());

            return view('admin.attendance.mark', compact(
                'class', 'term', 'students', 'existingAttendance',
                'prevDate', 'nextDate', 'canGoNext', 'period', 'subjects'
            ));
        }

        // POST — save register
        $request->validate([
            'class_id'         => 'required|exists:classes,id',
            'date'             => 'required|date|before_or_equal:today',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'period'           => 'integer|min:0|max:8',
            'subject_id'       => 'nullable|exists:subjects,id',
            'attendance'       => 'required|array',
            'attendance.*.status' => 'required|in:present,absent,late,excused',
        ]);

        $class  = SchoolClass::findOrFail($request->class_id);
        $term   = Term::findOrFail($request->term_id);
        $date   = Carbon::parse($request->date);
        $period = (int) $request->get('period', 0);

        $this->attendanceService->saveRegister(
            class:         $class,
            date:          $date,
            term:          $term,
            academicYearId: (int) $request->academic_year_id,
            markedById:    auth()->id(),
            entries:       $request->attendance,
            period:        $period,
            subjectId:     $request->subject_id ? (int) $request->subject_id : null,
        );

        event(new AttendanceRecorded(
            class:       $class,
            term:        $term,
            date:        $date->toDateString(),
            markedById:  auth()->id(),
            entries:     array_map(fn($e) => $e['status'], $request->attendance),
        ));

        $this->audit->log('attendance.register_saved', $class, null, [
            'date'    => $date->toDateString(),
            'term_id' => $term->id,
            'count'   => count($request->attendance),
            'period'  => $period,
        ]);

        return redirect()
            ->route('admin.attendance.index')
            ->with('success', 'Attendance saved for ' . count($request->attendance) . ' students.');
    }

    // ── Bulk Operations ──────────────────────────────────────────────────────

    public function markAllPresent(Request $request): RedirectResponse
    {
        $this->authorize('mark_attendance');
        $request->validate([
            'class_id'         => 'required|exists:classes,id',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'date'             => 'required|date|before_or_equal:today',
            'period'           => 'integer|min:0|max:8',
        ]);

        $class = SchoolClass::findOrFail($request->class_id);
        $term  = Term::findOrFail($request->term_id);
        $count = $this->attendanceService->markAllPresent(
            $class, Carbon::parse($request->date),
            $term, (int) $request->academic_year_id,
            auth()->id(), (int) $request->get('period', 0),
        );

        return back()->with('success', "Marked {$count} students as present.");
    }

    public function copyPrevious(Request $request): RedirectResponse
    {
        $this->authorize('mark_attendance');
        $request->validate([
            'class_id'         => 'required|exists:classes,id',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'date'             => 'required|date|before_or_equal:today',
        ]);

        $class = SchoolClass::findOrFail($request->class_id);
        $term  = Term::findOrFail($request->term_id);
        $count = $this->attendanceService->copyPreviousRegister(
            $class, Carbon::parse($request->date),
            $term, (int) $request->academic_year_id,
            auth()->id(),
        );

        return back()->with(
            $count > 0 ? 'success' : 'warning',
            $count > 0 ? "Copied {$count} records from previous day." : 'No previous attendance found to copy.'
        );
    }

    public function bulkHoliday(Request $request): RedirectResponse
    {
        $this->authorize('mark_attendance');
        $request->validate([
            'date'             => 'required|date',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'notes'            => 'nullable|string|max:200',
        ]);

        $term    = Term::findOrFail($request->term_id);
        $classes = SchoolClass::where('is_active', true)->get();
        $count   = $this->attendanceService->bulkMarkHoliday(
            $classes,
            Carbon::parse($request->date),
            $term,
            (int) $request->academic_year_id,
            auth()->id(),
            $request->get('notes', 'School Holiday'),
        );

        return back()->with('success', "Marked {$count} students excused across all classes.");
    }

    // ── Class Summary ────────────────────────────────────────────────────────

    public function classAttendance(Request $request, int $classId): View
    {
        $this->authorize('view_attendance');
        $request->validate(['term_id' => 'required|exists:terms,id']);

        $class    = SchoolClass::findOrFail($classId);
        $term     = Term::with('academicYear')->findOrFail($request->term_id);
        $termYear = $term->academic_year_id ?? AcademicYear::current()?->id;

        $students = Student::query()
            ->forClassYear($classId, $termYear, AcademicYear::current()?->id)
            ->orderBy('full_name')->get();

        $records = Attendance::where('class_id', $classId)
            ->where('term_id', $term->id)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->get()
            ->groupBy('student_id');

        $holidayCount = DB::table('school_holidays')
            ->where('school_id', current_school()->id)
            ->whereBetween('date', [$term->start_date ?? '1970-01-01', $term->end_date ?? now()])
            ->whereRaw('DAYOFWEEK(date) NOT IN (1, 7)')
            ->count();

        $termDays  = $term->total_school_days > 0 ? max(0, $term->total_school_days - $holidayCount) : 0;
        $totalDays = $termDays > 0
            ? $termDays
            : (int) (DB::table('attendances')
                ->where('class_id', $classId)->where('term_id', $term->id)
                ->where('period', 0)
                ->selectRaw('COUNT(DISTINCT date) as days')->value('days') ?? 0);

        $heatmap = $this->analyticsService->getClassHeatmap($classId, $term);

        return view('admin.attendance.class', compact('class', 'term', 'records', 'students', 'totalDays', 'heatmap'));
    }

    // ── Analytics ────────────────────────────────────────────────────────────

    public function analytics(Request $request): View
    {
        $this->authorize('view_attendance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms         = Term::with('academicYear')->orderByDesc('id')->get();
        $termId        = $request->filled('term_id') ? (int) $request->term_id : ($terms->firstWhere('is_active', true)?->id);
        $term          = $termId ? Term::find($termId) : null;
        $yearId        = $term?->academic_year_id ?? AcademicYear::current()?->id;
        $termsJson     = $terms->map(fn($t) => [
            'id' => $t->id, 'year_id' => $t->academic_year_id,
            'name' => $t->name, 'active' => (bool) $t->is_active,
        ])->values()->toJson();

        if (!$term) {
            return view('admin.attendance.analytics', [
                'academicYears' => $academicYears, 'terms' => $terms,
                'termsJson' => $termsJson, 'yearId' => $yearId,
                'term' => null, 'termId' => null,
                'monthlyTrend' => [], 'classBreakdown' => [],
                'chronicStudents' => collect(), 'atRiskStudents' => collect(),
            ]);
        }

        $monthlyTrend    = $this->analyticsService->getMonthlyTrend($termId);
        $classBreakdown  = $this->analyticsService->getClassComparison($termId);
        $atRiskStudents  = $this->analyticsService->getAtRiskStudents($term);

        $totalDays = (int) (DB::table('attendances')
            ->where('term_id', $termId)->where('attendee_type', 'student')->where('period', 0)
            ->selectRaw('COUNT(DISTINCT date) as days')->value('days') ?? 0);

        $chronicStudents = collect();
        if ($totalDays > 0) {
            $chronic = DB::table('attendances')
                ->where('term_id', $termId)->where('attendee_type', 'student')->where('period', 0)
                ->selectRaw('student_id, SUM(status = "present") as present_count')
                ->groupBy('student_id')
                ->havingRaw('(SUM(status = "present") / ?) < 0.75', [$totalDays])
                ->pluck('present_count', 'student_id');

            $chronicStudents = Student::whereIn('id', $chronic->keys())
                ->with('class')->orderBy('full_name')->get()
                ->map(fn($s) => (object)[
                    'name'    => $s->full_name,
                    'class'   => $s->class?->name ?? '—',
                    'present' => $chronic[$s->id],
                    'pct'     => round(($chronic[$s->id] / $totalDays) * 100),
                ]);
        }

        return view('admin.attendance.analytics', compact(
            'academicYears', 'terms', 'termsJson', 'yearId', 'term', 'termId',
            'monthlyTrend', 'classBreakdown', 'chronicStudents',
            'atRiskStudents', 'totalDays'
        ));
    }

    // ── Heatmap ──────────────────────────────────────────────────────────────

    public function heatmap(Request $request): View
    {
        $this->authorize('view_attendance');
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'term_id'  => 'required|exists:terms,id',
        ]);

        $class         = SchoolClass::findOrFail($request->class_id);
        $term          = Term::with('academicYear')->findOrFail($request->term_id);
        $classes       = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms         = Term::with('academicYear')->orderByDesc('id')->get();
        $yearId        = $term->academic_year_id;
        $termId        = $term->id;
        $termsJson     = $terms->map(fn($t) => [
            'id'      => $t->id,
            'name'    => $t->name,
            'year_id' => $t->academic_year_id,
            'active'  => (bool) $t->is_active,
        ])->values()->toJson();

        $heatmap  = $this->analyticsService->getClassHeatmap($class->id, $term);
        $termYear = $term->academic_year_id ?? AcademicYear::current()?->id;

        $students = Student::query()
            ->forClassYear($class->id, $termYear, AcademicYear::current()?->id)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'index_number']);

        // Per-student heatmaps (only if reasonable number of students)
        $studentHeatmaps = [];
        if ($students->count() <= 60) {
            foreach ($students as $s) {
                $studentHeatmaps[$s->id] = $this->analyticsService->getStudentHeatmap($s->id, $term);
            }
        }

        return view('admin.attendance.heatmap', compact(
            'class', 'term', 'terms', 'classes', 'heatmap', 'students', 'studentHeatmaps',
            'academicYears', 'yearId', 'termId', 'termsJson'
        ));
    }

    // ── Alerts ───────────────────────────────────────────────────────────────

    public function alerts(Request $request): View
    {
        $this->authorize('view_attendance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms         = Term::with('academicYear')->orderByDesc('id')->get();

        // Resolve active term / year defaults
        $activeTerm  = $terms->firstWhere('is_active', true);
        $termId      = $request->filled('term_id')  ? (int) $request->term_id  : $activeTerm?->id;
        $yearId      = $request->filled('year_id')  ? (int) $request->year_id  : $activeTerm?->academic_year_id;

        // If a year is selected but no term, pick the first term for that year
        if ($yearId && ! $termId) {
            $termId = $terms->firstWhere('academic_year_id', $yearId)?->id;
        }

        $term = $termId ? $terms->firstWhere('id', $termId) : null;

        $termsJson = $terms->map(fn($t) => [
            'id'      => $t->id,
            'name'    => $t->name,
            'year_id' => $t->academic_year_id,
            'active'  => (bool) $t->is_active,
        ])->values()->toJson();

        $alerts = AttendanceAlert::with(['student.class', 'term'])
            ->when($termId, fn($q) => $q->where('term_id', $termId))
            ->when($request->filled('type'), fn($q) => $q->where('type', $request->type))
            ->when($request->filled('status'), fn($q) => $request->status === 'open'
                ? $q->whereNull('acknowledged_at')
                : $q->whereNotNull('acknowledged_at')
            )
            ->orderByRaw('acknowledged_at IS NOT NULL, escalation_level DESC, created_at DESC')
            ->paginate(25)
            ->withQueryString();

        $summary = [
            'open'   => AttendanceAlert::open()->when($termId, fn($q) => $q->where('term_id', $termId))->count(),
            'low'    => AttendanceAlert::ofType('low_attendance')->when($termId, fn($q) => $q->where('term_id', $termId))->count(),
            'consec' => AttendanceAlert::ofType('consecutive_absence')->when($termId, fn($q) => $q->where('term_id', $termId))->count(),
            'acked'  => AttendanceAlert::whereNotNull('acknowledged_at')->when($termId, fn($q) => $q->where('term_id', $termId))->count(),
        ];

        return view('admin.attendance.alerts', compact(
            'alerts', 'terms', 'academicYears', 'termId', 'yearId', 'term', 'termsJson', 'summary'
        ));
    }

    public function acknowledgeAlert(AttendanceAlert $alert): RedirectResponse
    {
        $this->authorize('mark_attendance');
        $alert->update([
            'acknowledged_at' => now(),
            'acknowledged_by' => auth()->id(),
        ]);
        return back()->with('success', 'Alert acknowledged.');
    }

    public function acknowledgeAllAlerts(Request $request): RedirectResponse
    {
        $this->authorize('mark_attendance');
        $request->validate(['term_id' => 'nullable|exists:terms,id']);

        $q = AttendanceAlert::whereNull('acknowledged_at');
        if ($request->filled('term_id')) $q->where('term_id', $request->term_id);

        $count = $q->update([
            'acknowledged_at' => now(),
            'acknowledged_by' => auth()->id(),
        ]);

        return back()->with('success', "Acknowledged {$count} alerts.");
    }

    // ── PDF Summary ──────────────────────────────────────────────────────────

    public function summaryPdf(Request $request)
    {
        $this->authorize('export_attendance');
        $request->validate(['class_id' => 'required|exists:classes,id', 'term_id' => 'required|exists:terms,id']);

        $class  = SchoolClass::findOrFail($request->class_id);
        $term   = Term::with('academicYear')->findOrFail($request->term_id);
        $school = current_school();

        $holidayCount = DB::table('school_holidays')
            ->where('school_id', $school->id)
            ->whereBetween('date', [$term->start_date ?? '1970-01-01', $term->end_date ?? now()])
            ->whereRaw('DAYOFWEEK(date) NOT IN (1, 7)')
            ->count();

        $termDays  = $term->total_school_days > 0 ? max(0, $term->total_school_days - $holidayCount) : 0;
        $totalDays = $termDays > 0
            ? $termDays
            : (int) (DB::table('attendances')->where('class_id', $class->id)
                ->where('term_id', $term->id)->where('period', 0)
                ->selectRaw('COUNT(DISTINCT date) as days')->value('days') ?? 0);

        $records = Attendance::where('class_id', $class->id)->where('term_id', $term->id)
            ->where('attendee_type', 'student')->where('period', 0)->get()->groupBy('student_id');

        $termYear = $term->academic_year_id ?? AcademicYear::current()?->id;
        $students = Student::query()
            ->forClassYear($class->id, $termYear, AcademicYear::current()?->id)
            ->orderBy('full_name')->get();

        $studentRows = $students->map(function ($s) use ($records, $totalDays) {
            $r       = $records[$s->id] ?? collect();
            $present = $r->where('status', 'present')->count();
            $pct     = $totalDays > 0 ? round(($present / $totalDays) * 100) : 0;
            return (object)[
                'name'    => $s->full_name,
                'index'   => $s->index_number ?? '',
                'present' => $present,
                'absent'  => $r->where('status', 'absent')->count(),
                'late'    => $r->where('status', 'late')->count(),
                'excused' => $r->where('status', 'excused')->count(),
                'pct'     => $pct,
            ];
        });

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'admin.attendance.summary-pdf',
            compact('class', 'term', 'school', 'totalDays', 'studentRows')
        )->setPaper('A4', 'portrait');

        return $pdf->download("attendance-summary-{$class->name}-{$term->name}.pdf");
    }

    // ── Excel Export ─────────────────────────────────────────────────────────

    public function export(Request $request)
    {
        $this->authorize('export_attendance');
        $request->validate(['class_id' => 'required|exists:classes,id', 'term_id' => 'required|exists:terms,id']);

        $class = SchoolClass::findOrFail($request->class_id);
        $term  = Term::findOrFail($request->term_id);

        return Excel::download(
            new AttendanceExport($class, $term),
            "attendance-{$class->name}-{$term->name}.xlsx"
        );
    }

    // ── Holidays ─────────────────────────────────────────────────────────────

    public function holidays(Request $request): View
    {
        $this->authorize('view_attendance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms         = Term::with('academicYear')->orderByDesc('id')->get();
        $termId        = $request->filled('term_id') ? (int) $request->term_id : ($terms->firstWhere('is_active', true)?->id);
        $term          = $termId ? Term::find($termId) : null;
        $yearId        = $term?->academic_year_id ?? $academicYears->firstWhere('is_active', true)?->id;
        $termsJson     = $terms->map(fn($t) => [
            'id' => $t->id, 'year_id' => $t->academic_year_id,
            'name' => $t->name, 'active' => (bool) $t->is_active,
        ])->values()->toJson();

        $holidays = $term
            ? SchoolHoliday::where('term_id', $termId)->orderBy('date')->get()
            : collect();

        return view('admin.attendance.holidays', compact(
            'academicYears', 'terms', 'termsJson', 'yearId', 'term', 'holidays', 'termId'
        ));
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $this->authorize('mark_attendance');
        $data = $request->validate([
            'term_id' => 'required|exists:terms,id',
            'date'    => 'required|date',
            'name'    => 'required|string|max:120',
        ]);
        $data['school_id']  = current_school()->id;
        $data['created_by'] = auth()->id();
        SchoolHoliday::updateOrCreate(
            ['school_id' => $data['school_id'], 'date' => $data['date']],
            $data
        );
        return back()->with('success', 'Holiday added.');
    }

    public function destroyHoliday(SchoolHoliday $holiday): RedirectResponse
    {
        $this->authorize('mark_attendance');
        $holiday->delete();
        return back()->with('success', 'Holiday removed.');
    }

    // ── Staff Attendance ──────────────────────────────────────────────────────

    public function staffIndex(): View
    {
        $this->authorize('view_attendance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms         = Term::with('academicYear')->orderByDesc('id')->get();
        $activeTerm    = $terms->firstWhere('is_active', true);

        $termsJson = $terms->map(fn($t) => [
            'id'      => $t->id,
            'name'    => $t->name,
            'year_id' => $t->academic_year_id,
            'active'  => (bool) $t->is_active,
        ])->values()->toJson();

        $staff = Staff::with('department')->where('status', 'active')->orderBy('full_name')->get();

        $todayRecords = Attendance::where('attendee_type', 'staff')
            ->whereDate('date', today())
            ->get(['staff_id', 'status']);

        $today        = $todayRecords->pluck('status', 'staff_id');
        $todayPresent = $todayRecords->where('status', 'present')->count();
        $todayAbsent  = $todayRecords->where('status', 'absent')->count();
        $todayLate    = $todayRecords->where('status', 'late')->count();
        $todayMarked  = $todayRecords->count();

        return view('admin.attendance.staff-index', compact(
            'staff', 'terms', 'academicYears', 'activeTerm', 'termsJson',
            'today', 'todayPresent', 'todayAbsent', 'todayLate', 'todayMarked'
        ));
    }

    public function staffMark(Request $request): View|RedirectResponse
    {
        $this->authorize('mark_attendance');

        if ($request->isMethod('GET')) {
            $request->validate(['term_id' => 'required|exists:terms,id', 'date' => 'required|date']);
            $term     = Term::with('academicYear')->findOrFail($request->term_id);
            $staff    = Staff::with('department')->where('status', 'active')->orderBy('full_name')->get();
            $existing = Attendance::where('attendee_type', 'staff')
                ->whereDate('date', $request->date)->pluck('status', 'staff_id');
            return view('admin.attendance.staff-mark', compact('term', 'staff', 'existing') + ['date' => $request->date]);
        }

        $request->validate([
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'date'             => 'required|date|before_or_equal:today',
            'attendance'       => 'required|array',
            'attendance.*.status' => 'required|in:present,absent,late,excused',
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->attendance as $staffId => $entry) {
                Attendance::updateOrCreate(
                    ['staff_id' => $staffId, 'date' => $request->date, 'attendee_type' => 'staff'],
                    [
                        'school_id'        => current_school()->id,
                        'class_id'         => null,
                        'term_id'          => $request->term_id,
                        'academic_year_id' => $request->academic_year_id,
                        'status'           => $entry['status'],
                        'notes'            => $entry['notes'] ?? null,
                        'marked_by'        => auth()->id(),
                        'marked_at'        => now(),
                        'attendee_type'    => 'staff',
                    ]
                );
            }
        });

        return redirect()->route('admin.attendance.staff.index')
            ->with('success', 'Staff attendance saved for ' . count($request->attendance) . ' members.');
    }

    public function staffSummary(Request $request): View
    {
        $this->authorize('view_attendance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms         = Term::with('academicYear')->orderByDesc('id')->get();
        $activeTerm    = $terms->firstWhere('is_active', true);

        $termId = $request->filled('term_id') ? (int) $request->term_id : $activeTerm?->id;
        $yearId = $request->filled('year_id') ? (int) $request->year_id : $activeTerm?->academic_year_id;

        if ($yearId && ! $termId) {
            $termId = $terms->firstWhere('academic_year_id', $yearId)?->id;
        }

        abort_if(! $termId, 404, 'No term selected.');
        $term = Term::with('academicYear')->findOrFail($termId);

        $termsJson = $terms->map(fn($t) => [
            'id'      => $t->id,
            'name'    => $t->name,
            'year_id' => $t->academic_year_id,
            'active'  => (bool) $t->is_active,
        ])->values()->toJson();

        $staff = Staff::with('department')->where('status', 'active')->orderBy('full_name')->get();

        $records   = Attendance::where('term_id', $term->id)->where('attendee_type', 'staff')->get()->groupBy('staff_id');
        $totalDays = (int) (DB::table('attendances')->where('term_id', $term->id)->where('attendee_type', 'staff')
            ->selectRaw('COUNT(DISTINCT date) as days')->value('days') ?? 0);

        $rows = $staff->map(function ($s) use ($records, $totalDays) {
            $r       = $records[$s->id] ?? collect();
            $present = $r->where('status', 'present')->count();
            $pct     = $totalDays > 0 ? round(($present / $totalDays) * 100) : 0;
            return (object)[
                'id'         => $s->id,
                'name'       => $s->full_name,
                'department' => $s->department?->name ?? '—',
                'present'    => $present,
                'absent'     => $r->where('status', 'absent')->count(),
                'late'       => $r->where('status', 'late')->count(),
                'excused'    => $r->where('status', 'excused')->count(),
                'pct'        => $pct,
            ];
        })->sortByDesc('pct')->values();

        $overallPct  = $rows->count() > 0 ? round($rows->avg('pct')) : 0;
        $atRiskCount = $rows->where('pct', '<', 75)->count();

        return view('admin.attendance.staff-summary', compact(
            'term', 'terms', 'academicYears', 'termId', 'yearId', 'termsJson',
            'rows', 'totalDays', 'overallPct', 'atRiskCount'
        ));
    }
}
