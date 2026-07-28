<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop ALL old unique constraints on school_prospectus that don't include gender_id
        $toDrop = [
            'school_prospectus_school_id_boarding_type_unique',  // original (school_id, boarding_type)
            'prospectus_school_type_gender_unique',               // migration 18 (school_id, boarding_type, gender string)
            'prospectus_school_type_gid_unique',                  // migration 19 partial attempt
        ];

        foreach ($toDrop as $index) {
            try {
                Schema::table('school_prospectus', fn (Blueprint $t) => $t->dropUnique($index));
            } catch (\Throwable) {
                // Index didn't exist — fine
            }
        }

        // Ensure the correct unique on (school_id, boarding_type, gender_id) exists
        // (migration 19 already creates this — this is a defensive no-op if so)
        try {
            Schema::table('school_prospectus', function (Blueprint $table) {
                $table->unique(['school_id', 'boarding_type', 'gender_id'], 'sp_school_type_gender_unique');
            });
        } catch (\Throwable) {
            // Already exists — fine
        }
    }

    public function down(): void
    {
        // Restore original
        try {
            Schema::table('school_prospectus', function (Blueprint $table) {
                $table->dropUnique('sp_school_type_gender_unique');
                $table->unique(['school_id', 'boarding_type'], 'school_prospectus_school_id_boarding_type_unique');
            });
        } catch (\Throwable) {}
    }
};
