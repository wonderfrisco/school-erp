<?php
namespace App\Jobs;
use Illuminate\Support\Facades\Log;
use App\Models\SchoolEvent;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue,SerializesModels};

class SendEventReminderJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 2;

    public function handle(SmsService $sms): void {
        SchoolEvent::where('event_date', '>=', now())
            ->where('event_date', '<=', now()->addHours(25))
            ->where('reminder_sent', false)
            ->each(function(SchoolEvent $event) use ($sms) {
                $school = $event->school;
                $time  = $event->event_time ?? 'TBA';
                $venue = $event->venue ?? 'School Grounds';
                $msg   = "EVENT REMINDER from {$school->name}: '{$event->name}' is scheduled for "
                       . $event->event_date->format('d/m/Y')
                       . " at {$time}. Venue: {$venue}.";

                // Send to all active school users
                $users = \App\Models\User::where('school_id', $event->school_id)
                    ->where('is_active', true)->whereNotNull('phone')->pluck('phone')->toArray();

                $sms->sendBulk($users, $msg, $school);
                $event->update(['reminder_sent' => true]);
            });
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendEventReminderJob permanently failed: ' . $e->getMessage());
    }
}