@extends('layouts.app')
@section('page_title','Roles & Permissions')
@section('content')

@php
$roleMeta = [
    'super_admin'          => ['bg'=>'bg-rose-500',   'light'=>'bg-rose-50 dark:bg-rose-500/10',   'text'=>'text-rose-600 dark:text-rose-400',   'ring'=>'ring-rose-200 dark:ring-rose-500/30'],
    'school_admin'         => ['bg'=>'bg-violet-500', 'light'=>'bg-violet-50 dark:bg-violet-500/10','text'=>'text-violet-600 dark:text-violet-400','ring'=>'ring-violet-200 dark:ring-violet-500/30'],
    'headmaster'           => ['bg'=>'bg-indigo-500', 'light'=>'bg-indigo-50 dark:bg-indigo-500/10','text'=>'text-indigo-600 dark:text-indigo-400','ring'=>'ring-indigo-200 dark:ring-indigo-500/30'],
    'assistant_headmaster' => ['bg'=>'bg-blue-500',   'light'=>'bg-blue-50 dark:bg-blue-500/10',   'text'=>'text-blue-600 dark:text-blue-400',   'ring'=>'ring-blue-200 dark:ring-blue-500/30'],
    'class_teacher'        => ['bg'=>'bg-sky-500',    'light'=>'bg-sky-50 dark:bg-sky-500/10',     'text'=>'text-sky-600 dark:text-sky-400',     'ring'=>'ring-sky-200 dark:ring-sky-500/30'],
    'subject_teacher'      => ['bg'=>'bg-teal-500',   'light'=>'bg-teal-50 dark:bg-teal-500/10',   'text'=>'text-teal-600 dark:text-teal-400',   'ring'=>'ring-teal-200 dark:ring-teal-500/30'],
    'hod'                  => ['bg'=>'bg-green-500',  'light'=>'bg-green-50 dark:bg-green-500/10',  'text'=>'text-green-600 dark:text-green-400',  'ring'=>'ring-green-200 dark:ring-green-500/30'],
    'house_master'         => ['bg'=>'bg-emerald-500','light'=>'bg-emerald-50 dark:bg-emerald-500/10','text'=>'text-emerald-600 dark:text-emerald-400','ring'=>'ring-emerald-200 dark:ring-emerald-500/30'],
    'house_mistress'       => ['bg'=>'bg-emerald-500','light'=>'bg-emerald-50 dark:bg-emerald-500/10','text'=>'text-emerald-600 dark:text-emerald-400','ring'=>'ring-emerald-200 dark:ring-emerald-500/30'],
    'senior_house_master'  => ['bg'=>'bg-lime-500',   'light'=>'bg-lime-50 dark:bg-lime-500/10',   'text'=>'text-lime-600 dark:text-lime-400',   'ring'=>'ring-lime-200 dark:ring-lime-500/30'],
    'senior_house_mistress'=> ['bg'=>'bg-lime-500',   'light'=>'bg-lime-50 dark:bg-lime-500/10',   'text'=>'text-lime-600 dark:text-lime-400',   'ring'=>'ring-lime-200 dark:ring-lime-500/30'],
    'librarian'            => ['bg'=>'bg-amber-500',  'light'=>'bg-amber-50 dark:bg-amber-500/10', 'text'=>'text-amber-600 dark:text-amber-400', 'ring'=>'ring-amber-200 dark:ring-amber-500/30'],
    'storekeeper'          => ['bg'=>'bg-stone-500',  'light'=>'bg-stone-50 dark:bg-stone-500/10', 'text'=>'text-stone-600 dark:text-stone-400', 'ring'=>'ring-stone-200 dark:ring-stone-500/30'],
    'parent_guardian'      => ['bg'=>'bg-orange-500', 'light'=>'bg-orange-50 dark:bg-orange-500/10','text'=>'text-orange-600 dark:text-orange-400','ring'=>'ring-orange-200 dark:ring-orange-500/30'],
    'alumni'               => ['bg'=>'bg-gray-500',   'light'=>'bg-gray-50 dark:bg-gray-500/10',   'text'=>'text-gray-600 dark:text-gray-400',   'ring'=>'ring-gray-200 dark:ring-gray-500/30'],
    'student'              => ['bg'=>'bg-cyan-500',   'light'=>'bg-cyan-50 dark:bg-cyan-500/10',   'text'=>'text-cyan-600 dark:text-cyan-400',   'ring'=>'ring-cyan-200 dark:ring-cyan-500/30'],
];
$fallbackMeta = ['bg'=>'bg-slate-500','light'=>'bg-slate-50 dark:bg-slate-500/10','text'=>'text-slate-600 dark:text-slate-400','ring'=>'ring-slate-200 dark:ring-slate-500/30'];
$protected = ['super_admin','school_admin','student'];
$maxPerms  = $roles->max(fn($r) => $r->permissions->count()) ?: 1;
$totalUsers = $roles->sum('users_count');
$totalPerms = $roles->sum(fn($r) => $r->permissions->count());
@endphp

