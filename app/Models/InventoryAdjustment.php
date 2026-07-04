<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryAdjustment extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = ['quantity_delta' => 'integer', 'quantity_before' => 'integer', 'quantity_after' => 'integer'];

    public function batch(): BelongsTo  { return $this->belongsTo(InventoryBatch::class, 'inventory_batch_id'); }
    public function item(): BelongsTo   { return $this->belongsTo(InventoryItem::class, 'inventory_item_id'); }
    public function adjustedBy(): BelongsTo { return $this->belongsTo(User::class, 'adjusted_by'); }

    public function getTypeLabelAttribute(): string {
        return match($this->type) {
            'write_off'  => 'Write-Off',
            'correction' => 'Correction',
            'found'      => 'Stock Found',
            default      => ucfirst($this->type),
        };
    }
}
