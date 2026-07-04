<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rooms
        Schema::create('timetable_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 20)->nullable();
            $table->enum('type', ['classroom', 'lab', 'hall', 'field', 'library', 'other'])->default('classroom');
            $table->integer('capacity')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'name']);
        });

        // Subject requirements per class (how many periods per week)
        Schema::create('timetable_subject_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('periods_per_week')->default(1);
            $table->foreignId('preferred_room_id')->nullable()->constrained('timetable_rooms')->nullOnDelete();
            $table->boolean('needs_double_period')->default(false);
            $table->foreignId('term_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'class_id', 'subject_id', 'term_id'], 'tt_req_unique');
        });

        // Add room_id and block support to existing slots
        Schema::table('timetable_slots', function (Blueprint $table) {
            $table->foreignId('room_id')->nullable()->after('room')->constrained('timetable_rooms')->nullOnDelete();
            $table->boolean('is_block_start')->default(false)->after('room_id');
            $table->foreignId('block_pair_id')->nullable()->after('is_block_start');
            $table->boolean('is_recurring')->default(false)->after('block_pair_id');
            $table->string('recurring_label', 100)->nullable()->after('is_recurring');
        });

        // Substitutions
        Schema::create('timetable_substitutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('slot_id')->constrained('timetable_slots')->cascadeOnDelete();
            $table->foreignId('original_teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('substitute_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date');
            $table->string('reason', 500)->nullable();
            $table->boolean('notified')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['school_id', 'date']);
        });

        // Timetable versions (snapshots)
        Schema::create('timetable_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->json('snapshot');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        // Add day-specific break override to periods
        Schema::table('timetable_periods', function (Blueprint $table) {
            $table->json('day_overrides')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('timetable_slots', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->dropColumn(['room_id', 'is_block_start', 'block_pair_id', 'is_recurring', 'recurring_label']);
        });
        Schema::table('timetable_periods', function (Blueprint $table) {
            $table->dropColumn('day_overrides');
        });
        Schema::dropIfExists('timetable_versions');
        Schema::dropIfExists('timetable_substitutions');
        Schema::dropIfExists('timetable_subject_requirements');
        Schema::dropIfExists('timetable_rooms');
    }
};
