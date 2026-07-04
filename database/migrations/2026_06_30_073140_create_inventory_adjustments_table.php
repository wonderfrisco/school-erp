<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inventory_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools');
            $table->foreignId('inventory_batch_id')->constrained('inventory_batches');
            $table->foreignId('inventory_item_id')->constrained('inventory_items');
            $table->enum('type', ['write_off', 'correction', 'found']); // write_off=reduce, correction=fix error, found=stock found
            $table->integer('quantity_delta'); // negative = deduction, positive = addition
            $table->unsignedInteger('quantity_before');
            $table->unsignedInteger('quantity_after');
            $table->text('reason');
            $table->foreignId('adjusted_by')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_adjustments');
    }
};
