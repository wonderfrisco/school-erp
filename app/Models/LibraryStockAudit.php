<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class LibraryStockAudit extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['audit_date' => 'date', 'adjustments_applied_at' => 'datetime'];

    public function conductor(): BelongsTo { return $this->belongsTo(User::class, 'conducted_by'); }
    public function items(): HasMany { return $this->hasMany(LibraryStockAuditItem::class, 'audit_id'); }

    public function getCheckedCountAttribute(): int
    {
        return $this->items()->whereNotNull('found_quantity')->count();
    }

    public function getProgressPercentAttribute(): int
    {
        return $this->total_expected_items > 0
            ? (int) round(($this->checked_count / $this->total_expected_items) * 100)
            : 0;
    }

    public function getTotalExpectedItemsAttribute(): int
    {
        return $this->items()->count();
    }
}
