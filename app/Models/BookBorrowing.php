<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookBorrowing extends Model
{
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['borrowed_date' => 'date', 'due_date' => 'date', 'returned_date' => 'date'];

    public function book(): BelongsTo     { return $this->belongsTo(Book::class); }
    public function student(): BelongsTo  { return $this->belongsTo(Student::class); }
    public function staff(): BelongsTo    { return $this->belongsTo(Staff::class, 'staff_id'); }
    public function issuedByUser(): BelongsTo   { return $this->belongsTo(User::class, 'issued_by'); }
    public function returnedToUser(): BelongsTo { return $this->belongsTo(User::class, 'returned_to'); }

    public function getIsOverdueAttribute(): bool
    {
        return is_null($this->returned_date) && $this->due_date?->isPast();
    }

    public function getDaysOverdueAttribute(): int
    {
        if (!$this->is_overdue) return 0;
        return (int) $this->due_date->diffInDays(today(), true);
    }
}
