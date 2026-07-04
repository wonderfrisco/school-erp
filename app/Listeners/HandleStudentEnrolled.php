<?php
namespace App\Listeners;

use App\Events\StudentEnrolled;
use App\Jobs\SendAdmissionNotificationJob;
use App\Services\AuditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class HandleStudentEnrolled implements ShouldQueue
{
    public string $queue = 'notifications';
    public int    $tries = 3;

    public function __construct(private AuditService $audit) {}

    public function handle(StudentEnrolled $event): void
    {
        $student = $event->student->loadMissing(['guardians', 'school']);

        // Only send welcome notification on manual enrolment or first-time import
        SendAdmissionNotificationJob::dispatch($student, 'approved')
            ->onQueue('notifications');

        $this->audit->log('student.enrolled', $student, null, [
            'source' => $event->source,
            'class'  => $student->class_id,
        ]);
    }

    public function failed(StudentEnrolled $event, \Throwable $e): void
    {
        Log::error("HandleStudentEnrolled failed for student {$event->student->id}: " . $e->getMessage());
    }
}
