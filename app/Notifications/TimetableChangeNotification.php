<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class TimetableChangeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $changeType,
        public array $details,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $d = $this->details;
        $subject = $d['subject'] ?? 'a class';
        $class = $d['class'] ?? 'a class';
        $period = $d['period'] ?? '';

        return match ($this->changeType) {
            'substitution' => [
                'type'     => 'timetable_substitution',
                'title'    => "Substitution: {$subject}",
                'message'  => ($d['substitute'] ?? 'A substitute')
                    . " will cover {$subject} for {$class} on " . ($d['date'] ?? 'today')
                    . ($period ? ". Period: {$period}" : '')
                    . '. Reason: ' . ($d['reason'] ?? 'Not specified'),
                'priority' => 'warning',
            ],
            'slot_moved' => [
                'type'     => 'timetable_change',
                'title'    => "Schedule Changed: {$subject}",
                'message'  => "{$subject} for {$class} has been moved to "
                    . ucfirst($d['new_day'] ?? 'another day')
                    . ($d['new_period'] ?? '') . '.',
                'priority' => 'info',
            ],
            'slot_added' => [
                'type'     => 'timetable_change',
                'title'    => "New Class Assigned: {$subject}",
                'message'  => "You have been assigned {$subject} for {$class} on "
                    . ucfirst($d['day'] ?? 'a day')
                    . ($period ? ", {$period}" : '') . '.',
                'priority' => 'info',
            ],
            default => [
                'type'     => 'timetable_change',
                'title'    => 'Timetable Updated',
                'message'  => $d['message'] ?? 'Your timetable has been updated.',
                'priority' => 'info',
            ],
        };
    }
}
