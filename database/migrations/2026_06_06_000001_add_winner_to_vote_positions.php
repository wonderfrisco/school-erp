<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('vote_positions', function (Blueprint $table) {
            $table->foreignId('winner_candidate_id')->nullable()->after('is_tie_rerun')
                  ->constrained('vote_candidates')->nullOnDelete();
            $table->timestamp('declared_at')->nullable()->after('winner_candidate_id');
        });
    }

    public function down(): void {
        Schema::table('vote_positions', function (Blueprint $table) {
            $table->dropForeign(['winner_candidate_id']);
            $table->dropColumn(['winner_candidate_id', 'declared_at']);
        });
    }
};
