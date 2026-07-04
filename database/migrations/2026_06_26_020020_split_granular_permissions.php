<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $guard = 'web';

        // ── 1. Create all new granular permissions ──
        $newPerms = [
            // Finance
            'record_payments', 'void_payments', 'manage_expenses', 'manage_fee_categories', 'manage_fee_waivers',
            // Staff
            'create_staff', 'edit_staff', 'deactivate_staff',
            // Library
            'issue_books', 'manage_books',
            // Inventory (issue_inventory, receive_inventory already exist)
            'manage_inventory_items',
            // Discipline
            'create_discipline', 'manage_offenses',
            // Elections
            'create_elections', 'manage_candidates',
            // LMS
            'create_courses', 'manage_lms_settings',
            // Users
            'create_users', 'deactivate_users', 'reset_passwords',
            // Settings
            'edit_school_info', 'edit_grading_config', 'edit_sms_config',
        ];

        foreach ($newPerms as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => $guard]);
        }

        // ── 2. Assign to roles ──

        // Super admin + School admin get ALL new permissions
        $allNew = $newPerms;
        foreach (['super_admin', 'school_admin'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) $role->givePermissionTo($allNew);
        }

        // Headmaster — view + some manage, no destructive
        $headmaster = Role::where('name', 'headmaster')->first();
        if ($headmaster) {
            $headmaster->givePermissionTo([
                'void_payments', 'manage_fee_categories',
                'create_staff', 'edit_staff', 'deactivate_staff',
                'manage_books', 'issue_books',
                'manage_inventory_items',
                'create_discipline', 'manage_offenses',
                'create_elections', 'manage_candidates',
                'create_courses', 'manage_lms_settings',
                'create_users', 'deactivate_users', 'reset_passwords',
                'edit_school_info', 'edit_grading_config', 'edit_sms_config',
            ]);
        }

        // Assistant Headmaster — limited
        $asstHead = Role::where('name', 'assistant_headmaster')->first();
        if ($asstHead) {
            $asstHead->givePermissionTo([
                'create_staff', 'edit_staff',
                'create_discipline',
                'create_courses',
            ]);
        }

        // HOD
        $hod = Role::where('name', 'hod')->first();
        if ($hod) {
            $hod->givePermissionTo(['create_discipline', 'create_courses']);
        }

        // Class Teacher
        $classTeacher = Role::where('name', 'class_teacher')->first();
        if ($classTeacher) {
            $classTeacher->givePermissionTo(['create_discipline']);
        }

        // Librarian
        $librarian = Role::where('name', 'librarian')->first();
        if ($librarian) {
            $librarian->givePermissionTo(['issue_books', 'manage_books']);
        }

        // Storekeeper
        $storekeeper = Role::where('name', 'storekeeper')->first();
        if ($storekeeper) {
            $storekeeper->givePermissionTo(['manage_inventory_items']);
        }

        // House master/mistress
        foreach (['house_master', 'house_mistress'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) $role->givePermissionTo(['create_discipline']);
        }

        // Senior house master/mistress
        foreach (['senior_house_master', 'senior_house_mistress'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) $role->givePermissionTo(['create_discipline', 'manage_offenses']);
        }

        // Subject teacher
        $subjectTeacher = Role::where('name', 'subject_teacher')->first();
        if ($subjectTeacher) {
            $subjectTeacher->givePermissionTo(['create_courses']);
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permsToRemove = [
            'record_payments', 'void_payments', 'manage_expenses', 'manage_fee_categories', 'manage_fee_waivers',
            'create_staff', 'edit_staff', 'deactivate_staff',
            'issue_books', 'manage_books',
            'manage_inventory_items',
            'create_discipline', 'manage_offenses',
            'create_elections', 'manage_candidates',
            'create_courses', 'manage_lms_settings',
            'create_users', 'deactivate_users', 'reset_passwords',
            'edit_school_info', 'edit_grading_config', 'edit_sms_config',
        ];

        Permission::whereIn('name', $permsToRemove)->delete();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
