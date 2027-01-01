<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Library: one row per physical copy (own barcode label), the copy each loan
 * went out on, and proper fine receipts / waiver records.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->unsignedSmallInteger('copy_number');
            $table->string('accession_number', 40);
            $table->string('barcode', 60);
            // available | on_loan | lost | damaged | withdrawn
            $table->string('status', 20)->default('available');
            $table->timestamp('labelled_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'barcode']);
            $table->unique(['book_id', 'copy_number']);
            $table->index(['book_id', 'status']);
        });

        Schema::table('book_borrowings', function (Blueprint $table) {
            $table->foreignId('book_copy_id')->nullable()->after('book_id')->constrained('book_copies')->nullOnDelete();
            $table->foreignId('finance_payment_id')->nullable()->constrained('finance_payments')->nullOnDelete();
            $table->string('fine_receipt_number', 40)->nullable();
            $table->string('fine_payment_method', 30)->nullable();
            $table->string('fine_payment_reference', 100)->nullable();
            $table->timestamp('fine_paid_at')->nullable();
            $table->foreignId('fine_paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fine_waived_at')->nullable();
            $table->foreignId('fine_waived_by')->nullable()->constrained('users')->nullOnDelete();
        });

        $this->backfillCopies();
    }

    /** Give every existing title its copies, and tie open loans to one copy each. */
    private function backfillCopies(): void
    {
        $now = now();
        DB::table('books')->orderBy('id')->chunkById(200, function ($books) use ($now) {
            foreach ($books as $book) {
                $open = DB::table('book_borrowings')->where('book_id', $book->id)->whereNull('returned_date')->orderBy('id')->pluck('id');
                $count = max((int) $book->quantity, $open->count());
                $base = $book->barcode ?: 'BK'.$book->school_id.str_pad((string) $book->id, 6, '0', STR_PAD_LEFT);
                $acc = $book->accession_number ?: str_pad((string) $book->id, 5, '0', STR_PAD_LEFT);
                for ($n = 1; $n <= $count; $n++) {
                    $suffix = '-'.str_pad((string) $n, 2, '0', STR_PAD_LEFT);
                    $loanId = $open[$n - 1] ?? null;
                    $copyId = DB::table('book_copies')->insertGetId([
                        'school_id' => $book->school_id, 'book_id' => $book->id, 'copy_number' => $n,
                        'accession_number' => $acc.$suffix, 'barcode' => $base.$suffix,
                        'status' => $loanId ? 'on_loan' : 'available', 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    if ($loanId) {
                        DB::table('book_borrowings')->where('id', $loanId)->update(['book_copy_id' => $copyId]);
                    }
                }
                if ($count !== (int) $book->quantity) {
                    DB::table('books')->where('id', $book->id)->update(['quantity' => $count]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('book_borrowings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('book_copy_id');
            $table->dropConstrainedForeignId('finance_payment_id');
            $table->dropConstrainedForeignId('fine_paid_by');
            $table->dropConstrainedForeignId('fine_waived_by');
            $table->dropColumn(['fine_receipt_number', 'fine_payment_method', 'fine_payment_reference', 'fine_paid_at', 'fine_waived_at']);
        });
        Schema::dropIfExists('book_copies');
    }
};
