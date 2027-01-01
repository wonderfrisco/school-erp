<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PtaDue extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['payment_date' => 'date', 'waived_at' => 'datetime'];

    /** Statuses of a bill that still has something to pay. */
    public const OWING = ['unpaid', 'partial'];

    /** Bills with something still to pay. */
    public function scopeOwing($q) { return $q->whereIn($q->qualifyColumn('status'), self::OWING); }

    /** Ordinary bills (dues and levies), not meeting fines. */
    public function scopeRegularDues($q) { return $q->whereNull($q->qualifyColumn('fine')); }

    /** Fines for missing or coming late to a meeting. */
    public function scopeFines($q) { return $q->whereNotNull($q->qualifyColumn('fine')); }

    public function member(): BelongsTo { return $this->belongsTo(PtaMember::class, 'member_id'); }
    public function term(): BelongsTo { return $this->belongsTo(Term::class); }

    public function balance(): float { return max(0, $this->amount - $this->paid_amount); }

    public function meeting(): BelongsTo { return $this->belongsTo(PtaMeeting::class, 'meeting_id'); }

    public function isWaived(): bool { return $this->waived_at !== null; }

    /** Still owed from an earlier term than the one running now. */
    public function isArrears(?int $activeTermId): bool
    {
        return $activeTermId && $this->term_id && (int) $this->term_id !== $activeTermId && $this->balance() > 0;
    }

    /**
     * Let a parent off what they still owe on this bill, keeping a record:
     * the bill drops to what was paid and is settled.
     */
    public function waive(?int $by, ?string $reason): void
    {
        $waived = $this->balance();
        $this->waived_amount = round((float) $this->waived_amount + $waived, 2);
        $this->amount = $this->paid_amount;
        $this->status = 'paid';
        $this->waived_at = now();
        $this->waived_by = $by;
        $this->waive_reason = $reason !== null && trim($reason) !== '' ? mb_substr(trim($reason), 0, 150) : null;
        $this->save();
        PtaMoneyLog::record($this->school_id, 'waived', $this->name().' waived for '.($this->member?->user?->name ?? 'a parent').($this->waive_reason ? ': '.$this->waive_reason : ''),
            $waived, $this->member_id, ['due_id' => $this->id], $by);
    }

    /** The bill's name, e.g. "Form 1 development levy"; ordinary dues have none. */
    public const DEFAULT_LABEL = 'PTA dues';

    public static function normalLabel(?string $label): ?string
    {
        $label = trim((string) $label);

        return $label === '' || strcasecmp($label, self::DEFAULT_LABEL) === 0 ? null : $label;
    }

    /** What parents see: "Term 1", or "Term 1 · Form 1 development levy". */
    public function name(): string
    {
        return trim(($this->term?->name ?? '').($this->label ? ' · '.$this->label : ''), ' ·') ?: self::DEFAULT_LABEL;
    }
}
