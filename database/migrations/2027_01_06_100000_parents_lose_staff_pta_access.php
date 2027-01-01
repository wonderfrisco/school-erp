<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Parent accounts had view_pta, which opens the staff PTA pages (members,
 * Finance, phone numbers). Parents use the parent portal's PTA page instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Role::where('name', 'parent_guardian')->where('guard_name', 'web')->first()?->revokePermissionTo('view_pta');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::where('name', 'parent_guardian')->where('guard_name', 'web')->first()?->givePermissionTo('view_pta');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
