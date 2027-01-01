@extends('layouts.app')
@section('page_title', 'Library Settings')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Settings</span>
@endsection

@section('content')
<div class="space-y-5" x-data="librarySettingsPage()" x-init="init()">

    {{-- Header + unsaved indicator --}}
    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Library Settings</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Lending policy, fines, and overdue reminders</p>
            </div>
        </div>
        <div x-show="isDirty" x-cloak class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-900/40">
            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
            <span class="text-[11px] font-semibold text-amber-700 dark:text-amber-400">Unsaved changes</span>
        </div>
    </div>

    {{-- Block warning --}}
    <div x-show="form.library_block_on_unpaid_fine !== 'true'" x-cloak
         class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-amber-50 dark:bg-amber-900/10 border border-amber-200 dark:border-amber-900/40">
        <svg class="w-4 h-4 text-amber-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        <p class="text-xs font-semibold text-amber-700 dark:text-amber-400">
            Fine block is <b>OFF</b> — students with unpaid fines can still borrow books. Enable below to enforce the policy.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-4">

        {{-- Section 1: Lending Policy --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] bg-gray-50 dark:bg-gray-700/30">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0" style="background:color-mix(in srgb, var(--primary) 15%, white)">
                    <svg class="w-4 h-4" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Lending Policy</h3>
                    <p class="text-[11px] text-gray-400">Borrow duration and per-student limits</p>
                </div>
                <div class="ml-auto">
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full" style="background:color-mix(in srgb, var(--primary) 12%, white);color:var(--primary)" x-text="form.library_max_borrow_days + ' days · ' + form.library_max_books_per_student + ' book limit'"></span>
                </div>
            </div>
            <div class="p-5 space-y-5">
                {{-- Max borrow days --}}
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Max Borrow Days</label>
                        <span class="text-sm font-bold text-gray-900 dark:text-white" x-text="form.library_max_borrow_days + ' days'"></span>
                    </div>
                    <input type="range" x-model.number="form.library_max_borrow_days" min="1" max="90" step="1"
                           class="w-full h-2 rounded-lg appearance-none cursor-pointer" style="accent-color:var(--primary)">
                    <div class="flex justify-between text-[10px] text-gray-400">
                        <span>1 day</span><span>14</span><span>30</span><span>60</span><span>90 days</span>
                    </div>
                    <input type="number" x-model.number="form.library_max_borrow_days" min="1" max="90"
                           class="form-input w-full text-sm" :class="errors.library_max_borrow_days ? 'border-red-400' : ''">
                    <p x-show="errors.library_max_borrow_days" x-text="errors.library_max_borrow_days" class="text-[11px] text-red-500"></p>
                </div>
                <div class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs" style="background:color-mix(in srgb, var(--primary) 8%, white);color:var(--primary)">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>A book borrowed today is due back <b x-text="dueDateLabel"></b>.</span>
                </div>

                <div class="border-t border-gray-100 dark:border-white/[0.06]"></div>

                {{-- Max books per student --}}
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Max Books Per Student</label>
                        <span class="text-sm font-bold text-gray-900 dark:text-white" x-text="form.library_max_books_per_student + ' books'"></span>
                    </div>
                    <input type="range" x-model.number="form.library_max_books_per_student" min="1" max="20" step="1"
                           class="w-full h-2 rounded-lg appearance-none cursor-pointer" style="accent-color:var(--primary)">
                    <div class="flex justify-between text-[10px] text-gray-400">
                        <span>1</span><span>3</span><span>5</span><span>10</span><span>20 books</span>
                    </div>
                    <input type="number" x-model.number="form.library_max_books_per_student" min="1" max="20"
                           class="form-input w-full text-sm" :class="errors.library_max_books_per_student ? 'border-red-400' : ''">
                    <p x-show="errors.library_max_books_per_student" x-text="errors.library_max_books_per_student" class="text-[11px] text-red-500"></p>
                </div>
            </div>
        </div>

        {{-- Section 2: Fines & Renewals --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] bg-gray-50 dark:bg-gray-700/30">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center bg-red-100 dark:bg-red-900/30 flex-shrink-0">
                    <svg class="w-4 h-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Fines & Renewals</h3>
                    <p class="text-[11px] text-gray-400">Overdue charges and renewal allowances</p>
                </div>
                <div class="ml-auto">
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full"
                          :class="form.library_block_on_unpaid_fine === 'true' ? 'bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-500'">
                        <span x-text="form.library_block_on_unpaid_fine === 'true' ? 'Block active' : 'Block OFF'"></span>
                    </span>
                </div>
            </div>
            <div class="p-5 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Fine per day --}}
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Fine Per Day ({{ $currency }})</label>
                        <input type="number" x-model.number="form.library_fine_per_day" step="0.01" min="0"
                               class="form-input w-full text-sm" :class="errors.library_fine_per_day ? 'border-red-400' : ''">
                        <p class="text-[11px] text-gray-400">Daily fine charged when overdue</p>
                        <p x-show="errors.library_fine_per_day" x-text="errors.library_fine_per_day" class="text-[11px] text-red-500"></p>
                    </div>
                    {{-- Block on unpaid fine --}}
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Block on Unpaid Fine</label>
                        <select x-model="form.library_block_on_unpaid_fine" class="form-input w-full text-sm">
                            <option value="true">Yes — block borrowing</option>
                            <option value="false">No — allow borrowing</option>
                        </select>
                        <p class="text-[11px] text-gray-400">Prevents borrowing until fines are cleared</p>
                    </div>
                    {{-- Clearance before leaving --}}
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Clearance Before Leaving</label>
                        <select x-model="form.library_clearance_required" class="form-input w-full text-sm">
                            <option value="false">Warn only</option>
                            <option value="true">Required — block graduate / withdraw / transfer</option>
                        </select>
                        <p class="text-[11px] text-gray-400">Students with books out or unpaid fines. See Library › Clearance.</p>
                    </div>
                    {{-- Max renewals --}}
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Max Renewals</label>
                        <input type="number" x-model.number="form.library_max_renewals" min="0" max="10"
                               class="form-input w-full text-sm" :class="errors.library_max_renewals ? 'border-red-400' : ''">
                        <p class="text-[11px] text-gray-400">Times a borrowing can be extended (0 = no renewals)</p>
                        <p x-show="errors.library_max_renewals" x-text="errors.library_max_renewals" class="text-[11px] text-red-500"></p>
                    </div>
                    {{-- Renewal days --}}
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Renewal Extension (Days)</label>
                        <input type="number" x-model.number="form.library_renew_days" min="1" max="30"
                               class="form-input w-full text-sm" :class="errors.library_renew_days ? 'border-red-400' : ''">
                        <p class="text-[11px] text-gray-400">Days added to due date per renewal</p>
                        <p x-show="errors.library_renew_days" x-text="errors.library_renew_days" class="text-[11px] text-red-500"></p>
                    </div>
                </div>
                <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-red-50 dark:bg-red-900/10 text-xs text-red-700 dark:text-red-400">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>A book 7 days overdue costs <b x-text="'{{ $currency }} ' + sevenDayFine"></b> in fines. Renewals add <b x-text="form.library_renew_days + ' days'"></b> each. <a href="{{ route('admin.library.fines') }}" class="underline font-bold">View Fines →</a></span>
                </div>
            </div>
        </div>

        {{-- Section 3: Overdue Reminders --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] bg-gray-50 dark:bg-gray-700/30">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center bg-amber-100 dark:bg-amber-900/30 flex-shrink-0">
                    <svg class="w-4 h-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Overdue Reminder Schedule</h3>
                    <p class="text-[11px] text-gray-400">Auto-notify guardians at configurable intervals</p>
                </div>
                <div class="ml-auto">
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400"
                          x-text="reminderDays.length ? reminderDays.length + ' trigger' + (reminderDays.length !== 1 ? 's' : '') : 'No triggers'"></span>
                </div>
            </div>
            <div class="p-5 space-y-4">
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Days After Due Date <span class="text-gray-400 font-normal">(comma-separated)</span></label>
                    <input type="text" x-model="form.library_overdue_reminder_days" placeholder="3,7,14"
                           class="form-input w-full text-sm" :class="errors.library_overdue_reminder_days ? 'border-red-400' : ''">
                    <p x-show="errors.library_overdue_reminder_days" x-text="errors.library_overdue_reminder_days" class="text-[11px] text-red-500"></p>
                </div>
                <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-amber-50 dark:bg-amber-900/10 text-xs text-amber-700 dark:text-amber-400">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>
                        <template x-if="reminderDays.length">
                            <span>Guardians are messaged at <b x-text="reminderDays.join(', ')"></b> day(s) overdue — once per threshold, never repeated. Runs daily at 8am.</span>
                        </template>
                        <template x-if="!reminderDays.length">
                            <span>No reminder triggers set — guardians won't receive automatic overdue alerts.</span>
                        </template>
                    </span>
                </div>
            </div>
        </div>

        {{-- Save --}}
        <button type="button" @click="submit()" :disabled="saving"
                class="w-full inline-flex items-center justify-center gap-2 text-sm font-bold py-3.5 rounded-xl text-white shadow-sm transition-all disabled:opacity-60"
                style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg x-show="!saving" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <svg x-show="saving" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
            <span x-show="!saving">Save Settings</span>
            <span x-show="saving">Saving…</span>
        </button>
    </div>

    {{-- Sidebar --}}
    <div class="space-y-4">

        {{-- Current state --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 space-y-4">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Current State</h3>
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-500">Active borrowings</span>
                    <span class="text-xs font-bold {{ $currentState['active_borrowings'] > 0 ? 'text-gray-900 dark:text-white' : 'text-gray-400' }}">{{ $currentState['active_borrowings'] }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-500">Currently overdue</span>
                    <a href="{{ route('admin.library.overdue') }}" class="text-xs font-bold {{ $currentState['overdue_count'] > 0 ? 'text-red-500' : 'text-gray-400' }} hover:underline">{{ $currentState['overdue_count'] }}</a>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-500">Unpaid fines</span>
                    <a href="{{ route('admin.library.fines') }}" class="text-xs font-bold {{ $currentState['unpaid_fines'] > 0 ? 'text-amber-600' : 'text-gray-400' }} hover:underline">{{ $currency }} {{ number_format($currentState['unpaid_fines'], 2) }}</a>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-500">Active books</span>
                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300">{{ number_format($currentState['total_books']) }}</span>
                </div>
            </div>
        </div>

        {{-- How it works --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 space-y-3">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">How It Works</h3>
            <ul class="space-y-2.5 text-xs text-gray-500 dark:text-gray-400">
                <li class="flex gap-2"><span class="flex-shrink-0 w-4 h-4 rounded-full flex items-center justify-center text-[9px] font-bold text-white" style="background:var(--primary)">1</span>All limits are enforced server-side — a librarian cannot bypass them by editing the page.</li>
                <li class="flex gap-2"><span class="flex-shrink-0 w-4 h-4 rounded-full bg-red-100 dark:bg-red-900/30 text-red-500 font-bold flex items-center justify-center text-[9px]">2</span>Fine accrual runs nightly. The block gate is checked live at every borrow attempt.</li>
                <li class="flex gap-2"><span class="flex-shrink-0 w-4 h-4 rounded-full bg-amber-100 dark:bg-amber-900/30 text-amber-500 font-bold flex items-center justify-center text-[9px]">3</span>Reminders fire once per guardian per threshold — never sent twice for the same overdue event.</li>
            </ul>
        </div>

        {{-- Quick links --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 space-y-2">
            <h3 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Affected Pages</h3>
            <a href="{{ route('admin.library.overdue') }}" class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 hover:text-red-500 dark:hover:text-red-400 py-1.5 transition-colors">
                <svg class="w-3.5 h-3.5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Overdue Books
            </a>
            <a href="{{ route('admin.library.fines') }}" class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 hover:text-amber-600 dark:hover:text-amber-400 py-1.5 transition-colors">
                <svg class="w-3.5 h-3.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Fines Report
            </a>
            <a href="{{ route('admin.library.issue') }}" class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 py-1.5 transition-colors" style="color:inherit" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color=''">
                <svg class="w-3.5 h-3.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                Issue / Return
            </a>
            <a href="{{ route('admin.library.stock-audits') }}" class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-emerald-400 py-1.5 transition-colors">
                <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7l2 2 4-4"/></svg>
                Stock Audits
            </a>
        </div>
    </div>
    </div>
</div>

<script>
function librarySettingsPage() {
    const saved = @json($settings);
    return {
        currency: @json($currency),
        form: { ...saved },
        saved: { ...saved },
        errors: {},
        saving: false,

        get isDirty() {
            return JSON.stringify(this.form) !== JSON.stringify(this.saved);
        },

        init() {
            this.form.library_max_borrow_days       = parseInt(this.form.library_max_borrow_days) || 14;
            this.form.library_fine_per_day          = parseFloat(this.form.library_fine_per_day) || 0;
            this.form.library_max_books_per_student = parseInt(this.form.library_max_books_per_student) || 3;
            this.form.library_max_renewals          = parseInt(this.form.library_max_renewals) || 0;
            this.form.library_renew_days            = parseInt(this.form.library_renew_days) || 7;
            this.saved = { ...this.form };

            window.addEventListener('beforeunload', (e) => {
                if (this.isDirty) { e.preventDefault(); e.returnValue = ''; }
            });
        },

        get dueDateLabel() {
            const d = new Date();
            d.setDate(d.getDate() + (parseInt(this.form.library_max_borrow_days) || 0));
            return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
        },

        get sevenDayFine() {
            return (7 * (parseFloat(this.form.library_fine_per_day) || 0)).toFixed(2);
        },

        get reminderDays() {
            return (this.form.library_overdue_reminder_days || '')
                .split(',').map(s => s.trim()).filter(s => /^\d+$/.test(s));
        },

        submit() {
            this.saving = true;
            this.errors = {};
            fetch('{{ route('admin.library.settings.update') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ ...this.form, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    if (ok) {
                        this.saved = { ...this.form };
                        window._toast(data.message, 'success');
                    } else {
                        if (data.errors) {
                            this.errors = Object.fromEntries(Object.entries(data.errors).map(([k, v]) => [k, v[0]]));
                        }
                        window._toast(data.message || 'Please fix the highlighted fields.', 'error');
                    }
                })
                .catch(() => { this.saving = false; window._toast('Could not save settings.', 'error'); });
        },
    };
}
</script>
@endsection
