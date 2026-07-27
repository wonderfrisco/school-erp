@extends('layouts.app')
@include('admin.settings._styles')
@section('page_title', 'Notification Settings')

@section('breadcrumb')
<a href="{{ route('admin.settings.index') }}" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">Settings</a>
<span class="mx-2 text-gray-300">/</span>
<span class="text-gray-700 dark:text-gray-300">Notifications & Thresholds</span>
@endsection

@section('content')
@include('admin.settings._nav')
<div x-data="settingsPage()" class="settings-wrap space-y-6">

    {{-- Toast --}}
    <div x-show="toast.show" x-cloak
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 translate-y-2"
         class="fixed bottom-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-xl shadow-xl text-sm font-semibold max-w-sm"
         :class="toast.type === 'success' ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white'">
        <span x-text="toast.message"></span>
        <button @click="toast.show=false" class="ml-1 opacity-70 hover:opacity-100"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
    </div>

    {{-- Header --}}
    <div class="flex items-center gap-4">
        <div class="w-11 h-11 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed)">
            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Notifications & Thresholds</h1>
            <p class="text-xs text-gray-400">Configure which events trigger notifications and system thresholds</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.notifications.update') }}" @submit.prevent="submitForm($event)">
        @csrf

        {{-- ① Notification Channels --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Notification Channels</h3>
                <p class="text-xs text-gray-400 mt-0.5">Choose which events send SMS and/or email to parents</p>
            </div>
            <div class="p-6">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                            <th class="text-left pb-3">Event</th>
                            <th class="text-center pb-3 w-20">SMS</th>
                            <th class="text-center pb-3 w-20">Email</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 dark:divide-slate-700/50">
                        @foreach([
                            ['Discipline Record', 'discipline', 'When a student receives a discipline record'],
                            ['Fee Payment Confirmation', 'fee_payment', 'When an online fee payment is confirmed'],
                            ['Low Attendance Alert', 'attendance', 'When attendance drops below threshold'],
                            ['Sick Bay Admission', 'health_admission', 'When a student is admitted to sick bay'],
                            ['Results Published', 'results', 'When report cards are published'],
                        ] as [$label, $key, $desc])
                        <tr>
                            <td class="py-3">
                                <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $label }}</p>
                                <p class="text-[11px] text-gray-400 mt-0.5">{{ $desc }}</p>
                            </td>
                            <td class="text-center py-3">
                                @if($key !== 'health_admission' || $key === 'health_admission')
                                <label class="sw">
                                    <input type="checkbox" name="notify_{{ $key }}_sms" value="1"
                                           {{ $notifSettings["notify_{$key}_sms"] ?? false ? 'checked' : '' }}>
                                    <span class="sw-track"></span>
                                </label>
                                @else <span class="text-gray-300">—</span> @endif
                            </td>
                            <td class="text-center py-3">
                                @if($key !== 'health_admission')
                                <label class="sw">
                                    <input type="checkbox" name="notify_{{ $key }}_email" value="1"
                                           {{ $notifSettings["notify_{$key}_email"] ?? false ? 'checked' : '' }}>
                                    <span class="sw-track"></span>
                                </label>
                                @else <span class="text-gray-300">—</span> @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ② Attendance Thresholds --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="w-2 h-2 rounded-full bg-blue-500"></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Attendance Thresholds</h3>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="form-label">Consecutive Absence Alert</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="absence_threshold" value="{{ $notifSettings['absence_threshold'] }}" min="1" max="30" class="form-input w-24 text-sm text-center">
                        <span class="text-xs text-gray-400">days in a row → trigger alert</span>
                    </div>
                </div>
                <div>
                    <label class="form-label">Low Attendance Threshold</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="low_attendance_pct" value="{{ $notifSettings['low_attendance_pct'] }}" min="50" max="100" class="form-input w-24 text-sm text-center">
                        <span class="text-xs text-gray-400">% → flag student</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ③ Health & Library --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="w-2 h-2 rounded-full bg-emerald-500"></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Health & Library</h3>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="form-label">Sick Bay Capacity</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="sick_bay_capacity" value="{{ $notifSettings['sick_bay_capacity'] }}" min="1" max="100" class="form-input w-24 text-sm text-center">
                        <span class="text-xs text-gray-400">beds</span>
                    </div>
                </div>
                <div>
                    <label class="form-label">Max Borrow Days</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="library_max_borrow_days" value="{{ $notifSettings['library_max_borrow_days'] }}" min="1" max="90" class="form-input w-24 text-sm text-center">
                        <span class="text-xs text-gray-400">days</span>
                    </div>
                </div>
                <div>
                    <label class="form-label">Library Fine Rate</label>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-400">{{ school_currency() }}</span>
                        <input type="number" name="library_fine_per_day" value="{{ $notifSettings['library_fine_per_day'] }}" min="0" max="100" step="0.10" class="form-input w-24 text-sm text-center">
                        <span class="text-xs text-gray-400">per day</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary px-8">Save Settings</button>
        </div>
    </form>
