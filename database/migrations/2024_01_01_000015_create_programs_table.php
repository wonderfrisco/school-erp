<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');                          // e.g. General Science
            $table->string('code', 20)->nullable();          // e.g. SCI
            $table->string('description')->nullable();
            $table->enum('level', ['primary','jhs','shs','all'])->default('shs');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['school_id','is_active']);
            $table->unique(['school_id','name']);
        });

        // Add program_id to students (keep old program string for migration safety)
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('program_id')
                  ->nullable()
                  ->after('program')
                  ->constrained('programs')
                  ->nullOnDelete();
        });

        // Add program_id to classes (keep old string too)
        Schema::table('classes', function (Blueprint $table) {
            $table->foreignId('program_id')
                  ->nullable()
                  ->after('program')
                  ->constrained('programs')
                  ->nullOnDelete();
        });

        // Add program_id to subjects
        Schema::table('subjects', function (Blueprint $table) {
            $table->foreignId('program_id')
                  ->nullable()
                  ->after('program')
                  ->constrained('programs')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('subjects', fn($t) => $t->dropForeignIdFor(\App\Models\Program::class));
        Schema::table('classes',  fn($t) => $t->dropForeignIdFor(\App\Models\Program::class));
        Schema::table('students', fn($t) => $t->dropForeignIdFor(\App\Models\Program::class));
        Schema::dropIfExists('programs');
    }
};
