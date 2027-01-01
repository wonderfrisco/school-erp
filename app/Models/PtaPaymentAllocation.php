<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** How much of a PTA payment went to one bill. */
class PtaPaymentAllocation extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2'];

    public function payment(): BelongsTo { return $this->belongsTo(PtaDuePayment::class, 'payment_id'); }
    public function due(): BelongsTo { return $this->belongsTo(PtaDue::class, 'due_id'); }
}
