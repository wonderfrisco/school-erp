<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $guard = 'web';

        // ── 1. Create missing permissions ──
        $newPermissions = [
            'manage_exeat', 'view_exeat', 'approve_exeat',
            'manage_timetable', 'view_timetable',
            'manage_pta', 'view_pta',
            'manage_lms', 'view_lms',
            'manage_calendar',
            'manage_backups',
            'view_reports',
            'manage_hostel',
        ];

        foreach ($newPermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => $guard]);
        }

        // ── 2. Remove unused permission ──
        Permission::where('name', 'manage_messaging')->delete();

        // ── 3. Grant new permissions to super_admin + school_admin ──
        $fullAdminPerms = [
            'manage_exeat', 'view_exeat', 'approve_exeat',
            'manage_timetable', 'view_timetable',
            'manage_pta', 'view_pta',
            'manage_lms', 'view_lms',
            'manage_calendar',
            'manage_backups',
            'view_reports',
            'manage_hostel',
        ];

        foreach (['super_admin', 'school_admin'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) $role->givePermissionTo($fullAdminPerms);
        }

        // ── 4. Headmaster ──
        $headmaster = Role::where('name', 'headmaster')->first();
        if ($headmaster) {
            $headmaster->givePermissionTo([
                'view_exeat', 'approve_exeat',
                'view_timetable',
                'view_pta',
                'view_lms',
                'manage_calendar',
                'view_reports',
            ]);
        }

        // ── 5. Assistant Headmaster ──
        $asstHead = Role::where('name', 'assistant_headmaster')->first();
        if ($asstHead) {
            $asstHead->givePermissionTo([
                'view_exeat', 'approve_exeat',
                'view_timetable',
                'view_pta',
                'view_lms',
                'view_reports',
            ]);
        }

        // ── 6. Fix House Master/Mistress (currently only 2 permissions) ──
        $houseMasterPerms = [
            'view_students', 'view_houses',
            'view_discipline', 'manage_discipline',
            'view_attendance', 'mark_attendance',
            'view_health',
            'view_exeat', 'approve_exeat', 'manage_exeat',
            'view_awards',
            'vote_in_elections', 'view_election_results',
        ];

        foreach (['house_master', 'house_mistress'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) $role->syncPermissions($houseMasterPerms);
        }

        // ── 7. Fix Senior House Master/Mistress ──
        $seniorHousePerms = [
            'view_students',
            'manage_houses', 'reassign_houses', 'view_houses',
            'view_discipline', 'manage_discipline',
            'view_attendance', 'mark_attendance',
            'view_health',
            'view_exeat', 'approve_exeat', 'manage_exeat',
            'view_awards', 'manage_awards',
            'vote_in_elections', 'view_election_results',
            'send_sms',
        ];

        foreach (['senior_house_master', 'senior_house_mistress'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) $role->syncPermissions($seniorHousePerms);
        }

        // ── 8. Fix Librarian ──
        $librarian = Role::where('name', 'librarian')->first();
        if ($librarian) {
            $librarian->syncPermissions([
                'view_students', 'manage_library', 'view_library', 'view_staff',
                'send_sms', 'view_attendance',
            ]);
        }

        // ── 9. Fix Storekeeper ──
        $storekeeper = Role::where('name', 'storekeeper')->first();
        if ($storekeeper) {
            $storekeeper->syncPermissions([
                'manage_inventory', 'view_inventory', 'issue_inventory',
                'receive_inventory', 'export_inventory', 'view_staff',
            ]);
        }

        // ── 10. HOD gets timetable + LMS view ──
        $hod = Role::where('name', 'hod')->first();
        if ($hod) {
            $hod->givePermissionTo(['view_timetable', 'view_lms', 'view_reports']);
        }

        // ── 11. Class Teacher gets timetable + exeat view + LMS ──
        $classTeacher = Role::where('name', 'class_teacher')->first();
        if ($classTeacher) {
            $classTeacher->givePermissionTo([
                'view_timetable', 'view_exeat', 'view_lms',
            ]);
        }

        // ── 12. Subject Teacher gets timetable ──
        $subjectTeacher = Role::where('name', 'subject_teacher')->first();
        if ($subjectTeacher) {
            $subjectTeacher->givePermissionTo(['view_timetable', 'view_lms']);
        }

        // ── 13. Subject Coordinator ──
        $coordinator = Role::where('name', 'subject_coordinator')->first();
        if ($coordinator) {
            $coordinator->givePermissionTo(['view_timetable', 'view_lms', 'view_reports']);
        }

        // Clear permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permsToRemove = [
            'manage_exeat', 'view_exeat', 'approve_exeat',
            'manage_timetable', 'view_timetable',
            'manage_pta', 'view_pta',
            'manage_lms', 'view_lms',
            'manage_calendar',
            'manage_backups',
            'view_reports',
            'manage_hostel',
        ];

        Permission::whereIn('name', $permsToRemove)->delete();
        Permission::firstOrCreate(['name' => 'manage_messaging', 'guard_name' => 'web']);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
