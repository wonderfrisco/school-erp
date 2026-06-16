@extends('layouts.app')
@section('page_title', 'Teaching Load')

@section('breadcrumb')
    <a href="{{ route('admin.staff.index') }}" class="hover:text-primary-600">Staff</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Teaching Load</span>
@endsection

@section('content')
<div class="space-y-5">

    {{-- ── Header ── --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Teaching Load</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                Subject assignments per teaching staff
                @if($activeYear)<span class="font-medium text-gray-600 dark:text-gray-400"> — {{ $activeYear->name }}</span>@endif
            </p>
        </div>
        <a href="{{ route('admin.staff.index') }}" class="btn-secondary text-sm inline-flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back to Staff
        </a>
    </div>

    @if(!$activeYear)
    <div class="rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 px-5 py-4 flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm text-amber-700 dark:text-amber-400">No active academic year is set. Assignments cannot be displayed.</p>
    </div>
    @endif

    {{-- ── Filters ── --}}
    <form method="GET" class="card p-4 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-36">
            <label class="form-label text-[11px]">Class</label>
            <select name="class_id" class="form-input w-full text-sm">
                <option value="">All classes</option>
                @foreach($classes as $cls)
                <option value="{{ $cls->id }}" {{ request('class_id') == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-36">
            <label class="form-label text-[11px]">Department</label>
            <select name="department_id" class="form-input w-full text-sm">
                <option value="">All departments</option>
                @foreach($departments as $dept)
                <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-36">
            <label class="form-label text-[11px]">Role</label>
            <select name="role" class="form-input w-full text-sm">
                <option value="">All roles</option>
                @foreach($teachingRoles as $role)
                <option value="{{ $role }}" {{ request('role') === $role ? 'selected' : '' }}>
                    {{ ucwords(str_replace('_', ' ', $role)) }}
                </option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary text-sm">Filter</button>
            <a href="{{ route('admin.staff.teaching-load') }}" class="btn-secondary text-sm">Reset</a>
        </div>
    </form>

    @if($staff->isEmpty())
    <div class="card text-center py-12">
        <svg class="w-12 h-12 text-gray-200 dark:text-gray-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>
        <p class="text-sm text-gray-500 dark:text-gray-400">No teaching staff found for the selected filters.</p>
    </div>
    @else

    {{-- ── Summary row ── --}}
    @php
        $unassigned = $staff->filter(fn($s) => !$allAssignments->has($s->id));
        $totalLoad  = $allAssignments->map->count()->sum();
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="rounded-2xl p-4 text-center bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-300">
            <p class="text-2xl font-extrabold">{{ $staff->count() }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">Teaching Staff</p>
        </div>
        <div class="rounded-2xl p-4 text-center bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
            <p class="text-2xl font-extrabold">{{ $totalLoad }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">Total Assignments</p>
        </div>
        <div class="rounded-2xl p-4 text-center {{ $unassigned->isEmpty() ? 'bg-gray-50 dark:bg-white/5 text-gray-500' : 'bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-400' }}">
            <p class="text-2xl font-extrabold">{{ $unassigned->count() }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">Unassigned</p>
        </div>
        <div class="rounded-2xl p-4 text-center bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-300">
            <p class="text-2xl font-extrabold">{{ $staff->count() > 0 ? round($totalLoad / $staff->count(), 1) : 0 }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">Avg Load</p>
        </div>
    </div>

    @if($unassigned->isNotEmpty())
    <div class="rounded-2xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700 px-5 py-4 flex gap-3">
        <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <div>
            <p class="text-sm font-semibold text-red-700 dark:text-red-400">{{ $unassigned->count() }} staff {{ $unassigned->count() === 1 ? 'member has' : 'members have' }} no teaching assignments</p>
            <p class="text-xs text-red-600 dark:text-red-400/80 mt-0.5">
                {{ $unassigned->pluck('full_name')->implode(', ') }}
            </p>
        </div>
    </div>
    @endif

    {{-- ── Staff table ── --}}
    <div class="card overflow-hidden p-0">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 dark:bg-white/[0.03] border-b border-gray-100 dark:border-white/5">
                    <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Staff</th>
                    <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider hidden sm:table-cell">Department</th>
                    <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider hidden sm:table-cell">Roles</th>
                    <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Assignments</th>
                    <th class="px-5 py-3 text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider text-center">Load</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @foreach($staff as $member)
                @php
                    $memberAssignments = $allAssignments->get($member->id, collect());
                    $load = $memberAssignments->count();
                    $roles = $member->user?->roles->pluck('name') ?? collect();
                @endphp
                <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors {{ $load === 0 ? 'bg-red-50/40 dark:bg-red-500/5' : '' }}">
                    {{-- Staff name + number --}}
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center flex-shrink-0 text-xs font-bold text-primary-600 dark:text-primary-400">
                                {{ substr($member->full_name, 0, 1) }}
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white leading-tight">{{ $member->full_name }}</p>
                                <p class="text-[11px] text-gray-400 font-mono">{{ $member->staff_number }}</p>
                            </div>
                        </div>
                    </td>

                    {{-- Department --}}
                    <td class="px-5 py-4 text-gray-600 dark:text-gray-400 hidden sm:table-cell">
                        {{ $member->department?->name ?? '—' }}
                    </td>

                    {{-- Roles --}}
                    <td class="px-5 py-4 hidden sm:table-cell">
                        <div class="flex flex-wrap gap-1">
                            @forelse($roles->intersect($teachingRoles) as $role)
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold
                                {{ $role === 'hod' ? 'bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-400' :
                                   ($role === 'subject_coordinator' ? 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400' :
                                   ($role === 'class_teacher' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' :
                                   'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-400')) }}">
                                {{ ucwords(str_replace('_', ' ', $role)) }}
                            </span>
                            @empty
                            <span class="text-[11px] text-gray-400">No role</span>
                            @endforelse
                        </div>
                    </td>

                    {{-- Assignments --}}
                    <td class="px-5 py-4">
                        @if($load === 0)
                        <span class="inline-flex items-center gap-1 text-xs text-red-500">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Not assigned
                        </span>
                        @else
                        <div class="flex flex-wrap gap-1">
                            @foreach($memberAssignments->take(4) as $assignment)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-500/10 dark:text-orange-400 dark:border-orange-500/20">
                                {{ $assignment->subject?->name }} · {{ $assignment->class?->name }}
                            </span>
                            @endforeach
                            @if($load > 4)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400">
                                +{{ $load - 4 }} more
                            </span>
                            @endif
                        </div>
                        @endif
                    </td>

                    {{-- Load badge --}}
                    <td class="px-5 py-4 text-center">
                        @if($load === 0)
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full text-xs font-bold bg-red-100 text-red-600 dark:bg-red-500/20 dark:text-red-400">0</span>
                        @elseif($load <= 3)
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full text-xs font-bold bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400">{{ $load }}</span>
                        @elseif($load <= 6)
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400">{{ $load }}</span>
                        @else
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full text-xs font-bold bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-400">{{ $load }}</span>
                        @endif
                    </td>

                    {{-- Edit link --}}
                    <td class="px-5 py-4 text-right">
                        @can('manage_staff')
                        <a href="{{ route('admin.staff.edit', $member) }}"
                           class="text-xs text-primary-600 dark:text-primary-400 hover:underline font-medium">
                            Edit
                        </a>
                        @endcan
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @endif

</div>
@endsection
