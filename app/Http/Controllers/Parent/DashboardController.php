<?php
namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\{Guardian, Student, Document, DocumentType, Announcement,
                Grade, Attendance, SchoolEvent, Term, HealthRecord, ReportCard,
                FeeSchedule, FinancePayment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Session};

class DashboardController extends Controller
{
    // ── CHILD MANAGEMENT ─────────────────────────────────────────────────
    private function getAllGuardians(): \Illuminate\Database\Eloquent\Collection
    {
        $userId = Auth::guard('parent_portal')->id();
        return Guardian::where('user_id', $userId)
            ->with(['student.school','student.class','student.house','student.academicYear'])
            ->orderBy('priority')->get();
    }

    private function getActiveGuardian(): Guardian
    {
        $guardians = $this->getAllGuardians();
        if ($guardians->isEmpty()) abort(403, 'No linked children found.');

        $activeId = Session::get('active_child_guardian_id', $guardians->first()->id);
        $guardian = $guardians->firstWhere('id', $activeId) ?? $guardians->first();

        // Ensure student is loaded with all relations
        $guardian->load([
            'student.school','student.class','student.house',
            'student.academicYear','student.guardians','student.subjects',
        ]);
        return $guardian;
    }

    public function switchChild(Request $request)
    {
        $guardianId = (int) $request->guardian_id;
        $userId     = Auth::guard('parent_portal')->id();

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
        $guardian     = $this->getActiveGuardian();
        $student      = $guardian->student;
        $school       = $student->school;

        $statusMap = [
            'imported'           => ['Pending',       'amber', 1],
            'form_pending'       => ['Form Pending',   'amber', 1],
            'form_completed'     => ['Form Submitted', 'blue',  2],
            'documents_uploaded' => ['Under Review',   'violet',2],
            'admitted'           => ['Admitted',       'green', 4],
        ];
        [$statusLabel, $statusColor, $step] = $statusMap[$student->admission_status] ?? ['Unknown','gray',0];

        $documentTypes = DocumentType::where('school_id', $student->school_id)->where('is_mandatory',true)->get();
        $uploadedDocs  = Document::where('student_id', $student->id)->with('documentType')->get()->keyBy('document_type_id');
        $rejectedDocs  = $uploadedDocs->filter(fn($d) => $d->status === 'rejected');
        $approvedCount = $uploadedDocs->filter(fn($d) => $d->status === 'approved')->count();
        $allApproved   = $documentTypes->count() > 0 && $approvedCount >= $documentTypes->count();
        if ($rejectedDocs->count()) { $step = 2; }
        if ($allApproved && $student->admission_status !== 'admitted') { $step = 3; }

        $activeTerm   = Term::where('school_id', $student->school_id)->where('is_active',true)->first();
        $recentGrades = Grade::where('student_id', $student->id)
            ->when($activeTerm, fn($q) => $q->where('term_id', $activeTerm->id))
            ->with('subject')->orderByDesc('total_score')->take(5)->get();
        $avgScore = $recentGrades->count() ? round($recentGrades->avg('total_score'), 1) : null;

        $attendanceSummary = Attendance::where('student_id', $student->id)
            ->when($activeTerm, fn($q) => $q->where('term_id', $activeTerm->id))
            ->selectRaw('status, count(*) as count')->groupBy('status')->pluck('count','status');
        $totalDays    = $attendanceSummary->sum();
        $presentDays  = $attendanceSummary->get('present', 0);
        $attendancePct= $totalDays > 0 ? round($presentDays / $totalDays * 100) : null;

        $upcomingEvents = SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all','students'])->where('event_date','>=',today())
            ->orderBy('event_date')->take(3)->get();

        $notifications = Announcement::where('school_id', $student->school_id)
            ->whereIn('audience', ['all','students'])->where('published_at','<=',now())
            ->orderByDesc('published_at')->take(4)->get();

        return view('parent.dashboard', compact(
            'allGuardians','guardian','student','school',
            'statusLabel','statusColor','step',
            'documentTypes','uploadedDocs','rejectedDocs','approvedCount','allApproved',
            'recentGrades','avgScore','activeTerm',
            'attendanceSummary','totalDays','presentDays','attendancePct',
            'upcomingEvents','notifications'
        ));
    }

