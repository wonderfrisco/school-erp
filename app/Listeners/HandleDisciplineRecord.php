<?php
namespace App\Listeners;
use App\Events\DisciplineRecordCreated;
use App\Services\SmsService;
use App\Services\AuditService;
use Illuminate\Contracts\Queue\ShouldQueue;

class HandleDisciplineRecord implements ShouldQueue {
    public string $queue = 'notifications';
    public int $tries = 3;

    public function __construct(private SmsService $sms, private AuditService $audit) {}

    public function handle(DisciplineRecordCreated $event): void {
        $record  = $event->record->load(['student.primaryGuardian','student.school','offense']);
        $student = $record->student;
        $guardian = $student->primaryGuardian;
        $school   = $student->school;

        if ($guardian?->phone_number) {
            $msg = "DISCIPLINE NOTICE from {$school->name}: {$student->full_name} has been reported for '{$record->offense->name}' on {$record->incident_date->format('d/m/Y')}. Action taken: {$record->action_taken}. Please contact the school.";
            $this->sms->send($guardian->phone_number, $msg, $school);
            $record->update(['parent_notified' => true, 'parent_notification_date' => now()->toDateString()]);
        }

        $this->audit->log('discipline.record_created', $record);
    }
}
