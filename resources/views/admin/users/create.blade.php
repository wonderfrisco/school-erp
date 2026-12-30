@extends('layouts.app')
@section('page_title', 'Create User')
@section('breadcrumb')
    <a href="{{ route('admin.users.index') }}" class="hover:text-emerald-600">Users</a>
    <span class="mx-2">/</span><span class="text-gray-700 dark:text-gray-300">Create</span>
@endsection

@push('styles')
<style>
/* ── Toggle switch ── */
.toggle-wrap{position:relative;display:inline-flex;align-items:center;cursor:pointer;user-select:none}
.toggle-wrap input{position:absolute;opacity:0;width:0;height:0}
.toggle-track{width:42px;height:24px;border-radius:99px;background:#d1d5db;transition:background .2s;flex-shrink:0}
.dark .toggle-track{background:#374151}
.toggle-wrap input:checked ~ .toggle-track{background:#059669}
.toggle-thumb{position:absolute;left:3px;top:3px;width:18px;height:18px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.2);transition:transform .2s}
.toggle-wrap input:checked ~ .toggle-track .toggle-thumb{transform:translateX(18px)}

/* ── Strength segments ── */
.strength-seg{flex:1;height:4px;border-radius:99px;background:#e5e7eb;transition:background .25s}
.dark .strength-seg{background:#374151}

/* ── Input with icon ── */
.inp-icon-wrap{position:relative}
.inp-icon-wrap .inp-icon{position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;color:#9ca3af;width:16px;height:16px}
.inp-icon-wrap input,.inp-icon-wrap select{padding-left:36px}

/* ── Role card ── */
.role-card{position:relative;display:flex;align-items:flex-start;gap:12px;padding:14px 14px;border:1.5px solid;border-radius:12px;cursor:pointer;transition:all .15s;overflow:hidden}
.role-card::before{content:'';position:absolute;inset:0;opacity:0;transition:opacity .15s;border-radius:10px}
.role-card:hover::before{opacity:.04;background:currentColor}
.role-card input{position:absolute;opacity:0;width:0;height:0}
.role-card .role-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;margin-top:4px;border:2px solid transparent;transition:all .15s}
.role-card:has(input:checked) .role-dot{border-color:transparent}

/* ── Section number badge ── */
.sec-num{width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0}
</style>
@endpush

@section('content')

@php
$roleColors = [
    'super_admin'           => ['dot'=>'#ef4444','border'=>'#fecaca','chk'=>'border-red-200    dark:border-red-500/30',  'sel'=>'bg-red-50    dark:bg-red-500/10',   'badge'=>'bg-red-100    text-red-700    dark:bg-red-500/15    dark:text-red-400'],
    'school_admin'          => ['dot'=>'#8b5cf6','border'=>'#ddd6fe','chk'=>'border-violet-200 dark:border-violet-500/30','sel'=>'bg-violet-50 dark:bg-violet-500/10','badge'=>'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-400'],
    'headmaster'            => ['dot'=>'#6366f1','border'=>'#c7d2fe','chk'=>'border-indigo-200 dark:border-indigo-500/30','sel'=>'bg-indigo-50 dark:bg-indigo-500/10','badge'=>'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-400'],
    'assistant_headmaster'  => ['dot'=>'#3b82f6','border'=>'#bfdbfe','chk'=>'border-blue-200   dark:border-blue-500/30',  'sel'=>'bg-blue-50   dark:bg-blue-500/10',  'badge'=>'bg-blue-100   text-blue-700   dark:bg-blue-500/15   dark:text-blue-400'],
    'hod'                   => ['dot'=>'#22c55e','border'=>'#bbf7d0','chk'=>'border-green-200  dark:border-green-500/30', 'sel'=>'bg-green-50  dark:bg-green-500/10', 'badge'=>'bg-green-100  text-green-700  dark:bg-green-500/15  dark:text-green-400'],
    'class_teacher'         => ['dot'=>'#0ea5e9','border'=>'#bae6fd','chk'=>'border-sky-200    dark:border-sky-500/30',   'sel'=>'bg-sky-50    dark:bg-sky-500/10',   'badge'=>'bg-sky-100    text-sky-700    dark:bg-sky-500/15    dark:text-sky-400'],
    'subject_teacher'       => ['dot'=>'#14b8a6','border'=>'#99f6e4','chk'=>'border-teal-200   dark:border-teal-500/30',  'sel'=>'bg-teal-50   dark:bg-teal-500/10',  'badge'=>'bg-teal-100   text-teal-700   dark:bg-teal-500/15   dark:text-teal-400'],
    'librarian'             => ['dot'=>'#f59e0b','border'=>'#fde68a','chk'=>'border-amber-200  dark:border-amber-500/30', 'sel'=>'bg-amber-50  dark:bg-amber-500/10', 'badge'=>'bg-amber-100  text-amber-700  dark:bg-amber-500/15  dark:text-amber-400'],
    'storekeeper'           => ['dot'=>'#78716c','border'=>'#d6d3d1','chk'=>'border-stone-200  dark:border-stone-500/30', 'sel'=>'bg-stone-50  dark:bg-stone-500/10', 'badge'=>'bg-stone-100  text-stone-700  dark:bg-stone-500/15  dark:text-stone-400'],
    'parent_guardian'       => ['dot'=>'#06b6d4','border'=>'#a5f3fc','chk'=>'border-cyan-200   dark:border-cyan-500/30',  'sel'=>'bg-cyan-50   dark:bg-cyan-500/10',  'badge'=>'bg-cyan-100   text-cyan-700   dark:bg-cyan-500/15   dark:text-cyan-400'],
    'student'               => ['dot'=>'#a855f7','border'=>'#e9d5ff','chk'=>'border-purple-200 dark:border-purple-500/30','sel'=>'bg-purple-50 dark:bg-purple-500/10','badge'=>'bg-purple-100 text-purple-700 dark:bg-purple-500/15 dark:text-purple-400'],
    'default'               => ['dot'=>'#6b7280','border'=>'#e5e7eb','chk'=>'border-gray-200   dark:border-white/10',     'sel'=>'bg-gray-50   dark:bg-white/5',      'badge'=>'bg-gray-100   text-gray-700   dark:bg-white/10      dark:text-gray-300'],
];
$rc = fn($role) => $roleColors[$role->name] ?? $roleColors['default'];
@endphp

<div class="max-w-5xl"
     x-data="userCreate()"
     x-init="init()">

    {{-- Page header --}}
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.users.index') }}"
               class="w-8 h-8 rounded-lg border border-gray-200 dark:border-white/10 flex items-center justify-center text-gray-500 hover:text-gray-700 dark:hover:text-white hover:bg-gray-50 dark:hover:bg-white/5 transition-all">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">Create User</h1>
                <p class="text-xs text-gray-400 mt-0.5">Add a new staff, parent, or student account</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        {{-- ── LEFT: Form ── --}}
        <div class="lg:col-span-2 space-y-5">
            <form method="POST" action="{{ route('admin.users.store') }}" id="createUserForm">
                @csrf

                {{-- ── SECTION 1: Account Info ── --}}
                <div class="card p-0 overflow-hidden">
                    <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 dark:border-white/5">
                        <div class="sec-num bg-emerald-100 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-400">1</div>
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Account Information</h2>
                            <p class="text-xs text-gray-400">Basic profile and contact details</p>
                        </div>
                    </div>
                    <div class="px-6 py-5 space-y-4">

                        {{-- Staff auto-fill --}}
                        @if($staff->count())
                        <div x-data="staffSearch(@js($staff), @js((int) old('staff_id', request('staff_id'))))" class="relative">
                            <label class="form-label flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                                Link to existing staff
                                <span class="text-gray-400 font-normal text-xs">— optional, auto-fills all fields</span>
                            </label>
                            <div class="relative">
                                <input type="text" x-model="query" @input="open=true" @focus="open=query.length>0" @click.outside="open=false"
                                       placeholder="Search staff by name or number…"
                                       class="form-input w-full pl-10 pr-8"
                                       :class="selected ? 'border-emerald-400 bg-emerald-50 dark:bg-emerald-500/10' : ''">
                                <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                <button x-show="selected" type="button" @click="clear()"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-gray-200 dark:bg-white/15 hover:bg-gray-300 dark:hover:bg-white/25 flex items-center justify-center text-gray-500 text-xs transition-all">×</button>
                            </div>
                            <div x-show="open && filtered.length" x-cloak
                                 class="absolute z-20 w-full mt-1.5 bg-white dark:bg-slate-800 border border-gray-200 dark:border-white/10 rounded-xl shadow-2xl overflow-hidden max-h-56 overflow-y-auto">
                                <div class="px-3 py-1.5 text-xs text-gray-400 font-medium border-b border-gray-100 dark:border-white/5">
                                    <span x-text="filtered.length"></span> staff found
                                </div>
                                <template x-for="s in filtered.slice(0,8)" :key="s.id">
                                    <button type="button" @click="pick(s)"
                                            class="w-full flex items-center gap-3 px-4 py-3 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 text-left transition-colors border-b border-gray-50 dark:border-white/3 last:border-0">
                                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-400 to-emerald-700 flex items-center justify-center text-white text-sm font-bold flex-shrink-0 shadow-sm"
                                             x-text="s.full_name.charAt(0).toUpperCase()"></div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="s.full_name"></p>
                                            <p class="text-xs text-gray-400 truncate" x-text="[s.staff_number, s.email].filter(Boolean).join(' · ')"></p>
                                        </div>
                                        <svg class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </button>
                                </template>
                            </div>
                            <input type="hidden" name="staff_id" :value="selected?.id ?? ''">
                            <div x-show="selected" x-cloak
                                 class="mt-2 flex items-center gap-2 text-xs text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-lg px-3 py-1.5">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Linked to <strong class="mx-0.5" x-text="selected?.full_name"></strong> — fields auto-filled
                            </div>
                        </div>
                        @endif

                        {{-- Full Name --}}
                        <div>
                            <label class="form-label">Full Name <span class="text-red-500">*</span></label>
                            <div class="inp-icon-wrap">
                                <svg class="inp-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <input type="text" name="name" id="inp_name" required
                                       value="{{ old('name') }}"
                                       x-model="name"
                                       @input="onNameInput($event.target.value)"
                                       class="form-input w-full" placeholder="e.g. John Kwame Mensah">
                            </div>
                            @error('name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Email + Username with live availability check --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                            {{-- Email --}}
                            <div x-data="availCheck('email')">
                                <label class="form-label">Email <span class="text-red-500">*</span></label>
                                <div class="inp-icon-wrap relative">
                                    <svg class="inp-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    <input type="email" name="email" id="inp_email" required
                                           value="{{ old('email') }}"
                                           x-model="$root.email"
                                           @input.debounce.600ms="check($event.target.value)"
                                           :class="{
                                               'border-emerald-400 dark:border-emerald-500 focus:ring-emerald-400': status === 'ok',
                                               'border-red-400    dark:border-red-500    focus:ring-red-400':     status === 'taken',
                                           }"
                                           class="form-input w-full pr-8" placeholder="john@school.edu.gh">
                                    {{-- Status icon --}}
                                    <div class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                        <svg x-show="status === 'checking'" class="w-4 h-4 text-gray-400 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                        <svg x-show="status === 'ok'" x-cloak class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <svg x-show="status === 'taken'" x-cloak class="w-4 h-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </div>
                                </div>
                                <div class="mt-1.5 h-5">
                                    <span x-show="status === 'ok'" x-cloak x-transition
                                          class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/30">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                        Available
                                    </span>
                                    <span x-show="status === 'taken'" x-cloak x-transition
                                          class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-0.5 rounded-full bg-red-50 text-red-600 border border-red-200 dark:bg-red-500/10 dark:text-red-400 dark:border-red-500/30">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                                        Already taken — try another
                                    </span>
                                </div>
                                @error('email')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                            </div>

                            {{-- Username --}}
                            <div x-data="availCheck('username')">
                                <label class="form-label">
                                    Username <span class="text-red-500">*</span>
                                    <span class="text-gray-400 font-normal text-xs ml-1">· auto-generated</span>
                                </label>
                                <div class="inp-icon-wrap relative">
                                    <svg class="inp-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                                    <input type="text" name="username" id="inp_username" required
                                           value="{{ old('username') }}"
                                           x-model="$root.username"
                                           @input.debounce.600ms="check($event.target.value)"
                                           :class="{
                                               'border-emerald-400 dark:border-emerald-500': status === 'ok',
                                               'border-red-400 dark:border-red-500':         status === 'taken',
                                           }"
                                           class="form-input w-full pr-8" placeholder="john.mensah">
                                    <div class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                        <svg x-show="status === 'checking'" class="w-4 h-4 text-gray-400 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                        <svg x-show="status === 'ok'" x-cloak class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <svg x-show="status === 'taken'" x-cloak class="w-4 h-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </div>
                                </div>
                                <div class="mt-1.5 h-5">
                                    <span x-show="status === 'ok'" x-cloak x-transition
                                          class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/30">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                        Available
                                    </span>
                                    <span x-show="status === 'taken'" x-cloak x-transition
                                          class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-0.5 rounded-full bg-red-50 text-red-600 border border-red-200 dark:bg-red-500/10 dark:text-red-400 dark:border-red-500/30">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                                        Already taken — try another
                                    </span>
                                </div>
                                @error('username')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        {{-- Phone --}}
                        <div>
                            <label class="form-label">Phone</label>
                            <div class="inp-icon-wrap">
                                <svg class="inp-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <input type="tel" name="phone" id="inp_phone"
                                       value="{{ old('phone') }}"
                                       class="form-input w-full" placeholder="0244 000 000">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── SECTION 2: Security ── --}}
                <div class="card p-0 overflow-hidden">
                    <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 dark:border-white/5">
                        <div class="sec-num bg-blue-100 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400">2</div>
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Security</h2>
                            <p class="text-xs text-gray-400">Default password policy</p>
                        </div>
                    </div>
                    <div class="px-6 py-5 space-y-3">
                        <div class="flex items-start gap-4 p-4 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25">
                            <div class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-500/20 flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">Default password will be set</p>
                                <p class="text-sm text-amber-700 dark:text-amber-400 mt-1">
                                    The account will be created with the password
                                    <code class="bg-amber-100 dark:bg-amber-500/20 px-1.5 py-0.5 rounded font-mono text-xs font-bold">password@123</code>
                                </p>
                                <div class="flex items-center gap-1.5 mt-2">
                                    <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                    <p class="text-xs text-amber-600 dark:text-amber-400 font-medium">User will be required to change this on first login</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── SECTION 3: Access & Role ── --}}
                <div class="card p-0 overflow-hidden"
                     x-data="roleSelector(@js(old('roles', $presetRoles)))">
                    <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 dark:border-white/5">
                        <div class="sec-num bg-violet-100 dark:bg-violet-500/15 text-violet-700 dark:text-violet-400">3</div>
                        <div class="flex-1">
                            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Access & Role</h2>
                            <p class="text-xs text-gray-400">
                                <span x-show="!multiRole">Click a role to select it</span>
                                <span x-show="multiRole" x-cloak>Click roles to add them — <span class="font-semibold" x-text="selected.length"></span> selected</span>
                            </p>
                        </div>
                        <button type="button" @click="toggleMulti()"
                                class="text-xs font-medium px-2.5 py-1 rounded-lg border transition-all"
                                :class="multiRole
                                    ? 'border-violet-300 bg-violet-50 text-violet-700 dark:border-violet-500/40 dark:bg-violet-500/10 dark:text-violet-400'
                                    : 'border-gray-200 dark:border-white/10 text-gray-500 dark:text-gray-400 hover:border-violet-300 hover:text-violet-600'">
                            <span x-show="!multiRole">+ Multi-role</span>
                            <span x-show="multiRole" x-cloak>Single role</span>
                        </button>
                    </div>

                    <div class="px-6 py-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($roles as $role)
                            @php
                                $c       = $rc($role);
                                $roleName = ucwords(str_replace('_', ' ', $role->name));
                                $desc    = $roleDescriptions[$role->name] ?? null;
                            @endphp

                            {{-- Real checkbox — hidden, drives form submission --}}
                            <input type="checkbox"
                                   id="role_{{ $role->name }}"
                                   name="roles[]"
                                   value="{{ $role->name }}"
                                   class="sr-only"
                                   :checked="isSelected('{{ $role->name }}')"
                                   @change="onCheck('{{ $role->name }}', $event.target.checked)">

                            {{-- Visual card — label for the checkbox --}}
                            <label for="role_{{ $role->name }}"
                                   class="role-card cursor-pointer select-none"
                                   :style="isSelected('{{ $role->name }}')
                                       ? 'border-color:{{ $c['dot'] }}'
                                       : 'border-color:rgba(0,0,0,0.1)'"
                                   :class="isSelected('{{ $role->name }}') ? 'bg-gray-50 dark:bg-white/5' : ''">

                                {{-- Dot --}}
                                <div class="flex-shrink-0 mt-0.5 w-4 h-4 rounded-full border-2 flex items-center justify-center transition-all"
                                     :style="isSelected('{{ $role->name }}')
                                         ? 'background:{{ $c['dot'] }};border-color:{{ $c['dot'] }}'
                                         : 'border-color:{{ $c['dot'] }}'">
                                    <svg class="w-2.5 h-2.5 text-white transition-opacity"
                                         :class="isSelected('{{ $role->name }}') ? 'opacity-100' : 'opacity-0'"
                                         fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $roleName }}</p>
                                        <span class="text-xs px-1.5 py-0.5 rounded-full font-medium {{ $c['badge'] }}">
                                            {{ $role->permissions->count() }} perms
                                        </span>
                                    </div>
                                    @if($desc)
                                    <p class="text-xs text-gray-400 mt-0.5 leading-relaxed">{{ $desc }}</p>
                                    @endif
                                </div>
                            </label>
                            @endforeach
                        </div>

                        @error('roles')
                        <p class="text-xs text-red-500 mt-2 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                        @enderror

                        {{-- Welcome email toggle --}}
                        <div class="mt-5 pt-4 border-t border-gray-100 dark:border-white/5
                                    flex items-center justify-between p-4 rounded-xl
                                    bg-blue-50 dark:bg-blue-500/10 border border-blue-100 dark:border-blue-500/20"
                             style="margin-top:20px">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-blue-100 dark:bg-blue-500/20 flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-blue-800 dark:text-blue-300">Send welcome email</p>
                                    <p class="text-xs text-blue-600 dark:text-blue-400 mt-0.5">Email credentials to the user immediately after creation</p>
                                </div>
                            </div>
                            <label class="toggle-wrap">
                                <input type="checkbox" name="send_welcome_email" value="1"
                                       {{ old('send_welcome_email') ? 'checked' : '' }}
                                       x-model="sendEmail">
                                <div class="toggle-track"><div class="toggle-thumb"></div></div>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- Submit bar --}}
                <div class="flex items-center justify-between gap-3 pt-1">
                    <a href="{{ route('admin.users.index') }}" class="btn-secondary">Cancel</a>
                    <button type="submit" class="btn-primary px-6">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        Create User
                    </button>
                </div>
            </form>
        </div>

        {{-- ── RIGHT: Live Preview ── --}}
        <div class="lg:col-span-1">
            <div class="sticky top-24 space-y-4">

                {{-- User preview card --}}
                <div class="card p-6 text-center">
                    <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-700 flex items-center justify-center text-white text-2xl font-bold shadow-lg mx-auto mb-4 transition-all"
                         x-text="initials || '?'"
                         :class="name ? 'from-emerald-400 to-emerald-700' : 'from-gray-300 to-gray-400'"
                         style="background:linear-gradient(135deg,#059669,#047857)">
                    </div>
                    <h3 class="font-semibold text-gray-900 dark:text-white text-base"
                        x-text="name || 'Full Name'"
                        :class="name ? '' : 'text-gray-300 dark:text-gray-600'"></h3>
                    <p class="text-xs text-gray-400 mt-0.5"
                       x-text="email || 'Email address'"
                       :class="email ? '' : 'text-gray-300 dark:text-gray-700'"></p>
                    <p class="text-xs text-gray-400 mt-0.5 font-mono"
                       x-text="username ? '@'+username : '@username'"
                       :class="username ? '' : 'text-gray-300 dark:text-gray-700'"></p>
                    <div class="mt-3 flex justify-center">
                        <span class="text-xs px-2.5 py-1 rounded-full font-semibold"
                              :class="selectedRoleBadge"
                              x-text="selectedRoleName || 'No role selected'"></span>
                    </div>
                </div>

                {{-- Checklist --}}
                <div class="card p-4 space-y-2.5">
                    <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-3">Setup checklist</p>
                    @foreach([
                        ['name',    'Full name'],
                        ['email',   'Email address'],
                        ['username','Username'],
                        ['hasRole', 'Role assigned'],
                    ] as [$field, $label])
                    <div class="flex items-center gap-2.5">
                        <div class="w-4 h-4 rounded-full flex items-center justify-center flex-shrink-0 transition-all"
                             :class="{{ $field }}
                                 ? 'bg-emerald-500'
                                 : 'border-2 border-gray-200 dark:border-gray-600'">
                            <svg x-show="{{ $field }}" class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        </div>
                        <span class="text-xs transition-colors"
                              :class="{{ $field }} ? 'text-gray-700 dark:text-gray-200' : 'text-gray-400'">
                            {{ $label }}
                        </span>
                    </div>
                    @endforeach

                    {{-- Always-set password indicator --}}
                    <div class="flex items-center gap-2.5">
                        <div class="w-4 h-4 rounded-full bg-emerald-500 flex items-center justify-center flex-shrink-0">
                            <svg class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        </div>
                        <span class="text-xs text-gray-700 dark:text-gray-200">
                            Default password
                            <code class="text-xs font-mono bg-gray-100 dark:bg-white/10 px-1 rounded">password@123</code>
                        </span>
                    </div>

                    {{-- Options summary --}}
                    <div class="pt-2 mt-1 border-t border-gray-100 dark:border-white/5 space-y-1.5">
                        <div class="flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 flex-shrink-0 transition-colors"
                                 :class="sendEmail ? 'text-blue-500' : 'text-gray-300 dark:text-gray-600'"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <span class="text-xs" :class="sendEmail ? 'text-blue-600 dark:text-blue-400 font-medium' : 'text-gray-400'">Welcome email</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 flex-shrink-0 transition-colors"
                                 :class="forceChange ? 'text-amber-500' : 'text-gray-300 dark:text-gray-600'"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                            </svg>
                            <span class="text-xs" :class="forceChange ? 'text-amber-600 dark:text-amber-400 font-medium' : 'text-gray-400'">Force password change</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@php
