<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthScreeningResult extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'measurements'     => 'array',
        'follow_up_needed' => 'boolean',
    ];

    public function screening(): BelongsTo { return $this->belongsTo(HealthScreening::class, 'screening_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }

    public function resultLabel(): string
    {
        return match ($this->result) {
            'pass'     => 'Pass',
            'fail'     => 'Fail',
            'referral' => 'Referral',
            'absent'   => 'Absent',
            default    => $this->result,
        };
    }

    public function resultColor(): string
    {
        return match ($this->result) {
            'pass'     => 'emerald',
            'fail'     => 'red',
            'referral' => 'amber',
            'absent'   => 'gray',
            default    => 'gray',
        };
    }
}
