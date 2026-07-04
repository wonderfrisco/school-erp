<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Medication Inventory ──────────────────────────────────
        Schema::create('clinic_medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 200);
            $table->string('category', 50)->default('general');
            $table->string('unit', 30)->default('tablets');
            $table->integer('quantity_in_stock')->default(0);
            $table->integer('reorder_level')->default(10);
            $table->date('expiry_date')->nullable();
            $table->string('batch_number', 100)->nullable();
            $table->string('supplier', 200)->nullable();
            $table->decimal('unit_cost', 8, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['school_id', 'name']);
        });

        // Stock movements (in/out log)
        Schema::create('clinic_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medication_id')->constrained('clinic_medications')->cascadeOnDelete();
            $table->enum('type', ['in', 'out', 'adjustment', 'expired']);
            $table->integer('quantity');
            $table->integer('balance_after');
            $table->foreignId('visit_id')->nullable()->constrained('sick_bay_visits')->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['school_id', 'medication_id', 'created_at']);
        });

        // Visit medications dispensed (links visit to stock)
        Schema::create('visit_medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained('sick_bay_visits')->cascadeOnDelete();
            $table->foreignId('medication_id')->constrained('clinic_medications')->cascadeOnDelete();
            $table->string('dosage', 100);
            $table->string('frequency', 100)->nullable();
            $table->string('duration', 100)->nullable();
            $table->integer('quantity_dispensed')->default(1);
            $table->text('instructions')->nullable();
            $table->timestamps();
        });

        // ── Incident / Accident Reports ──────────────────────────
        Schema::create('health_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained('sick_bay_visits')->nullOnDelete();
            $table->dateTime('incident_datetime');
            $table->string('location', 200);
            $table->enum('severity', ['minor', 'moderate', 'serious', 'critical'])->default('minor');
            $table->enum('incident_type', ['fall', 'sports_injury', 'fight', 'lab_accident', 'playground', 'classroom', 'other'])->default('other');
            $table->text('description');
            $table->text('witnesses')->nullable();
            $table->text('first_aid_given')->nullable();
            $table->text('action_taken')->nullable();
            $table->boolean('parent_notified')->default(false);
            $table->boolean('headmaster_notified')->default(false);
            $table->boolean('referred_to_hospital')->default(false);
            $table->string('hospital_name', 200)->nullable();
            $table->json('photos')->nullable();
            $table->enum('status', ['open', 'investigating', 'resolved', 'closed'])->default('open');
            $table->text('resolution_notes')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users');
            $table->foreignId('resolved_by')->nullable()->constrained('users');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'student_id', 'incident_datetime']);
        });

        // ── Health Screenings ────────────────────────────────────
        Schema::create('health_screenings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 200);
            $table->enum('screening_type', ['vision', 'hearing', 'bmi', 'dental', 'general', 'other'])->default('general');
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('term_id')->nullable()->constrained()->nullOnDelete();
            $table->date('screening_date');
            $table->text('notes')->nullable();
            $table->enum('status', ['planned', 'in_progress', 'completed'])->default('planned');
            $table->foreignId('conducted_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['school_id', 'screening_date']);
        });

        Schema::create('health_screening_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screening_id')->constrained('health_screenings')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->enum('result', ['pass', 'fail', 'referral', 'absent'])->default('pass');
            $table->text('notes')->nullable();
            $table->json('measurements')->nullable();
            $table->boolean('follow_up_needed')->default(false);
            $table->timestamps();
            $table->unique(['screening_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_screening_results');
        Schema::dropIfExists('health_screenings');
        Schema::dropIfExists('health_incidents');
        Schema::dropIfExists('visit_medications');
        Schema::dropIfExists('clinic_stock_movements');
        Schema::dropIfExists('clinic_medications');
    }
};
