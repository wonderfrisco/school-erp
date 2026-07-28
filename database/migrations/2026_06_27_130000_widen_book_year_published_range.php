<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL's YEAR type only supports 1901-2155, which breaks any book
        // published before 1901 (e.g. classics). A plain small integer has
        // no such restriction. Raw SQL avoids requiring doctrine/dbal just
        // for a single column type change.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE books MODIFY year_published SMALLINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE books MODIFY year_published YEAR NULL');
        }
    }
};
