<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeePaymentPlanTranche extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
        'paid_at' => 'datetime',
    ];

    // ── Relationships ─────────────────────────────────────────────────────

    public function plan(): BelongsTo
    {
        return $this->belongsTo(FeePaymentPlan::class, 'plan_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(FinancePayment::class, 'finance_payment_id');
    }

    // ── State helpers ─────────────────────────────────────────────────────

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isWaived(): bool
    {
        return $this->status === 'waived';
    }

    public function isOverdue(): bool
    {
        return $this->status === 'overdue';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isSettled(): bool
    {
        return in_array($this->status, ['paid', 'waived']);
    }

    public function isDueSoon(int $days = 3): bool
    {
        return $this->status === 'pending'
            && $this->due_date->isFuture()
            && $this->due_date->lte(now()->addDays($days));
    }

    public function daysUntilDue(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->due_date->startOfDay(), false);
    }

    // ── State transitions ─────────────────────────────────────────────────

    public function markPaid(int $financePaymentId): void
    {
        $this->update([
            'status' => 'paid',
            'finance_payment_id' => $financePaymentId,
            'paid_at' => now(),
        ]);
        $this->plan->refreshPaidAmount();
    }

    // Called when the linked finance_payment is voided
    public function unmarkPaid(): void
    {
        $this->update([
            'status' => $this->due_date->isPast() ? 'overdue' : 'pending',
            'finance_payment_id' => null,
            'paid_at' => null,
        ]);
        $this->plan->refreshPaidAmount();
    }

    public function markOverdue(): void
    {
        if ($this->status === 'pending') {
            $this->update(['status' => 'overdue']);
        }
    }

    public function markWaived(?string $notes = null): void
    {
        $this->update(['status' => 'waived', 'notes' => $notes ?? $this->notes]);
        $this->plan->refreshPaidAmount();
    }

    // ── Formatting ────────────────────────────────────────────────────────

    public function statusBadge(): array
    {
        return match ($this->status) {
            'paid' => ['label' => 'Paid',    'color' => '#059669', 'bg' => '#ecfdf5'],
            'overdue' => ['label' => 'Overdue', 'color' => '#dc2626', 'bg' => '#fef2f2'],
            'waived' => ['label' => 'Waived',  'color' => '#6b7280', 'bg' => '#f3f4f6'],
            default => ['label' => 'Pending', 'color' => '#d97706', 'bg' => '#fffbeb'],
        };
    }
}
