<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_payment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->decimal('total_amount', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->enum('status', ['active', 'completed', 'cancelled'])->default('active');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['school_id', 'term_id', 'status']);
            $table->index(['student_id', 'term_id']);
        });

        Schema::create('fee_payment_plan_tranches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('fee_payment_plans')->cascadeOnDelete();
            $table->unsignedTinyInteger('tranche_number');
            $table->decimal('amount', 10, 2);
            $table->date('due_date');
            $table->enum('status', ['pending', 'paid', 'overdue', 'waived'])->default('pending');
            $table->foreignId('finance_payment_id')->nullable()->constrained('finance_payments')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['plan_id', 'status']);
            $table->index(['due_date', 'status']); // daily overdue sweep
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_payment_plan_tranches');
        Schema::dropIfExists('fee_payment_plans');
    }
};
