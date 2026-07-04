<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class LmsAssignment extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['due_date' => 'datetime', 'is_published' => 'boolean', 'allow_late' => 'boolean', 'allow_resubmission' => 'boolean', 'is_group_assignment' => 'boolean'];

    public function course(): BelongsTo { return $this->belongsTo(LmsCourse::class, 'course_id'); }
    public function module(): BelongsTo { return $this->belongsTo(LmsModule::class, 'module_id'); }
    public function submissions(): HasMany { return $this->hasMany(LmsSubmission::class, 'assignment_id'); }

    public function isOverdue(): bool { return $this->due_date && $this->due_date->isPast(); }
    public function submittedCount(): int { return $this->submissions()->count(); }
    public function gradedCount(): int { return $this->submissions()->where('status', 'graded')->count(); }
    public function avgScore(): ?float { return $this->submissions()->where('status', 'graded')->avg('score'); }
}
