<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('admission_letter_templates', function (Blueprint $table) {
            $table->boolean('show_border')->default(true)->after('closing');
        });
    }

    public function down(): void
    {
        Schema::table('admission_letter_templates', function (Blueprint $table) {
            $table->dropColumn('show_border');
        });
    }
};
