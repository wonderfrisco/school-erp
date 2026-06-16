<?php

namespace App\Notifications;

use App\Models\House;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class HouseNearCapacityNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private House $house) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'     => 'house_capacity_warning',
            'title'    => 'House Near Capacity',
            'message'  => "{$this->house->name} is at {$this->house->occupancy_percentage}% capacity ({$this->house->current_count}/{$this->house->capacity} students).",
            'house_id' => $this->house->id,
            'url'      => route('admin.houses.show', $this->house),
            'priority' => $this->house->occupancy_percentage >= 100 ? 'critical' : 'warning',
        ];
    }
}
