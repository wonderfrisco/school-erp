<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Parent accounts whose phone no longer matches their child's first-guardian
 * record (the number was changed on the admission form, which didn't update
 * the account) take the guardian's number. Staff accounts are left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('guardians as g')->join('users as u', 'u.id', '=', 'g.user_id')
            ->where('g.priority', 'primary')->where('u.role', 'parent')
            ->whereNotNull('g.phone_number')->where('g.phone_number', '!=', '')
            ->whereRaw("COALESCE(u.phone, '') <> g.phone_number")
            ->orderByDesc('g.updated_at')->get(['g.user_id', 'g.phone_number'])
            ->unique('user_id')   // a parent of several children: the most recently updated record wins
            ->each(fn ($r) => DB::table('users')->where('id', $r->user_id)->update(['phone' => $r->phone_number]));
    }

    public function down(): void
    {
        // data fix; nothing to undo
    }
};
