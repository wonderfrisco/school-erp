<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_live_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->timestamp('scheduled_at');
            $table->integer('duration_minutes')->default(60);
            $table->string('meeting_url')->nullable();
            $table->enum('platform', ['jitsi', 'zoom', 'google_meet', 'teams', 'custom'])->default('jitsi');
            $table->string('recording_url')->nullable();
            $table->enum('status', ['scheduled', 'live', 'ended', 'cancelled'])->default('scheduled');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['course_id', 'scheduled_at']);
        });

        Schema::create('lms_live_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_class_id')->constrained('lms_live_classes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->integer('duration_seconds')->default(0);
            $table->timestamps();
            $table->unique(['live_class_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_live_attendance');
        Schema::dropIfExists('lms_live_classes');
    }
};
