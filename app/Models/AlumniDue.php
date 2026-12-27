<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A dues charge, e.g. "2026 annual dues", for some or all graduation years. */
class AlumniDue extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'amount'      => 'decimal:2',
        'due_date'    => 'date',
        'is_active'   => 'boolean',
        'period_year' => 'integer',
    ];

    public function payments(): HasMany { return $this->hasMany(AlumniDuePayment::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Dues that apply to a given graduation year. */
    public function scopeAppliesToYear(Builder $q, string $year): Builder
    {
        return $q->where(fn (Builder $w) => $w->whereNull('from_year')->orWhere('from_year', '<=', $year))
                 ->where(fn (Builder $w) => $w->whereNull('to_year')->orWhere('to_year', '>=', $year));
    }

    public function appliesTo(Alumni $alumni): bool
    {
        $year = (string) $alumni->graduation_year;

        return ($this->from_year === null || $this->from_year <= $year)
            && ($this->to_year === null || $this->to_year >= $year);
    }

    public function yearsLabel(): string
    {
        return match (true) {
            $this->from_year && $this->to_year => $this->from_year === $this->to_year ? "Class of {$this->from_year}" : "Classes {$this->from_year} – {$this->to_year}",
            (bool) $this->from_year            => "Classes of {$this->from_year} onwards",
            (bool) $this->to_year              => "Classes up to {$this->to_year}",
            default                            => 'All year groups',
        };
    }
}
