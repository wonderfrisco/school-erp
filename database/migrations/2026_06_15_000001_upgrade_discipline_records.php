<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('discipline_records', function (Blueprint $table) {
            $table->enum('status', ['open','under_review','action_taken','closed'])
                  ->default('open')->after('severity');
            $table->string('location', 200)->nullable()->after('incident_date');
            $table->time('time_of_incident')->nullable()->after('location');
            $table->enum('sanction_type', ['none','verbal_warning','written_warning','detention','suspension','community_service','counselling','expulsion'])
                  ->default('none')->after('sanctions');
            $table->date('sanction_start_date')->nullable()->after('sanction_type');
            $table->date('sanction_end_date')->nullable()->after('sanction_start_date');
            $table->boolean('sanction_completed')->default(false)->after('sanction_end_date');
            $table->unsignedTinyInteger('notification_attempts')->default(0)->after('parent_notification_date');
            $table->timestamp('resolved_at')->nullable()->after('notification_attempts');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void {
        Schema::table('discipline_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resolved_by');
            $table->dropColumn([
                'status','location','time_of_incident',
                'sanction_type','sanction_start_date','sanction_end_date',
                'sanction_completed','notification_attempts','resolved_at',
            ]);
        });
    }
};
