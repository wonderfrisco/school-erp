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
        \DB::statement("
            UPDATE books b
            JOIN book_categories bc ON bc.school_id = b.school_id AND LOWER(bc.name) = LOWER(b.category)
            SET b.book_category_id = bc.id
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
