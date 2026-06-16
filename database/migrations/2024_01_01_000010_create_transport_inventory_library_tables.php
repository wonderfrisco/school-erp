<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('route_name');
            $table->json('stops')->nullable()->comment('Array of stop names');
            $table->string('assigned_driver_name')->nullable();
            $table->string('vehicle_registration_number')->nullable();
            $table->unsignedInteger('vehicle_capacity')->default(50);
            $table->string('contact_phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'is_active']);
        });

        Schema::create('transport_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('transport_route_id')->constrained('transport_routes')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years');
            $table->string('pickup_stop')->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('allocated_date');
            $table->timestamps();

            $table->unique(['student_id', 'academic_year_id'], 'unique_student_route_year');
            $table->index(['school_id', 'transport_route_id']);
        });

        Schema::create('inventory_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['perishable', 'non_perishable'])->default('non_perishable');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'type']);
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('inventory_category_id')->constrained('inventory_categories');
            $table->string('name');
            $table->string('unit_of_measurement', 50)->comment('e.g. kg, litres, pieces');
            $table->unsignedInteger('reorder_level')->default(10);
            $table->text('description')->nullable();
            $table->boolean('is_perishable')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'inventory_category_id']);
        });

        Schema::create('inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->string('batch_number');
            $table->string('supplier_name')->nullable();
            $table->string('supplier_contact')->nullable();
            $table->unsignedInteger('quantity_received');
            $table->unsignedInteger('quantity_remaining');
            $table->decimal('unit_cost', 10, 2)->default(0);
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->date('received_date');
            $table->date('expiry_date')->nullable();
            $table->foreignId('received_by')->constrained('users');
            $table->text('notes')->nullable();
            $table->boolean('is_expired')->default(false);
            $table->timestamp('expiry_alerted_at')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'batch_number']);
            $table->index(['school_id', 'inventory_item_id', 'expiry_date']);
        });

        Schema::create('inventory_issuances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items');
            $table->foreignId('inventory_batch_id')->constrained('inventory_batches');
            $table->unsignedInteger('quantity_issued');
            $table->string('recipient_name');
            $table->enum('recipient_type', ['staff', 'department', 'student']);
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->string('purpose')->nullable();
            $table->foreignId('issued_by')->constrained('users');
            $table->date('issued_date');
            $table->timestamps();

            $table->index(['school_id', 'inventory_item_id', 'issued_date'], 'inv_issuances_school_item_date_idx');
        });

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('isbn', 20)->nullable();
            $table->string('title');
            $table->string('author');
            $table->string('category')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('shelf_location')->nullable();
            $table->string('publisher')->nullable();
            $table->year('year_published')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'is_active']);
            $table->index(['school_id', 'isbn']);
        });

        Schema::create('book_borrowings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->enum('borrower_type', ['student', 'staff'])->default('student');
            $table->date('borrowed_date');
            $table->date('due_date');
            $table->date('returned_date')->nullable();
            $table->decimal('fine_amount', 8, 2)->default(0);
            $table->boolean('fine_paid')->default(false);
            $table->timestamp('overdue_sms_sent_at')->nullable();
            $table->foreignId('issued_by')->constrained('users');
            $table->foreignId('returned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'returned_date']);
            $table->index(['school_id', 'due_date', 'returned_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_borrowings');
        Schema::dropIfExists('books');
        Schema::dropIfExists('inventory_issuances');
        Schema::dropIfExists('inventory_batches');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('inventory_categories');
        Schema::dropIfExists('transport_allocations');
        Schema::dropIfExists('transport_routes');
    }
};
