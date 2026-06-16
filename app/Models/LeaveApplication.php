<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveApplication extends Model
{
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = [
        'start_date'  => 'date',
        'end_date'    => 'date',
        'applied_at'  => 'datetime',
        'decided_at'  => 'datetime',
    ];

    public function staff(): BelongsTo       { return $this->belongsTo(Staff::class); }
    public function leaveType(): BelongsTo   { return $this->belongsTo(LeaveType::class); }
    public function approvedBy(): BelongsTo  { return $this->belongsTo(User::class, 'approved_by'); }

    public function getIsPendingAttribute(): bool  { return $this->status === 'pending'; }
    public function getIsApprovedAttribute(): bool  { return $this->status === 'approved'; }
}
