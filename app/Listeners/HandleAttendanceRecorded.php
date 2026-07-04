<?php
namespace App\Listeners;

use App\Events\AttendanceRecorded;
use App\Jobs\ProcessAttendanceAlertsJob;
use App\Services\AuditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class HandleAttendanceRecorded implements ShouldQueue
{
    public string $queue = 'default';
    public int    $tries = 3;

    public function __construct(private AuditService $audit) {}

    public function handle(AttendanceRecorded $event): void
    {
        // Audit the register submission
        $this->audit->log('attendance.register_saved', null, null, [
            'class_id'   => $event->class->id,
            'class_name' => $event->class->name,
            'term_id'    => $event->term->id,
            'date'       => $event->date,
            'count'      => count($event->entries),
            'marked_by'  => $event->markedById,
        ]);

        // Dispatch absence alerts (SMS to guardians of absent students)
        // ProcessAttendanceAlertsJob already handles per-class SLA checks
        ProcessAttendanceAlertsJob::dispatch($event->class->id, $event->term->id)
            ->onQueue('notifications');
    }

    public function failed(AttendanceRecorded $event, \Throwable $e): void
    {
        Log::error("HandleAttendanceRecorded failed for class {$event->class->id} on {$event->date}: " . $e->getMessage());
    }
}