$roleBadgesMap = collect($roles)->mapWithKeys(fn($r) => [
    $r->name => match($r->name) {
        'super_admin'          => 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400',
        'school_admin'         => 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-400',
        'headmaster'           => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-400',
        'assistant_headmaster' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400',
        'hod'                  => 'bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-400',
        'class_teacher'        => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-400',
        'subject_teacher'      => 'bg-teal-100 text-teal-700 dark:bg-teal-500/15 dark:text-teal-400',
        'librarian'            => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400',
        default                => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',
    }
]);
@endphp
@push('scripts')
<script>
const ROLE_BADGES = {!! json_encode($roleBadgesMap) !!};

function userCreate() {
    return {
        name: '{{ old("name") }}',
        email: '{{ old("email") }}',
        username: '{{ old("username") }}',
        hasPwd: false,
        hasRole: {{ old('roles', $presetRoles) ? 'true' : 'false' }},
        selectedRoleName: '',
        selectedRoleBadge: 'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-500',
        sendEmail: {{ old('send_welcome_email') ? 'true' : 'false' }},
        forceChange: {{ old('force_password_change') ? 'true' : 'false' }},
        _usernameManual: false,

        get initials() {
            const parts = this.name.trim().split(/\s+/).filter(Boolean);
            if (!parts.length) return '';
            return (parts[0][0] + (parts.length > 1 ? parts[parts.length-1][0] : '')).toUpperCase();
        },

        init() {
            // Watch password field
            document.getElementById('inp_password')?.addEventListener('input', e => {
                this.hasPwd = e.target.value.length >= 8;
            });
            // Watch username manual edit
            document.getElementById('inp_username')?.addEventListener('input', e => {
                this._usernameManual = !!e.target.value;
                this.username = e.target.value;
            });
            // Watch role cards
            document.querySelectorAll('[name="roles[]"]').forEach(inp => {
                inp.addEventListener('change', () => this.updateRole());
            });
            // Listen for role-changed event
            document.addEventListener('role-changed', () => this.updateRole());
            // After the role cards render (a role may be pre-ticked from ?role=)
            this.$nextTick(() => this.updateRole());
        },

        onNameInput(val) {
            this.name = val;
            if (!this._usernameManual) {
                const parts = val.toLowerCase().replace(/[^a-z\s]/g,'').trim().split(/\s+/).filter(Boolean);
                const u = parts.length >= 2 ? parts[0]+'.'+parts[parts.length-1] : (parts[0] ?? '');
                this.username = u;
                const el = document.getElementById('inp_username');
                if (el) el.value = u;
            }
        },

        updateRole() {
            const checked = [...document.querySelectorAll('[name="roles[]"]:checked')];
            if (!checked.length) {
                this.selectedRoleName = '';
                this.selectedRoleBadge = 'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-500';
                this.hasRole = false;
                return;
            }
            this.hasRole = true;
            const first = checked[0].value;
            this.selectedRoleName = first.split('_').map(w => w.charAt(0).toUpperCase()+w.slice(1)).join(' ');
            this.selectedRoleBadge = ROLE_BADGES[first] ?? ROLE_BADGES['default'] ?? 'bg-gray-100 text-gray-500';

            // Style role cards
            document.querySelectorAll('.role-card').forEach(card => {
                const inp = card.querySelector('input');
                const dot = card.querySelector('[style*="border-color"]');
                if (inp?.checked) {
                    card.style.borderColor = dot?.style.borderColor ?? '#059669';
                    card.style.background = '';
                } else {
                    card.style.borderColor = '#e5e7eb';
                    card.style.background = '';
                }
            });
        },
    };
}

