<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('grades', 'component_scores')) {
            Schema::table('grades', function (Blueprint $t) {
                // Raw marks per assessment component, e.g. {"mid_sem": 64, "termly_exam": 71}
                $t->json('component_scores')->nullable()->after('exam_score');
            });
        }

        if (!Schema::hasColumn('report_cards', 'verify_code')) {
            Schema::table('report_cards', function (Blueprint $t) {
                $t->string('verify_code', 40)->nullable()->unique()->after('file_path');
            });
        }

        // Add 'break' (mid-term break / vacation) to calendar event types.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE events MODIFY COLUMN event_type ENUM('academic','sports','cultural','public_holiday','exam','meeting','break','other') NOT NULL DEFAULT 'academic'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE events SET event_type = 'other' WHERE event_type = 'break'");
            DB::statement("ALTER TABLE events MODIFY COLUMN event_type ENUM('academic','sports','cultural','public_holiday','exam','meeting','other') NOT NULL DEFAULT 'academic'");
        }
        if (Schema::hasColumn('report_cards', 'verify_code')) {
            Schema::table('report_cards', fn (Blueprint $t) => $t->dropColumn('verify_code'));
        }
        if (Schema::hasColumn('grades', 'component_scores')) {
            Schema::table('grades', fn (Blueprint $t) => $t->dropColumn('component_scores'));
        }
    }
};
