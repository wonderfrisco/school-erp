<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * reserved_type is the single source of truth for period classification.
 *
 * Values:
 *   none             — normal teaching period
 *   break            — student + teacher break (lunch, morning break)
 *   teacher_activity — staff meeting, PD, assembly (students free; teachers occupied)
 *   student_activity — morning assembly, games (teachers present; students occupied)
 *   school_activity  — whole-school event (blocks both teachers and students)
 */
class TimetablePeriod extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function slots(): HasMany { return $this->hasMany(TimetableSlot::class, 'period_id'); }

    // ── Computed type checks ──────────────────────────────────────────────

    public function isTeachable(): bool
    {
        return $this->reserved_type === 'none';
    }

    public function isReserved(): bool
    {
        return $this->reserved_type !== 'none';
    }

    public function isBreak(): bool
    {
        return $this->reserved_type === 'break';
    }

    public function blocksTeachers(): bool
    {
        return in_array($this->reserved_type, ['break', 'teacher_activity', 'school_activity'], true);
    }

    public function blocksStudents(): bool
    {
        return in_array($this->reserved_type, ['break', 'student_activity', 'school_activity'], true);
    }

    // ── Backward-compatible accessor so old code using ->is_break still works ──
    public function getIsBreakAttribute(): bool
    {
        return $this->reserved_type === 'break';
    }

    public function getTeacherReservedAttribute(): bool
    {
        return in_array($this->reserved_type, ['teacher_activity', 'school_activity'], true);
    }

    public function getStudentReservedAttribute(): bool
    {
        return in_array($this->reserved_type, ['student_activity', 'school_activity'], true);
    }

    // ── Display labels ────────────────────────────────────────────────────

    public function displayLabel(): string
    {
        return match ($this->reserved_type) {
            'break'            => 'Break',
            'teacher_activity' => $this->reserved_label ?: 'Staff Activity',
            'student_activity' => $this->reserved_label ?: 'Student Activity',
            'school_activity'  => $this->reserved_label ?: 'School Activity',
            default            => '',
        };
    }

    public function teacherLabel(): string
    {
        return match ($this->reserved_type) {
            'break'            => 'Break',
            'teacher_activity',
            'school_activity'  => $this->reserved_label ?: 'Reserved',
            default            => '',
        };
    }

    public function studentLabel(): string
    {
        return match ($this->reserved_type) {
            'break'            => 'Break',
            'student_activity',
            'school_activity'  => $this->reserved_label ?: 'Reserved',
            default            => '',
        };
    }

    // ── Time helpers ──────────────────────────────────────────────────────

    public function timeRange(): string
    {
        return substr($this->start_time, 0, 5) . ' – ' . substr($this->end_time, 0, 5);
    }

    public function durationMinutes(): int
    {
        $start = \Carbon\Carbon::parse($this->start_time);
        $end   = \Carbon\Carbon::parse($this->end_time);
        return (int) $start->diffInMinutes($end);
    }

    // ── Scopes ────────────────────────────────────────────────────────────

    public function scopeTeachable($query)
    {
        return $query->where('reserved_type', 'none')->where('is_active', true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }
}
