<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsQuestion extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['options' => 'array', 'correct_answer' => 'array'];

    public const TYPES = [
        'mcq_single'   => 'Multiple Choice (Single)',
        'mcq_multi'    => 'Multiple Choice (Multiple)',
        'true_false'   => 'True / False',
        'short_answer' => 'Short Answer',
        'essay'        => 'Essay',
        'fill_blank'   => 'Fill in the Blank',
    ];

    public function quiz(): BelongsTo { return $this->belongsTo(LmsQuiz::class, 'quiz_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }

    public function isAutoGradable(): bool
    {
        return in_array($this->type, ['mcq_single', 'mcq_multi', 'true_false', 'fill_blank']);
    }

    public function checkAnswer($answer): bool
    {
        $correct = $this->correct_answer;
        if (!$correct || $answer === null || $answer === '') return false;

        return match ($this->type) {
            'mcq_single', 'true_false' => strtolower(trim(is_array($answer) ? ($answer[0] ?? '') : $answer)) === strtolower(trim(is_array($correct) ? ($correct[0] ?? '') : $correct)),
            'mcq_multi' => !empty($answer) && empty(array_diff((array) $answer, (array) $correct)) && empty(array_diff((array) $correct, (array) $answer)),
            'fill_blank', 'short_answer' => in_array(strtolower(trim(is_array($answer) ? ($answer[0] ?? '') : $answer)), array_map(fn($a) => strtolower(trim($a)), (array) $correct)),
            default => false,
        };
    }
}
