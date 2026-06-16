<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('stream_id')->nullable()->constrained('streams')->nullOnDelete();
            $table->foreignId('house_id')->nullable()->constrained('houses')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();

            // GES Import fields
            $table->string('index_number')->comment('UNIQUE per school');
            $table->string('full_name');
            $table->enum('gender', ['male', 'female']);
            $table->enum('status', ['Day', 'Boarding'])->default('Day');
            $table->string('program')->nullable();
            $table->unsignedTinyInteger('aggregate')->nullable();
            $table->decimal('raw_score', 5, 2)->nullable();
            $table->string('basic_school')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('admission_year', 4)->nullable();
            $table->string('contact', 20)->nullable();

            // Personal Details (from self-admission form)
            $table->string('ghana_card_number')->nullable();
            $table->string('place_of_birth')->nullable();
            $table->string('home_town')->nullable();
            $table->string('nationality')->default('Ghanaian');
            $table->string('religion')->nullable();
            $table->foreignId('ghana_region_id')->nullable()->constrained('ghana_regions')->nullOnDelete();
            $table->foreignId('ghana_district_id')->nullable()->constrained('ghana_districts')->nullOnDelete();
            $table->text('residential_address')->nullable();
            $table->date('admission_date')->nullable();
            $table->string('passport_photo')->nullable();

            // Admin Status Flags
            $table->boolean('is_protocol')->default(false);
            $table->boolean('is_reported')->default(false);
            $table->boolean('is_final')->default(false);
            $table->boolean('is_full')->default(false);

            // Admission Status
            $table->enum('admission_status', [
                'imported', 'form_pending', 'form_completed',
                'documents_uploaded', 'admitted'
            ])->default('imported');

            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'index_number']);
            $table->index(['school_id', 'admission_status']);
            $table->index(['school_id', 'class_id', 'house_id']);
            $table->index(['school_id', 'gender', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
