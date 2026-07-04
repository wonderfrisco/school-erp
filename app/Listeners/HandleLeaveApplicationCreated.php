<?php
namespace App\Listeners;

use App\Events\LeaveApplicationCreated;
use App\Services\{AuditService, NotificationService};
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class HandleLeaveApplicationCreated implements ShouldQueue
{
    public string $queue = 'notifications';
    public int    $tries = 3;

    public function __construct(private AuditService $audit) {}

    public function handle(LeaveApplicationCreated $event): void
    {
        $app   = $event->application->loadMissing(['staff.school']);
        $staff = $app->staff;
        $school = $staff?->school;

        if (!$school) return;

        // Notify school admins / headmaster of the new leave request
        NotificationService::sendToRole('school_admin', 'leave_application', 'New Leave Application',
            "{$staff->full_name} has applied for {$app->leave_type} leave from {$app->start_date} to {$app->end_date}.",
            $school->id
        );

        $this->audit->log('leave.application_created', $app, null, [
            'staff_id'   => $staff?->id,
            'leave_type' => $app->leave_type,
            'start_date' => $app->start_date,
            'end_date'   => $app->end_date,
        ]);
    }

    public function failed(LeaveApplicationCreated $event, \Throwable $e): void
    {
        Log::error("HandleLeaveApplicationCreated failed for application {$event->application->id}: " . $e->getMessage());
    }
}
