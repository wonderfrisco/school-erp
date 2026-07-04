<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Letter extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = [
        'received_date'  => 'date',
        'responded_at'   => 'datetime',
        'notified_at'    => 'datetime',
        'sla_deadline'   => 'datetime',
        'escalated_at'   => 'datetime',
        'sla_breached'   => 'boolean',
        'confidential'   => 'boolean',
    ];

    // ── Relationships ───────────────────────────────────────────────────────
    public function relatedStudent(): BelongsTo     { return $this->belongsTo(Student::class, 'related_student_id'); }
    public function relatedStaff(): BelongsTo       { return $this->belongsTo(Staff::class, 'related_staff_id'); }
    public function receivedBy(): BelongsTo         { return $this->belongsTo(User::class, 'received_by'); }
    public function assignedTo(): BelongsTo         { return $this->belongsTo(User::class, 'assigned_to'); }
    public function respondedBy(): BelongsTo        { return $this->belongsTo(User::class, 'responded_by'); }
    public function duplicateOf(): BelongsTo        { return $this->belongsTo(Letter::class, 'duplicate_of_id'); }
    public function attachments(): HasMany          { return $this->hasMany(LetterAttachment::class); }
    public function comments(): HasMany             { return $this->hasMany(LetterComment::class)->latest(); }
    public function logs(): HasMany                 { return $this->hasMany(LetterLog::class)->latest(); }
    public function responseHistory(): HasMany      { return $this->hasMany(LetterResponseHistory::class)->latest(); }
    public function watchers(): HasMany             { return $this->hasMany(LetterWatcher::class); }

    // ── Computed attributes ─────────────────────────────────────────────────
    public function getIsPendingAttribute(): bool {
        return in_array($this->status, ['received', 'under_review']);
    }

    public function getDaysOpenAttribute(): int {
        return (int) ($this->received_date?->diffInDays(now()) ?? 0);
    }

    public function getDaysOpenLabelAttribute(): string {
        $d = $this->days_open;
        return $d === 0 ? 'Today' : ($d === 1 ? '1 day' : "{$d} days");
    }

    public function getIsOverdueAttribute(): bool {
        return $this->sla_deadline && now()->isAfter($this->sla_deadline)
            && !in_array($this->status, ['responded', 'approved', 'rejected', 'archived', 'closed']);
    }

    public function getUrgencyScoreAttribute(): int {
        $score = match($this->priority) { 'urgent' => 40, 'high' => 30, 'normal' => 20, default => 10 };
        if ($this->is_overdue)    $score += 30;
        if ($this->sla_breached)  $score += 20;
        if ($this->confidential)  $score += 5;
        return $score;
    }

    public function getStatusColorAttribute(): string {
        return match($this->status) {
            'received'     => 'blue',
            'under_review' => 'amber',
            'responded'    => 'indigo',
            'approved'     => 'green',
            'rejected'     => 'red',
            'archived'     => 'gray',
            default        => 'gray',
        };
    }

    public function getPriorityColorAttribute(): string {
        return match($this->priority) {
            'urgent' => 'red', 'high' => 'amber', 'normal' => 'blue', default => 'gray',
        };
    }

    // ── Category labels ─────────────────────────────────────────────────────
    public static function categories(): array {
        return [
            'complaint'      => 'Complaint',
            'inquiry'        => 'Inquiry',
            'request'        => 'Request',
            'notification'   => 'Notification',
            'disciplinary'   => 'Disciplinary',
            'financial'      => 'Financial',
            'academic'       => 'Academic',
            'administrative' => 'Administrative',
            'other'          => 'Other',
        ];
    }

    public static function senderTypes(): array {
        return [
            'parent'        => 'Parent / Guardian',
            'guardian'      => 'Guardian',
            'student'       => 'Student',
            'staff'         => 'Staff',
            'external_body' => 'External Body',
            'government'    => 'Government',
            'other'         => 'Other',
        ];
    }
}
