<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One physical copy of a title, with its own accession number and barcode label. */
class BookCopy extends Model
{
    use HasSchoolTenant;

    public const AVAILABLE = 'available';
    public const ON_LOAN = 'on_loan';
    public const LOST = 'lost';
    public const DAMAGED = 'damaged';
    public const WITHDRAWN = 'withdrawn';

    /** Copies that still count towards the title's quantity. */
    public const ON_SHELF = [self::AVAILABLE, self::ON_LOAN];

    /** Statuses a librarian can set by hand (on_loan only comes from lending). */
    public const SETTABLE = [self::AVAILABLE, self::LOST, self::DAMAGED, self::WITHDRAWN];

    public const LABELS = [
        self::AVAILABLE => 'On the shelf', self::ON_LOAN => 'On loan', self::LOST => 'Lost',
        self::DAMAGED => 'Damaged', self::WITHDRAWN => 'Withdrawn',
    ];

    protected $guarded = ['id'];

    protected $casts = ['labelled_at' => 'datetime'];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function activeBorrowing(): HasOne
    {
        return $this->hasOne(BookBorrowing::class)->whereNull('returned_date')->latestOfMany();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::LABELS[$this->status] ?? ucfirst((string) $this->status);
    }
}
