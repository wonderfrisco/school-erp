<?php
namespace App\Listeners;
use App\Events\DisciplineRecordCreated;
use App\Services\SmsService;
use App\Services\AuditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class HandleDisciplineRecord implements ShouldQueue {
    public string $queue = 'notifications';
    public int $tries = 3;

    public function __construct(private SmsService $sms, private AuditService $audit) {}

    public function handle(DisciplineRecordCreated $event): void {
        $record  = $event->record->load(['student.primaryGuardian','student.school','offense']);
        $student = $record->student;
        $guardian = $student->primaryGuardian;
        $school   = $student->school;
        $notified = false;

        // SMS notification
        if ($guardian?->phone_number) {
            $msg = "DISCIPLINE NOTICE from {$school->name}: {$student->full_name} has been reported for '{$record->offense->name}' on {$record->incident_date->format('d/m/Y')}. Action taken: {$record->action_taken}. Please contact the school.";
            $this->sms->send($guardian->phone_number, $msg, $school);
            $notified = true;
        }

        // Email notification
        $parentUser = $guardian ? \App\Models\User::where('id', $guardian->user_id)->first() : null;
        $parentEmail = $parentUser?->email ?? $guardian?->email ?? null;
        if ($parentEmail) {
            try {
                Mail::send([], [], function ($m) use ($parentEmail, $student, $record, $school) {
                    $m->to($parentEmail)
                      ->subject("Discipline Notice — {$student->full_name}")
                      ->html(
                          "<p>Dear Parent/Guardian,</p>" .
                          "<p>This is to notify you that <strong>{$student->full_name}</strong> " .
                          "has been reported for <strong>{$record->offense?->name}</strong> " .
                          "on {$record->incident_date->format('d M Y')}.</p>" .
                          "<p><strong>Action taken:</strong> {$record->action_taken}</p>" .
                          ($record->notes ? "<p><strong>Notes:</strong> {$record->notes}</p>" : '') .
                          "<p>Please contact the school for further information.</p>" .
                          "<p>Regards,<br>{$school->name}</p>"
                      );
                });
                $notified = true;
            } catch (\Throwable $e) {
                \Log::warning('Discipline email failed', ['error' => $e->getMessage(), 'record_id' => $record->id]);
            }
        }

        if ($notified) {
            $record->update(['parent_notified' => true, 'parent_notification_date' => now()->toDateString()]);
        }

        $this->audit->log('discipline.record_created', $record);
    }
}
