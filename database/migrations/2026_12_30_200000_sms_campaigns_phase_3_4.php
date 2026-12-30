<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bulk SMS, phases 3 and 4: delivery reports, approval, scheduling, resends,
 * channels, a do-not-text list and saved audiences.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sms_campaigns', function (Blueprint $table) {
            $table->foreignId('parent_campaign_id')->nullable()->after('created_by')
                  ->constrained('sms_campaigns')->nullOnDelete();
            $table->string('channel', 20)->default('sms')->after('personalised'); // sms | whatsapp_sms
            $table->unsignedInteger('delivered_count')->default(0)->after('failed_count');
            $table->unsignedInteger('undelivered_count')->default(0)->after('delivered_count');
            $table->unsignedInteger('whatsapp_count')->default(0)->after('undelivered_count');
            $table->timestamp('scheduled_for')->nullable()->after('send_after');
            $table->foreignId('approved_by')->nullable()->after('scheduled_for')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->foreignId('cancelled_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
            $table->string('review_note')->nullable()->after('cancelled_at');
        });

        Schema::table('sms_campaign_recipients', function (Blueprint $table) {
            $table->string('channel', 10)->default('sms')->after('status'); // sms | whatsapp
            $table->string('provider_id', 64)->nullable()->after('channel');
            $table->string('delivery_status', 20)->nullable()->after('provider_id'); // provider's word, e.g. DELIVERED
            $table->timestamp('delivered_at')->nullable()->after('sent_at');

            $table->index('provider_id');
        });

        Schema::create('sms_opt_outs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('phone', 20);
            $table->string('name')->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'phone']);
        });

        Schema::create('sms_saved_audiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name', 100);
            $table->json('audience');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_saved_audiences');
        Schema::dropIfExists('sms_opt_outs');

        Schema::table('sms_campaign_recipients', function (Blueprint $table) {
            $table->dropIndex(['provider_id']);
            $table->dropColumn(['channel', 'provider_id', 'delivery_status', 'delivered_at']);
        });

        Schema::table('sms_campaigns', function (Blueprint $table) {
            $table->dropForeign(['parent_campaign_id']);
            $table->dropForeign(['approved_by']);
            $table->dropForeign(['cancelled_by']);
            $table->dropColumn([
                'parent_campaign_id', 'channel', 'delivered_count', 'undelivered_count', 'whatsapp_count',
                'scheduled_for', 'approved_by', 'approved_at', 'cancelled_by', 'cancelled_at', 'review_note',
            ]);
        });
    }
};
