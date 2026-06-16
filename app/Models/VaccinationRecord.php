<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VaccinationRecord extends Model {
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'date_given'    => 'date',
        'next_due_date' => 'date',
    ];

    public function student(): BelongsTo    { return $this->belongsTo(Student::class); }
    public function recordedBy(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }

    public function isOverdue(): bool {
        return $this->next_due_date && $this->next_due_date->isPast();
    }
}
