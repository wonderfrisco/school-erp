<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookBorrowing extends Model
{
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['borrowed_date' => 'date', 'due_date' => 'date', 'returned_date' => 'date',
        'fine_paid_at' => 'datetime', 'fine_waived_at' => 'datetime', 'fine_paid' => 'boolean', 'fine_waived' => 'boolean'];

    public const FINE_METHODS = [
        'cash' => 'Cash', 'mtn_momo' => 'MTN MoMo', 'vodafone_cash' => 'Telecel Cash',
        'airteltigo_money' => 'AirtelTigo Money', 'cheque' => 'Cheque',
    ];

    public function book(): BelongsTo     { return $this->belongsTo(Book::class); }
    public function copy(): BelongsTo     { return $this->belongsTo(BookCopy::class, 'book_copy_id'); }
    public function financePayment(): BelongsTo { return $this->belongsTo(FinancePayment::class); }
    public function finePaidByUser(): BelongsTo { return $this->belongsTo(User::class, 'fine_paid_by'); }
    public function fineWaivedByUser(): BelongsTo { return $this->belongsTo(User::class, 'fine_waived_by'); }
    public function student(): BelongsTo  { return $this->belongsTo(Student::class); }
    public function staff(): BelongsTo    { return $this->belongsTo(Staff::class, 'staff_id'); }
    public function issuedByUser(): BelongsTo   { return $this->belongsTo(User::class, 'issued_by'); }
    public function returnedToUser(): BelongsTo { return $this->belongsTo(User::class, 'returned_to'); }

    public function getBorrowerNameAttribute(): string
    {
        return $this->student?->full_name ?? $this->staff?->full_name ?? '—';
    }

    /** Fine still owed: charged, not paid, not waived. */
    public function scopeFineOwing($q)
    {
        return $q->where('fine_amount', '>', 0)->where('fine_paid', false)->where('fine_waived', false);
    }

    public function getIsOverdueAttribute(): bool
    {
        return is_null($this->returned_date) && $this->due_date?->isPast();
    }

    /**
     * Days late. With the library school-days setting on (default), only
     * school days count — weekends, holidays, breaks and vacations are free.
     */
    public function getDaysOverdueAttribute(): int
    {
        if (!$this->is_overdue) return 0;
        if (\App\Services\AcademicCalendarService::libraryUsesSchoolDays()) {
            return app(\App\Services\AcademicCalendarService::class)
                ->schoolDaysBetween($this->due_date->copy()->addDay(), today());
        }
        return (int) $this->due_date->diffInDays(today(), true);
    }
}