</div>

{{-- ── Birthday Messages ── --}}
@php
    $school = current_school();
    $birthdaySmsEnabled       = $school->getSetting('birthday_sms_enabled', 'false') === 'true';
    $birthdayWaEnabled        = $school->getSetting('birthday_whatsapp_enabled', 'false') === 'true';
    $birthdaySmsTemplate      = $school->getSetting('birthday_sms_template', 'Happy Birthday {student_name}! Wishing you a wonderful day from all of us at {school_name}.');
    $birthdayWaTemplate       = $school->getSetting('birthday_whatsapp_template', '');
@endphp
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden" x-data="settingsPage()">

    {{-- Toast --}}
    <div x-show="toast.show" x-transition
         class="fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl shadow-lg text-sm font-semibold text-white"
         :class="toast.type === 'success' ? 'bg-emerald-600' : 'bg-red-600'"
         x-text="toast.message"></div>

    <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60">
        <p class="text-sm font-semibold text-gray-900 dark:text-white">Birthday Messages</p>
        <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">
            Automatically send greetings to students on their birthday (runs daily at 07:00)
        </p>
    </div>

    <form action="{{ route('admin.settings.birthday') }}" method="POST" class="px-6 py-5 space-y-5"
          @submit.prevent="submitForm($event)">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-gray-800 dark:text-slate-200">Send via SMS</p>
                    <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">Uses the school's configured SMS gateway</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="birthday_sms_enabled" value="1" class="sr-only peer"
                           {{ $birthdaySmsEnabled ? 'checked' : '' }}>
                    <div class="w-11 h-6 bg-gray-200 peer-focus:ring-2 peer-focus:ring-emerald-500 dark:bg-gray-700 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                </label>
            </div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-gray-800 dark:text-slate-200">Send via WhatsApp</p>
                    <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">Requires WhatsApp API configured in Integrations</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="birthday_whatsapp_enabled" value="1" class="sr-only peer"
                           {{ $birthdayWaEnabled ? 'checked' : '' }}>
                    <div class="w-11 h-6 bg-gray-200 peer-focus:ring-2 peer-focus:ring-emerald-500 dark:bg-gray-700 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                </label>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">
                SMS Template
            </label>
            <textarea name="birthday_sms_template" rows="3" maxlength="500"
                      class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none">{{ $birthdaySmsTemplate }}</textarea>
            <p class="text-xs text-gray-400 mt-1">
                Placeholders: <code class="bg-gray-100 dark:bg-slate-800 px-1 rounded">{student_name}</code>
                <code class="bg-gray-100 dark:bg-slate-800 px-1 rounded">{first_name}</code>
                <code class="bg-gray-100 dark:bg-slate-800 px-1 rounded">{school_name}</code>
            </p>
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">
                WhatsApp Template Name
            </label>
            <input type="text" name="birthday_whatsapp_template" value="{{ $birthdayWaTemplate }}"
                   placeholder="e.g. birthday_greeting"
                   class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <p class="text-xs text-gray-400 mt-1">
                Must be an approved template in your Meta WhatsApp Business account. Parameters: 1 = first name, 2 = school name.
            </p>
        </div>

        <div class="flex justify-end">
            <button type="submit"
                    class="text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl transition-colors">
                Save Birthday Settings
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
function settingsPage() {
    return {
        toast: { show: false, message: '', type: 'success' },
        showToast(msg, type = 'success') { this.toast = { show: true, message: msg, type }; setTimeout(() => this.toast.show = false, 4000); },
        async submitForm(event) {
            const form = event.target;
            const res = await fetch(form.getAttribute('action') || form.action, {
                method: (form.getAttribute('method') || 'POST').toUpperCase(),
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.success) this.showToast(data.message || 'Saved.', 'success');
            else this.showToast(data.message || 'Something went wrong.', 'error');
        }
    };
}
</script>
@endpush
@endsection
