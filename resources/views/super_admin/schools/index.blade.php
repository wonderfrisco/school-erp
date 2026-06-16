@extends('layouts.app')
@section('page_title', 'Schools')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Super Admin</span>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Schools</span>
@endsection

@section('content')
<div class="space-y-5">

    {{-- ── Header ── --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1 rounded-full bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400">
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                    Super Admin
                </span>
            </div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">School Management</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Provision and manage all schools in the system.</p>
        </div>
        <a href="{{ route('super_admin.schools.create') }}"
           class="btn-primary inline-flex items-center gap-2 text-sm">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add School
        </a>
    </div>

    {{-- Flash --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show"
         class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 flex items-start justify-between gap-3">
        <div class="flex items-start gap-2">
            <svg class="w-4 h-4 text-emerald-600 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm text-emerald-700 dark:text-emerald-400 font-medium">{{ session('success') }}</p>
        </div>
        <button @click="show=false" class="text-emerald-500 hover:text-emerald-700 flex-shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    @endif

    {{-- ── Stats ── --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
        <div class="card text-center py-4">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $totalSchools }}</p>
            <p class="text-xs text-gray-500 mt-0.5">Total Schools</p>
        </div>
        <div class="card text-center py-4">
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ $activeSchools }}</p>
            <p class="text-xs text-gray-500 mt-0.5">Active</p>
        </div>
        <div class="card text-center py-4">
            <p class="text-2xl font-extrabold text-gray-400 dark:text-gray-500">{{ $totalSchools - $activeSchools }}</p>
            <p class="text-xs text-gray-500 mt-0.5">Inactive</p>
        </div>
    </div>

    {{-- ── Table ── --}}
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead>
                <tr>
                    <th>School</th>
                    <th class="hidden md:table-cell">EMIS Code</th>
                    <th class="hidden lg:table-cell">Region / District</th>
                    <th class="text-center">Users</th>
                    <th class="text-center">Students</th>
                    <th class="text-center">Staff</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($schools as $school)
                <tr class="{{ $school->is_active ? '' : 'opacity-60' }}">
                    <td>
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center font-bold text-sm text-primary-700 dark:text-primary-300 flex-shrink-0">
                                {{ strtoupper(substr($school->name, 0, 2)) }}
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $school->name }}</p>
                                <p class="text-[11px] text-gray-400 font-mono">{{ $school->slug }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="font-mono text-xs text-gray-400 hidden md:table-cell">
                        {{ $school->emis_code ?? '—' }}
                    </td>
                    <td class="hidden lg:table-cell">
                        <p class="text-sm text-gray-700 dark:text-gray-300">{{ $school->ges_region ?? '—' }}</p>
                        @if($school->ges_district)
                        <p class="text-[11px] text-gray-400">{{ $school->ges_district }}</p>
                        @endif
                    </td>
                    <td class="text-center text-sm font-semibold text-gray-700 dark:text-gray-300">
                        {{ number_format($school->users_count) }}
                    </td>
                    <td class="text-center text-sm font-semibold text-blue-600 dark:text-blue-400">
                        {{ number_format($school->students_count) }}
                    </td>
                    <td class="text-center text-sm font-semibold text-violet-600 dark:text-violet-400">
                        {{ number_format($school->staff_count) }}
                    </td>
                    <td class="text-center">
                        @if($school->is_active)
                        <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span>Active
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full bg-gray-100 dark:bg-white/10 text-gray-500 font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400 inline-block"></span>Inactive
                        </span>
                        @endif
                    </td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            {{-- Impersonate --}}
                            @if($school->is_active)
                            <form method="POST" action="{{ route('super_admin.schools.impersonate', $school) }}">
                                @csrf
                                <button type="submit" title="Impersonate school admin"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-violet-600 bg-violet-50 border border-violet-200 hover:bg-violet-100 dark:text-violet-400 dark:bg-violet-500/10 dark:border-violet-500/20 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                            </form>
                            @endif
                            {{-- Edit --}}
                            <a href="{{ route('super_admin.schools.edit', $school) }}" title="Edit"
                               class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-amber-600 bg-amber-50 border border-amber-200 hover:bg-amber-100 dark:text-amber-400 dark:bg-amber-500/10 dark:border-amber-500/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>
                            {{-- Toggle --}}
                            <form method="POST" action="{{ route('super_admin.schools.toggle', $school) }}">
                                @csrf @method('PATCH')
                                <button type="submit"
                                        title="{{ $school->is_active ? 'Deactivate' : 'Activate' }}"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg transition-colors
                                            {{ $school->is_active
                                                ? 'text-gray-500 bg-gray-50 border border-gray-200 hover:bg-red-50 hover:text-red-600 hover:border-red-200 dark:text-gray-400 dark:bg-white/5 dark:border-white/10'
                                                : 'text-emerald-600 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 dark:text-emerald-400 dark:bg-emerald-500/10 dark:border-emerald-500/20' }}">
                                    @if($school->is_active)
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                    @else
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    @endif
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-14">
                        <p class="text-sm text-gray-400">No schools yet.</p>
                        <a href="{{ route('super_admin.schools.create') }}" class="mt-2 inline-flex text-xs text-primary-600 hover:underline">Add the first school →</a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        @if($schools->hasPages())
        <div class="px-5 py-3.5 border-t border-gray-100 dark:border-white/5">
            {{ $schools->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
