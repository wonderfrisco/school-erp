<?php
namespace App\Listeners;

use App\Events\StudentAdmitted;
use App\Services\AuditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SendAdmissionConfirmation implements ShouldQueue
{
    public string $queue = 'notifications';
    public int    $tries = 3;

    public function __construct(private AuditService $audit) {}

    public function handle(StudentAdmitted $event): void
    {
        try {
            $student = $event->student->load(['guardians', 'school']);
            \App\Jobs\SendAdmissionNotificationJob::dispatch($student, 'approved')
                ->onQueue('notifications');
            $this->audit->log('student.admitted', $student, null, ['admission_status' => 'admitted']);
        } catch (\Throwable $e) {
            Log::warning('SendAdmissionConfirmation failed: ' . $e->getMessage());
        }
    }

    public function failed(StudentAdmitted $event, \Throwable $e): void
    {
        Log::error("SendAdmissionConfirmation permanently failed for student {$event->student->id}: " . $e->getMessage());
    }
}
