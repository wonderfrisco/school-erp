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
        Schema::table('houses', function (Blueprint $table) {
            $table->foreignId('house_master_id')
                  ->nullable()
                  ->after('is_closed')
                  ->constrained('staff')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropForeign(['house_master_id']);
            $table->dropColumn('house_master_id');
        });
    }
};