// ── Role selector ────────────────────────────────────────────────────────────
function roleSelector(initial) {
    return {
        selected:  Array.isArray(initial) ? [...initial] : [],
        multiRole: false,

        isSelected(val) { return this.selected.includes(val); },

        // Called by the real checkbox's @change event
        onCheck(val, checked) {
            if (this.multiRole) {
                if (checked && !this.selected.includes(val)) this.selected.push(val);
                else if (!checked) this.selected = this.selected.filter(v => v !== val);
            } else {
                if (checked) {
                    // Uncheck all other real checkboxes in the DOM
                    document.querySelectorAll('[name="roles[]"]').forEach(cb => {
                        if (cb.value !== val) cb.checked = false;
                    });
                    this.selected = [val];
                } else {
                    this.selected = [];
                }
            }
            this.syncPreview();
        },

        toggleMulti() {
            this.multiRole = !this.multiRole;
            if (!this.multiRole && this.selected.length > 1) {
                // Keep only first — uncheck others in real DOM
                const keep = this.selected[0];
                document.querySelectorAll('[name="roles[]"]').forEach(cb => {
                    cb.checked = cb.value === keep;
                });
                this.selected = [keep];
            }
            this.syncPreview();
        },

        syncPreview() {
            const root = document.querySelector('[x-data^="userCreate"]')?._x_dataStack?.[0];
            if (!root) return;
            root.hasRole = this.selected.length > 0;
            if (this.selected.length > 0) {
                const first = this.selected[0];
                root.selectedRoleName = this.selected.length > 1
                    ? this.selected.length + ' roles'
                    : first.split('_').map(w => w[0].toUpperCase()+w.slice(1)).join(' ');
                root.selectedRoleBadge = ROLE_BADGES[first] ?? 'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400';
            } else {
                root.selectedRoleName  = '';
                root.selectedRoleBadge = 'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400';
            }
        },
    };
}

