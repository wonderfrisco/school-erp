<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class LmsQuiz extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_published' => 'boolean', 'shuffle_questions' => 'boolean', 'shuffle_answers' => 'boolean', 'show_answers_after' => 'boolean', 'available_from' => 'datetime', 'available_until' => 'datetime'];

    public function course(): BelongsTo { return $this->belongsTo(LmsCourse::class, 'course_id'); }
    public function module(): BelongsTo { return $this->belongsTo(LmsModule::class, 'module_id'); }
    public function questions(): HasMany { return $this->hasMany(LmsQuestion::class, 'quiz_id')->orderBy('sort_order'); }
    public function attempts(): HasMany { return $this->hasMany(LmsQuizAttempt::class, 'quiz_id'); }

    public function isAvailable(): bool
    {
        if (!$this->is_published) return false;
        if ($this->available_from && now()->lt($this->available_from)) return false;
        if ($this->available_until && now()->gt($this->available_until)) return false;
        return true;
    }

    public function studentAttempts(int $studentId): int { return $this->attempts()->where('student_id', $studentId)->count(); }
    public function canAttempt(int $studentId): bool { return $this->studentAttempts($studentId) < $this->attempts_allowed; }
    public function bestScore(int $studentId): ?float { return $this->attempts()->where('student_id', $studentId)->max('percentage'); }
    public function avgClassScore(): float { return (float) $this->attempts()->avg('percentage'); }

    public function scoreForGradebook(int $studentId): float
    {
        $q = $this->attempts()->where('student_id', $studentId)->whereNotNull('finished_at');
        return (float) match ($this->score_method) {
            'latest'  => $q->latest('finished_at')->value('percentage') ?? 0,
            'average' => $q->avg('percentage') ?? 0,
            default   => $q->max('percentage') ?? 0, // 'best'
        };
    }
}
