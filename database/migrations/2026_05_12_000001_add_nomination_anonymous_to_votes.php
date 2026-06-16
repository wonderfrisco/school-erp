<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->timestamp('nomination_start_at')->nullable()->after('scheduled_end_at');
            $table->timestamp('nomination_end_at')->nullable()->after('nomination_start_at');
            $table->boolean('is_anonymous')->default(false)->after('nomination_end_at');
        });
    }

    public function down(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->dropColumn(['nomination_start_at', 'nomination_end_at', 'is_anonymous']);
        });
    }
};
