<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One dated part of an instalment plan. */
class PtaInstalment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['due_date' => 'date', 'amount' => 'decimal:2', 'reminded_at' => 'datetime'];

    public function plan(): BelongsTo { return $this->belongsTo(PtaInstalmentPlan::class, 'plan_id'); }
}
