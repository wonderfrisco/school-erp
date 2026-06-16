<?php
namespace App\Notifications;

use App\Models\Vote;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResultsPublishedNotification extends Notification implements ShouldQueue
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
            ->subject('Results Published: ' . $this->vote->name)
            ->greeting('Hello ' . ($notifiable->name ?? 'Voter') . ',')
            ->line('The official results for **' . $this->vote->name . '** have been published.')
            ->action('View Results', url('/'))
            ->line('Thank you for participating.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'     => 'results_published',
            'title'    => 'Results Published: ' . $this->vote->name,
            'message'  => 'Official results for ' . $this->vote->name . ' are now available.',
            'vote_id'  => $this->vote->id,
            'url'      => route('admin.elections.index'),
            'priority' => 'info',
        ];
    }
}
