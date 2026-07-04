@extends('layouts.app')
@section('page_title', 'All Students')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Students</span>
@endsection

@section('content')
@php
    $canAdmit  = auth()->user()?->can('admit_students')  ? 'true' : 'false';
    $canEdit   = auth()->user()?->can('edit_students')   ? 'true' : 'false';
    $canDelete = auth()->user()?->can('delete_students') ? 'true' : 'false';
    $canImport = auth()->user()?->can('import_students') ? 'true' : 'false';
@endphp

<div x-data="studentsPage()" class="space-y-5">

    {{-- ── HEADER ── --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">All Students</h1>
            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                <p class="text-sm text-gray-500 dark:text-gray-400 flex items-center gap-2">
                    <span class="font-semibold text-gray-700 dark:text-gray-300" x-text="meta.total ? meta.total.toLocaleString() : '0'"></span>
                    <span>students</span>
                    <template x-if="meta.total > 0">
                        <span class="text-gray-300 dark:text-gray-600">·</span>
                    </template>
                    <template x-if="meta.total > 0">
                        <span>showing <span x-text="meta.from"></span>–<span x-text="meta.to"></span></span>
                    </template>
                    <span x-show="loading" class="inline-flex items-center gap-1 text-emerald-500">
                        <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                        <span class="text-xs">Loading…</span>
                    </span>
                </p>
                <div class="hidden sm:flex items-center gap-2 text-xs">
                    <span class="w-px h-3.5 bg-gray-200 dark:bg-gray-700"></span>
                    <span class="font-semibold text-emerald-600 dark:text-emerald-400" x-text="(statusCounts.admitted ?? 0).toLocaleString()"></span>
                    <span class="text-gray-400">admitted</span>
                    <span class="text-gray-300 dark:text-gray-600">·</span>
                    <span class="font-semibold text-blue-600 dark:text-blue-400" x-text="(statusCounts.imported ?? 0).toLocaleString()"></span>
                    <span class="text-gray-400">imported</span>
                    <template x-if="(statusCounts.form_pending ?? 0) > 0">
                        <span class="inline-flex items-center gap-1">
                            <span class="text-gray-300 dark:text-gray-600">·</span>
                            <span class="font-semibold text-amber-600 dark:text-amber-400" x-text="(statusCounts.form_pending ?? 0).toLocaleString()"></span>
                            <span class="text-gray-400">pending</span>
                        </span>
                    </template>
                </div>
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            @can('import_students')
            <a href="{{ route('admin.admission.import') }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-white/5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Import
            </a>
            @endcan
            <a :href="exportHref()"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-white/5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                Export
            </a>
        </div>
    </div>

    {{-- ── STATUS CARDS ── --}}
    <div class="space-y-2">

        {{-- Pipeline label --}}
        <div class="flex items-center gap-3 px-0.5">
            <span class="text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-gray-500 whitespace-nowrap">Admission Pipeline</span>
            <span class="flex-1 h-px bg-gray-100 dark:bg-gray-700/50"></span>
        </div>

        {{-- 5 pipeline stage cards with directional arrows between them --}}
        <div class="flex flex-col sm:flex-row sm:items-stretch gap-2 sm:gap-0">

            {{-- 1. Imported --}}
            <button type="button"
                    @click="f.status = (f.status === 'imported') ? '' : 'imported'"
                    :class="f.status === 'imported' ? 'bg-blue-50 dark:bg-blue-900/20' : 'bg-white dark:bg-gray-800'"
                    style="border-left-color:#3b82f6"
                    class="flex flex-1 items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 border-l-4 px-4 py-3.5 transition-all hover:shadow-sm">
                <div class="text-left min-w-0 pr-2">
                    <p class="text-xs font-medium mb-1" :class="f.status === 'imported' ? 'text-blue-700 dark:text-blue-300' : 'text-gray-500 dark:text-gray-400'">Imported</p>
                    <p class="text-2xl font-bold leading-tight" :class="f.status === 'imported' ? 'text-blue-700 dark:text-blue-300' : 'text-gray-900 dark:text-white'" x-text="(statusCounts.imported ?? 0).toLocaleString()"></p>
                </div>
                <div class="w-10 h-10 rounded-full flex-shrink-0 flex items-center justify-center transition-colors" :class="f.status === 'imported' ? 'bg-blue-100 dark:bg-blue-500/25' : 'bg-blue-50 dark:bg-blue-900/20'">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="width:20px;height:20px" :class="f.status === 'imported' ? 'text-blue-700 dark:text-blue-300' : 'text-blue-400 dark:text-blue-500'">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                </div>
            </button>


            {{-- 2. Form Pending --}}
            <button type="button"
                    @click="f.status = (f.status === 'form_pending') ? '' : 'form_pending'"
                    :class="f.status === 'form_pending' ? 'bg-amber-50 dark:bg-amber-900/20' : 'bg-white dark:bg-gray-800'"
                    style="border-left-color:#f59e0b"
                    class="flex flex-1 items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 border-l-4 px-4 py-3.5 transition-all hover:shadow-sm">
                <div class="text-left min-w-0 pr-2">
                    <p class="text-xs font-medium mb-1" :class="f.status === 'form_pending' ? 'text-amber-700 dark:text-amber-300' : 'text-gray-500 dark:text-gray-400'">Form Pending</p>
                    <p class="text-2xl font-bold leading-tight" :class="f.status === 'form_pending' ? 'text-amber-700 dark:text-amber-300' : 'text-gray-900 dark:text-white'" x-text="(statusCounts.form_pending ?? 0).toLocaleString()"></p>
                </div>
                <div class="w-10 h-10 rounded-full flex-shrink-0 flex items-center justify-center transition-colors" :class="f.status === 'form_pending' ? 'bg-amber-100 dark:bg-amber-500/25' : 'bg-amber-50 dark:bg-amber-900/20'">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="width:20px;height:20px" :class="f.status === 'form_pending' ? 'text-amber-700 dark:text-amber-300' : 'text-amber-400 dark:text-amber-500'">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </button>


            {{-- 3. Form Done --}}
            <button type="button"
                    @click="f.status = (f.status === 'form_completed') ? '' : 'form_completed'"
                    :class="f.status === 'form_completed' ? 'bg-indigo-50 dark:bg-indigo-900/20' : 'bg-white dark:bg-gray-800'"
                    style="border-left-color:#6366f1"
                    class="flex flex-1 items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 border-l-4 px-4 py-3.5 transition-all hover:shadow-sm">
                <div class="text-left min-w-0 pr-2">
                    <p class="text-xs font-medium mb-1" :class="f.status === 'form_completed' ? 'text-indigo-700 dark:text-indigo-300' : 'text-gray-500 dark:text-gray-400'">Form Done</p>
                    <p class="text-2xl font-bold leading-tight" :class="f.status === 'form_completed' ? 'text-indigo-700 dark:text-indigo-300' : 'text-gray-900 dark:text-white'" x-text="(statusCounts.form_completed ?? 0).toLocaleString()"></p>
                </div>
                <div class="w-10 h-10 rounded-full flex-shrink-0 flex items-center justify-center transition-colors" :class="f.status === 'form_completed' ? 'bg-indigo-100 dark:bg-indigo-500/25' : 'bg-indigo-50 dark:bg-indigo-900/20'">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="width:20px;height:20px" :class="f.status === 'form_completed' ? 'text-indigo-700 dark:text-indigo-300' : 'text-indigo-400 dark:text-indigo-500'">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </button>


            {{-- 4. Docs Uploaded --}}
            <button type="button"
                    @click="f.status = (f.status === 'documents_uploaded') ? '' : 'documents_uploaded'"
                    :class="f.status === 'documents_uploaded' ? 'bg-purple-50 dark:bg-purple-900/20' : 'bg-white dark:bg-gray-800'"
                    style="border-left-color:#a855f7"
                    class="flex flex-1 items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 border-l-4 px-4 py-3.5 transition-all hover:shadow-sm">
                <div class="text-left min-w-0 pr-2">
                    <p class="text-xs font-medium mb-1" :class="f.status === 'documents_uploaded' ? 'text-purple-700 dark:text-purple-300' : 'text-gray-500 dark:text-gray-400'">Docs Uploaded</p>
                    <p class="text-2xl font-bold leading-tight" :class="f.status === 'documents_uploaded' ? 'text-purple-700 dark:text-purple-300' : 'text-gray-900 dark:text-white'" x-text="(statusCounts.documents_uploaded ?? 0).toLocaleString()"></p>
                </div>
                <div class="w-10 h-10 rounded-full flex-shrink-0 flex items-center justify-center transition-colors" :class="f.status === 'documents_uploaded' ? 'bg-purple-100 dark:bg-purple-500/25' : 'bg-purple-50 dark:bg-purple-900/20'">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="width:20px;height:20px" :class="f.status === 'documents_uploaded' ? 'text-purple-700 dark:text-purple-300' : 'text-purple-400 dark:text-purple-500'">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                    </svg>
                </div>
            </button>


            {{-- 5. Admitted --}}
            <button type="button"
                    @click="f.status = (f.status === 'admitted') ? '' : 'admitted'"
                    :class="f.status === 'admitted' ? 'bg-emerald-50 dark:bg-emerald-900/20' : 'bg-white dark:bg-gray-800'"
                    style="border-left-color:#10b981"
                    class="flex flex-1 items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 border-l-4 px-4 py-3.5 transition-all hover:shadow-sm">
                <div class="text-left min-w-0 pr-2">
                    <p class="text-xs font-medium mb-1" :class="f.status === 'admitted' ? 'text-emerald-700 dark:text-emerald-300' : 'text-gray-500 dark:text-gray-400'">Admitted</p>
                    <p class="text-2xl font-bold leading-tight" :class="f.status === 'admitted' ? 'text-emerald-700 dark:text-emerald-300' : 'text-gray-900 dark:text-white'" x-text="(statusCounts.admitted ?? 0).toLocaleString()"></p>
                </div>
                <div class="w-10 h-10 rounded-full flex-shrink-0 flex items-center justify-center transition-colors" :class="f.status === 'admitted' ? 'bg-emerald-100 dark:bg-emerald-500/25' : 'bg-emerald-50 dark:bg-emerald-900/20'">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="width:20px;height:20px" :class="f.status === 'admitted' ? 'text-emerald-700 dark:text-emerald-300' : 'text-emerald-400 dark:text-emerald-500'">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </button>
        </div>

        {{-- Secondary statuses: Graduated, Withdrawn, Transferred, GES, Protocol --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">

            <template x-for="([key, label, activeBg, textClasses, iconPath, iconBgActive, accentColor, iconBgInactive]) in secondaryStatuses" :key="key">
                <button type="button"
                        @click="f.status = (f.status === key) ? '' : key"
                        :class="f.status === key ? activeBg : 'bg-white dark:bg-gray-800'"
                        :style="`border-left-color:${accentColor}`"
                        class="relative flex items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 border-l-4 px-4 py-3 transition-all hover:shadow-sm">
                    <div class="text-left min-w-0 pr-2">
                        <p class="text-xs font-medium mb-0.5 truncate"
                           :class="f.status === key ? textClasses : 'text-gray-500 dark:text-gray-400'"
                           x-text="label"></p>
                        <p class="text-xl font-bold leading-tight"
                           :class="f.status === key ? textClasses : 'text-gray-900 dark:text-white'"
                           x-text="(statusCounts[key] ?? 0).toLocaleString()"></p>
                    </div>
                    <div class="w-9 h-9 rounded-full flex-shrink-0 flex items-center justify-center transition-colors"
                         :class="f.status === key ? iconBgActive : iconBgInactive">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"
                             style="width:18px;height:18px" :class="textClasses">
                            <path stroke-linecap="round" stroke-linejoin="round" :d="iconPath"/>
                        </svg>
                    </div>
                </button>
            </template>

            {{-- GES Placement --}}
            <button type="button"
                    @click="f.is_protocol = (f.is_protocol === '0') ? '' : '0'"
                    :class="f.is_protocol === '0' ? 'bg-sky-50 dark:bg-sky-900/20' : 'bg-white dark:bg-gray-800'"
                    style="border-left-color:#0ea5e9"
                    class="relative flex items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 border-l-4 px-4 py-3 transition-all hover:shadow-sm">
                <div class="text-left min-w-0 pr-2">
                    <p class="text-xs font-medium mb-0.5 truncate" :class="f.is_protocol === '0' ? 'text-sky-600 dark:text-sky-400' : 'text-gray-500 dark:text-gray-400'">GES Placement</p>
                    <p class="text-xl font-bold leading-tight" :class="f.is_protocol === '0' ? 'text-sky-700 dark:text-sky-300' : 'text-gray-900 dark:text-white'" x-text="gesCount.toLocaleString()"></p>
                </div>
                <div class="w-9 h-9 rounded-full flex-shrink-0 flex items-center justify-center transition-colors" :class="f.is_protocol === '0' ? 'bg-sky-100 dark:bg-sky-500/25' : 'bg-sky-50 dark:bg-sky-900/20'">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="width:18px;height:18px" :class="f.is_protocol === '0' ? 'text-sky-600 dark:text-sky-400' : 'text-sky-400 dark:text-sky-500'">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </button>

            {{-- Protocol --}}
            <button type="button"
                    @click="f.is_protocol = (f.is_protocol === '1') ? '' : '1'"
                    :class="f.is_protocol === '1' ? 'bg-violet-50 dark:bg-violet-900/20' : 'bg-white dark:bg-gray-800'"
                    style="border-left-color:#8b5cf6"
                    class="relative flex items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 border-l-4 px-4 py-3 transition-all hover:shadow-sm">
                <div class="text-left min-w-0 pr-2">
                    <p class="text-xs font-medium mb-0.5 truncate" :class="f.is_protocol === '1' ? 'text-violet-600 dark:text-violet-400' : 'text-gray-500 dark:text-gray-400'">Protocol</p>
                    <p class="text-xl font-bold leading-tight" :class="f.is_protocol === '1' ? 'text-violet-700 dark:text-violet-300' : 'text-gray-900 dark:text-white'" x-text="protocolCount.toLocaleString()"></p>
                </div>
                <div class="w-9 h-9 rounded-full flex-shrink-0 flex items-center justify-center transition-colors" :class="f.is_protocol === '1' ? 'bg-violet-100 dark:bg-violet-500/25' : 'bg-violet-50 dark:bg-violet-900/20'">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="width:18px;height:18px" :class="f.is_protocol === '1' ? 'text-violet-600 dark:text-violet-400' : 'text-violet-400 dark:text-violet-500'">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
            </button>
        </div>

    </div>

    {{-- ── FILTER TOOLBAR ── --}}
    <div x-data="{ moreOpen: false }"
         class="bg-white dark:bg-gray-800/60 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">

        {{-- Primary bar: search + core filters --}}
        <div class="flex flex-wrap items-center gap-2 p-3">

            {{-- Search --}}
            <div class="relative flex-1 min-w-[200px]">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                </svg>
                <input type="text" x-model.debounce.400ms="f.search"
                       placeholder="Search name, index number, school…"
                       autocomplete="off"
                       class="w-full pl-9 pr-3 py-2 text-sm bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-xl text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:border-transparent transition-all">
            </div>

            {{-- Class --}}
            <select x-model="f.class_id"
                    class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-gray-50 dark:bg-white/5 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-400 min-w-[130px]">
                <option value="">All Classes</option>
                @foreach($classes as $class)
                <option value="{{ $class->id }}">{{ $class->name }}</option>
                @endforeach
            </select>

            {{-- House --}}
            <select x-model="f.house_id"
                    class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-gray-50 dark:bg-white/5 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-400 min-w-[120px]">
                <option value="">All Houses</option>
                @foreach($houses as $house)
                <option value="{{ $house->id }}">{{ $house->name }}</option>
                @endforeach
            </select>

            {{-- Gender --}}
            <select x-model="f.gender"
                    class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-gray-50 dark:bg-white/5 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                <option value="">Any Gender</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
            </select>

            {{-- Boarding --}}
            <select x-model="f.boarding_status"
                    class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-gray-50 dark:bg-white/5 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                <option value="">Day & Boarding</option>
                <option value="Day">Day</option>
                <option value="Boarding">Boarding</option>
            </select>

            {{-- More filters toggle --}}
            <button type="button" @click="moreOpen = !moreOpen"
                    :class="moreOpen ? 'bg-emerald-50 dark:bg-emerald-500/10 border-emerald-300 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-300' : 'bg-gray-50 dark:bg-white/5 border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-400 hover:border-gray-300'"
                    class="inline-flex items-center gap-1.5 text-sm font-medium px-3 py-2 rounded-xl border transition-colors whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                </svg>
                More
                <svg class="w-3 h-3 transition-transform" :class="moreOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>

            {{-- Per page --}}
            <select x-model.number="f.per_page"
                    class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-gray-50 dark:bg-white/5 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-400 ml-auto">
                <option :value="20">20 / page</option>
                <option :value="50">50 / page</option>
                <option :value="100">100 / page</option>
            </select>
        </div>

        {{-- More filters drawer --}}
        <div x-show="moreOpen" x-collapse
             class="border-t border-gray-100 dark:border-white/5 px-3 py-3 bg-gray-50/50 dark:bg-white/[0.02]">
            <div class="flex flex-wrap items-center gap-2">
                {{-- Status --}}
                <select x-model="f.status"
                        class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-white dark:bg-white/5 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    <option value="">All Statuses</option>
                    <option value="imported">Imported</option>
                    <option value="form_pending">Form Pending</option>
                    <option value="form_completed">Form Done</option>
                    <option value="documents_uploaded">Docs Uploaded</option>
                    <option value="admitted">Admitted</option>
                    <option value="graduated">Graduated</option>
                    <option value="withdrawn">Withdrawn</option>
                    <option value="transferred">Transferred</option>
                </select>

                {{-- Programme --}}
                <select x-model="f.program"
                        class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-white dark:bg-white/5 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    <option value="">All Programmes</option>
                    @foreach($programs as $prog)
                    <option value="{{ $prog->name }}">{{ $prog->name }}</option>
                    @endforeach
                </select>

                {{-- Entry type --}}
                <select x-model="f.is_protocol"
                        class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-white dark:bg-white/5 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    <option value="">GES & Protocol</option>
                    <option value="0">GES Only</option>
                    <option value="1">Protocol Only</option>
                </select>

                @if($examYears->count())
                <select x-model="f.exam_year"
                        class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-white dark:bg-white/5 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    <option value="">All Exam Years</option>
                    @foreach($examYears as $yr)
                    <option value="{{ $yr }}">{{ $yr }}</option>
                    @endforeach
                </select>
                @endif

                @if($academicYears->count())
                <select x-model="f.academic_year_id"
                        class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-white dark:bg-white/5 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    <option value="">All Academic Years</option>
                    @foreach($academicYears as $ay)
                    <option value="{{ $ay->id }}">{{ $ay->name }}{{ $ay->is_active ? ' ✓' : '' }}</option>
                    @endforeach
                </select>
                @endif
            </div>
        </div>

        {{-- Active filter chips --}}
        <div x-show="activeFilterCount > 0" x-cloak
             class="flex flex-wrap items-center gap-1.5 px-3 pb-3">
            <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide mr-1">Active:</span>

            <template x-if="f.search">
                <span class="inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/25">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                    "<span x-text="f.search"></span>"
                    <button @click="f.search = ''" class="ml-0.5 hover:text-emerald-900 dark:hover:text-white transition-colors">✕</button>
                </span>
            </template>
            <template x-if="f.status">
                <span class="inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1 rounded-full bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-500/25">
                    Status: <span x-text="f.status.replace('_',' ')"></span>
                    <button @click="f.status = ''" class="ml-0.5 hover:text-blue-900 dark:hover:text-white">✕</button>
                </span>
            </template>
            <template x-if="f.gender">
                <span class="inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1 rounded-full bg-pink-50 dark:bg-pink-500/10 text-pink-700 dark:text-pink-300 border border-pink-200 dark:border-pink-500/25">
                    <span x-text="f.gender.charAt(0).toUpperCase() + f.gender.slice(1)"></span>
                    <button @click="f.gender = ''" class="ml-0.5 hover:text-pink-900 dark:hover:text-white">✕</button>
                </span>
            </template>
            <template x-if="f.boarding_status">
                <span class="inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1 rounded-full bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-300 border border-violet-200 dark:border-violet-500/25">
                    <span x-text="f.boarding_status"></span>
                    <button @click="f.boarding_status = ''" class="ml-0.5 hover:text-violet-900 dark:hover:text-white">✕</button>
                </span>
            </template>

            <button type="button" @click="clearFilters()"
                    class="inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1 rounded-full bg-gray-100 dark:bg-white/8 text-gray-500 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-white/15 transition-colors ml-1">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                Clear all
            </button>
        </div>
    </div>

    {{-- ── FLOATING BULK BAR ── --}}
    <div x-show="selected.length > 0 || selectAllMatching" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-4"
         class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 flex items-center gap-2 flex-wrap
                bg-gray-900 dark:bg-gray-700 text-white rounded-2xl shadow-2xl px-4 py-3">
        <span class="text-sm font-semibold whitespace-nowrap"><span x-text="selectionCount.toLocaleString()"></span> selected</span>
        <div class="w-px h-5 bg-white/20"></div>
        <button type="button" @click="bulkAdmit()"
                x-show="{{ $canAdmit }}"
                class="flex items-center gap-1.5 bg-emerald-500 hover:bg-emerald-400 text-white text-sm font-semibold px-3 py-1.5 rounded-lg transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            Admit
        </button>
        <button type="button" @click="showClassModal = true"
                x-show="{{ $canEdit }}"
                class="flex items-center gap-1.5 bg-blue-500 hover:bg-blue-400 text-white text-sm font-semibold px-3 py-1.5 rounded-lg transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            Assign Class
        </button>
        <button type="button" @click="showHouseModal = true"
                x-show="{{ $canEdit }}"
                class="flex items-center gap-1.5 bg-violet-500 hover:bg-violet-400 text-white text-sm font-semibold px-3 py-1.5 rounded-lg transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Assign House
        </button>
        <button type="button" @click="showStatusModal = true"
                class="flex items-center gap-1.5 bg-amber-500 hover:bg-amber-400 text-white text-sm font-semibold px-3 py-1.5 rounded-lg transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            Set Status
        </button>
        <button type="button" @click="showResidentialModal = true"
                class="flex items-center gap-1.5 bg-cyan-500 hover:bg-cyan-400 text-white text-sm font-semibold px-3 py-1.5 rounded-lg transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            Day/Boarding
        </button>
        <a :href="exportHref()" class="flex items-center gap-1.5 bg-white/10 hover:bg-white/20 text-sm font-medium px-3 py-1.5 rounded-lg transition-colors whitespace-nowrap">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
            Export
        </a>
        <button type="button" @click="clearSelection()" class="text-white/50 hover:text-white transition-colors ml-1">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    {{-- ── ASSIGN CLASS MODAL ── --}}
    <div x-show="showClassModal" x-cloak x-transition
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
         @click.self="showClassModal = false">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm p-6">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">Assign Class</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Assign <span class="font-semibold text-gray-700 dark:text-gray-300" x-text="selectionCount.toLocaleString()"></span> student(s) to:</p>
            <select x-model="bulkClass" class="form-input w-full mb-4">
                <option value="">Select class…</option>
                @foreach($classes as $class)
                <option value="{{ $class->id }}">{{ $class->name }}</option>
                @endforeach
            </select>
            <div class="flex gap-2 justify-end">
                <button type="button" @click="showClassModal = false" class="btn-secondary text-sm">Cancel</button>
                <button type="button" @click="doBulkClass()" :disabled="!bulkClass || bulkLoading"
                        class="btn-primary text-sm px-5">
                    <span x-show="bulkLoading" class="inline-flex items-center gap-1.5"><svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>Saving…</span>
                    <span x-show="!bulkLoading">Assign</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ── ASSIGN HOUSE MODAL ── --}}
    <div x-show="showHouseModal" x-cloak x-transition
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
         @click.self="showHouseModal = false">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm p-6">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">Assign House</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Assign <span class="font-semibold text-gray-700 dark:text-gray-300" x-text="selectionCount.toLocaleString()"></span> student(s) to:</p>
            <select x-model="bulkHouse" class="form-input w-full mb-4">
                <option value="">Select house…</option>
                @foreach($houses as $house)
                <option value="{{ $house->id }}">{{ $house->name }}</option>
                @endforeach
            </select>
            <div class="flex gap-2 justify-end">
                <button type="button" @click="showHouseModal = false" class="btn-secondary text-sm">Cancel</button>
                <button type="button" @click="doBulkHouse()" :disabled="!bulkHouse || bulkLoading"
                        class="btn-primary text-sm px-5">
                    <span x-show="bulkLoading" class="inline-flex items-center gap-1.5"><svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>Saving…</span>
                    <span x-show="!bulkLoading">Assign</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ── SET STATUS MODAL ── --}}
    <div x-show="showStatusModal" x-cloak x-transition
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
         @click.self="showStatusModal = false">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm p-6">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">Change Status</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Change <span class="font-semibold text-gray-700 dark:text-gray-300" x-text="selectionCount.toLocaleString()"></span> student(s) to:</p>
            <select x-model="bulkStatus" class="form-input w-full mb-4">
                <option value="">Select status…</option>
                <option value="imported">Imported</option>
                <option value="form_pending">Form Pending</option>
                <option value="form_completed">Form Done</option>
                <option value="documents_uploaded">Docs Uploaded</option>
            </select>
            <p class="text-xs text-amber-600 dark:text-amber-400 mb-4">Admitted students are never downgraded.</p>
            <div class="flex gap-2 justify-end">
                <button type="button" @click="showStatusModal = false" class="btn-secondary text-sm">Cancel</button>
                <button type="button" @click="doBulkStatus()" :disabled="!bulkStatus || bulkLoading"
                        class="btn-primary text-sm px-5">
                    <span x-show="bulkLoading" class="inline-flex items-center gap-1.5"><svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>Saving…</span>
                    <span x-show="!bulkLoading">Update</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ── DAY/BOARDING MODAL ── --}}
    <div x-show="showResidentialModal" x-cloak x-transition
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
         @click.self="showResidentialModal = false">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm p-6">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">Change Day/Boarding</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Change <span class="font-semibold text-gray-700 dark:text-gray-300" x-text="selectionCount.toLocaleString()"></span> student(s) to:</p>
            <select x-model="bulkResidential" class="form-input w-full mb-4">
                <option value="">Select…</option>
                <option value="Day">Day</option>
                <option value="Boarding">Boarding</option>
            </select>
            <div class="flex gap-2 justify-end">
                <button type="button" @click="showResidentialModal = false" class="btn-secondary text-sm">Cancel</button>
                <button type="button" @click="doBulkResidential()" :disabled="!bulkResidential || bulkLoading"
                        class="btn-primary text-sm px-5">
                    <span x-show="bulkLoading" class="inline-flex items-center gap-1.5"><svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>Saving…</span>
                    <span x-show="!bulkLoading">Update</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ── TABLE / CARDS ── --}}
    <div class="bg-white dark:bg-gray-800/60 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">

        {{-- Select-all-matching banners --}}
        <div x-show="allCurrentPageSelected && !selectAllMatching && meta.total > students.length" x-cloak
             class="bg-blue-50 dark:bg-blue-900/20 border-b border-blue-100 dark:border-blue-800 px-4 py-2.5 text-sm text-center text-blue-700 dark:text-blue-300">
            All <strong x-text="students.length"></strong> on this page are selected.
            <button type="button" @click="selectAllMatching = true"
                    class="font-semibold underline hover:text-blue-900 dark:hover:text-blue-100 ml-1">
                Select all <span x-text="meta.total?.toLocaleString()"></span> matching
            </button>
        </div>
        <div x-show="selectAllMatching" x-cloak
             class="bg-emerald-50 dark:bg-emerald-900/20 border-b border-emerald-100 dark:border-emerald-800 px-4 py-2.5 text-sm text-center text-emerald-700 dark:text-emerald-300">
            All <strong x-text="meta.total?.toLocaleString()"></strong> matching students are selected.
            <button type="button" @click="clearSelection()"
                    class="font-semibold underline hover:text-emerald-900 dark:hover:text-emerald-100 ml-1">Clear</button>
        </div>

        {{-- ══════════ MOBILE CARD VIEW (below sm) ══════════ --}}
        <div class="sm:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
            <template x-for="(s, i) in students" :key="'card-' + s.id">
                <div>
                    {{-- Card header row --}}
                    <div class="flex items-center gap-3 px-4 py-4 cursor-pointer transition-colors"
                         :class="isExpanded(s.id) ? 'bg-blue-50/60 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-700/20'"
                         @click="toggleExpand(s.id)">

                        {{-- Checkbox --}}
                        <div @click.stop>
                            <input type="checkbox" :checked="isSelected(s.id)" @change="toggle(s.id)"
                                   class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        </div>

                        {{-- Avatar --}}
                        <div class="w-10 h-10 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 overflow-hidden bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300">
                            <template x-if="s.passport_photo">
                                <img :src="s.passport_photo" class="w-full h-full object-cover rounded-full">
                            </template>
                            <span x-show="!s.passport_photo" x-text="initials(s.full_name)"></span>
                        </div>

                        {{-- Name + index --}}
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-gray-900 dark:text-white text-sm truncate" x-text="s.full_name"></p>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5 flex items-center gap-2">
                                <span class="font-mono" x-text="s.index_number"></span>
                                <span x-show="s.program" class="text-gray-300 dark:text-gray-600">·</span>
                                <span x-text="s.program || ''"></span>
                            </p>
                        </div>

                        {{-- Status + expand toggle --}}
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <template x-for="[key, label, activeClasses, textClasses] in statusPipelineList" :key="key">
                                <span x-show="s.admission_status === key"
                                      class="hidden xs:inline-flex text-[10px] font-bold px-2 py-0.5 rounded-full border"
                                      :class="activeClasses + ' ' + textClasses"
                                      x-text="label"></span>
                            </template>
                            <span class="w-6 h-6 flex items-center justify-center rounded-full flex-shrink-0 transition-all border"
                                  :class="isExpanded(s.id) ? 'bg-gray-100 dark:bg-white/10 border-gray-300 dark:border-white/20' : 'bg-white dark:bg-white/5 border-gray-200 dark:border-white/10'">
                                <svg class="w-3 h-3 text-gray-500 dark:text-gray-400 transition-transform duration-200"
                                     :class="isExpanded(s.id) ? 'rotate-180' : ''"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </span>
                        </div>
                    </div>

                    {{-- Expanded detail panel (mobile) --}}
                    <div x-show="isExpanded(s.id)" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="px-4 pb-4 bg-blue-50/40 dark:bg-blue-900/10 border-t border-blue-100 dark:border-blue-800/40">

                        <div class="grid grid-cols-2 gap-x-4 gap-y-3 pt-3">
                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Status</p>
                                <template x-for="[key, label, ac, tc] in statusPipelineList" :key="key">
                                    <span x-show="s.admission_status === key"
                                          class="inline-flex text-xs font-bold px-2 py-0.5 rounded-full border mt-0.5"
                                          :class="ac + ' ' + tc" x-text="label"></span>
                                </template>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Aggregate</p>
                                <p class="text-sm font-bold text-gray-900 dark:text-white mt-0.5" x-text="s.aggregate || '—'"></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Date of Birth</p>
                                <p class="text-sm text-gray-800 dark:text-gray-200 mt-0.5">
                                    <span x-text="s.date_of_birth || '—'"></span>
                                    <span x-show="s.age" class="text-gray-400 text-xs" x-text="s.age ? ` (${s.age} yrs)` : ''"></span>
                                </p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Gender / Type</p>
                                <p class="text-sm text-gray-800 dark:text-gray-200 mt-0.5">
                                    <span x-text="s.gender ? s.gender.charAt(0).toUpperCase() + s.gender.slice(1) : '—'"></span>
                                    <span x-show="s.status" class="text-gray-400"> · </span>
                                    <span x-text="s.status || ''"></span>
                                </p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Class</p>
                                <p class="text-sm text-gray-800 dark:text-gray-200 mt-0.5" x-text="s.class_name || '—'"></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">House</p>
                                <p class="text-sm text-gray-800 dark:text-gray-200 mt-0.5" x-text="s.house_name || '—'"></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Basic School</p>
                                <p class="text-sm text-gray-800 dark:text-gray-200 mt-0.5" x-text="s.basic_school || '—'"></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Raw Score</p>
                                <p class="text-sm text-gray-800 dark:text-gray-200 mt-0.5" x-text="s.raw_score || '—'"></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Contact</p>
                                <p class="text-sm text-gray-800 dark:text-gray-200 mt-0.5" x-text="s.contact || '—'"></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Exam Year</p>
                                <p class="text-sm text-gray-800 dark:text-gray-200 mt-0.5" x-text="s.exam_year || '—'"></p>
                            </div>
                        </div>

                        {{-- Mobile action buttons --}}
                        <div class="flex gap-2 mt-4 flex-wrap" @click.stop>
                            <a :href="baseUrl + '/' + s.id"
                               class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-500/10 dark:text-blue-300 dark:border-blue-500/20">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                View
                            </a>
                            <a x-show="{{ $canEdit }}" :href="baseUrl + '/' + s.id + '/edit'"
                               class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/20">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                Edit
                            </a>
                            <button x-show="{{ $canAdmit }} && s.admission_status === 'documents_uploaded'"
                                    @click="admitStudent(s)"
                                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/20">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Admit
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            {{-- Mobile empty state --}}
            <div x-show="students.length === 0 && !loading" class="py-16 text-center">
                <p class="text-sm text-gray-400 dark:text-gray-500">No students match your filters</p>
                <button type="button" @click="clearFilters()" class="text-xs text-emerald-600 hover:underline mt-1">Clear filters</button>
            </div>

            {{-- Mobile skeleton --}}
            <template x-if="loading && students.length === 0">
                <div>
                    <template x-for="n in 5" :key="n">
                        <div class="flex items-center gap-3 px-4 py-4 border-b border-gray-100 dark:border-gray-700/60">
                            <div class="w-4 h-4 bg-gray-200 dark:bg-gray-700 rounded animate-pulse flex-shrink-0"></div>
                            <div class="w-10 h-10 bg-gray-200 dark:bg-gray-700 rounded-full animate-pulse flex-shrink-0"></div>
                            <div class="flex-1 space-y-2">
                                <div class="w-40 h-3 bg-gray-200 dark:bg-gray-700 rounded animate-pulse"></div>
                                <div class="w-28 h-2.5 bg-gray-200 dark:bg-gray-700 rounded animate-pulse"></div>
                            </div>
                            <div class="w-16 h-5 bg-gray-200 dark:bg-gray-700 rounded-full animate-pulse"></div>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        {{-- ══════════ DESKTOP TABLE VIEW (sm+) ══════════ --}}
        <div class="hidden sm:block">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/8 bg-slate-100/80 dark:bg-white/[0.04] text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest">
                            <th class="w-10 px-3 py-3.5 text-left sticky left-0 bg-gray-50/95 dark:bg-slate-800/95 z-10">
                                <input type="checkbox"
                                       :checked="allCurrentPageSelected"
                                       x-effect="$el.indeterminate = someCurrentPageSelected"
                                       @change="toggleAll($event.target.checked)"
                                       class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                            </th>
                            <th class="w-10 px-2 py-3.5 text-center sticky left-10 bg-gray-50/95 dark:bg-slate-800/95 z-10">#</th>
                            <th class="px-3 py-3.5 text-left sticky left-[80px] bg-gray-50/95 dark:bg-slate-800/95 z-10 shadow-[2px_0_8px_-2px_rgba(0,0,0,0.06)] cursor-pointer hover:text-gray-700 dark:hover:text-gray-200 select-none" @click="sortBy('full_name')">
                                <span class="flex items-center gap-1">Student <span class="text-emerald-500" x-text="sortIcon('full_name')"></span></span>
                            </th>
                            <th class="hidden md:table-cell px-3 py-3.5 text-left cursor-pointer hover:text-gray-700 dark:hover:text-gray-200 select-none" @click="sortBy('index_number')">
                                <span class="flex items-center gap-1">Index No. <span class="text-emerald-500" x-text="sortIcon('index_number')"></span></span>
                            </th>
                            <th class="px-3 py-3.5 text-left">Status</th>
                            <th class="px-3 py-3.5 text-center cursor-pointer hover:text-gray-700 dark:hover:text-gray-200 select-none w-14" @click="sortBy('aggregate')">
                                <span class="flex items-center justify-center gap-1">Agg <span class="text-emerald-500" x-text="sortIcon('aggregate')"></span></span>
                            </th>
                            <th class="hidden lg:table-cell px-3 py-3.5 text-left cursor-pointer hover:text-gray-700 dark:hover:text-gray-200 select-none" @click="sortBy('gender')">
                                <span class="flex items-center gap-1">Gender <span class="text-emerald-500" x-text="sortIcon('gender')"></span></span>
                            </th>
                            <th class="hidden xl:table-cell px-3 py-3.5 text-left">Type</th>
                            <th class="px-3 py-3.5 text-right sticky right-0 bg-gray-50/95 dark:bg-slate-800/95">Actions</th>
                        </tr>
                    </thead>

                    <template x-for="(s, i) in students" :key="s.id">
                        <tbody>
                            {{-- Main row --}}
                            <tr class="border-b border-gray-100 dark:border-white/[0.04] border-l-[3px] transition-all cursor-pointer"
                                :class="[
                                    isExpanded(s.id) ? 'bg-blue-50/40 dark:bg-blue-900/10' : (i % 2 === 1 ? 'bg-slate-50/60 dark:bg-white/[0.01] hover:bg-slate-100/70 dark:hover:bg-white/[0.03]' : 'bg-white dark:bg-transparent hover:bg-gray-50/70 dark:hover:bg-white/[0.02]'),
                                    _focusedIndex === i ? 'ring-2 ring-inset ring-emerald-300 dark:ring-emerald-700' : ''
                                ]"
                                :style="{ borderLeftColor: isExpanded(s.id) ? '#93c5fd' : 'transparent' }"
                                @mouseenter="if(!isExpanded(s.id)) $el.style.borderLeftColor='#10b981'"
                                @mouseleave="if(!isExpanded(s.id)) $el.style.borderLeftColor='transparent'"
                                @click="toggleExpand(s.id)">

                                <td class="px-3 py-2.5 sticky left-0 z-10 bg-inherit" @click.stop>
                                    <input type="checkbox"
                                           :checked="isSelected(s.id)"
                                           @change="toggle(s.id)"
                                           class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                </td>

                                <td class="px-2 py-2.5 text-center sticky left-10 z-10 bg-inherit">
                                    <span class="text-xs text-gray-400 dark:text-gray-500 font-medium tabular-nums" x-text="(page - 1) * f.per_page + i + 1"></span>
                                </td>

                            {{-- Avatar + Name (sticky) --}}
                            <td class="px-3 py-2.5 sticky left-[80px] z-10 bg-inherit shadow-[2px_0_8px_-2px_rgba(0,0,0,0.04)]">
                                <div class="flex items-center gap-3">
                                    {{-- Avatar: circular with boarding-type ring --}}
                                    <div class="w-8 h-8 rounded-full flex-shrink-0 overflow-hidden ring-2"
                                         :class="[
                                             s.passport_photo ? '' : (s.gender === 'female' ? 'bg-pink-100 dark:bg-pink-900/30' : 'bg-emerald-100 dark:bg-emerald-900/30'),
                                             s.status === 'Boarding' ? 'ring-blue-200 dark:ring-blue-700/50' : 'ring-slate-200 dark:ring-white/10'
                                         ]">
                                        <template x-if="s.passport_photo">
                                            <img :src="s.passport_photo" class="w-full h-full object-cover">
                                        </template>
                                        <template x-if="!s.passport_photo">
                                            <div class="w-full h-full flex items-center justify-center text-[11px] font-bold"
                                                 :class="s.gender === 'female' ? 'text-pink-600 dark:text-pink-400' : 'text-emerald-700 dark:text-emerald-400'"
                                                 x-text="initials(s.full_name)"></div>
                                        </template>
                                    </div>
                                    {{-- Name --}}
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm text-gray-900 dark:text-white leading-tight truncate" x-text="s.full_name"></p>
                                        <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-0.5 truncate" x-text="s.class_name || ''"></p>
                                    </div>
                                    <span x-show="s.is_protocol"
                                          class="inline-flex items-center text-[9px] font-bold px-1.5 py-0.5 rounded-md bg-violet-100 text-violet-600 dark:bg-violet-900/30 dark:text-violet-300 uppercase tracking-wide flex-shrink-0">P</span>
                                </div>
                            </td>

                            <td class="hidden md:table-cell px-3 py-2.5">
                                <span class="font-mono text-xs bg-gray-100 dark:bg-white/5 text-gray-600 dark:text-gray-400 px-2 py-0.5 rounded-md" x-text="s.index_number"></span>
                            </td>

                            <td class="px-3 py-2.5">
                                <span class="inline-flex items-center text-xs font-semibold px-2.5 py-1 rounded-full"
                                      :class="statusBadge(s.admission_status)"
                                      x-text="statusLabel(s.admission_status)"></span>
                            </td>

                            <td class="px-3 py-2.5 text-center">
                                <template x-if="s.aggregate">
                                    <span class="inline-flex items-center justify-center w-8 h-6 rounded-lg text-white text-xs font-bold shadow-sm"
                                          :class="aggColor(s.aggregate)"
                                          x-text="s.aggregate"></span>
                                </template>
                                <template x-if="!s.aggregate">
                                    <span class="text-gray-300 dark:text-gray-600 text-sm">—</span>
                                </template>
                            </td>

                            <td class="hidden lg:table-cell px-3 py-2.5">
                                <span class="inline-flex items-center gap-1 text-xs font-medium"
                                      :class="s.gender === 'female' ? 'text-pink-600 dark:text-pink-400' : 'text-blue-600 dark:text-blue-400'">
                                    <span x-text="s.gender ? s.gender.charAt(0).toUpperCase() + s.gender.slice(1) : '—'"></span>
                                </span>
                            </td>

                            {{-- Type as styled badge --}}
                            <td class="hidden xl:table-cell px-3 py-2.5">
                                <template x-if="s.status === 'Boarding'">
                                    <span class="inline-flex items-center text-xs font-semibold px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 border border-blue-100 dark:border-blue-700/30">Boarding</span>
                                </template>
                                <template x-if="s.status === 'Day'">
                                    <span class="inline-flex items-center text-xs font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 dark:bg-white/8 dark:text-slate-400 border border-slate-200 dark:border-white/10">Day</span>
                                </template>
                                <template x-if="!s.status">
                                    <span class="text-gray-300 dark:text-gray-600 text-sm">—</span>
                                </template>
                            </td>

                            {{-- Actions — sticky right --}}
                            <td class="px-3 py-2.5 sticky right-0 bg-inherit shadow-[-2px_0_8px_-2px_rgba(0,0,0,0.04)]" @click.stop>
                                <div class="flex items-center gap-1 justify-end">
                                    <a :href="baseUrl + '/' + s.id"
                                       class="w-7 h-7 flex items-center justify-center rounded-lg text-gray-500 hover:text-blue-600 hover:bg-blue-50 dark:hover:text-blue-400 dark:hover:bg-blue-500/10 transition-colors"
                                       title="View profile">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    <a x-show="{{ $canEdit }}" :href="baseUrl + '/' + s.id + '/edit'"
                                       class="w-7 h-7 flex items-center justify-center rounded-lg text-gray-500 hover:text-amber-600 hover:bg-amber-50 dark:hover:text-amber-400 dark:hover:bg-amber-500/10 transition-colors"
                                       title="Edit">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                    <button x-show="{{ $canAdmit }} && s.admission_status === 'documents_uploaded'"
                                            @click.stop="admitStudent(s)"
                                            class="w-7 h-7 flex items-center justify-center rounded-lg text-gray-500 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:text-emerald-400 dark:hover:bg-emerald-500/10 transition-colors"
                                            title="Admit student">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </button>
                                    <button x-show="{{ $canDelete }} && s.admission_status !== 'admitted'"
                                            @click.stop="deleteStudent(s)"
                                            class="w-7 h-7 flex items-center justify-center rounded-lg text-gray-500 hover:text-red-500 hover:bg-red-50 dark:hover:text-red-400 dark:hover:bg-red-500/10 transition-colors"
                                            title="Delete">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        {{-- Desktop expanded detail row — card style --}}
                        <tr x-show="isExpanded(s.id)" x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0">
                            <td colspan="9" class="bg-white dark:bg-transparent border-b border-gray-100 dark:border-white/[0.04] px-4 pb-3 pt-0">
                                <div class="bg-blue-50/50 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-800/30 rounded-xl px-5 py-4">

                                    {{-- Field grid --}}
                                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-x-6 gap-y-4 mb-4">
                                        <div>
                                            <p class="text-[9px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-1">Program</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200" x-text="s.program || '—'"></p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-1">Date of Birth</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200">
                                                <span x-text="s.date_of_birth || '—'"></span>
                                                <span x-show="s.age" class="text-gray-400 text-xs" x-text="s.age ? ` (${s.age} yrs)` : ''"></span>
                                            </p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-1">Basic School</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200" x-text="s.basic_school || '—'"></p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-1">Exam Year</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200" x-text="s.exam_year || '—'"></p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-1">Raw Score</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200" x-text="s.raw_score || '—'"></p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-1">Contact</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200" x-text="s.contact || '—'"></p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-1">Class</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200" x-text="s.class_name || '—'"></p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-1">House</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200" x-text="s.house_name || '—'"></p>
                                        </div>
                                        <div x-show="s.days_pending !== null">
                                            <p class="text-[9px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-1">Days Pending</p>
                                            <p class="text-sm font-medium" :class="s.days_pending > 30 ? 'text-red-600 dark:text-red-400' : 'text-gray-800 dark:text-gray-200'" x-text="s.days_pending + ' days'"></p>
                                        </div>
                                    </div>

                                    {{-- Quick-action bar --}}
                                    <div class="flex items-center gap-2 pt-3 border-t border-blue-100 dark:border-blue-800/30" @click.stop>
                                        <a :href="baseUrl + '/' + s.id"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white dark:bg-white/5 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-white/10 hover:bg-blue-50 hover:text-blue-700 hover:border-blue-200 dark:hover:bg-blue-500/10 dark:hover:text-blue-300 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            View Profile
                                        </a>
                                        <a x-show="{{ $canEdit }}" :href="baseUrl + '/' + s.id + '/edit'"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white dark:bg-white/5 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-white/10 hover:bg-amber-50 hover:text-amber-700 hover:border-amber-200 dark:hover:bg-amber-500/10 dark:hover:text-amber-300 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            Edit
                                        </a>
                                        <button x-show="{{ $canAdmit }} && s.admission_status === 'documents_uploaded'"
                                                @click="admitStudent(s)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            Admit Student
                                        </button>
                                        <button x-show="{{ $canDelete }} && s.admission_status !== 'admitted'"
                                                @click="deleteStudent(s)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white dark:bg-white/5 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-500/20 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors ml-auto">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            Delete
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </template>

                {{-- Empty state --}}
                <tbody x-show="students.length === 0 && !loading">
                    <tr>
                        <td colspan="9" class="text-center py-16">
                            <svg class="w-14 h-14 mx-auto mb-4 text-gray-200 dark:text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <p class="text-sm font-medium text-gray-400 dark:text-gray-500">No students match your filters</p>
                            <button type="button" @click="clearFilters()" class="text-xs text-emerald-600 hover:underline mt-1 inline-block">Clear all filters</button>
                        </td>
                    </tr>
                </tbody>

                {{-- Loading skeleton --}}
                <tbody x-show="loading && students.length === 0">
                    <template x-for="n in 5" :key="n">
                        <tr class="border-b border-gray-100 dark:border-gray-700/60">
                            <td class="px-3 py-3"><div class="w-4 h-4 bg-gray-200 dark:bg-gray-700 rounded animate-pulse"></div></td>
                            <td class="px-2 py-3"><div class="w-4 h-3 bg-gray-200 dark:bg-gray-700 rounded animate-pulse mx-auto"></div></td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 bg-gray-200 dark:bg-gray-700 rounded-full animate-pulse flex-shrink-0"></div>
                                    <div class="w-36 h-3 bg-gray-200 dark:bg-gray-700 rounded animate-pulse"></div>
                                </div>
                            </td>
                            <td class="px-3 py-3"><div class="w-24 h-3 bg-gray-200 dark:bg-gray-700 rounded animate-pulse"></div></td>
                            <td class="px-3 py-3"><div class="w-20 h-5 bg-gray-200 dark:bg-gray-700 rounded-full animate-pulse"></div></td>
                            <td class="hidden md:table-cell px-3 py-3"><div class="w-16 h-3 bg-gray-200 dark:bg-gray-700 rounded animate-pulse"></div></td>
                            <td class="hidden lg:table-cell px-3 py-3"><div class="w-16 h-3 bg-gray-200 dark:bg-gray-700 rounded animate-pulse"></div></td>
                            <td class="px-3 py-3"><div class="w-8 h-6 bg-gray-200 dark:bg-gray-700 rounded-full animate-pulse mx-auto"></div></td>
                            <td class="hidden sm:table-cell px-3 py-3"><div class="w-10 h-3 bg-gray-200 dark:bg-gray-700 rounded animate-pulse"></div></td>
                            <td class="hidden sm:table-cell px-3 py-3"><div class="w-10 h-3 bg-gray-200 dark:bg-gray-700 rounded animate-pulse"></div></td>
                            <td class="px-3 py-3"><div class="w-16 h-7 bg-gray-200 dark:bg-gray-700 rounded animate-pulse ml-auto"></div></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- ── PAGINATION ── --}}
        <div x-show="meta.last_page > 1"
             class="px-5 py-4 border-t border-gray-100 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="text-xs text-gray-500 dark:text-gray-400 order-2 sm:order-1">
                Showing <span class="font-semibold text-gray-700 dark:text-gray-300" x-text="meta.from"></span>–<span class="font-semibold text-gray-700 dark:text-gray-300" x-text="meta.to"></span>
                of <span class="font-semibold text-gray-700 dark:text-gray-300" x-text="meta.total?.toLocaleString()"></span>
            </p>
            <div class="flex items-center gap-1 order-1 sm:order-2">

                {{-- Prev --}}
                <button type="button" @click="goPage(page - 1)" :disabled="page <= 1"
                        style="transition: all 0.15s ease"
                        onmouseenter="if(!this.disabled){this.style.transform='scale(1.12)';this.style.background='#f3f4f6';this.style.borderColor='#9ca3af'}"
                        onmouseleave="if(!this.disabled){this.style.transform='';this.style.background='';this.style.borderColor=''}"
                        onmousedown="if(!this.disabled)this.style.transform='scale(0.9)'"
                        onmouseup="if(!this.disabled)this.style.transform='scale(1.12)'"
                        class="w-8 h-8 flex items-center justify-center rounded-lg border border-gray-200 dark:border-white/10
                               text-gray-500 dark:text-gray-400 bg-white dark:bg-white/5
                               disabled:opacity-35 disabled:cursor-not-allowed">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>

                {{-- Page numbers --}}
                <template x-for="p in pageNumbers" :key="p + '-' + (typeof p)">
                    <button type="button"
                            @click="typeof p === 'number' ? goPage(p) : null"
                            :disabled="typeof p !== 'number'"
                            :style="p === page ? 'transform:scale(1.1)' : ''"
                            x-on:mouseenter="if(typeof p==='number' && p!==page){$el.style.transform='scale(1.12)';$el.style.background='#f3f4f6';$el.style.borderColor='#9ca3af'}"
                            x-on:mouseleave="if(typeof p==='number' && p!==page){$el.style.transform=p===page?'scale(1.1)':'';$el.style.background='';$el.style.borderColor=''}"
                            x-on:mousedown="if(typeof p==='number' && p!==page)$el.style.transform='scale(0.9)'"
                            x-on:mouseup="if(typeof p==='number' && p!==page)$el.style.transform='scale(1.12)'"
                            :class="p === page
                                ? 'bg-emerald-600 border-emerald-600 text-white shadow-lg'
                                : typeof p !== 'number'
                                    ? 'border-transparent text-gray-400 dark:text-gray-500 cursor-default bg-transparent'
                                    : 'border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-300 bg-white dark:bg-white/5'"
                            style="transition: all 0.15s ease"
                            class="w-8 h-8 flex items-center justify-center rounded-lg border text-sm font-semibold"
                            x-text="typeof p === 'number' ? p : '…'">
                    </button>
                </template>

                {{-- Next --}}
                <button type="button" @click="goPage(page + 1)" :disabled="page >= meta.last_page"
                        style="transition: all 0.15s ease"
                        onmouseenter="if(!this.disabled){this.style.transform='scale(1.12)';this.style.background='#f3f4f6';this.style.borderColor='#9ca3af'}"
                        onmouseleave="if(!this.disabled){this.style.transform='';this.style.background='';this.style.borderColor=''}"
                        onmousedown="if(!this.disabled)this.style.transform='scale(0.9)'"
                        onmouseup="if(!this.disabled)this.style.transform='scale(1.12)'"
                        class="w-8 h-8 flex items-center justify-center rounded-lg border border-gray-200 dark:border-white/10
                               text-gray-500 dark:text-gray-400 bg-white dark:bg-white/5
                               disabled:opacity-35 disabled:cursor-not-allowed">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function studentsPage() {
    return {
        // ── Filter state (initialized from URL / server) ──────────────
        f: {
            search:           @json(request('search', '')),
            status:           @json(request('status', '')),
            class_id:         @json(request('class_id', '')),
            house_id:         @json(request('house_id', '')),
            program:          @json(request('program', '')),
            gender:           @json(request('gender', '')),
            boarding_status:  @json(request('boarding_status', '')),
            is_protocol:      @json(request('is_protocol', '')),
            exam_year:        @json(request('exam_year', '')),
            academic_year_id: @json(request('academic_year_id', '')),
            sort:             @json(request('sort', 'created_at')),
            direction:        @json(request('direction', 'desc')),
            per_page:         @json((int) request('per_page', 20)),
        },
        page: @json((int) request('page', 1)),

        // ── Data (bootstrapped from server on first load) ──────────────
        students:      @json($studentData),
        meta:          @json($meta),
        statusCounts:  @json($statusCounts),
        gesCount:      @json($gesCount),
        protocolCount: @json($protocolCount),

        loading:       false,
        _timer:        null,

        // ── UI state ─────────────────────────────────────────────────
        filtersOpen:       false,
        expanded:          [],
        selected:          JSON.parse(localStorage.getItem('admission_bulk_select') || '[]'),
        selectAllMatching: false,
        _focusedIndex:     -1,

        // ── Modals ────────────────────────────────────────────────────
        showClassModal:  false,
        showHouseModal:  false,
        showStatusModal: false,
        showResidentialModal: false,
        bulkClass:       '',
        bulkHouse:       '',
        bulkStatus:      '',
        bulkResidential: '',
        bulkLoading:     false,

        // ── Constants ────────────────────────────────────────────────
        baseUrl: '{{ url("/admin/admission") }}',
        csrf:    '{{ csrf_token() }}',

        statusPipelineList: [
            // [key, label, activeBg, textClasses, iconPath, iconBgActive, accentColorHex]
            ['imported',           'Imported',
             'bg-blue-50 dark:bg-blue-900/20',    'text-blue-700 dark:text-blue-300',
             'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4',
             'bg-blue-100 dark:bg-blue-500/25',   '#3b82f6'],

            ['form_pending',       'Form Pending',
             'bg-amber-50 dark:bg-amber-900/20',  'text-amber-700 dark:text-amber-300',
             'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
             'bg-amber-100 dark:bg-amber-500/25', '#f59e0b'],

            ['form_completed',     'Form Done',
             'bg-indigo-50 dark:bg-indigo-900/20','text-indigo-700 dark:text-indigo-300',
             'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
             'bg-indigo-100 dark:bg-indigo-500/25','#6366f1'],

            ['documents_uploaded', 'Docs Uploaded',
             'bg-purple-50 dark:bg-purple-900/20','text-purple-700 dark:text-purple-300',
             'M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13',
             'bg-purple-100 dark:bg-purple-500/25','#a855f7'],

            ['admitted',           'Admitted',
             'bg-emerald-50 dark:bg-emerald-900/20','text-emerald-700 dark:text-emerald-300',
             'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
             'bg-emerald-100 dark:bg-emerald-500/25','#10b981'],

            ['graduated',          'Graduated',
             'bg-teal-50 dark:bg-teal-900/20',   'text-teal-700 dark:text-teal-300',
             'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
             'bg-teal-100 dark:bg-teal-500/25',  '#14b8a6', 'bg-teal-50 dark:bg-teal-900/20'],

            ['withdrawn',          'Withdrawn',
             'bg-orange-50 dark:bg-orange-900/20','text-orange-700 dark:text-orange-300',
             'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
             'bg-orange-100 dark:bg-orange-500/25','#f97316', 'bg-orange-50 dark:bg-orange-900/20'],

            ['transferred',        'Transferred',
             'bg-sky-50 dark:bg-sky-900/20',     'text-sky-700 dark:text-sky-300',
             'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
             'bg-sky-100 dark:bg-sky-500/25',    '#0ea5e9', 'bg-sky-50 dark:bg-sky-900/20'],
        ],

        get secondaryStatuses() { return this.statusPipelineList.slice(5); },

        // ── Init ─────────────────────────────────────────────────────
        init() {
            this.$watch('f', () => {
                this.page = 1;
                clearTimeout(this._timer);
                this._timer = setTimeout(() => this.fetch(), 100);
            }, { deep: true });

            this.$watch('selected', ids => {
                localStorage.setItem('admission_bulk_select', JSON.stringify(ids));
            });

            document.addEventListener('keydown', (e) => this.handleKey(e));
        },

        // ── Fetch ─────────────────────────────────────────────────────
        async fetch() {
            this.loading = true;
            const params = new URLSearchParams();
            Object.entries(this.f).forEach(([k, v]) => { if (v !== '' && v !== null) params.set(k, v); });
            params.set('page', this.page);
            history.replaceState(null, '', '?' + params.toString());
            try {
                const res = await window.fetch('?' + params.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json();
                this.students      = data.students;
                this.meta          = data.meta;
                this.statusCounts  = data.status_counts;
                this.gesCount      = data.ges_count;
                this.protocolCount = data.protocol_count;
                this.expanded      = [];
                this._focusedIndex = -1;
            } catch (e) { console.error(e); }
            finally { this.loading = false; }
        },

        // ── Sorting ───────────────────────────────────────────────────
        sortBy(col) {
            if (this.f.sort === col) {
                this.f.direction = this.f.direction === 'asc' ? 'desc' : 'asc';
            } else {
                this.f.sort = col;
                this.f.direction = 'asc';
            }
        },
        sortIcon(col) {
            if (this.f.sort !== col) return '';
            return this.f.direction === 'asc' ? '↑' : '↓';
        },

        // ── Filters ───────────────────────────────────────────────────
        get activeFilterCount() {
            const skip = new Set(['sort', 'direction', 'per_page']);
            return Object.entries(this.f).filter(([k, v]) => !skip.has(k) && v !== '').length;
        },
        clearFilters() {
            this.f.search = ''; this.f.status = ''; this.f.class_id = '';
            this.f.house_id = ''; this.f.program = ''; this.f.gender = '';
            this.f.boarding_status = ''; this.f.is_protocol = ''; this.f.exam_year = '';
            this.f.academic_year_id = '';
        },

        // ── Selection ─────────────────────────────────────────────────
        get selectionCount()          { return this.selectAllMatching ? (this.meta.total || 0) : this.selected.length; },
        isSelected(id)                { return this.selected.includes(id); },
        toggle(id) {
            const i = this.selected.indexOf(id);
            i === -1 ? this.selected.push(id) : this.selected.splice(i, 1);
            this.selectAllMatching = false;
        },
        clearSelection()              { this.selected = []; this.selectAllMatching = false; },
        get currentPageIds()          { return this.students.map(s => s.id); },
        get allCurrentPageSelected()  { return this.currentPageIds.length > 0 && this.currentPageIds.every(id => this.selected.includes(id)); },
        get someCurrentPageSelected() { return this.currentPageIds.some(id => this.selected.includes(id)) && !this.allCurrentPageSelected; },
        toggleAll(checked) {
            if (checked) { this.currentPageIds.forEach(id => { if (!this.selected.includes(id)) this.selected.push(id); }); }
            else         { this.selected = this.selected.filter(id => !this.currentPageIds.includes(id)); this.selectAllMatching = false; }
        },

        // ── Expand ────────────────────────────────────────────────────
        isExpanded(id)    { return this.expanded.includes(id); },
        toggleExpand(id)  {
            this.expanded = this.expanded.includes(id) ? [] : [id];
        },

        // ── Pagination ────────────────────────────────────────────────
        goPage(p) {
            if (typeof p !== 'number' || p < 1 || p > (this.meta.last_page || 1)) return;
            this.page = p;
            this.fetch();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        get pageNumbers() {
            const total = this.meta.last_page || 1;
            const curr  = this.page;
            if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
            const pages = [1];
            if (curr > 3) pages.push('dots1');
            for (let i = Math.max(2, curr - 1); i <= Math.min(total - 1, curr + 1); i++) pages.push(i);
            if (curr < total - 2) pages.push('dots2');
            if (total > 1) pages.push(total);
            return pages;
        },

        // ── Keyboard ─────────────────────────────────────────────────
        handleKey(e) {
            if (['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement?.tagName)) return;
            if (e.key === 'j' || e.key === 'ArrowDown') { e.preventDefault(); this._focusedIndex = Math.min(this._focusedIndex + 1, this.students.length - 1); }
            else if (e.key === 'k' || e.key === 'ArrowUp')  { e.preventDefault(); this._focusedIndex = Math.max(this._focusedIndex - 1, 0); }
            else if (e.key === 'Enter' && this._focusedIndex >= 0) { this.toggleExpand(this.students[this._focusedIndex].id); }
            else if (e.key === ' '     && this._focusedIndex >= 0) { e.preventDefault(); this.toggle(this.students[this._focusedIndex].id); }
        },

        // ── Display helpers ──────────────────────────────────────────
        statusLabel(s) {
            return { imported:'Imported', form_pending:'Form Pending', form_completed:'Form Done', documents_uploaded:'Docs Uploaded', admitted:'Admitted' }[s] ?? s;
        },
        statusBadge(s) {
            return {
                imported:           'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300',
                form_pending:       'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
                form_completed:     'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300',
                documents_uploaded: 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300',
                admitted:           'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300',
            }[s] ?? 'bg-gray-100 text-gray-600';
        },
        aggColor(v) {
            if (!v) return 'bg-gray-300';
            if (v <= 6)  return 'bg-emerald-500';
            if (v <= 12) return 'bg-blue-500';
            if (v <= 24) return 'bg-amber-500';
            return 'bg-red-500';
        },
        initials(name) {
            return (name || '').trim().split(/\s+/).map(w => w[0]?.toUpperCase() ?? '').slice(0, 2).join('');
        },

        // ── Export URL ────────────────────────────────────────────────
        exportHref() {
            const params = new URLSearchParams();
            Object.entries(this.f).forEach(([k, v]) => { if (v !== '') params.set(k, v); });
            if (this.selected.length > 0 && !this.selectAllMatching) {
                this.selected.forEach(id => params.append('ids[]', id));
            }
            return '{{ route("admin.admission.export") }}?' + params.toString();
        },

        // ── Single student actions ───────────────────────────────────
        async admitStudent(student) {
            const ok = await _showModal({ title: 'Admit Student', text: `Admit ${student.full_name}?`, confirmText: 'Admit' });
            if (!ok) return;
            const form = new FormData();
            form.append('_method', 'PATCH'); form.append('status', 'admitted'); form.append('_token', this.csrf);
            const res = await window.fetch(`${this.baseUrl}/${student.id}/status`, { method: 'POST', body: form, headers: { 'Accept': 'application/json' } });
            if (res.ok) { await this.fetch(); this.toast('Student admitted successfully.'); }
        },

        async deleteStudent(student) {
            const ok = await _showModal({ title: 'Delete Student', text: `Remove ${student.full_name}? This cannot be undone.`, confirmText: 'Delete', danger: true });
            if (!ok) return;
            const form = new FormData();
            form.append('_method', 'DELETE'); form.append('_token', this.csrf);
            const res = await window.fetch(`${this.baseUrl}/${student.id}`, { method: 'POST', body: form, headers: { 'Accept': 'application/json' } });
            if (res.ok) { await this.fetch(); this.toast('Student deleted.'); }
        },

        // ── Bulk actions ─────────────────────────────────────────────
        _bulkForm() {
            const form = new FormData();
            form.append('_token', this.csrf);
            form.append('select_all_matching', this.selectAllMatching ? '1' : '0');
            if (!this.selectAllMatching) { this.selected.forEach(id => form.append('ids[]', id)); }
            Object.entries(this.f).forEach(([k, v]) => { if (v !== '' && !['sort','direction','per_page'].includes(k)) form.append(k, v); });
            return form;
        },

        async bulkAdmit() {
            const ok = await _showModal({ title: 'Bulk Admit', text: `Admit ${this.selectionCount.toLocaleString()} student(s)? Only those with 'Docs Uploaded' status will change.`, confirmText: 'Admit All' });
            if (!ok) return;
            const res = await window.fetch('{{ route("admin.admission.bulk-admit") }}', { method: 'POST', body: this._bulkForm(), headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            await this.fetch(); this.clearSelection(); this.toast(data.message);
        },

        async doBulkClass() {
            if (!this.bulkClass) return;
            this.bulkLoading = true;
            const form = this._bulkForm();
            form.append('class_id', this.bulkClass);
            const res  = await window.fetch('{{ route("admin.admission.bulk-class") }}', { method: 'POST', body: form, headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            this.bulkLoading = false; this.showClassModal = false; this.bulkClass = '';
            await this.fetch(); this.clearSelection(); this.toast(data.message);
        },

        async doBulkHouse() {
            if (!this.bulkHouse) return;
            this.bulkLoading = true;
            const form = this._bulkForm();
            form.append('house_id', this.bulkHouse);
            const res  = await window.fetch('{{ route("admin.admission.bulk-house") }}', { method: 'POST', body: form, headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            this.bulkLoading = false; this.showHouseModal = false; this.bulkHouse = '';
            await this.fetch(); this.clearSelection(); this.toast(data.message);
        },

        async doBulkStatus() {
            if (!this.bulkStatus) return;
            this.bulkLoading = true;
            const form = this._bulkForm();
            form.append('admission_status', this.bulkStatus);
            const res  = await window.fetch('{{ route("admin.admission.bulk-status") }}', { method: 'POST', body: form, headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            this.bulkLoading = false; this.showStatusModal = false; this.bulkStatus = '';
            await this.fetch(); this.clearSelection(); this.toast(data.message);
        },

        async doBulkResidential() {
            if (!this.bulkResidential) return;
            this.bulkLoading = true;
            const form = this._bulkForm();
            form.append('residential_status', this.bulkResidential);
            const res  = await window.fetch('{{ route("admin.admission.bulk-residential") }}', { method: 'POST', body: form, headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            this.bulkLoading = false; this.showResidentialModal = false; this.bulkResidential = '';
            await this.fetch(); this.clearSelection(); this.toast(data.message);
        },

        // ── Toast ─────────────────────────────────────────────────────
        toast(msg, icon = 'success') {
            _toast(msg, icon);
        },
    };
}
</script>
@endpush
@endsection
