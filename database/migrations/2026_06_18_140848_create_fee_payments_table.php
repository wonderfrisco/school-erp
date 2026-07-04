<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->constrained();
            $table->foreignId('academic_year_id')->constrained();
            $table->string('reference', 40)->unique();
            $table->string('receipt_number', 30)->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 5)->default('GHS');
            $table->string('gateway', 20);
            $table->string('status', 20)->default('pending');
            $table->string('transaction_id')->nullable();
            $table->string('channel', 30)->nullable();
            $table->json('gateway_data')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'term_id', 'status']);
            $table->index('reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_payments');
    }
};
