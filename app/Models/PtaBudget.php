<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PtaBudget extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
    public function approvedAtMeeting(): BelongsTo { return $this->belongsTo(PtaMeeting::class, 'approved_at_meeting'); }

    public function usedPct(): int { return $this->approved > 0 ? round($this->spent / $this->approved * 100) : 0; }
}
