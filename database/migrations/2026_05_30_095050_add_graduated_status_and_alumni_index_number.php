<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        // Extend the admission_status ENUM to include 'graduated'
        // MySQL-only syntax (SQLite has no ENUM/MODIFY COLUMN); irrelevant for SQLite test runs.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE students
                MODIFY COLUMN admission_status
                ENUM('imported','form_pending','form_completed','documents_uploaded','admitted','graduated')
                NOT NULL DEFAULT 'imported'
            ");
        }

        // Add index_number to alumni so auto-created records are searchable
        Schema::table('alumni', function (Blueprint $table) {
            $table->string('index_number', 50)->nullable()->after('full_name');
            $table->string('program', 100)->nullable()->after('index_number');
        });
    }

    public function down(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->dropColumn(['index_number', 'program']);
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE students
                MODIFY COLUMN admission_status
                ENUM('imported','form_pending','form_completed','documents_uploaded','admitted')
                NOT NULL DEFAULT 'imported'
            ");
        }
    }
};
