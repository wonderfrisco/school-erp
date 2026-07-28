<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE discipline_records MODIFY COLUMN sanction_type ENUM('none','verbal_warning','written_warning','detention','suspension','community_service','counselling','expulsion','deboardenisation') NULL DEFAULT NULL");
        }
    }

    public function down(): void {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE discipline_records MODIFY COLUMN sanction_type ENUM('none','verbal_warning','written_warning','detention','suspension','community_service','counselling','expulsion','deboarding') NULL DEFAULT NULL");
        }
    }
};
