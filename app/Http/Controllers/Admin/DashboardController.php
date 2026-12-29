<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AdmissionPayment;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\BookBorrowing;
use App\Models\Document;
use App\Models\FeeSchedule;
use App\Models\FinanceExpense;
use App\Models\FinancePayment;
use App\Models\House;
use App\Models\Letter;
use App\Models\SchoolEvent;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Term;
use App\Support\Sql;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashService) {}

    public function index(Request $request)
    {
        $user = auth()->user();
        $role = $request->query('view') ?: $this->dashService->detectRole($user);

        // The library module has its own unified dashboard — send librarians there
        if ($role === 'librarian') {
            return redirect()->route('admin.library.index');
        }

        $availableRoles = $this->getAvailableRoles($user);

        // Always load the role-specific dashboard
        $viewData = match ($role) {
            'finance' => $this->dashService->financeData(),
            'class_teacher' => $this->dashService->classTeacherData($user),
            'subject_teacher' => $this->dashService->subjectTeacherData($user),
            'hod' => $this->dashService->hodData($user),
            'coordinator' => $this->dashService->coordinatorData($user),
            'senior_house' => $this->dashService->seniorHouseData(),
            'house_master' => $this->dashService->houseMasterData($user),
            'storekeeper' => $this->dashService->storekeeperData(),
            'health' => $this->dashService->healthData(),
            'pta' => $this->dashService->ptaData(),
            default => $this->adminDashboard(),
        };

        $viewData['dashRole'] = $role;
        $viewData['availableRoles'] = $availableRoles;
        $viewData['school'] = current_school();

        $viewFile = match ($role) {
            'finance' => 'admin.dashboard.finance',
            'class_teacher' => 'admin.dashboard.class-teacher',
            'subject_teacher' => 'admin.dashboard.subject-teacher',
            'hod' => 'admin.dashboard.hod',
            'coordinator' => 'admin.dashboard.coordinator',
            'senior_house' => 'admin.dashboard.senior-house',
            'house_master' => 'admin.dashboard.house-master',
            'storekeeper' => 'admin.dashboard.storekeeper',
            'health' => 'admin.dashboard.health',
            'pta' => 'admin.dashboard.pta',
            default => 'admin.dashboard.index',
        };

        // If view doesn't exist, fall back to admin
        if ($role !== 'admin' && ! view()->exists($viewFile)) {
            $viewData = array_merge($viewData, $this->adminDashboard());
            $viewFile = 'admin.dashboard.index';
        }

        return view($viewFile, $viewData);
    }

    private function getAvailableRoles($user): array
    {
        $userRoles = $user->getRoleNames();
        $roles = [];

        if ($userRoles->intersect(['super_admin', 'school_admin', 'headmaster', 'assistant_headmaster'])->isNotEmpty()) {
            $roles['admin'] = 'Admin';
        }
        if ($userRoles->contains('librarian')) {
            $roles['librarian'] = 'Librarian';
        }
        if ($userRoles->contains('storekeeper')) {
            $roles['storekeeper'] = 'Store';
        }
        if ($userRoles->intersect(['senior_house_master', 'senior_house_mistress'])->isNotEmpty()) {
            $roles['senior_house'] = 'Sr. House';
        }
        if ($userRoles->intersect(['house_master', 'house_mistress'])->isNotEmpty()) {
            $roles['house_master'] = 'House';
        }
        if ($userRoles->contains('hod')) {
            $roles['hod'] = 'HOD';
        }
        if ($userRoles->contains('subject_coordinator')) {
            $roles['coordinator'] = 'Coordinator';
        }

        $staff = Staff::where('user_id', $user->id)->first();
        if ($staff?->class_id && $userRoles->contains('class_teacher')) {
            $roles['class_teacher'] = 'Class Teacher';
        }
        if ($userRoles->contains('subject_teacher')) {
            $roles['subject_teacher'] = 'Teacher';
        }

        if ($user->can('manage_finance') && ! $userRoles->intersect(['super_admin', 'school_admin'])->isNotEmpty()) {
            $roles['finance'] = 'Finance';
        }
        if ($user->can('manage_health') && ! $userRoles->intersect(['super_admin', 'school_admin'])->isNotEmpty()) {
            $roles['health'] = 'Health';
        }
        if ($user->can('manage_pta') && ! $userRoles->intersect(['super_admin', 'school_admin'])->isNotEmpty()) {
            $roles['pta'] = 'PTA';
        }

        if (count($roles) <= 1) {
            return $roles;
        }

        return $roles;
    }

    private function adminDashboard(): array
    {
        $school = current_school();
        $activeYear = AcademicYear::current();
        $activeTerm = Term::where('is_active', true)->first();

        $studentCounts = Student::selectRaw("
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as total_active,
            SUM(CASE WHEN admission_status = 'admitted' THEN 1 ELSE 0 END) as admitted,
            SUM(CASE WHEN admission_status IN ('imported','form_pending','form_completed','documents_uploaded') THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN admission_status = 'imported' THEN 1 ELSE 0 END) as s_imported,
            SUM(CASE WHEN admission_status = 'form_pending' THEN 1 ELSE 0 END) as s_form_pending,
            SUM(CASE WHEN admission_status = 'form_completed' THEN 1 ELSE 0 END) as s_form_completed,
            SUM(CASE WHEN admission_status = 'documents_uploaded' THEN 1 ELSE 0 END) as s_docs_uploaded,
            SUM(CASE WHEN is_active = 1 AND gender_id = 1 THEN 1 ELSE 0 END) as male_count,
            SUM(CASE WHEN is_active = 1 AND gender_id = 2 THEN 1 ELSE 0 END) as female_count
        ")->first();

        $totalStudents = (int) $studentCounts->total_active;
        $admittedStudents = (int) $studentCounts->admitted;
        $pendingAdmissions = (int) $studentCounts->pending;
        $totalStaff = Staff::where('status', 'active')->count();

        // KPI trend deltas — real counts over a trailing window, not fabricated.
        $studentsNew30 = Student::where('is_active', true)->where('created_at', '>=', now()->subDays(30))->count();
        $pendingAdmissionsNew7 = Student::whereIn('admission_status', ['imported', 'form_pending', 'form_completed', 'documents_uploaded'])
            ->where('created_at', '>=', now()->subDays(7))->count();
        $staffNew30 = Staff::where('status', 'active')->where('created_at', '>=', now()->subDays(30))->count();

        $previousTerm = $activeTerm
            ? Term::where('start_date', '<', $activeTerm->start_date)->orderByDesc('start_date')->first()
            : null;
        $previousTermIncome = $previousTerm ? FinancePayment::where('term_id', $previousTerm->id)->sum('amount') : null;

        $pipeline = [
            'imported' => (int) $studentCounts->s_imported,
            'form_pending' => (int) $studentCounts->s_form_pending,
            'form_completed' => (int) $studentCounts->s_form_completed,
            'documents_uploaded' => (int) $studentCounts->s_docs_uploaded,
            'admitted' => (int) $studentCounts->admitted,
        ];

        $docsForReview = Document::where('status', 'pending')->with(['student', 'documentType'])->latest()->take(8)->get();
        $pendingDocsCount = Document::where('status', 'pending')->count();

        $termIncome = $activeTerm ? FinancePayment::where('term_id', $activeTerm->id)->sum('amount') : 0;
        $termExpense = $activeTerm ? FinanceExpense::where('term_id', $activeTerm->id)->sum('amount') : 0;
        $termNet = $termIncome - $termExpense;

        $termIncomeChangePct = ($previousTermIncome !== null && $previousTermIncome > 0)
            ? round((($termIncome - $previousTermIncome) / $previousTermIncome) * 100)
            : null;

        $monthlyIncome = FinancePayment::selectRaw(Sql::month('payment_date') . ' as month, ' . Sql::year('payment_date') . ' as year, SUM(amount) as total')
            ->where('payment_date', '>=', now()->subMonths(6))
            ->groupBy('year', 'month')->orderBy('year')->orderBy('month')
            ->get()->map(fn ($r) => ['label' => Carbon::create($r->year, $r->month)->format('M'), 'total' => (float) $r->total]);

        $admissionFeeRevenue = AdmissionPayment::where('status', 'success')->sum('amount');
        $admissionFeePending = AdmissionPayment::where('status', 'pending')->count();
        $schoolFee = (float) ($school?->admission_fee ?? 0);
        $admissionFeeTarget = $schoolFee > 0 ? $admittedStudents * $schoolFee : 0;
        $admissionFeePercent = $admissionFeeTarget > 0 ? min(100, round(($admissionFeeRevenue / $admissionFeeTarget) * 100)) : 0;
        $recentPayments = AdmissionPayment::where('status', 'success')->with('student')->latest('paid_at')->take(5)->get();

        $actionDocsPending = (int) ($studentCounts->pending ?? 0);
        $actionRejectedStuck = Document::where('status', 'rejected')->where('updated_at', '<', now()->subDays(3))->distinct('student_id')->count('student_id');
        $actionNoClass = Student::where('admission_status', 'admitted')->whereNull('class_id')->count();
        $paidStudentIds = AdmissionPayment::where('status', 'success')->pluck('student_id');
        $actionPaidNoForm = Student::where('admission_status', 'form_pending')->whereIn('id', $paidStudentIds)->where('updated_at', '<', now()->subDays(7))->count();
        // Admitted students with no first guardian, or one SMS can't reach (no parent account / no sign-in code)
        $admittedNow = fn () => Student::where('admission_status', 'admitted')->where('is_active', true);
        $actionNoGuardian = $admittedNow()->whereDoesntHave('guardians', fn ($g) => $g->where('priority', 'primary'))->count();
        $actionGuardianNoSms = $admittedNow()->whereIn('id', \App\Models\Guardian::unreachableStudentIds() ?: [0])->count();

        $houses = House::withCount('students')->orderByDesc('students_count')->get();
        $pendingLetters = Letter::whereIn('status', ['received', 'under_review'])->latest()->take(5)->get();
        $recentStudents = Student::with(['class', 'program'])->latest()->take(6)->get();

        $attendanceCounts = Attendance::whereDate('date', today())->selectRaw("
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN status = 'absent'  THEN 1 ELSE 0 END) as absent_count
        ")->first();
        $presentToday = (int) $attendanceCounts->present_count;
        $absentToday = (int) $attendanceCounts->absent_count;

        $overdueBooks = BookBorrowing::whereNull('returned_date')->where('due_date', '<', today())->count();
        $genderBreakdown = ['male' => (int) $studentCounts->male_count, 'female' => (int) $studentCounts->female_count];

        $enrollmentByProgram = Student::where('admission_status', 'admitted')->whereNotNull('program_id')
            ->selectRaw('program_id, COUNT(*) as count')->groupBy('program_id')->with('program')->orderByDesc('count')->get();
        $enrollmentByClass = Student::where('is_active', true)->whereNotNull('class_id')
            ->selectRaw('class_id, COUNT(*) as count')->groupBy('class_id')->with('class')->orderByDesc('count')->take(6)->get();

        $announcements = Announcement::where('published_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('published_at')->take(3)->get();

        $upcomingEvents = SchoolEvent::where('event_date', '>=', today())->orderBy('event_date')->take(5)->get();

        $gradeProgress = ['pct' => 0, 'entered' => 0, 'enrolled' => 0, 'pending' => 0];
        if ($activeTerm) {
            $enrolledTotal = DB::table('student_subjects')->join('students', 'students.id', '=', 'student_subjects.student_id')->where('students.is_active', true)->count();
            $enteredTotal = DB::table('grades')->where('term_id', $activeTerm->id)->where('academic_year_id', $activeYear?->id)->count();
            $gradeProgress = ['enrolled' => $enrolledTotal, 'entered' => $enteredTotal, 'pending' => max(0, $enrolledTotal - $enteredTotal), 'pct' => $enrolledTotal > 0 ? (int) round($enteredTotal / $enrolledTotal * 100) : 0];
        }

        $feeDefaulters = 0;
        if ($activeTerm) {
            $totalBilled = FeeSchedule::where('term_id', $activeTerm->id)->where('is_active', true)->sum('amount');
            if ($totalBilled > 0) {
                $paidIds = DB::table('finance_payments')->where('term_id', $activeTerm->id)->whereNotNull('student_id')
                    ->groupBy('student_id')->havingRaw('SUM(amount) >= ?', [$totalBilled])->pluck('student_id');
                $feeDefaulters = Student::where('is_active', true)->where('admission_status', 'admitted')->whereNotIn('id', $paidIds)->count();
            }
        }

        return compact(
            'school', 'activeYear', 'activeTerm',
            'totalStudents', 'admittedStudents', 'pendingAdmissions', 'totalStaff',
            'studentsNew30', 'pendingAdmissionsNew7', 'staffNew30', 'termIncomeChangePct',
            'pipeline', 'docsForReview', 'pendingDocsCount',
            'termIncome', 'termExpense', 'termNet', 'monthlyIncome',
            'admissionFeeRevenue', 'recentPayments',
            'houses', 'pendingLetters', 'recentStudents',
            'presentToday', 'absentToday', 'overdueBooks', 'genderBreakdown',
            'admissionFeeRevenue', 'admissionFeePending', 'admissionFeeTarget', 'admissionFeePercent',
            'actionDocsPending', 'actionRejectedStuck', 'actionNoClass', 'actionPaidNoForm', 'actionNoGuardian', 'actionGuardianNoSms',
            'enrollmentByClass', 'enrollmentByProgram', 'announcements',
            'upcomingEvents', 'gradeProgress', 'feeDefaulters'
        );
    }
}
