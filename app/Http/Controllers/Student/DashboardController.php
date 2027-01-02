<?php

namespace App\Http\Controllers\Student;

use App\Enums\AdmissionStatus;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\FeePayment;
use App\Models\FeePaymentPlan;
use App\Models\FeeSchedule;
use App\Models\FinancePayment;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolEvent;
use App\Models\SchoolProspectus;
use App\Models\Student;
use App\Models\StudentDownload;
use App\Models\StudentPlannerTask;
use App\Models\StudentSubject;
use App\Models\Term;
use App\Models\TimetablePeriod;
use App\Models\TimetableSlot;
use App\Models\Vote;
use App\Services\AdmissionLetterService;
use App\Services\StudentIdService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DashboardController extends BaseStudentPortalController
{
    protected array $studentRelations = ['class', 'stream', 'house', 'academicYear', 'school', 'guardians', 'healthRecord'];

    public function index()
    {
        $student = $this->getStudent();
        $activeTerm = Term::where('is_active', true)->first();
        $resultsPublished = $activeTerm && ReportCard::where('student_id', $student->id)
            ->where('term_id', $activeTerm->id)
            ->whereNotNull('published_at')
            ->exists()
            && app(\App\Services\LibraryClearanceService::class)->reportCardHold($student) === null;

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
            ->whereIn('audience', ['all', 'students'])
            ->orderByDesc('published_at')->take(3)->get();

        // Documents summary for dashboard card
        $uploadedDocs = $student->documents ?? collect();

        // Open elections for voting widget — admitted students only
        $openElections = $student->admission_status === AdmissionStatus::Admitted->value
            ? Vote::where('is_open', true)->with('positions.candidates')->take(2)->get()
            : collect();
        $documentTypes = DocumentType::where('school_id', $student->school_id)
            ->where('is_active', true)->get();
        try {
            $unreadNotifications = $student->user?->unreadNotifications()->count() ?? 0;
        } catch (\Throwable) {
            $unreadNotifications = 0;
        }

        // Rejected documents for dashboard alert
        $rejectedDocs = Document::where('student_id', $student->id)
            ->where('status', 'rejected')
            ->with('documentType')
            ->get();

        $approvedCount = Document::where('student_id', $student->id)
            ->where('status', 'approved')->count();
        $requiredTotal = DocumentType::where('school_id', $student->school_id)
            ->where('is_mandatory', true)->count();
        $allDocsApproved = $requiredTotal > 0 && $approvedCount >= $requiredTotal;

        $upcomingTasks = StudentPlannerTask::where('student_id', $student->id)
            ->where('status', '!=', 'done')
            ->whereNotNull('due_date')
            ->orderBy('due_date')
            ->with('subject')
            ->limit(4)
            ->get();
        $overdueCount = StudentPlannerTask::where('student_id', $student->id)
            ->where('status', '!=', 'done')
            ->whereNotNull('due_date')
            ->where('due_date', '<', today())
            ->count();

        return view('student.dashboard', compact(
            'student', 'activeTerm', 'recentGrades', 'attendanceSummary',
            'announcements', 'unreadNotifications', 'uploadedDocs', 'documentTypes', 'openElections',
            'rejectedDocs', 'approvedCount', 'allDocsApproved', 'upcomingTasks', 'overdueCount'
        ));
    }

    public function grades(Request $request)
    {
        $student = $this->getStudent();
        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $selectedTerm = $request->term_id ? Term::find($request->term_id) : Term::where('is_active', true)->first();

        // Only show grades if report card has been published for the selected term
        $published = $selectedTerm && ReportCard::where('student_id', $student->id)
            ->where('term_id', $selectedTerm->id)
            ->whereNotNull('published_at')
            ->exists();

        // Held back until library items are cleared (school setting, off by default).
        $withheld = $published ? app(\App\Services\LibraryClearanceService::class)->reportCardHold($student) : null;
        if ($withheld) $published = false;

        $grades = collect();
        $studentSubjects = collect();
        $classPosition = null;

        if ($published) {
            $grades = Grade::where('student_id', $student->id)
                ->where('term_id', $selectedTerm->id)
                ->with('subject')
                ->orderBy('subject_id')
                ->get();

            $studentSubjects = StudentSubject::where('student_id', $student->id)
                ->with('subject')
                ->get();

            $classAggregates = Grade::where('class_id', $student->class_id)
                ->where('term_id', $selectedTerm->id)
                ->selectRaw('student_id, SUM(total_score) as agg')
                ->groupBy('student_id')
                ->orderByDesc('agg')->pluck('agg', 'student_id');

            $myAgg = $classAggregates->get($student->id);
            if ($myAgg !== null) {
                $classPosition = $classAggregates->filter(fn ($a) => $a > $myAgg)->count() + 1;
            }
        }

        $progress = $published
            ? app(\App\Services\StudentProgressService::class)->history($student, $selectedTerm->id, 6)
            : [];

        return view('student.grades', compact('student', 'terms', 'selectedTerm', 'grades', 'classPosition', 'published', 'withheld', 'progress'));
    }

    public function attendance(Request $request)
    {
        $student = $this->getStudent();
        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $selectedTerm = $request->term_id ? Term::find($request->term_id) : Term::where('is_active', true)->first();

        $records = Attendance::where('student_id', $student->id)
            ->when($selectedTerm, fn ($q) => $q->where('term_id', $selectedTerm->id))
            ->orderByDesc('date')->get();

        $summary = $records->groupBy('status')->map->count();

        return view('student.attendance', compact('student', 'terms', 'selectedTerm', 'records', 'summary'));
    }

    public function timetable()
    {
        $student = $this->getStudent();
        $periods = TimetablePeriod::where('is_active', true)->orderBy('sort_order')->get();
        $days = TimetableSlot::activeDays();
        $slots = collect();
        $termId = Term::where('is_active', true)->value('id');

        if ($student->class_id) {
            $slots = TimetableSlot::where('class_id', $student->class_id)
                ->where('school_id', $student->school_id)
                ->when($termId, fn ($q) => $q->where(fn ($q2) => $q2->where('term_id', $termId)->orWhereNull('term_id')))
                ->with(['period', 'subject', 'teacher'])
                ->get()
                ->groupBy(fn ($s) => $s->period_id.'-'.$s->day);
        }

        return view('student.timetable', compact('student', 'periods', 'days', 'slots'));
    }

    public function fees(Request $request)
    {
        $student = $this->getStudent();
        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $selectedTerm = $request->term_id
            ? Term::with('academicYear')->find($request->term_id)
            : Term::where('is_active', true)->first();

        $schedules = collect();
        $payments = collect();
        $onlinePayments = collect();
        $totalBilled = 0;
        $totalPaid = 0;

        if ($selectedTerm && $student->class_id) {
            $schedules = FeeSchedule::where('term_id', $selectedTerm->id)
                ->where('is_active', true)
                ->where(fn ($q) => $q->where('class_id', $student->class_id)->orWhereNull('class_id'))
                ->with('feeCategory')
                ->get();

            $payments = FinancePayment::where('student_id', $student->user_id ?? $student->id)
                ->where('term_id', $selectedTerm->id)
                ->whereNull('fee_payment_id')
                ->with('category')
                ->active()
                ->orderByDesc('payment_date')
                ->get();

            $onlinePayments = FeePayment::where('student_id', $student->id)
                ->where('term_id', $selectedTerm->id)
                ->where('status', 'success')
                ->orderByDesc('paid_at')
                ->get();

            $totalBilled = $schedules->sum('amount');
            $totalPaid = $payments->sum('amount') + $onlinePayments->sum('amount');
        }

        $school = $student->school;
        $gateway = $school?->getSetting('default_payment_gateway', 'paystack') ?? 'paystack';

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

        $ptaDues = \App\Models\PtaMember::forStudent($student)?->owedDues() ?? collect();

        return view('student.fees', compact(
            'student', 'terms', 'selectedTerm',
            'schedules', 'payments', 'onlinePayments',
            'totalBilled', 'totalPaid', 'gateway', 'feeBreakdown', 'activePlan', 'ptaDues'
        ));
    }

    public function documents()
    {
        $student = $this->getStudent();
        $docTypes = DocumentType::where('school_id', $student->school_id)
            ->where('is_active', true)->orderBy('name')->get();
        $documents = $student->documents()->with('documentType')->get();

        return view('student.documents', compact('student', 'docTypes', 'documents'));
    }

    public function uploadDocument(Request $request)
    {
        try {
            $user = auth('student_portal')->user();
            if (! $user) {
                return back()->withErrors(['file' => 'Session expired. Please log in again.']);
            }

            $student = Student::where('user_id', $user->id)->firstOrFail();

            $request->validate([
                'file' => 'required|file|mimes:pdf|max:10240',
                'document_type_id' => 'required|exists:document_types,id',
            ]);

            $file = $request->file('file');
            $dir = "documents/{$student->school_id}/students/{$student->id}";

            // Ensure storage directory exists
            Storage::disk('private')->makeDirectory($dir);

            $path = $file->store($dir, 'private');

            if (! $path) {
                return back()->withErrors(['file' => 'File could not be stored. Check storage permissions.']);
            }

            // Delete old file from storage if replacing
            $existing = Document::where('student_id', $student->id)
                ->where('document_type_id', (int) $request->document_type_id)
                ->first();
            if ($existing && $existing->file_path && $existing->file_path !== $path) {
                Storage::disk('private')->delete($existing->file_path);
            }

            $existingDoc = Document::where('student_id', $student->id)
                ->where('document_type_id', (int) $request->document_type_id)->first();
            $isReupload = $existingDoc && in_array($existingDoc->status, ['rejected', 'approved', 'pending']);

            Document::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'document_type_id' => (int) $request->document_type_id,
                ],
                [
                    'school_id' => $student->school_id,
                    'file_path' => $path,
                    'original_filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'status' => 'pending',
                    'rejection_note' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'uploaded_by' => $user->id,
                    'upload_count' => $isReupload ? ($existingDoc->upload_count + 1) : 1,
                ]
            );

            // Update admission status
            $requiredCount = DocumentType::where('school_id', $student->school_id)
                ->where('is_mandatory', true)->count();
            $uploadedCount = Document::where('student_id', $student->id)->count();

            if ($uploadedCount >= $requiredCount && in_array($student->admission_status, ['form_completed', 'form_pending'])
                && $student->admission_status !== 'admitted') {
                $student->update(['admission_status' => 'documents_uploaded']);
            }

            return back()->with('success', 'Document uploaded successfully. It will be reviewed shortly.');

        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        } catch (\Throwable $e) {
            Log::error('Document upload failed', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'user_id' => auth('student_portal')->id(),
            ]);

            return back()->withErrors(['file' => 'Upload failed: '.$e->getMessage()]);
        }
    }

    public function profile()
    {
        $student = $this->getStudent();

        return view('student.profile', compact('student'));
    }

    public function profilePdf()
    {
        $user = auth('student_portal')->user();
        $student = Student::where('user_id', $user->id)
            ->with(['class', 'stream', 'house', 'academicYear', 'guardians', 'healthRecord', 'school'])
            ->firstOrFail();
        $school = $student->school;

        $pdf = Pdf::loadView('student.personal-record-pdf', compact('student', 'school'))
            ->setPaper('A4', 'portrait');

        $filename = 'Personal_Record_'.str_replace([' ', '/'], '_', strtoupper($student->full_name)).'.pdf';

        return $pdf->download($filename);
    }

    public function notifications()
    {
        $student = $this->getStudent();
        $user = $student->user;
        try {
            $notifications = $user ? $user->notifications()->latest()->take(30)->get() : collect();
        } catch (\Throwable) {
            $notifications = collect();
        }
        $announcements = Announcement::where('published_at', '<=', now())
            ->whereIn('audience', ['all', 'students'])
            ->orderByDesc('published_at')->take(5)->get();

        // Mark as read
        try {
            $user?->unreadNotifications()->update(['read_at' => now()]);
        } catch (\Throwable) {
        }

        return view('student.notifications', compact('student', 'notifications', 'announcements'));
    }

    public function markAllNotificationsRead()
    {
        $student = $this->getStudent();

        $announcementIds = Announcement::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])
            ->where('published_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->pluck('id');

        foreach ($announcementIds as $id) {
            \DB::table('student_notification_reads')->insertOrIgnore([
                'student_id' => $student->id,
                'announcement_id' => $id,
                'read_at' => now(),
            ]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function events()
    {
        $student = $this->getStudent();

        $now = now();
        $upcoming = SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])
            ->where('event_date', '>=', today())
            ->orderBy('event_date')
            ->get();

        $past = SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])
            ->where('event_date', '<', today())
            ->orderByDesc('event_date')
            ->take(10)
            ->get();

        // Calendar: current month events
        $calYear = request('year', $now->year);
        $calMonth = request('month', $now->month);
        $calEvents = SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])
            ->whereYear('event_date', $calYear)
            ->whereMonth('event_date', $calMonth)
            ->get()
            ->groupBy(fn ($e) => $e->event_date->day);

        $firstDay = Carbon::create($calYear, $calMonth, 1);
        $daysInMonth = $firstDay->daysInMonth;
        $startWeekday = $firstDay->dayOfWeek; // 0=Sun
        $prevMonth = $firstDay->copy()->subMonth();
        $nextMonth = $firstDay->copy()->addMonth();

        return view('student.events', compact(
            'student', 'upcoming', 'past', 'calEvents',
            'calYear', 'calMonth', 'firstDay', 'daysInMonth', 'startWeekday',
            'prevMonth', 'nextMonth'
        ));
    }

    public function eventsCalendarData()
    {
        $student = $this->getStudent();
        $year = request('year', now()->year);
        $month = request('month', now()->month);

        $events = SchoolEvent::where('school_id', $student->school_id)
            ->whereIn('audience', ['all', 'students'])
            ->whereYear('event_date', $year)
            ->whereMonth('event_date', $month)
            ->get(['id', 'title', 'event_date', 'event_type', 'color', 'venue']);

        return response()->json($events->map(fn ($e) => [
            'id' => $e->id,
            'title' => $e->title,
            'date' => $e->event_date->format('Y-m-d'),
            'day' => $e->event_date->day,
            'type' => $e->event_type,
            'color' => $e->color ?? 'emerald',
            'venue' => $e->venue,
        ]));
    }

    public function serveStudentDocument(Document $document)
    {
        $student = $this->getStudent();

        // Ensure the document belongs to this student
        if ($document->student_id !== $student->id) {
            abort(403);
        }

        $path = storage_path('app/private/'.$document->file_path);
        if (! file_exists($path)) {
            $path = storage_path('app/'.$document->file_path);
        }
        if (! file_exists($path)) {
            abort(404, 'Document not found.');
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.($document->original_filename ?? 'document.pdf').'"',
        ]);
    }

    public function markOneRead(int $id)
    {
        $student = $this->getStudent();

        \DB::table('student_notification_reads')->insertOrIgnore([
            'student_id' => $student->id,
            'announcement_id' => $id,
            'read_at' => now(),
        ]);

        return back();
    }

    public function downloads()
    {
        $student = $this->getStudent();

        // Match prospectus by student's boarding status and gender
        $boardingType = strtolower($student->status ?? 'day') === 'boarding' ? 'boarding' : 'day';
        $genderId = $student->gender_id;

        $prospectus = SchoolProspectus::where('school_id', $student->school_id)
            ->where('boarding_type', $boardingType)
            ->where('gender_id', $genderId)
            ->first();

        // Fallback: try to find a prospectus for same status but any gender
        if (! $prospectus && $genderId) {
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
        $student = $this->getStudent();
        $boardingType = strtolower($student->status ?? 'day') === 'boarding' ? 'boarding' : 'day';
        $genderId = $student->gender_id;

        $prospectus = SchoolProspectus::where('school_id', $student->school_id)
            ->where('boarding_type', $boardingType)
            ->where('gender_id', $genderId)
            ->first()
            ?? SchoolProspectus::where('school_id', $student->school_id)
                ->where('boarding_type', $boardingType)
                ->first();

        if (! $prospectus || ! Storage::disk('private')->exists($prospectus->file_path)) {
            return back()->withErrors(['error' => 'Prospectus not available yet.']);
        }

        $disk = Storage::disk('private');

        return response()->stream(function () use ($disk, $prospectus) {
            $stream = $disk->readStream($prospectus->file_path);
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="school-prospectus.pdf"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function admissionLetterPdf()
    {
        $user = auth('student_portal')->user();
        $student = Student::where('user_id', $user->id)
            ->with(['class', 'stream', 'house', 'guardians', 'healthRecord', 'academicYear', 'school'])
            ->firstOrFail();
        $school = School::find($student->school_id); // fresh load for signature_path
        $academicYear = $student->academicYear?->name ?? date('Y').'/'.(date('Y') + 1);
        $admittedAt = $student->admitted_at ?? now();
        $abbr = StudentIdService::schoolAbbreviation($school->name ?? '');
        $ref = $abbr.'/AD'.$student->id.'/'.$admittedAt->format('m').'/'.$admittedAt->format('y');

        $tpl = AdmissionLetterService::resolveTemplate($school->id);
        $renderedBody = AdmissionLetterService::render($tpl['body'], $student, $school, $academicYear, $ref);

        $pdf = Pdf::loadView(
            'admin.admission.admission-letter-pdf',
            compact('student', 'school', 'academicYear', 'ref') + [
                'salutation' => $tpl['salutation'],
                'renderedBody' => $renderedBody,
                'closing' => $tpl['closing'],
                'showBorder' => $tpl['show_border'] ?? true,
            ]
        )->setPaper('A4', 'portrait');

        $filename = 'Admission_Letter_'.str_replace([' ', '/'], '_', strtoupper($student->full_name)).'.pdf';

        return $pdf->download($filename);
    }

    public function serveDownload(StudentDownload $download)
    {
        $student = $this->getStudent();
        if ($download->student_id !== $student->id) {
            abort(403);
        }
        if (! $download->is_visible) {
            abort(404);
        }

        $disk = Storage::disk('private');
        if (! $disk->exists($download->file_path)) {
            abort(404);
        }

        return response()->stream(function () use ($disk, $download) {
            $stream = $disk->readStream($download->file_path);
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $download->mime_type ?? 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.($download->file_name ?? basename($download->file_path)).'"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
