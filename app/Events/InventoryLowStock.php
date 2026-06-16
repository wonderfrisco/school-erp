<?php
namespace App\Events;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InventoryLowStock {
    use Dispatchable, SerializesModels;
    public function __construct(
        public readonly InventoryItem $item,
        public readonly InventoryBatch $batch
    ) {}
}
