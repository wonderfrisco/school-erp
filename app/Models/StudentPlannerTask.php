<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentPlannerTask extends Model
{
    use HasSchoolTenant;

    protected $fillable = [
        'school_id', 'student_id', 'goal_id', 'subject_id',
        'title', 'description', 'due_date', 'due_time',
        'priority', 'status', 'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(StudentGoal::class, 'goal_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function isDone(): bool
    {
        return $this->status === 'done';
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'done'
            && $this->due_date !== null
            && $this->due_date->isPast();
    }

    public function priorityBadge(): string
    {
        return match ($this->priority) {
            'high' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
            'medium' => 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400',
            default => 'bg-gray-100 dark:bg-slate-800 text-gray-500 dark:text-slate-400',
        };
    }
}
