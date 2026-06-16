<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (!Schema::hasColumn('events', 'end_date'))
                $table->date('end_date')->nullable()->after('event_date');
            if (!Schema::hasColumn('events', 'venue'))
                $table->string('venue')->nullable()->after('event_time');
            if (!Schema::hasColumn('events', 'color'))
                $table->string('color', 20)->default('emerald')->after('venue');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            foreach (['end_date','venue','color'] as $col)
                if (Schema::hasColumn('events', $col)) $table->dropColumn($col);
        });
    }
};
