<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alumni module, Phase 5: mentoring for current students, and opportunities
 * (jobs, internships, scholarships) posted by alumni or staff.
 *
 * Safeguarding: mentors are approved by staff before students can see them,
 * and a student's contact details are never shown to a mentor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni_mentors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alumni_id')->unique()->constrained('alumni')->cascadeOnDelete();
            $table->json('fields');                                  // industries from config
            $table->string('headline', 150);
            $table->text('about')->nullable();
            $table->unsignedTinyInteger('max_mentees')->default(3);
            $table->boolean('share_phone')->default(false);         // shown to students they accept
            $table->boolean('share_email')->default(true);
            $table->boolean('is_accepting')->default(true);
            $table->string('status', 20)->default('pending');      // pending, approved, rejected, suspended
            $table->string('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status']);
        });

        Schema::create('mentorship_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alumni_mentor_id')->constrained('alumni_mentors')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('topic', 100);
            $table->text('message');
            $table->string('status', 20)->default('pending');      // pending, accepted, declined, cancelled, closed
            $table->string('mentor_reply', 500)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['alumni_mentor_id', 'status']);
            $table->index(['student_id', 'status']);
        });

        Schema::create('alumni_opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alumni_id')->nullable()->constrained('alumni')->nullOnDelete();   // poster, if an alumnus
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();    // poster, if staff
            $table->string('type', 20);                              // job, internship, scholarship, attachment, volunteering
            $table->string('title', 150);
            $table->string('organisation', 150);
            $table->string('location', 120)->nullable();
            $table->text('description');
            $table->text('how_to_apply')->nullable();
            $table->string('apply_url')->nullable();
            $table->date('deadline')->nullable();
            $table->string('audience', 20)->default('both');       // students, alumni, both
            $table->string('status', 20)->default('pending');      // pending, approved, rejected
            $table->string('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status', 'deadline']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_opportunities');
        Schema::dropIfExists('mentorship_requests');
        Schema::dropIfExists('alumni_mentors');
    }
};
