<?php
namespace App\Listeners;

use App\Events\StudentDocumentStatusChanged;
use App\Services\AdmissionNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SendDocumentNotification implements ShouldQueue
{
    public string $queue = 'notifications';
    public int    $tries = 3;

    public function __construct(private AdmissionNotificationService $notifier) {}

    public function handle(StudentDocumentStatusChanged $event): void
    {
        try {
            $doc      = $event->document->load(['student.guardians','student.school','documentType']);
            $student  = $doc->student;
            if (!$student) return;

            if ($event->status === 'rejected') {
                // Collect all currently rejected docs for this student
                $rejectedDocs = \App\Models\Document::where('student_id', $student->id)
                    ->where('status', 'rejected')
                    ->with('documentType')
                    ->get()
                    ->map(fn($d) => [
                        'name'   => $d->documentType?->name ?? 'Document',
                        'reason' => $d->rejection_note,
                    ])->toArray();

                \App\Jobs\SendAdmissionNotificationJob::dispatch($student, 'rejected', ['rejectedDocs' => $rejectedDocs]);

            } elseif ($event->status === 'approved') {
                // Check if all mandatory docs are now approved
                $required = \App\Models\DocumentType::where('school_id', $student->school_id)
                    ->where('is_mandatory', true)->count();
                $approved = \App\Models\Document::where('student_id', $student->id)
                    ->where('status', 'approved')->count();

                if ($required > 0 && $approved >= $required) {
                    \App\Jobs\SendAdmissionNotificationJob::dispatch($student, 'approved');
                }
            }
        } catch (\Throwable $e) {
            Log::warning('SendDocumentNotification failed: ' . $e->getMessage());
        }
    }
}
