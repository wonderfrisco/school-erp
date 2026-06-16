<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{
    Student, Staff, House, FinancePayment, FinanceExpense,
    Letter, AcademicYear, Term, Document,
    BookBorrowing, Attendance, AdmissionPayment, Announcement,
    FeeSchedule, SchoolClass
};
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $school     = current_school();
        $activeYear = AcademicYear::current();
        $activeTerm = Term::where('is_active', true)->first();

        // ── Core stats (single query for all student counts) ────────
        $studentCounts = Student::selectRaw("
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END)                                                         as total_active,
            SUM(CASE WHEN admission_status = 'admitted' THEN 1 ELSE 0 END)                                          as admitted,
            SUM(CASE WHEN admission_status IN ('imported','form_pending','form_completed','documents_uploaded') THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN admission_status = 'imported' THEN 1 ELSE 0 END)                                          as s_imported,
            SUM(CASE WHEN admission_status = 'form_pending' THEN 1 ELSE 0 END)                                      as s_form_pending,
            SUM(CASE WHEN admission_status = 'form_completed' THEN 1 ELSE 0 END)                                    as s_form_completed,
            SUM(CASE WHEN admission_status = 'documents_uploaded' THEN 1 ELSE 0 END)                                as s_docs_uploaded,
            SUM(CASE WHEN is_active = 1 AND gender_id = 1 THEN 1 ELSE 0 END)                                        as male_count,
            SUM(CASE WHEN is_active = 1 AND gender_id = 2 THEN 1 ELSE 0 END)                                        as female_count
        ")->first();

        $totalStudents     = (int) $studentCounts->total_active;
        $admittedStudents  = (int) $studentCounts->admitted;
        $pendingAdmissions = (int) $studentCounts->pending;
        $totalStaff        = Staff::where('status', 'active')->count();

        // ── Admissions pipeline ─────────────────────────────────────
        $pipeline = [
            'imported'           => (int) $studentCounts->s_imported,
            'form_pending'       => (int) $studentCounts->s_form_pending,
            'form_completed'     => (int) $studentCounts->s_form_completed,
            'documents_uploaded' => (int) $studentCounts->s_docs_uploaded,
            'admitted'           => (int) $studentCounts->admitted,
        ];

        // ── Documents pending review ─────────────────────────────────
        $docsForReview = Document::where('status', 'pending')
            ->with(['student', 'documentType'])
            ->latest()
            ->take(8)
            ->get();
        $pendingDocsCount = Document::where('status', 'pending')->count();

        // ── Finance ─────────────────────────────────────────────────
        $termIncome  = $activeTerm ? FinancePayment::where('term_id', $activeTerm->id)->sum('amount') : 0;
        $termExpense = $activeTerm ? FinanceExpense::where('term_id', $activeTerm->id)->sum('amount') : 0;
        $termNet     = $termIncome - $termExpense;

        // Monthly income — last 6 months
        $monthlyIncome = FinancePayment::selectRaw('MONTH(payment_date) as month, YEAR(payment_date) as year, SUM(amount) as total')
            ->where('payment_date', '>=', now()->subMonths(6))
            ->groupBy('year', 'month')
            ->orderBy('year')->orderBy('month')
            ->get()
            ->map(fn($r) => ['label' => Carbon::create($r->year, $r->month)->format('M'), 'total' => (float)$r->total]);

        // ── Admission payments ───────────────────────────────────────
        $admissionFeeRevenue  = AdmissionPayment::where('status', 'success')->sum('amount');
        $admissionFeePending  = AdmissionPayment::where('status', 'pending')->count();
        $schoolFee            = (float) ($school?->admission_fee ?? 0);
        $admissionFeeTarget   = $schoolFee > 0 ? $admittedStudents * $schoolFee : 0;
        $admissionFeePercent  = $admissionFeeTarget > 0
            ? min(100, round(($admissionFeeRevenue / $admissionFeeTarget) * 100))
            : 0;
        $recentPayments       = AdmissionPayment::where('status', 'success')
            ->with('student')
            ->latest('paid_at')
            ->take(5)
            ->get();

        // ── Pending actions ──────────────────────────────────────────
        $actionDocsPending   = (int) ($studentCounts->pending ?? 0); // reuse existing count
        $actionRejectedStuck = \App\Models\Document::where('status', 'rejected')
            ->where('updated_at', '<', now()->subDays(3))
            ->distinct('student_id')->count('student_id');
        $actionNoClass       = Student::where('admission_status', 'admitted')
            ->whereNull('class_id')->count();
        $paidStudentIds      = AdmissionPayment::where('status', 'success')->pluck('student_id');
        $actionPaidNoForm    = Student::where('admission_status', 'form_pending')
            ->whereIn('id', $paidStudentIds)
            ->where('updated_at', '<', now()->subDays(7))
            ->count();

        // ── Houses ──────────────────────────────────────────────────
        $houses = House::withCount('students')->orderByDesc('students_count')->get();

        // ── Pending letters ─────────────────────────────────────────
        $pendingLetters = Letter::whereIn('status', ['received', 'under_review'])
            ->latest()->take(5)->get();

        // ── Recent students ─────────────────────────────────────────
        $recentStudents = Student::with(['class', 'program'])
            ->latest()->take(6)->get();

        // ── Attendance today (single query) ─────────────────────────
        $attendanceCounts = Attendance::whereDate('date', today())
            ->selectRaw("
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN status = 'absent'  THEN 1 ELSE 0 END) as absent_count
            ")->first();
        $presentToday = (int) $attendanceCounts->present_count;
        $absentToday  = (int) $attendanceCounts->absent_count;

        // ── Overdue books ────────────────────────────────────────────
        $overdueBooks = BookBorrowing::whereNull('returned_date')
            ->where('due_date', '<', today())->count();

        // ── Gender breakdown (sourced from $studentCounts above) ─────
        $genderBreakdown = [
            'male'   => (int) $studentCounts->male_count,
            'female' => (int) $studentCounts->female_count,
        ];

        // ── Enrollment by program (admitted only) ────────────────────
        $enrollmentByProgram = Student::where('admission_status', 'admitted')
            ->whereNotNull('program_id')
            ->selectRaw('program_id, COUNT(*) as count')
            ->groupBy('program_id')
            ->with('program')
            ->orderByDesc('count')
            ->get();

        // ── Enrollment by class ──────────────────────────────────────
        $enrollmentByClass = Student::where('is_active', true)
            ->whereNotNull('class_id')
            ->selectRaw('class_id, COUNT(*) as count')
            ->groupBy('class_id')
            ->with('class')
            ->orderByDesc('count')
            ->take(6)
            ->get();

        // ── Announcements ────────────────────────────────────────────
        $announcements = Announcement::where('published_at', '<=', now())
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('published_at')->take(3)->get();

        // ── Upcoming Events ──────────────────────────────────────────
        $upcomingEvents = \App\Models\SchoolEvent::where('event_date', '>=', today())
            ->orderBy('event_date')
            ->take(5)
            ->get();

        // ── Grade entry progress (active term) ───────────────────────
        $gradeProgress = ['pct' => 0, 'entered' => 0, 'enrolled' => 0, 'pending' => 0];
        if ($activeTerm) {
            $enrolledTotal = DB::table('student_subjects')
                ->join('students', 'students.id', '=', 'student_subjects.student_id')
                ->where('students.is_active', true)
                ->count();
            $enteredTotal = DB::table('grades')
                ->where('term_id', $activeTerm->id)
                ->where('academic_year_id', $activeYear?->id)
                ->count();
            $gradeProgress = [
                'enrolled' => $enrolledTotal,
                'entered'  => $enteredTotal,
                'pending'  => max(0, $enrolledTotal - $enteredTotal),
                'pct'      => $enrolledTotal > 0 ? (int) round($enteredTotal / $enrolledTotal * 100) : 0,
            ];
        }

        // ── Fee defaulters (active term) ─────────────────────────────
        $feeDefaulters = 0;
        if ($activeTerm) {
            $totalBilled = FeeSchedule::where('term_id', $activeTerm->id)
                ->where('is_active', true)->sum('amount');
            if ($totalBilled > 0) {
                $paidStudentIds = DB::table('finance_payments')
                    ->where('term_id', $activeTerm->id)
                    ->whereNotNull('student_id')
                    ->groupBy('student_id')
                    ->havingRaw('SUM(amount) >= ?', [$totalBilled])
                    ->pluck('student_id');
                $feeDefaulters = Student::where('is_active', true)
                    ->where('admission_status', 'admitted')
                    ->whereNotIn('id', $paidStudentIds)
                    ->count();
            }
        }

        return view('admin.dashboard.index', compact(
            'school', 'activeYear', 'activeTerm',
            'totalStudents', 'admittedStudents', 'pendingAdmissions', 'totalStaff',
            'pipeline',
            'docsForReview', 'pendingDocsCount',
            'termIncome', 'termExpense', 'termNet', 'monthlyIncome',
            'admissionFeeRevenue', 'recentPayments',
            'houses', 'pendingLetters',
            'recentStudents',
            'presentToday', 'absentToday',
            'overdueBooks', 'genderBreakdown',
            'admissionFeeRevenue', 'admissionFeePending', 'admissionFeeTarget', 'admissionFeePercent',
            'actionDocsPending', 'actionRejectedStuck', 'actionNoClass', 'actionPaidNoForm',
            'enrollmentByClass', 'enrollmentByProgram', 'announcements',
            'upcomingEvents', 'gradeProgress', 'feeDefaulters'
        ));
    }
}
