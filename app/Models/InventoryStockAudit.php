<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class InventoryStockAudit extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['audit_date' => 'date', 'adjustments_applied_at' => 'datetime'];

    public function conductor(): BelongsTo { return $this->belongsTo(User::class, 'conducted_by'); }
    public function items(): HasMany { return $this->hasMany(InventoryStockAuditItem::class, 'audit_id'); }

    public function getCheckedCountAttribute(): int
    {
        return $this->items()->whereNotNull('found_quantity')->count();
    }

    public function getTotalExpectedItemsAttribute(): int
    {
        return $this->items()->count();
    }
}
