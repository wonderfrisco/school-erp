<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TutoringRequest extends Model
{
    use HasSchoolTenant;

    protected $fillable = [
        'school_id', 'student_id', 'subject_id', 'title',
        'description', 'preferred_time', 'status',
        'matched_tutor_id', 'closed_at',
    ];

    protected $casts = [
        'closed_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function matchedTutor(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'matched_tutor_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(TutoringResponse::class, 'tutoring_request_id');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isMatched(): bool
    {
        return $this->status === 'matched';
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'matched' => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400',
            'closed' => 'bg-gray-100 dark:bg-slate-800 text-gray-500 dark:text-slate-400',
            default => 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400',
        };
    }
}
