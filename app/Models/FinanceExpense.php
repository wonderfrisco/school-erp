<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinanceExpense extends Model {
    use HasSchoolTenant, SoftDeletes, \App\Traits\Auditable;

    protected $guarded = ['id'];
    protected $casts   = ['expense_date' => 'date', 'amount' => 'decimal:2'];

    public function getMethodLabelAttribute(): string
    {
        return \App\Models\FinancePayment::PAYMENT_METHODS[$this->payment_method]
            ?? ucfirst(str_replace('_', ' ', $this->payment_method));
    }

    public function category(): BelongsTo    { return $this->belongsTo(FinanceCategory::class, 'finance_category_id'); }
    public function term(): BelongsTo        { return $this->belongsTo(Term::class); }
    public function academicYear(): BelongsTo{ return $this->belongsTo(AcademicYear::class); }
    public function recordedBy(): BelongsTo  { return $this->belongsTo(User::class, 'recorded_by'); }
}
