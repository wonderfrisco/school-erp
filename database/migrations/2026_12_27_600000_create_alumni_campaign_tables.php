<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alumni module, Phase 6: SMS campaign history (with cost estimate and
 * delivery count) and the SMS opt-out list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('audience', 150);                   // e.g. "All alumni", "Class of 2015"
            $table->text('message');
            $table->unsignedInteger('recipients');
            $table->unsignedTinyInteger('segments');            // SMS parts per message
            $table->decimal('estimated_cost', 10, 2)->nullable();
            $table->unsignedInteger('sent_count')->nullable();  // filled in by the background job
            $table->string('status', 20)->default('queued');   // queued, sent, failed
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'created_at']);
        });

        Schema::create('alumni_sms_opt_outs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('phone', 20);                        // normalised, +233…
            $table->foreignId('alumni_id')->nullable()->constrained('alumni')->nullOnDelete();
            $table->string('source', 20);                       // portal, staff
            $table->timestamps();

            $table->unique(['school_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_sms_opt_outs');
        Schema::dropIfExists('alumni_campaigns');
    }
};
