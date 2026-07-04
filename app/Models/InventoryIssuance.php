<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryIssuance extends Model
{
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['issued_date' => 'date', 'estimated_value' => 'decimal:2', 'approved_at' => 'datetime'];

    public function item(): BelongsTo     { return $this->belongsTo(InventoryItem::class, 'inventory_item_id'); }
    public function batch(): BelongsTo   { return $this->belongsTo(InventoryBatch::class, 'inventory_batch_id'); }
    public function issuedBy(): BelongsTo { return $this->belongsTo(User::class, 'issued_by'); }
    public function approvedBy(): BelongsTo  { return $this->belongsTo(User::class, 'approved_by'); }
    public function rejectedBy(): BelongsTo { return $this->belongsTo(User::class, 'rejected_by'); }
}
