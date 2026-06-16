<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceAlert extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'last_escalated_at' => 'datetime',
        'acknowledged_at'   => 'datetime',
        'escalation_level'  => 'integer',
        'threshold'         => 'integer',
        'current_value'     => 'integer',
        'total_days'        => 'integer',
        'present_days'      => 'integer',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function student(): BelongsTo        { return $this->belongsTo(Student::class); }
    public function term(): BelongsTo           { return $this->belongsTo(Term::class); }
    public function acknowledgedBy(): BelongsTo { return $this->belongsTo(User::class, 'acknowledged_by'); }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('acknowledged_at');
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeForTerm(Builder $query, int $termId): Builder
    {
        return $query->where('term_id', $termId);
    }

    // ── Accessors ────────────────────────────────────────────────────────────

    public function getIsAcknowledgedAttribute(): bool { return $this->acknowledged_at !== null; }
    public function getIsOpenAttribute(): bool         { return $this->acknowledged_at === null; }

    public function getEscalationLabelAttribute(): string
    {
        return match ($this->escalation_level) {
            1 => 'Class Teacher',
            2 => 'Head of Department',
            3 => 'Headmaster',
            default => 'None',
        };
    }
}
