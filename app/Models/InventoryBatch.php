<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryBatch extends Model
{
    use HasFactory, HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = [
        'received_date'      => 'date',
        'expiry_date'        => 'date',
        'is_expired'         => 'boolean',
        'expiry_alerted_at'  => 'datetime',
        'unit_cost'          => 'decimal:2',
        'total_cost'         => 'decimal:2',
    ];

    public function item(): BelongsTo       { return $this->belongsTo(InventoryItem::class, 'inventory_item_id'); }
    public function receivedBy(): BelongsTo { return $this->belongsTo(User::class, 'received_by'); }
    public function issuances(): HasMany    { return $this->hasMany(InventoryIssuance::class); }
    public function vendor(): BelongsTo     { return $this->belongsTo(InventoryVendor::class, 'inventory_vendor_id'); }

    public function getIsExpiredAttribute(): bool {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    public function getIsExpiringAttribute(): bool {
        return $this->expiry_date && !$this->expiry_date->isPast()
            && $this->expiry_date->lte(now()->addDays(30));
    }
}
