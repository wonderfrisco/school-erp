<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsLessonProgress extends Model
{
    protected $table = 'lms_lesson_progress';
    protected $guarded = ['id'];
    protected $casts = ['started_at' => 'datetime', 'completed_at' => 'datetime'];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function lesson(): BelongsTo { return $this->belongsTo(LmsLesson::class, 'lesson_id'); }

    public function timeFormatted(): string
    {
        $s = $this->time_spent_seconds;
        if ($s >= 3600) return round($s / 3600, 1) . 'h';
        if ($s >= 60) return round($s / 60) . 'm';
        return $s . 's';
    }
}
