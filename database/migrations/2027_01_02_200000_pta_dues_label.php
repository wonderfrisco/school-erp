<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A name for each bill (e.g. "Form 1 development levy"), so a group can be
 * billed again in a term that already has the ordinary PTA dues. Null = the
 * ordinary "PTA dues".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pta_dues', function (Blueprint $table) {
            $table->string('label', 80)->nullable()->after('term_id');
        });
    }

    public function down(): void
    {
        Schema::table('pta_dues', function (Blueprint $table) {
            $table->dropColumn('label');
        });
    }
};
