<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles')) {
            return;
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $role = Role::firstOrCreate(['name' => 'subject_coordinator', 'guard_name' => 'web']);
        $role->syncPermissions(Permission::whereIn('name', [
            'view_students',
            'view_grades', 'enter_grades', 'import_grades', 'export_grades',
            'generate_reports',
            'view_attendance',
            'view_staff',
        ])->get());
    }

    public function down(): void
    {
        if (!Schema::hasTable('roles')) return;
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        Role::findByName('subject_coordinator', 'web')?->delete();
    }
};
