<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisciplineRecord extends Model {
    use HasSchoolTenant, \App\Traits\Auditable;

    protected $guarded = ['id'];

    protected $casts = [
        'incident_date'            => 'date',
        'parent_notification_date' => 'date',
        'sanction_start_date'      => 'date',
        'sanction_end_date'        => 'date',
        'parent_notified'          => 'boolean',
        'sanction_completed'       => 'boolean',
        'resolved_at'              => 'datetime',
    ];

    public function student(): BelongsTo    { return $this->belongsTo(Student::class); }
    public function offense(): BelongsTo    { return $this->belongsTo(DisciplineOffense::class, 'discipline_offense_id'); }
    public function reportedBy(): BelongsTo { return $this->belongsTo(User::class, 'reported_by'); }
    public function resolvedBy(): BelongsTo { return $this->belongsTo(User::class, 'resolved_by'); }

    public function severityColor(): string {
        return match ($this->severity) {
            'moderate'         => '#f59e0b',
            'serious'          => '#f97316',
            'gross_misconduct' => '#ef4444',
            default            => '#6b7280',
        };
    }

    public function severityLabel(): string {
        return match ($this->severity) {
            'minor'            => 'Minor',
            'moderate'         => 'Moderate',
            'serious'          => 'Serious',
            'gross_misconduct' => 'Gross Misconduct',
            default            => ucfirst($this->severity ?? ''),
        };
    }

    public function statusLabel(): string {
        return match ($this->status ?? 'open') {
            'open'         => 'Open',
            'under_review' => 'Under Review',
            'action_taken' => 'Action Taken',
            'closed'       => 'Closed',
            default        => 'Open',
        };
    }

    public function statusColor(): string {
        return match ($this->status ?? 'open') {
            'open'         => '#ef4444',
            'under_review' => '#f59e0b',
            'action_taken' => '#3b82f6',
            'closed'       => '#059669',
            default        => '#ef4444',
        };
    }

    public function sanctionLabel(): string {
        return match ($this->sanction_type ?? 'none') {
            'verbal_warning'    => 'Verbal Warning',
            'written_warning'   => 'Written Warning',
            'detention'         => 'Detention',
            'suspension'        => 'Suspension',
            'community_service' => 'Community Service',
            'counselling'       => 'Counselling',
            'expulsion'         => 'Expulsion',
            'deboardenisation'  => 'Deboardenisation',
            default             => 'None',
        };
    }

    public function hasDatedSanction(): bool {
        return in_array($this->sanction_type ?? 'none', ['suspension','detention','community_service','deboardenisation']);
    }
}
