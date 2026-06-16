<?php
namespace App\Notifications;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class InventoryLowStockNotification extends Notification implements ShouldQueue {
    use Queueable;
    public function __construct(private InventoryItem $item, private InventoryBatch $batch) {}
    public function via(object $notifiable): array { return ['database']; }
    public function toDatabase(object $notifiable): array {
        return [
            'type'     => 'inventory_low_stock',
            'title'    => 'Low Stock Alert',
            'message'  => "{$this->item->name} has only {$this->batch->quantity_remaining} {$this->item->unit_of_measurement} remaining (reorder level: {$this->item->reorder_level}).",
            'item_id'  => $this->item->id,
            'url'      => route('admin.inventory.batches', $this->item),
            'priority' => 'high',
        ];
    }
}
