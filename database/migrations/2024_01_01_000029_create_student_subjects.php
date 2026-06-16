<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('student_subjects')) {
            Schema::create('student_subjects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
                $table->enum('subject_type', ['core', 'elective_mandatory', 'elective_group'])->default('core');
                $table->string('elective_group', 50)->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'subject_id']);
                $table->index(['student_id', 'class_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_subjects');
    }
};
