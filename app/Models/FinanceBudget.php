<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceBudget extends Model
{
    use HasSchoolTenant;

    protected $fillable = [
        'school_id', 'term_id', 'academic_year_id',
        'title', 'notes', 'status', 'created_by',
    ];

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

    public function lines(): HasMany
    {
        return $this->hasMany(FinanceBudgetLine::class, 'budget_id');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public function activate(): void
    {
        throw_unless($this->isDraft(), new \LogicException('Only draft budgets can be activated.'));
        $this->update(['status' => 'active']);
    }

    public function close(): void
    {
        throw_unless($this->isActive(), new \LogicException('Only active budgets can be closed.'));
        $this->update(['status' => 'closed']);
    }

    public function statusBadge(): array
    {
        return match ($this->status) {
            'active' => ['label' => 'Active',  'color' => 'text-emerald-700 dark:text-emerald-400', 'bg' => 'bg-emerald-50 dark:bg-emerald-900/20'],
            'closed' => ['label' => 'Closed',  'color' => 'text-gray-500 dark:text-gray-400',       'bg' => 'bg-gray-100 dark:bg-slate-800'],
            default => ['label' => 'Draft',   'color' => 'text-amber-700 dark:text-amber-400',     'bg' => 'bg-amber-50 dark:bg-amber-900/20'],
        };
    }

    /** Sum of all budgeted line amounts. */
    public function totalBudgeted(): float
    {
        return (float) $this->lines->sum('budgeted_amount');
    }

    /** Sum of actual expenses in this budget's term, matching line categories. */
    public function totalActual(): float
    {
        return (float) FinanceExpense::where('school_id', $this->school_id)
            ->where('term_id', $this->term_id)
            ->sum('amount');
    }
}
