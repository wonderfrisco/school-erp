@extends('layouts.app')
@include('admin.settings._styles')
@section('page_title', 'General Configuration')

@section('breadcrumb')
<a href="{{ route('admin.settings.index') }}" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">Settings</a>
<span class="mx-2 text-gray-300">/</span>
<span class="text-gray-700 dark:text-gray-300">General Config</span>
@endsection

@section('content')
@include('admin.settings._nav')
<div x-data="settingsPage()" class="settings-wrap space-y-6">

    {{-- Toast --}}
    <div x-show="toast.show" x-cloak
         x-transition class="fixed bottom-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-xl shadow-xl text-sm font-semibold max-w-sm"
         :class="toast.type === 'success' ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white'">
        <span x-text="toast.message"></span>
        <button @click="toast.show=false" class="ml-1 opacity-70 hover:opacity-100"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
    </div>

    {{-- Header --}}
    <div class="flex items-center gap-4">
        <div class="w-11 h-11 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg,#059669,#047857)">
            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">General Configuration</h1>
            <p class="text-xs text-gray-400">Email, school hours, branding, security & data management</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.general.update') }}" enctype="multipart/form-data" @submit.prevent="submitForm($event)">
        @csrf

        {{-- ① Email Sender --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="s-icon-badge" style="background:#eff6ff"><svg style="color:#3b82f6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Email Sender</h3>
            </div>
            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="form-label">From Name</label>
                    <input type="text" name="mail_from_name" value="{{ $config['mail_from_name'] }}" class="form-input w-full text-sm" placeholder="e.g. Labone SHS">
                    <p class="text-[10px] text-gray-400 mt-1">Appears as sender in parent/student emails</p>
                </div>
                <div>
                    <label class="form-label">From Email</label>
                    <input type="email" name="mail_from_address" value="{{ $config['mail_from_address'] }}" class="form-input w-full text-sm" placeholder="noreply@school.edu.gh">
                </div>
                <div>
                    <label class="form-label">Reply-To Email</label>
                    <input type="email" name="mail_reply_to" value="{{ $config['mail_reply_to'] }}" class="form-input w-full text-sm" placeholder="admin@school.edu.gh">
                    <p class="text-[10px] text-gray-400 mt-1">Where replies go when parents respond</p>
                </div>
            </div>
        </div>

        {{-- ② School Hours --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="s-icon-badge" style="background:#ecfdf5"><svg style="color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">School Hours & Structure</h3>
            </div>
            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="form-label">School Start</label>
                    <input type="time" name="school_start_time" value="{{ $config['school_start_time'] }}" class="form-input w-full text-sm">
                </div>
                <div>
                    <label class="form-label">School End</label>
                    <input type="time" name="school_end_time" value="{{ $config['school_end_time'] }}" class="form-input w-full text-sm">
                </div>
                <div>
                    <label class="form-label">Late Cutoff</label>
                    <input type="time" name="late_cutoff_time" value="{{ $config['late_cutoff_time'] }}" class="form-input w-full text-sm">
                    <p class="text-[10px] text-gray-400 mt-1">After this time = marked late</p>
                </div>
                <div>
                    <label class="form-label">Terms Per Year</label>
                    <select name="academic_terms_per_year" class="form-input w-full text-sm">
                        <option value="2" {{ $config['academic_terms_per_year'] == '2' ? 'selected' : '' }}>2 Terms</option>
                        <option value="3" {{ $config['academic_terms_per_year'] == '3' ? 'selected' : '' }}>3 Terms</option>
                    </select>
                </div>
                @php
                    $ttDays = $config['timetable_days'] ?? config('school-erp.timetable.days');
                    if (is_string($ttDays)) $ttDays = json_decode($ttDays, true) ?: [];
                @endphp
                <div class="sm:col-span-2 lg:col-span-4">
                    <label class="form-label">Timetable Days</label>
                    <div class="flex flex-wrap gap-3 mt-1">
                        @foreach(['monday','tuesday','wednesday','thursday','friday','saturday','sunday'] as $d)
                        <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border cursor-pointer transition-colors
                            {{ in_array($d, (array) $ttDays) ? 'border-emerald-300 bg-emerald-50 dark:bg-emerald-900/20 dark:border-emerald-800' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800' }}
                            hover:border-emerald-400">
                            <input type="checkbox" name="timetable_days[]" value="{{ $d }}" {{ in_array($d, (array) $ttDays) ? 'checked' : '' }}
                                class="w-4 h-4 rounded border-gray-300 text-emerald-500 focus:ring-emerald-500">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ ucfirst($d) }}</span>
                        </label>
                        @endforeach
                    </div>
                    <p class="text-[10px] text-gray-400 mt-1.5">Select which days appear on the timetable grid</p>
                </div>
                <div>
                    <label class="form-label">Max Teacher Periods Per Class/Day</label>
                    <input type="number" name="max_teacher_periods_per_class_per_day" value="{{ $config['max_teacher_periods_per_class_per_day'] ?? 2 }}" min="1" max="8" class="form-input w-full text-sm">
                    <p class="text-[10px] text-gray-400 mt-1">Max periods one teacher can have in a single class per day</p>
                </div>
                <div>
                    <label class="form-label">Max Consecutive Periods</label>
                    <input type="number" name="max_consecutive_periods" value="{{ $config['max_consecutive_periods'] ?? 4 }}" min="2" max="10" class="form-input w-full text-sm">
                    <p class="text-[10px] text-gray-400 mt-1">Max back-to-back periods for any teacher</p>
                </div>
            </div>
        </div>

        {{-- ③ Document Branding --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="s-icon-badge" style="background:#f5f3ff"><svg style="color:#7c3aed" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Document Branding</h3>
            </div>
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Report Card Header Line 1</label>
                        <input type="text" name="report_card_header" value="{{ $config['report_card_header'] }}" class="form-input w-full text-sm" placeholder="e.g. Republic of Ghana · Ghana Education Service">
                    </div>
                    <div>
                        <label class="form-label">Report Card Header Line 2</label>
                        <input type="text" name="report_card_subheader" value="{{ $config['report_card_subheader'] }}" class="form-input w-full text-sm" placeholder="e.g. End of Term Academic Report">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label flex items-center gap-2">
                            <label class="sw"><input type="checkbox" name="pdf_watermark_enabled" value="1" {{ $config['pdf_watermark_enabled'] ? 'checked' : '' }}><span class="sw-track"></span></label>
                            Enable PDF Watermark
                        </label>
                        <input type="text" name="pdf_watermark_text" value="{{ $config['pdf_watermark_text'] }}" class="form-input w-full text-sm mt-2" placeholder="e.g. CONFIDENTIAL">
                        <p class="text-[10px] text-gray-400 mt-1">Diagonal watermark on transcripts and certificates</p>
                    </div>
                    <div>
                        <label class="form-label">School Stamp (optional)</label>
                        <input type="file" name="school_stamp" accept="image/png,image/jpeg" class="form-input w-full text-sm">
                        @if($school->getSetting('school_stamp'))
                        <p class="text-[10px] text-emerald-500 mt-1 flex items-center gap-1">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            Stamp uploaded
                        </p>
                        @endif
                    </div>
                </div>
                <div>
                    <label class="form-label">Assistant Head Signature (optional)</label>
                    <input type="file" name="asst_head_signature" accept="image/png,image/jpeg" class="form-input w-full text-sm" style="max-width:300px">
                    @if($school->getSetting('asst_head_signature'))
                    <p class="text-[10px] text-emerald-500 mt-1 flex items-center gap-1">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        Signature uploaded
                    </p>
                    @endif
                </div>
            </div>
        </div>

        {{-- ④ Student Portal --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="s-icon-badge" style="background:#fffbeb"><svg style="color:#d97706" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Student Portal</h3>
            </div>
            <div class="p-6 space-y-4">
                <label class="flex items-center gap-3 cursor-pointer">
                    <label class="sw"><input type="checkbox" name="student_self_registration" value="1" {{ $config['student_self_registration'] ? 'checked' : '' }}><span class="sw-track"></span></label>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">Allow student self-registration</p>
                        <p class="text-[10px] text-gray-400">New students can create accounts without admin import</p>
                    </div>
                </label>
                <div>
                    <label class="form-label">Login Page Announcement</label>
                    <textarea name="portal_announcement" rows="3" class="form-input w-full text-sm" placeholder="e.g. Term 2 starts January 6th. All students must report by 8am.">{{ $config['portal_announcement'] }}</textarea>
                    <p class="text-[10px] text-gray-400 mt-1">Shown above the login form on the student portal. Leave blank to hide.</p>
                </div>
            </div>
        </div>

        {{-- ⑤ Security --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="s-icon-badge" style="background:#fef2f2"><svg style="color:#ef4444" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Security</h3>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Session Timeout</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="session_timeout_minutes" value="{{ $config['session_timeout_minutes'] }}" min="5" max="480" class="form-input w-full sm:w-24 text-sm text-center">
                        <span class="text-xs text-gray-400">minutes of inactivity</span>
                    </div>
                </div>
                <div>
                    <label class="form-label">Minimum Password Length</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="password_min_length" value="{{ $config['password_min_length'] }}" min="6" max="32" class="form-input w-full sm:w-24 text-sm text-center">
                        <span class="text-xs text-gray-400">characters</span>
                    </div>
                </div>
                <div class="md:col-span-2 flex items-center gap-6">
                    <label class="flex items-center gap-2 text-sm cursor-pointer">
                        <label class="sw"><input type="checkbox" name="password_require_uppercase" value="1" {{ $config['password_require_uppercase'] ? 'checked' : '' }}><span class="sw-track"></span></label>
                        Require uppercase letter
                    </label>
                    <label class="flex items-center gap-2 text-sm cursor-pointer">
                        <label class="sw"><input type="checkbox" name="password_require_numbers" value="1" {{ $config['password_require_numbers'] ? 'checked' : '' }}><span class="sw-track"></span></label>
                        Require number
                    </label>
                </div>
            </div>
        </div>

        {{-- ⑥ Data Management --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="s-icon-badge" style="background:#f3f4f6"><svg style="color:#6b7280" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Data Retention</h3>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Audit Log Retention</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="audit_log_retention_days" value="{{ $config['audit_log_retention_days'] }}" min="30" max="3650" class="form-input w-full sm:w-24 text-sm text-center">
                        <span class="text-xs text-gray-400">days (older logs auto-deleted)</span>
                    </div>
                </div>
                <div>
                    <label class="form-label">SMS Log Retention</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="sms_log_retention_days" value="{{ $config['sms_log_retention_days'] }}" min="30" max="3650" class="form-input w-full sm:w-24 text-sm text-center">
                        <span class="text-xs text-gray-400">days</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ⑦ Academic --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="s-icon-badge" style="background:#eef2ff"><svg style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Academic</h3>
            </div>
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Promotion Criteria</label>
                        <select name="promotion_criteria" class="form-input w-full text-sm">
                            <option value="manual" {{ $config['promotion_criteria'] === 'manual' ? 'selected' : '' }}>Manual Only</option>
                            <option value="auto" {{ $config['promotion_criteria'] === 'auto' ? 'selected' : '' }}>Auto-promote if average meets threshold</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Promotion Pass Average (%)</label>
                        <input type="number" name="promotion_pass_average" value="{{ $config['promotion_pass_average'] }}" min="30" max="100" class="form-input w-full sm:w-24 text-sm text-center">
                    </div>
                </div>
                <div class="flex flex-wrap gap-6">
                    <label class="flex items-center gap-2 text-sm cursor-pointer"><label class="sw"><input type="checkbox" name="report_card_teacher_remarks" value="1" {{ $config['report_card_teacher_remarks'] ? 'checked' : '' }}><span class="sw-track"></span></label> Class teacher remarks</label>
                    <label class="flex items-center gap-2 text-sm cursor-pointer"><label class="sw"><input type="checkbox" name="report_card_head_remarks" value="1" {{ $config['report_card_head_remarks'] ? 'checked' : '' }}><span class="sw-track"></span></label> Headmaster remarks</label>
                    <label class="flex items-center gap-2 text-sm cursor-pointer"><label class="sw"><input type="checkbox" name="report_card_character_traits" value="1" {{ $config['report_card_character_traits'] ? 'checked' : '' }}><span class="sw-track"></span></label> Character traits section</label>
                    <label class="flex items-center gap-2 text-sm cursor-pointer"><label class="sw"><input type="checkbox" name="report_card_verify_qr" value="1" {{ $config['report_card_verify_qr'] ? 'checked' : '' }}><span class="sw-track"></span></label> QR code to check the card is genuine</label>
                    <label class="flex items-center gap-2 text-sm cursor-pointer"><label class="sw"><input type="checkbox" name="report_card_progress" value="1" {{ $config['report_card_progress'] ? 'checked' : '' }}><span class="sw-track"></span></label> Progress across terms</label>
                </div>
                <div class="space-y-3 pt-2 border-t border-gray-100 dark:border-white/6">
                    <label class="flex items-start gap-2 text-sm cursor-pointer"><label class="sw mt-0.5"><input type="checkbox" name="report_card_withhold_library" value="1" {{ $config['report_card_withhold_library'] ? 'checked' : '' }}><span class="sw-track"></span></label>
                        <span>Hold back results in the student and parent portals until library books are returned and fines paid
                            <span class="block text-xs text-gray-400">Staff can still view, print and download every report card.</span></span></label>
                    <label class="flex items-start gap-2 text-sm cursor-pointer"><label class="sw mt-0.5"><input type="checkbox" name="library_fines_school_days_only" value="1" {{ $config['library_fines_school_days_only'] ? 'checked' : '' }}><span class="sw-track"></span></label>
                        <span>Library fines count school days only, and due dates move off weekends, holidays and breaks
                            <span class="block text-xs text-gray-400">Uses the academic calendar (term dates, holidays, public holidays and breaks).</span></span></label>
                </div>
            </div>
        </div>

        {{-- ⑧ Finance --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="s-icon-badge" style="background:#ecfdf5"><svg style="color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Finance</h3>
            </div>
            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="form-label">Receipt Prefix</label>
                    <input type="text" name="receipt_prefix" value="{{ $config['receipt_prefix'] }}" class="form-input w-full text-sm" maxlength="10" placeholder="RCP">
                </div>
                <div>
                    <label class="form-label">Payment Deadline</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="fee_payment_deadline_days" value="{{ $config['fee_payment_deadline_days'] }}" min="0" max="365" class="form-input w-full sm:w-20 text-sm text-center">
                        <span class="text-xs text-gray-400">days from term start</span>
                    </div>
                </div>
                <div>
                    <label class="form-label">Min Partial Payment</label>
                    <div class="flex items-center gap-1">
                        <span class="text-xs text-gray-400">{{ school_currency() }}</span>
                        <input type="number" name="partial_payment_minimum" value="{{ $config['partial_payment_minimum'] }}" min="0.01" max="9999" step="0.01" class="form-input w-full sm:w-24 text-sm text-center">
                    </div>
                </div>
                <div>
                    <label class="form-label">Decimal Places</label>
                    <select name="currency_decimals" class="form-input w-full text-sm">
                        <option value="0" {{ $config['currency_decimals'] == 0 ? 'selected' : '' }}>0 (GHS 100)</option>
                        <option value="2" {{ $config['currency_decimals'] == 2 ? 'selected' : '' }}>2 (GHS 100.00)</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- ⑨ Communication --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="s-icon-badge" style="background:#eff6ff"><svg style="color:#3b82f6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Communication</h3>
            </div>
            <div class="p-6 space-y-4">
                <label class="flex items-center gap-3 cursor-pointer">
                    <label class="sw"><input type="checkbox" name="sms_quiet_hours_enabled" value="1" {{ $config['sms_quiet_hours_enabled'] ? 'checked' : '' }}><span class="sw-track"></span></label>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">SMS Quiet Hours</p>
                        <p class="text-[10px] text-gray-400">Queue SMS during quiet hours and deliver in the morning</p>
                    </div>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div><label class="form-label">Quiet Start</label><input type="time" name="sms_quiet_start" value="{{ $config['sms_quiet_start'] }}" class="form-input w-full text-sm"></div>
                    <div><label class="form-label">Quiet End</label><input type="time" name="sms_quiet_end" value="{{ $config['sms_quiet_end'] }}" class="form-input w-full text-sm"></div>
                    <div><label class="form-label">Fee Reminder Before Due</label><input type="number" name="fee_reminder_days_before" value="{{ $config['fee_reminder_days_before'] }}" min="0" max="60" class="form-input w-full text-sm" placeholder="0"><p class="text-[10px] text-gray-400 mt-1">Days before due date to auto-send reminder (0 = disabled)</p></div>
                    <div><label class="form-label">Fee Reminder After Due</label><input type="number" name="fee_reminder_days_after" value="{{ $config['fee_reminder_days_after'] }}" min="0" max="60" class="form-input w-full text-sm" placeholder="0"><p class="text-[10px] text-gray-400 mt-1">Days after due date to send overdue notice (0 = disabled)</p></div>
                    <div><label class="form-label">Bulk SMS Approval Above (credits)</label><input type="number" name="sms_approval_threshold" value="{{ $config['sms_approval_threshold'] ?: '' }}" min="0" class="form-input w-full text-sm" placeholder="0"><p class="text-[10px] text-gray-400 mt-1">A broadcast using this many SMS credits or more waits for a headmaster or admin to approve it (empty or 0 = no approval)</p></div>
                    <div><label class="form-label">WhatsApp Broadcast Template</label><input type="text" name="whatsapp_broadcast_template" value="{{ $config['whatsapp_broadcast_template'] }}" class="form-input w-full text-sm font-mono" placeholder="e.g. school_notice"><p class="text-[10px] text-gray-400 mt-1">An approved Meta template with one body variable @{{1}}. Set it to offer “WhatsApp first, SMS if not on WhatsApp” in Bulk SMS.</p></div>
                    <div><label class="form-label">Template Language Code</label><input type="text" name="whatsapp_broadcast_language" value="{{ $config['whatsapp_broadcast_language'] }}" class="form-input w-full text-sm font-mono" placeholder="en"></div>
                    <div class="sm:col-span-2"><label class="form-label">WhatsApp Status Webhook (for SMS fallback)</label>
                        <input type="text" readonly value="{{ $config['whatsapp_webhook_url'] }}" onclick="this.select()" class="form-input w-full text-xs font-mono text-gray-500">
                        <p class="text-[10px] text-gray-400 mt-1">In Meta’s app dashboard, set this as the WhatsApp webhook callback URL, use the last part of the URL (after <span class="font-mono">/whatsapp/</span>) as the verify token, and subscribe to <span class="font-mono">messages</span>. Then a broadcast that can’t reach someone on WhatsApp is sent to them by SMS. Keep this URL private.</p></div>
                </div>
            </div>
        </div>

        {{-- ⑩ Admission --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="s-icon-badge" style="background:#f0fdfa"><svg style="color:#14b8a6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Admission</h3>
            </div>
            <div class="p-6 space-y-4">
                <div><label class="form-label">Admission Form Instructions</label><textarea name="admission_form_instructions" rows="3" class="form-input w-full text-sm" placeholder="e.g. Please fill in all fields carefully. Fields marked * are mandatory.">{{ $config['admission_form_instructions'] }}</textarea></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div><label class="form-label">Photo Min Width (px)</label><input type="number" name="photo_min_width" value="{{ $config['photo_min_width'] }}" min="100" max="2000" class="form-input w-full text-sm"></div>
                    <div><label class="form-label">Photo Max Size (KB)</label><input type="number" name="photo_max_size_kb" value="{{ $config['photo_max_size_kb'] }}" min="512" max="20480" class="form-input w-full text-sm"></div>
                    <div>
                        <label class="form-label">House Assignment</label>
                        <select name="house_assignment_algorithm" class="form-input w-full text-sm">
                            <option value="round_robin" {{ $config['house_assignment_algorithm'] === 'round_robin' ? 'selected' : '' }}>Round Robin</option>
                            <option value="gender_balanced" {{ $config['house_assignment_algorithm'] === 'gender_balanced' ? 'selected' : '' }}>Gender Balanced</option>
                            <option value="capacity_based" {{ $config['house_assignment_algorithm'] === 'capacity_based' ? 'selected' : '' }}>Capacity Based</option>
                            <option value="manual" {{ $config['house_assignment_algorithm'] === 'manual' ? 'selected' : '' }}>Manual Only</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- ⑪ Appearance --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="s-icon-badge" style="background:#fdf2f8"><svg style="color:#ec4899" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Appearance</h3>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div x-data="{ color: '{{ $config['primary_color'] }}' }" class="relative" style="z-index:10">
                    <label class="form-label">Primary Accent Color</label>
                    <input type="hidden" name="primary_color" :value="color">

                    {{-- Row 1: Preview + Hex + Color Picker --}}
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-12 h-12 rounded-xl flex-shrink-0 shadow-lg border-2 border-white dark:border-gray-600 transition-all duration-300"
                             :style="'background:' + color"></div>
                        <input type="text" x-model="color" class="form-input w-full sm:w-28 text-sm font-mono text-center uppercase tracking-wider" maxlength="7" placeholder="#059669">
                        <div class="relative" x-data="{ pickerOpen: false }" x-init="
                            $watch('pickerOpen', v => {
                                if (v && !window._iroInit) {
                                    window._iroInit = true;
                                    let s = document.createElement('script');
                                    s.src = 'https://cdn.jsdelivr.net/npm/@jaames/iro@5/dist/iro.min.js';
                                    s.onload = () => {
                                        window._iroPicker = new iro.ColorPicker('#iro-picker', {
                                            width: 190, color: color, borderWidth: 1, borderColor: '#e5e7eb',
                                            layout: [
                                                { component: iro.ui.Box },
                                                { component: iro.ui.Slider, options: { sliderType: 'hue' } }
                                            ]
                                        });
                                        window._iroPicker.on('color:change', c => { color = c.hexString; });
                                    };
                                    document.head.appendChild(s);
                                } else if (v && window._iroPicker) {
                                    window._iroPicker.color.hexString = color;
                                }
                            })
                        ">
                            <div class="w-12 h-12 rounded-xl flex-shrink-0 cursor-pointer hover:scale-105 hover:shadow-xl transition-all duration-200 overflow-hidden border-2 border-white dark:border-gray-600 shadow-md"
                                 style="background:conic-gradient(from 0deg, #ef4444, #f59e0b, #22c55e, #06b6d4, #3b82f6, #8b5cf6, #ec4899, #ef4444)"
                                 title="Open color picker"
                                 @click="pickerOpen = !pickerOpen">
                                <div class="w-full h-full flex items-center justify-center bg-white/20 dark:bg-black/20 backdrop-blur-[1px]" style="pointer-events:none">
                                    <svg class="w-5 h-5 text-white drop-shadow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
                                </div>
                            </div>

                            {{-- iro.js color palette dropdown --}}
                            <div x-show="pickerOpen" x-cloak @click.outside="pickerOpen=false"
                                 x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                 class="absolute left-0 top-16 z-50 bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 p-3" style="width:220px">

                                {{-- Picker renders here --}}
                                <div id="iro-picker" class="mb-3"></div>

                                {{-- Hex display --}}
                                <div class="flex items-center gap-2 mb-3">
                                    <div class="w-8 h-8 rounded-lg shadow-inner border border-gray-200 dark:border-gray-600 flex-shrink-0" :style="'background:' + color"></div>
                                    <input type="text" x-model="color" @input="if(window._iroPicker && /^#[0-9a-fA-F]{6}$/.test(color)) window._iroPicker.color.hexString = color"
                                           class="form-input flex-1 text-xs font-mono text-center uppercase" maxlength="7">
                                    <button type="button" @click="pickerOpen=false" class="text-[11px] font-bold px-3 py-1.5 rounded-lg text-white" style="background:var(--primary,#059669)">OK</button>
                                </div>

                                {{-- Quick presets --}}
                                <div class="flex items-center gap-1.5 mb-2 flex-wrap">
                                    @foreach(['#ef4444','#f97316','#eab308','#84cc16','#14b8a6','#0ea5e9','#6366f1','#a855f7','#f43f5e','#78716c'] as $c)
                                    <div @click="color='{{ $c }}'; if(window._iroPicker) window._iroPicker.color.hexString='{{ $c }}'"
                                         class="w-5 h-5 rounded cursor-pointer hover:scale-125 transition-transform flex-shrink-0"
                                         :class="color === '{{ $c }}' ? 'ring-2 ring-offset-1 ring-gray-400' : ''"
                                         style="background:{{ $c }}"></div>
                                    @endforeach
                                </div>

                                {{-- Eyedropper --}}
                                <button type="button"
                                        @click="if(window.EyeDropper){new EyeDropper().open().then(r=>{color=r.sRGBHex;if(window._iroPicker)window._iroPicker.color.hexString=r.sRGBHex;pickerOpen=false}).catch(()=>{})}"
                                        class="w-full flex items-center justify-center gap-2 py-1.5 text-[11px] font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 border border-gray-200 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
                                    Pick from screen
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Row 2: Preset circles --}}
                    <div class="flex items-center gap-2 flex-wrap">
                        @foreach(['#059669','#2563eb','#7c3aed','#dc2626','#d97706','#0891b2','#db2777','#4f46e5'] as $hex)
                        <div @click="color = '{{ $hex }}'"
                             :class="color === '{{ $hex }}' ? 'ring-2 ring-offset-2 ring-gray-400 dark:ring-gray-500 scale-110' : 'hover:scale-110'"
                             class="w-7 h-7 rounded-full cursor-pointer transition-all duration-150 shadow-sm flex-shrink-0"
                             style="background:{{ $hex }}"></div>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="form-label">Login Page Style</label>
                    <select name="login_background_style" class="form-input w-full text-sm">
                        <option value="gradient" {{ $config['login_background_style'] === 'gradient' ? 'selected' : '' }}>Animated Gradient (default)</option>
                        <option value="solid" {{ $config['login_background_style'] === 'solid' ? 'selected' : '' }}>Solid Color</option>
                        <option value="image" {{ $config['login_background_style'] === 'image' ? 'selected' : '' }}>Custom Image</option>
                    </select>
                    <div class="mt-3">
                        <label class="form-label">Background Image</label>
                        <input type="file" name="login_background_image" accept="image/*" class="form-input w-full text-sm">
                        <p class="text-[10px] text-gray-400 mt-1">Used when style = "Custom Image"</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ⑫ System --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="s-icon-badge" style="background:#f3f4f6"><svg style="color:#6b7280" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">System</h3>
            </div>
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label">Timezone</label>
                        <select name="school_timezone" class="form-input w-full text-sm">
                            @foreach($timezones as $tz)
                            <option value="{{ $tz }}" {{ $config['school_timezone'] === $tz ? 'selected' : '' }}>{{ $tz }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Date Format</label>
                        <select name="date_format" class="form-input w-full text-sm">
                            <option value="d/m/Y" {{ $config['date_format'] === 'd/m/Y' ? 'selected' : '' }}>20/06/2026 (dd/mm/yyyy)</option>
                            <option value="m/d/Y" {{ $config['date_format'] === 'm/d/Y' ? 'selected' : '' }}>06/20/2026 (mm/dd/yyyy)</option>
                            <option value="Y-m-d" {{ $config['date_format'] === 'Y-m-d' ? 'selected' : '' }}>2026-06-20 (ISO)</option>
                            <option value="d M Y" {{ $config['date_format'] === 'd M Y' ? 'selected' : '' }}>20 Jun 2026</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Academic Year Format</label>
                        <select name="academic_year_format" class="form-input w-full text-sm">
                            <option value="slash" {{ $config['academic_year_format'] === 'slash' ? 'selected' : '' }}>2024/2025</option>
                            <option value="dash" {{ $config['academic_year_format'] === 'dash' ? 'selected' : '' }}>2024-2025</option>
                            <option value="single" {{ $config['academic_year_format'] === 'single' ? 'selected' : '' }}>2025 (single year)</option>
                        </select>
                    </div>
                </div>
                <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <label class="sw"><input type="checkbox" name="maintenance_mode" value="1" {{ $config['maintenance_mode'] ? 'checked' : '' }}><span class="sw-track"></span></label>
                        <div>
                            <p class="text-sm font-bold text-amber-800 dark:text-amber-300">Maintenance Mode</p>
                            <p class="text-[10px] text-amber-600 dark:text-amber-400">Disable student & parent portals with a custom message</p>
                        </div>
                    </label>
                    <textarea name="maintenance_message" rows="2" class="form-input w-full text-sm mt-3" placeholder="The portal is currently undergoing maintenance...">{{ $config['maintenance_message'] }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="s-save-btn btn-primary px-8">
                <span class="s-save-text">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Save Configuration
                </span>
                <span class="s-save-loading">
                    <svg class="w-4 h-4 s-spinner" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="rgba(255,255,255,.3)" stroke-width="3" fill="none"/><path d="M12 2a10 10 0 0110 10" stroke="#fff" stroke-width="3" stroke-linecap="round" fill="none"/></svg>
                    Saving...
                </span>
                <span class="s-save-done">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Saved!
                </span>
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
function settingsPage() {
    return {
        toast: { show: false, message: '', type: 'success' },
        saving: false,
        saved: false,
        dirty: false,
        init() {
            this.$nextTick(() => {
                const form = this.$el.querySelector('form');
                if (form) {
                    form.addEventListener('input', () => { this.dirty = true; this.saved = false; });
                    form.addEventListener('change', () => { this.dirty = true; this.saved = false; });
                }
            });
        },
        showToast(msg, type = 'success') { this.toast = { show: true, message: msg, type }; setTimeout(() => this.toast.show = false, 4000); },
        async submitForm(event) {
            const form = event.target;
            this.saving = true;
            const btn = form.querySelector('.s-save-btn, button[type="submit"]');
            if (btn) btn.classList.add('saving');
            try {
                const res = await fetch(form.getAttribute('action') || form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    this.saving = false;
                    this.saved = true;
                    this.dirty = false;
                    if (btn) { btn.classList.remove('saving'); btn.classList.add('saved'); }
                    this.showToast(data.message || 'Saved.', 'success');
                    setTimeout(() => { this.saved = false; if (btn) btn.classList.remove('saved'); }, 2000);
                } else {
                    this.saving = false;
                    if (btn) btn.classList.remove('saving');
                    this.showToast(data.message || 'Something went wrong.', 'error');
                }
            } catch (e) {
                this.saving = false;
                if (btn) btn.classList.remove('saving');
                this.showToast('Network error. Please try again.', 'error');
            }
        }
    };
}
</script>
@endpush
@endsection
