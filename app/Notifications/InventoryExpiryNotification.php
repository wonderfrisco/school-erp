<?php
namespace App\Notifications;
use App\Models\InventoryBatch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class InventoryExpiryNotification extends Notification implements ShouldQueue {
    use Queueable;
    public function __construct(private InventoryBatch $batch, private int $daysLeft) {}
    public function via(object $notifiable): array { return ['database']; }
    public function toDatabase(object $notifiable): array {
        $status = $this->daysLeft <= 0 ? 'EXPIRED' : ($this->daysLeft <= 7 ? 'expiring in 7 days' : 'expiring in 30 days');
        return [
            'type'     => 'inventory_expiry',
            'title'    => 'Inventory Expiry Warning',
            'message'  => "{$this->batch->item->name} batch {$this->batch->batch_number} is {$status} (expires {$this->batch->expiry_date->format('d/m/Y')}).",
            'batch_id' => $this->batch->id,
            'url'      => route('admin.inventory.expiry'),
            'priority' => $this->daysLeft <= 0 ? 'critical' : ($this->daysLeft <= 7 ? 'high' : 'medium'),
        ];
    }
}
