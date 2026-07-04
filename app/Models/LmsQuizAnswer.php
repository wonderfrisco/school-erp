<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsQuizAnswer extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['answer' => 'array', 'is_correct' => 'boolean'];

    public function attempt(): BelongsTo { return $this->belongsTo(LmsQuizAttempt::class, 'attempt_id'); }
    public function question(): BelongsTo { return $this->belongsTo(LmsQuestion::class, 'question_id'); }
}
