<?php
namespace App\Notifications;

use App\Models\Vote;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VotingDeadlineReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Vote $vote) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reminder: Voting closes soon — ' . $this->vote->name)
            ->greeting('Hello ' . ($notifiable->name ?? 'Voter') . ',')
            ->line('This is a reminder that voting for **' . $this->vote->name . '** closes in approximately 24 hours.')
            ->line('Deadline: ' . $this->vote->scheduled_end_at?->format('d F Y, H:i'))
            ->action('Vote Now', url('/'))
            ->line('Don\'t miss your chance to make your voice heard.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'     => 'voting_deadline_reminder',
            'title'    => 'Voting closes soon: ' . $this->vote->name,
            'message'  => 'Voting for ' . $this->vote->name . ' closes ' . $this->vote->scheduled_end_at?->format('d M Y, H:i') . '. Vote now!',
            'vote_id'  => $this->vote->id,
            'url'      => route('admin.elections.index'),
            'priority' => 'warning',
        ];
    }
}
