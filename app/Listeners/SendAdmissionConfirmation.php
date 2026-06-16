<?php
namespace App\Listeners;

use App\Events\StudentAdmitted;
use App\Services\{AdmissionNotificationService, AuditService};
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SendAdmissionConfirmation implements ShouldQueue
{
    public string $queue = 'notifications';
    public int    $tries = 3;

    public function __construct(
        private AdmissionNotificationService $notifier,
        private AuditService $audit
    ) {}

    public function handle(StudentAdmitted $event): void
    {
        try {
            $student = $event->student->load(['guardians','school']);
            \App\Jobs\SendAdmissionNotificationJob::dispatch($student, 'approved');
            $this->audit->log('student.admitted', $student, null, ['admission_status' => 'admitted']);
        } catch (\Throwable $e) {
            Log::warning('SendAdmissionConfirmation failed: ' . $e->getMessage());
        }
    }
}
