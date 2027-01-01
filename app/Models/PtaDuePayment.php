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
        'reversed_at'    => 'datetime',
    ];

    /** How a payment was made. */
    public const METHODS = ['cash' => 'Cash', 'momo' => 'Mobile money', 'bank' => 'Bank deposit', 'cheque' => 'Cheque', 'online' => 'Online (Paystack)'];

    public function member(): BelongsTo { return $this->belongsTo(PtaMember::class, 'member_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
    public function reverser(): BelongsTo { return $this->belongsTo(User::class, 'reversed_by'); }
    /** The bills this payment paid, and how much went to each. */
    public function allocations(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(PtaPaymentAllocation::class, 'payment_id'); }

    public function isReversed(): bool { return $this->status === 'reversed'; }

    public function isOnline(): bool { return $this->gateway !== 'office'; }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method ?? ($this->isOnline() ? 'online' : 'cash')] ?? ucfirst((string) $this->method);
    }
}
