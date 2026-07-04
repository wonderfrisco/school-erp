<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->integer('periods_per_week')->default(1);
            $table->foreignId('preferred_room_id')->nullable()->constrained('timetable_rooms')->nullOnDelete();
            $table->boolean('is_class_teacher')->default(false);
            $table->integer('max_periods_per_day')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'teacher_id', 'class_id', 'subject_id'], 'ta_unique');
            $table->index(['school_id', 'teacher_id']);
        });

        if (!Schema::hasColumn('users', 'max_weekly_periods')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedInteger('max_weekly_periods')->nullable()->after('is_active');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_assignments');
        if (Schema::hasColumn('users', 'max_weekly_periods')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('max_weekly_periods');
            });
        }
    }
};
