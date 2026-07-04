<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class HealthVisit extends Model
{
    use HasSchoolTenant;

    protected $table   = 'sick_bay_visits';
    protected $guarded = ['id'];

    protected $casts = [
        'visit_date'           => 'date',
        'discharge_date'       => 'date',
        'follow_up_date'       => 'date',
        'referred_to_hospital' => 'boolean',
        'admitted_to_sick_bay' => 'boolean',
        'attachments'          => 'array',
    ];

    public function student(): BelongsTo       { return $this->belongsTo(Student::class); }
    public function attendingStaff(): BelongsTo { return $this->belongsTo(Staff::class, 'attending_staff_id'); }
    public function recordedBy(): BelongsTo     { return $this->belongsTo(User::class, 'recorded_by'); }
    public function dispensedMedications(): HasMany { return $this->hasMany(VisitMedication::class, 'visit_id'); }
    public function incident(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(HealthIncident::class, 'visit_id'); }

    public function getIsAdmittedAttribute(): bool
    {
        return (bool) $this->admitted_to_sick_bay && is_null($this->discharge_date);
    }

    public function visitTypeLabel(): string
    {
        return match ($this->visit_type ?? 'illness') {
            'illness'       => 'Illness',
            'injury'        => 'Injury',
            'mental_health' => 'Mental Health',
            'routine'       => 'Routine Check',
            default         => 'Other',
        };
    }

    public function visitTypeColor(): string
    {
        return match ($this->visit_type ?? 'illness') {
            'illness'       => '#3b82f6',
            'injury'        => '#f97316',
            'mental_health' => '#8b5cf6',
            'routine'       => '#10b981',
            default         => '#6b7280',
        };
    }

    public function statusLabel(): string
    {
        if ($this->referred_to_hospital) return 'Referred';
        if ($this->is_admitted)          return 'In Sick Bay';
        if ($this->discharge_date)       return 'Discharged';
        return 'Outpatient';
    }

    public function statusBadgeClass(): string
    {
        if ($this->referred_to_hospital) return 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300';
        if ($this->is_admitted)          return 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-300';
        if ($this->discharge_date)       return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
        return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300';
    }

    public function admittedSince(): string
    {
        return $this->visit_date->diffForHumans();
    }

    public function isFollowUpDue(): bool
    {
        return $this->follow_up_date && $this->follow_up_date->lte(today()->addDays(3));
    }

    public function isFollowUpOverdue(): bool
    {
        return $this->follow_up_date && $this->follow_up_date->isPast();
    }
}
