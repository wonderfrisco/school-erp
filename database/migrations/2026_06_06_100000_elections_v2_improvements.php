<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── votes: drop anonymous + nomination, add snapshot + rerun link ──
        Schema::table('votes', function (Blueprint $table) {
            $columns = Schema::getColumnListing('votes');

            if (in_array('is_anonymous', $columns))        $table->dropColumn('is_anonymous');
            if (in_array('nomination_start_at', $columns)) $table->dropColumn('nomination_start_at');
            if (in_array('nomination_end_at', $columns))   $table->dropColumn('nomination_end_at');

            // Count of eligible voters locked at the moment voting opens
            $table->unsignedInteger('voter_count_at_open')->nullable()->after('published_by');

            // Links a re-run election back to the tied position it was created for
            $table->foreignId('rerun_of_position_id')
                  ->nullable()
                  ->after('voter_count_at_open')
                  ->constrained('vote_positions')
                  ->nullOnDelete();
        });

        // ── vote_positions: drop unused tie flag ──
        Schema::table('vote_positions', function (Blueprint $table) {
            if (in_array('is_tie_rerun', Schema::getColumnListing('vote_positions'))) {
                $table->dropColumn('is_tie_rerun');
            }
        });

        // ── vote_candidates: add Q&A JSON field ──
        Schema::table('vote_candidates', function (Blueprint $table) {
            $table->json('manifesto_qa')->nullable()->after('manifesto');
        });
    }

    public function down(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->dropForeign(['rerun_of_position_id']);
            $table->dropColumn(['voter_count_at_open', 'rerun_of_position_id']);
            $table->boolean('is_anonymous')->default(false)->after('eligible_voters');
            $table->dateTime('nomination_start_at')->nullable();
            $table->dateTime('nomination_end_at')->nullable();
        });

        Schema::table('vote_positions', function (Blueprint $table) {
            $table->boolean('is_tie_rerun')->default(false);
        });

        Schema::table('vote_candidates', function (Blueprint $table) {
            $table->dropColumn('manifesto_qa');
        });
    }
};
