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
        Schema::table('inventory_issuances', function (Blueprint $table) {
            $table->text('rejection_notes')->nullable()->after('approved_at');
            $table->foreignId('rejected_by')->nullable()->constrained('users')->after('rejection_notes');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_issuances', function (Blueprint $table) {
            $table->dropColumn(['rejection_notes', 'rejected_by']);
        });
    }
};
