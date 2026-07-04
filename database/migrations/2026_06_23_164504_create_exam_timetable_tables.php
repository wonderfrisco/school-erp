<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['draft', 'published', 'completed'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('exam_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->date('exam_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->foreignId('room_id')->nullable()->constrained('timetable_rooms')->nullOnDelete();
            $table->foreignId('invigilator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['schedule_id', 'exam_date']);
        });

        Schema::create('exam_slot_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_slot_id')->constrained('exam_slots')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->unique(['exam_slot_id', 'class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_slot_classes');
        Schema::dropIfExists('exam_slots');
        Schema::dropIfExists('exam_schedules');
    }
};
