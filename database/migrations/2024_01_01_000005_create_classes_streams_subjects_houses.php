<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name')->comment('e.g. SHS 1, JHS 3, Primary 6');
            $table->enum('level', ['primary', 'jhs', 'shs'])->default('shs');
            $table->unsignedTinyInteger('level_number')->comment('1, 2, or 3');
            $table->string('program')->nullable()->comment('Science, Business, Arts, etc.');
            $table->unsignedInteger('capacity')->default(45);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'is_active']);
        });

        Schema::create('streams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->string('name')->comment('e.g. Science A, Business B');
            $table->unsignedInteger('capacity')->default(45);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'class_id']);
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 20)->nullable();
            $table->enum('type', ['core', 'elective'])->default('core');
            $table->string('program')->nullable()->comment('e.g. Science, Business or null for all');
            $table->enum('level', ['primary', 'jhs', 'shs', 'all'])->default('all');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'type', 'is_active']);
        });

        Schema::create('houses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('color_id')->nullable()->constrained('colors')->nullOnDelete();
            $table->string('name');
            $table->enum('gender', ['male', 'female', 'mixed'])->default('mixed');
            $table->unsignedSmallInteger('house_number')->nullable();
            $table->unsignedInteger('capacity')->default(100);
            $table->unsignedInteger('current_count')->default(0);
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->index(['school_id', 'gender', 'is_closed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('houses');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('streams');
        Schema::dropIfExists('classes');
    }
};
