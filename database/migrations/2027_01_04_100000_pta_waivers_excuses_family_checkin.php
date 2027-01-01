<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Waived fines keep a record (amount waived, who, why); parents can be
 * excused from a meeting's fines; and a check-in notes which family member
 * came (e.g. the mother, when the father is the PTA member).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pta_dues', function (Blueprint $table) {
            $table->decimal('waived_amount', 10, 2)->nullable()->after('paid_amount');
            $table->timestamp('waived_at')->nullable()->after('waived_amount');
            $table->foreignId('waived_by')->nullable()->after('waived_at')->constrained('users')->nullOnDelete();
            $table->string('waive_reason', 150)->nullable()->after('waived_by');
        });
        Schema::table('pta_meeting_attendance', function (Blueprint $table) {
            $table->string('checked_in_name', 120)->nullable()->after('checked_in_by');
            $table->string('excused_reason', 150)->nullable()->after('checked_in_name');
            $table->timestamp('excused_at')->nullable()->after('excused_reason');
            $table->foreignId('excused_by')->nullable()->after('excused_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pta_dues', function (Blueprint $table) {
            $table->dropConstrainedForeignId('waived_by');
            $table->dropColumn(['waived_amount', 'waived_at', 'waive_reason']);
        });
        Schema::table('pta_meeting_attendance', function (Blueprint $table) {
            $table->dropConstrainedForeignId('excused_by');
            $table->dropColumn(['checked_in_name', 'excused_reason', 'excused_at']);
        });
    }
};
