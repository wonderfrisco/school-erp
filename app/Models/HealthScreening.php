<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class HealthScreening extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'screening_date' => 'date',
    ];

    public function school(): BelongsTo { return $this->belongsTo(School::class); }
    public function class_(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
    public function conductedBy(): BelongsTo { return $this->belongsTo(User::class, 'conducted_by'); }
    public function results(): HasMany { return $this->hasMany(HealthScreeningResult::class, 'screening_id'); }

    public function completionRate(): int
    {
        $total = $this->results()->count();
        if ($total === 0) return 0;
        $done = $this->results()->where('result', '!=', 'absent')->count();
        return (int) round(($done / $total) * 100);
    }

    public function passRate(): int
    {
        $screened = $this->results()->where('result', '!=', 'absent')->count();
        if ($screened === 0) return 0;
        $passed = $this->results()->where('result', 'pass')->count();
        return (int) round(($passed / $screened) * 100);
    }

    public const TYPES = [
        'vision'  => 'Vision Test',
        'hearing' => 'Hearing Test',
        'bmi'     => 'BMI / Weight Check',
        'dental'  => 'Dental Check',
        'general' => 'General Health Check',
        'other'   => 'Other',
    ];

    public const STATUSES = [
        'planned'     => 'Planned',
        'in_progress' => 'In Progress',
        'completed'   => 'Completed',
    ];
}
