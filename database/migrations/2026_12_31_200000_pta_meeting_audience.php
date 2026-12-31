<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PTA meetings can invite chosen groups of parents (a form, day or boarding
 * students, houses, classes, programmes, officers, named parents) instead of
 * every member, and the default quorum is now 50%.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pta_meetings', function (Blueprint $table) {
            // null = every active member
            $table->json('audience')->nullable()->after('type');
        });
        Schema::table('pta_meeting_attendance', function (Blueprint $table) {
            // null = invited; walk_in = not invited but came; added = added by hand
            $table->string('source', 12)->nullable()->after('member_id');
        });
        Schema::table('pta_meetings', function (Blueprint $table) {
            $table->integer('quorum_percentage')->default(50)->change();
        });

        // Upcoming meetings still on the old 30% default move to the new one.
        DB::table('pta_meetings')->whereIn('status', ['scheduled', 'ongoing'])->where('quorum_percentage', 30)
            ->update(['quorum_percentage' => 50]);
    }

    public function down(): void
    {
        Schema::table('pta_meetings', function (Blueprint $table) {
            $table->integer('quorum_percentage')->default(30)->change();
            $table->dropColumn('audience');
        });
        Schema::table('pta_meeting_attendance', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
