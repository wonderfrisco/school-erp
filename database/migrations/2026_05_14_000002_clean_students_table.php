<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Backfill full_name from split columns (only if they exist) ─
        // CONCAT_WS is MySQL-only; this backfill only matters for real legacy
        // production rows, so it's skipped on other drivers (e.g. SQLite in tests).
        if (Schema::hasColumn('students', 'first_name') && DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                UPDATE students
                SET full_name = TRIM(CONCAT_WS(' ',
                    NULLIF(TRIM(COALESCE(first_name,'')), ''),
                    NULLIF(TRIM(COALESCE(other_names,'')), ''),
                    NULLIF(TRIM(COALESCE(last_name,'')), '')
                ))
                WHERE (full_name IS NULL OR full_name = '')
                  AND (first_name IS NOT NULL OR last_name IS NOT NULL)
            ");
        }

        // ── 2. Merge home_town into hometown (only if home_town exists) ───
        if (Schema::hasColumn('students', 'home_town') && DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                UPDATE students
                SET hometown = TRIM(home_town)
                WHERE (hometown IS NULL OR hometown = '')
                  AND home_town IS NOT NULL AND home_town <> ''
            ");
        }

        // ── 3a. Drop FK/unique constraints (portable across MySQL/SQLite) ──
        // SQLite's grammar can only drop a foreign key by its column, not by name.
        foreach (['ghana_region_id', 'ghana_district_id'] as $col) {
            try {
                Schema::table('students', fn (Blueprint $t) => $t->dropForeign([$col]));
            } catch (\Throwable) {}
        }
        try {
            Schema::table('students', fn (Blueprint $t) => $t->dropUnique('students_student_id_number_unique'));
        } catch (\Throwable) {}

        // Old composite index still references 'gender', which is dropped below —
        // SQLite (unlike MySQL) refuses to drop a column an index still references.
        try {
            Schema::table('students', fn (Blueprint $t) => $t->dropIndex('students_school_id_gender_status_index'));
        } catch (\Throwable) {}

        Schema::table('students', function (Blueprint $table) {
            // ── 3b. Drop redundant / replaced columns ─────────────────────
            $drop = [
                'first_name', 'last_name', 'other_names',
                'gender',            // string — replaced by gender_id
                'program',           // string — replaced by program_id
                'placed_program',    // same as program
                'ghana_region_id',   // FK — replaced by plain text region
                'ghana_district_id', // FK — replaced by plain text district
                'admission_year',    // duplicate of exam_year
                'home_town',         // duplicate of hometown (now merged)
                'address',           // duplicate of residential_address
                'student_id_number', // replaced by enrollment_code
                'previous_school',   // duplicate of basic_school
            ];

            foreach ($drop as $col) {
                if (Schema::hasColumn('students', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        // ── 4. Rename columns (done separately — MySQL requires it) ────────
        $renames = [
            'region_name'  => 'region',
            'district_name' => 'district',
            'student_code' => 'enrollment_code',
        ];

        foreach ($renames as $from => $to) {
            if (Schema::hasColumn('students', $from) && !Schema::hasColumn('students', $to)) {
                Schema::table('students', function (Blueprint $table) use ($from, $to) {
                    $table->renameColumn($from, $to);
                });
            }
        }

        // ── 5. Add unique constraint on enrollment_code per school ─────────
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'enrollment_code')) {
                try {
                    $table->unique(['school_id', 'enrollment_code'], 'students_school_enrollment_unique');
                } catch (\Throwable) {}
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('other_names')->nullable();
            $table->string('gender')->nullable();
            $table->string('program')->nullable();
            $table->string('placed_program')->nullable();
            $table->unsignedBigInteger('ghana_region_id')->nullable();
            $table->unsignedBigInteger('ghana_district_id')->nullable();
            $table->string('admission_year', 4)->nullable();
            $table->string('home_town')->nullable();
            $table->text('address')->nullable();
            $table->string('student_id_number', 30)->nullable();
            $table->string('previous_school')->nullable();
        });

        $renames = ['region' => 'region_name', 'district' => 'district_name', 'enrollment_code' => 'student_code'];
        foreach ($renames as $from => $to) {
            if (Schema::hasColumn('students', $from)) {
                Schema::table('students', fn(Blueprint $t) => $t->renameColumn($from, $to));
            }
        }
    }
};
