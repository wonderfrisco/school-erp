<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Online PTA dues payments from the parent portal. One payment can cover
 * several terms' dues; once the gateway confirms it, the amount is put on
 * the member's dues, oldest first (pta_dues.paid_amount).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pta_due_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('pta_members')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();   // who paid
            $table->string('reference', 60)->unique();
            $table->decimal('amount', 10, 2);
            $table->decimal('applied_amount', 10, 2)->default(0);                       // put on dues when confirmed
            $table->string('gateway', 20)->default('paystack');
            $table->string('status', 12)->default('pending');                           // pending, success, failed
            $table->string('transaction_id', 100)->nullable();
            $table->string('channel', 30)->nullable();
            $table->json('gateway_data')->nullable();
            $table->string('receipt_number', 40)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pta_due_payments');
    }
};
