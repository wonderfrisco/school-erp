<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\FeePaymentController;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\BookBorrowing;
use App\Models\DisciplineRecord;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\ExeatRequest;
use App\Models\FeePaymentPlan;
use App\Models\FeeSchedule;
use App\Models\FinancePayment;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\HealthIncident;
use App\Models\HealthRecord;
use App\Models\HealthVisit;
use App\Models\PtaDonation;
use App\Models\PtaDue;
use App\Models\PtaDuePayment;
use App\Models\PtaExpense;
use App\Models\PtaMeeting;
use App\Models\PtaMeetingAttendance;
use App\Models\PtaMember;
use App\Models\PtaProject;
use App\Models\ReportCard;
use App\Models\SchoolEvent;
use App\Models\Student;
use App\Models\Term;
use App\Models\VaccinationRecord;
use App\Services\ExeatService;
use App\Services\PtaDuesPaymentService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;

class DashboardController extends Controller
{
    // ── CHILD MANAGEMENT ─────────────────────────────────────────────────
    private function getAllGuardians(): Collection
    {
        $userId = Auth::guard('parent_portal')->id();

        return Guardian::where('user_id', $userId)
            ->with(['student.school', 'student.class', 'student.house', 'student.academicYear'])
            ->orderBy('priority')->get();
    }

    private function getActiveGuardian(): Guardian
    {
        $guardians = $this->getAllGuardians();
        if ($guardians->isEmpty()) {
            abort(403, 'No linked children found.');
        }

        $activeId = Session::get('active_child_guardian_id', $guardians->first()->id);
        $guardian = $guardians->firstWhere('id', $activeId) ?? $guardians->first();

        // Ensure student is loaded with all relations
        $guardian->load([
            'student.school', 'student.class', 'student.house',
            'student.academicYear', 'student.guardians', 'student.subjects',
        ]);

        return $guardian;
    }

    public function switchChild(Request $request)
    {
        $guardianId = (int) $request->guardian_id;
        $userId = Auth::guard('parent_portal')->id();

        // Verify this guardian belongs to the current user (prevents cross-school access)
        $valid = Guardian::where('id', $guardianId)->where('user_id', $userId)->exists();
        if ($valid) {
            Session::put('active_child_guardian_id', $guardianId);
        }

        return redirect()->back();
    }

