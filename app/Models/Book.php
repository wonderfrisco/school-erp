<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Book extends Model
{
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts = ['acquisition_date' => 'date', 'replacement_cost' => 'decimal:2'];

    public function borrowings(): HasMany        { return $this->hasMany(BookBorrowing::class); }
    public function activeBorrowings(): HasMany  { return $this->hasMany(BookBorrowing::class)->whereNull('returned_date'); }
    public function reservations(): HasMany      { return $this->hasMany(BookReservation::class); }
    public function bookCategory(): BelongsTo   { return $this->belongsTo(BookCategory::class, 'book_category_id'); }

    public function getAvailableCopiesAttribute(): int
    {
        $borrowed = $this->activeBorrowings()->count();
        return max(0, ($this->quantity ?? 0) - $borrowed);
    }

    public function getIsAvailableAttribute(): bool
    {
        return $this->available_copies > 0;
    }

    public function getEffectiveCategoryAttribute(): string
    {
        return $this->bookCategory?->name ?? $this->category ?? 'Uncategorised';
    }
}
