<?php

namespace App\Notifications;

use App\Models\AttendanceExcuse;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AttendanceExcuseStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly AttendanceExcuse $excuse,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $status  = ucfirst($this->excuse->status);
        $student = $this->excuse->student;
        $date    = $this->excuse->date->format('d/m/Y');

        $message = (new MailMessage)
            ->subject("Excuse {$status}: {$student->full_name} — {$date}")
            ->greeting('Hello ' . ($notifiable->name ?? 'Guardian') . ',');

        if ($this->excuse->isApproved) {
            $message->line("The absence excuse you submitted for {$student->full_name} on {$date} has been **approved**.")
                    ->line("The attendance record has been updated to 'Excused'.");
        } else {
            $message->line("The absence excuse you submitted for {$student->full_name} on {$date} has been **rejected**.");
            if ($this->excuse->admin_notes) {
                $message->line("Note from school: {$this->excuse->admin_notes}");
            }
        }

        return $message->action('View Attendance', route('parent.attendance'));
    }

    public function toDatabase(object $notifiable): array
    {
        $student = $this->excuse->student;
        $date    = $this->excuse->date->format('d/m/Y');
        $status  = ucfirst($this->excuse->status);

        return [
            'type'       => 'excuse_' . $this->excuse->status,
            'title'      => "Excuse {$status}: {$student->full_name}",
            'message'    => "Absence excuse for {$student->full_name} on {$date} has been {$this->excuse->status}.",
            'student_id' => $student->id,
            'excuse_id'  => $this->excuse->id,
            'url'        => route('parent.attendance'),
            'priority'   => $this->excuse->isApproved ? 'success' : 'warning',
        ];
    }
}
