<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AttendanceExcuse extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'date'        => 'date',
        'reviewed_at' => 'datetime',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function student(): BelongsTo    { return $this->belongsTo(Student::class); }
    public function class(): BelongsTo      { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function submittedBy(): BelongsTo{ return $this->belongsTo(User::class, 'user_id'); }
    public function reviewedBy(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function attendance(): HasOne    { return $this->hasOne(Attendance::class, 'excuse_id'); }

    // ── Accessors ────────────────────────────────────────────────────────────

    public function getIsPendingAttribute(): bool   { return $this->status === 'pending'; }
    public function getIsApprovedAttribute(): bool  { return $this->status === 'approved'; }
    public function getIsRejectedAttribute(): bool  { return $this->status === 'rejected'; }

    public function getDocumentUrlAttribute(): ?string
    {
        return $this->document_path ? asset('storage/' . $this->document_path) : null;
    }
}
