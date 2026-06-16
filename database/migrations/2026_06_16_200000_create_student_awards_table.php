<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('student_awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->enum('category', ['academic', 'sports', 'cultural', 'merit', 'other'])->default('academic');
            $table->enum('level', ['school', 'district', 'regional', 'national', 'international'])->default('school');
            $table->text('description')->nullable();
            $table->string('awarded_by', 200)->nullable();
            $table->date('awarded_at');
            $table->string('academic_year', 9)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->index(['school_id', 'student_id']);
            $table->index(['school_id', 'awarded_at']);
            $table->index(['school_id', 'category']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('student_awards');
    }
};
