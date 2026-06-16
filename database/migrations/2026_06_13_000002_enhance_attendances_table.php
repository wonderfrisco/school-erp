<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            if (! Schema::hasColumn('attendances', 'period')) {
                $table->tinyInteger('period')->unsigned()->default(0)->after('status');
            }
            if (! Schema::hasColumn('attendances', 'subject_id')) {
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete()->after('period');
            }
            if (! Schema::hasColumn('attendances', 'marked_at')) {
                $table->timestamp('marked_at')->nullable()->after('subject_id');
            }
            if (! Schema::hasColumn('attendances', 'edited_at')) {
                $table->timestamp('edited_at')->nullable()->after('marked_at');
            }
            if (! Schema::hasColumn('attendances', 'edited_by')) {
                $table->foreignId('edited_by')->nullable()->constrained('users')->nullOnDelete()->after('edited_at');
            }
            if (! Schema::hasColumn('attendances', 'is_backdated')) {
                $table->boolean('is_backdated')->default(false)->after('edited_by');
            }
            if (! Schema::hasColumn('attendances', 'excuse_id')) {
                $table->foreignId('excuse_id')->nullable()->constrained('attendance_excuses')->nullOnDelete()->after('is_backdated');
            }
        });

        // Retrieve existing index names for this table
        $existing = $this->indexNames();

        // Add new wider unique indexes first (they back the FK on student_id/staff_id),
        // then safely drop the old narrower ones.
        Schema::table('attendances', function (Blueprint $table) use ($existing) {
            if (! in_array('unique_student_attendance_period', $existing)) {
                $table->unique(['student_id', 'date', 'period'], 'unique_student_attendance_period');
            }
            if (! in_array('unique_staff_attendance_period', $existing)) {
                $table->unique(['staff_id', 'date', 'period'], 'unique_staff_attendance_period');
            }
        });

        $existing = $this->indexNames(); // refresh after adding new ones
        Schema::table('attendances', function (Blueprint $table) use ($existing) {
            if (in_array('unique_student_attendance', $existing)) {
                try { $table->dropUnique('unique_student_attendance'); } catch (\Throwable) {}
            }
            if (in_array('unique_staff_attendance', $existing)) {
                try { $table->dropUnique('unique_staff_attendance'); } catch (\Throwable) {}
            }
        });
    }

    public function down(): void
    {
        $existing = $this->indexNames();

        Schema::table('attendances', function (Blueprint $table) use ($existing) {
            if (! in_array('unique_student_attendance', $existing)) {
                $table->unique(['student_id', 'date'], 'unique_student_attendance');
            }
            if (! in_array('unique_staff_attendance', $existing)) {
                $table->unique(['staff_id', 'date'], 'unique_staff_attendance');
            }
        });

        $existing = $this->indexNames();
        Schema::table('attendances', function (Blueprint $table) use ($existing) {
            if (in_array('unique_student_attendance_period', $existing)) {
                try { $table->dropUnique('unique_student_attendance_period'); } catch (\Throwable) {}
            }
            if (in_array('unique_staff_attendance_period', $existing)) {
                try { $table->dropUnique('unique_staff_attendance_period'); } catch (\Throwable) {}
            }
        });

        Schema::table('attendances', function (Blueprint $table) {
            try { $table->dropForeign(['excuse_id']); } catch (\Throwable) {}
            try { $table->dropForeign(['edited_by']); } catch (\Throwable) {}
            try { $table->dropForeign(['subject_id']); } catch (\Throwable) {}

            $cols = [];
            foreach (['period', 'subject_id', 'marked_at', 'edited_at', 'edited_by', 'is_backdated', 'excuse_id'] as $col) {
                if (Schema::hasColumn('attendances', $col)) {
                    $cols[] = $col;
                }
            }
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }

    private function indexNames(): array
    {
        return collect(DB::select("SHOW INDEX FROM attendances"))
            ->pluck('Key_name')
            ->unique()
            ->values()
            ->all();
    }
};
