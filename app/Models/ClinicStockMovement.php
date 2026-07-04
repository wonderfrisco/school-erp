<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicStockMovement extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    public function medication(): BelongsTo { return $this->belongsTo(ClinicMedication::class, 'medication_id'); }
    public function visit(): BelongsTo { return $this->belongsTo(HealthVisit::class, 'visit_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function recordedBy(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'in'         => 'Stock In',
            'out'        => 'Dispensed',
            'adjustment' => 'Adjustment',
            'expired'    => 'Expired',
            default      => $this->type,
        };
    }

    public function typeColor(): string
    {
        return match ($this->type) {
            'in'         => 'emerald',
            'out'        => 'blue',
            'adjustment' => 'amber',
            'expired'    => 'red',
            default      => 'gray',
        };
    }
}
