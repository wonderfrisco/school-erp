@extends('layouts.app')
@section('page_title', 'Manage — ' . ucwords(str_replace('_', ' ', $role->name)))

@section('breadcrumb')
    <a href="{{ route('admin.roles.index') }}" class="hover:text-primary-600 dark:hover:text-primary-400">Roles</a>
    <span class="mx-2">/</span>
    <span class="text-gray-700 dark:text-gray-300">{{ ucwords(str_replace('_', ' ', $role->name)) }}</span>
@endsection

@section('content')
@php
$roleMeta = [
    'super_admin'          => ['bg' => 'bg-rose-500',    'text' => 'text-rose-600 dark:text-rose-400',     'light' => 'bg-rose-50 dark:bg-rose-500/10'],
    'school_admin'         => ['bg' => 'bg-violet-500',  'text' => 'text-violet-600 dark:text-violet-400', 'light' => 'bg-violet-50 dark:bg-violet-500/10'],
    'headmaster'           => ['bg' => 'bg-indigo-500',  'text' => 'text-indigo-600 dark:text-indigo-400', 'light' => 'bg-indigo-50 dark:bg-indigo-500/10'],
    'assistant_headmaster' => ['bg' => 'bg-blue-500',    'text' => 'text-blue-600 dark:text-blue-400',     'light' => 'bg-blue-50 dark:bg-blue-500/10'],
    'class_teacher'        => ['bg' => 'bg-sky-500',     'text' => 'text-sky-600 dark:text-sky-400',       'light' => 'bg-sky-50 dark:bg-sky-500/10'],
    'subject_teacher'      => ['bg' => 'bg-teal-500',    'text' => 'text-teal-600 dark:text-teal-400',     'light' => 'bg-teal-50 dark:bg-teal-500/10'],
    'hod'                  => ['bg' => 'bg-green-500',   'text' => 'text-green-600 dark:text-green-400',   'light' => 'bg-green-50 dark:bg-green-500/10'],
    'house_master'         => ['bg' => 'bg-emerald-500', 'text' => 'text-emerald-600 dark:text-emerald-400','light' => 'bg-emerald-50 dark:bg-emerald-500/10'],
    'house_mistress'       => ['bg' => 'bg-emerald-500', 'text' => 'text-emerald-600 dark:text-emerald-400','light' => 'bg-emerald-50 dark:bg-emerald-500/10'],
    'librarian'            => ['bg' => 'bg-amber-500',   'text' => 'text-amber-600 dark:text-amber-400',   'light' => 'bg-amber-50 dark:bg-amber-500/10'],
    'storekeeper'          => ['bg' => 'bg-stone-500',   'text' => 'text-stone-600 dark:text-stone-400',   'light' => 'bg-stone-50 dark:bg-stone-500/10'],
    'student'              => ['bg' => 'bg-cyan-500',    'text' => 'text-cyan-600 dark:text-cyan-400',     'light' => 'bg-cyan-50 dark:bg-cyan-500/10'],
    'parent_guardian'      => ['bg' => 'bg-sky-400',     'text' => 'text-sky-600 dark:text-sky-400',       'light' => 'bg-sky-50 dark:bg-sky-500/10'],
    'alumni'               => ['bg' => 'bg-slate-400',   'text' => 'text-slate-600 dark:text-slate-400',   'light' => 'bg-slate-50 dark:bg-slate-500/10'],
];
$meta        = $roleMeta[$role->name] ?? ['bg' => 'bg-slate-500', 'text' => 'text-slate-600 dark:text-slate-400', 'light' => 'bg-slate-50 dark:bg-slate-500/10'];
$roleLabel   = ucwords(str_replace('_', ' ', $role->name));
$isProtected = in_array($role->name, ['super_admin', 'school_admin', 'student']);
$assignedPerms = $role->permissions->pluck('name')->flip();
$allPerms      = $permissions->keyBy('name');
$totalAvail    = $allPerms->count();

