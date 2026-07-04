<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timetable_periods', function (Blueprint $table) {
            $table->enum('reserved_type', ['none', 'break', 'teacher_activity', 'student_activity', 'school_activity'])->default('none')->after('is_break');
            $table->string('reserved_label', 50)->nullable()->after('reserved_type');
        });

        // Migrate existing breaks to reserved_type
        DB::table('timetable_periods')->where('is_break', true)->update(['reserved_type' => 'break']);
    }

    public function down(): void
    {
        Schema::table('timetable_periods', function (Blueprint $table) {
            $table->dropColumn(['reserved_type', 'reserved_label']);
        });
    }
};
