<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class PtaProject extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public const STATUSES = ['proposed' => 'Proposed', 'approved' => 'Approved', 'active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];

    public function approvedAtMeeting(): BelongsTo { return $this->belongsTo(PtaMeeting::class, 'approved_at_meeting'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function updates(): HasMany { return $this->hasMany(PtaProjectUpdate::class, 'project_id'); }
    public function committees(): HasMany { return $this->hasMany(PtaCommittee::class, 'project_id'); }
    public function expenses(): HasMany { return $this->hasMany(PtaExpense::class, 'project_id'); }

    public function budgetUsedPct(): int { return $this->budget > 0 ? round($this->spent / $this->budget * 100) : 0; }
}
