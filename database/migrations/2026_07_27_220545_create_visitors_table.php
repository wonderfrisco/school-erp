<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();

            $table->string('visitor_name', 200);
            $table->string('phone', 20);
            $table->string('id_number', 50)->nullable();
            $table->string('photo')->nullable();
            $table->text('purpose');

            $table->foreignId('host_staff_id')->nullable()->constrained('staff')->nullOnDelete();

            $table->string('badge_code', 20)->unique();
            $table->enum('status', ['checked_in', 'checked_out'])->default('checked_in');

            $table->timestamp('checked_in_at');
            $table->timestamp('checked_out_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'checked_in_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};
