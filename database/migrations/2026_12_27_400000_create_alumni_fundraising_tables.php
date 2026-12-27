<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alumni module, Phase 4: fundraising projects and donations.
 * Online donations go to the association's Paystack subaccount, like dues.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('summary', 300)->nullable();
            $table->text('description')->nullable();
            $table->decimal('target_amount', 12, 2);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('status', 20)->default('draft');   // draft, active, closed, completed
            $table->boolean('show_donor_wall')->default(true);
            $table->boolean('show_amounts')->default(false);   // amounts on the donor wall
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'status']);
        });

        Schema::create('alumni_donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alumni_project_id')->constrained('alumni_projects')->cascadeOnDelete();
            $table->foreignId('alumni_id')->nullable()->constrained('alumni')->nullOnDelete();
            $table->string('donor_name', 150)->nullable();     // for donors who are not alumni on record
            $table->string('donor_phone', 20)->nullable();
            $table->decimal('amount', 12, 2);
            $table->boolean('is_anonymous')->default(false);
            $table->string('message', 255)->nullable();
            $table->string('reference', 40)->nullable()->unique();
            $table->string('receipt_number', 40)->nullable();
            $table->string('method', 20);                      // online, cash, bank, momo, cheque
            $table->string('gateway', 20)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('transaction_id')->nullable();
            $table->string('channel', 30)->nullable();
            $table->json('gateway_data')->nullable();
            $table->string('note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['alumni_project_id', 'status']);
            $table->index(['alumni_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_donations');
        Schema::dropIfExists('alumni_projects');
    }
};
