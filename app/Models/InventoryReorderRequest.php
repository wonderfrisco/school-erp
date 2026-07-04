<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryReorderRequest extends Model
{
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts = ['approved_at' => 'datetime'];

    public function item(): BelongsTo { return $this->belongsTo(InventoryItem::class, 'inventory_item_id'); }
    public function vendor(): BelongsTo { return $this->belongsTo(InventoryVendor::class, 'inventory_vendor_id'); }
    public function requestedBy(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function approvedBy(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function receivedBatch(): BelongsTo { return $this->belongsTo(InventoryBatch::class, 'received_batch_id'); }
}
