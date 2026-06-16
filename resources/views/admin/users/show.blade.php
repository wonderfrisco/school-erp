@extends('layouts.app')
@section('page_title', $user->name)

@section('breadcrumb')
    <a href="{{ route('admin.users.index') }}" class="hover:text-primary-600 dark:hover:text-primary-400">Users</a>
    <span class="mx-2">/</span>
    <span class="text-gray-700 dark:text-gray-300 truncate max-w-[200px] inline-block">{{ $user->name }}</span>
@endsection

@section('content')
@php
$roleMeta = [
    'super_admin'           => ['bg'=>'bg-rose-500',    'light'=>'bg-rose-50 dark:bg-rose-500/10',     'text'=>'text-rose-700 dark:text-rose-300',    'ring'=>'ring-rose-200 dark:ring-rose-500/30'],
    'school_admin'          => ['bg'=>'bg-violet-500',  'light'=>'bg-violet-50 dark:bg-violet-500/10', 'text'=>'text-violet-700 dark:text-violet-300', 'ring'=>'ring-violet-200 dark:ring-violet-500/30'],
    'headmaster'            => ['bg'=>'bg-indigo-500',  'light'=>'bg-indigo-50 dark:bg-indigo-500/10', 'text'=>'text-indigo-700 dark:text-indigo-300', 'ring'=>'ring-indigo-200 dark:ring-indigo-500/30'],
    'assistant_headmaster'  => ['bg'=>'bg-blue-500',    'light'=>'bg-blue-50 dark:bg-blue-500/10',     'text'=>'text-blue-700 dark:text-blue-300',     'ring'=>'ring-blue-200 dark:ring-blue-500/30'],
    'class_teacher'         => ['bg'=>'bg-sky-500',     'light'=>'bg-sky-50 dark:bg-sky-500/10',       'text'=>'text-sky-700 dark:text-sky-300',       'ring'=>'ring-sky-200 dark:ring-sky-500/30'],
    'subject_teacher'       => ['bg'=>'bg-teal-500',    'light'=>'bg-teal-50 dark:bg-teal-500/10',     'text'=>'text-teal-700 dark:text-teal-300',     'ring'=>'ring-teal-200 dark:ring-teal-500/30'],
    'hod'                   => ['bg'=>'bg-green-500',   'light'=>'bg-green-50 dark:bg-green-500/10',   'text'=>'text-green-700 dark:text-green-300',   'ring'=>'ring-green-200 dark:ring-green-500/30'],
    'house_master'          => ['bg'=>'bg-emerald-500', 'light'=>'bg-emerald-50 dark:bg-emerald-500/10','text'=>'text-emerald-700 dark:text-emerald-300','ring'=>'ring-emerald-200 dark:ring-emerald-500/30'],
    'house_mistress'        => ['bg'=>'bg-emerald-500', 'light'=>'bg-emerald-50 dark:bg-emerald-500/10','text'=>'text-emerald-700 dark:text-emerald-300','ring'=>'ring-emerald-200 dark:ring-emerald-500/30'],
    'senior_house_master'   => ['bg'=>'bg-lime-500',    'light'=>'bg-lime-50 dark:bg-lime-500/10',     'text'=>'text-lime-700 dark:text-lime-300',     'ring'=>'ring-lime-200 dark:ring-lime-500/30'],
    'senior_house_mistress' => ['bg'=>'bg-lime-500',    'light'=>'bg-lime-50 dark:bg-lime-500/10',     'text'=>'text-lime-700 dark:text-lime-300',     'ring'=>'ring-lime-200 dark:ring-lime-500/30'],
    'librarian'             => ['bg'=>'bg-amber-500',   'light'=>'bg-amber-50 dark:bg-amber-500/10',   'text'=>'text-amber-700 dark:text-amber-300',   'ring'=>'ring-amber-200 dark:ring-amber-500/30'],
    'storekeeper'           => ['bg'=>'bg-stone-500',   'light'=>'bg-stone-50 dark:bg-stone-500/10',   'text'=>'text-stone-700 dark:text-stone-300',   'ring'=>'ring-stone-200 dark:ring-stone-500/30'],
    'parent_guardian'       => ['bg'=>'bg-orange-500',  'light'=>'bg-orange-50 dark:bg-orange-500/10', 'text'=>'text-orange-700 dark:text-orange-300', 'ring'=>'ring-orange-200 dark:ring-orange-500/30'],
    'alumni'                => ['bg'=>'bg-gray-500',    'light'=>'bg-gray-50 dark:bg-gray-500/10',     'text'=>'text-gray-700 dark:text-gray-300',     'ring'=>'ring-gray-200 dark:ring-gray-500/30'],
    'student'               => ['bg'=>'bg-cyan-500',    'light'=>'bg-cyan-50 dark:bg-cyan-500/10',     'text'=>'text-cyan-700 dark:text-cyan-300',     'ring'=>'ring-cyan-200 dark:ring-cyan-500/30'],
];
$fallback = ['bg'=>'bg-slate-500','light'=>'bg-slate-50 dark:bg-slate-500/10','text'=>'text-slate-700 dark:text-slate-300','ring'=>'ring-slate-200 dark:ring-slate-500/30'];

