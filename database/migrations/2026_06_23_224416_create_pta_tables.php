<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. PTA Members
        Schema::create('pta_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['chairman', 'vice_chairman', 'secretary', 'treasurer', 'financial_secretary', 'organizer', 'member'])->default('member');
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->string('occupation', 100)->nullable();
            $table->string('workplace', 100)->nullable();
            $table->string('skills', 255)->nullable();
            $table->integer('engagement_score')->default(0);
            $table->date('joined_at')->nullable();
            $table->string('term_of_office', 50)->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'user_id']);
            $table->index(['school_id', 'role']);
        });

        // 2. PTA Meetings
        Schema::create('pta_meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->enum('type', ['general', 'emergency', 'executive', 'committee'])->default('general');
            $table->date('meeting_date');
            $table->time('start_time');
            $table->time('end_time')->nullable();
            $table->string('venue', 150)->nullable();
            $table->json('agenda')->nullable();
            $table->longText('minutes')->nullable();
            $table->enum('status', ['scheduled', 'ongoing', 'completed', 'cancelled'])->default('scheduled');
            $table->boolean('quorum_met')->default(false);
            $table->integer('quorum_percentage')->default(30);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['school_id', 'meeting_date']);
        });

        // 3. Meeting Attendance
        Schema::create('pta_meeting_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('pta_meetings')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('pta_members')->cascadeOnDelete();
            $table->enum('rsvp_status', ['pending', 'yes', 'no', 'maybe'])->default('pending');
            $table->boolean('attended')->default(false);
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();
            $table->unique(['meeting_id', 'member_id']);
        });

        // 4. PTA Resolutions
        Schema::create('pta_resolutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('pta_meetings')->cascadeOnDelete();
            $table->text('description');
            $table->integer('votes_yes')->default(0);
            $table->integer('votes_no')->default(0);
            $table->integer('votes_abstain')->default(0);
            $table->enum('result', ['passed', 'rejected', 'tabled', 'pending'])->default('pending');
            $table->foreignId('assigned_to')->nullable()->constrained('pta_members')->nullOnDelete();
            $table->date('deadline')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'completed', 'overdue'])->default('pending');
            $table->timestamps();
        });

        // 5. PTA Dues
        Schema::create('pta_dues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('pta_members')->cascadeOnDelete();
            $table->foreignId('term_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->date('payment_date')->nullable();
            $table->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->string('payment_reference', 50)->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->timestamps();
            $table->index(['school_id', 'term_id', 'status']);
        });

        // 6. PTA Expenses
        Schema::create('pta_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('category', 50);
            $table->decimal('amount', 10, 2);
            $table->text('description')->nullable();
            $table->string('receipt_path')->nullable();
            $table->date('expense_date');
            $table->foreignId('approved_by')->nullable()->constrained('pta_members')->nullOnDelete();
            $table->foreignId('project_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        // 7. PTA Projects
        Schema::create('pta_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->decimal('budget', 12, 2)->default(0);
            $table->decimal('spent', 12, 2)->default(0);
            $table->enum('status', ['proposed', 'approved', 'active', 'completed', 'cancelled'])->default('proposed');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->integer('progress_percent')->default(0);
            $table->foreignId('approved_at_meeting')->nullable()->constrained('pta_meetings')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        // 8. PTA Project Updates
        Schema::create('pta_project_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('pta_projects')->cascadeOnDelete();
            $table->text('update_text');
            $table->json('photos')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        // 9. PTA Committees
        Schema::create('pta_committees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('pta_projects')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('pta_members')->cascadeOnDelete();
            $table->enum('role', ['chair', 'secretary', 'member'])->default('member');
            $table->timestamps();
            $table->unique(['project_id', 'member_id']);
        });

        // 10. PTA Budgets
        Schema::create('pta_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 80);
            $table->decimal('proposed', 12, 2)->default(0);
            $table->decimal('approved', 12, 2)->default(0);
            $table->decimal('spent', 12, 2)->default(0);
            $table->enum('status', ['proposed', 'approved', 'rejected'])->default('proposed');
            $table->foreignId('approved_at_meeting')->nullable()->constrained('pta_meetings')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pta_budgets');
        Schema::dropIfExists('pta_committees');
        Schema::dropIfExists('pta_project_updates');
        Schema::dropIfExists('pta_projects');
        Schema::dropIfExists('pta_expenses');
        Schema::dropIfExists('pta_dues');
        Schema::dropIfExists('pta_resolutions');
        Schema::dropIfExists('pta_meeting_attendance');
        Schema::dropIfExists('pta_meetings');
        Schema::dropIfExists('pta_members');
    }
};
