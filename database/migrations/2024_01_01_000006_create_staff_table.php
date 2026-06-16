<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('staff_number')->nullable();
            $table->string('full_name');
            $table->string('photo')->nullable();
            $table->enum('gender', ['male', 'female', 'other']);
            $table->date('date_of_birth')->nullable();
            $table->string('phone_number');
            $table->string('email')->nullable();
            $table->string('department')->nullable();
            $table->enum('employment_type', ['teaching', 'non-teaching'])->default('teaching');
            $table->string('specialization')->nullable();
            $table->string('emergency_contact_phone')->nullable();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete()
                  ->comment('Assigned class for class_teacher role');
            $table->foreignId('house_id')->nullable()->constrained('houses')->nullOnDelete()
                  ->comment('Assigned house for house_master/mistress');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->date('joining_date')->nullable();
            $table->text('address')->nullable();
            $table->string('ghana_card_number')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'status', 'employment_type']);
            $table->index(['school_id', 'user_id']);
        });

        // Staff-Subject assignments
        Schema::create('staff_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['staff_id', 'subject_id', 'class_id', 'academic_year_id'], 'staff_subj_class_year_unique');
            $table->index(['school_id', 'staff_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_subjects');
        Schema::dropIfExists('staff');
    }
};
