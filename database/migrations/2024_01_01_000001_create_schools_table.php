<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('emis_code')->nullable()->unique();
            $table->string('logo')->nullable();
            $table->string('motto')->nullable();
            $table->string('headmaster_name')->nullable();
            $table->string('headmaster_signature')->nullable();
            $table->string('ges_region')->nullable();
            $table->string('ges_district')->nullable();
            $table->string('ges_circuit')->nullable();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable()->unique();
            $table->string('website')->nullable();
            $table->string('primary_color', 7)->default('#1e40af');
            $table->text('custom_css')->nullable();
            $table->enum('sms_gateway', ['arkesel', 'hubtel', 'mnotify'])->default('arkesel');
            $table->string('sms_api_key')->nullable();
            $table->string('sms_sender_id')->nullable();
            $table->enum('house_assignment_mode', ['automatic', 'manual'])->default('automatic');
            $table->enum('housing_mode', ['single_sex', 'mixed'])->default('single_sex');
            $table->decimal('library_fine_rate', 8, 2)->default(1.00)->comment('GHS per day');
            $table->unsignedInteger('library_max_borrow_days')->default(14);
            $table->unsignedInteger('inventory_expiry_alert_days_1')->default(7);
            $table->unsignedInteger('inventory_expiry_alert_days_2')->default(30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active']);
            $table->index(['slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
