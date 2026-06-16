<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years');
            $table->uuid('unique_token')->unique();
            $table->string('file_path')->nullable();
            $table->enum('status', ['pending', 'approved', 'generated', 'downloaded'])->default('pending');
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('approval_note')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'student_id']);
        });

        Schema::create('transcripts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years');
            $table->uuid('unique_token')->unique();
            $table->string('file_path')->nullable();
            $table->enum('status', ['pending', 'approved', 'generated', 'downloaded'])->default('pending');
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('approval_note')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'student_id']);
        });

        Schema::create('transcript_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years');
            $table->enum('request_type', ['transcript', 'certificate']);
            $table->enum('status', ['pending', 'approved', 'generated', 'downloaded'])->default('pending');
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('approval_note')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'student_id', 'status']);
        });

        Schema::create('discipline_offenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->enum('severity', ['minor', 'moderate', 'serious', 'gross_misconduct']);
            $table->text('description')->nullable();
            $table->text('default_action')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'severity']);
        });

        Schema::create('discipline_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('discipline_offense_id')->constrained('discipline_offenses');
            $table->enum('severity', ['minor', 'moderate', 'serious', 'gross_misconduct']);
            $table->date('incident_date');
            $table->text('description');
            $table->text('action_taken')->nullable();
            $table->text('sanctions')->nullable();
            $table->foreignId('reported_by')->constrained('users');
            $table->string('witnessed_by')->nullable();
            $table->boolean('parent_notified')->default(false);
            $table->date('parent_notification_date')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'student_id', 'incident_date']);
        });

        Schema::create('discipline_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('reward_type');
            $table->text('description');
            $table->foreignId('awarded_by')->constrained('users');
            $table->date('award_date');
            $table->timestamps();
            $table->index(['school_id', 'student_id']);
        });

        Schema::create('id_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->enum('cardholder_type', ['student', 'staff']);
            $table->unsignedBigInteger('cardholder_id');
            $table->foreignId('academic_year_id')->constrained('academic_years');
            $table->string('file_path')->nullable();
            $table->foreignId('generated_by')->constrained('users');
            $table->timestamp('generated_at');
            $table->timestamps();
            $table->index(['school_id', 'cardholder_type', 'cardholder_id']);
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('days_allowed_per_year')->default(21);
            $table->boolean('requires_documentation')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id']);
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years');
            $table->unsignedInteger('total_days')->default(0);
            $table->unsignedInteger('days_used')->default(0);
            $table->unsignedInteger('days_remaining')->default(0);
            $table->timestamps();

            $table->unique(['staff_id', 'leave_type_id', 'academic_year_id']);
            $table->index(['school_id', 'staff_id']);
        });

        Schema::create('leave_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('days_requested');
            $table->text('reason');
            $table->string('supporting_document')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('approval_note')->nullable();
            $table->timestamp('applied_at');
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'staff_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_applications');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('id_cards');
        Schema::dropIfExists('discipline_rewards');
        Schema::dropIfExists('discipline_records');
        Schema::dropIfExists('discipline_offenses');
        Schema::dropIfExists('transcript_requests');
        Schema::dropIfExists('transcripts');
        Schema::dropIfExists('certificates');
    }
};