    // ── DASHBOARD ─────────────────────────────────────────────────────────
    public function index()
    {
        $allGuardians = $this->getAllGuardians();
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;
        $school = $student->school;

        $statusMap = [
            'imported' => ['Pending',       'amber', 1],
            'form_pending' => ['Form Pending',   'amber', 1],
            'form_completed' => ['Form Submitted', 'blue',  2],
            'documents_uploaded' => ['Under Review',   'violet', 2],
            'admitted' => ['Admitted',       'green', 4],
        ];
        [$statusLabel, $statusColor, $step] = $statusMap[$student->admission_status] ?? ['Unknown', 'gray', 0];

        $documentTypes = DocumentType::where('school_id', $student->school_id)->where('is_mandatory', true)->get();
        $uploadedDocs = Document::where('student_id', $student->id)->with('documentType')->get()->keyBy('document_type_id');
        $rejectedDocs = $uploadedDocs->filter(fn ($d) => $d->status === 'rejected');
        $approvedCount = $uploadedDocs->filter(fn ($d) => $d->status === 'approved')->count();
        $allApproved = $documentTypes->count() > 0 && $approvedCount >= $documentTypes->count();
        if ($rejectedDocs->count()) {
            $step = 2;
        }
        if ($allApproved && $student->admission_status !== 'admitted') {
            $step = 3;
        }

        $activeTerm = Term::where('school_id', $student->school_id)->where('is_active', true)->first();
        $recentGrades = Grade::where('student_id', $student->id)
            ->when($activeTerm, fn ($q) => $q->where('term_id', $activeTerm->id))
            ->with('subject')->orderByDesc('total_score')->take(5)->get();
        $avgScore = $recentGrades->count() ? round($recentGrades->avg('total_score'), 1) : null;

        $attendanceSummary = Attendance::where('student_id', $student->id)
            ->when($activeTerm, fn ($q) => $q->where('term_id', $activeTerm->id))
            ->selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');
        $totalDays = $attendanceSummary->sum();
        $presentDays = $attendanceSummary->get('present', 0);
        $attendancePct = $totalDays > 0 ? round($presentDays / $totalDays * 100) : null;

        $upcomingEvents = SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])->where('event_date', '>=', today())
            ->orderBy('event_date')->take(3)->get();

        $notifications = Announcement::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])->where('published_at', '<=', now())
            ->orderByDesc('published_at')->take(4)->get();

        // Fee balance
        $currency = $school->currency() ?? 'GHS';
        $feeSchedules = FeeSchedule::where('school_id', $student->school_id)
            ->where('class_id', $student->class_id)
            ->when($activeTerm, fn ($q) => $q->where('term_id', $activeTerm->id))
            ->get();
        $totalFees = $feeSchedules->sum('amount');
        $totalPaid = FinancePayment::where('student_id', $student->id)
            ->when($activeTerm, fn ($q) => $q->where('term_id', $activeTerm->id))
            ->whereNull('voided_at')
            ->sum('amount');
        $feeBalance = max(0, $totalFees - $totalPaid);

        // Discipline summary
        $disciplineCount = DisciplineRecord::where('student_id', $student->id)->count();
        $recentDiscipline = DisciplineRecord::where('student_id', $student->id)
            ->with('offense')->orderByDesc('incident_date')->take(3)->get();

        // Attendance breakdown for chart
        $absentDays = $attendanceSummary->get('absent', 0);
        $lateDays = $attendanceSummary->get('late', 0);

        return view('parent.dashboard', compact(
            'allGuardians', 'guardian', 'student', 'school',
            'statusLabel', 'statusColor', 'step',
            'documentTypes', 'uploadedDocs', 'rejectedDocs', 'approvedCount', 'allApproved',
            'recentGrades', 'avgScore', 'activeTerm',
            'attendanceSummary', 'totalDays', 'presentDays', 'attendancePct', 'absentDays', 'lateDays',
            'upcomingEvents', 'notifications',
            'currency', 'totalFees', 'totalPaid', 'feeBalance',
            'disciplineCount', 'recentDiscipline'
        ) + $this->ptaDuesView($school));
    }

    // ── WARD PROFILE ──────────────────────────────────────────────────────
    public function student()
    {
        $allGuardians = $this->getAllGuardians();
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;
        $student->load(['class', 'house', 'subjects', 'guardians', 'healthRecord', 'academicYear', 'school']);
        $school = $student->school;

        return view('parent.student', compact('allGuardians', 'guardian', 'student', 'school'));
    }

    // ── HEALTH RECORDS ────────────────────────────────────────────────────
    public function health()
    {
        $allGuardians = $this->getAllGuardians();
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;
        $school = $student->school;

        $health = HealthRecord::where('student_id', $student->id)->first();
        $sickBayVisits = HealthVisit::where('student_id', $student->id)
            ->orderByDesc('visit_date')->take(20)->get();
        $vaccinations = VaccinationRecord::where('student_id', $student->id)
            ->orderByDesc('date_given')->get();
        $incidents = HealthIncident::where('student_id', $student->id)
            ->orderByDesc('incident_datetime')->take(10)->get();

        return view('parent.health', compact('allGuardians', 'guardian', 'student', 'school', 'health', 'sickBayVisits', 'vaccinations', 'incidents'));
    }

    // ── DOCUMENTS ─────────────────────────────────────────────────────────
    public function documents()
    {
        $allGuardians = $this->getAllGuardians();
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;
        $school = $student->school;
        $documentTypes = DocumentType::where('school_id', $student->school_id)->get();
        $uploadedDocs = Document::where('student_id', $student->id)
            ->with('documentType')->orderByDesc('updated_at')->get()->keyBy('document_type_id');

        return view('parent.documents', compact('allGuardians', 'guardian', 'student', 'school', 'documentTypes', 'uploadedDocs'));
    }

    // ── RESULTS ───────────────────────────────────────────────────────────
    public function results(Request $request)
    {
        $allGuardians = $this->getAllGuardians();
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;
        $school = $student->school;
        $terms = Term::where('school_id', $student->school_id)->with('academicYear')->orderByDesc('id')->get();
        $selectedTerm = $request->term_id ? Term::find($request->term_id)
                      : Term::where('school_id', $student->school_id)->where('is_active', true)->first();
        // Only show grades if report card has been published for the selected term
        $published = $selectedTerm && ReportCard::where('student_id', $student->id)
            ->where('term_id', $selectedTerm->id)
            ->whereNotNull('published_at')
            ->exists();

        // Held back until library items are cleared (school setting, off by default).
        $withheld = $published ? app(\App\Services\LibraryClearanceService::class)->reportCardHold($student) : null;
        if ($withheld) $published = false;

        $grades = $published
            ? Grade::where('student_id', $student->id)
                ->where('term_id', $selectedTerm->id)
                ->with('subject')->orderBy('subject_id')->get()
            : collect();

        $avgScore = $grades->count() ? round($grades->avg('total_score'), 1) : null;
        $highest = $grades->count() ? $grades->max('total_score') : null;
        $lowest = $grades->count() ? $grades->min('total_score') : null;

        $progress = $published
            ? app(\App\Services\StudentProgressService::class)->history($student, $selectedTerm->id, 6)
            : [];

        return view('parent.results', compact('allGuardians', 'guardian', 'student', 'school', 'terms', 'selectedTerm', 'grades', 'avgScore', 'highest', 'lowest', 'published', 'withheld', 'progress'));
    }

    // ── ATTENDANCE ────────────────────────────────────────────────────────
    public function attendance(Request $request)
    {
        $allGuardians = $this->getAllGuardians();
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;
        $school = $student->school;
        $terms = Term::where('school_id', $student->school_id)->with('academicYear')->orderByDesc('id')->get();
        $selectedTerm = $request->term_id ? Term::find($request->term_id)
                      : Term::where('school_id', $student->school_id)->where('is_active', true)->first();
        $records = Attendance::where('student_id', $student->id)
            ->when($selectedTerm, fn ($q) => $q->where('term_id', $selectedTerm->id))
            ->orderByDesc('date')->get();
        $summary = $records->groupBy('status')->map->count();
        $total = $records->count();
        $pct = $total > 0 ? round($records->where('status', 'present')->count() / $total * 100) : 0;

        return view('parent.attendance', compact('allGuardians', 'guardian', 'student', 'school', 'terms', 'selectedTerm', 'records', 'summary', 'total', 'pct'));
    }

    // ── EVENTS ────────────────────────────────────────────────────────────
    public function events(Request $request)
    {
        $allGuardians = $this->getAllGuardians();
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;
        $school = $student->school;
        $now = now();
        $calYear = (int) $request->get('year', $now->year);
        $calMonth = (int) $request->get('month', $now->month);
        $upcoming = SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])->where('event_date', '>=', today())->orderBy('event_date')->get();
        $past = SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])->where('event_date', '<', today())->orderByDesc('event_date')->take(10)->get();
        $calEvents = SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])
            ->whereYear('event_date', $calYear)->whereMonth('event_date', $calMonth)
            ->get()->groupBy(fn ($e) => $e->event_date->day);
        $firstDay = Carbon::create($calYear, $calMonth, 1);
        $prevMonth = $firstDay->copy()->subMonth();
        $nextMonth = $firstDay->copy()->addMonth();
        $daysInMonth = $firstDay->daysInMonth;
        $startWeekday = $firstDay->dayOfWeek;

        return view('parent.events', compact(
            'allGuardians', 'guardian', 'student', 'school',
            'upcoming', 'past', 'calEvents', 'calYear', 'calMonth', 'firstDay',
            'daysInMonth', 'startWeekday', 'prevMonth', 'nextMonth'
        ));
    }

    // ── FEES ─────────────────────────────────────────────────────────────────

    public function fees(Request $request)
    {
        $allGuardians = $this->getAllGuardians();
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;
        $school = $student->school;
        $terms = Term::where('school_id', $student->school_id)
            ->with('academicYear')->orderByDesc('id')->get();
        $selectedTerm = $request->term_id
            ? Term::with('academicYear')->find($request->term_id)
            : Term::where('school_id', $student->school_id)->where('is_active', true)->first();

        $schedules = collect();
        $payments = collect();
        $totalBilled = 0;
        $totalPaid = 0;

        if ($selectedTerm && $student->class_id) {
            $schedules = FeeSchedule::where('term_id', $selectedTerm->id)
                ->where('is_active', true)
                ->where(fn ($q) => $q->where('class_id', $student->class_id)->orWhereNull('class_id'))
                ->with('feeCategory')
                ->get();

            $payments = FinancePayment::where('student_id', $student->id)
                ->where('term_id', $selectedTerm->id)
                ->with('category')
                ->orderByDesc('payment_date')
                ->get();

            $totalBilled = $schedules->sum('amount');
            $totalPaid = $payments->sum('amount');
        }

        $gateway = $school?->getSetting('default_payment_gateway', 'paystack') ?? 'paystack';
        $balance = max(0, $totalBilled - $totalPaid);

        $feeBreakdown = ($selectedTerm && $student->class_id)
            ? FeePaymentController::categoryBreakdown($student, $selectedTerm->id)
            : ['items' => [], 'totalBilled' => 0, 'totalPaid' => 0, 'balance' => 0];

        $activePlan = ($selectedTerm)
            ? FeePaymentPlan::where('student_id', $student->id)
                ->where('term_id', $selectedTerm->id)
                ->where('status', 'active')
                ->with(['tranches' => fn ($q) => $q->orderBy('tranche_number')])
                ->first()
            : null;

        return view('parent.fees', compact(
            'allGuardians', 'guardian', 'student', 'school',
            'terms', 'selectedTerm', 'schedules', 'payments', 'totalBilled', 'totalPaid',
            'gateway', 'balance', 'feeBreakdown', 'activePlan'
        ) + $this->ptaDuesView($school));
    }

    // ── CONTACT SCHOOL ────────────────────────────────────────────────────────
    public function contactSchool(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:150',
            'message' => 'required|string|max:500',
        ]);

        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;
        $school = $student->school;
        $user = Auth::guard('parent_portal')->user();

        try {
            Mail::send(
                'emails.parent-contact',
                [
                    'guardianName' => $guardian->name,
                    'guardianEmail' => $user->email,
                    'guardianPhone' => $guardian->phone_number,
                    'studentName' => $student->full_name,
                    'indexNumber' => $student->index_number,
                    'subject' => $request->subject,
                    'message' => $request->message,
                    'school' => $school,
                ],
                fn ($m) => $m
                    ->to($school->email ?? config('mail.from.address'))
                    ->subject("Parent Query: {$request->subject} — {$student->full_name}")
                    ->replyTo($user->email, $guardian->name)
            );
        } catch (\Throwable $e) {
            Log::warning('Parent contact email failed: '.$e->getMessage());
        }

        return back()->with('success', 'Your message has been sent to the school. They will respond to your email.');
    }

    // ── NOTIFICATIONS ─────────────────────────────────────────────────────
    public function notifications()
    {
        $allGuardians = $this->getAllGuardians();
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;
        $school = $student->school;
        $notifications = Announcement::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])->where('published_at', '<=', now())
            ->orderByDesc('published_at')->paginate(config('school-erp.pagination', 20));

        return view('parent.notifications', compact('allGuardians', 'guardian', 'student', 'school', 'notifications'));
    }

    // ── PTA ──────────────────────────────────────────────────────────
    public function pta()
    {
        $allGuardians = $this->getAllGuardians();
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;
        $user = Auth::guard('parent_portal')->user();

        $member = PtaMember::where('user_id', $user->id)->first();
        $duesBalance = $member?->owedDues() ?? collect();
        // Part payments count too, not only fully paid bills
        $duesPaid = $member ? (float) PtaDue::where('member_id', $member->id)->sum('paid_amount') : 0;

        // The next meeting this parent is invited to (meetings can invite only some groups)
        $nextMeeting = null;
        $rsvp = null;
        if ($member) {
            $audience = app(\App\Services\PtaAudienceService::class);
            $upcoming = PtaMeeting::where('school_id', $student->school_id)
                ->where('meeting_date', '>=', today())->whereIn('status', ['scheduled', 'ongoing'])->orderBy('meeting_date')->limit(10)->get();
            foreach ($upcoming as $m) {
                $row = PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $member->id)->first();
                if (! $row && $audience->invites($m, $member)) {
                    // joined the PTA, or started matching the groups, after the meeting was set up
                    $row = PtaMeetingAttendance::firstOrCreate(['meeting_id' => $m->id, 'member_id' => $member->id], ['token' => PtaMeetingAttendance::newToken()]);
                }
                if ($row) {
                    $nextMeeting = $m;
                    $rsvp = $row;
                    break;
                }
            }
            if ($rsvp && ! $rsvp->token) {
                $rsvp->update(['token' => PtaMeetingAttendance::newToken()]);
            }
        }

        // Minutes of meetings for everyone, and of the group meetings this parent was invited to
        $recentMeetings = PtaMeeting::where('school_id', $student->school_id)
            ->where('status', 'completed')
            ->where(fn ($q) => $q->whereNull('audience')->when($member, fn ($w) => $w->orWhereHas('attendances', fn ($a) => $a->where('member_id', $member->id))))
            ->orderByDesc('meeting_date')->limit(5)
            ->withCount('resolutions')
            ->with(['resolutions' => fn ($q) => $q->where('result', 'passed')])
            ->get();

        // This parent's own attendance at completed meetings
        $myAttendance = ['total' => 0, 'came' => 0];
        if ($member) {
            $rows = PtaMeetingAttendance::where('member_id', $member->id)
                ->whereHas('meeting', fn ($q) => $q->where('status', 'completed'))->get(['attended']);
            $myAttendance = ['total' => $rows->count(), 'came' => $rows->where('attended', true)->count()];
        }

        $projects = PtaProject::where('school_id', $student->school_id)->whereIn('status', ['active', 'approved'])->get();

        $totalDonations = (float) PtaDonation::where('school_id', $student->school_id)->sum('amount');
        $totalIncome = (float) PtaDue::where('school_id', $student->school_id)->sum('paid_amount') + $totalDonations;
        // Rejected expenses were never spent
        $totalExpense = (float) PtaExpense::where('school_id', $student->school_id)->where('approval_status', '!=', 'rejected')->sum('amount');

        // Payments with receipts, and an instalment plan if the school set one up
        $payments = $member ? app(\App\Services\PtaPaymentLedger::class)->history($member)->take(10) : collect();
        $plan = $member ? app(\App\Services\PtaInstalmentService::class)->active($member) : null;
        $planProgress = $plan ? app(\App\Services\PtaInstalmentService::class)->progress($plan) : null;

        return view('parent.pta', compact('allGuardians', 'guardian', 'student', 'member', 'duesBalance', 'duesPaid', 'nextMeeting', 'rsvp', 'recentMeetings', 'projects', 'totalIncome', 'totalExpense', 'totalDonations', 'myAttendance', 'payments', 'plan', 'planProgress'));
    }

    /** A receipt for one of the parent's own PTA payments. */
    public function ptaReceipt(PtaDuePayment $payment, \App\Services\PtaBillingService $billing)
    {
        $member = $this->ptaMember();
        abort_unless($member && (int) $payment->member_id === (int) $member->id && $payment->status !== 'pending' && $payment->status !== 'failed', 404);

        return view('pta.receipt', $billing->receipt($payment) + ['back' => route('parent.pta')]);
    }

    /** The parent's PTA statement: bills, payments and waivers. */
    public function ptaStatement(\App\Services\PtaBillingService $billing)
    {
        $member = $this->ptaMember();
        abort_unless($member, 404);

        return view('pta.statement', $billing->statement($member) + ['back' => route('parent.pta'), 'receiptUrl' => fn ($p) => route('parent.pta.receipt', $p)]);
    }

    /** The signed-in parent's PTA membership, if any. */
    private function ptaMember(): ?PtaMember
    {
        return PtaMember::where('user_id', Auth::guard('parent_portal')->id())->first();
    }

    /** PTA dues owed and whether they can be paid online, for the dues card. */
    private function ptaDuesView($school): array
    {
        return [
            'ptaDues' => $this->ptaMember()?->owedDues() ?? collect(),
            'ptaCanPay' => $school && app(PtaDuesPaymentService::class)->onlineEnabled($school),
        ];
    }

    /** Start a Paystack checkout for everything the parent owes the PTA. */
    public function ptaPay(PtaDuesPaymentService $payments)
    {
        $member = $this->ptaMember();
        abort_unless($member, 403);
        $school = \App\Models\School::find($member->school_id);

        $r = $payments->start($member, $school, Auth::guard('parent_portal')->user(), route('parent.pta.pay.callback'));

        return $r['url'] ? redirect()->away($r['url']) : back()->with('error', $r['error']);
    }

    /** Back from Paystack: the reference is only a hint; Paystack is asked whether it was paid. */
    public function ptaPayCallback(Request $request, PtaDuesPaymentService $payments)
    {
        $member = $this->ptaMember();
        $payment = $member ? PtaDuePayment::where('member_id', $member->id)
            ->where('reference', (string) ($request->query('reference') ?? $request->query('trxref')))->first() : null;
        if (! $payment) {
            return redirect()->route('parent.fees')->with('error', 'We could not find that payment. If money left your account, please contact the school.');
        }

        return match ($payments->settle($payment)) {
            'paid' => redirect()->route('parent.fees')->with('success', 'Thank you! Your PTA dues payment of '.school_currency().' '.number_format((float) $payment->amount, 2).' is confirmed. Receipt '.$payment->fresh()->receipt_number.'.'),
            'pending' => redirect()->route('parent.fees')->with('info', 'We are confirming your payment with Paystack. Your PTA dues will update shortly.'),
            default => redirect()->route('parent.fees')->with('error', 'The payment was not completed. You have not been charged; you can try again.'),
        };
    }

    public function ptaRsvp(Request $request)
    {
        $user = Auth::guard('parent_portal')->user();
        $member = PtaMember::where('user_id', $user->id)->first();
        if (! $member) {
            return back()->with('error', 'You are not a PTA member.');
        }

        $meeting = PtaMeeting::where('school_id', $member->school_id)->findOrFail($request->integer('meeting_id'));
        $school = \App\Models\School::find($member->school_id);
        if (! $school->ptaOption('portal_replies')) {
            return back()->with('error', 'Please reply using the link in your SMS invitation.');
        }
        $request->validate(['meeting_id' => 'required|integer', 'response' => 'required|in:yes,no'.($school->ptaOption('allow_maybe') ? ',maybe' : '')]);
        $invited = PtaMeetingAttendance::where('meeting_id', $meeting->id)->where('member_id', $member->id)->exists()
            || app(\App\Services\PtaAudienceService::class)->invites($meeting, $member);
        if (! $invited) {
            return back()->with('error', 'This meeting is for other parents.');
        }
        // Parents who joined after the meeting was scheduled have no attendance row yet
        $row = PtaMeetingAttendance::updateOrCreate(
            ['meeting_id' => $meeting->id, 'member_id' => $member->id],
            ['rsvp_status' => $request->response, 'rsvp_responded_at' => now()]
        );
        if (! $row->token) {
            $row->update(['token' => PtaMeetingAttendance::newToken()]);
        }

        return back()->with('success', 'RSVP updated.');
    }

    // ── Library ────────────────────────────────────────────────────────────

    public function library()
    {
        $allGuardians = $this->getAllGuardians();
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;

        $currentBooks = BookBorrowing::where('student_id', $student->id)
            ->whereNull('returned_date')->with('book')->orderBy('due_date')->get();

        $history = BookBorrowing::where('student_id', $student->id)
            ->with('book')->orderByDesc('borrowed_date')->limit(20)->get();

        $unpaidFines = BookBorrowing::where('student_id', $student->id)
            ->where('fine_amount', '>', 0)->where('fine_paid', false)->where('fine_waived', false)
            ->sum('fine_amount');

        return view('parent.library', compact('allGuardians', 'guardian', 'student', 'currentBooks', 'history', 'unpaidFines'));
    }

    // ── Exeat ─────────────────────────────────────────────────────────────

    public function exeatIndex()
    {
        $allGuardians = $this->getAllGuardians();
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;

        $exeats = ExeatRequest::where('student_id', $student->id)
            ->orderByDesc('created_at')->get();

        return view('parent.exeat', compact('allGuardians', 'guardian', 'student', 'exeats'));
    }

    public function exeatStore(Request $request)
    {
        $guardian = $this->getActiveGuardian();
        $student = $guardian->student;

        if (strtolower($student->status) !== 'boarding') {
            return back()->with('error', 'Exeat is only for boarding students.');
        }

        $data = $request->validate([
            'reason' => 'required|string|max:1000',
            'category' => 'required|in:medical,family,religious,personal,school_event',
            'urgency' => 'required|in:normal,urgent,emergency',
            'destination' => 'required|string|max:300',
            'guardian_contact' => 'required|string|max:20',
            'guardian_name' => 'nullable|string|max:200',
            'depart_date' => 'required|date|after_or_equal:today',
            'return_date' => 'required|date|after_or_equal:depart_date',
        ]);

        $service = new ExeatService;
        $user = Auth::guard('parent_portal')->user();
        $service->createRequest($data, $student, $user, 'parent_portal');

        return back()->with('success', 'Exeat request submitted on behalf of your ward.');
    }

    public function exeatShow(ExeatRequest $exeat)
    {
        $guardian = $this->getActiveGuardian();
        if ($exeat->student_id !== $guardian->student_id) {
            abort(403);
        }

        $allGuardians = $this->getAllGuardians();
        $student = $guardian->student;

        return view('parent.exeat-detail', compact('allGuardians', 'guardian', 'student', 'exeat'));
    }
}
