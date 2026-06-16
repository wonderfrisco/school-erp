<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Before adding the unique constraint, resolve any existing duplicate
        // (school_id, name) pairs by renaming the extras. We keep the oldest
        // record (lowest id) as the canonical one and suffix the duplicates so
        // no data is silently deleted.
        $duplicates = DB::table('academic_years')
            ->select('school_id', 'name', DB::raw('COUNT(*) as cnt'))
            ->groupBy('school_id', 'name')
            ->having('cnt', '>', 1)
            ->get();

        foreach ($duplicates as $dup) {
            $extras = DB::table('academic_years')
                ->where('school_id', $dup->school_id)
                ->where('name', $dup->name)
                ->orderBy('id')
                ->skip(1)   // keep the oldest; rename everything after it
                ->get(['id', 'name']);

            foreach ($extras as $index => $row) {
                $newName = $row->name . ' [duplicate ' . ($index + 2) . ']';
                DB::table('academic_years')
                    ->where('id', $row->id)
                    ->update(['name' => $newName]);
            }
        }

        Schema::table('academic_years', function (Blueprint $table) {
            $table->unique(['school_id', 'name'], 'academic_years_school_name_unique');
        });
    }

    public function down(): void
    {
        Schema::table('academic_years', function (Blueprint $table) {
            $table->dropUnique('academic_years_school_name_unique');
        });
    }
};
