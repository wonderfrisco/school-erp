<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceBudgetLine extends Model
{
    protected $fillable = [
        'budget_id', 'finance_category_id', 'label', 'budgeted_amount', 'notes',
    ];

    protected $casts = ['budgeted_amount' => 'float'];

    public function budget(): BelongsTo
    {
        return $this->belongsTo(FinanceBudget::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class, 'finance_category_id');
    }

    /** Actual spend against this budget line's category for the same term. */
    public function actualSpend(): float
    {
        if (! $this->finance_category_id) {
            return 0.0;
        }

        return (float) FinanceExpense::where('school_id', $this->budget->school_id)
            ->where('term_id', $this->budget->term_id)
            ->where('finance_category_id', $this->finance_category_id)
            ->sum('amount');
    }

    /** Remaining budget (negative = overspent). */
    public function variance(): float
    {
        return $this->budgeted_amount - $this->actualSpend();
    }

    public function isOverspent(): bool
    {
        return $this->variance() < 0;
    }
}
