<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasManyThrough};

class LmsCourse extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['published_at' => 'datetime', 'allow_self_enroll' => 'boolean'];

    public function teacher(): BelongsTo { return $this->belongsTo(User::class, 'teacher_id'); }
    public function class_(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
    public function modules(): HasMany { return $this->hasMany(LmsModule::class, 'course_id')->orderBy('sort_order'); }
    public function enrollments(): HasMany { return $this->hasMany(LmsEnrollment::class, 'course_id'); }
    public function assignments(): HasMany { return $this->hasMany(LmsAssignment::class, 'course_id'); }
    public function quizzes(): HasMany { return $this->hasMany(LmsQuiz::class, 'course_id'); }

    public function lessonsCount(): int
    {
        return LmsLesson::whereHas('module', fn($q) => $q->where('course_id', $this->id))->count();
    }

    public function publishedLessonsCount(): int
    {
        return LmsLesson::whereHas('module', fn($q) => $q->where('course_id', $this->id))->where('is_published', true)->count();
    }

    public function enrolledCount(): int { return $this->enrollments()->where('status', 'active')->count(); }

    public function avgProgress(): int
    {
        return (int) $this->enrollments()->where('status', 'active')->avg('progress_percent');
    }
}
