<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeePaymentPlan extends Model
{
    use \App\Traits\Auditable, HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    // ── Relationships ─────────────────────────────────────────────────────

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tranches(): HasMany
    {
        return $this->hasMany(FeePaymentPlanTranche::class, 'plan_id')->orderBy('tranche_number');
    }

    // ── Computed helpers ──────────────────────────────────────────────────

    public function outstandingAmount(): float
    {
        return max(0.0, (float) $this->total_amount - (float) $this->paid_amount);
    }

    public function overdueAmount(): float
    {
        return (float) $this->tranches()->where('status', 'overdue')->sum('amount');
    }

    public function progressPercent(): int
    {
        if ((float) $this->total_amount <= 0) {
            return 0;
        }

        return min(100, (int) round((float) $this->paid_amount / (float) $this->total_amount * 100));
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isComplete(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function nextDueTranche(): ?FeePaymentPlanTranche
    {
        return $this->tranches()
            ->whereIn('status', ['pending', 'overdue'])
            ->orderByRaw("FIELD(status,'overdue','pending')")
            ->orderBy('due_date')
            ->first();
    }

    // ── Business logic ────────────────────────────────────────────────────

    public function refreshPaidAmount(): void
    {
        $paid = (float) $this->tranches()->where('status', 'paid')->sum('amount');
        $waived = (float) $this->tranches()->where('status', 'waived')->sum('amount');
        $this->update(['paid_amount' => $paid]);

        // Auto-complete when nothing is left pending/overdue
        if ($this->status === 'active') {
            $unpaid = $this->tranches()->whereIn('status', ['pending', 'overdue'])->count();
            if ($unpaid === 0) {
                $this->update(['status' => 'completed']);
            }
        }
    }

    // ── Static factory helpers ────────────────────────────────────────────

    /**
     * Suggest a total by summing fee schedules for the student's class + term.
     * Returns 0 if nothing is configured — admin can override.
     */
    public static function suggestTotal(int $studentId, int $termId, int $yearId): float
    {
        $student = Student::find($studentId);
        if (! $student) {
            return 0.0;
        }

        return (float) FeeSchedule::where('term_id', $termId)
            ->where('academic_year_id', $yearId)
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('class_id', $student->class_id)->orWhereNull('class_id'))
            ->sum('amount');
    }

    /**
     * Auto-split a total into N installments.
     * Distributes evenly; the last tranche absorbs any rounding remainder.
     * Interval between tranches defaults to 30 days.
     */
    public static function autoSplit(
        float $total,
        int $installments,
        Carbon $firstDue,
        int $intervalDays = 30
    ): array {
        if ($installments <= 0 || $total <= 0) {
            return [];
        }

        $base = floor($total * 100 / $installments) / 100;
        $remainder = round($total - $base * ($installments - 1), 2);

        $tranches = [];
        for ($i = 0; $i < $installments; $i++) {
            $tranches[] = [
                'tranche_number' => $i + 1,
                'amount' => $i === $installments - 1 ? $remainder : $base,
                'due_date' => $firstDue->copy()->addDays($intervalDays * $i)->toDateString(),
            ];
        }

        return $tranches;
    }
}
