<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bulk SMS is sent in the background as a campaign: one record per broadcast,
 * with each recipient's final (personalised) message stored up front so what
 * was reviewed is exactly what goes out, and progress can be tracked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('audience_label');
            $table->json('audience');
            $table->text('message');
            $table->boolean('personalised')->default(false);
            $table->string('status', 20)->default('queued'); // queued | waiting | sending | completed
            $table->unsignedInteger('recipients_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('credits')->default(0);
            $table->timestamp('send_after')->nullable(); // held until quiet hours end
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'created_at']);
        });

        Schema::create('sms_campaign_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sms_campaign_id')->constrained('sms_campaigns')->cascadeOnDelete();
            $table->string('phone', 20);
            $table->string('name')->nullable();
            $table->text('message');
            $table->unsignedTinyInteger('segments')->default(1);
            $table->string('status', 10)->default('pending'); // pending | sent | failed
            $table->timestamp('sent_at')->nullable();

            $table->index(['sms_campaign_id', 'status']);
        });

        Schema::table('sms_logs', function (Blueprint $table) {
            $table->foreignId('sms_campaign_id')->nullable()->after('school_id')
                  ->constrained('sms_campaigns')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sms_logs', function (Blueprint $table) {
            $table->dropForeign(['sms_campaign_id']);
            $table->dropColumn('sms_campaign_id');
        });
        Schema::dropIfExists('sms_campaign_recipients');
        Schema::dropIfExists('sms_campaigns');
    }
};
