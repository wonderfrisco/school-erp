<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\FeePaymentController;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\DocumentType;
use App\Models\FeeSchedule;
use App\Models\FinancePayment;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\SchoolProspectus;
use App\Models\Term;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    private function getStudent(): Student
    {
        $user = auth('student_portal')->user();
        return Student::where('user_id', $user->id)
            ->with(['class','stream','house','academicYear','school','guardians','healthRecord'])
            ->firstOrFail();
    }

    private function getUser()
    {
        return auth('student_portal')->user();
    }

    public function index()
    {
        $student = $this->getStudent();
        $activeTerm = Term::where('is_active', true)->first();
        $resultsPublished = $activeTerm && ReportCard::where('student_id', $student->id)
            ->where('term_id', $activeTerm->id)
            ->whereNotNull('published_at')
            ->exists();

        $recentGrades = $resultsPublished
            ? Grade::where('student_id', $student->id)
                ->where('term_id', $activeTerm->id)
                ->with('subject')->orderByDesc('created_at')->take(5)->get()
            : collect();
        $attendanceSummary = Attendance::where('student_id', $student->id)
            ->where('term_id', $activeTerm?->id)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')->pluck('count', 'status');
        $announcements = Announcement::where('published_at', '<=', now())
            ->whereIn('audience', ['all','students'])
            ->orderByDesc('published_at')->take(3)->get();

        // Documents summary for dashboard card
        $uploadedDocs  = $student->documents ?? collect();

        // Open elections for voting widget — admitted students only
        $openElections = $student->admission_status === \App\Enums\AdmissionStatus::Admitted->value
            ? \App\Models\Vote::where('is_open', true)->with('positions.candidates')->take(2)->get()
            : collect();
        $documentTypes = \App\Models\DocumentType::where('school_id', $student->school_id)
            ->where('is_active', true)->get();
        try {
            $unreadNotifications = $student->user?->unreadNotifications()->count() ?? 0;
        } catch (\Throwable) {
            $unreadNotifications = 0;
        }

        // Rejected documents for dashboard alert
        $rejectedDocs = \App\Models\Document::where('student_id', $student->id)
            ->where('status', 'rejected')
            ->with('documentType')
            ->get();

        $approvedCount   = \App\Models\Document::where('student_id', $student->id)
            ->where('status', 'approved')->count();
        $requiredTotal   = \App\Models\DocumentType::where('school_id', $student->school_id)
            ->where('is_mandatory', true)->count();
        $allDocsApproved = $requiredTotal > 0 && $approvedCount >= $requiredTotal;

        return view('student.dashboard', compact(
            'student','activeTerm','recentGrades','attendanceSummary',
            'announcements','unreadNotifications','uploadedDocs','documentTypes','openElections',
            'rejectedDocs','approvedCount','allDocsApproved'
        ));
    }

    public function grades(Request $request)
    {
        $student = $this->getStudent();
        $terms   = Term::with('academicYear')->orderByDesc('id')->get();
        $selectedTerm = $request->term_id ? Term::find($request->term_id) : Term::where('is_active',true)->first();

        // Only show grades if report card has been published for the selected term
        $published = $selectedTerm && ReportCard::where('student_id', $student->id)
            ->where('term_id', $selectedTerm->id)
            ->whereNotNull('published_at')
            ->exists();

        $grades          = collect();
        $studentSubjects = collect();
        $classPosition   = null;

        if ($published) {
            $grades = Grade::where('student_id', $student->id)
                ->where('term_id', $selectedTerm->id)
                ->with('subject')
                ->orderBy('subject_id')
                ->get();

            $studentSubjects = \App\Models\StudentSubject::where('student_id', $student->id)
                ->with('subject')
                ->get();

            $classAggregates = Grade::where('class_id', $student->class_id)
                ->where('term_id', $selectedTerm->id)
                ->selectRaw('student_id, SUM(total_score) as agg')
                ->groupBy('student_id')
                ->orderByDesc('agg')->pluck('agg', 'student_id');

            $myAgg = $classAggregates->get($student->id);
            if ($myAgg !== null) {
                $classPosition = $classAggregates->filter(fn($a) => $a > $myAgg)->count() + 1;
            }
        }

        return view('student.grades', compact('student', 'terms', 'selectedTerm', 'grades', 'classPosition', 'published'));
    }

    public function attendance(Request $request)
    {
        $student = $this->getStudent();
        $terms   = Term::with('academicYear')->orderByDesc('id')->get();
        $selectedTerm = $request->term_id ? Term::find($request->term_id) : Term::where('is_active',true)->first();

        $records = Attendance::where('student_id', $student->id)
            ->when($selectedTerm, fn($q) => $q->where('term_id', $selectedTerm->id))
            ->orderByDesc('date')->get();

        $summary = $records->groupBy('status')->map->count();

        return view('student.attendance', compact('student','terms','selectedTerm','records','summary'));
    }

    public function timetable()
    {
        $student = $this->getStudent();
        $periods = \App\Models\TimetablePeriod::where('is_active', true)->orderBy('sort_order')->get();
        $days    = \App\Models\TimetableSlot::activeDays();
        $slots   = collect();
        $termId  = \App\Models\Term::where('is_active', true)->value('id');

        if ($student->class_id) {
            $slots = \App\Models\TimetableSlot::where('class_id', $student->class_id)
                ->where('school_id', $student->school_id)
                ->when($termId, fn($q) => $q->where(fn($q2) => $q2->where('term_id', $termId)->orWhereNull('term_id')))
                ->with(['period', 'subject', 'teacher'])
                ->get()
                ->groupBy(fn($s) => $s->period_id . '-' . $s->day);
        }

        return view('student.timetable', compact('student', 'periods', 'days', 'slots'));
    }

    public function fees(Request $request)
    {
        $student = $this->getStudent();
        $terms   = Term::with('academicYear')->orderByDesc('id')->get();
        $selectedTerm = $request->term_id
            ? Term::with('academicYear')->find($request->term_id)
            : Term::where('is_active', true)->first();

        $schedules      = collect();
        $payments       = collect();
        $onlinePayments = collect();
        $totalBilled    = 0;
        $totalPaid      = 0;

        if ($selectedTerm && $student->class_id) {
            $schedules = FeeSchedule::where('term_id', $selectedTerm->id)
                ->where('is_active', true)
                ->where(fn($q) => $q->where('class_id', $student->class_id)->orWhereNull('class_id'))
                ->with('feeCategory')
                ->get();

            $payments = FinancePayment::where('student_id', $student->user_id ?? $student->id)
                ->where('term_id', $selectedTerm->id)
                ->whereNull('fee_payment_id')
                ->with('category')
                ->active()
                ->orderByDesc('payment_date')
                ->get();

            $onlinePayments = \App\Models\FeePayment::where('student_id', $student->id)
                ->where('term_id', $selectedTerm->id)
                ->where('status', 'success')
                ->orderByDesc('paid_at')
                ->get();

            $totalBilled = $schedules->sum('amount');
            $totalPaid   = $payments->sum('amount') + $onlinePayments->sum('amount');
        }

        $school  = $student->school;
        $gateway = $school?->getSetting('default_payment_gateway', 'paystack') ?? 'paystack';

        $feeBreakdown = ($selectedTerm && $student->class_id)
            ? FeePaymentController::categoryBreakdown($student, $selectedTerm->id)
            : ['items' => [], 'totalBilled' => 0, 'totalPaid' => 0, 'balance' => 0];

        return view('student.fees', compact(
            'student', 'terms', 'selectedTerm',
            'schedules', 'payments', 'onlinePayments',
            'totalBilled', 'totalPaid', 'gateway', 'feeBreakdown'
        ));
    }

    public function documents()
    {
        $student  = $this->getStudent();
        $docTypes = DocumentType::where('school_id', $student->school_id)
            ->where('is_active', true)->orderBy('name')->get();
        $documents = $student->documents()->with('documentType')->get();

        return view('student.documents', compact('student','docTypes','documents'));
    }

    public function uploadDocument(Request $request)
    {
        try {
            $user = auth('student_portal')->user();
            if (!$user) {
                return back()->withErrors(['file' => 'Session expired. Please log in again.']);
            }

            $student = Student::where('user_id', $user->id)->firstOrFail();

            $request->validate([
                'file'             => 'required|file|mimes:pdf|max:10240',
                'document_type_id' => 'required|exists:document_types,id',
            ]);

            $file = $request->file('file');
            $dir  = "documents/{$student->school_id}/students/{$student->id}";

            // Ensure storage directory exists
            \Illuminate\Support\Facades\Storage::disk('private')->makeDirectory($dir);

            $path = $file->store($dir, 'private');

            if (!$path) {
                return back()->withErrors(['file' => 'File could not be stored. Check storage permissions.']);
            }

            // Delete old file from storage if replacing
            $existing = \App\Models\Document::where('student_id', $student->id)
                ->where('document_type_id', (int) $request->document_type_id)
                ->first();
            if ($existing && $existing->file_path && $existing->file_path !== $path) {
                \Illuminate\Support\Facades\Storage::disk('private')->delete($existing->file_path);
            }

            $existingDoc = \App\Models\Document::where('student_id', $student->id)
                ->where('document_type_id', (int) $request->document_type_id)->first();
            $isReupload = $existingDoc && in_array($existingDoc->status, ['rejected', 'approved', 'pending']);

            \App\Models\Document::updateOrCreate(
                [
                    'student_id'       => $student->id,
                    'document_type_id' => (int) $request->document_type_id,
                ],
                [
                    'school_id'         => $student->school_id,
                    'file_path'         => $path,
                    'original_filename' => $file->getClientOriginalName(),
                    'mime_type'         => $file->getMimeType(),
                    'file_size'         => $file->getSize(),
                    'status'            => 'pending',
                    'rejection_note'    => null,
                    'reviewed_by'       => null,
                    'reviewed_at'       => null,
                    'uploaded_by'       => $user->id,
                    'upload_count'      => $isReupload ? ($existingDoc->upload_count + 1) : 1,
                ]
            );

            // Update admission status
            $requiredCount = \App\Models\DocumentType::where('school_id', $student->school_id)
                ->where('is_mandatory', true)->count();
            $uploadedCount = \App\Models\Document::where('student_id', $student->id)->count();

            if ($uploadedCount >= $requiredCount && in_array($student->admission_status, ['form_completed', 'form_pending'])
                && $student->admission_status !== 'admitted') {
                $student->update(['admission_status' => 'documents_uploaded']);
            }

            return back()->with('success', 'Document uploaded successfully. It will be reviewed shortly.');

        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Document upload failed', [
                'error'   => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
                'user_id' => auth('student_portal')->id(),
            ]);
            return back()->withErrors(['file' => 'Upload failed: ' . $e->getMessage()]);
        }
    }

    public function profile()
    {
        $student = $this->getStudent();
        return view('student.profile', compact('student'));
    }

    public function profilePdf()
    {
        $user    = auth('student_portal')->user();
        $student = Student::where('user_id', $user->id)
            ->with(['class','stream','house','academicYear','guardians','healthRecord','school'])
            ->firstOrFail();
        $school = $student->school;

        $pdf = Pdf::loadView('student.personal-record-pdf', compact('student','school'))
            ->setPaper('A4', 'portrait');

        $filename = 'Personal_Record_' . str_replace([' ','/'], '_', strtoupper($student->full_name)) . '.pdf';
        return $pdf->download($filename);
    }

    public function notifications()
    {
        $student       = $this->getStudent();
        $user          = $student->user;
        try {
            $notifications = $user ? $user->notifications()->latest()->take(30)->get() : collect();
        } catch (\Throwable) {
            $notifications = collect();
        }
        $announcements = Announcement::where('published_at', '<=', now())
            ->whereIn('audience', ['all','students'])
            ->orderByDesc('published_at')->take(5)->get();

        // Mark as read
        try { $user?->unreadNotifications()->update(['read_at' => now()]); } catch (\Throwable) {}

        return view('student.notifications', compact('student','notifications','announcements'));
    }

    public function markAllNotificationsRead()
    {
        $student = $this->getStudent();

        $announcementIds = \App\Models\Announcement::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])
            ->where('published_at', '<=', now())
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->pluck('id');

        foreach ($announcementIds as $id) {
            \DB::table('student_notification_reads')->insertOrIgnore([
                'student_id'      => $student->id,
                'announcement_id' => $id,
                'read_at'         => now(),
            ]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function events()
    {
        $student = $this->getStudent();

        $now      = now();
        $upcoming = \App\Models\SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])
            ->where('event_date', '>=', today())
            ->orderBy('event_date')
            ->get();

        $past = \App\Models\SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])
            ->where('event_date', '<', today())
            ->orderByDesc('event_date')
            ->take(10)
            ->get();

        // Calendar: current month events
        $calYear  = request('year',  $now->year);
        $calMonth = request('month', $now->month);
        $calEvents = \App\Models\SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])
            ->whereYear('event_date', $calYear)
            ->whereMonth('event_date', $calMonth)
            ->get()
            ->groupBy(fn($e) => $e->event_date->day);

        $firstDay     = \Carbon\Carbon::create($calYear, $calMonth, 1);
        $daysInMonth  = $firstDay->daysInMonth;
        $startWeekday = $firstDay->dayOfWeek; // 0=Sun
        $prevMonth    = $firstDay->copy()->subMonth();
        $nextMonth    = $firstDay->copy()->addMonth();

        return view('student.events', compact(
            'student', 'upcoming', 'past', 'calEvents',
            'calYear', 'calMonth', 'firstDay', 'daysInMonth', 'startWeekday',
            'prevMonth', 'nextMonth'
        ));
    }

    public function eventsCalendarData()
    {
        $student  = $this->getStudent();
        $year     = request('year',  now()->year);
        $month    = request('month', now()->month);

        $events = \App\Models\SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])
            ->whereYear('event_date', $year)
            ->whereMonth('event_date', $month)
            ->get(['id','title','event_date','event_type','color','venue']);

        return response()->json($events->map(fn($e) => [
            'id'    => $e->id,
            'title' => $e->title,
            'date'  => $e->event_date->format('Y-m-d'),
            'day'   => $e->event_date->day,
            'type'  => $e->event_type,
            'color' => $e->color ?? 'emerald',
            'venue' => $e->venue,
        ]));
    }

    public function serveStudentDocument(\App\Models\Document $document)
    {
        $student = $this->getStudent();

        // Ensure the document belongs to this student
        if ($document->student_id !== $student->id) {
            abort(403);
        }

        $path = storage_path('app/private/' . $document->file_path);
        if (!file_exists($path)) {
            $path = storage_path('app/' . $document->file_path);
        }
        if (!file_exists($path)) {
            abort(404, 'Document not found.');
        }

        return response()->file($path, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . ($document->original_filename ?? 'document.pdf') . '"',
        ]);
    }

    public function markOneRead(int $id)
    {
        $student = $this->getStudent();

        \DB::table('student_notification_reads')->insertOrIgnore([
            'student_id'      => $student->id,
            'announcement_id' => $id,
            'read_at'         => now(),
        ]);

        return back();
    }

    public function downloads()
    {
        $student = $this->getStudent();

        // Match prospectus by student's boarding status and gender
        $boardingType = strtolower($student->status ?? 'day') === 'boarding' ? 'boarding' : 'day';
        $genderId     = $student->gender_id;

        $prospectus = SchoolProspectus::where('school_id', $student->school_id)
            ->where('boarding_type', $boardingType)
            ->where('gender_id', $genderId)
            ->first();

        // Fallback: try to find a prospectus for same status but any gender
        if (!$prospectus && $genderId) {
            $prospectus = SchoolProspectus::where('school_id', $student->school_id)
                ->where('boarding_type', $boardingType)
                ->first();
        }

        $downloads = $student->downloads()
            ->where('is_visible', true)
            ->get()
            ->keyBy('download_type');

        return view('student.downloads', compact('student', 'downloads', 'prospectus'));
    }

    public function serveProspectus()
    {
        $student  = $this->getStudent();
        $boardingType = strtolower($student->status ?? 'day') === 'boarding' ? 'boarding' : 'day';
        $genderId     = $student->gender_id;

        $prospectus = SchoolProspectus::where('school_id', $student->school_id)
            ->where('boarding_type', $boardingType)
            ->where('gender_id', $genderId)
            ->first()
            ?? SchoolProspectus::where('school_id', $student->school_id)
                ->where('boarding_type', $boardingType)
                ->first();

        if (!$prospectus || !\Illuminate\Support\Facades\Storage::disk('private')->exists($prospectus->file_path)) {
            return back()->withErrors(['error' => 'Prospectus not available yet.']);
        }

        $disk = \Illuminate\Support\Facades\Storage::disk('private');
        return response()->stream(function () use ($disk, $prospectus) {
            $stream = $disk->readStream($prospectus->file_path);
            fpassthru($stream);
            if (is_resource($stream)) fclose($stream);
        }, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="school-prospectus.pdf"',
            'Cache-Control'       => 'private, max-age=300',
        ]);
    }


    public function admissionLetterPdf()
    {
        $user    = auth('student_portal')->user();
        $student = Student::where('user_id', $user->id)
            ->with(['class','stream','house','guardians','healthRecord','academicYear','school'])
            ->firstOrFail();
        $school = \App\Models\School::find($student->school_id); // fresh load for signature_path
        $academicYear = $student->academicYear?->name ?? date('Y').'/'.(date('Y')+1);
        $admittedAt   = $student->admitted_at ?? now();
        $abbr         = \App\Services\StudentIdService::schoolAbbreviation($school->name ?? '');
        $ref          = $abbr . '/AD' . $student->id . '/' . $admittedAt->format('m') . '/' . $admittedAt->format('y');

        $tpl          = \App\Services\AdmissionLetterService::resolveTemplate($school->id);
        $renderedBody = \App\Services\AdmissionLetterService::render($tpl['body'], $student, $school, $academicYear, $ref);

        $pdf = Pdf::loadView(
            'admin.admission.admission-letter-pdf',
            compact('student', 'school', 'academicYear', 'ref') + [
                'salutation'   => $tpl['salutation'],
                'renderedBody' => $renderedBody,
                'closing'      => $tpl['closing'],
                'showBorder'   => $tpl['show_border'] ?? true,
            ]
        )->setPaper('A4', 'portrait');

        $filename = 'Admission_Letter_' . str_replace([' ','/'], '_', strtoupper($student->full_name)) . '.pdf';
        return $pdf->download($filename);
    }

    public function serveDownload(\App\Models\StudentDownload $download)
    {
        $student = $this->getStudent();
        if ($download->student_id !== $student->id) abort(403);
        if (!$download->is_visible) abort(404);

        $disk = \Illuminate\Support\Facades\Storage::disk('private');
        if (!$disk->exists($download->file_path)) abort(404);

        return response()->stream(function () use ($disk, $download) {
            $stream = $disk->readStream($download->file_path);
            fpassthru($stream);
            if (is_resource($stream)) fclose($stream);
        }, 200, [
            'Content-Type'        => $download->mime_type ?? 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . ($download->file_name ?? basename($download->file_path)) . '"',
            'Cache-Control'       => 'private, max-age=300',
        ]);
    }

}
