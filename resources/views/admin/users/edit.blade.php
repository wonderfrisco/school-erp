@extends('layouts.app')
@section('page_title', 'Edit — ' . $user->name)

@section('breadcrumb')
    <a href="{{ route('admin.users.index') }}" class="hover:text-primary-600 dark:hover:text-primary-400">Users</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.users.show', $user) }}" class="hover:text-primary-600 dark:hover:text-primary-400 truncate max-w-[180px] inline-block">{{ $user->name }}</a>
    <span class="mx-2">/</span>
    <span class="text-gray-700 dark:text-gray-300">Edit</span>
@endsection

@section('content')
@php
$roleMeta = [
    'super_admin'           => ['bg'=>'bg-rose-500',    'light'=>'bg-rose-50 dark:bg-rose-500/10',     'text'=>'text-rose-700 dark:text-rose-300'],
    'school_admin'          => ['bg'=>'bg-violet-500',  'light'=>'bg-violet-50 dark:bg-violet-500/10', 'text'=>'text-violet-700 dark:text-violet-300'],
    'headmaster'            => ['bg'=>'bg-indigo-500',  'light'=>'bg-indigo-50 dark:bg-indigo-500/10', 'text'=>'text-indigo-700 dark:text-indigo-300'],
    'assistant_headmaster'  => ['bg'=>'bg-blue-500',    'light'=>'bg-blue-50 dark:bg-blue-500/10',     'text'=>'text-blue-700 dark:text-blue-300'],
    'class_teacher'         => ['bg'=>'bg-sky-500',     'light'=>'bg-sky-50 dark:bg-sky-500/10',       'text'=>'text-sky-700 dark:text-sky-300'],
    'subject_teacher'       => ['bg'=>'bg-teal-500',    'light'=>'bg-teal-50 dark:bg-teal-500/10',     'text'=>'text-teal-700 dark:text-teal-300'],
    'hod'                   => ['bg'=>'bg-green-500',   'light'=>'bg-green-50 dark:bg-green-500/10',   'text'=>'text-green-700 dark:text-green-300'],
    'house_master'          => ['bg'=>'bg-emerald-500', 'light'=>'bg-emerald-50 dark:bg-emerald-500/10','text'=>'text-emerald-700 dark:text-emerald-300'],
    'house_mistress'        => ['bg'=>'bg-emerald-500', 'light'=>'bg-emerald-50 dark:bg-emerald-500/10','text'=>'text-emerald-700 dark:text-emerald-300'],
    'senior_house_master'   => ['bg'=>'bg-lime-500',    'light'=>'bg-lime-50 dark:bg-lime-500/10',     'text'=>'text-lime-700 dark:text-lime-300'],
    'senior_house_mistress' => ['bg'=>'bg-lime-500',    'light'=>'bg-lime-50 dark:bg-lime-500/10',     'text'=>'text-lime-700 dark:text-lime-300'],
    'librarian'             => ['bg'=>'bg-amber-500',   'light'=>'bg-amber-50 dark:bg-amber-500/10',   'text'=>'text-amber-700 dark:text-amber-300'],
    'storekeeper'           => ['bg'=>'bg-stone-500',   'light'=>'bg-stone-50 dark:bg-stone-500/10',   'text'=>'text-stone-700 dark:text-stone-300'],
    'parent_guardian'       => ['bg'=>'bg-orange-500',  'light'=>'bg-orange-50 dark:bg-orange-500/10', 'text'=>'text-orange-700 dark:text-orange-300'],
    'alumni'                => ['bg'=>'bg-gray-500',    'light'=>'bg-gray-50 dark:bg-gray-500/10',     'text'=>'text-gray-700 dark:text-gray-300'],
    'student'               => ['bg'=>'bg-cyan-500',    'light'=>'bg-cyan-50 dark:bg-cyan-500/10',     'text'=>'text-cyan-700 dark:text-cyan-300'],
];
$fallback = ['bg'=>'bg-slate-500','light'=>'bg-slate-50 dark:bg-slate-500/10','text'=>'text-slate-700 dark:text-slate-300'];

$avatarPalette = ['bg-rose-500','bg-violet-500','bg-indigo-500','bg-blue-500','bg-sky-500','bg-teal-500','bg-green-500','bg-amber-500','bg-orange-500','bg-pink-500','bg-cyan-500','bg-emerald-500'];
$avatarBg      = $avatarPalette[ord(strtoupper($user->name[0] ?? 'U')) % count($avatarPalette)];
$initials      = collect(explode(' ', trim($user->name)))->map(fn($w) => strtoupper($w[0] ?? ''))->take(2)->implode('');
$totalRoles    = $roles->count();

