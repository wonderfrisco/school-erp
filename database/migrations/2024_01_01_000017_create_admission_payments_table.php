<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('reference')->unique();          // Paystack reference
            $table->string('transaction_id')->nullable();   // Paystack transaction ID
            $table->decimal('amount', 10, 2);               // Amount in GHS
            $table->string('currency', 5)->default('GHS');
            $table->string('channel')->nullable();          // card, mobile_money, bank
            $table->string('status')->default('pending');   // pending, success, failed
            $table->json('paystack_data')->nullable();      // Full webhook payload
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index('reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_payments');
    }
};
