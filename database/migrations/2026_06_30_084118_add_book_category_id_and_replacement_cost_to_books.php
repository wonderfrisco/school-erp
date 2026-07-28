<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('book_category_id')->nullable()->after('category')->constrained('book_categories')->nullOnDelete();
            $table->decimal('replacement_cost', 10, 2)->default(0)->after('acquisition_cost');
        });

        // Migrate existing text category → FK
        // Written as a portable subquery UPDATE (not a MySQL-style multi-table JOIN UPDATE)
        // so it also runs on SQLite (used by the test suite).
        \DB::statement("
            UPDATE books
            SET book_category_id = (
                SELECT bc.id FROM book_categories bc
                WHERE bc.school_id = books.school_id AND LOWER(bc.name) = LOWER(books.category)
            )
            WHERE EXISTS (
                SELECT 1 FROM book_categories bc
                WHERE bc.school_id = books.school_id AND LOWER(bc.name) = LOWER(books.category)
            )
        ");
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropConstrainedForeignId('book_category_id');
            $table->dropColumn('replacement_cost');
        });
    }
};
