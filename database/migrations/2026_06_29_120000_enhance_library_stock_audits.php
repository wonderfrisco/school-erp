<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE library_stock_audits MODIFY status ENUM('in_progress','completed','cancelled') NOT NULL DEFAULT 'in_progress'");
        }

        Schema::table('library_stock_audits', function (Blueprint $table) {
            $table->string('scope_category')->nullable()->after('audit_date');
            $table->timestamp('adjustments_applied_at')->nullable()->after('total_damaged');
        });
    }

    public function down(): void
    {
        Schema::table('library_stock_audits', function (Blueprint $table) {
            $table->dropColumn(['scope_category', 'adjustments_applied_at']);
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE library_stock_audits MODIFY status ENUM('in_progress','completed') NOT NULL DEFAULT 'in_progress'");
        }
    }
};
