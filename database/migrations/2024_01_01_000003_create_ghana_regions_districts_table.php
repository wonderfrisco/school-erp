<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ghana_regions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 10)->unique();
            $table->timestamps();
        });

        Schema::create('ghana_districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ghana_region_id')->constrained('ghana_regions')->cascadeOnDelete();
            $table->string('name');
            $table->string('capital')->nullable();
            $table->timestamps();

            $table->index(['ghana_region_id']);
            $table->unique(['ghana_region_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ghana_districts');
        Schema::dropIfExists('ghana_regions');
    }
};
