<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PTA meeting check-in: personal invitation tokens (QR, RSVP links, self
 * check-in), how and by whom each parent was checked in, a venue token for
 * the self check-in poster, and scheduled reminders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pta_meeting_attendance', function (Blueprint $table) {
            $table->string('token', 16)->nullable()->unique()->after('member_id');
            $table->string('check_in_method', 10)->nullable()->after('checked_in_at'); // staff | qr | self | bulk
            $table->foreignId('checked_in_by')->nullable()->after('check_in_method')->constrained('users')->nullOnDelete();
        });

        Schema::table('pta_meetings', function (Blueprint $table) {
            $table->string('checkin_token', 32)->nullable()->unique()->after('quorum_percentage');
            $table->boolean('auto_reminders')->default(false)->after('checkin_token');
            $table->json('reminders_sent')->nullable()->after('auto_reminders'); // ["7d","2d","day"]
        });

        // Personal codes for meetings that haven't happened yet, so invitations work straight away.
        $upcoming = \Illuminate\Support\Facades\DB::table('pta_meetings')->whereIn('status', ['scheduled', 'ongoing'])->pluck('id');
        foreach ($upcoming as $id) {
            \App\Models\PtaMeetingAttendance::ensureTokens($id);
        }
    }

    public function down(): void
    {
        Schema::table('pta_meeting_attendance', function (Blueprint $table) {
            $table->dropConstrainedForeignId('checked_in_by');
            $table->dropUnique(['token']);
            $table->dropColumn(['token', 'check_in_method']);
        });
        Schema::table('pta_meetings', function (Blueprint $table) {
            $table->dropUnique(['checkin_token']);
            $table->dropColumn(['checkin_token', 'auto_reminders', 'reminders_sent']);
        });
    }
};
