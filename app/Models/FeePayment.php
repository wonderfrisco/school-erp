<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeePayment extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'gateway_data' => 'array',
        'paid_at'      => 'datetime',
        'amount'       => 'decimal:2',
    ];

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

    public function getIsSuccessAttribute(): bool
    {
        return $this->status === 'success';
    }
}
