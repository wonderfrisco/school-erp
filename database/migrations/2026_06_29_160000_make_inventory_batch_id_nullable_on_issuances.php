<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Pending issuances (awaiting approval) don't touch a batch until
        // approved, so this can no longer be a required column.
        DB::statement('ALTER TABLE inventory_issuances MODIFY inventory_batch_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE inventory_issuances MODIFY inventory_batch_id BIGINT UNSIGNED NOT NULL');
    }
};
