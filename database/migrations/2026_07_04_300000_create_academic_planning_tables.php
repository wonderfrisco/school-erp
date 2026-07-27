<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schemes_of_work', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('scheme_of_work_weeks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('schemes_of_work')->cascadeOnDelete();
            $table->unsignedTinyInteger('week_number');
            $table->string('topic', 300);
            $table->text('subtopics')->nullable();
            $table->text('learning_objectives')->nullable();
            $table->text('resources')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['scheme_id', 'week_number']);
        });

        Schema::create('lesson_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users');
            $table->foreignId('scheme_week_id')->nullable()->constrained('scheme_of_work_weeks')->nullOnDelete();
            $table->unsignedTinyInteger('week_number');
            $table->date('week_start_date');
            $table->string('title', 300);
            $table->string('topic', 300);
            $table->text('objectives')->nullable();
            $table->text('introduction')->nullable();
            $table->text('development')->nullable();
            $table->text('conclusion')->nullable();
            $table->text('assessment_methods')->nullable();
            $table->text('resources_materials')->nullable();
            $table->text('remarks')->nullable();
            $table->enum('status', ['draft', 'submitted', 'approved', 'returned'])->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_plans');
        Schema::dropIfExists('scheme_of_work_weeks');
        Schema::dropIfExists('schemes_of_work');
    }
};
