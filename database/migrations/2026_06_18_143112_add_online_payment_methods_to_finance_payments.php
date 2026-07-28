<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE finance_payments MODIFY COLUMN payment_method ENUM('cash','cheque','mtn_momo','vodafone_cash','airteltigo_money','card','mobile_money','bank_transfer') NOT NULL DEFAULT 'cash'");
        }

        Schema::table('finance_payments', function (Blueprint $table) {
            $table->foreignId('finance_category_id')->nullable()->change();
            $table->unsignedBigInteger('fee_payment_id')->nullable()->after('staff_id');
        });
    }

    public function down(): void
    {
        Schema::table('finance_payments', function (Blueprint $table) {
            $table->dropColumn('fee_payment_id');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE finance_payments MODIFY COLUMN payment_method ENUM('cash','cheque','mtn_momo','vodafone_cash','airteltigo_money') NOT NULL DEFAULT 'cash'");
        }
    }
};
