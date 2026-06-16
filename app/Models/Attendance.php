<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'date'         => 'date',
        'marked_at'    => 'datetime',
        'edited_at'    => 'datetime',
        'is_backdated' => 'boolean',
        'period'       => 'integer',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function student(): BelongsTo      { return $this->belongsTo(Student::class); }
    public function staff(): BelongsTo        { return $this->belongsTo(Staff::class); }
    public function class(): BelongsTo        { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function term(): BelongsTo         { return $this->belongsTo(Term::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function markedBy(): BelongsTo     { return $this->belongsTo(User::class, 'marked_by'); }
    public function editedBy(): BelongsTo     { return $this->belongsTo(User::class, 'edited_by'); }
    public function subject(): BelongsTo      { return $this->belongsTo(Subject::class); }
    public function excuse(): BelongsTo       { return $this->belongsTo(AttendanceExcuse::class, 'excuse_id'); }
    public function editLogs(): HasMany       { return $this->hasMany(AttendanceEditLog::class); }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeDaily(Builder $query): Builder
    {
        return $query->where('period', 0);
    }

    public function scopeForPeriod(Builder $query, int $period): Builder
    {
        return $query->where('period', $period);
    }

    public function scopeBackdated(Builder $query): Builder
    {
        return $query->where('is_backdated', true);
    }

    public function scopeForStudent(Builder $query, int $studentId): Builder
    {
        return $query->where('student_id', $studentId)->where('attendee_type', 'student');
    }

    // ── Accessors ────────────────────────────────────────────────────────────

    public function getIsEditedAttribute(): bool
    {
        return $this->edited_at !== null;
    }

    public function getIsDailyAttribute(): bool
    {
        return $this->period === 0;
    }
}
