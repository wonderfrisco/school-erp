<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_borrowings', function (Blueprint $table) {
            if (!Schema::hasColumn('book_borrowings', 'renewed_count')) {
                $table->unsignedTinyInteger('renewed_count')->default(0)->after('returned_to');
            }
            if (!Schema::hasColumn('book_borrowings', 'renewed_at')) {
                $table->timestamp('renewed_at')->nullable()->after('renewed_count');
            }
            if (!Schema::hasColumn('book_borrowings', 'fine_waived')) {
                $table->boolean('fine_waived')->default(false)->after('fine_paid');
            }
            if (!Schema::hasColumn('book_borrowings', 'fine_waiver_reason')) {
                $table->string('fine_waiver_reason', 255)->nullable()->after('fine_waived');
            }
            if (!Schema::hasColumn('book_borrowings', 'notes')) {
                $table->text('notes')->nullable()->after('fine_waiver_reason');
            }
        });

        Schema::table('books', function (Blueprint $table) {
            if (!Schema::hasColumn('books', 'description')) {
                $table->text('description')->nullable()->after('category');
            }
            if (!Schema::hasColumn('books', 'cover_image')) {
                $table->string('cover_image', 255)->nullable()->after('description');
            }
            if (!Schema::hasColumn('books', 'max_borrow_days')) {
                $table->unsignedSmallInteger('max_borrow_days')->nullable()->after('shelf_location');
            }
        });

        // Library settings in school_settings (key/value) — no migration needed
    }

    public function down(): void
    {
        Schema::table('book_borrowings', function (Blueprint $table) {
            $cols = ['renewed_count', 'renewed_at', 'fine_waived', 'fine_waiver_reason', 'notes'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('book_borrowings', $col)) $table->dropColumn($col);
            }
        });

        Schema::table('books', function (Blueprint $table) {
            $cols = ['description', 'cover_image', 'max_borrow_days'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('books', $col)) $table->dropColumn($col);
            }
        });
    }
};
