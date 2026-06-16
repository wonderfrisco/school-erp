<?php
namespace App\Notifications;

use App\Models\Vote;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ElectionOpenedNotification extends Notification implements ShouldQueue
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
            ->subject('Voting is now open: ' . $this->vote->name)
            ->greeting('Hello ' . ($notifiable->name ?? 'Voter') . ',')
            ->line('Voting for **' . $this->vote->name . '** is now open.')
            ->line('Closes: ' . $this->vote->scheduled_end_at?->format('d F Y, H:i'))
            ->action('Cast Your Vote Now', url('/'))
            ->line('Your vote is important — every ballot counts.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'       => 'election_opened',
            'title'      => 'Voting Open: ' . $this->vote->name,
            'message'    => 'Voting for ' . $this->vote->name . ' is now open. Cast your vote before ' . $this->vote->scheduled_end_at?->format('d M Y, H:i') . '.',
            'vote_id'    => $this->vote->id,
            'url'        => route('admin.elections.index'),
            'priority'   => 'info',
        ];
    }
}
