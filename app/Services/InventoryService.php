<?php
namespace App\Services;
use App\Events\{InventoryLowStock,InventoryExpiring};
use App\Models\{InventoryBatch,InventoryItem,InventoryIssuance,School};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryService {
    public function receiveBatch(array $data): InventoryBatch {
        return DB::transaction(function() use ($data) {
            $batch = InventoryBatch::create(array_merge($data, [
                'school_id'          => auth()->user()->school_id,
                'quantity_remaining' => $data['quantity_received'],
                'received_by'        => auth()->id(),
            ]));
            app(AuditService::class)->log('inventory.batch_received', $batch);
            return $batch;
        });
    }

    public function issueStock(array $data): InventoryIssuance {
        return DB::transaction(function() use ($data) {
            $item = InventoryItem::findOrFail($data['inventory_item_id']);
            $needed = $data['quantity_issued'];

            // FIFO: consume from oldest non-expired batches
            $batches = InventoryBatch::where('inventory_item_id', $item->id)
                ->where('quantity_remaining','>'  ,0)
                ->where(fn($q) => $q->whereNull('expiry_date')->orWhere('expiry_date','>=',today()))
                ->orderBy('received_date')
                ->lockForUpdate()->get();

            $available = $batches->sum('quantity_remaining');
            if ($available < $needed) {
                throw new \RuntimeException("Insufficient stock. Available: {$available} {$item->unit_of_measurement}.");
            }

            $remaining = $needed;
            $batchId = null;
            foreach ($batches as $batch) {
                if ($remaining <= 0) break;
                $take = min($remaining, $batch->quantity_remaining);
                $batch->decrement('quantity_remaining', $take);
                $remaining -= $take;
                $batchId = $batch->id;

                // Fire low stock event if below reorder level
                if ($batch->fresh()->quantity_remaining <= $item->reorder_level) {
                    event(new InventoryLowStock($item, $batch->fresh()));
                }
            }

            $issuance = InventoryIssuance::create(array_merge($data, [
                'school_id'      => auth()->user()->school_id,
                'inventory_batch_id' => $batchId,
                'issued_by'      => auth()->id(),
            ]));

            app(AuditService::class)->log('inventory.stock_issued', $issuance);
            return $issuance;
        });
    }

    public function checkExpiringBatches(): void {
        $schoolIds = School::where('is_active',true)->pluck('id');

        foreach ($schoolIds as $schoolId) {
            $batches = InventoryBatch::where('school_id',$schoolId)
                ->whereNotNull('expiry_date')
                ->where('quantity_remaining','>',0)
                ->where('expiry_date','<=',now()->addDays(30)->toDateString())
                ->with('item')->get();

            foreach ($batches as $batch) {
                $daysLeft = now()->diffInDays($batch->expiry_date, false);
                event(new InventoryExpiring($batch, $daysLeft));
            }
        }
    }

    public function getStockSummary(): Collection {
        return InventoryItem::withSum(['batches as stock_remaining' => function($q) {
            $q->where('quantity_remaining','>',0)
              ->where(fn($q2) => $q2->whereNull('expiry_date')->orWhere('expiry_date','>=',today()));
        }], 'quantity_remaining')
        ->with('category')
        ->get()
        ->map(function($item) {
            $item->is_low_stock = $item->stock_remaining <= $item->reorder_level;
            return $item;
        });
    }
}
