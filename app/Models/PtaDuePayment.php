<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An online payment of PTA dues made from the parent portal. */
class PtaDuePayment extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'amount'         => 'decimal:2',
        'applied_amount' => 'decimal:2',
        'gateway_data'   => 'array',
        'paid_at'        => 'datetime',
    ];

    public function member(): BelongsTo { return $this->belongsTo(PtaMember::class, 'member_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
