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
        Schema::table('inventory_reorder_requests', function (Blueprint $table) {
            $table->unsignedInteger('quantity_received')->default(0)->after('requested_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_reorder_requests', function (Blueprint $table) {
            $table->dropColumn('quantity_received');
        });
    }
};
