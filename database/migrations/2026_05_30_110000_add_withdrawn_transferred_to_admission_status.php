<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL-only syntax (SQLite has no ENUM/MODIFY COLUMN); irrelevant for SQLite test runs.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE students
                MODIFY COLUMN admission_status
                ENUM('imported','form_pending','form_completed','documents_uploaded','admitted','graduated','withdrawn','transferred')
                NOT NULL DEFAULT 'imported'
            ");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE students
                MODIFY COLUMN admission_status
                ENUM('imported','form_pending','form_completed','documents_uploaded','admitted','graduated')
                NOT NULL DEFAULT 'imported'
            ");
        }
    }
};
