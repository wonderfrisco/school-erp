<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeWaiver extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['amount' => 'decimal:2', 'percentage' => 'decimal:2', 'approved_at' => 'datetime'];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function feeCategory(): BelongsTo { return $this->belongsTo(FinanceCategory::class, 'fee_category_id'); }
    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
}
