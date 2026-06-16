<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{HasMany, BelongsTo, BelongsToMany};

class SchoolClass extends Model
{
    use HasFactory, HasSchoolTenant;

    protected $table    = 'classes';
    protected $fillable = [
        'school_id','program_id','name','level','level_number',
        'program','capacity','is_active',
    ];
    protected $casts    = ['is_active'=>'boolean','capacity'=>'integer'];

    public function school(): BelongsTo     { return $this->belongsTo(School::class); }
    public function program(): BelongsTo    { return $this->belongsTo(Program::class); }
    public function streams(): HasMany      { return $this->hasMany(Stream::class, 'class_id'); }
    public function students(): HasMany     { return $this->hasMany(Student::class, 'class_id'); }
    public function staff(): HasMany        { return $this->hasMany(Staff::class, 'class_id'); }
    public function grades(): HasMany       { return $this->hasMany(Grade::class, 'class_id'); }

    /** All subjects attached to this class via pivot */
    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'class_id');
    }

    /** Subjects through pivot (BelongsToMany) */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'class_subjects', 'class_id', 'subject_id')
            ->withPivot('subject_type', 'elective_group', 'sort_order')
            ->withTimestamps();
    }

    /** Core subjects only */
    public function coreSubjects(): BelongsToMany
    {
        return $this->subjects()->wherePivot('subject_type', 'core');
    }

    /** Standalone mandatory electives */
    public function mandatoryElectives(): BelongsToMany
    {
        return $this->subjects()->wherePivot('subject_type', 'elective_mandatory');
    }

    /** Grouped electives (student picks one per group) */
    public function groupedElectives(): BelongsToMany
    {
        return $this->subjects()->wherePivot('subject_type', 'elective_group');
    }

    // ── Capacity helpers ──────────────────────────────────────────────────────
    // Accept an injected live count (from withCount) to avoid an extra query.
    // Falls back to the students_count attribute when present.

    private function liveCount(?int $injected): int
    {
        return $injected ?? ($this->students_count ?? 0);
    }

    public function isFull(?int $liveCount = null): bool
    {
        return $this->capacity > 0 && $this->liveCount($liveCount) >= $this->capacity;
    }

    public function isNearCapacity(?int $liveCount = null): bool
    {
        if (!$this->capacity) return false;
        return ($this->liveCount($liveCount) / $this->capacity) >= 0.9;
    }

    public function occupancyPercent(?int $liveCount = null): float
    {
        if (!$this->capacity) return 0;
        return round(min(100, ($this->liveCount($liveCount) / $this->capacity) * 100), 1);
    }

    public function availableSlots(?int $liveCount = null): int
    {
        return max(0, ($this->capacity ?? 0) - $this->liveCount($liveCount));
    }

    /** Display label for the level (Primary / JHS / SHS). */
    public function levelLabel(): string
    {
        return match ($this->level) {
            'primary' => 'Primary',
            'jhs'     => 'JHS',
            'shs'     => 'SHS',
            default   => ucfirst((string) $this->level),
        };
    }

    /** Stable key for a level+number band, e.g. "shs-1". */
    public function bandKey(): string
    {
        return $this->level . '-' . $this->level_number;
    }

    /** Human band label combining level and number, e.g. "SHS 1". */
    public function bandLabel(): string
    {
        return trim($this->levelLabel() . ' ' . $this->level_number);
    }

    /** Sort weight so bands order Primary → JHS → SHS, then by number. */
    public function bandOrder(): int
    {
        $weight = ['primary' => 1, 'jhs' => 2, 'shs' => 3][$this->level] ?? 9;
        return $weight * 100 + (int) $this->level_number;
    }

    /** Hex colour for this class's level — used to theme exports/PDFs. */
    public function levelHex(): string
    {
        return match ($this->level) {
            'shs'     => '8B5CF6', // violet-500
            'jhs'     => '14B8A6', // teal-500
            'primary' => 'F59E0B', // amber-500
            default   => '64748B', // slate-500
        };
    }

    // ── Access scoping ──────────────────────────────────────────────────────
    // See User::classAccess() for the rules.

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        $access = $user->classAccess();

        return match ($access['mode']) {
            'classes' => $query->whereIn('id', $access['class_ids'] ?: [0]),
            default   => $query,
        };
    }

    public function accessibleBy(User $user): bool
    {
        $access = $user->classAccess();

        return match ($access['mode']) {
            'classes' => in_array($this->id, $access['class_ids'], true),
            default   => true,
        };
    }
}
