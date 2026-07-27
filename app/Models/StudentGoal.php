<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentGoal extends Model
{
    use HasSchoolTenant;

    protected $fillable = [
        'school_id', 'student_id', 'title', 'description',
        'target_date', 'category', 'status', 'progress',
    ];

    protected $casts = [
        'target_date' => 'date',
        'progress' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(StudentPlannerTask::class, 'goal_id');
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function categoryBadge(): string
    {
        return match ($this->category) {
            'academic' => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400',
            'personal' => 'bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400',
            'extracurricular' => 'bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400',
            default => 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-400',
        };
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'completed' => 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400',
            'abandoned' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
            default => 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400',
        };
    }
}
