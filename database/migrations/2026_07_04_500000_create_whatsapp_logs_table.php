<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('recipient_phone', 20);
            $table->string('type', 20)->default('text'); // text | template
            $table->string('template_name', 100)->nullable();
            $table->text('message')->nullable();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('context', 60)->nullable(); // birthday | fee_reminder | bulk | etc.
            $table->enum('status', ['sent', 'failed'])->default('sent');
            $table->string('wa_message_id', 100)->nullable(); // returned by Meta
            $table->text('api_response')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_logs');
    }
};
