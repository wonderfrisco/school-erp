<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->unique(['school_id', 'name']);
        });

        // Seed from existing free-text categories on books so nothing already in use disappears.
        $existing = DB::table('books')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->select('school_id', 'category')
            ->distinct()
            ->get();

        $now = now();
        foreach ($existing as $row) {
            DB::table('book_categories')->insertOrIgnore([
                'school_id' => $row->school_id,
                'name' => $row->category,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('book_categories');
    }
};
