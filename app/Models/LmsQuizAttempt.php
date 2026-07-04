<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class LmsQuizAttempt extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['started_at' => 'datetime', 'finished_at' => 'datetime', 'is_auto_submitted' => 'boolean'];

    public function quiz(): BelongsTo { return $this->belongsTo(LmsQuiz::class, 'quiz_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function answers(): HasMany { return $this->hasMany(LmsQuizAnswer::class, 'attempt_id'); }

    public function isInProgress(): bool { return $this->started_at && !$this->finished_at; }
    public function isTimedOut(): bool
    {
        if (!$this->started_at || !$this->quiz?->time_limit_minutes) return false;
        return now()->gt($this->started_at->addMinutes($this->quiz->time_limit_minutes));
    }

    public function timeRemaining(): ?int
    {
        if (!$this->started_at || !$this->quiz?->time_limit_minutes) return null;
        $end = $this->started_at->addMinutes($this->quiz->time_limit_minutes);
        return max(0, now()->diffInSeconds($end, false));
    }
}
