@extends('layouts.app')
@section('page_title', 'Staff Management')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Staff</span>
@endsection

@section('content')
<div class="space-y-5">

    {{-- ── Header ── --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Staff Management</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Teaching and non-teaching staff records.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.staff.teaching-load') }}"
               class="btn-secondary text-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/></svg>
                Teaching Load
            </a>
            @can('view_staff')
            <a href="{{ route('admin.staff.export') }}"
               class="btn-secondary text-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export CSV
            </a>
            @endcan
            @can('manage_staff')
            <a href="{{ route('admin.staff.create') }}" class="btn-primary inline-flex items-center gap-2 text-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add Staff
            </a>
            @endcan
        </div>
    </div>

    {{-- ── Flash messages ── --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show"
         class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 flex items-start justify-between gap-3">
        <div class="flex items-start gap-2">
            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm text-emerald-700 dark:text-emerald-400 font-medium">{{ session('success') }}</p>
        </div>
        <button @click="show=false" class="text-emerald-500 hover:text-emerald-700 flex-shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    @endif

    {{-- ── Stats bar ── --}}
    @php
        $total    = $staff->total();
        $active   = $counts['active']   ?? 0;
        $inactive = $counts['inactive'] ?? 0;
        $teaching = $typeCounts['teaching']     ?? 0;
        $nonTeach = $typeCounts['non-teaching'] ?? 0;
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route('admin.staff.index') }}"
           class="card text-center py-4 transition-shadow hover:shadow-md {{ !request()->hasAny(['status','employment_type','department_id','search']) ? 'ring-2 ring-primary-400' : '' }}">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $total }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Total Staff</p>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['status' => 'active', 'employment_type' => '', 'department_id' => '']) }}"
           class="card text-center py-4 transition-shadow hover:shadow-md {{ request('status') === 'active' ? 'ring-2 ring-emerald-400 bg-emerald-50/60 dark:bg-emerald-900/20' : '' }}">
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ $active }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Active</p>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['employment_type' => 'teaching', 'status' => '', 'department_id' => '']) }}"
           class="card text-center py-4 transition-shadow hover:shadow-md {{ request('employment_type') === 'teaching' ? 'ring-2 ring-blue-400 bg-blue-50/60 dark:bg-blue-900/20' : '' }}">
            <p class="text-2xl font-extrabold text-blue-600 dark:text-blue-400">{{ $teaching }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Teaching</p>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['employment_type' => 'non-teaching', 'status' => '', 'department_id' => '']) }}"
           class="card text-center py-4 transition-shadow hover:shadow-md {{ request('employment_type') === 'non-teaching' ? 'ring-2 ring-violet-400 bg-violet-50/60 dark:bg-violet-900/20' : '' }}">
            <p class="text-2xl font-extrabold text-violet-600 dark:text-violet-400">{{ $nonTeach }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Non-Teaching</p>
        </a>
    </div>

    {{-- ── Filters ── --}}
    <div class="card">
        <form method="GET" class="flex flex-wrap gap-3 items-end" id="staffFilterForm">
            <div class="flex-1 min-w-48">
                <label class="form-label">Search</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Name, number, email…" class="form-input pl-9 w-full">
                </div>
            </div>
            <div>
                <label class="form-label">Type</label>
                <select name="employment_type" class="form-input"
                        onchange="document.getElementById('staffFilterForm').submit()">
                    <option value="">All Types</option>
                    <option value="teaching"     {{ request('employment_type') === 'teaching'     ? 'selected' : '' }}>Teaching</option>
                    <option value="non-teaching" {{ request('employment_type') === 'non-teaching' ? 'selected' : '' }}>Non-Teaching</option>
                </select>
            </div>
            <div>
                <label class="form-label">Department</label>
                <select name="department_id" class="form-input"
                        onchange="document.getElementById('staffFilterForm').submit()">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-input"
                        onchange="document.getElementById('staffFilterForm').submit()">
                    <option value="">All</option>
                    <option value="active"   {{ request('status') === 'active'   ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary text-sm">Filter</button>
                <a href="{{ route('admin.staff.index') }}" class="btn-secondary text-sm">Clear</a>
            </div>
        </form>
    </div>

    {{-- ── Table ── --}}
    <div class="card p-0 overflow-hidden">

        {{-- Pagination info --}}
        @if($staff->total() > 0)
        <div class="px-5 py-2.5 border-b border-gray-50 dark:border-white/[0.04] flex items-center justify-between">
            <p class="text-xs text-gray-400 dark:text-gray-500">
                Showing <span class="font-semibold text-gray-600 dark:text-gray-300">{{ $staff->firstItem() }}–{{ $staff->lastItem() }}</span>
                of <span class="font-semibold text-gray-600 dark:text-gray-300">{{ $staff->total() }}</span> staff
            </p>
        </div>
        @endif

        <table class="school-table">
            <thead>
                <tr>
                    <th>Staff Member</th>
                    <th class="hidden md:table-cell">Staff No.</th>
                    <th>Type</th>
                    <th class="hidden lg:table-cell">Department</th>
                    <th class="hidden lg:table-cell">Class / House</th>
                    <th class="hidden sm:table-cell">Joining</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($staff as $s)
                @php
                    $colors = ['bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300',
                               'bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300',
                               'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                               'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                               'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300'];
                    $color = $colors[$s->id % count($colors)];
                @endphp
                <tr class="{{ $s->status === 'inactive' ? 'opacity-60' : '' }}">

                    {{-- Name + email + roles --}}
                    <td>
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full {{ $color }} flex items-center justify-center font-bold text-sm flex-shrink-0">
                                {{ $s->initials }}
                            </div>
                            <div class="min-w-0">
                                <p class="font-semibold text-gray-900 dark:text-white text-sm truncate">{{ $s->full_name }}</p>
                                <p class="text-[11px] text-gray-400 dark:text-gray-500 truncate">
                                    {{ $s->email ?? $s->phone_number }}
                                </p>
                                @if($s->user && $s->user->roles->isNotEmpty())
                                <div class="flex flex-wrap gap-1 mt-0.5">
                                    @foreach($s->user->roles as $role)
                                    @php
                                        $rc = match($role->name) {
                                            'hod'                => 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
                                            'subject_coordinator'=> 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
                                            'class_teacher'      => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                                            'subject_teacher'    => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
                                            default              => 'bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400',
                                        };
                                    @endphp
                                    <span class="inline-flex text-[9px] px-1.5 py-0.5 rounded font-semibold {{ $rc }}">
                                        {{ ucwords(str_replace('_', ' ', $role->name)) }}
                                    </span>
                                    @endforeach
                                </div>
                                @endif
                            </div>
                        </div>
                    </td>

                    {{-- Staff No. --}}
                    <td class="font-mono text-xs text-gray-400 dark:text-gray-500 hidden md:table-cell">
                        {{ $s->staff_number }}
                    </td>

                    {{-- Type --}}
                    <td>
                        @if($s->employment_type === 'teaching')
                        <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full bg-blue-100 dark:bg-blue-500/20 text-blue-700 dark:text-blue-300 font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span>Teaching
                        </span>
                        @if($s->subjects_count ?? false)
                        <span class="ml-1 text-[10px] text-gray-400">{{ $s->subjects_count }} subj.</span>
                        @endif
                        @else
                        <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full bg-violet-100 dark:bg-violet-500/20 text-violet-700 dark:text-violet-300 font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-violet-500 inline-block"></span>Non-Teaching
                        </span>
                        @endif
                    </td>

                    {{-- Department --}}
                    <td class="hidden lg:table-cell">
                        @if($s->department_name)
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ $s->department_name }}</span>
                        @elseif($s->specialization)
                        <span class="text-xs text-gray-400 italic">{{ $s->specialization }}</span>
                        @else
                        <span class="text-xs text-gray-300 dark:text-gray-600">—</span>
                        @endif
                    </td>

                    {{-- Class / House --}}
                    <td class="hidden lg:table-cell">
                        <div class="flex flex-wrap gap-1">
                            @if($s->class)
                            <span class="inline-flex text-[10px] px-1.5 py-0.5 rounded bg-sky-100 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 font-medium">
                                {{ $s->class->name }}
                            </span>
                            @endif
                            @if($s->house)
                            <span class="inline-flex text-[10px] px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 font-medium">
                                {{ $s->house->name }}
                            </span>
                            @endif
                            @if(!$s->class && !$s->house)
                            <span class="text-xs text-gray-300 dark:text-gray-600">—</span>
                            @endif
                        </div>
                    </td>

                    {{-- Joining + tenure --}}
                    <td class="hidden sm:table-cell">
                        @if($s->joining_date)
                        <p class="text-xs text-gray-700 dark:text-gray-300">{{ $s->joining_date->format('M Y') }}</p>
                        @if($s->tenure)
                        <p class="text-[10px] text-gray-400">{{ $s->tenure }}</p>
                        @endif
                        @else
                        <span class="text-xs text-gray-300 dark:text-gray-600">—</span>
                        @endif
                    </td>

                    {{-- Status --}}
                    <td class="text-center">
                        @if($s->status === 'active')
                        <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span>Active
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full bg-gray-100 dark:bg-white/10 text-gray-500 dark:text-gray-400 font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400 inline-block"></span>Inactive
                        </span>
                        @endif
                    </td>

                    {{-- Actions --}}
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            <a href="{{ route('admin.staff.show', $s) }}" title="View"
                               class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-sky-600 bg-sky-50 border border-sky-200 hover:bg-sky-100 dark:text-sky-400 dark:bg-sky-500/10 dark:border-sky-500/20 dark:hover:bg-sky-500/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </a>
                            @can('manage_staff')
                            <a href="{{ route('admin.staff.edit', $s) }}" title="Edit"
                               class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-amber-600 bg-amber-50 border border-amber-200 hover:bg-amber-100 dark:text-amber-400 dark:bg-amber-500/10 dark:border-amber-500/20 dark:hover:bg-amber-500/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>
                            <form method="POST" action="{{ route('admin.staff.toggle-status', $s) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit"
                                        title="{{ $s->status === 'active' ? 'Deactivate' : 'Activate' }}"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg transition-colors
                                            {{ $s->status === 'active'
                                                ? 'text-gray-500 bg-gray-50 border border-gray-200 hover:bg-red-50 hover:text-red-600 hover:border-red-200 dark:text-gray-400 dark:bg-white/5 dark:border-white/10 dark:hover:bg-red-500/10 dark:hover:text-red-400'
                                                : 'text-emerald-600 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 dark:text-emerald-400 dark:bg-emerald-500/10 dark:border-emerald-500/20' }}">
                                    @if($s->status === 'active')
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                    @else
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    @endif
                                </button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-14">
                        <div class="flex flex-col items-center gap-2">
                            <div class="w-12 h-12 rounded-2xl bg-gray-100 dark:bg-white/5 flex items-center justify-center">
                                <svg class="w-6 h-6 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </div>
                            <p class="text-sm font-medium text-gray-400 dark:text-gray-500">No staff found</p>
                            @if(request()->hasAny(['search','status','employment_type','department_id']))
                            <a href="{{ route('admin.staff.index') }}" class="text-xs text-primary-600 dark:text-primary-400 hover:underline">Clear filters</a>
                            @else
                            @can('manage_staff')
                            <a href="{{ route('admin.staff.create') }}" class="text-xs text-primary-600 dark:text-primary-400 hover:underline">Add the first staff member →</a>
                            @endcan
                            @endif
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($staff->hasPages())
        <div class="px-5 py-3.5 border-t border-gray-100 dark:border-white/5 flex items-center justify-between gap-3">
            <p class="text-xs text-gray-400">
                Page {{ $staff->currentPage() }} of {{ $staff->lastPage() }}
            </p>
            {{ $staff->withQueryString()->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
