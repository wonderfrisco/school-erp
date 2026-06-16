<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Fix staff records with null school_id by inferring it from their linked user account.
        // This covers records created before the explicit school_id assignment was added to store().
        DB::statement("
            UPDATE staff s
            INNER JOIN users u ON u.id = s.user_id
            SET s.school_id = u.school_id
            WHERE s.school_id IS NULL
              AND u.school_id IS NOT NULL
              AND s.deleted_at IS NULL
        ");

        // For any remaining null-school_id staff with no user link,
        // assign the school_id of the first (and likely only) school in the system.
        DB::statement("
            UPDATE staff s
            INNER JOIN schools sc ON sc.id = (SELECT MIN(id) FROM schools)
            SET s.school_id = sc.id
            WHERE s.school_id IS NULL
              AND s.deleted_at IS NULL
        ");
    }

    public function down(): void
    {
        // Non-reversible data patch
    }
};
