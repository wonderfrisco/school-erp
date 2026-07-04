<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PtaResolution extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['deadline' => 'date'];

    public function meeting(): BelongsTo { return $this->belongsTo(PtaMeeting::class, 'meeting_id'); }
    public function assignee(): BelongsTo { return $this->belongsTo(PtaMember::class, 'assigned_to'); }

    public function totalVotes(): int { return $this->votes_yes + $this->votes_no + $this->votes_abstain; }
    public function passPct(): int { $t = $this->totalVotes(); return $t > 0 ? round($this->votes_yes / $t * 100) : 0; }
}
