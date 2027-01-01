<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A parent's PTA balance split into dated parts. Progress counts what is paid or waived after it began. */
class PtaInstalmentPlan extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = ['remind' => 'boolean', 'total' => 'decimal:2', 'credited_at_start' => 'decimal:2'];

    public function member(): BelongsTo { return $this->belongsTo(PtaMember::class, 'member_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function instalments(): HasMany { return $this->hasMany(PtaInstalment::class, 'plan_id')->orderBy('due_date'); }
}