// Respect old() for role repopulation after validation failure
$initialRoles  = old('roles', $user->roles->pluck('name')->toArray());
@endphp

<div x-data="editUserMgr()" class="space-y-6 max-w-5xl">

    {{-- ── Page Header ─────────────────────────────────────────────────────── --}}
    <div class="flex items-start gap-4">
        <a href="{{ route('admin.users.show', $user) }}"
           class="mt-1 p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5 rounded-xl transition-colors flex-shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>

        <div class="w-14 h-14 rounded-2xl {{ $avatarBg }} flex items-center justify-center flex-shrink-0 shadow-md">
            <span class="text-white font-bold text-xl tracking-wide select-none">{{ $initials }}</span>
        </div>

        <div class="flex-1 min-w-0">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white leading-tight">{{ $user->name }}</h1>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1">
                <span class="text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</span>
                @if($user->username)
                    <span class="hidden sm:inline text-gray-300 dark:text-gray-600">·</span>
                    <span class="text-sm font-mono text-gray-400 dark:text-gray-500">@{{ $user->username }}</span>
                @endif
                <span class="hidden sm:inline text-gray-300 dark:text-gray-600">·</span>
                @if($user->is_active)
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Active
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-400">
                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>Inactive
                    </span>
                @endif
            </div>
        </div>

        <div class="hidden lg:flex items-center gap-2 px-3.5 py-2 bg-gray-100 dark:bg-white/5 rounded-xl text-sm text-gray-500 dark:text-gray-400 flex-shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            <span>
                <span x-text="selected.length" class="font-semibold text-gray-700 dark:text-gray-200"></span>
                / {{ $totalRoles }} roles
            </span>
        </div>
    </div>

    {{-- ── Validation errors ────────────────────────────────────────────────── --}}
    @if($errors->any())
    <div class="flex gap-3 p-4 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/30 rounded-2xl">
        <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <ul class="text-sm text-red-700 dark:text-red-400 space-y-0.5">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('admin.users.update', $user) }}" id="editForm">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            {{-- ── LEFT: Profile card ──────────────────────────────────────── --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-white/6 shadow-sm overflow-hidden">

                <div class="px-5 pt-5 pb-4 border-b border-gray-100 dark:border-white/6">
                    <h2 class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-widest">Profile Details</h2>
                </div>

                <div class="p-5 space-y-4">

                    {{-- Full Name --}}
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                            Full Name <span class="text-red-500 normal-case font-normal tracking-normal">*</span>
                        </label>
                        <input type="text" name="name" required value="{{ old('name', $user->name) }}"
                               class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-white/10 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary-500/40 focus:border-primary-500 dark:focus:border-primary-400 transition-all"
                               placeholder="Enter full name">
                        @error('name')
                            <p class="flex items-center gap-1 text-xs text-red-500 mt-1">
                                <svg class="w-3 h-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Phone --}}
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Phone</label>
                        <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}"
                               class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-white/10 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary-500/40 focus:border-primary-500 dark:focus:border-primary-400 transition-all"
                               placeholder="+233 xx xxx xxxx">
                        @error('phone')
                            <p class="flex items-center gap-1 text-xs text-red-500 mt-1">
                                <svg class="w-3 h-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Read-only account info --}}
                    <div class="pt-3 border-t border-gray-100 dark:border-white/6 space-y-3">
                        <h3 class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-widest">Account Info</h3>
                        <dl class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-xs text-gray-400">Email</dt>
                                <dd class="text-xs font-medium text-gray-700 dark:text-gray-300 truncate max-w-[160px]">{{ $user->email }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-xs text-gray-400">Username</dt>
                                <dd class="text-xs font-mono text-gray-600 dark:text-gray-400">{{ $user->username ?? '—' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-xs text-gray-400">Status</dt>
                                <dd>
                                    @if($user->is_active)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                            <span class="w-1 h-1 rounded-full bg-emerald-500"></span>Active
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 text-xs font-medium rounded-full bg-gray-100 dark:bg-gray-800 text-gray-500">Inactive</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-xs text-gray-400">Login fails</dt>
                                <dd class="text-xs font-semibold {{ ($user->failed_login_attempts ?? 0) > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-500 dark:text-gray-400' }}">
                                    {{ $user->failed_login_attempts ?? 0 }}
                                </dd>
                            </div>
                            @if(isset($user->created_at))
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-xs text-gray-400">Joined</dt>
                                <dd class="text-xs text-gray-500 dark:text-gray-400">{{ $user->created_at->format('M j, Y') }}</dd>
                            </div>
                            @endif
                        </dl>
                    </div>
                </div>

                {{-- Action buttons --}}
                <div class="px-5 pb-5 space-y-2">
                    <button type="submit"
                            class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700 active:bg-primary-800 text-white text-sm font-semibold rounded-xl transition-colors shadow-sm">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        Save Changes
                    </button>
                    <a href="{{ route('admin.users.show', $user) }}"
                       class="w-full flex items-center justify-center px-4 py-2.5 text-gray-600 dark:text-gray-400 text-sm font-medium bg-gray-100 dark:bg-white/5 hover:bg-gray-200 dark:hover:bg-white/10 rounded-xl transition-colors">
                        Cancel
                    </a>
                </div>
            </div>

            {{-- ── RIGHT: Role Assignment ───────────────────────────────────── --}}
            <div class="lg:col-span-2">
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-white/6 shadow-sm overflow-hidden">

                    {{-- Panel header --}}
                    <div class="px-5 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-4 flex-wrap">
                        <div class="flex-1 min-w-0">
                            <h2 class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-widest">Role Assignment</h2>
                            <p class="text-xs text-gray-400 mt-0.5">
                                <span x-text="selected.length" class="font-semibold text-gray-700 dark:text-gray-200"></span>
                                of {{ $totalRoles }} roles selected
                            </p>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <button type="button" @click="clearAll"
                                    class="text-xs font-medium text-gray-400 hover:text-red-500 dark:hover:text-red-400 px-2.5 py-1.5 rounded-lg hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                                Clear all
                            </button>
                            <div class="relative">
                                <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input type="text" x-model.debounce.200="search" placeholder="Filter roles…"
                                       class="pl-8 pr-3 py-1.5 w-36 text-xs bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-white/10 rounded-lg text-gray-700 dark:text-gray-300 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary-500/40 focus:border-primary-500 transition-all">
                            </div>
                        </div>
                    </div>

                    {{-- Currently assigned summary --}}
                    @if($user->roles->count() > 0)
                    <div class="px-5 py-3 bg-gray-50/60 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/6">
                        <p class="text-xs text-gray-400 uppercase tracking-wide font-medium mb-2">Currently assigned</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($user->roles as $r)
                            @php $rm = $roleMeta[$r->name] ?? $fallback; @endphp
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full {{ $rm['light'] }} {{ $rm['text'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $rm['bg'] }}"></span>
                                {{ ucwords(str_replace('_', ' ', $r->name)) }}
                            </span>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- Role selection grid --}}
                    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-2">

                        @foreach($roles as $role)
                        @php
                            $slug  = $role->name;
                            $m     = $roleMeta[$slug] ?? $fallback;
                            $label = ucwords(str_replace('_', ' ', $slug));
                        @endphp

                        <label x-show="matchesSearch('{{ strtolower($label) }}')"
                               :class="selected.includes('{{ $slug }}')
                                   ? '{{ $m['light'] }} {{ $m['text'] }} border-current'
                                   : 'bg-gray-50/80 dark:bg-slate-800/40 border-gray-200 dark:border-white/6 text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800 hover:border-gray-300 dark:hover:border-white/15'"
                               class="relative flex items-center gap-3 p-3.5 rounded-xl border-2 cursor-pointer transition-all duration-150 select-none">

                            <input type="checkbox" name="roles[]" value="{{ $slug }}"
                                   x-model="selected"
                                   class="sr-only">

                            <span class="w-2.5 h-2.5 rounded-full flex-shrink-0 {{ $m['bg'] }}"></span>

                            <span class="flex-1 text-sm font-medium">{{ $label }}</span>

                            <span x-show="selected.includes('{{ $slug }}')"
                                  class="flex-shrink-0 w-5 h-5 rounded-full {{ $m['bg'] }} flex items-center justify-center shadow-sm">
                                <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                        </label>
                        @endforeach

                    </div>

                    {{-- No results --}}
                    <div x-show="noResults()" x-cloak class="px-5 pb-6 text-center">
                        <p class="text-sm text-gray-400">
                            No roles match "<span x-text="search" class="italic text-gray-500 dark:text-gray-400"></span>"
                        </p>
                    </div>

                    @error('roles')
                    <p class="px-5 pb-4 text-sm text-red-500 flex items-center gap-1">
                        <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        {{ $message }}
                    </p>
                    @enderror

                </div>
            </div>

        </div>
    </form>
</div>

<script>
function editUserMgr() {
    const allLabels = @json($roles->map(fn($r) => strtolower(str_replace('_',' ',$r->name)))->values());
    return {
        selected: @json($initialRoles),
        search: '',
        clearAll() {
            this.selected = [];
        },
        matchesSearch(label) {
            return !this.search || label.includes(this.search.toLowerCase());
        },
        noResults() {
            if (!this.search) return false;
            const s = this.search.toLowerCase();
            return !allLabels.some(l => l.includes(s));
        },
    };
}
</script>
@endsection
