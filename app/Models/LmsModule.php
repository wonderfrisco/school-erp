<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class LmsModule extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_published' => 'boolean', 'is_locked' => 'boolean'];

    public function course(): BelongsTo { return $this->belongsTo(LmsCourse::class, 'course_id'); }
    public function lessons(): HasMany { return $this->hasMany(LmsLesson::class, 'module_id')->orderBy('sort_order'); }
    public function prerequisite(): BelongsTo { return $this->belongsTo(self::class, 'prerequisite_module_id'); }

    public function completionPercent(int $studentId): int
    {
        $total = $this->lessons()->where('is_published', true)->count();
        if ($total === 0) return 0;
        $done = LmsLessonProgress::where('student_id', $studentId)
            ->whereIn('lesson_id', $this->lessons()->pluck('id'))
            ->where('status', 'completed')->count();
        return (int) round($done / $total * 100);
    }
}
