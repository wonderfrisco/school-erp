<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sick_bay_visits', function (Blueprint $table) {
            $table->date('follow_up_date')->nullable()->after('discharge_outcome');
            $table->json('attachments')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('sick_bay_visits', function (Blueprint $table) {
            $table->dropColumn(['follow_up_date', 'attachments']);
        });
    }
};
