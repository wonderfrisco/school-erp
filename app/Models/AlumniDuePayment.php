<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniDuePayment extends Model
{
    use HasSchoolTenant;

    public const METHODS = ['cash' => 'Cash', 'bank' => 'Bank transfer', 'momo' => 'Mobile money (direct)', 'online' => 'Online'];

    protected $guarded = ['id'];

    protected $casts = [
        'amount'       => 'decimal:2',
        'gateway_data' => 'array',
        'paid_at'      => 'datetime',
    ];

    public function due(): BelongsTo      { return $this->belongsTo(AlumniDue::class, 'alumni_due_id'); }
    public function alumni(): BelongsTo   { return $this->belongsTo(Alumni::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }

    public function scopeSuccessful(Builder $q): Builder
    {
        return $q->where('status', 'success');
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ucfirst($this->method);
    }
}
