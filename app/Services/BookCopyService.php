<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Support\Facades\DB;

/**
 * Physical copies of a title. books.quantity stays the number of usable copies
 * (on the shelf or on loan); this keeps the copy rows in line with it and
 * resolves whatever the librarian scans into a copy or a title.
 */
class BookCopyService
{
    public const MAX_ADD = 200;

    /** Make the usable copy rows match the title's quantity. */
    public function sync(Book $book): void
    {
        $target = max(0, (int) $book->quantity);
        $usable = BookCopy::withoutGlobalScopes()->where('book_id', $book->id)->whereIn('status', BookCopy::ON_SHELF)->count();

        if ($usable < $target) {
            $this->createCopies($book, $target - $usable);
        } elseif ($usable > $target) {
            // Fewer copies than before: retire spare ones from the shelf, newest first.
            // Copies out on loan are never retired here.
            BookCopy::withoutGlobalScopes()->where('book_id', $book->id)->where('status', BookCopy::AVAILABLE)
                ->orderByDesc('copy_number')->limit($usable - $target)->get()
                ->each(fn (BookCopy $c) => $c->update(['status' => BookCopy::WITHDRAWN, 'notes' => $c->notes ?: 'Removed when the copy count was lowered']));
        }
    }

    /** Add $count new copies to a title (quantity goes up with them). */
    public function addCopies(Book $book, int $count): int
    {
        $count = max(1, min(self::MAX_ADD, $count));

        return DB::transaction(function () use ($book, $count) {
            $book = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();
            $this->createCopies($book, $count);
            $book->forceFill(['quantity' => (int) $book->quantity + $count])->saveQuietly();

            return $count;
        });
    }

    /**
     * Mark a copy lost, damaged, withdrawn, or back on the shelf. Quantity follows:
     * a copy leaving the shelf lowers it, one coming back raises it.
     */
    public function setStatus(BookCopy $copy, string $status, ?string $note = null): void
    {
        if (! in_array($status, BookCopy::SETTABLE, true)) {
            throw new \InvalidArgumentException('That status cannot be set by hand.');
        }
        if ($copy->status === BookCopy::ON_LOAN) {
            throw new \RuntimeException('This copy is out on loan. Return it first.');
        }
        if ($copy->status === $status) {
            return;
        }

        DB::transaction(function () use ($copy, $status, $note) {
            $wasUsable = in_array($copy->status, BookCopy::ON_SHELF, true);
            $nowUsable = in_array($status, BookCopy::ON_SHELF, true);
            $copy->update(['status' => $status, 'notes' => $note ?? $copy->notes]);

            if ($wasUsable !== $nowUsable) {
                $book = Book::whereKey($copy->book_id)->lockForUpdate()->first();
                $book?->forceFill(['quantity' => max(0, (int) $book->quantity + ($nowUsable ? 1 : -1))])->saveQuietly();
            }
        });
    }

    /** Lowest-numbered copy of the title that is on the shelf. */
    public function pickAvailable(Book $book): ?BookCopy
    {
        return BookCopy::where('book_id', $book->id)->where('status', BookCopy::AVAILABLE)->orderBy('copy_number')->first();
    }

    /**
     * Turn a scanned or typed code into a copy and/or a title.
     * Copy barcode / copy accession → that copy. Title barcode, title accession or ISBN → the title.
     *
     * @return array{copy: ?BookCopy, book: ?Book}
     */
    public function resolve(string $code): array
    {
        $code = trim($code);
        if ($code === '') {
            return ['copy' => null, 'book' => null];
        }

        $copy = BookCopy::with('book')->where(fn ($q) => $q->where('barcode', $code)->orWhere('accession_number', $code))->first();
        if ($copy) {
            return ['copy' => $copy, 'book' => $copy->book];
        }

        $isbn = preg_replace('/[^0-9X]/i', '', $code);
        $book = Book::where(fn ($q) => $q->where('barcode', $code)->orWhere('accession_number', $code)
            ->when(strlen($isbn) >= 10, fn ($q) => $q->orWhere('isbn', $isbn)->orWhere('isbn', $code)))
            ->first();

        return ['copy' => null, 'book' => $book];
    }

    private function createCopies(Book $book, int $count): void
    {
        if ($count < 1) {
            return;
        }
        $next = (int) BookCopy::withoutGlobalScopes()->where('book_id', $book->id)->max('copy_number') + 1;
        $base = $book->barcode ?: 'BK'.$book->school_id.str_pad((string) $book->id, 6, '0', STR_PAD_LEFT);
        $acc = $book->accession_number ?: str_pad((string) $book->id, 5, '0', STR_PAD_LEFT);
        $now = now();
        $rows = [];
        for ($i = 0; $i < $count; $i++, $next++) {
            $suffix = '-'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
            $rows[] = [
                'school_id' => $book->school_id, 'book_id' => $book->id, 'copy_number' => $next,
                'accession_number' => $acc.$suffix, 'barcode' => $base.$suffix,
                'status' => BookCopy::AVAILABLE, 'created_at' => $now, 'updated_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            BookCopy::withoutGlobalScopes()->insert($chunk);
        }
    }
}
