<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PtaProjectUpdate extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['photos' => 'array'];

    public function project(): BelongsTo { return $this->belongsTo(PtaProject::class, 'project_id'); }
    public function poster(): BelongsTo { return $this->belongsTo(User::class, 'posted_by'); }
}
