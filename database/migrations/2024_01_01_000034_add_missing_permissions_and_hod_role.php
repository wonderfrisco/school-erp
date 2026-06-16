<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles')) {
            return; // Spatie tables not created yet — seeder will handle this
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ── New permissions ────────────────────────────────────────────────
        $new = [
            'manage_programs',        // create/edit/delete academic programmes
            'publish_report_cards',   // push report cards to student portal (distinct from generating)
            'export_grades',          // bulk-export class results to Excel/PDF
        ];

        foreach ($new as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // ── Grant new permissions to existing roles ─────────────────────────

        $grantMap = [
            'super_admin'          => ['manage_programs', 'publish_report_cards', 'export_grades'],
            'school_admin'         => ['manage_programs', 'publish_report_cards', 'export_grades'],
            'headmaster'           => ['manage_programs', 'publish_report_cards', 'export_grades'],
            'assistant_headmaster' => ['export_grades'],
            'class_teacher'        => ['export_grades'],
            'subject_teacher'      => ['export_grades'],
        ];

        foreach ($grantMap as $roleName => $perms) {
            $role = Role::findByName($roleName, 'web');
            if ($role) {
                $role->givePermissionTo(
                    Permission::whereIn('name', $perms)->get()
                );
            }
        }

        // ── HOD role ──────────────────────────────────────────────────────
        $hod = Role::firstOrCreate(['name' => 'hod', 'guard_name' => 'web']);
        $hod->syncPermissions(Permission::whereIn('name', [
            // Students (view only — HOD oversees, doesn't manage)
            'view_students',
            // Grades — full access within department
            'view_grades', 'enter_grades', 'import_grades', 'generate_reports', 'export_grades',
            // Attendance
            'view_attendance', 'export_attendance',
            // Staff (view — to see teachers in department)
            'view_staff',
            // Supporting modules
            'view_discipline', 'view_health', 'view_events', 'view_documents',
            // Communication (internal announcements)
            'send_announcements',
        ])->get());
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles')) {
            return;
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::whereIn('name', [
            'manage_programs', 'publish_report_cards', 'export_grades',
        ])->delete();

        Role::findByName('hod', 'web')?->delete();
    }
};
