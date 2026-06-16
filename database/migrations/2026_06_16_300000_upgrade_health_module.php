<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Fix & extend sick_bay_visits
        Schema::table('sick_bay_visits', function (Blueprint $table) {
            $table->time('visit_time')->nullable()->after('visit_date');
            $table->enum('visit_type', ['illness','injury','mental_health','routine','other'])
                  ->default('illness')->after('visit_time');
            $table->text('diagnosis')->nullable()->after('complaint');
            $table->text('medication')->nullable()->after('diagnosis');
            $table->boolean('admitted_to_sick_bay')->default(false)->after('medication');
            $table->text('discharge_notes')->nullable()->after('discharge_date');
            $table->enum('discharge_outcome', ['recovered','referred','collected_by_parent','other'])
                  ->nullable()->after('discharge_notes');
            $table->string('attended_by_name', 200)->nullable()->after('hospital_name');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
        });

        // Extend health_records
        Schema::table('health_records', function (Blueprint $table) {
            $table->decimal('height_cm', 5, 1)->nullable();
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->text('vision_notes')->nullable();
            $table->text('hearing_notes')->nullable();
            $table->text('emergency_notes')->nullable();
            $table->string('family_doctor_name', 200)->nullable();
            $table->string('family_doctor_phone', 50)->nullable();
            $table->date('last_physical_exam')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        });

        // Vaccination records
        Schema::create('vaccination_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('vaccine_name', 200);
            $table->date('date_given');
            $table->date('next_due_date')->nullable();
            $table->string('given_by', 200)->nullable();
            $table->string('batch_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'student_id']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('vaccination_records');
        Schema::table('health_records', function (Blueprint $table) {
            $table->dropForeign(['updated_by']);
            $table->dropColumn(['height_cm','weight_kg','vision_notes','hearing_notes',
                'emergency_notes','family_doctor_name','family_doctor_phone',
                'last_physical_exam','updated_by']);
        });
        Schema::table('sick_bay_visits', function (Blueprint $table) {
            $table->dropForeign(['recorded_by']);
            $table->dropColumn(['visit_time','visit_type','diagnosis','medication',
                'admitted_to_sick_bay','discharge_notes','discharge_outcome',
                'attended_by_name','recorded_by']);
        });
    }
};
