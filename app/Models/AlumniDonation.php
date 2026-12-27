<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniDonation extends Model
{
    use HasSchoolTenant;

    public const METHODS = ['cash' => 'Cash', 'bank' => 'Bank transfer', 'momo' => 'Mobile money (direct)', 'cheque' => 'Cheque', 'online' => 'Online'];

    protected $guarded = ['id'];

    protected $casts = [
        'amount'       => 'decimal:2',
        'is_anonymous' => 'boolean',
        'gateway_data' => 'array',
        'paid_at'      => 'datetime',
    ];

    public function project(): BelongsTo  { return $this->belongsTo(AlumniProject::class, 'alumni_project_id'); }
    public function alumni(): BelongsTo   { return $this->belongsTo(Alumni::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }

    public function scopeSuccessful(Builder $q): Builder
    {
        return $q->where('status', 'success');
    }

    /** Real name, for staff and receipts. */
    public function donorLabel(): string
    {
        return $this->alumni?->full_name ?: ($this->donor_name ?: 'Unknown donor');
    }

    /** Name as shown on the public donor wall. */
    public function wallName(): string
    {
        return $this->is_anonymous ? 'Anonymous' : $this->donorLabel();
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ucfirst($this->method);
    }
}
