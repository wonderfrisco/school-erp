<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthIncident extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'incident_datetime'    => 'datetime',
        'resolved_at'          => 'datetime',
        'parent_notified'      => 'boolean',
        'headmaster_notified'  => 'boolean',
        'referred_to_hospital' => 'boolean',
        'photos'               => 'array',
    ];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function visit(): BelongsTo { return $this->belongsTo(HealthVisit::class, 'visit_id'); }
    public function reportedBy(): BelongsTo { return $this->belongsTo(User::class, 'reported_by'); }
    public function resolvedBy(): BelongsTo { return $this->belongsTo(User::class, 'resolved_by'); }

    public function severityLabel(): string
    {
        return match ($this->severity) {
            'minor'    => 'Minor',
            'moderate' => 'Moderate',
            'serious'  => 'Serious',
            'critical' => 'Critical',
            default    => $this->severity,
        };
    }

    public function severityColor(): string
    {
        return match ($this->severity) {
            'minor'    => 'emerald',
            'moderate' => 'amber',
            'serious'  => 'orange',
            'critical' => 'red',
            default    => 'gray',
        };
    }

    public function incidentTypeLabel(): string
    {
        return match ($this->incident_type) {
            'fall'          => 'Fall',
            'sports_injury' => 'Sports Injury',
            'fight'         => 'Fight / Altercation',
            'lab_accident'  => 'Lab Accident',
            'playground'    => 'Playground',
            'classroom'     => 'Classroom',
            default         => 'Other',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'open'          => 'Open',
            'investigating' => 'Investigating',
            'resolved'      => 'Resolved',
            'closed'        => 'Closed',
            default         => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'open'          => 'red',
            'investigating' => 'amber',
            'resolved'      => 'emerald',
            'closed'        => 'gray',
            default         => 'gray',
        };
    }

    public const INCIDENT_TYPES = [
        'fall'          => 'Fall',
        'sports_injury' => 'Sports Injury',
        'fight'         => 'Fight / Altercation',
        'lab_accident'  => 'Lab Accident',
        'playground'    => 'Playground Incident',
        'classroom'     => 'Classroom Incident',
        'other'         => 'Other',
    ];

    public const SEVERITIES = [
        'minor'    => 'Minor',
        'moderate' => 'Moderate',
        'serious'  => 'Serious',
        'critical' => 'Critical',
    ];

    public const STATUSES = [
        'open'          => 'Open',
        'investigating' => 'Investigating',
        'resolved'      => 'Resolved',
        'closed'        => 'Closed',
    ];
}
