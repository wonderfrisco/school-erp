<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Every action on PTA money: payments taken and reversed, bills sent and
 * cancelled, fines charged, waived and cancelled, instalment plans. Written
 * once, never edited, so the treasurer and the school can account for it.
 */
class PtaMoneyLog extends Model
{
    use HasSchoolTenant;

    protected $table = 'pta_money_log';

    protected $guarded = ['id'];

    public const UPDATED_AT = null;

    protected $casts = ['meta' => 'array', 'amount' => 'decimal:2', 'created_at' => 'datetime'];

    public const ACTIONS = [
        'payment' => 'Payment taken',
        'payment_online' => 'Paid online',
        'payment_reversed' => 'Payment reversed',
        'bill' => 'Bill sent',
        'bill_single' => 'Bill added',
        'bill_cancelled' => 'Bill cancelled',
        'fines_charged' => 'Fines charged',
        'fines_cancelled' => 'Fines cancelled',
        'waived' => 'Waived',
        'plan_created' => 'Instalment plan',
        'plan_cancelled' => 'Plan cancelled',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function member(): BelongsTo { return $this->belongsTo(PtaMember::class, 'member_id'); }

    /** Record an action. $by defaults to whoever is signed in (null for a parent paying online). */
    public static function record(int $schoolId, string $action, string $subject, ?float $amount = null, ?int $memberId = null, array $meta = [], ?int $by = -1): self
    {
        return static::withoutGlobalScopes()->create([
            'school_id' => $schoolId, 'action' => $action, 'subject' => mb_substr($subject, 0, 200),
            'amount' => $amount, 'member_id' => $memberId, 'meta' => $meta ?: null,
            'user_id' => $by === -1 ? (auth()->guard('web')->id()) : $by,
        ]);
    }
}