// ── Live availability check ───────────────────────────────────────────────────
const CHECK_URL = '{{ route('admin.users.check-availability') }}';
const CSRF      = document.querySelector('meta[name=csrf-token]')?.content ?? '';

function availCheck(field) {
    return {
        field,
        status: '', // '' | 'checking' | 'ok' | 'taken'
        _timer: null,
        async check(value) {
            if (!value || value.trim().length < 2) { this.status = ''; return; }
            this.status = 'checking';
            const url = CHECK_URL + '?field=' + field + '&value=' + encodeURIComponent(value.trim());
            try {
                const res  = await fetch(url, { headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } });
                const json = await res.json();
                this.status = json.available === true ? 'ok' : json.available === false ? 'taken' : '';
            } catch {
                this.status = '';
            }
        },
    };
}

function staffSearch(staff, presetId) {
    return {
        query: '', open: false, selected: null,
        init() {
            // Arriving from a "Create login" link pre-links that staff member.
            const s = staff.find(x => x.id === presetId);
            if (s) this.$nextTick(() => this.pick(s));
        },
        get filtered() {
            if (this.query.trim().length < 1) return [];
            const q = this.query.toLowerCase();
            return staff.filter(s =>
                s.full_name.toLowerCase().includes(q) ||
                (s.staff_number ?? '').toLowerCase().includes(q) ||
                (s.email ?? '').toLowerCase().includes(q)
            );
        },
        pick(s) {
            this.selected = s; this.query = s.full_name; this.open = false;
            const set = (id, val) => { if (val) { const el = document.getElementById(id); if (el) el.value = val; } };
            set('inp_name', s.full_name);
            set('inp_email', s.email);
            set('inp_phone', s.phone_number);
            // Update Alpine reactive state
            const form = this.$root.parentElement?.closest('[x-data^="userCreate"]');
            const uc = form ? Alpine.$data(form) : null;
            if (uc) {
                uc.name = s.full_name || '';
                uc.email = s.email || '';
                uc.onNameInput(s.full_name || '');
            }
        },
        clear() { this.selected = null; this.query = ''; },
    };
}

