<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchemeOfWorkWeek extends Model
{
    protected $fillable = [
        'scheme_id', 'week_number', 'topic', 'subtopics',
        'learning_objectives', 'resources', 'notes',
    ];

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(SchemeOfWork::class, 'scheme_id');
    }

    public function lessonPlans(): HasMany
    {
        return $this->hasMany(LessonPlan::class, 'scheme_week_id');
    }
}
