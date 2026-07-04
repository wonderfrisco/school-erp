<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Timetable Production Hardening — idempotent version.
 *
 * Handles the case where prior timetable migrations ran but their DDL
 * changes were lost (e.g., migration table recorded "Ran" but the DB
 * column was never actually created).
 *
 * Each step guards with hasColumn / hasTable before acting.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Step 1: Ensure reserved_type + reserved_label exist ────────────
        // Migration 2026_06_23_162258 should have added these, but if the
        // column is absent we add it here.
        if (!Schema::hasColumn('timetable_periods', 'reserved_type')) {
            Schema::table('timetable_periods', function (Blueprint $table) {
                $table->enum('reserved_type', ['none', 'break', 'teacher_activity', 'student_activity', 'school_activity'])
                      ->default('none')
                      ->after('is_active');
            });
        }

        if (!Schema::hasColumn('timetable_periods', 'reserved_label')) {
            Schema::table('timetable_periods', function (Blueprint $table) {
                $table->string('reserved_label', 100)->nullable()->after('reserved_type');
            });
        }

        // ── Step 2: Backfill reserved_type from old boolean columns ────────
        // Only run when the source boolean columns still exist.
        $hasIsBreak        = Schema::hasColumn('timetable_periods', 'is_break');
        $hasTeacherReserved = Schema::hasColumn('timetable_periods', 'teacher_reserved');
        $hasStudentReserved = Schema::hasColumn('timetable_periods', 'student_reserved');

        if ($hasIsBreak) {
            DB::table('timetable_periods')
                ->where('reserved_type', 'none')
                ->where('is_break', true)
                ->update(['reserved_type' => 'break']);
        }

        if ($hasTeacherReserved && $hasStudentReserved) {
            DB::table('timetable_periods')
                ->where('reserved_type', 'none')
                ->where('teacher_reserved', true)
                ->where('student_reserved', true)
                ->update(['reserved_type' => 'school_activity']);

            DB::table('timetable_periods')
                ->where('reserved_type', 'none')
                ->where('teacher_reserved', true)
                ->where('student_reserved', false)
                ->update(['reserved_type' => 'teacher_activity']);

            DB::table('timetable_periods')
                ->where('reserved_type', 'none')
                ->where('teacher_reserved', false)
                ->where('student_reserved', true)
                ->update(['reserved_type' => 'student_activity']);
        }

        // Copy label from old label columns where reserved_label is still empty
        $hasTeacherLabel = Schema::hasColumn('timetable_periods', 'teacher_reserved_label');
        $hasStudentLabel = Schema::hasColumn('timetable_periods', 'student_reserved_label');
        if ($hasTeacherLabel || $hasStudentLabel) {
            $teacherLabel = $hasTeacherLabel ? "NULLIF(teacher_reserved_label, '')" : "NULL";
            $studentLabel = $hasStudentLabel ? "NULLIF(student_reserved_label, '')" : "NULL";
            DB::statement("
                UPDATE timetable_periods
                SET reserved_label = COALESCE(
                    NULLIF(reserved_label, ''),
                    {$teacherLabel},
                    {$studentLabel}
                )
                WHERE reserved_type != 'none'
                  AND (reserved_label IS NULL OR reserved_label = '')
            ");
        }

        // ── Step 3: Drop old boolean reserved columns ────────────────────────
        $dropPeriodCols = array_filter(
            ['is_break', 'teacher_reserved', 'student_reserved', 'teacher_reserved_label', 'student_reserved_label', 'day_overrides'],
            fn($col) => Schema::hasColumn('timetable_periods', $col)
        );
        if (!empty($dropPeriodCols)) {
            Schema::table('timetable_periods', function (Blueprint $table) use ($dropPeriodCols) {
                $table->dropColumn(array_values($dropPeriodCols));
            });
        }

        // ── Step 4: Drop dead columns from timetable_slots ──────────────────
        $dropSlotCols = array_filter(
            ['room', 'week_type', 'recurring_label'],
            fn($col) => Schema::hasColumn('timetable_slots', $col)
        );
        if (!empty($dropSlotCols)) {
            Schema::table('timetable_slots', function (Blueprint $table) use ($dropSlotCols) {
                $table->dropColumn(array_values($dropSlotCols));
            });
        }

        // Also drop is_recurring if it still exists (added in 2026_06_20 upgrade,
        // never surfaced in the UI, dropped in this hardening).
        if (Schema::hasColumn('timetable_slots', 'is_recurring')) {
            Schema::table('timetable_slots', function (Blueprint $table) {
                $table->dropColumn('is_recurring');
            });
        }

        // ── Step 5: Add proper FK on block_pair_id ───────────────────────────
        // Only add if the FK doesn't already exist.
        $fks = DB::select("
            SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'timetable_slots'
              AND CONSTRAINT_NAME = 'timetable_slots_block_pair_fk'
              AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        ");
        if (empty($fks) && Schema::hasColumn('timetable_slots', 'block_pair_id')) {
            Schema::table('timetable_slots', function (Blueprint $table) {
                $table->foreign('block_pair_id', 'timetable_slots_block_pair_fk')
                      ->references('id')
                      ->on('timetable_slots')
                      ->nullOnDelete();
            });
        }

        // ── Step 6: Create timetable_batch_jobs ──────────────────────────────
        if (!Schema::hasTable('timetable_batch_jobs')) {
            Schema::create('timetable_batch_jobs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('batch_key', 100)->unique();
                $table->enum('status', ['queued', 'running', 'done', 'failed'])->default('queued');
                $table->integer('total')->default(0);
                $table->integer('current')->default(0);
                $table->string('current_class', 100)->nullable();
                $table->json('results')->nullable();
                $table->text('summary')->nullable();
                $table->timestamps();
                $table->index(['school_id', 'status']);
                $table->index('batch_key');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_batch_jobs');

        // Remove block_pair_id FK if it exists
        $fks = DB::select("
            SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'timetable_slots'
              AND CONSTRAINT_NAME = 'timetable_slots_block_pair_fk'
        ");
        if (!empty($fks)) {
            Schema::table('timetable_slots', function (Blueprint $table) {
                $table->dropForeign('timetable_slots_block_pair_fk');
            });
        }

        // Restore dropped slot columns
        Schema::table('timetable_slots', function (Blueprint $table) {
            if (!Schema::hasColumn('timetable_slots', 'room'))            $table->string('room', 50)->nullable()->after('day');
            if (!Schema::hasColumn('timetable_slots', 'week_type'))       $table->enum('week_type', ['all', 'A', 'B'])->default('all')->after('day');
            if (!Schema::hasColumn('timetable_slots', 'recurring_label')) $table->string('recurring_label', 100)->nullable();
            if (!Schema::hasColumn('timetable_slots', 'is_recurring'))    $table->boolean('is_recurring')->default(false);
        });

        // Restore dropped period columns
        Schema::table('timetable_periods', function (Blueprint $table) {
            if (!Schema::hasColumn('timetable_periods', 'is_break'))                $table->boolean('is_break')->default(false);
            if (!Schema::hasColumn('timetable_periods', 'teacher_reserved'))        $table->boolean('teacher_reserved')->default(false);
            if (!Schema::hasColumn('timetable_periods', 'student_reserved'))        $table->boolean('student_reserved')->default(false);
            if (!Schema::hasColumn('timetable_periods', 'teacher_reserved_label'))  $table->string('teacher_reserved_label', 100)->nullable();
            if (!Schema::hasColumn('timetable_periods', 'student_reserved_label'))  $table->string('student_reserved_label', 100)->nullable();
            if (!Schema::hasColumn('timetable_periods', 'day_overrides'))           $table->json('day_overrides')->nullable();
        });

        // Restore boolean flags from reserved_type
        DB::table('timetable_periods')->where('reserved_type', 'break')->update(['is_break' => true]);
        DB::table('timetable_periods')->whereIn('reserved_type', ['teacher_activity', 'school_activity'])->update(['teacher_reserved' => true]);
        DB::table('timetable_periods')->whereIn('reserved_type', ['student_activity', 'school_activity'])->update(['student_reserved' => true]);

        // Drop the columns added in this migration
        Schema::table('timetable_periods', function (Blueprint $table) {
            $table->dropColumn(['reserved_type', 'reserved_label']);
        });
    }
};
