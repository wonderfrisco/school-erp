<?php
namespace App\Notifications;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowAttendanceNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Student $student,
        public int $pct,
        public int $totalDays,
        public int $presentDays,
        public string $termName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Low Attendance Alert: ' . $this->student->full_name)
            ->greeting('Hello ' . ($notifiable->name ?? 'Guardian') . ',')
            ->line($this->student->full_name . ' has attended only ' . $this->presentDays . ' out of ' . $this->totalDays . ' school days this term (' . $this->pct . '%).')
            ->line('Students below 75% attendance are considered at risk. Please contact the school if you need assistance.')
            ->action('View Attendance', url('/'))
            ->line('Thank you for your attention.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'       => 'low_attendance',
            'title'      => 'Low Attendance: ' . $this->student->full_name,
            'message'    => $this->student->full_name . ' attendance is ' . $this->pct . '% (' . $this->presentDays . '/' . $this->totalDays . ' days) in ' . $this->termName . '.',
            'student_id' => $this->student->id,
            'pct'        => $this->pct,
            'term_name'  => $this->termName,
            'url'        => route('admin.attendance.analytics'),
            'priority'   => 'warning',
        ];
    }
}
