@extends('layouts.app')
@section('page_title', 'Subjects')

@section('breadcrumb')
    <a href="{{ route('admin.academic.years') }}" class="hover:text-emerald-600">Academic</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Subjects</span>
@endsection

@section('content')
@php
    $coreSubjects     = $subjects->where('type', 'core');
    $electiveSubjects = $subjects->where('type', 'elective');
    $coreActive       = $coreSubjects->where('is_active', true)->count();
    $electiveActive   = $electiveSubjects->where('is_active', true)->count();
@endphp

<div x-data="{
    search: '',
    showInactive: false,
    modal: { open: false, editing: false, id: null, name: '', code: '', type: 'core', level: 'shs', program: '', department_id: '', coordinator_id: '' },

    openAdd(type) {
        this.modal = { open: true, editing: false, id: null, name: '', code: '', type: type || 'core', level: 'shs', program: '', department_id: '', coordinator_id: '' };
    },

    openEdit(s) {
        this.modal = { open: true, editing: true, id: s.id, name: s.name, code: s.code, type: s.type, level: s.level, program: s.program || '', department_id: s.department_id || '', coordinator_id: s.coordinator_id || '' };
    },

    matchesSearch(name, code) {
        const q = this.search.toLowerCase().trim();
        return !q || name.includes(q) || code.includes(q);
    },

    get formAction() {
        return this.modal.editing
            ? '{{ route('admin.academic.subjects.store') }}/' + this.modal.id
            : '{{ route('admin.academic.subjects.store') }}';
    }
}" class="space-y-6">

    {{-- ── ALERTS ── --}}
    @if(session('success'))
    <div class="rounded-xl bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 px-4 py-3 text-sm text-green-700 dark:text-green-400">
        {{ session('success') }}
    </div>
    @endif
    @if($errors->has('delete'))
    <div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-400">
        {{ $errors->first('delete') }}
    </div>
    @endif

    {{-- ── HEADER ── --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Subjects</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                {{ $subjects->where('is_active', true)->count() }} active
                <span class="text-gray-300 dark:text-gray-600 mx-1">·</span>
                {{ $subjects->count() }} total
            </p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            {{-- Search --}}
            <div class="relative">
                <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" x-model="search" placeholder="Search subjects…"
                       class="form-input py-2 text-sm w-44 focus:w-56 transition-all duration-200"
                       style="padding-left:2.25rem;padding-right:.75rem;">
            </div>

            {{-- Show inactive toggle --}}
            <label class="flex items-center gap-2 cursor-pointer select-none">
                <div class="relative">
                    <input type="checkbox" x-model="showInactive" class="sr-only peer">
                    <div class="w-9 h-5 bg-gray-200 dark:bg-white/10 peer-checked:bg-emerald-500 rounded-full transition-colors duration-200"></div>
                    <div class="absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform duration-200 peer-checked:translate-x-4"></div>
                </div>
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 whitespace-nowrap">Show inactive</span>
            </label>

            <button @click="openAdd('core')" class="btn-primary text-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add Subject
            </button>
        </div>
    </div>

    {{-- ── TWO-COLUMN GRID ── --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        {{-- ── CORE SUBJECTS ── --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
            {{-- Section header --}}
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-white/5">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-500/15 flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Core Subjects</h2>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">{{ $coreActive }} active · {{ $coreSubjects->count() }} total</p>
                    </div>
                </div>
                <button @click="openAdd('core')"
                        class="flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 transition-colors px-2.5 py-1.5 rounded-lg hover:bg-emerald-50 dark:hover:bg-emerald-500/10">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Add Core
                </button>
            </div>

            {{-- Rows --}}
            <div class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse($coreSubjects->sortBy('name') as $s)
                <div x-show="(showInactive || {{ $s->is_active ? 'true' : 'false' }}) && matchesSearch('{{ addslashes(strtolower($s->name)) }}', '{{ addslashes(strtolower($s->code)) }}')"
                     class="flex items-center justify-between px-5 py-3 hover:bg-gray-50/70 dark:hover:bg-white/[0.03] transition-colors group">

                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0
                                    {{ $s->is_active ? 'bg-blue-100 dark:bg-blue-500/20' : 'bg-gray-100 dark:bg-white/5' }}">
                            <span class="text-[10px] font-extrabold tracking-wide
                                         {{ $s->is_active ? 'text-blue-700 dark:text-blue-300' : 'text-gray-400 dark:text-gray-500' }}">
                                {{ strtoupper(substr($s->code, 0, 3)) }}
                            </span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-sm font-semibold text-gray-900 dark:text-white leading-tight {{ !$s->is_active ? 'opacity-40' : '' }}">{{ $s->name }}</span>
                                <span class="text-[10px] font-mono text-gray-400 dark:text-gray-500">{{ $s->code }}</span>
                                @if(!$s->is_active)
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-gray-100 dark:bg-white/10 text-gray-400 dark:text-gray-500">Inactive</span>
                                @endif
                            </div>
                            <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-0.5" title="Education level">
                                {{ strtoupper($s->level) }} level
                                @if($s->department) · <span class="text-primary-500 dark:text-primary-400">{{ $s->department->name }}</span>@endif
                                @if($s->coordinator) · Coord: {{ $s->coordinator->name }}@endif
                                @if(($s->class_subjects_count ?? 0) > 0)
                                · <span class="text-emerald-600 dark:text-emerald-400">{{ $s->class_subjects_count }} {{ $s->class_subjects_count === 1 ? 'class' : 'classes' }}</span>
                                @else
                                · <span class="text-amber-500">not assigned to any class</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    {{-- Actions (visible on hover) --}}
                    <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity flex-shrink-0">
                        {{-- Edit --}}
                        <button type="button"
                                @click="openEdit({{ Js::from(['id'=>$s->id,'name'=>$s->name,'code'=>$s->code,'type'=>$s->type,'level'=>$s->level,'program'=>$s->program??'','department_id'=>$s->department_id??'','coordinator_id'=>$s->coordinator_id??'']) }})"
                                title="Edit"
                                class="w-7 h-7 flex items-center justify-center rounded-lg transition-colors
                                       text-amber-600 bg-amber-50 border border-amber-200 hover:bg-amber-100
                                       dark:text-amber-400 dark:bg-amber-500/10 dark:border-amber-500/20 dark:hover:bg-amber-500/20">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        {{-- Toggle active --}}
                        <form method="POST" action="{{ route('admin.academic.subjects.toggle', $s) }}" class="inline">
                            @csrf @method('PATCH')
                            <button type="submit"
                                    title="{{ $s->is_active ? 'Deactivate' : 'Activate' }}"
                                    class="w-7 h-7 flex items-center justify-center rounded-lg transition-colors
                                           {{ $s->is_active
                                               ? 'text-orange-500 bg-orange-50 border border-orange-200 hover:bg-orange-100 dark:text-orange-400 dark:bg-orange-500/10 dark:border-orange-500/20 dark:hover:bg-orange-500/20'
                                               : 'text-emerald-600 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 dark:text-emerald-400 dark:bg-emerald-500/10 dark:border-emerald-500/20 dark:hover:bg-emerald-500/20' }}">
                                @if($s->is_active)
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @else
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @endif
                            </button>
                        </form>
                        {{-- Delete --}}
                        <form method="POST" action="{{ route('admin.academic.subjects.destroy', $s) }}" class="inline">
                            @csrf @method('DELETE')
                            <button type="button"
                                    title="Delete"
                                    onclick="swalSubmit(this, 'Delete Subject', 'Remove {{ addslashes($s->name) }}? This cannot be undone.', 'Delete')"
                                    class="w-7 h-7 flex items-center justify-center rounded-lg transition-colors
                                           text-red-500 bg-red-50 border border-red-200 hover:bg-red-100
                                           dark:text-red-400 dark:bg-red-500/10 dark:border-red-500/20 dark:hover:bg-red-500/20">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="px-5 py-12 text-center">
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-blue-300 dark:text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    </div>
                    <p class="text-sm font-medium text-gray-400 dark:text-gray-500">No core subjects yet</p>
                    <button @click="openAdd('core')" class="mt-2 text-xs text-emerald-600 dark:text-emerald-400 hover:underline">Add one →</button>
                </div>
                @endforelse
            </div>
        </div>

        {{-- ── ELECTIVE SUBJECTS ── --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
            {{-- Section header --}}
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-white/5">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-violet-50 dark:bg-violet-500/15 flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-violet-600 dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Elective Subjects</h2>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">{{ $electiveActive }} active · {{ $electiveSubjects->count() }} total</p>
                    </div>
                </div>
                <button @click="openAdd('elective')"
                        class="flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 transition-colors px-2.5 py-1.5 rounded-lg hover:bg-emerald-50 dark:hover:bg-emerald-500/10">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Add Elective
                </button>
            </div>

            {{-- Rows --}}
            <div class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse($electiveSubjects->sortBy('name') as $s)
                <div x-show="(showInactive || {{ $s->is_active ? 'true' : 'false' }}) && matchesSearch('{{ addslashes(strtolower($s->name)) }}', '{{ addslashes(strtolower($s->code)) }}')"
                     class="flex items-center justify-between px-5 py-3 hover:bg-gray-50/70 dark:hover:bg-white/[0.03] transition-colors group">

                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0
                                    {{ $s->is_active ? 'bg-violet-100 dark:bg-violet-500/20' : 'bg-gray-100 dark:bg-white/5' }}">
                            <span class="text-[10px] font-extrabold tracking-wide
                                         {{ $s->is_active ? 'text-violet-700 dark:text-violet-300' : 'text-gray-400 dark:text-gray-500' }}">
                                {{ strtoupper(substr($s->code, 0, 3)) }}
                            </span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-sm font-semibold text-gray-900 dark:text-white leading-tight {{ !$s->is_active ? 'opacity-40' : '' }}">{{ $s->name }}</span>
                                <span class="text-[10px] font-mono text-gray-400 dark:text-gray-500">{{ $s->code }}</span>
                                @if($s->program)
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-violet-100 dark:bg-violet-500/15 text-violet-700 dark:text-violet-300">{{ $s->program }}</span>
                                @endif
                                @if(!$s->is_active)
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-gray-100 dark:bg-white/10 text-gray-400 dark:text-gray-500">Inactive</span>
                                @endif
                            </div>
                            <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-0.5" title="Education level">
                                {{ strtoupper($s->level) }} level
                                @if($s->department) · <span class="text-primary-500 dark:text-primary-400">{{ $s->department->name }}</span>@endif
                                @if($s->coordinator) · Coord: {{ $s->coordinator->name }}@endif
                                @if(($s->class_subjects_count ?? 0) > 0)
                                · <span class="text-emerald-600 dark:text-emerald-400">{{ $s->class_subjects_count }} {{ $s->class_subjects_count === 1 ? 'class' : 'classes' }}</span>
                                @else
                                · <span class="text-amber-500">not assigned to any class</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    {{-- Actions (visible on hover) --}}
                    <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity flex-shrink-0">
                        {{-- Edit --}}
                        <button type="button"
                                @click="openEdit({{ Js::from(['id'=>$s->id,'name'=>$s->name,'code'=>$s->code,'type'=>$s->type,'level'=>$s->level,'program'=>$s->program??'','department_id'=>$s->department_id??'','coordinator_id'=>$s->coordinator_id??'']) }})"
                                title="Edit"
                                class="w-7 h-7 flex items-center justify-center rounded-lg transition-colors
                                       text-amber-600 bg-amber-50 border border-amber-200 hover:bg-amber-100
                                       dark:text-amber-400 dark:bg-amber-500/10 dark:border-amber-500/20 dark:hover:bg-amber-500/20">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        {{-- Toggle active --}}
                        <form method="POST" action="{{ route('admin.academic.subjects.toggle', $s) }}" class="inline">
                            @csrf @method('PATCH')
                            <button type="submit"
                                    title="{{ $s->is_active ? 'Deactivate' : 'Activate' }}"
                                    class="w-7 h-7 flex items-center justify-center rounded-lg transition-colors
                                           {{ $s->is_active
                                               ? 'text-orange-500 bg-orange-50 border border-orange-200 hover:bg-orange-100 dark:text-orange-400 dark:bg-orange-500/10 dark:border-orange-500/20 dark:hover:bg-orange-500/20'
                                               : 'text-emerald-600 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 dark:text-emerald-400 dark:bg-emerald-500/10 dark:border-emerald-500/20 dark:hover:bg-emerald-500/20' }}">
                                @if($s->is_active)
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @else
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @endif
                            </button>
                        </form>
                        {{-- Delete --}}
                        <form method="POST" action="{{ route('admin.academic.subjects.destroy', $s) }}" class="inline">
                            @csrf @method('DELETE')
                            <button type="button"
                                    title="Delete"
                                    onclick="swalSubmit(this, 'Delete Subject', 'Remove {{ addslashes($s->name) }}? This cannot be undone.', 'Delete')"
                                    class="w-7 h-7 flex items-center justify-center rounded-lg transition-colors
                                           text-red-500 bg-red-50 border border-red-200 hover:bg-red-100
                                           dark:text-red-400 dark:bg-red-500/10 dark:border-red-500/20 dark:hover:bg-red-500/20">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="px-5 py-12 text-center">
                    <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-violet-300 dark:text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                    </div>
                    <p class="text-sm font-medium text-gray-400 dark:text-gray-500">No elective subjects yet</p>
                    <button @click="openAdd('elective')" class="mt-2 text-xs text-emerald-600 dark:text-emerald-400 hover:underline">Add one →</button>
                </div>
                @endforelse
            </div>
        </div>

    </div>

    {{-- ── ADD / EDIT MODAL ── --}}
    <div x-show="modal.open" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="modal.open=false"></div>

        <div class="relative bg-white dark:bg-slate-800 rounded-2xl shadow-2xl max-w-md w-full p-6 z-10"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0">

            {{-- Modal header --}}
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white"
                        x-text="modal.editing ? 'Edit Subject' : 'Add Subject'"></h3>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5"
                       x-text="modal.editing ? 'Update subject details' : 'Fill in the details for the new subject'"></p>
                </div>
                <button @click="modal.open=false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-white/10">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Form (shared for add + edit) --}}
            <form method="POST" :action="formAction" class="space-y-4">
                @csrf
                <template x-if="modal.editing">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-2 gap-3">
                    {{-- Name --}}
                    <div class="col-span-2">
                        <label class="form-label">Subject Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" x-model="modal.name" required
                               placeholder="e.g. Physics"
                               class="form-input w-full">
                    </div>
                    {{-- Code --}}
                    <div>
                        <label class="form-label">Code <span class="text-red-500">*</span></label>
                        <input type="text" name="code" x-model="modal.code" required
                               placeholder="e.g. PHY"
                               class="form-input w-full"
                               style="text-transform:uppercase"
                               @input="modal.code = modal.code.toUpperCase()">
                    </div>
                    {{-- Type --}}
                    <div>
                        <label class="form-label">Type</label>
                        <select name="type" x-model="modal.type" class="form-input w-full">
                            <option value="core">Core</option>
                            <option value="elective">Elective</option>
                        </select>
                    </div>
                    {{-- Level --}}
                    <div>
                        <label class="form-label">
                            Level
                            <span class="text-gray-400 font-normal ml-1" title="The education level this subject belongs to">(?)</span>
                        </label>
                        <select name="level" x-model="modal.level" class="form-input w-full">
                            <option value="shs">SHS — Senior High School</option>
                            <option value="jhs">JHS — Junior High School</option>
                            <option value="all">All Levels</option>
                        </select>
                    </div>
                    {{-- Program --}}
                    <div>
                        <label class="form-label">Program <span class="text-gray-400 font-normal">(optional)</span></label>
                        <select name="program" x-model="modal.program" class="form-input w-full">
                            <option value="">— All programs —</option>
                            @foreach($programs as $prog)
                            <option value="{{ $prog->name }}">{{ $prog->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    {{-- Department --}}
                    <div>
                        <label class="form-label">Department <span class="text-gray-400 font-normal">(optional)</span></label>
                        <select name="department_id" x-model="modal.department_id" class="form-input w-full">
                            <option value="">— No department —</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    {{-- Coordinator --}}
                    <div>
                        <label class="form-label">Coordinator <span class="text-gray-400 font-normal">(optional)</span></label>
                        <select name="coordinator_id" x-model="modal.coordinator_id" class="form-input w-full">
                            <option value="">— Not assigned —</option>
                            @foreach($staff as $s)
                            <option value="{{ $s->user_id }}">{{ $s->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Type indicator pill --}}
                <div class="flex items-center gap-2 py-2.5 px-3 rounded-xl text-xs"
                     :class="modal.type === 'core'
                         ? 'bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-300'
                         : 'bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-300'">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span x-text="modal.type === 'core'
                        ? 'Core subjects are compulsory for all students at this level.'
                        : 'Elective subjects are optional — link a program to group them.'">
                    </span>
                </div>

                <div class="flex gap-3 justify-end pt-1">
                    <button type="button" @click="modal.open=false" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary" x-text="modal.editing ? 'Save Changes' : 'Add Subject'"></button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
