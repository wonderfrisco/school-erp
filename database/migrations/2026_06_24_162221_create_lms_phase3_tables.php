<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Discussions
        Schema::create('lms_discussions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->string('title', 200);
            $table->longText('body');
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->boolean('is_announcement')->default(false);
            $table->integer('replies_count')->default(0);
            $table->timestamp('last_reply_at')->nullable();
            $table->timestamps();
            $table->index(['course_id', 'is_pinned']);
        });

        // Discussion replies
        Schema::create('lms_discussion_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discussion_id')->constrained('lms_discussions')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('lms_discussion_replies')->cascadeOnDelete();
            $table->longText('body');
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_best_answer')->default(false);
            $table->integer('likes_count')->default(0);
            $table->timestamps();
        });

        // Discussion likes
        Schema::create('lms_discussion_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reply_id')->constrained('lms_discussion_replies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['reply_id', 'user_id']);
        });

        // Student bookmarks
        Schema::create('lms_bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('lms_lessons')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'lesson_id']);
        });

        // Student notes
        Schema::create('lms_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('lms_lessons')->cascadeOnDelete();
            $table->longText('content');
            $table->timestamps();
            $table->unique(['student_id', 'lesson_id']);
        });

        // Course announcements
        Schema::create('lms_announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->string('title', 200);
            $table->longText('body');
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('notify_students')->default(true);
            $table->timestamps();
        });

        // Student streaks
        Schema::create('lms_streaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('activity_date');
            $table->integer('current_streak')->default(1);
            $table->integer('longest_streak')->default(1);
            $table->timestamps();
            $table->unique(['student_id', 'activity_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_streaks');
        Schema::dropIfExists('lms_announcements');
        Schema::dropIfExists('lms_notes');
        Schema::dropIfExists('lms_bookmarks');
        Schema::dropIfExists('lms_discussion_likes');
        Schema::dropIfExists('lms_discussion_replies');
        Schema::dropIfExists('lms_discussions');
    }
};
