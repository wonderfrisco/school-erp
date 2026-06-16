<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_excuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->date('date');
            $table->text('reason');
            $table->string('document_path')->nullable();       // uploaded file
            $table->string('submitted_by_name');               // guardian/admin name
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // portal user
            $table->enum('status', ['pending','approved','rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index(['school_id','student_id','date']);
            $table->index(['school_id','status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_excuses');
    }
};
