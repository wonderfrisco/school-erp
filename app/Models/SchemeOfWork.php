<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchemeOfWork extends Model
{
    use HasSchoolTenant;

    // The migration names it schemes_of_work; Laravel would guess scheme_of_works.
    protected $table = 'schemes_of_work';

    protected $fillable = [
        'school_id', 'subject_id', 'class_id', 'term_id', 'academic_year_id',
        'title', 'description', 'status', 'created_by',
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function weeks(): HasMany
    {
        return $this->hasMany(SchemeOfWorkWeek::class, 'scheme_id')->orderBy('week_number');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function statusBadge(): array
    {
        return match ($this->status) {
            'published' => ['label' => 'Published', 'color' => 'text-emerald-700', 'bg' => 'bg-emerald-50 dark:bg-emerald-900/30'],
            default => ['label' => 'Draft',     'color' => 'text-gray-500',    'bg' => 'bg-gray-100 dark:bg-slate-700/50'],
        };
    }
}
