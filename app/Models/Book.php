<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasSchoolTenant;
    protected $guarded = ['id'];

    public function borrowings(): HasMany
    {
        return $this->hasMany(BookBorrowing::class);
    }

    public function activeBorrowings(): HasMany
    {
        return $this->hasMany(BookBorrowing::class)->whereNull('returned_date');
    }

    public function getAvailableCopiesAttribute(): int
    {
        $borrowed = $this->activeBorrowings()->count();
        return max(0, ($this->quantity ?? 0) - $borrowed);
    }

    public function getIsAvailableAttribute(): bool
    {
        return $this->available_copies > 0;
    }
}
