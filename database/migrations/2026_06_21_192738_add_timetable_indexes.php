<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timetable_slots', function (Blueprint $table) {
            $table->index('teacher_id', 'tt_slots_teacher_idx');
            $table->index('subject_id', 'tt_slots_subject_idx');
            $table->index(['class_id', 'day'], 'tt_slots_class_day_idx');
            $table->index(['period_id', 'day'], 'tt_slots_period_day_idx');
        });

        Schema::table('timetable_subject_requirements', function (Blueprint $table) {
            $table->index('teacher_id', 'tt_req_teacher_idx');
        });

        Schema::table('teacher_assignments', function (Blueprint $table) {
            $table->index('class_id', 'ta_class_idx');
            $table->index('subject_id', 'ta_subject_idx');
        });
    }

    public function down(): void
    {
        Schema::table('timetable_slots', function (Blueprint $table) {
            $table->dropIndex('tt_slots_teacher_idx');
            $table->dropIndex('tt_slots_subject_idx');
            $table->dropIndex('tt_slots_class_day_idx');
            $table->dropIndex('tt_slots_period_day_idx');
        });

        Schema::table('timetable_subject_requirements', function (Blueprint $table) {
            $table->dropIndex('tt_req_teacher_idx');
        });

        Schema::table('teacher_assignments', function (Blueprint $table) {
            $table->dropIndex('ta_class_idx');
            $table->dropIndex('ta_subject_idx');
        });
    }
};
