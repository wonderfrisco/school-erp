<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsSubmission extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['submitted_at' => 'datetime', 'graded_at' => 'datetime', 'is_late' => 'boolean'];

    public function assignment(): BelongsTo { return $this->belongsTo(LmsAssignment::class, 'assignment_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function grader(): BelongsTo { return $this->belongsTo(User::class, 'graded_by'); }

    public function scorePct(): ?float
    {
        if (!$this->score || !$this->assignment) return null;
        return round($this->score / $this->assignment->max_score * 100, 1);
    }
}
