<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // G-02: lms_settings table is orphaned — all LMS settings live in school_settings.
        Schema::dropIfExists('lms_settings');

        // G-03: mcq is not implemented as an assignment submission type;
        //       MCQ belongs on Quiz. Remove it from the enum.
        // MySQL-only syntax (SQLite has no ENUM/MODIFY COLUMN); irrelevant for SQLite test runs.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE lms_assignments MODIFY COLUMN submission_type ENUM('text','file','url') NOT NULL");
        }

        // G-07b: is_group_assignment has no backing model, routing, or UI.
        //        Remove to avoid misleading teacher expectations.
        if (Schema::hasColumn('lms_assignments', 'is_group_assignment')) {
            Schema::table('lms_assignments', function (Blueprint $table) {
                $table->dropColumn('is_group_assignment');
            });
        }

        // G-15: matching question type has no render branch in quiz-take or admin builder.
        //       Remove until it is properly implemented.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE lms_questions MODIFY COLUMN type ENUM('mcq_single','mcq_multi','true_false','short_answer','essay','fill_blank') NOT NULL");
        }
    }

    public function down(): void
    {
        // Restore lms_settings stub (empty — data was never written there)
        Schema::create('lms_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('key', 100);
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'key']);
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE lms_assignments MODIFY COLUMN submission_type ENUM('text','file','url','mcq') NOT NULL");
        }

        Schema::table('lms_assignments', function (Blueprint $table) {
            $table->boolean('is_group_assignment')->default(false)->after('allow_resubmission');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE lms_questions MODIFY COLUMN type ENUM('mcq_single','mcq_multi','true_false','short_answer','essay','fill_blank','matching') NOT NULL");
        }
    }
};
