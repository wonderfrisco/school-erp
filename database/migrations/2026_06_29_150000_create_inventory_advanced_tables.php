<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('inventory_reorder_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('inventory_vendor_id')->nullable()->constrained('inventory_vendors')->nullOnDelete();
            $table->unsignedInteger('requested_quantity');
            $table->enum('status', ['pending', 'approved', 'rejected', 'received'])->default('pending');
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('received_batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_stock_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->date('audit_date');
            $table->string('scope_category')->nullable();
            $table->foreignId('conducted_by')->constrained('users');
            $table->enum('status', ['in_progress', 'completed', 'cancelled'])->default('in_progress');
            $table->unsignedInteger('total_expected')->default(0);
            $table->unsignedInteger('total_found')->default(0);
            $table->unsignedInteger('total_missing')->default(0);
            $table->unsignedInteger('total_damaged')->default(0);
            $table->timestamp('adjustments_applied_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_stock_audit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('inventory_stock_audits')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->unsignedInteger('expected_quantity');
            $table->unsignedInteger('found_quantity')->nullable();
            $table->enum('condition', ['good', 'damaged', 'missing'])->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['audit_id', 'inventory_item_id']);
        });

        Schema::create('inventory_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->decimal('allocated_amount', 12, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_budgets');
        Schema::dropIfExists('inventory_stock_audit_items');
        Schema::dropIfExists('inventory_stock_audits');
        Schema::dropIfExists('inventory_reorder_requests');
        Schema::dropIfExists('inventory_vendors');
    }
};
