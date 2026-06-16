<?php
namespace App\Listeners;
use App\Events\LeaveDecision;
use App\Services\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;

class HandleLeaveDecision implements ShouldQueue {
    public string $queue = 'notifications';
    public int $tries = 3;

    public function __construct(private SmsService $sms) {}

    public function handle(LeaveDecision $event): void {
        $app    = $event->application->load(['staff','leaveType','school']);
        $staff  = $app->staff;
        $school = $app->school;
        $status = ucfirst($app->status);

        if ($staff->phone_number) {
            $msg = "Dear {$staff->full_name}, your {$app->leaveType->name} application ({$app->start_date->format('d/m/Y')} - {$app->end_date->format('d/m/Y')}) has been {$status} by {$school->name}.";
            if ($app->approval_note) $msg .= " Note: {$app->approval_note}";
            $this->sms->send($staff->phone_number, $msg, $school);
        }

        if ($staff->email) {
            \Mail::send('emails.leave-decision', compact('app','school'), function ($m) use ($staff, $status) {
                $m->to($staff->email)->subject("Leave Application {$status}");
            });
        }
    }
}
