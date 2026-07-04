<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Courses
        Schema::create('lms_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('term_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->boolean('allow_self_enroll')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'teacher_id']);
            $table->index(['school_id', 'class_id', 'subject_id']);
        });

        // 2. Modules (sections within a course)
        Schema::create('lms_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->foreignId('prerequisite_module_id')->nullable()->constrained('lms_modules')->nullOnDelete();
            $table->timestamps();
        });

        // 3. Lessons
        Schema::create('lms_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('lms_modules')->cascadeOnDelete();
            $table->string('title', 200);
            $table->enum('type', ['text', 'video', 'pdf', 'audio', 'link', 'slides'])->default('text');
            $table->longText('content')->nullable();
            $table->string('video_url')->nullable();
            $table->string('file_path')->nullable();
            $table->string('external_url')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->boolean('is_free_preview')->default(false);
            $table->timestamps();
        });

        // 4. Lesson attachments
        Schema::create('lms_lesson_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('lms_lessons')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_name', 200);
            $table->integer('file_size')->default(0);
            $table->string('mime_type', 50)->nullable();
            $table->timestamps();
        });

        // 5. Student lesson progress
        Schema::create('lms_lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('lms_lessons')->cascadeOnDelete();
            $table->enum('status', ['not_started', 'in_progress', 'completed'])->default('not_started');
            $table->integer('time_spent_seconds')->default(0);
            $table->integer('video_watch_percent')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'lesson_id']);
        });

        // 6. Course enrollment
        Schema::create('lms_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('status', ['active', 'completed', 'dropped'])->default('active');
            $table->integer('progress_percent')->default(0);
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['course_id', 'student_id']);
        });

        // 7. Assignments
        Schema::create('lms_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained('lms_modules')->nullOnDelete();
            $table->string('title', 200);
            $table->longText('instructions')->nullable();
            $table->enum('submission_type', ['text', 'file', 'url', 'mcq'])->default('file');
            $table->decimal('max_score', 6, 2)->default(100);
            $table->timestamp('due_date')->nullable();
            $table->boolean('allow_late')->default(true);
            $table->decimal('late_penalty_per_day', 5, 2)->default(0);
            $table->integer('max_late_days')->nullable();
            $table->boolean('allow_resubmission')->default(false);
            $table->boolean('is_group_assignment')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        // 8. Assignment submissions
        Schema::create('lms_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('lms_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->longText('content')->nullable();
            $table->string('file_path')->nullable();
            $table->string('url')->nullable();
            $table->decimal('score', 6, 2)->nullable();
            $table->longText('feedback')->nullable();
            $table->enum('status', ['submitted', 'graded', 'returned', 'resubmit_requested'])->default('submitted');
            $table->boolean('is_late')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['assignment_id', 'student_id']);
        });

        // 9. Quizzes
        Schema::create('lms_quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained('lms_modules')->nullOnDelete();
            $table->string('title', 200);
            $table->text('instructions')->nullable();
            $table->integer('time_limit_minutes')->nullable();
            $table->integer('attempts_allowed')->default(1);
            $table->enum('score_method', ['latest', 'best', 'average'])->default('best');
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('shuffle_answers')->default(false);
            $table->boolean('show_answers_after')->default(true);
            $table->boolean('is_published')->default(false);
            $table->timestamp('available_from')->nullable();
            $table->timestamp('available_until')->nullable();
            $table->timestamps();
        });

        // 10. Question bank
        Schema::create('lms_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_id')->nullable()->constrained('lms_quizzes')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['mcq_single', 'mcq_multi', 'true_false', 'short_answer', 'essay', 'fill_blank', 'matching'])->default('mcq_single');
            $table->longText('question_text');
            $table->json('options')->nullable();
            $table->json('correct_answer')->nullable();
            $table->text('explanation')->nullable();
            $table->decimal('points', 5, 2)->default(1);
            $table->enum('difficulty', ['easy', 'medium', 'hard'])->default('medium');
            $table->string('topic_tag', 100)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->index(['school_id', 'subject_id', 'type']);
        });

        // 11. Quiz attempts
        Schema::create('lms_quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('lms_quizzes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->integer('attempt_number')->default(1);
            $table->decimal('score', 6, 2)->nullable();
            $table->decimal('max_score', 6, 2)->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->integer('time_taken_seconds')->nullable();
            $table->boolean('is_auto_submitted')->default(false);
            $table->timestamps();
            $table->index(['quiz_id', 'student_id']);
        });

        // 12. Quiz answers
        Schema::create('lms_quiz_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('lms_quiz_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('lms_questions')->cascadeOnDelete();
            $table->json('answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('points_earned', 5, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_quiz_answers');
        Schema::dropIfExists('lms_quiz_attempts');
        Schema::dropIfExists('lms_questions');
        Schema::dropIfExists('lms_quizzes');
        Schema::dropIfExists('lms_submissions');
        Schema::dropIfExists('lms_assignments');
        Schema::dropIfExists('lms_enrollments');
        Schema::dropIfExists('lms_lesson_progress');
        Schema::dropIfExists('lms_lesson_attachments');
        Schema::dropIfExists('lms_lessons');
        Schema::dropIfExists('lms_modules');
        Schema::dropIfExists('lms_courses');
    }
};
