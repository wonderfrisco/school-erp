<?php
namespace App\Listeners;

use App\Events\HealthVisitRecorded;
use App\Services\{AuditService, SmsService};
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class HandleHealthVisitRecorded implements ShouldQueue
{
    public string $queue = 'notifications';
    public int    $tries = 3;

    public function __construct(
        private SmsService   $sms,
        private AuditService $audit,
    ) {}

    public function handle(HealthVisitRecorded $event): void
    {
        $visit   = $event->visit->loadMissing(['student.primaryGuardian', 'student.school']);
        $student = $visit->student;

        if (!$student) return;

        $school   = $student->school;
        $guardian = $student->primaryGuardian;

        // Notify guardian if student was admitted to sick bay or referred to hospital
        if ($guardian?->phone_number && ($visit->admitted_to_sick_bay || $visit->referred_to_hospital)) {
            $action = $visit->referred_to_hospital
                ? "referred to {$visit->hospital_name} hospital"
                : 'admitted to the sick bay';

            $msg = "{$school->name}: {$student->full_name} has been {$action} today due to: {$visit->complaint}. "
                 . "Please contact the school for more information. Tel: {$school->phone}";

            $this->sms->send($guardian->phone_number, $msg, $school);
        }
    }

    public function failed(HealthVisitRecorded $event, \Throwable $e): void
    {
        Log::error("HandleHealthVisitRecorded failed for visit {$event->visit->id}: " . $e->getMessage());
    }
}