    // ── WARD PROFILE ──────────────────────────────────────────────────────
    public function student()
    {
        $allGuardians = $this->getAllGuardians();
        $guardian     = $this->getActiveGuardian();
        $student      = $guardian->student;
        $student->load(['class','house','subjects','guardians','healthRecord','academicYear','school']);
        $school = $student->school;
        return view('parent.student', compact('allGuardians','guardian','student','school'));
    }

    // ── HEALTH RECORDS ────────────────────────────────────────────────────
    public function health()
    {
        $allGuardians = $this->getAllGuardians();
        $guardian     = $this->getActiveGuardian();
        $student      = $guardian->student;
        $school       = $student->school;

        $health      = HealthRecord::where('student_id', $student->id)->first();
        $sickBayVisits = \App\Models\SickBayVisit::where('student_id', $student->id)
            ->orderByDesc('visit_date')->take(10)->get();

        return view('parent.health', compact('allGuardians','guardian','student','school','health','sickBayVisits'));
    }

    // ── DOCUMENTS ─────────────────────────────────────────────────────────
    public function documents()
    {
        $allGuardians  = $this->getAllGuardians();
        $guardian      = $this->getActiveGuardian();
        $student       = $guardian->student;
        $school        = $student->school;
        $documentTypes = DocumentType::where('school_id', $student->school_id)->get();
        $uploadedDocs  = Document::where('student_id', $student->id)
            ->with('documentType')->orderByDesc('updated_at')->get()->keyBy('document_type_id');
        return view('parent.documents', compact('allGuardians','guardian','student','school','documentTypes','uploadedDocs'));
    }

    // ── RESULTS ───────────────────────────────────────────────────────────
    public function results(Request $request)
    {
        $allGuardians = $this->getAllGuardians();
        $guardian     = $this->getActiveGuardian();
        $student      = $guardian->student;
        $school       = $student->school;
        $terms        = Term::where('school_id', $student->school_id)->with('academicYear')->orderByDesc('id')->get();
        $selectedTerm = $request->term_id ? Term::find($request->term_id)
                      : Term::where('school_id', $student->school_id)->where('is_active',true)->first();
        // Only show grades if report card has been published for the selected term
        $published = $selectedTerm && ReportCard::where('student_id', $student->id)
            ->where('term_id', $selectedTerm->id)
            ->whereNotNull('published_at')
            ->exists();

        $grades   = $published
            ? Grade::where('student_id', $student->id)
                ->where('term_id', $selectedTerm->id)
                ->with('subject')->orderBy('subject_id')->get()
            : collect();

        $avgScore = $grades->count() ? round($grades->avg('total_score'), 1) : null;
        $highest  = $grades->count() ? $grades->max('total_score') : null;
        $lowest   = $grades->count() ? $grades->min('total_score') : null;

        return view('parent.results', compact('allGuardians','guardian','student','school','terms','selectedTerm','grades','avgScore','highest','lowest','published'));
    }

    // ── ATTENDANCE ────────────────────────────────────────────────────────
    public function attendance(Request $request)
    {
        $allGuardians = $this->getAllGuardians();
        $guardian     = $this->getActiveGuardian();
        $student      = $guardian->student;
        $school       = $student->school;
        $terms        = Term::where('school_id', $student->school_id)->with('academicYear')->orderByDesc('id')->get();
        $selectedTerm = $request->term_id ? Term::find($request->term_id)
                      : Term::where('school_id', $student->school_id)->where('is_active',true)->first();
        $records  = Attendance::where('student_id', $student->id)
            ->when($selectedTerm, fn($q) => $q->where('term_id', $selectedTerm->id))
            ->orderByDesc('date')->get();
        $summary  = $records->groupBy('status')->map->count();
        $total    = $records->count();
        $pct      = $total > 0 ? round($records->where('status','present')->count() / $total * 100) : 0;
        return view('parent.attendance', compact('allGuardians','guardian','student','school','terms','selectedTerm','records','summary','total','pct'));
    }

