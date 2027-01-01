<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What was changed on a PTA meeting after it was scheduled, by whom and when. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pta_meetings', function (Blueprint $table) {
            $table->json('edit_log')->nullable()->after('reminders_sent');
        });
    }

    public function down(): void
    {
        Schema::table('pta_meetings', function (Blueprint $table) {
            $table->dropColumn('edit_log');
        });
    }
};
