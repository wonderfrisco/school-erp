<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->enum('type', ['low_attendance','consecutive_absence','at_risk']);
            $table->unsignedTinyInteger('threshold');          // % or day count that triggered alert
            $table->unsignedSmallInteger('current_value');     // current % or consecutive days
            $table->unsignedSmallInteger('total_days');
            $table->unsignedSmallInteger('present_days');
            $table->unsignedTinyInteger('escalation_level')->default(0); // 0=none,1=teacher,2=hod,3=head
            $table->timestamp('last_escalated_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id','term_id','type']);
            $table->index(['student_id','term_id']);
            // One open alert per student per type per term (re-use and update rather than duplicate)
            $table->unique(['student_id','term_id','type'], 'unique_alert_per_student_term_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_alerts');
    }
};