    // ── EVENTS ────────────────────────────────────────────────────────────
    public function events(Request $request)
    {
        $allGuardians = $this->getAllGuardians();
        $guardian     = $this->getActiveGuardian();
        $student      = $guardian->student;
        $school       = $student->school;
        $now          = now();
        $calYear      = (int) $request->get('year',  $now->year);
        $calMonth     = (int) $request->get('month', $now->month);
        $upcoming     = SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all','students'])->where('event_date','>=',today())->orderBy('event_date')->get();
        $past         = SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all','students'])->where('event_date','<',today())->orderByDesc('event_date')->take(10)->get();
        $calEvents    = SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all','students'])
            ->whereYear('event_date',$calYear)->whereMonth('event_date',$calMonth)
            ->get()->groupBy(fn($e) => $e->event_date->day);
        $firstDay     = \Carbon\Carbon::create($calYear, $calMonth, 1);
        $prevMonth    = $firstDay->copy()->subMonth();
        $nextMonth    = $firstDay->copy()->addMonth();
        $daysInMonth  = $firstDay->daysInMonth;
        $startWeekday = $firstDay->dayOfWeek;
        return view('parent.events', compact(
            'allGuardians','guardian','student','school',
            'upcoming','past','calEvents','calYear','calMonth','firstDay',
            'daysInMonth','startWeekday','prevMonth','nextMonth'
        ));
    }

    // ── FEES ─────────────────────────────────────────────────────────────────

    public function fees(Request $request)
    {
        $allGuardians = $this->getAllGuardians();
        $guardian     = $this->getActiveGuardian();
        $student      = $guardian->student;
        $school       = $student->school;
        $terms        = Term::where('school_id', $student->school_id)
            ->with('academicYear')->orderByDesc('id')->get();
        $selectedTerm = $request->term_id
            ? Term::with('academicYear')->find($request->term_id)
            : Term::where('school_id', $student->school_id)->where('is_active', true)->first();

        $schedules   = collect();
        $payments    = collect();
        $totalBilled = 0;
        $totalPaid   = 0;

        if ($selectedTerm && $student->class_id) {
            $schedules = FeeSchedule::where('term_id', $selectedTerm->id)
                ->where('is_active', true)
                ->where(fn($q) => $q->where('class_id', $student->class_id)->orWhereNull('class_id'))
                ->with('feeCategory')
                ->get();

            $payments = FinancePayment::where('student_id', $student->id)
                ->where('term_id', $selectedTerm->id)
                ->with('category')
                ->orderByDesc('payment_date')
                ->get();

            $totalBilled = $schedules->sum('amount');
            $totalPaid   = $payments->sum('amount');
        }

        return view('parent.fees', compact(
            'allGuardians', 'guardian', 'student', 'school',
            'terms', 'selectedTerm', 'schedules', 'payments', 'totalBilled', 'totalPaid'
        ));
    }

    // ── CONTACT SCHOOL ────────────────────────────────────────────────────────
    public function contactSchool(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:150',
            'message' => 'required|string|max:500',
        ]);

        $guardian = $this->getActiveGuardian();
        $student  = $guardian->student;
        $school   = $student->school;
        $user     = Auth::guard('parent_portal')->user();

        try {
            \Illuminate\Support\Facades\Mail::send(
                'emails.parent-contact',
                [
                    'guardianName' => $guardian->name,
                    'guardianEmail'=> $user->email,
                    'guardianPhone'=> $guardian->phone_number,
                    'studentName'  => $student->full_name,
                    'indexNumber'  => $student->index_number,
                    'subject'      => $request->subject,
                    'message'      => $request->message,
                    'school'       => $school,
                ],
                fn($m) => $m
                    ->to($school->email ?? config('mail.from.address'))
                    ->subject("Parent Query: {$request->subject} — {$student->full_name}")
                    ->replyTo($user->email, $guardian->name)
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Parent contact email failed: " . $e->getMessage());
        }

        return back()->with('success', 'Your message has been sent to the school. They will respond to your email.');
    }

    // ── NOTIFICATIONS ─────────────────────────────────────────────────────
    public function notifications()
    {
        $allGuardians  = $this->getAllGuardians();
        $guardian      = $this->getActiveGuardian();
        $student       = $guardian->student;
        $school        = $student->school;
        $notifications = Announcement::where('school_id', $student->school_id)
            ->whereIn('audience', ['all','students'])->where('published_at','<=',now())
            ->orderByDesc('published_at')->paginate(config('school-erp.pagination', 20));
        return view('parent.notifications', compact('allGuardians','guardian','student','school','notifications'));
    }
}
