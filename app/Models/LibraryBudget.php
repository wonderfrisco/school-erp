<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibraryBudget extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['allocated_amount' => 'decimal:2', 'period_start' => 'date', 'period_end' => 'date'];

    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }

    /**
     * The date window this allocation's spending is measured against.
     * Year-linked budgets use the academic year's dates; "General" budgets
     * require their own explicit period_start/period_end so that multiple
     * General allocations don't all collapse onto the same all-time total.
     */
    public function periodRange(): array
    {
        if ($this->academicYear) {
            return [$this->academicYear->start_date, $this->academicYear->end_date];
        }
        return [$this->period_start, $this->period_end];
    }

    public function spent(): float
    {
        [$start, $end] = $this->periodRange();
        return (float) Book::where('school_id', $this->school_id)
            ->whereNotNull('acquisition_cost')
            ->when($start, fn($q) => $q->whereDate('acquisition_date', '>=', $start))
            ->when($end, fn($q) => $q->whereDate('acquisition_date', '<=', $end))
            ->sum('acquisition_cost');
    }

    public function remaining(): float
    {
        return max(0, (float) $this->allocated_amount - $this->spent());
    }
}
