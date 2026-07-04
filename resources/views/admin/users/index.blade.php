@extends('layouts.app')
@section('page_title', 'User Management')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">User Management</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage system users, roles, and access levels.</p>
        </div>
        <div style="display:flex;align-items:center;gap:6px">
            <a href="{{ route('admin.users.export.csv') }}" style="font-size:11px;font-weight:600;padding:8px 14px;border-radius:8px;background:#f3f4f6;color:#374151;text-decoration:none;display:inline-flex;align-items:center;gap:4px" onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">
                <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export CSV
            </a>
            @can('manage_users')
            <a href="{{ route('admin.users.create') }}" class="btn-primary flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                New User
            </a>
            @endcan
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        @foreach([
            ['Total Users', $stats['total'],    'bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-400',       'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
            ['Active',      $stats['active'],   'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['Inactive',    $stats['inactive'], 'bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400',    'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['Locked',      $stats['locked'],   'bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-400',            'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
        ] as [$label, $value, $cls, $icon])
        <div class="{{ $cls }} rounded-2xl p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-extrabold">{{ $value }}</p>
                    <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">{{ $label }}</p>
                </div>
                <svg class="w-8 h-8 opacity-20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $icon }}"/>
                </svg>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="card">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="lg:col-span-2">
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search name, email or username…"
                           class="form-input pl-10 w-full">
                </div>
            </div>
            <div>
                <select name="role" class="form-input w-full">
                    <option value="">All Roles</option>
                    @foreach($roles as $role)
                    <option value="{{ $role->name }}" {{ request('role') === $role->name ? 'selected' : '' }}>
                        {{ ucwords(str_replace('_', ' ', $role->name)) }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="status" class="form-input w-full">
                    <option value="">All Statuses</option>
                    <option value="active"   {{ request('status') === 'active'   ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="locked"   {{ request('status') === 'locked'   ? 'selected' : '' }}>Locked</option>
                </select>
            </div>
            <div class="sm:col-span-2 lg:col-span-4 flex gap-2 justify-end">
                <button type="submit" class="btn-primary flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                    </svg>
                    Filter
                </button>
                <a href="{{ route('admin.users.index') }}" class="btn-secondary">Clear</a>
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="card p-0 overflow-hidden">

        {{-- Table header bar --}}
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                @if($users->total() > 0)
                    Showing <strong class="text-gray-700 dark:text-gray-300">{{ $users->firstItem() }}</strong>–<strong class="text-gray-700 dark:text-gray-300">{{ $users->lastItem() }}</strong>
                    of <strong class="text-gray-700 dark:text-gray-300">{{ $users->total() }}</strong> users
                @else
                    No users found
                @endif
            </p>
            @if(request()->hasAny(['search', 'role', 'status']))
            <span class="inline-flex items-center gap-1.5 text-xs bg-primary-100 text-primary-700 dark:bg-primary-500/20 dark:text-primary-400 px-3 py-1 rounded-full font-medium">
                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M3 3a1 1 0 011-1h12a1 1 0 011 1v3a1 1 0 01-.293.707L12 11.414V15a1 1 0 01-.553.894l-4 2A1 1 0 016 17v-5.586L3.293 6.707A1 1 0 013 6V3z" clip-rule="evenodd"/></svg>
                Filtered
            </span>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="school-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Username</th>
                        <th>Roles</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                    @php
                        $avatarColors = ['bg-emerald-500','bg-blue-500','bg-violet-500','bg-amber-500','bg-rose-500','bg-cyan-500','bg-indigo-500','bg-pink-500'];
                        $avatarBg     = $avatarColors[ord(strtolower($user->name[0] ?? 'a')) % count($avatarColors)];
                        $initials     = collect(explode(' ', $user->name))->take(2)->map(fn($w) => strtoupper($w[0] ?? ''))->implode('');
                        $roleColors   = [
                            'super_admin'     => 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400',
                            'admin'           => 'bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-400',
                            'headmaster'      => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-400',
                            'hod'             => 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400',
                            'class_teacher'   => 'bg-cyan-100 text-cyan-700 dark:bg-cyan-500/20 dark:text-cyan-400',
                            'subject_teacher' => 'bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-400',
                            'student'         => 'bg-gray-100 text-gray-600 dark:bg-gray-500/20 dark:text-gray-400',
                            'accountant'      => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400',
                        ];
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">

                        {{-- User --}}
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full {{ $avatarBg }} flex items-center justify-center text-white text-xs font-bold flex-shrink-0 select-none">
                                    {{ $initials }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-medium text-gray-900 dark:text-white truncate">{{ $user->name }}</p>
                                    <p class="text-xs text-gray-400 truncate">{{ $user->email }}</p>
                                </div>
                            </div>
                        </td>

                        {{-- Username --}}
                        <td>
                            <span class="font-mono text-xs bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 px-2 py-1 rounded">
                                {{ $user->username }}
                            </span>
                        </td>

                        {{-- Roles --}}
                        <td>
                            <div class="flex flex-wrap gap-1">
                                @forelse($user->roles as $role)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $roleColors[$role->name] ?? 'bg-gray-100 text-gray-600 dark:bg-gray-500/20 dark:text-gray-400' }}">
                                    {{ ucwords(str_replace('_', ' ', $role->name)) }}
                                </span>
                                @empty
                                <span class="text-xs text-gray-400 italic">No role</span>
                                @endforelse
                            </div>
                        </td>

                        {{-- Status --}}
                        <td>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold
                                    {{ $user->is_active
                                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400'
                                        : 'bg-red-100 text-red-600 dark:bg-red-500/20 dark:text-red-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $user->is_active ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                @if($user->isLocked())
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-400"
                                      title="Locked until {{ $user->locked_until->format('d M H:i') }}">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                    </svg>
                                    Locked
                                </span>
                                @endif
                            </div>
                        </td>

                        {{-- Joined --}}
                        <td class="text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            {{ $user->created_at->format('d M Y') }}
                        </td>

                        {{-- Actions --}}
                        <td>
                            <div class="flex items-center justify-end gap-1" x-data="{ open: false }" @click.outside="open = false">

                                {{-- View (always visible) --}}
                                <a href="{{ route('admin.users.show', $user) }}"
                                   class="p-1.5 text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                   title="View profile">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>

                                @can('manage_users')
                                {{-- More actions dropdown --}}
                                <div class="relative">
                                    <button @click="open = !open"
                                            class="p-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                            title="More actions">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                                        </svg>
                                    </button>

                                    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-100"
                                         x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                         x-transition:leave="transition ease-in duration-75"
                                         x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                                         class="absolute right-0 top-9 z-20 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg w-48 py-1 origin-top-right">

                                        <a href="{{ route('admin.users.edit', $user) }}"
                                           class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                            <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                            Edit User
                                        </a>

                                        <form method="POST" action="{{ route('admin.users.reset-password', $user) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                                </svg>
                                                Reset Password
                                            </button>
                                        </form>

                                        <div class="border-t border-gray-100 dark:border-gray-700 my-1"></div>

                                        <form method="POST" action="{{ route('admin.users.toggle', $user) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit"
                                                    class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50
                                                        {{ $user->is_active ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                                @if($user->is_active)
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                </svg>
                                                Deactivate
                                                @else
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                Activate
                                                @endif
                                            </button>
                                        </form>

                                        @if($user->id !== auth()->id())
                                        <div class="border-t border-gray-100 dark:border-gray-700 my-1"></div>
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}">
                                            @csrf @method('DELETE')
                                            <button type="button"
                                                    onclick="swalSubmit(this, 'Delete User', 'Delete {{ addslashes($user->name) }}? This cannot be undone.', 'Delete')"
                                                    class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                Delete User
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-16 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center">
                                    <svg class="w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-700 dark:text-gray-300">No users found</p>
                                    <p class="text-sm text-gray-400 mt-1">
                                        @if(request()->hasAny(['search', 'role', 'status']))
                                            Try adjusting your filters or <a href="{{ route('admin.users.index') }}" class="text-primary-600 dark:text-primary-400 hover:underline">clear them</a>.
                                        @else
                                            Get started by adding the first user.
                                        @endif
                                    </p>
                                </div>
                                @can('manage_users')
                                @unless(request()->hasAny(['search', 'role', 'status']))
                                <a href="{{ route('admin.users.create') }}" class="btn-primary mt-2">+ New User</a>
                                @endunless
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
        <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
            {{ $users->withQueryString()->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