function pwdField() {
    return {
        pwd: '', show: false, copied: false,
        get strength() {
            const p = this.pwd; let s = 0;
            if (p.length >= 6)  s++;
            if (p.length >= 10) s++;
            if (/[A-Z]/.test(p)) s++;
            if (/[0-9]/.test(p)) s++;
            if (/[^A-Za-z0-9]/.test(p)) s++;
            const levels = [
                { filled:1, color:'#ef4444', label:'Very weak', hint:'Too short' },
                { filled:2, color:'#f97316', label:'Weak',      hint:'Add uppercase letters' },
                { filled:3, color:'#eab308', label:'Fair',      hint:'Add numbers or symbols' },
                { filled:4, color:'#3b82f6', label:'Good',      hint:'Almost there!' },
                { filled:5, color:'#10b981', label:'Strong',    hint:'' },
            ];
            return levels[Math.max(0, s-1)] ?? levels[0];
        },
        generate() {
            const u='ABCDEFGHJKMNPQRSTUVWXYZ', l='abcdefghjkmnpqrstuvwxyz', d='23456789', s='!@#$%&';
            const all = u+l+d+s;
            let p = u[Math.random()*u.length|0] + l[Math.random()*l.length|0] + d[Math.random()*d.length|0] + s[Math.random()*s.length|0];
            for (let i=4; i<14; i++) p += all[Math.random()*all.length|0];
            p = p.split('').sort(()=>Math.random()-.5).join('');
            this.pwd = p; this.show = true;
            const conf = document.getElementById('inp_confirm');
            if (conf) conf.value = p;
            // Update parent hasPwd
            const uc = document.querySelector('[x-data^="userCreate"]')?._x_dataStack?.[0];
            if (uc) uc.hasPwd = true;
            navigator.clipboard?.writeText(p).then(() => {
                this.copied = true; setTimeout(() => this.copied = false, 3000);
            });
        },
    };
}
</script>
@endpush
