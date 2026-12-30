<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class House extends Model
{
    use HasFactory, HasSchoolTenant;

    protected $fillable = [
        'school_id', 'color_id', 'name', 'gender',
        'house_number', 'capacity', 'current_count', 'is_closed',
    ];

    protected $casts = [
        'capacity'      => 'integer',
        'current_count' => 'integer',
        'is_closed'     => 'boolean',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function school(): BelongsTo      { return $this->belongsTo(School::class); }
    public function color(): BelongsTo       { return $this->belongsTo(Color::class); }
    /** House masters/mistresses: staff whose house_id is this house (gives them the house dashboard and access). */
    public function houseMasters(): HasMany  { return $this->hasMany(Staff::class)->orderBy('full_name'); }
    public function students(): HasMany      { return $this->hasMany(Student::class); }
    public function staffMembers(): HasMany  { return $this->hasMany(Staff::class); }
    public function points(): HasMany        { return $this->hasMany(HousePoint::class); }

    // ── Capacity helpers ──────────────────────────────────────────────────────
    // Accept an injected live count (from withCount) to avoid hitting current_count.
    // Falls back to students_count attribute, then current_count as last resort.

    public function isFull(?int $liveCount = null): bool
    {
        $n = $liveCount ?? ($this->students_count ?? $this->current_count);
        return $n >= $this->capacity;
    }

    public function isNearCapacity(?int $liveCount = null): bool
    {
        if ($this->capacity === 0) return false;
        $n = $liveCount ?? ($this->students_count ?? $this->current_count);
        return ($n / $this->capacity) >= 0.9;
    }

    public function occupancyPercent(?int $liveCount = null): float
    {
        if ($this->capacity === 0) return 0;
        $n = $liveCount ?? ($this->students_count ?? $this->current_count);
        return round(min(100, ($n / $this->capacity) * 100), 1);
    }

    public function availableSlots(?int $liveCount = null): int
    {
        $n = $liveCount ?? ($this->students_count ?? $this->current_count);
        return max(0, $this->capacity - $n);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    /**
     * Houses with room remaining, evaluated with a live subquery so assignment
     * decisions are never based on a stale current_count.
     */
    public function scopeAvailable(Builder $query, ?int $activeYearId = null): Builder
    {
        $yearClause = $activeYearId ? ' AND s.academic_year_id = ?' : '';
        return $query
            ->where('is_closed', false)
            ->whereRaw(
                "(SELECT COUNT(*) FROM students s
                  WHERE s.house_id = houses.id
                    AND s.is_active = 1
                    AND s.deleted_at IS NULL{$yearClause}
                 ) < houses.capacity",
                $activeYearId ? [$activeYearId] : []
            );
    }

    public function scopeForGender(Builder $query, string $gender): Builder
    {
        return $query->where('gender', $gender);
    }

    /**
     * Narrow a house query to those the given user may access.
     * See User::houseAccess() for the scoping rules.
     */
    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        $access = $user->houseAccess();

        return match ($access['mode']) {
            'genders' => $query->whereIn('gender', $access['genders']),
            // Empty id set → match nothing (unassigned junior sees no houses)
            'houses'  => $query->whereIn('id', $access['house_ids'] ?: [0]),
            default   => $query,
        };
    }

    /** Whether a single house is accessible to the given user. */
    public function accessibleBy(User $user): bool
    {
        $access = $user->houseAccess();

        return match ($access['mode']) {
            'genders' => in_array($this->gender, $access['genders'], true),
            'houses'  => in_array($this->id, $access['house_ids'], true),
            default   => true,
        };
    }
}