$avatarPalette = ['bg-rose-500','bg-violet-500','bg-indigo-500','bg-blue-500','bg-sky-500','bg-teal-500','bg-green-500','bg-amber-500','bg-orange-500','bg-pink-500','bg-cyan-500','bg-emerald-500'];
$avatarBg      = $avatarPalette[ord(strtoupper($user->name[0] ?? 'U')) % count($avatarPalette)];
$initials      = collect(explode(' ', trim($user->name)))->map(fn($w) => strtoupper($w[0] ?? ''))->take(2)->implode('');

$primaryRole   = $user->roles->first();
$primaryMeta   = $primaryRole ? ($roleMeta[$primaryRole->name] ?? $fallback) : $fallback;
$totalPerms    = $user->roles->flatMap(fn($r) => $r->permissions->pluck('name'))->unique()->count();
$isLocked      = $user->isLocked();
$isSelf        = $user->id === auth()->id();
@endphp

<div class="space-y-6 max-w-5xl">

    {{-- ── Profile Header Card ─────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-white/6 shadow-sm overflow-hidden">

        {{-- Thin accent stripe --}}
        <div class="h-1.5 w-full {{ $primaryMeta['bg'] }}"></div>

        <div class="p-6">
            <div class="flex items-start gap-5 flex-wrap">

                {{-- Avatar --}}
                <div class="w-18 h-18 rounded-2xl {{ $avatarBg }} flex items-center justify-center flex-shrink-0 shadow-md" style="width:4.5rem;height:4.5rem">
                    <span class="text-white font-bold text-2xl tracking-wide select-none">{{ $initials }}</span>
                </div>

                {{-- Identity + actions --}}
                <div class="flex-1 min-w-0 space-y-3">

                    {{-- Top row: name + action buttons --}}
                    <div class="flex items-start justify-between gap-4 flex-wrap">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900 dark:text-white leading-tight">{{ $user->name }}</h1>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1.5">
                                @if($user->email)
                                <span class="flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    {{ $user->email }}
                                </span>
                                @endif
                                @if($user->phone)
                                <span class="hidden sm:inline text-gray-300 dark:text-gray-600">·</span>
                                <span class="flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                    {{ $user->phone }}
                                </span>
                                @endif
                                @if($user->username)
                                <span class="hidden sm:inline text-gray-300 dark:text-gray-600">·</span>
                                <span class="text-sm font-mono text-gray-400 dark:text-gray-500">{{ $user->username }}</span>
                                @endif
                            </div>
                        </div>

                        {{-- Action buttons --}}
                        <div class="flex items-center gap-2 flex-wrap flex-shrink-0">
                            @can('manage_users')
                            <a href="{{ route('admin.users.edit', $user) }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium bg-gray-100 dark:bg-white/5 hover:bg-gray-200 dark:hover:bg-white/10 text-gray-700 dark:text-gray-300 rounded-xl transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                Edit
                            </a>

                            <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" x-data>
                                @csrf
                                <button type="submit"
                                    @click.prevent="$dispatch('confirm-action',{title:'Reset Password',message:'Generate a new random password for {{ addslashes($user->name) }}?',confirmText:'Reset',callback:()=>$el.closest('form').submit()})"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium bg-gray-100 dark:bg-white/5 hover:bg-gray-200 dark:hover:bg-white/10 text-gray-700 dark:text-gray-300 rounded-xl transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                    Reset Password
                                </button>
                            </form>

                            @if(!$isSelf)
                            <form method="POST" action="{{ route('admin.users.toggle', $user) }}" x-data>
                                @csrf
                                @php $toggleLabel = $user->is_active ? 'Deactivate' : 'Activate'; @endphp
                                <button type="submit"
                                    @click.prevent="$dispatch('confirm-action',{title:'{{ $toggleLabel }} User',message:'{{ $toggleLabel }} {{ addslashes($user->name) }}?',confirmText:'Confirm',callback:()=>$el.closest('form').submit()})"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium rounded-xl transition-colors
                                        {{ $user->is_active
                                            ? 'bg-amber-50 dark:bg-amber-500/10 hover:bg-amber-100 dark:hover:bg-amber-500/20 text-amber-700 dark:text-amber-300'
                                            : 'bg-emerald-50 dark:bg-emerald-500/10 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300' }}">
                                    @if($user->is_active)
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                        Deactivate
                                    @else
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Activate
                                    @endif
                                </button>
                            </form>
                            @endif
                            @endcan
                        </div>
                    </div>

                    {{-- Bottom row: status badges + primary role --}}
                    <div class="flex flex-wrap items-center gap-2">
                        @if($user->is_active && !$isLocked)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-1 ring-emerald-200 dark:ring-emerald-500/30">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Active
                            </span>
                        @elseif($isLocked)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-1 ring-amber-200 dark:ring-amber-500/30">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                Locked
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 ring-1 ring-gray-200 dark:ring-white/10">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>Inactive
                            </span>
                        @endif
                        @if($isSelf)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-full bg-primary-50 dark:bg-primary-500/10 text-primary-700 dark:text-primary-300 ring-1 ring-primary-200 dark:ring-primary-500/30">
                                You
                            </span>
                        @endif
                        @if($primaryRole)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full {{ $primaryMeta['light'] }} {{ $primaryMeta['text'] }} ring-1 {{ $primaryMeta['ring'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $primaryMeta['bg'] }}"></span>
                                {{ ucwords(str_replace('_', ' ', $primaryRole->name)) }}
                                @if($user->roles->count() > 1)
                                    <span class="px-1.5 py-0.5 text-xs rounded-full bg-black/10 dark:bg-white/10 font-medium">+{{ $user->roles->count() - 1 }}</span>
                                @endif
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Stats Row ────────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @foreach([
            ['label' => 'Roles Assigned',   'value' => $user->roles->count(),      'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z', 'color' => 'text-violet-600 dark:text-violet-400', 'bg' => 'bg-violet-50 dark:bg-violet-500/10'],
            ['label' => 'Permissions',      'value' => $totalPerms,                'icon' => 'M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z',    'color' => 'text-blue-600 dark:text-blue-400',   'bg' => 'bg-blue-50 dark:bg-blue-500/10'],
            ['label' => 'Login Failures',   'value' => $user->failed_login_attempts ?? 0, 'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z', 'color' => ($user->failed_login_attempts ?? 0) > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400 dark:text-gray-500', 'bg' => ($user->failed_login_attempts ?? 0) > 0 ? 'bg-amber-50 dark:bg-amber-500/10' : 'bg-gray-50 dark:bg-gray-800/50'],
            ['label' => 'Member Since',     'value' => $user->created_at->format('M Y'), 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'color' => 'text-emerald-600 dark:text-emerald-400', 'bg' => 'bg-emerald-50 dark:bg-emerald-500/10'],
        ] as $stat)
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-white/6 shadow-sm p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl {{ $stat['bg'] }} flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 {{ $stat['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $stat['icon'] }}"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xl font-bold text-gray-900 dark:text-white leading-tight">{{ $stat['value'] }}</p>
                <p class="text-xs text-gray-400 truncate">{{ $stat['label'] }}</p>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Body ─────────────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        {{-- LEFT: Account details + Security ────────────────────────────────── --}}
        <div class="space-y-4">

            {{-- Account Details --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-white/6 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                    <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Account Details</h2>
                </div>
                <dl class="divide-y divide-gray-100 dark:divide-white/6">
                    @foreach([
                        ['Email',    $user->email,              'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                        ['Username', $user->username ?? '—',   'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                        ['Phone',    $user->phone ?? '—',       'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z'],
                    ] as [$label, $value, $icon])
                    <div class="px-5 py-3 flex items-start gap-3">
                        <svg class="w-4 h-4 text-gray-300 dark:text-gray-600 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $icon }}"/>
                        </svg>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs text-gray-400">{{ $label }}</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200 truncate {{ $label === 'Username' ? 'font-mono' : '' }}">{{ $value }}</p>
                        </div>
                    </div>
                    @endforeach

                    <div class="px-5 py-3 flex items-start gap-3">
                        <svg class="w-4 h-4 text-gray-300 dark:text-gray-600 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <div class="flex-1">
                            <p class="text-xs text-gray-400">Created</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $user->created_at->format('M j, Y') }}</p>
                            <p class="text-xs text-gray-400">{{ $user->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                </dl>
            </div>

            {{-- Security --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-white/6 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                    <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Security</h2>
                </div>
                <div class="p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500 dark:text-gray-400">Account status</span>
                        @if($user->is_active)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Active
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-100 dark:bg-gray-800 text-gray-500">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>Inactive
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500 dark:text-gray-400">Login lock</span>
                        @if($isLocked)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                Locked
                            </span>
                        @else
                            <span class="text-xs font-medium text-gray-400">None</span>
                        @endif
                    </div>

                    @if($isLocked && $user->locked_until)
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500 dark:text-gray-400">Unlocks</span>
                        <span class="text-xs font-medium text-amber-600 dark:text-amber-400">{{ $user->locked_until->diffForHumans() }}</span>
                    </div>
                    @endif

                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500 dark:text-gray-400">Failed logins</span>
                        <span class="text-sm font-semibold {{ ($user->failed_login_attempts ?? 0) >= 3 ? 'text-red-600 dark:text-red-400' : (($user->failed_login_attempts ?? 0) > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-500 dark:text-gray-400') }}">
                            {{ $user->failed_login_attempts ?? 0 }} / 5
                        </span>
                    </div>

                    {{-- Failed attempt progress bar --}}
                    @php $attempts = min($user->failed_login_attempts ?? 0, 5); @endphp
                    @if($attempts > 0)
                    <div class="pt-1">
                        <div class="h-1.5 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all
                                {{ $attempts >= 5 ? 'bg-red-500' : ($attempts >= 3 ? 'bg-amber-500' : 'bg-yellow-400') }}"
                                 style="width: {{ ($attempts / 5) * 100 }}%"></div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Danger zone --}}
            @can('manage_users')
            @if(!$isSelf)
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-red-100 dark:border-red-500/20 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-red-100 dark:border-red-500/20 flex items-center gap-2">
                    <svg class="w-4 h-4 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <h2 class="text-xs font-semibold text-red-500 dark:text-red-400 uppercase tracking-widest">Danger Zone</h2>
                </div>
                <div class="p-5">
                    <p class="text-xs text-gray-400 mb-3">Permanently delete this user and all associated data. This cannot be undone.</p>
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" x-data>
                        @csrf @method('DELETE')
                        <button type="submit"
                            @click.prevent="$dispatch('confirm-action',{title:'Delete User',message:'Permanently delete {{ addslashes($user->name) }}? This cannot be undone.',confirmText:'Delete',variant:'danger',callback:()=>$el.closest('form').submit()})"
                            class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-red-50 dark:bg-red-500/10 hover:bg-red-100 dark:hover:bg-red-500/20 text-red-700 dark:text-red-400 text-sm font-semibold rounded-xl transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            Delete User
                        </button>
                    </form>
                </div>
            </div>
            @endif
            @endcan
        </div>

        {{-- RIGHT: Roles ─────────────────────────────────────────────────────── --}}
        <div class="lg:col-span-2 space-y-4">

            {{-- Roles card --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-white/6 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-white/6 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Assigned Roles</h2>
                    </div>
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-white/5 px-2.5 py-1 rounded-full">
                        {{ $user->roles->count() }} {{ Str::plural('role', $user->roles->count()) }}
                    </span>
                </div>

                @if($user->roles->isEmpty())
                <div class="px-5 py-12 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-7 h-7 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">No roles assigned</p>
                    @can('manage_users')
                    <a href="{{ route('admin.users.edit', $user) }}" class="mt-3 inline-flex items-center gap-1.5 text-sm text-primary-600 dark:text-primary-400 hover:underline font-medium">
                        Assign a role
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                    @endcan
                </div>

                @else
                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-3" x-data="{expanded: null}">
                    @foreach($user->roles as $role)
                    @php
                        $slug   = $role->name;
                        $m      = $roleMeta[$slug] ?? $fallback;
                        $label  = ucwords(str_replace('_', ' ', $slug));
                        $perms  = $role->permissions->sortBy('name');
                        $pCount = $perms->count();
                    @endphp

                    <div class="rounded-xl border border-gray-100 dark:border-white/6 overflow-hidden">
                        {{-- Role header --}}
                        <button type="button"
                                @click="expanded === '{{ $slug }}' ? expanded = null : expanded = '{{ $slug }}'"
                                class="w-full flex items-center gap-3 px-4 py-3.5 {{ $m['light'] }} hover:brightness-95 dark:hover:brightness-110 transition-all text-left">
                            <span class="w-3 h-3 rounded-full flex-shrink-0 {{ $m['bg'] }} shadow-sm"></span>
                            <span class="flex-1 text-sm font-semibold {{ $m['text'] }}">{{ $label }}</span>
                            <span class="text-xs font-medium {{ $m['text'] }} opacity-70 flex-shrink-0">{{ $pCount }} perms</span>
                            <svg class="w-4 h-4 {{ $m['text'] }} opacity-60 transition-transform duration-200 flex-shrink-0"
                                 :class="expanded === '{{ $slug }}' ? 'rotate-180' : ''"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        {{-- Expandable permissions list --}}
                        <div x-show="expanded === '{{ $slug }}'"
                             x-collapse
                             class="border-t border-gray-100 dark:border-white/6 bg-gray-50/50 dark:bg-slate-800/30">
                            @if($perms->isEmpty())
                            <p class="px-4 py-3 text-xs text-gray-400 italic">No permissions attached to this role.</p>
                            @else
                            <div class="p-3 flex flex-wrap gap-1.5">
                                @foreach($perms as $perm)
                                <span class="px-2 py-0.5 text-xs rounded-md bg-white dark:bg-slate-800 border border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-400 font-mono">
                                    {{ $perm->name }}
                                </span>
                                @endforeach
                            </div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif

                @can('manage_users')
                <div class="px-5 pb-5 @if($user->roles->isNotEmpty()) pt-1 @endif">
                    <a href="{{ route('admin.users.edit', $user) }}"
                       class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-gray-50 dark:bg-white/3 hover:bg-gray-100 dark:hover:bg-white/6 border border-gray-200 dark:border-white/8 text-gray-600 dark:text-gray-400 text-sm font-medium rounded-xl transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Edit Roles
                    </a>
                </div>
                @endcan
            </div>

            {{-- All permissions (collapsed summary) --}}
            @if($totalPerms > 0)
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-white/6 shadow-sm overflow-hidden"
                 x-data="{open: false}">
                <button type="button" @click="open = !open"
                        class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                        <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest">All Effective Permissions</h2>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold text-gray-500 bg-gray-100 dark:bg-white/5 px-2.5 py-1 rounded-full">{{ $totalPerms }}</span>
                        <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>
                </button>

                <div x-show="open" x-collapse class="border-t border-gray-100 dark:border-white/6">
                    <div class="p-4 flex flex-wrap gap-1.5">
                        @foreach($user->roles->flatMap(fn($r) => $r->permissions)->unique('name')->sortBy('name') as $perm)
                        <span class="px-2.5 py-1 text-xs rounded-lg bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-400 font-mono hover:bg-gray-100 dark:hover:bg-slate-700 transition-colors">
                            {{ $perm->name }}
                        </span>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>
</div>
@endsection
