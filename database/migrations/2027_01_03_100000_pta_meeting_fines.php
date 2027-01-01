<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A PTA due can be a fine for missing a meeting or coming late to it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pta_dues', function (Blueprint $table) {
            $table->foreignId('meeting_id')->nullable()->after('term_id')->constrained('pta_meetings')->nullOnDelete();
            $table->string('fine', 10)->nullable()->after('meeting_id'); // absent | late
        });
    }

    public function down(): void
    {
        Schema::table('pta_dues', function (Blueprint $table) {
            $table->dropConstrainedForeignId('meeting_id');
            $table->dropColumn('fine');
        });
    }
};
