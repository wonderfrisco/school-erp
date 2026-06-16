<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthRecord extends Model {
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'last_physical_exam' => 'date',
    ];

    public function student(): BelongsTo    { return $this->belongsTo(Student::class); }
    public function updatedBy(): BelongsTo  { return $this->belongsTo(User::class, 'updated_by'); }

    public function hasConditions(): bool {
        return !empty($this->known_conditions) || !empty($this->allergies);
    }

    public function conditionAlert(): string {
        $parts = [];
        if (!empty($this->allergies))         $parts[] = 'Allergies: ' . $this->allergies;
        if (!empty($this->known_conditions))  $parts[] = 'Conditions: ' . $this->known_conditions;
        return implode(' | ', $parts);
    }

    public function bmi(): ?float {
        if (!$this->height_cm || !$this->weight_kg) return null;
        $h = $this->height_cm / 100;
        return round($this->weight_kg / ($h * $h), 1);
    }
}
