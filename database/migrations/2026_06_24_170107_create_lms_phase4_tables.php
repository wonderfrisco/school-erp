<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Resource Library
        Schema::create('lms_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('category', 80)->nullable();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->string('file_path');
            $table->string('file_name', 200);
            $table->integer('file_size')->default(0);
            $table->string('mime_type', 50)->nullable();
            $table->integer('download_count')->default(0);
            $table->integer('version')->default(1);
            $table->boolean('is_public')->default(true);
            $table->foreignId('uploaded_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['school_id', 'category']);
            $table->index(['school_id', 'subject_id']);
        });

        // Lesson templates
        Schema::create('lms_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->enum('type', ['text', 'assignment', 'quiz'])->default('text');
            $table->longText('content')->nullable();
            $table->json('config')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        // LMS notifications
        Schema::create('lms_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('title', 200);
            $table->text('message')->nullable();
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
            $table->index(['student_id', 'is_read']);
        });

        // LMS settings
        Schema::create('lms_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('key', 100);
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_settings');
        Schema::dropIfExists('lms_notifications');
        Schema::dropIfExists('lms_templates');
        Schema::dropIfExists('lms_resources');
    }
};
