<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['income', 'expense']);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'type']);
        });

        Schema::create('finance_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('finance_category_id')->constrained('finance_categories');
            $table->foreignId('term_id')->constrained('terms');
            $table->foreignId('academic_year_id')->constrained('academic_years');
            $table->string('receipt_number')->comment('RCP-YYYY-00001 sequential per school');
            $table->string('payer_name');
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['cash', 'cheque', 'mtn_momo', 'vodafone_cash', 'airteltigo_money']);
            $table->date('payment_date');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users');
            $table->string('receipt_path')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'receipt_number']);
            $table->index(['school_id', 'term_id', 'finance_category_id']);
        });

        Schema::create('finance_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('finance_category_id')->constrained('finance_categories');
            $table->foreignId('term_id')->constrained('terms');
            $table->foreignId('academic_year_id')->constrained('academic_years');
            $table->text('description');
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['cash', 'cheque', 'mtn_momo', 'vodafone_cash', 'airteltigo_money']);
            $table->date('expense_date');
            $table->string('attachment')->nullable();
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamps();

            $table->index(['school_id', 'term_id', 'finance_category_id']);
        });

        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_mandatory')->default(true);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'is_mandatory', 'is_active']);
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained('document_types');
            $table->string('file_path');
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('file_size')->nullable()->comment('bytes');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('rejection_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->boolean('can_reupload')->default(false);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'status']);
            $table->index(['school_id', 'document_type_id', 'status']);
        });

        Schema::create('health_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('blood_group', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])->nullable();
            $table->text('known_conditions')->nullable();
            $table->text('allergies')->nullable();
            $table->text('current_medications')->nullable();
            $table->text('disabilities')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'student_id']);
        });

        Schema::create('sick_bay_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('attending_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->date('visit_date');
            $table->text('complaint');
            $table->text('treatment_given')->nullable();
            $table->date('discharge_date')->nullable();
            $table->boolean('referred_to_hospital')->default(false);
            $table->string('hospital_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'visit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sick_bay_visits');
        Schema::dropIfExists('health_records');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('document_types');
        Schema::dropIfExists('finance_expenses');
        Schema::dropIfExists('finance_payments');
        Schema::dropIfExists('finance_categories');
    }
};
