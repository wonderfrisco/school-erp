<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancePayment extends Model {
    use HasSchoolTenant, \App\Traits\Auditable;

    protected $guarded = ['id'];
    protected $casts   = [
        'payment_date' => 'date',
        'amount'       => 'decimal:2',
        'voided_at'    => 'datetime',
    ];

    public const PAYMENT_METHODS = [
        'cash'             => 'Cash',
        'cheque'           => 'Cheque',
        'mtn_momo'         => 'MTN MoMo',
        'vodafone_cash'    => 'Vodafone Cash',
        'airteltigo_money' => 'AirtelTigo Money',
        'card'             => 'Card',
        'mobile_money'     => 'Mobile Money',
        'bank_transfer'    => 'Bank Transfer',
    ];

    public function getMethodLabelAttribute(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst(str_replace('_', ' ', $this->payment_method));
    }

    public function isVoided(): bool { return $this->voided_at !== null; }

    public function scopeActive(Builder $q): Builder { return $q->whereNull('voided_at'); }
    public function scopeVoided(Builder $q): Builder { return $q->whereNotNull('voided_at'); }

    public function category(): BelongsTo    { return $this->belongsTo(FinanceCategory::class, 'finance_category_id'); }
    public function term(): BelongsTo        { return $this->belongsTo(Term::class); }
    public function academicYear(): BelongsTo{ return $this->belongsTo(AcademicYear::class); }
    public function student(): BelongsTo     { return $this->belongsTo(Student::class); }
    public function feePayment(): BelongsTo  { return $this->belongsTo(FeePayment::class); }
    public function staff(): BelongsTo       { return $this->belongsTo(Staff::class); }
    public function recordedBy(): BelongsTo  { return $this->belongsTo(User::class, 'recorded_by'); }
    public function voidedBy(): BelongsTo    { return $this->belongsTo(User::class, 'voided_by'); }
}
