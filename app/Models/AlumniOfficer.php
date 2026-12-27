<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An association officer (graduation_year null) or a year group leader. */
class AlumniOfficer extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'sort_order' => 'integer'];

    public function alumni(): BelongsTo { return $this->belongsTo(Alumni::class); }

    public function scopeCurrent(Builder $q): Builder
    {
        return $q->where(fn (Builder $w) => $w->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()));
    }

    public function scopeAssociationWide(Builder $q): Builder
    {
        return $q->whereNull('graduation_year');
    }

    public function scopeForYear(Builder $q, string $year): Builder
    {
        return $q->where('graduation_year', $year);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderBy('id');
    }

    public function isCurrent(): bool
    {
        return $this->ends_on === null || $this->ends_on->gte(today());
    }

    public function termLabel(): ?string
    {
        return match (true) {
            $this->starts_on && $this->ends_on => $this->starts_on->format('M Y').' – '.$this->ends_on->format('M Y'),
            (bool) $this->starts_on            => 'Since '.$this->starts_on->format('M Y'),
            (bool) $this->ends_on              => 'Until '.$this->ends_on->format('M Y'),
            default                            => null,
        };
    }
}
