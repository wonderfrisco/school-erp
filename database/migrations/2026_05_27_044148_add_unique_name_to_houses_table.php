<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rename any duplicate (school_id, name) pairs before adding the constraint.
        // Keeps the oldest record (lowest id) and suffixes extras so no data is lost.
        $duplicates = DB::table('houses')
            ->select('school_id', 'name', DB::raw('COUNT(*) as cnt'))
            ->groupBy('school_id', 'name')
            ->having('cnt', '>', 1)
            ->get();

        foreach ($duplicates as $dup) {
            $extras = DB::table('houses')
                ->where('school_id', $dup->school_id)
                ->where('name', $dup->name)
                ->orderBy('id')
                ->skip(1)
                ->get(['id', 'name']);

            foreach ($extras as $index => $row) {
                DB::table('houses')
                    ->where('id', $row->id)
                    ->update(['name' => $row->name . ' [duplicate ' . ($index + 2) . ']']);
            }
        }

        Schema::table('houses', function (Blueprint $table) {
            $table->unique(['school_id', 'name'], 'houses_school_name_unique');
        });
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropUnique('houses_school_name_unique');
        });
    }
};
