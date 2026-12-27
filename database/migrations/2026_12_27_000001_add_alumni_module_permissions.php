<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Alumni module, Phase 0: messaging alumni gets its own permission instead of
 * riding on manage_alumni. Every role that can already manage alumni keeps the
 * ability to message them.
 */
return new class extends Migration
{
    public function up(): void
    {
        $perm = Permission::firstOrCreate(['name' => 'send_alumni_messages', 'guard_name' => 'web']);

        Role::where('guard_name', 'web')
            ->where(function ($q) {
                $q->whereIn('name', ['super_admin', 'school_admin'])
                  ->orWhereHas('permissions', fn ($p) => $p->where('name', 'manage_alumni'));
            })
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($perm));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'send_alumni_messages')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
