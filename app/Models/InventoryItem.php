<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use HasFactory, HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['is_perishable' => 'boolean', 'is_active' => 'boolean'];

    public function category(): BelongsTo   { return $this->belongsTo(InventoryCategory::class, 'inventory_category_id'); }
    public function batches(): HasMany      { return $this->hasMany(InventoryBatch::class); }
    public function issuances(): HasMany    { return $this->hasMany(InventoryIssuance::class); }
    public function reorderRequests(): HasMany { return $this->hasMany(InventoryReorderRequest::class); }

    public function activeBatches(): HasMany {
        return $this->hasMany(InventoryBatch::class)->where('quantity_remaining', '>', 0);
    }

    public function getTotalStockAttribute(): int {
        return $this->batches->sum('quantity_remaining');
    }

    public function getIsLowStockAttribute(): bool {
        return $this->total_stock <= $this->reorder_level;
    }

    public function getIsOutOfStockAttribute(): bool {
        return $this->total_stock === 0;
    }
}
