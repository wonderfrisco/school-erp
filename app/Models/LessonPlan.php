<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonPlan extends Model
{
    use HasSchoolTenant;

    protected $fillable = [
        'school_id', 'subject_id', 'class_id', 'term_id', 'academic_year_id',
        'teacher_id', 'scheme_week_id',
        'week_number', 'week_start_date', 'title', 'topic',
        'objectives', 'introduction', 'development', 'conclusion',
        'assessment_methods', 'resources_materials', 'remarks',
        'status', 'submitted_at', 'reviewed_by', 'reviewed_at', 'review_comment',
    ];

    protected $casts = [
        'week_start_date' => 'date',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function class_(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function schemeWeek(): BelongsTo
    {
        return $this->belongsTo(SchemeOfWorkWeek::class, 'scheme_week_id');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isReturned(): bool
    {
        return $this->status === 'returned';
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'returned']);
    }

    public function statusBadge(): array
    {
        return match ($this->status) {
            'submitted' => ['label' => 'Pending Review', 'color' => 'text-amber-700 dark:text-amber-400',  'bg' => 'bg-amber-50 dark:bg-amber-900/30'],
            'approved' => ['label' => 'Approved',       'color' => 'text-emerald-700 dark:text-emerald-400', 'bg' => 'bg-emerald-50 dark:bg-emerald-900/30'],
            'returned' => ['label' => 'Returned',       'color' => 'text-red-600 dark:text-red-400',      'bg' => 'bg-red-50 dark:bg-red-900/30'],
            default => ['label' => 'Draft',          'color' => 'text-gray-500 dark:text-slate-400',   'bg' => 'bg-gray-100 dark:bg-slate-700/50'],
        };
    }
}
