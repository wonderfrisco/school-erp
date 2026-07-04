<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_batches', function (Blueprint $table) {
            $table->foreignId('inventory_vendor_id')->nullable()->after('inventory_item_id')->constrained('inventory_vendors')->nullOnDelete();
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->string('sku')->nullable()->after('name');
        });

        Schema::table('inventory_issuances', function (Blueprint $table) {
            $table->enum('status', ['approved', 'pending', 'rejected'])->default('approved')->after('issued_date');
            $table->decimal('estimated_value', 12, 2)->default(0)->after('status');
            $table->foreignId('approved_by')->nullable()->after('estimated_value')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_issuances', function (Blueprint $table) {
            $table->dropColumn(['status', 'estimated_value', 'approved_by', 'approved_at']);
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn('sku');
        });

        Schema::table('inventory_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('inventory_vendor_id');
        });
    }
};
