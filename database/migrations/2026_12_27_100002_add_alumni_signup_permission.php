<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Alumni Phase 1: reviewing self sign-ups that did not match a student record. */
return new class extends Migration
{
    public function up(): void
    {
        $perm = Permission::firstOrCreate(['name' => 'approve_alumni_signups', 'guard_name' => 'web']);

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
        Permission::where('name', 'approve_alumni_signups')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
