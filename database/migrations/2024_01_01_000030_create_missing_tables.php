<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // class_subjects
        if (!Schema::hasTable('class_subjects')) {
            Schema::create('class_subjects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->enum('subject_type', ['core','elective_mandatory','elective_group'])->default('core');
                $table->string('elective_group', 50)->nullable();
                $table->unsignedTinyInteger('sort_order')->default(0);
                $table->timestamps();
                $table->unique(['class_id','subject_id']);
                $table->index(['class_id','subject_type']);
            });
        }

        // program_id on classes
        if (Schema::hasTable('classes') && !Schema::hasColumn('classes', 'program_id')) {
            Schema::table('classes', function (Blueprint $table) {
                $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete()->after('school_id');
            });
        }

        // student_subjects
        if (!Schema::hasTable('student_subjects')) {
            Schema::create('student_subjects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
                $table->enum('subject_type', ['core','elective_mandatory','elective_group'])->default('core');
                $table->string('elective_group', 50)->nullable();
                $table->timestamps();
                $table->unique(['student_id','subject_id']);
                $table->index(['student_id','class_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_subjects');
        Schema::dropIfExists('class_subjects');
        Schema::table('classes', function (Blueprint $table) {
            if (Schema::hasColumn('classes','program_id')) {
                $table->dropForeign(['program_id']);
                $table->dropColumn('program_id');
            }
        });
    }
};
