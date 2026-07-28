<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE finance_expenses MODIFY COLUMN payment_method ENUM('cash','cheque','mtn_momo','vodafone_cash','airteltigo_money','card','mobile_money','bank_transfer') NOT NULL DEFAULT 'cash'");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE finance_expenses MODIFY COLUMN payment_method ENUM('cash','cheque','mtn_momo','vodafone_cash','airteltigo_money') NOT NULL DEFAULT 'cash'");
        }
    }
};
