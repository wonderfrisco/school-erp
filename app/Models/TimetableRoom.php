<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TimetableRoom extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['is_active' => 'boolean'];

    public function slots(): HasMany { return $this->hasMany(TimetableSlot::class, 'room_id'); }

    public const TYPES = [
        'classroom' => 'Classroom',
        'lab'       => 'Laboratory',
        'hall'      => 'Hall / Auditorium',
        'field'     => 'Sports Field',
        'library'   => 'Library',
        'other'     => 'Other',
    ];

    public function utilizationRate(?array $days = null): float
    {
        $days        = $days ?? TimetableSlot::activeDays();
        $periodCount = TimetablePeriod::teachable()->count();
        $totalSlots  = $periodCount * count($days);
        if ($totalSlots === 0) return 0.0;
        $used = $this->slots()->whereIn('day', $days)->count();
        return round(($used / $totalSlots) * 100, 1);
    }

    /**
     * Check whether this room is free at a specific period+day.
     */
    public function isAvailableAt(int $periodId, string $day, ?int $excludeSlotId = null): bool
    {
        return !TimetableSlot::where('room_id', $this->id)
            ->where('period_id', $periodId)
            ->where('day', $day)
            ->when($excludeSlotId, fn($q) => $q->where('id', '!=', $excludeSlotId))
            ->exists();
    }
}
