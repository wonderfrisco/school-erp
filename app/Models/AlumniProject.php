<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A fundraising project, e.g. "New ICT lab", with a target amount. */
class AlumniProject extends Model
{
    use HasSchoolTenant;

    public const STATUSES = ['draft' => 'Draft', 'active' => 'Open for donations', 'closed' => 'Closed', 'completed' => 'Completed'];

    protected $guarded = ['id'];

    protected $casts = [
        'target_amount'   => 'decimal:2',
        'starts_on'       => 'date',
        'ends_on'         => 'date',
        'show_donor_wall' => 'boolean',
        'show_amounts'    => 'boolean',
    ];

    public function donations(): HasMany { return $this->hasMany(AlumniDonation::class); }

    /** Visible to alumni on the portal (not drafts). */
    public function scopePublished(Builder $q): Builder
    {
        return $q->whereIn('status', ['active', 'closed', 'completed']);
    }

    public function acceptsDonations(): bool
    {
        return $this->status === 'active'
            && (! $this->starts_on || $this->starts_on->lte(today()))
            && (! $this->ends_on || $this->ends_on->gte(today()));
    }

    public function raised(): float
    {
        return (float) ($this->raised_total ?? $this->donations()->successful()->sum('amount'));
    }

    public function progress(): int
    {
        $target = (float) $this->target_amount;

        return $target > 0 ? (int) min(100, floor($this->raised() / $target * 100)) : 0;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}
