<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryStockAuditItem extends Model
{
    protected $guarded = ['id'];

    public function audit(): BelongsTo { return $this->belongsTo(InventoryStockAudit::class, 'audit_id'); }
    public function item(): BelongsTo { return $this->belongsTo(InventoryItem::class, 'inventory_item_id'); }
}
