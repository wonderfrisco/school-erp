<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE events MODIFY COLUMN event_type ENUM('academic','sports','cultural','public_holiday','exam','meeting','other') NOT NULL DEFAULT 'academic'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE events MODIFY COLUMN event_type ENUM('academic','sports','cultural','public_holiday','other') NOT NULL DEFAULT 'academic'");
    }
};
