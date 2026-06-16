<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Students
            'view_students', 'create_students', 'edit_students', 'delete_students',
            'import_students', 'admit_students', 'promote_students', 'graduate_students', 'deactivate_students',
            // Grades
            'view_grades', 'enter_grades', 'import_grades', 'lock_grades',
            'unlock_grades', 'generate_reports', 'export_grades',
            // Grade result views (granular)
            'view_class_results', 'view_subject_results', 'view_dept_results', 'view_grade_analytics',
            // Entry monitoring (all teaching roles + admin)
            'view_entry_status',
            // Coordination
            'coordinate_subject',
            // Progress analytics (HOD + admin)
            'view_subject_progress', 'view_dept_progress',
            // Super admin school management
            'manage_schools',
            // Report Cards
            'publish_report_cards',
            // Attendance
            'view_attendance', 'mark_attendance', 'export_attendance',
            // Finance
            'manage_finance', 'view_finance', 'export_finance',
            // Library
            'manage_library', 'view_library',
            // Inventory
            'manage_inventory', 'view_inventory', 'issue_inventory',
            'receive_inventory', 'export_inventory',
            // Health
            'manage_health', 'view_health',
            // Transport
            'manage_transport', 'view_transport',
            // Discipline
            'manage_discipline', 'view_discipline',
            // Awards
            'manage_awards', 'view_awards',
            // Houses
            'manage_houses', 'reassign_houses', 'view_houses',
            // Voting
            'manage_elections', 'vote_in_elections', 'view_election_results',
            // Communication
            'send_sms', 'send_announcements', 'manage_messaging',
            // Documents
            'manage_documents', 'view_documents', 'approve_documents', 'upload_documents',
            // Staff
            'manage_staff', 'view_staff',
            // Alumni
            'manage_alumni', 'view_alumni',
            // Events
            'manage_events', 'view_events',
            // Certificates & Transcripts
            'generate_certificates', 'generate_transcripts', 'approve_transcript_requests',
            // ID Cards
            'generate_id_cards',
            // Leave
            'apply_leave', 'approve_leave', 'manage_leave',
            // Letters
            'manage_letters', 'view_letters', 'submit_letters', 'respond_letters',
            // User & Role Management
            'manage_users', 'manage_roles', 'assign_roles', 'view_users',
            // Academic Setup
            'manage_programs', 'manage_academic_years', 'manage_terms',
            'manage_subjects', 'manage_classes',
            // Settings & Admin
            'manage_settings', 'view_audit_logs', 'impersonate_school',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // --- Role Definitions ---
        $rolesConfig = [
            'super_admin' => array_values($permissions), // all permissions

            'school_admin' => [
                'view_students', 'create_students', 'edit_students', 'delete_students',
                'import_students', 'admit_students', 'promote_students', 'graduate_students', 'deactivate_students',
                'view_grades', 'enter_grades', 'import_grades', 'lock_grades',
                'unlock_grades', 'generate_reports', 'export_grades', 'publish_report_cards',
                'view_class_results', 'view_subject_results', 'view_dept_results', 'view_grade_analytics',
                'view_entry_status', 'view_subject_progress', 'view_dept_progress',
                'view_attendance', 'mark_attendance', 'export_attendance',
                'manage_finance', 'view_finance', 'export_finance',
                'manage_library', 'view_library',
                'manage_inventory', 'view_inventory', 'issue_inventory', 'receive_inventory', 'export_inventory',
                'manage_health', 'view_health',
                'manage_transport', 'view_transport',
                'manage_discipline', 'view_discipline',
                'manage_awards', 'view_awards',
                'manage_houses', 'reassign_houses', 'view_houses',
                'manage_elections', 'vote_in_elections', 'view_election_results',
                'send_sms', 'send_announcements', 'manage_messaging',
                'manage_documents', 'view_documents', 'approve_documents', 'upload_documents',
                'manage_staff', 'view_staff',
                'manage_alumni', 'view_alumni',
                'manage_events', 'view_events',
                'generate_certificates', 'generate_transcripts', 'approve_transcript_requests',
                'generate_id_cards',
                'approve_leave', 'manage_leave',
                'manage_letters', 'view_letters', 'respond_letters',
                'manage_users', 'manage_roles', 'assign_roles', 'view_users',
                'manage_settings', 'view_audit_logs',
                'manage_programs', 'manage_academic_years', 'manage_terms', 'manage_subjects', 'manage_classes',
            ],

            'headmaster' => [
                'view_students', 'edit_students', 'admit_students', 'promote_students', 'graduate_students', 'deactivate_students',
                'view_grades', 'lock_grades', 'unlock_grades', 'generate_reports', 'export_grades', 'publish_report_cards',
                'view_class_results', 'view_subject_results', 'view_dept_results', 'view_grade_analytics',
                'view_entry_status', 'view_subject_progress', 'view_dept_progress',
                'view_attendance', 'export_attendance',
                'view_finance', 'export_finance',
                'view_library',
                'view_health', 'manage_health',
                'view_discipline', 'manage_discipline',
                'view_awards', 'manage_awards',
                'view_houses',
                'manage_elections', 'vote_in_elections', 'view_election_results',
                'send_sms', 'send_announcements',
                'view_documents', 'approve_documents',
                'view_staff',
                'view_events', 'manage_events',
                'generate_certificates', 'generate_transcripts', 'approve_transcript_requests',
                'generate_id_cards',
                'approve_leave',
                'manage_letters', 'view_letters', 'respond_letters',
                'view_users', 'view_audit_logs',
                'manage_programs',
            ],

            'assistant_headmaster' => [
                'view_students', 'edit_students',
                'view_grades', 'generate_reports', 'export_grades',
                'view_class_results', 'view_subject_results', 'view_dept_results', 'view_grade_analytics',
                'view_entry_status', 'view_subject_progress', 'view_dept_progress',
                'view_attendance',
                'view_finance',
                'view_health',
                'view_discipline',
                'view_awards',
                'view_houses',
                'view_documents',
                'view_staff',
                'view_events',
                'view_letters',
                'view_users',
                'vote_in_elections', 'view_election_results',
            ],

            'hod' => [
                'view_students',
                'view_grades', 'enter_grades', 'import_grades', 'generate_reports', 'export_grades',
                'view_subject_results', 'view_dept_results', 'view_grade_analytics',
                'view_entry_status', 'view_subject_progress', 'view_dept_progress',
                'view_attendance', 'export_attendance',
                'view_staff',
                'view_discipline', 'view_health', 'view_events', 'view_documents',
                'send_announcements',
                'vote_in_elections', 'view_election_results',
            ],

            'subject_coordinator' => [
                'view_students',
                'view_grades', 'enter_grades', 'import_grades', 'export_grades',
                'view_subject_results', 'view_entry_status', 'view_subject_progress',
                'coordinate_subject',
                'view_attendance',
                'vote_in_elections', 'view_election_results',
            ],

            'class_teacher' => [
                'view_students',
                'view_grades', 'enter_grades', 'import_grades', 'generate_reports', 'export_grades',
                'view_class_results', 'view_entry_status',
                'view_attendance', 'mark_attendance',
                'view_discipline', 'manage_discipline',
                'view_awards', 'manage_awards',
                'view_health',
                'view_letters',
                'view_events',
                'vote_in_elections', 'view_election_results',
            ],

            'subject_teacher' => [
                'view_students',
                'view_grades', 'enter_grades', 'import_grades', 'export_grades',
                'view_subject_results', 'view_entry_status',
                'view_attendance',
                'vote_in_elections', 'view_election_results',
            ],

            'librarian' => [
                'manage_library', 'view_library', 'view_students', 'view_staff',
            ],

            'storekeeper' => [
                'manage_inventory', 'view_inventory', 'issue_inventory', 'receive_inventory', 'export_inventory',
            ],

            'student' => [
                'vote_in_elections',
                'view_grades',
                'view_attendance',
                'upload_documents',
                'view_documents',
                'view_events',
            ],

            'parent_guardian' => [
                'view_grades',
                'view_attendance',
                'view_documents',
                'view_events',
                'vote_in_elections', 'view_election_results',
            ],

            'alumni' => [
                'view_events',
                'vote_in_elections', 'view_election_results',
            ],

            'senior_house_master' => [
                'view_houses', 'manage_houses', 'reassign_houses',
                'view_students',
            ],

            'senior_house_mistress' => [
                'view_houses', 'manage_houses', 'reassign_houses',
                'view_students',
            ],

            'house_master' => [
                'view_houses', 'view_students',
            ],

            'house_mistress' => [
                'view_houses', 'view_students',
            ],
        ];

        foreach ($rolesConfig as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $permsToSync = Permission::whereIn('name', $rolePermissions)->get();
            $role->syncPermissions($permsToSync);
        }

        $this->command->info('Roles and permissions seeded: ' . count($rolesConfig) . ' roles, ' . count($permissions) . ' permissions.');
    }
}
