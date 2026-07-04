<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitMedication extends Model
{
    protected $guarded = ['id'];

    public function visit(): BelongsTo { return $this->belongsTo(HealthVisit::class, 'visit_id'); }
    public function medication(): BelongsTo { return $this->belongsTo(ClinicMedication::class, 'medication_id'); }
}
