<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Fix staff records with null school_id by inferring it from their linked user account.
        // This covers records created before the explicit school_id assignment was added to store().
        // Written as a portable subquery UPDATE (not a MySQL-style multi-table JOIN UPDATE)
        // so it also runs on SQLite (used by the test suite).
        DB::statement("
            UPDATE staff
            SET school_id = (SELECT school_id FROM users WHERE users.id = staff.user_id)
            WHERE school_id IS NULL
              AND deleted_at IS NULL
              AND user_id IN (SELECT id FROM users WHERE school_id IS NOT NULL)
        ");

        // For any remaining null-school_id staff with no user link,
        // assign the school_id of the first (and likely only) school in the system.
        DB::statement("
            UPDATE staff
            SET school_id = (SELECT MIN(id) FROM schools)
            WHERE school_id IS NULL
              AND deleted_at IS NULL
        ");
    }

    public function down(): void
    {
        // Non-reversible data patch
    }
};
