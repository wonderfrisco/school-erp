<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookReservation extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['notified_at' => 'datetime', 'expires_at' => 'datetime', 'collected_at' => 'datetime'];

    public function book(): BelongsTo { return $this->belongsTo(Book::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }

    public function isExpired(): bool
    {
        return $this->status === 'ready' && $this->expires_at && now()->gt($this->expires_at);
    }

    public static function waitlistCount(int $bookId): int
    {
        return static::where('book_id', $bookId)->where('status', 'waiting')->count();
    }

    public static function nextInQueue(int $bookId): ?self
    {
        return static::where('book_id', $bookId)->where('status', 'waiting')->orderBy('created_at')->first();
    }
}
