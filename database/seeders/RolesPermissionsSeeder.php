<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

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
            'manage_alumni', 'view_alumni', 'send_alumni_messages', 'approve_alumni_signups', 'manage_alumni_finance',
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
            // Academic Planning (schemes of work & lesson plans)
            'view_planning', 'manage_planning', 'approve_lesson_plans',
            // Timetable
            'view_timetable', 'manage_timetable', 'manage_timetable_periods',
            'manage_timetable_rooms', 'manage_timetable_requirements',
            'generate_timetable', 'manage_substitutions',
            'view_teaching_load', 'manage_exam_timetable',
            // Library (fine-grained: issue vs. catalog management)
            'manage_books', 'issue_books',
            // Finance (fine-grained sensitive actions)
            'void_payments', 'record_payments',
            // Library (fine-grained: waiving fines is as sensitive as voiding payments)
            'manage_fines',
            // LMS
            'manage_lms', 'view_lms', 'create_courses', 'manage_lms_settings',
            // PTA
            'manage_pta', 'view_pta', 'collect_pta_dues',
            // Exeat
            'view_exeat', 'manage_exeat', 'approve_exeat',
            // Visitors
            'view_visitors', 'manage_visitors',
            // Calendar
            'manage_calendar',
            // Bulk fee operations
            'manage_fee_waivers',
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
                'manage_alumni', 'view_alumni', 'send_alumni_messages', 'approve_alumni_signups', 'manage_alumni_finance',
                'manage_events', 'view_events',
                'generate_certificates', 'generate_transcripts', 'approve_transcript_requests',
                'generate_id_cards',
                'approve_leave', 'manage_leave',
                'manage_letters', 'view_letters', 'respond_letters',
                'manage_users', 'manage_roles', 'assign_roles', 'view_users',
                'manage_settings', 'view_audit_logs',
                'manage_programs', 'manage_academic_years', 'manage_terms', 'manage_subjects', 'manage_classes',
                'view_planning', 'manage_planning', 'approve_lesson_plans',
                'view_timetable', 'manage_timetable', 'manage_timetable_periods',
                'manage_timetable_rooms', 'manage_timetable_requirements',
                'generate_timetable', 'manage_substitutions',
                'view_teaching_load', 'manage_exam_timetable',
                'manage_books', 'issue_books', 'manage_fines',
                'void_payments', 'record_payments',
                'manage_lms', 'view_lms', 'create_courses', 'manage_lms_settings',
                'manage_pta', 'view_pta', 'collect_pta_dues',
                'view_exeat', 'manage_exeat', 'approve_exeat',
                'view_visitors', 'manage_visitors',
                'manage_calendar',
                'manage_fee_waivers',
                'apply_leave',
            ],

            'headmaster' => [
                'view_students', 'edit_students', 'admit_students', 'promote_students', 'graduate_students', 'deactivate_students',
                'view_grades', 'lock_grades', 'unlock_grades', 'generate_reports', 'export_grades', 'publish_report_cards',
                'view_class_results', 'view_subject_results', 'view_dept_results', 'view_grade_analytics',
                'view_entry_status', 'view_subject_progress', 'view_dept_progress',
                'view_attendance', 'export_attendance',
                'view_finance', 'export_finance', 'record_payments',
                'view_library', 'manage_books', 'issue_books', 'manage_fines',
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
                'view_planning', 'manage_planning', 'approve_lesson_plans',
                'view_timetable', 'manage_timetable', 'manage_timetable_periods',
                'manage_timetable_rooms', 'manage_timetable_requirements',
                'generate_timetable', 'manage_substitutions',
                'view_teaching_load', 'manage_exam_timetable',
                'void_payments',
                'manage_lms', 'view_lms', 'create_courses', 'manage_lms_settings',
                'manage_pta', 'view_pta', 'collect_pta_dues',
                'view_exeat', 'manage_exeat', 'approve_exeat',
                'view_visitors', 'manage_visitors',
                'manage_calendar',
                'manage_fee_waivers',
                'apply_leave',
            ],

            'assistant_headmaster' => [
                'view_students', 'edit_students',
                'view_grades', 'generate_reports', 'export_grades',
                'view_class_results', 'view_subject_results', 'view_dept_results', 'view_grade_analytics',
                'view_entry_status', 'view_subject_progress', 'view_dept_progress',
                'view_attendance',
                'view_finance', 'record_payments',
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
                'view_timetable', 'manage_timetable', 'manage_substitutions', 'view_teaching_load',
                'view_exeat', 'manage_exeat', 'approve_exeat',
                'view_visitors', 'manage_visitors',
                'manage_calendar',
                'view_lms', 'view_pta',
                'view_planning', 'approve_lesson_plans',
                'apply_leave',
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
                'view_timetable', 'manage_timetable_requirements', 'view_teaching_load',
                'view_lms', 'create_courses',
                'view_planning', 'manage_planning', 'approve_lesson_plans',
                'apply_leave',
            ],

            'subject_coordinator' => [
                'view_students',
                'view_grades', 'enter_grades', 'import_grades', 'export_grades',
                'view_subject_results', 'view_entry_status', 'view_subject_progress',
                'coordinate_subject',
                'view_attendance',
                'vote_in_elections', 'view_election_results',
                'view_timetable',
                'view_lms', 'create_courses',
                'view_planning', 'manage_planning',
                'apply_leave',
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
                'view_timetable',
                'view_lms', 'create_courses',
                'view_planning', 'manage_planning',
                'apply_leave',
            ],

            'subject_teacher' => [
                'view_students',
                'view_grades', 'enter_grades', 'import_grades', 'export_grades',
                'view_subject_results', 'view_entry_status',
                'view_attendance',
                'vote_in_elections', 'view_election_results',
                'view_timetable', 'view_teaching_load',
                'view_lms', 'create_courses',
                'view_planning', 'manage_planning',
                'apply_leave',
            ],

            'librarian' => [
                'manage_library', 'view_library', 'view_students', 'view_staff',
                'manage_books', 'issue_books', 'manage_fines',
            ],

            'health_clinic' => [
                'manage_health', 'view_health',
                'view_students',
                'view_events',
                'apply_leave',
            ],

            'pta' => [
                'manage_pta', 'view_pta', 'collect_pta_dues',
                'view_events',
            ],

            // takes PTA payments and sees Finance, without managing the PTA
            'pta_treasurer' => [
                'view_pta', 'collect_pta_dues',
            ],

            'storekeeper' => [
                'view_inventory', 'issue_inventory', 'receive_inventory', 'export_inventory',
            ],

            'student' => [
                'vote_in_elections',
                'view_grades',
                'view_attendance',
                'upload_documents',
                'view_documents',
                'view_events',
                'submit_letters',
                'view_exeat',
            ],

            'parent_guardian' => [
                'view_grades',
                'view_attendance',
                'view_documents',
                'view_events',
                'vote_in_elections', 'view_election_results',
                'submit_letters',
                // not view_pta: that opens the staff PTA pages; parents use the parent portal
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

        $this->command->info('Roles and permissions seeded: '.count($rolesConfig).' roles, '.count($permissions).' permissions.');
    }
}