<div class="space-y-6">

    {{-- ── Header ── --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">Roles & Permissions</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Control what each role can access across the system</p>
        </div>
        <a href="{{ route('admin.roles.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold rounded-xl transition-colors shadow-sm shadow-primary-500/20 self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
            New Role
        </a>
    </div>

    {{-- ── Stats bar ── --}}
    <div class="grid grid-cols-3 gap-4">
        <div class="card text-center py-4">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $roles->count() }}</p>
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mt-0.5">Total Roles</p>
        </div>
        <div class="card text-center py-4">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $totalUsers }}</p>
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mt-0.5">Assigned Users</p>
        </div>
        <div class="card text-center py-4">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $totalPerms }}</p>
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mt-0.5">Total Permissions</p>
        </div>
    </div>

    {{-- ── Role cards ── --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($roles as $role)
        @php
            $slug = $role->name;
            $meta = $roleMeta[$slug] ?? $fallbackMeta;
            $label = ucwords(str_replace('_', ' ', $slug));
            $permCount = $role->permissions->count();
            $pct = $maxPerms > 0 ? round($permCount / $maxPerms * 100) : 0;
            $isProtected = in_array($slug, $protected);
        @endphp
        <div class="group relative bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-white/6 shadow-sm hover:shadow-lg hover:border-gray-200 dark:hover:border-white/10 transition-all duration-200 overflow-hidden flex flex-col">

            {{-- Accent bar --}}
            <div class="h-1 w-full {{ $meta['bg'] }} opacity-80"></div>

            <div class="p-5 flex-1 flex flex-col gap-4">

                {{-- Top row: icon + name + protected badge --}}
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl {{ $meta['bg'] }} flex items-center justify-center flex-shrink-0 shadow-sm">
                        <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white leading-tight">{{ $label }}</h3>
                            @if($isProtected)
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-white/6 text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                                <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd"/></svg>
                                System
                            </span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-400 mt-0.5">
                            <span class="{{ $meta['text'] }} font-bold">{{ $role->users_count }}</span>
                            {{ Str::plural('user', $role->users_count) }} assigned
                        </p>
                    </div>
                </div>

                {{-- Permission gauge --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-xs text-gray-400 font-medium">Permissions</span>
                        <span class="text-xs font-bold {{ $meta['text'] }}">{{ $permCount }}</span>
                    </div>
                    <div class="h-1.5 bg-gray-100 dark:bg-white/5 rounded-full overflow-hidden">
                        <div class="h-full {{ $meta['bg'] }} rounded-full transition-all duration-500"
                             style="width: {{ $pct }}%"></div>
                    </div>
                    <p class="text-[10px] text-gray-400 mt-1">{{ $pct }}% of max ({{ $maxPerms }})</p>
                </div>

                {{-- Actions --}}
                <div class="flex items-center gap-2 pt-1 border-t border-gray-50 dark:border-white/4 mt-auto">
                    <a href="{{ route('admin.roles.show', $role) }}"
                       class="flex-1 flex items-center justify-center gap-1.5 py-2 text-xs font-semibold {{ $meta['light'] }} {{ $meta['text'] }} rounded-lg hover:opacity-80 transition-opacity">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        Manage Permissions
                    </a>
                    @if(!$isProtected)
                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}">
                        @csrf @method('DELETE')
                        <button type="submit"
                            onclick="return swalSubmit(this,'Delete Role','Delete &ldquo;{{ $label }}&rdquo;? This cannot be undone.','Delete',true)"
                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-300 dark:text-gray-600 hover:bg-red-50 dark:hover:bg-red-500/10 hover:text-red-500 transition-colors"
                            title="Delete role">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </button>
                    </form>
                    @else
                    <div class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-200 dark:text-gray-700 cursor-not-allowed" title="System role — cannot be deleted">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd"/></svg>
                    </div>
                    @endif
                </div>

            </div>
        </div>
        @endforeach
    </div>

</div>
@endsection
