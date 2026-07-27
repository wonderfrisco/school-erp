<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TutoringResponse extends Model
{
    protected $fillable = [
        'tutoring_request_id', 'tutor_student_id',
        'message', 'available_times', 'status',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(TutoringRequest::class, 'tutoring_request_id');
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'tutor_student_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isAccepted(): bool
    {
        return $this->status === 'accepted';
    }
}
