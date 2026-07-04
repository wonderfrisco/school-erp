<?php
namespace App\Services;
use App\Events\{InventoryLowStock,InventoryExpiring};
use App\Models\{InventoryBatch,InventoryItem,InventoryIssuance,InventoryReorderRequest,School};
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

            // Close-loop: find any approved reorder requests for this item and mark as received
            $openRequests = InventoryReorderRequest::where('inventory_item_id', $batch->inventory_item_id)
                ->whereIn('status', ['pending', 'approved'])
                ->orderBy('created_at')
                ->get();

            $qtyToAllocate = (int) $batch->quantity_received;
            foreach ($openRequests as $req) {
                if ($qtyToAllocate <= 0) break;
                $alreadyReceived = (int) ($req->quantity_received ?? 0);
                $stillNeeded     = max(0, $req->requested_quantity - $alreadyReceived);
                $allocate        = min($qtyToAllocate, $stillNeeded);
                $newReceived     = $alreadyReceived + $allocate;

                $req->update([
                    'quantity_received' => $newReceived,
                    'received_batch_id' => $batch->id,
                    'status'            => $newReceived >= $req->requested_quantity ? 'received' : $req->status,
                ]);
                $qtyToAllocate -= $allocate;
            }

            app(AuditService::class)->log('inventory.batch_received', $batch);
            return $batch;
        });
    }

    /**
     * Large/high-value issuances are deferred for approval instead of deducting
     * stock immediately. "Large/high-value" is whatever the school's
     * inventory_issuance_approval_threshold setting says (0 = no gate, every
     * issuance auto-approves — the original behaviour).
     */
    public function issueStock(array $data): InventoryIssuance {
        $item = InventoryItem::findOrFail($data['inventory_item_id']);
        $school = current_school();
        $threshold = (float) ($school?->getSetting('inventory_issuance_approval_threshold', 0) ?? 0);

        $estimatedUnitCost = (float) (InventoryBatch::where('inventory_item_id', $item->id)
            ->orderByDesc('received_date')->value('unit_cost') ?? 0);
        $estimatedValue = $estimatedUnitCost * (int) $data['quantity_issued'];

        if ($threshold > 0 && $estimatedValue >= $threshold) {
            $issuance = InventoryIssuance::create(array_merge($data, [
                'school_id' => auth()->user()->school_id,
                'inventory_batch_id' => null,
                'issued_by' => auth()->id(),
                'status' => 'pending',
                'estimated_value' => $estimatedValue,
            ]));
            app(AuditService::class)->log('inventory.stock_issuance_pending', $issuance, null, ['estimated_value' => $estimatedValue]);
            return $issuance;
        }

        return DB::transaction(function () use ($data, $item, $estimatedValue) {
            $batchId = $this->deductStock($item, (int) $data['quantity_issued']);

            $issuance = InventoryIssuance::create(array_merge($data, [
                'school_id'      => auth()->user()->school_id,
                'inventory_batch_id' => $batchId,
                'issued_by'      => auth()->id(),
                'status'         => 'approved',
                'estimated_value' => $estimatedValue,
                'approved_by'    => auth()->id(),
                'approved_at'    => now(),
            ]));

            app(AuditService::class)->log('inventory.stock_issued', $issuance);
            return $issuance;
        });
    }

    public function approveIssuance(InventoryIssuance $issuance): void {
        if ($issuance->status !== 'pending') {
            throw new \RuntimeException('Only a pending issuance can be approved.');
        }
        DB::transaction(function () use ($issuance) {
            $batchId = $this->deductStock($issuance->item, (int) $issuance->quantity_issued);
            $issuance->update([
                'status' => 'approved',
                'inventory_batch_id' => $batchId,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
            app(AuditService::class)->log('inventory.stock_issuance_approved', $issuance);
        });
    }

    public function rejectIssuance(InventoryIssuance $issuance): void {
        if ($issuance->status !== 'pending') {
            throw new \RuntimeException('Only a pending issuance can be rejected.');
        }
        $issuance->update(['status' => 'rejected', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        app(AuditService::class)->log('inventory.stock_issuance_rejected', $issuance);
    }

    /**
     * FIFO: consume from oldest non-expired batches. Returns the last batch
     * touched (kept for backward-compatible single-batch display purposes).
     */
    private function deductStock(InventoryItem $item, int $needed): ?int {
        $batches = InventoryBatch::where('inventory_item_id', $item->id)
            ->where('quantity_remaining', '>', 0)
            ->where(fn($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()))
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

            if ($batch->fresh()->quantity_remaining <= $item->reorder_level) {
                event(new InventoryLowStock($item, $batch->fresh()));
            }
        }

        return $batchId;
    }

    public function generateReorderSuggestions(): Collection {
        return $this->getStockSummary()
            ->filter(fn($i) => $i->is_low_stock)
            ->map(fn($i) => [
                'item' => $i,
                'suggested_quantity' => max($i->reorder_level * 2 - $i->stock_remaining, $i->reorder_level),
            ]);
    }

    public function checkExpiringBatches(): void {
        // Mark expired batches (expiry_date in the past, flag not yet set)
        InventoryBatch::whereNotNull('expiry_date')
            ->where('expiry_date', '<', today())
            ->where('is_expired', false)
            ->update(['is_expired' => true]);

        $schools = School::where('is_active', true)->get();

        foreach ($schools as $school) {
            $leadDays = (int) ($school->getSetting('inventory_expiry_alert_days', 30) ?? 30);

            $batches = InventoryBatch::where('school_id', $school->id)
                ->whereNotNull('expiry_date')
                ->where('is_expired', false)
                ->where('quantity_remaining', '>', 0)
                ->where('expiry_date', '<=', today()->addDays($leadDays))
                ->with('item')->get();

            foreach ($batches as $batch) {
                $daysLeft = (int) today()->diffInDays($batch->expiry_date, false);
                event(new InventoryExpiring($batch, $daysLeft));
            }
        }
    }

    public function getStockSummary(): Collection {
        return InventoryItem::withSum(['batches as stock_remaining' => function($q) {
            $q->where('quantity_remaining','>',0)
              ->where(fn($q2) => $q2->whereNull('expiry_date')->orWhere('expiry_date','>=',today()));
        }], 'quantity_remaining')
        ->with(['category', 'batches' => fn($q) => $q->orderByDesc('received_date')->limit(1)])
        ->get()
        ->map(function($item) {
            // SUM() over zero matching batches returns NULL, not 0 — an item that
            // has never received stock would otherwise carry a null stock_remaining.
            $item->stock_remaining = (int) ($item->stock_remaining ?? 0);
            $item->is_low_stock = $item->stock_remaining <= $item->reorder_level;
            // Most recent batch's unit cost — a reasonable current-value estimate
            // since InventoryItem itself carries no cost column (cost is per-batch).
            $item->unit_cost = (float) ($item->batches->first()?->unit_cost ?? 0);
            return $item;
        });
    }
}
