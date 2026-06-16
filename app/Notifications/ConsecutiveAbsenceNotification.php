<?php

namespace App\Notifications;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConsecutiveAbsenceNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Student $student,
        public readonly int     $consecutiveDays,
        public readonly string  $termName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Absence Alert: {$this->student->full_name} — {$this->consecutiveDays} Consecutive Days")
            ->greeting('Hello ' . ($notifiable->name ?? 'Guardian') . ',')
            ->line("{$this->student->full_name} has been absent for {$this->consecutiveDays} consecutive school days this term ({$this->termName}).")
            ->line('Please contact the school immediately if you are unaware of this absence or need to submit an excuse.')
            ->action('Submit Excuse', route('parent.attendance'))
            ->line('Thank you.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'             => 'consecutive_absence',
            'title'            => "Consecutive Absence: {$this->student->full_name}",
            'message'          => "{$this->student->full_name} has been absent for {$this->consecutiveDays} consecutive days in {$this->termName}.",
            'student_id'       => $this->student->id,
            'consecutive_days' => $this->consecutiveDays,
            'term_name'        => $this->termName,
            'url'              => route('admin.attendance.alerts'),
            'priority'         => 'high',
        ];
    }
}
