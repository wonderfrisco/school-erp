<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            if (!Schema::hasColumn('grades', 'class_position'))
                $table->unsignedInteger('class_position')->nullable()->after('position')
                      ->comment('Position within class for this subject');
            if (!Schema::hasColumn('grades', 'class_average'))
                $table->decimal('class_average', 5, 2)->nullable()->after('class_position')
                      ->comment('Average score of class for this subject');
            if (!Schema::hasColumn('grades', 'highest_score'))
                $table->decimal('highest_score', 5, 2)->nullable()->after('class_average');
            if (!Schema::hasColumn('grades', 'lowest_score'))
                $table->decimal('lowest_score', 5, 2)->nullable()->after('highest_score');
            if (!Schema::hasColumn('grades', 'unlocked_by'))
                $table->foreignId('unlocked_by')->nullable()->constrained('users')->nullOnDelete()->after('unlock_justification');
            if (!Schema::hasColumn('grades', 'unlocked_at'))
                $table->timestamp('unlocked_at')->nullable()->after('unlocked_by');
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            foreach (['class_position','class_average','highest_score','lowest_score','unlocked_by','unlocked_at'] as $col) {
                if (Schema::hasColumn('grades', $col)) {
                    if (str_ends_with($col, '_by')) $table->dropForeign([$col]);
                    $table->dropColumn($col);
                }
            }
        });
    }
};
