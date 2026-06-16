<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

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
                DB::statement("ALTER TABLE school_prospectus DROP INDEX `{$index}`");
            } catch (\Throwable) {
                // Index didn't exist — fine
            }
        }

        // Ensure the correct unique on (school_id, boarding_type, gender_id) exists
        try {
            DB::statement('ALTER TABLE school_prospectus ADD UNIQUE KEY sp_school_type_gender_unique (school_id, boarding_type, gender_id)');
        } catch (\Throwable) {
            // Already exists — fine
        }
    }

    public function down(): void
    {
        // Restore original
        try {
            DB::statement('ALTER TABLE school_prospectus DROP INDEX sp_school_type_gender_unique');
            DB::statement('ALTER TABLE school_prospectus ADD UNIQUE KEY school_prospectus_school_id_boarding_type_unique (school_id, boarding_type)');
        } catch (\Throwable) {}
    }
};
