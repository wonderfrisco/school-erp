<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Donations table
        Schema::create('pta_donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('donor_name', 150);
            $table->string('donor_phone', 20)->nullable();
            $table->string('donor_type', 30)->default('parent');
            $table->foreignId('member_id')->nullable()->constrained('pta_members')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('purpose', 200)->nullable();
            $table->foreignId('project_id')->nullable()->constrained('pta_projects')->nullOnDelete();
            $table->date('donation_date');
            $table->string('payment_method', 30)->nullable();
            $table->string('receipt_number', 50)->nullable();
            $table->boolean('acknowledgment_sent')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['school_id', 'donation_date']);
        });

        // RSVP enhancements — add SMS tracking
        Schema::table('pta_meeting_attendance', function (Blueprint $table) {
            $table->timestamp('rsvp_responded_at')->nullable()->after('rsvp_status');
            $table->boolean('reminder_sent')->default(false)->after('rsvp_responded_at');
        });

        // PTA Dues — add bulk generation tracking
        Schema::table('pta_dues', function (Blueprint $table) {
            $table->string('batch_id', 36)->nullable()->after('payment_method');
            $table->boolean('reminder_sent')->default(false)->after('batch_id');
            $table->index('batch_id');
        });

        // Expenses — add receipt upload + approval workflow
        Schema::table('pta_expenses', function (Blueprint $table) {
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('approved')->after('receipt_path');
            $table->text('rejection_reason')->nullable()->after('approval_status');
        });

        // Budget — add notes
        Schema::table('pta_budgets', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pta_donations');

        Schema::table('pta_meeting_attendance', function (Blueprint $table) {
            $table->dropColumn(['rsvp_responded_at', 'reminder_sent']);
        });
        Schema::table('pta_dues', function (Blueprint $table) {
            $table->dropColumn(['batch_id', 'reminder_sent']);
        });
        Schema::table('pta_expenses', function (Blueprint $table) {
            $table->dropColumn(['approval_status', 'rejection_reason']);
        });
        Schema::table('pta_budgets', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