$modules = [
    'students'      => ['label' => 'Students',            'color' => '#3B82F6', 'bg' => 'bg-blue-500/10',    'text' => 'text-blue-600 dark:text-blue-400',
        'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        'perms' => ['view_students','create_students','edit_students','delete_students','import_students','admit_students','promote_students']],
    'grades'        => ['label' => 'Grades & Reports',    'color' => '#10B981', 'bg' => 'bg-emerald-500/10', 'text' => 'text-emerald-600 dark:text-emerald-400',
        'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        'perms' => ['view_grades','enter_grades','import_grades','lock_grades','unlock_grades','generate_reports','export_grades','view_class_results','view_subject_results','view_dept_results','view_grade_analytics','coordinate_subject']],
    'attendance'    => ['label' => 'Attendance',          'color' => '#06B6D4', 'bg' => 'bg-cyan-500/10',    'text' => 'text-cyan-600 dark:text-cyan-400',
        'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        'perms' => ['view_attendance','mark_attendance','export_attendance']],
    'finance'       => ['label' => 'Finance',             'color' => '#F59E0B', 'bg' => 'bg-amber-500/10',   'text' => 'text-amber-600 dark:text-amber-400',
        'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'perms' => ['manage_finance','view_finance','export_finance','record_payments','void_payments','manage_expenses','manage_fee_categories','view_activity_log']],
    'library'       => ['label' => 'Library',             'color' => '#6366F1', 'bg' => 'bg-indigo-500/10',  'text' => 'text-indigo-600 dark:text-indigo-400',
        'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
        'perms' => ['manage_library','view_library','issue_books','manage_books']],
    'inventory'     => ['label' => 'Inventory',           'color' => '#F97316', 'bg' => 'bg-orange-500/10',  'text' => 'text-orange-600 dark:text-orange-400',
        'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        'perms' => ['manage_inventory','view_inventory','issue_inventory','receive_inventory','export_inventory','manage_inventory_items']],
    'health'        => ['label' => 'Health',              'color' => '#EF4444', 'bg' => 'bg-red-500/10',     'text' => 'text-red-600 dark:text-red-400',
        'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
        'perms' => ['manage_health','view_health']],
    'transport'     => ['label' => 'Transport',           'color' => '#3B82F6', 'bg' => 'bg-blue-500/10',    'text' => 'text-blue-600 dark:text-blue-400',
        'icon' => 'M8 17a2 2 0 100-4 2 2 0 000 4zm8 0a2 2 0 100-4 2 2 0 000 4zM3 5h18l-1.68 8.39a2 2 0 01-1.97 1.61H6.65a2 2 0 01-1.97-1.61L3 5z',
        'perms' => ['manage_transport','view_transport']],
    'discipline'    => ['label' => 'Discipline',          'color' => '#F43F5E', 'bg' => 'bg-rose-500/10',    'text' => 'text-rose-600 dark:text-rose-400',
        'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        'perms' => ['manage_discipline','view_discipline','create_discipline','manage_offenses']],
    'houses'        => ['label' => 'Houses',              'color' => '#14B8A6', 'bg' => 'bg-teal-500/10',    'text' => 'text-teal-600 dark:text-teal-400',
        'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        'perms' => ['manage_houses','reassign_houses','view_houses']],
    'elections'     => ['label' => 'Voting & Elections',  'color' => '#8B5CF6', 'bg' => 'bg-violet-500/10',  'text' => 'text-violet-600 dark:text-violet-400',
        'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        'perms' => ['manage_elections','vote_in_elections','view_election_results','create_elections','manage_candidates']],
    'exeat'         => ['label' => 'Exeat Management',    'color' => '#8B5CF6', 'bg' => 'bg-violet-500/10',  'text' => 'text-violet-600 dark:text-violet-400',
        'icon' => 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1',
        'perms' => ['manage_exeat','view_exeat','approve_exeat']],
    'timetable'     => ['label' => 'Timetable',           'color' => '#14B8A6', 'bg' => 'bg-teal-500/10',    'text' => 'text-teal-600 dark:text-teal-400',
        'icon' => 'M4 6h16M4 10h16M4 14h16M4 18h16',
        'perms' => ['manage_timetable','view_timetable','generate_timetable','manage_timetable_rooms','manage_timetable_requirements','manage_substitutions','manage_exam_timetable','manage_timetable_periods']],
    'pta'           => ['label' => 'PTA',                 'color' => '#F97316', 'bg' => 'bg-orange-500/10',  'text' => 'text-orange-600 dark:text-orange-400',
        'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        'perms' => ['manage_pta','view_pta','collect_pta_dues']],
    'lms'           => ['label' => 'LMS / Online Learning','color' => '#6366F1', 'bg' => 'bg-indigo-500/10',  'text' => 'text-indigo-600 dark:text-indigo-400',
        'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
        'perms' => ['manage_lms','view_lms','create_courses','manage_lms_settings']],
    'calendar'      => ['label' => 'Calendar & Backups',  'color' => '#EC4899', 'bg' => 'bg-pink-500/10',    'text' => 'text-pink-600 dark:text-pink-400',
        'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        'perms' => ['manage_calendar','manage_backups','view_reports','manage_hostel']],
    'communication' => ['label' => 'Communication',       'color' => '#0EA5E9', 'bg' => 'bg-sky-500/10',     'text' => 'text-sky-600 dark:text-sky-400',
        'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
        'perms' => ['send_sms','send_announcements']],
    'documents'     => ['label' => 'Documents',           'color' => '#6B7280', 'bg' => 'bg-gray-500/10',    'text' => 'text-gray-600 dark:text-gray-400',
        'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'perms' => ['manage_documents','view_documents','approve_documents','upload_documents']],
    'staff'         => ['label' => 'Staff',               'color' => '#A855F7', 'bg' => 'bg-purple-500/10',  'text' => 'text-purple-600 dark:text-purple-400',
        'icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'perms' => ['manage_staff','view_staff','view_teaching_load','create_staff','edit_staff','deactivate_staff']],
    'alumni'        => ['label' => 'Alumni',              'color' => '#64748B', 'bg' => 'bg-slate-500/10',   'text' => 'text-slate-600 dark:text-slate-400',
        'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 7l-9-5 9-5 9 5-9 5z',
        'perms' => ['manage_alumni','view_alumni']],
    'events'        => ['label' => 'Events',              'color' => '#EC4899', 'bg' => 'bg-pink-500/10',    'text' => 'text-pink-600 dark:text-pink-400',
        'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
        'perms' => ['manage_events','view_events']],
    'certificates'  => ['label' => 'Certificates & IDs',  'color' => '#D97706', 'bg' => 'bg-amber-500/10',   'text' => 'text-amber-600 dark:text-amber-400',
        'icon' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z',
        'perms' => ['generate_certificates','generate_transcripts','approve_transcript_requests','generate_id_cards','publish_report_cards']],
    'leave'         => ['label' => 'Leave Management',    'color' => '#F97316', 'bg' => 'bg-orange-500/10',  'text' => 'text-orange-600 dark:text-orange-400',
        'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'perms' => ['apply_leave','approve_leave','manage_leave']],
    'letters'       => ['label' => 'Letters',             'color' => '#6366F1', 'bg' => 'bg-indigo-500/10',  'text' => 'text-indigo-600 dark:text-indigo-400',
        'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'perms' => ['manage_letters','view_letters','submit_letters','respond_letters']],
    'users'         => ['label' => 'Users & Roles',       'color' => '#A855F7', 'bg' => 'bg-purple-500/10',  'text' => 'text-purple-600 dark:text-purple-400',
        'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
        'perms' => ['manage_users','manage_roles','assign_roles','view_users','create_users','deactivate_users','reset_passwords']],
    'bulk_ops'      => ['label' => 'Bulk Operations',    'color' => '#F97316', 'bg' => 'bg-orange-500/10',  'text' => 'text-orange-600 dark:text-orange-400',
        'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
        'perms' => ['manage_fee_waivers']],
    'search'        => ['label' => 'Search',              'color' => '#6B7280', 'bg' => 'bg-gray-500/10',    'text' => 'text-gray-600 dark:text-gray-400',
        'icon' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
        'perms' => ['use_global_search']],
    'system'        => ['label' => 'System & Settings',   'color' => '#64748B', 'bg' => 'bg-slate-500/10',   'text' => 'text-slate-600 dark:text-slate-400',
        'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
        'perms' => ['manage_settings','view_audit_logs','impersonate_school','manage_programs','manage_academic_years','manage_terms','manage_subjects','manage_classes','edit_school_info','edit_grading_config','edit_sms_config']],
];
@endphp

<style>
.perm-label:has(input[type=checkbox]:checked) {
    background-color: var(--perm-light, #f0fdf4);
    border-color: var(--perm-border, #86efac);
}
.dark .perm-label:has(input[type=checkbox]:checked) {
    background-color: var(--perm-dark-light, rgba(16,185,129,0.12));
    border-color: var(--perm-dark-border, rgba(16,185,129,0.3));
}
</style>

<div x-data="permManager()" class="space-y-6">

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.roles.index') }}"
               class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $roleLabel }}</h1>
                    @if($isProtected)
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-white/6 text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                        <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd"/></svg>
                        System
                    </span>
                    @endif
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    {{ $role->users->count() }} {{ Str::plural('user', $role->users->count()) }} assigned
                    &bull; <span x-text="selectedCount" class="font-semibold text-gray-700 dark:text-gray-300"></span> of {{ $totalAvail }} permissions selected
                </p>
            </div>
        </div>
        <div class="hidden sm:flex items-center gap-3 flex-shrink-0">
            <button type="button" @click="selectAll()" class="text-sm text-primary-600 dark:text-primary-400 hover:underline font-medium">Select All</button>
            <span class="text-gray-300 dark:text-gray-600">|</span>
            <button type="button" @click="selectNone()" class="text-sm text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:underline font-medium">None</button>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.roles.permissions', $role) }}" id="permForm">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            {{-- ── Left: Role info panel ── --}}
            <div class="lg:col-span-1 space-y-4 lg:sticky lg:top-6">

                {{-- Role summary card --}}
                <div class="card p-0 overflow-hidden">
                    <div class="h-1.5 w-full {{ $meta['bg'] }}"></div>
                    <div class="p-5 space-y-4">

                        {{-- Identity --}}
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-xl {{ $meta['bg'] }} flex items-center justify-center shadow-sm flex-shrink-0">
                                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="font-bold text-gray-900 dark:text-white">{{ $roleLabel }}</p>
                                <p class="text-xs {{ $meta['text'] }} font-medium">
                                    {{ $role->users->count() }} {{ Str::plural('user', $role->users->count()) }}
                                </p>
                            </div>
                        </div>

                        {{-- Progress bar --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs text-gray-500 dark:text-gray-400 font-medium">Access level</span>
                                <span class="text-xs font-bold {{ $meta['text'] }}">
                                    <span x-text="selectedCount"></span>/{{ $totalAvail }}
                                </span>
                            </div>
                            <div class="h-2 bg-gray-100 dark:bg-white/5 rounded-full overflow-hidden">
                                <div class="h-full {{ $meta['bg'] }} rounded-full transition-all duration-300"
                                     :style="'width:' + Math.round(selectedCount / {{ $totalAvail }} * 100) + '%'"></div>
                            </div>
                            <p class="text-[11px] text-gray-400 mt-1" x-text="Math.round(selectedCount / {{ $totalAvail }} * 100) + '% of all permissions'"></p>
                        </div>

                        {{-- Divider --}}
                        <div class="border-t border-gray-100 dark:border-gray-700"></div>

                        {{-- Search --}}
                        <div>
                            <label class="text-xs font-semibold text-gray-400 uppercase tracking-wide block mb-2">Filter permissions</label>
                            <div class="relative">
                                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input type="text" x-model.debounce.200ms="search"
                                       placeholder="e.g. grades, lock…"
                                       class="form-input pl-9 w-full text-sm">
                            </div>
                        </div>

                        {{-- Quick actions --}}
                        <div class="flex gap-2">
                            <button type="button" @click="selectAll()"
                                    class="flex-1 py-2 text-xs font-semibold {{ $meta['light'] }} {{ $meta['text'] }} rounded-lg hover:opacity-80 transition-opacity text-center">
                                Select All
                            </button>
                            <button type="button" @click="selectNone()"
                                    class="flex-1 py-2 text-xs font-semibold bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 rounded-lg hover:opacity-80 transition-opacity text-center">
                                Select None
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Assigned users --}}
                @if($role->users->count())
                <div class="card p-5">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-gray-400 mb-3">Assigned Users</h3>
                    <div class="space-y-2.5 max-h-56 overflow-y-auto pr-1">
                        @foreach($role->users->take(12) as $u)
                        @php
                            $avatarColors = ['bg-emerald-500','bg-blue-500','bg-violet-500','bg-amber-500','bg-rose-500','bg-cyan-500','bg-indigo-500','bg-pink-500'];
                            $avatarBg     = $avatarColors[ord(strtolower($u->name[0] ?? 'a')) % count($avatarColors)];
                            $initials     = collect(explode(' ', $u->name))->take(2)->map(fn($w) => strtoupper($w[0] ?? ''))->implode('');
                        @endphp
                        <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-full {{ $avatarBg }} flex items-center justify-center text-white text-[10px] font-bold flex-shrink-0">{{ $initials }}</div>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-800 dark:text-gray-200 truncate">{{ $u->name }}</p>
                                <p class="text-[11px] text-gray-400 truncate">{{ $u->username }}</p>
                            </div>
                        </div>
                        @endforeach
                        @if($role->users->count() > 12)
                        <p class="text-xs text-gray-400 pt-1 pl-9">+ {{ $role->users->count() - 12 }} more users</p>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Save — desktop --}}
                <button type="submit"
                        class="w-full hidden lg:flex items-center justify-center gap-2 btn-primary py-3 text-sm font-bold">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Save Permissions
                </button>
            </div>

            {{-- ── Right: Permission modules ── --}}
            <div class="lg:col-span-2 space-y-3">

                @foreach($modules as $moduleKey => $module)
                @php
                    $modulePerms = collect($module['perms'])->filter(fn($p) => isset($allPerms[$p]));
                @endphp
                @if($modulePerms->isNotEmpty())
                @php
                    $checkedCount = $modulePerms->filter(fn($p) => isset($assignedPerms[$p]))->count();
                    $total        = $modulePerms->count();
                @endphp
                <div class="card p-0 overflow-hidden transition-all"
                     x-show="isModuleVisible('{{ $moduleKey }}')"
                     data-module-card="{{ $moduleKey }}">

                    {{-- Module header --}}
                    <div class="flex items-center gap-3 px-4 py-3 bg-gray-50/70 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700/60">
                        <div class="w-8 h-8 rounded-lg {{ $module['bg'] }} flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 {{ $module['text'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $module['icon'] }}"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-gray-800 dark:text-gray-100">{{ $module['label'] }}</p>
                        </div>
                        <span class="text-xs font-semibold {{ $module['text'] }} {{ $module['bg'] }} px-2 py-0.5 rounded-full module-count whitespace-nowrap"
                              data-module="{{ $moduleKey }}">
                            {{ $checkedCount }}/{{ $total }}
                        </span>
                        <button type="button"
                                @click="toggleModule('{{ $moduleKey }}')"
                                class="text-xs font-semibold text-gray-400 hover:{{ $module['text'] }} transition-colors ml-1 whitespace-nowrap">
                            Toggle all
                        </button>
                    </div>

                    {{-- Permissions grid --}}
                    <div class="p-4 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-2">
                        @foreach($modulePerms as $permName)
                        @php $isChecked = isset($assignedPerms[$permName]); @endphp
                        <label class="perm-label flex items-center gap-2.5 px-3 py-2.5 rounded-lg cursor-pointer border border-gray-100 dark:border-gray-700/60 hover:border-gray-200 dark:hover:border-gray-600 transition-all duration-150 select-none"
                               data-module="{{ $moduleKey }}">
                            <input type="checkbox"
                                   name="permissions[]"
                                   value="{{ $permName }}"
                                   {{ $isChecked ? 'checked' : '' }}
                                   @change="onPermChange($event, '{{ $moduleKey }}')"
                                   class="w-4 h-4 rounded border-gray-300 dark:border-gray-600 flex-shrink-0 cursor-pointer"
                                   style="accent-color: {{ $module['color'] }}">
                            <span class="text-xs font-medium text-gray-700 dark:text-gray-300 perm-label-text leading-snug">
                                {{ ucwords(str_replace('_', ' ', $permName)) }}
                            </span>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endif
                @endforeach

                {{-- No search results --}}
                <div x-show="noResults()" x-cloak class="text-center py-16 text-gray-400">
                    <svg class="w-10 h-10 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <p class="text-sm font-medium">No permissions match "<span x-text="search" class="font-bold"></span>"</p>
                    <button type="button" @click="search = ''" class="text-xs text-primary-600 dark:text-primary-400 hover:underline mt-1">Clear filter</button>
                </div>
            </div>
        </div>

        {{-- Mobile sticky save bar --}}
        <div class="lg:hidden fixed bottom-0 left-0 right-0 p-4 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700 shadow-2xl z-40">
            <button type="submit" class="w-full btn-primary justify-center py-3 font-bold">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Save Permissions
            </button>
        </div>
        <div class="lg:hidden h-20"></div>

    </form>
</div>

@endsection

@push('scripts')
<script>
function permManager() {
    return {
        search: '',
        selectedCount: {{ $role->permissions->count() }},

        init() {
            this.selectedCount = document.querySelectorAll('#permForm input[type=checkbox]:checked').length;
        },

        onPermChange(e, moduleKey) {
            this.updateCount();
            this.updateModuleBadge(moduleKey);
        },

        updateCount() {
            this.selectedCount = document.querySelectorAll('#permForm input[type=checkbox]:checked').length;
        },

        updateModuleBadge(moduleKey) {
            const perms   = document.querySelectorAll(`#permForm label[data-module="${moduleKey}"] input[type=checkbox]`);
            const checked = Array.from(perms).filter(cb => cb.checked).length;
            const badge   = document.querySelector(`.module-count[data-module="${moduleKey}"]`);
            if (badge) badge.textContent = checked + '/' + perms.length;
        },

        toggleModule(moduleKey) {
            const perms = document.querySelectorAll(`#permForm label[data-module="${moduleKey}"] input[type=checkbox]`);
            const allOn = Array.from(perms).every(cb => cb.checked);
            perms.forEach(cb => { cb.checked = !allOn; });
            this.updateCount();
            this.updateModuleBadge(moduleKey);
        },

        selectAll() {
            document.querySelectorAll('#permForm input[type=checkbox]').forEach(cb => cb.checked = true);
            this.updateCount();
            document.querySelectorAll('.module-count[data-module]').forEach(badge => {
                const perms = document.querySelectorAll(`#permForm label[data-module="${badge.dataset.module}"] input[type=checkbox]`);
                badge.textContent = perms.length + '/' + perms.length;
            });
        },

        selectNone() {
            document.querySelectorAll('#permForm input[type=checkbox]').forEach(cb => cb.checked = false);
            this.selectedCount = 0;
            document.querySelectorAll('.module-count[data-module]').forEach(badge => {
                const perms = document.querySelectorAll(`#permForm label[data-module="${badge.dataset.module}"] input[type=checkbox]`);
                badge.textContent = '0/' + perms.length;
            });
        },

        isModuleVisible(moduleKey) {
            if (!this.search.trim()) return true;
            const q     = this.search.toLowerCase();
            const perms = document.querySelectorAll(`#permForm label[data-module="${moduleKey}"] .perm-label-text`);
            const card  = document.querySelector(`[data-module-card="${moduleKey}"]`);
            // Also check module label
            const label = card?.querySelector('.font-bold')?.textContent?.toLowerCase() ?? '';
            return label.includes(q) || Array.from(perms).some(el => el.textContent.toLowerCase().includes(q));
        },

        noResults() {
            if (!this.search.trim()) return false;
            const q      = this.search.toLowerCase();
            const labels = document.querySelectorAll('#permForm .perm-label-text');
            const cards  = document.querySelectorAll('#permForm [data-module-card] .font-bold');
            return !Array.from(labels).some(el => el.textContent.toLowerCase().includes(q))
                && !Array.from(cards).some(el => el.textContent.toLowerCase().includes(q));
        },
    }
}
</script>
@endpush
