<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableSubjectRequirement extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts   = ['needs_double_period' => 'boolean'];

    public function class_(): BelongsTo       { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function subject(): BelongsTo      { return $this->belongsTo(Subject::class); }
    public function teacher(): BelongsTo      { return $this->belongsTo(User::class, 'teacher_id'); }
    public function preferredRoom(): BelongsTo { return $this->belongsTo(TimetableRoom::class, 'preferred_room_id'); }
    public function term(): BelongsTo         { return $this->belongsTo(Term::class); }

    /**
     * Count assigned slots for this requirement.
     * NOTE: In loops (requirements list view) use TimetableSlot::assignedCountsFor()
     * to load all counts in one query instead of calling this per-row.
     */
    public function assignedPeriods(): int
    {
        return TimetableSlot::where('class_id', $this->class_id)
            ->where('subject_id', $this->subject_id)
            ->count();
    }

    /**
     * Use a pre-loaded count map (from TimetableSlot::assignedCountsFor) to
     * avoid the N+1 query. Returns the count from the map or falls back to a
     * fresh DB query if the map doesn't have this requirement.
     */
    public function assignedPeriodsFrom(array $countsMap): int
    {
        return $countsMap[$this->class_id . '-' . $this->subject_id] ?? $this->assignedPeriods();
    }

    public function isFulfilled(): bool
    {
        return $this->assignedPeriods() >= $this->periods_per_week;
    }

    public function isFulfilledFrom(array $countsMap): bool
    {
        return $this->assignedPeriodsFrom($countsMap) >= $this->periods_per_week;
    }

    public function fulfillmentPercent(): int
    {
        if ($this->periods_per_week <= 0) return 100;
        return min(100, (int) round(($this->assignedPeriods() / $this->periods_per_week) * 100));
    }

    public function fulfillmentPercentFrom(array $countsMap): int
    {
        if ($this->periods_per_week <= 0) return 100;
        return min(100, (int) round(($this->assignedPeriodsFrom($countsMap) / $this->periods_per_week) * 100));
    }
}
