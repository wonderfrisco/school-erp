<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A house can have several house masters. The link is staff.house_id (one
 * house per staff member), which already drives the house master dashboard
 * and access, so houses.house_master_id is retired.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('houses', 'house_master_id')) {
            return;
        }

        DB::table('houses')->whereNotNull('house_master_id')->orderBy('id')
            ->each(fn ($h) => DB::table('staff')->where('id', $h->house_master_id)
                ->whereNull('house_id')->update(['house_id' => $h->id]));

        Schema::table('houses', function (Blueprint $table) {
            $table->dropForeign(['house_master_id']);
            $table->dropColumn('house_master_id');
        });
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->foreignId('house_master_id')->nullable()->after('is_closed')
                  ->constrained('staff')->nullOnDelete();
        });

        DB::table('staff')->whereNotNull('house_id')->orderBy('id')
            ->each(fn ($s) => DB::table('houses')->where('id', $s->house_id)
                ->whereNull('house_master_id')->update(['house_master_id' => $s->id]));
    }
};
