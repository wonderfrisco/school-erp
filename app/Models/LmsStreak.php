<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsStreak extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['activity_date' => 'date'];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }

    public static function recordActivity(int $studentId): self
    {
        $today = today();
        $existing = static::where('student_id', $studentId)->where('activity_date', $today)->first();
        if ($existing) return $existing;

        $yesterday = static::where('student_id', $studentId)->where('activity_date', $today->copy()->subDay())->first();
        $currentStreak = ($yesterday?->current_streak ?? 0) + 1;
        $longest = static::where('student_id', $studentId)->max('longest_streak') ?? 0;

        return static::create([
            'student_id' => $studentId,
            'activity_date' => $today,
            'current_streak' => $currentStreak,
            'longest_streak' => max($currentStreak, $longest),
        ]);
    }
}
