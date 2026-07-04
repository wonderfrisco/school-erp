<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exeat_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('requested_via', ['student_portal', 'parent_portal', 'admin'])->default('admin');

            $table->text('reason');
            $table->enum('category', ['medical', 'family', 'religious', 'personal', 'school_event'])->default('personal');
            $table->enum('urgency', ['normal', 'urgent', 'emergency'])->default('normal');

            $table->string('destination', 300);
            $table->string('guardian_contact', 20);
            $table->string('guardian_name', 200)->nullable();

            $table->date('depart_date');
            $table->time('depart_time')->nullable();
            $table->date('return_date');
            $table->time('return_time')->nullable();
            $table->timestamp('actual_depart_at')->nullable();
            $table->timestamp('actual_return_at')->nullable();

            $table->enum('status', ['pending', 'approved', 'denied', 'out', 'returned', 'overdue', 'missing'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approver_notes')->nullable();

            $table->enum('risk_flag', ['none', 'frequent', 'habitual_late'])->default('none');
            $table->timestamp('escalated_at')->nullable();
            $table->string('qr_code', 64)->nullable()->unique();

            $table->enum('guardian_sms_status', ['pending', 'sent', 'delivered', 'failed'])->default('pending');
            $table->boolean('guardian_email_opened')->default(false);

            $table->foreignId('recurring_parent_id')->nullable();

            $table->timestamps();

            $table->index(['school_id', 'status', 'depart_date']);
            $table->index(['student_id', 'status']);
            $table->index(['status', 'return_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exeat_requests');
    }
};
