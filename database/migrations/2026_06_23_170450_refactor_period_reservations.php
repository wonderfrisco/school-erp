<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema, DB};

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timetable_periods', function (Blueprint $table) {
            $table->boolean('teacher_reserved')->default(false)->after('is_break');
            $table->string('teacher_reserved_label', 50)->nullable()->after('teacher_reserved');
            $table->boolean('student_reserved')->default(false)->after('teacher_reserved_label');
            $table->string('student_reserved_label', 50)->nullable()->after('student_reserved');
        });

        // Migrate existing data from reserved_type/reserved_label
        DB::table('timetable_periods')->where('reserved_type', 'teacher_activity')->update([
            'teacher_reserved' => true,
            'teacher_reserved_label' => DB::raw('reserved_label'),
        ]);
        DB::table('timetable_periods')->where('reserved_type', 'student_activity')->update([
            'student_reserved' => true,
            'student_reserved_label' => DB::raw('reserved_label'),
        ]);
        DB::table('timetable_periods')->where('reserved_type', 'school_activity')->update([
            'teacher_reserved' => true,
            'teacher_reserved_label' => DB::raw('reserved_label'),
            'student_reserved' => true,
            'student_reserved_label' => DB::raw('reserved_label'),
        ]);
        DB::table('timetable_periods')->where('reserved_type', 'break')->update([
            'teacher_reserved' => true,
            'student_reserved' => true,
        ]);

        Schema::table('timetable_periods', function (Blueprint $table) {
            $table->dropColumn(['reserved_type', 'reserved_label']);
        });
    }

    public function down(): void
    {
        Schema::table('timetable_periods', function (Blueprint $table) {
            $table->enum('reserved_type', ['none', 'break', 'teacher_activity', 'student_activity', 'school_activity'])->default('none')->after('is_break');
            $table->string('reserved_label', 50)->nullable()->after('reserved_type');
        });

        Schema::table('timetable_periods', function (Blueprint $table) {
            $table->dropColumn(['teacher_reserved', 'teacher_reserved_label', 'student_reserved', 'student_reserved_label']);
        });
    }
};
