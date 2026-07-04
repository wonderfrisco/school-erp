<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Add new columns to the existing letters table ──────────────────────
        Schema::table('letters', function (Blueprint $table) {
            $table->enum('letter_category', [
                'complaint', 'inquiry', 'request', 'notification',
                'disciplinary', 'financial', 'academic', 'administrative', 'other',
            ])->default('other')->after('letter_type');

            $table->boolean('confidential')->default(false)->after('letter_category');
            $table->unsignedBigInteger('duplicate_of_id')->nullable()->after('confidential');
            $table->foreign('duplicate_of_id')->references('id')->on('letters')->nullOnDelete();

            // SLA
            $table->timestamp('sla_deadline')->nullable()->after('received_date');
            $table->boolean('sla_breached')->default(false)->after('sla_deadline');
            $table->timestamp('escalated_at')->nullable()->after('sla_breached');
            $table->unsignedTinyInteger('escalation_count')->default(0)->after('escalated_at');

            // Outbound composed reply
            $table->longText('body_html')->nullable()->after('response_note');
            $table->string('reply_pdf_path')->nullable()->after('body_html');

            $table->index(['school_id', 'sla_breached', 'sla_deadline']);
        });

        // ── Letter comments (internal thread) ─────────────────────────────────
        Schema::create('letter_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('letter_id')->constrained('letters')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->json('mentions')->nullable(); // array of user_ids mentioned
            $table->timestamps();
            $table->index(['school_id', 'letter_id']);
        });

        // ── Letter activity / timeline log ─────────────────────────────────────
        Schema::create('letter_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('letter_id')->constrained('letters')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 80); // e.g. created, status_changed, comment_added, escalated, notified, attachment_added
            $table->json('payload')->nullable(); // old/new values, extra context
            $table->timestamps();
            $table->index(['school_id', 'letter_id', 'created_at']);
        });

        // ── Versioned response history ─────────────────────────────────────────
        Schema::create('letter_response_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('letter_id')->constrained('letters')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('response_note');
            $table->string('status', 30);
            $table->timestamps();
            $table->index(['school_id', 'letter_id']);
        });

        // ── Response templates ─────────────────────────────────────────────────
        Schema::create('letter_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->string('letter_category', 30)->nullable(); // null = all categories
            $table->string('letter_type', 20)->nullable();     // null = all types
            $table->text('body');  // plain text with {{placeholders}}
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->index(['school_id', 'letter_category', 'is_active']);
        });

        // ── Watchers (co-assignees / followers) ───────────────────────────────
        Schema::create('letter_watchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('letter_id')->constrained('letters')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['letter_id', 'user_id']);
        });

        // ── Auto-routing rules (per school) ───────────────────────────────────
        Schema::create('letter_routing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->string('sender_type', 30)->nullable();   // null = any
            $table->string('letter_type', 20)->nullable();
            $table->string('letter_category', 30)->nullable();
            $table->string('priority', 20)->nullable();
            $table->string('keyword')->nullable();           // matches subject/description
            $table->foreignId('assign_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('set_priority', 20)->nullable();  // override priority
            $table->string('set_category', 30)->nullable();  // override category
            $table->unsignedSmallInteger('sort_order')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_routing_rules');
        Schema::dropIfExists('letter_watchers');
        Schema::dropIfExists('letter_templates');
        Schema::dropIfExists('letter_response_history');
        Schema::dropIfExists('letter_logs');
        Schema::dropIfExists('letter_comments');

        Schema::table('letters', function (Blueprint $table) {
            $table->dropForeign(['duplicate_of_id']);
            $table->dropIndex(['school_id', 'sla_breached', 'sla_deadline']);
            $table->dropColumn([
                'letter_category', 'confidential', 'duplicate_of_id',
                'sla_deadline', 'sla_breached', 'escalated_at', 'escalation_count',
                'body_html', 'reply_pdf_path',
            ]);
        });
    }
};
