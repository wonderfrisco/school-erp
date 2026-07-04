<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PtaCommittee extends Model
{
    protected $guarded = ['id'];

    public function project(): BelongsTo { return $this->belongsTo(PtaProject::class, 'project_id'); }
    public function member(): BelongsTo { return $this->belongsTo(PtaMember::class, 'member_id'); }
}
