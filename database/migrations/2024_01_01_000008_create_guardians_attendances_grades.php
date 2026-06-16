<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('phone_number');
            $table->string('email')->nullable();
            $table->string('occupation')->nullable();
            $table->enum('relationship', [
                'father', 'mother', 'uncle', 'aunt', 'grandfather',
                'grandmother', 'brother', 'sister', 'guardian', 'other'
            ]);
            $table->string('home_town')->nullable();
            $table->text('address')->nullable();
            $table->enum('priority', ['primary', 'secondary'])->default('primary')
                  ->comment('Parent 1 = primary, Parent 2 = secondary');
            $table->timestamps();

            $table->index(['school_id', 'student_id']);
            $table->unique(['student_id', 'relationship', 'priority']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('students')->cascadeOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff')->cascadeOnDelete();
            $table->enum('attendee_type', ['student', 'staff'])->default('student');
            $table->date('date');
            $table->enum('status', ['present', 'absent', 'late', 'excused'])->default('present');
            $table->text('notes')->nullable();
            $table->foreignId('marked_by')->constrained('users');
            $table->timestamps();

            $table->index(['school_id', 'date', 'attendee_type']);
            $table->index(['school_id', 'student_id', 'term_id']);
            $table->index(['school_id', 'staff_id', 'term_id']);
            $table->unique(['student_id', 'date'], 'unique_student_attendance');
            $table->unique(['staff_id', 'date'], 'unique_staff_attendance');
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('entered_by')->constrained('users');
            $table->decimal('class_score', 5, 2)->default(0)->comment('Out of 30');
            $table->decimal('exam_score', 5, 2)->default(0)->comment('Out of 70');
            $table->decimal('total_score', 5, 2)->storedAs('class_score + exam_score');
            $table->string('grade', 2)->nullable()->comment('A1-F9');
            $table->string('remark', 20)->nullable();
            $table->unsignedInteger('position')->nullable();
            $table->text('subject_remark')->nullable()->comment('Subject teacher remark');
            $table->boolean('is_locked')->default(false);
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->text('unlock_justification')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'subject_id', 'term_id', 'academic_year_id'], 'grades_student_subj_term_year_unique');
            $table->index(['school_id', 'class_id', 'term_id', 'subject_id']);
        });

        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->text('class_teacher_remark')->nullable();
            $table->text('headmaster_remark')->nullable();
            $table->foreignId('class_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('headmaster_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('file_path')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'term_id', 'academic_year_id']);
            $table->index(['school_id', 'class_id', 'term_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_cards');
        Schema::dropIfExists('grades');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('guardians');
    }
};
