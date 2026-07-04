@extends('layouts.app')
@section('page_title', 'Letters & Correspondence')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Letters</span>
@endsection

@php
    $lettersJson = $letters->map(fn($l) => [
        'id'       => $l->id,
        'q'        => mb_strtolower($l->reference_number . ' ' . $l->subject . ' ' . $l->sender_name),
        'type'     => $l->letter_type,
        'category' => $l->letter_category ?? '',
        'priority' => $l->priority,
        'assignee' => (string) ($l->assigned_to ?? ''),
        'status'   => $l->status,
        'overdue'  => (bool) $l->is_overdue,
    ])->values();

    $tabs = [
        ['key'=>'',            'label'=>'All',          'color'=>'gray',  'count'=> $stats->total    ?? 0],
        ['key'=>'received',    'label'=>'Received',     'color'=>'blue',  'count'=> $statusCounts['received']    ?? 0],
        ['key'=>'under_review','label'=>'Under Review', 'color'=>'amber', 'count'=> $statusCounts['under_review'] ?? 0],
        ['key'=>'responded',   'label'=>'Responded',    'color'=>'indigo','count'=> $statusCounts['responded']   ?? 0],
        ['key'=>'approved',    'label'=>'Approved',     'color'=>'green', 'count'=> $statusCounts['approved']    ?? 0],
        ['key'=>'rejected',    'label'=>'Rejected',     'color'=>'red',   'count'=> $statusCounts['rejected']    ?? 0],
        ['key'=>'archived',    'label'=>'Archived',     'color'=>'gray',  'count'=> $statusCounts['archived']    ?? 0],
    ];
@endphp

@section('content')
<div x-data="letterIndex()" class="space-y-5">

    {{-- ── HEADER ──────────────────────────────────────────────────────────── --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
                 style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Letters & Correspondence</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Track, manage and respond to all school correspondence.</p>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <div class="flex rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden text-xs font-medium bg-white dark:bg-gray-800 shadow-sm">
                <button @click="view='table'"
                        :class="view==='table' ? 'bg-primary-600 text-white' : 'text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700'"
                        class="px-3 py-2 flex items-center gap-1.5 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>Table
                </button>
                <button @click="view='kanban'"
                        :class="view==='kanban' ? 'bg-primary-600 text-white' : 'text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700'"
                        class="px-3 py-2 flex items-center gap-1.5 transition-colors border-l border-gray-200 dark:border-gray-700">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7"/></svg>Kanban
                </button>
            </div>
            <a href="{{ route('admin.letters.analytics') }}" class="hidden sm:inline-flex btn-secondary text-sm items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                Analytics
            </a>
            <a href="{{ route('admin.letters.templates.index') }}" class="hidden sm:inline-flex btn-secondary text-sm items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Templates
            </a>
            @can('manage_letters')
            <a href="{{ route('admin.letters.create') }}"
               class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm"
               style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Log Letter
            </a>
            @endcan
        </div>
    </div>

    {{-- ── STATS ────────────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
        <button type="button" @click="activeStatus=''; onlyOverdue=false; clearFilters()"
                class="card flex items-center gap-4 text-left hover:shadow-md transition-shadow">
            <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-500/20 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats->total ?? 0 }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Total Letters</p>
            </div>
        </button>

        <button type="button" @click="activeStatus='received'; onlyOverdue=false"
                class="card flex items-center gap-4 text-left hover:shadow-md transition-shadow">
            <div class="w-10 h-10 rounded-xl {{ ($stats->open??0)>0 ? 'bg-amber-100 dark:bg-amber-500/20' : 'bg-gray-100 dark:bg-white/10' }} flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 {{ ($stats->open??0)>0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold {{ ($stats->open??0)>0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-900 dark:text-white' }}">{{ $stats->open ?? 0 }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Open</p>
            </div>
        </button>

        <button type="button" @click="activeStatus=''; onlyOverdue=true"
                class="card flex items-center gap-4 text-left hover:shadow-md transition-shadow">
            <div class="w-10 h-10 rounded-xl {{ ($overdueCount??0)>0 ? 'bg-red-100 dark:bg-red-500/20' : 'bg-gray-100 dark:bg-white/10' }} flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 {{ ($overdueCount??0)>0 ? 'text-red-600 dark:text-red-400' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold {{ ($overdueCount??0)>0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">{{ $overdueCount ?? 0 }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">SLA Overdue</p>
            </div>
        </button>

        <button type="button" @click="filterPriority='urgent'; activeStatus=''"
                class="card flex items-center gap-4 text-left hover:shadow-md transition-shadow">
            <div class="w-10 h-10 rounded-xl {{ ($stats->urgent??0)>0 ? 'bg-purple-100 dark:bg-purple-500/20' : 'bg-gray-100 dark:bg-white/10' }} flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 {{ ($stats->urgent??0)>0 ? 'text-purple-600 dark:text-purple-400' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold {{ ($stats->urgent??0)>0 ? 'text-purple-600 dark:text-purple-400' : 'text-gray-900 dark:text-white' }}">{{ $stats->urgent ?? 0 }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Urgent Open</p>
            </div>
        </button>
    </div>

    {{-- ── BULK ACTION BAR ──────────────────────────────────────────────────── --}}
    @can('manage_letters')
    <form method="POST" action="{{ route('admin.letters.bulk') }}"
          x-show="selected.length > 0" x-cloak
          x-transition:enter="transition ease-out duration-150"
          x-transition:enter-start="opacity-0 -translate-y-1"
          x-transition:enter-end="opacity-100 translate-y-0"
          class="flex items-center gap-2 px-4 py-2.5 bg-primary-50 dark:bg-primary-900/20 rounded-xl border border-primary-200 dark:border-primary-800 overflow-x-auto">
        @csrf
        <template x-for="id in selected"><input type="hidden" name="letter_ids[]" :value="id"></template>

        {{-- Count badge --}}
        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary-700 dark:text-primary-300 shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            <span x-text="selected.length + ' selected'"></span>
        </span>

        <div class="w-px h-4 bg-primary-200 dark:bg-primary-700 hidden sm:block shrink-0"></div>

        {{-- Action + Assignee selects --}}
        <select name="action" class="form-input py-1 text-xs h-8 w-36 shrink-0">
            <option value="mark_urgent">Mark as Urgent</option>
            <option value="archive">Archive</option>
            <option value="assign">Assign to…</option>
        </select>
        <select name="assigned_to" class="form-input py-1 text-xs h-8 w-40 shrink-0">
            <option value="">— Choose assignee —</option>
            @foreach($users as $u)
            <option value="{{ $u->id }}">{{ $u->name }}</option>
            @endforeach
        </select>

        {{-- Apply --}}
        <button type="submit"
                class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors shrink-0">
            Apply
        </button>

        {{-- Deselect — X icon button, always visible --}}
        <button type="button" @click="selected=[]"
                title="Deselect all"
                class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-primary-400 hover:bg-primary-100 dark:hover:bg-primary-900/40 hover:text-primary-600 transition-colors shrink-0 ml-auto">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </form>
    @endcan

    {{-- ── TABLE VIEW ───────────────────────────────────────────────────────── --}}
    <div x-show="view==='table'" x-transition>
        <div class="card p-0 overflow-hidden">

            {{-- Status tabs --}}
            <div class="flex border-b border-gray-200 dark:border-gray-700 overflow-x-auto">
                @foreach($tabs as $tab)
                <button type="button"
                        @click="activeStatus = '{{ $tab['key'] }}'; onlyOverdue = false"
                        :class="activeStatus === '{{ $tab['key'] }}' && !onlyOverdue
                            ? 'border-{{ $tab['color'] === 'gray' ? 'primary' : $tab['color'] }}-500 text-{{ $tab['color'] === 'gray' ? 'primary' : $tab['color'] }}-600 dark:text-{{ $tab['color'] === 'gray' ? 'primary' : $tab['color'] }}-400'
                            : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600'"
                        class="inline-flex items-center gap-2 px-4 py-3 text-xs font-semibold border-b-2 -mb-px transition-colors whitespace-nowrap">
                    {{ $tab['label'] }}
                    @if($tab['count'] > 0)
                    <span :class="activeStatus === '{{ $tab['key'] }}' && !onlyOverdue
                            ? 'bg-{{ $tab['color'] === 'gray' ? 'primary' : $tab['color'] }}-100 dark:bg-{{ $tab['color'] === 'gray' ? 'primary' : $tab['color'] }}-900/30 text-{{ $tab['color'] === 'gray' ? 'primary' : $tab['color'] }}-700 dark:text-{{ $tab['color'] === 'gray' ? 'primary' : $tab['color'] }}-300'
                            : 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400'"
                           class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[10px] font-bold transition-colors">
                        {{ $tab['count'] > 99 ? '99+' : $tab['count'] }}
                    </span>
                    @endif
                </button>
                @endforeach

                {{-- SLA Overdue tab --}}
                <button type="button"
                        @click="activeStatus = ''; onlyOverdue = true"
                        :class="onlyOverdue
                            ? 'border-red-500 text-red-600 dark:text-red-400'
                            : 'border-transparent text-red-500 dark:text-red-400 hover:text-red-600 hover:border-red-300'"
                        class="inline-flex items-center gap-1.5 px-4 py-3 text-xs font-semibold border-b-2 -mb-px transition-colors whitespace-nowrap ml-auto">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    SLA Overdue
                    @if($overdueCount > 0)
                    <span :class="onlyOverdue ? 'bg-red-100 text-red-700' : 'bg-red-50 text-red-500'"
                          class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[10px] font-bold">
                        {{ $overdueCount > 99 ? '99+' : $overdueCount }}
                    </span>
                    @endif
                </button>
            </div>

            {{-- Filter bar --}}
            <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700 space-y-2">
                {{-- Search row --}}
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" x-model.debounce.200ms="search" placeholder="Search ref, subject, sender…"
                           class="form-input text-sm w-full h-9 pr-8"
                           style="padding-left:2.25rem">
                    <button x-show="search" @click="search=''" x-cloak
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-300 hover:text-gray-500">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                {{-- Dropdowns row: 2-col on mobile, flex on sm+ --}}
                <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2">
                    <select x-model="filterType"
                            :class="filterType ? 'border-primary-400 ring-1 ring-primary-300 text-primary-700 dark:text-primary-300' : ''"
                            class="form-input text-sm h-9 w-full sm:w-32">
                        <option value="">All Types</option>
                        <option value="incoming">Incoming</option>
                        <option value="outgoing">Outgoing</option>
                        <option value="internal">Internal</option>
                    </select>
                    <select x-model="filterCategory"
                            :class="filterCategory ? 'border-primary-400 ring-1 ring-primary-300 text-primary-700 dark:text-primary-300' : ''"
                            class="form-input text-sm h-9 w-full sm:w-40">
                        <option value="">All Categories</option>
                        @foreach(\App\Models\Letter::categories() as $v => $l)
                        <option value="{{ $v }}">{{ $l }}</option>
                        @endforeach
                    </select>
                    <select x-model="filterPriority"
                            :class="filterPriority ? 'border-primary-400 ring-1 ring-primary-300 text-primary-700 dark:text-primary-300' : ''"
                            class="form-input text-sm h-9 w-full sm:w-32">
                        <option value="">All Priorities</option>
                        <option value="low">Low</option>
                        <option value="normal">Normal</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                    <select x-model="filterAssignee"
                            :class="filterAssignee ? 'border-primary-400 ring-1 ring-primary-300 text-primary-700 dark:text-primary-300' : ''"
                            class="form-input text-sm h-9 w-full sm:w-40">
                        <option value="">All Assignees</option>
                        @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                    <button x-show="hasFilters" @click="clearFilters()" x-cloak
                            class="col-span-2 sm:col-span-1 inline-flex items-center justify-center gap-1.5 text-xs text-gray-400 hover:text-red-500 transition-colors h-9 px-2 sm:px-1">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        Clear filters
                    </button>
                </div>
            </div>

            {{-- Active chips --}}
            <div x-show="hasFilters" class="px-4 py-2 flex flex-wrap gap-1.5 border-b border-gray-100 dark:border-gray-700" x-cloak>
                <template x-if="search">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-300 border border-primary-200 dark:border-primary-800">
                        <span x-text='"&quot;" + search + "&quot;"'></span>
                        <button @click="search=''" class="hover:opacity-70 ml-0.5">×</button>
                    </span>
                </template>
                <template x-if="filterType">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200 capitalize">
                        <span x-text="filterType"></span><button @click="filterType=''" class="hover:opacity-70 ml-0.5">×</button>
                    </span>
                </template>
                <template x-if="filterCategory">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-teal-50 text-teal-700 border border-teal-200">
                        <span x-text="filterCategory"></span><button @click="filterCategory=''" class="hover:opacity-70 ml-0.5">×</button>
                    </span>
                </template>
                <template x-if="filterPriority">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200 capitalize">
                        <span x-text="filterPriority + ' priority'"></span><button @click="filterPriority=''" class="hover:opacity-70 ml-0.5">×</button>
                    </span>
                </template>
                <template x-if="filterAssignee">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-purple-50 text-purple-700 border border-purple-200">
                        <span x-text="assigneeName(filterAssignee)"></span><button @click="filterAssignee=''" class="hover:opacity-70 ml-0.5">×</button>
                    </span>
                </template>
                <template x-if="onlyOverdue">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700 border border-red-200">
                        SLA Overdue only<button @click="onlyOverdue=false" class="hover:opacity-70 ml-0.5">×</button>
                    </span>
                </template>
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto">
            <table class="school-table min-w-[800px]">
                <thead>
                    <tr>
                        @can('manage_letters')
                        <th class="w-8 pl-4">
                            <input type="checkbox" @change="toggleAll($event)"
                                   :indeterminate="selected.length > 0 && selected.length < visibleIds.length"
                                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        </th>
                        @endcan
                        <th>Ref</th>
                        <th>Subject</th>
                        <th>Sender</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Received</th>
                        <th>SLA</th>
                        <th>Status</th>
                        <th>Assigned</th>
                        <th class="w-16"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($letters as $letter)
                    @php
                        $sc  = $letter->status_color;
                        $pc  = $letter->priority_color;
                        $q   = addslashes(mb_strtolower($letter->reference_number.' '.$letter->subject.' '.$letter->sender_name));
                        $slaPct = null; $slaColor = '#10b981';
                        if ($letter->sla_deadline && $letter->received_date) {
                            $totalHrs = max(1, $letter->received_date->diffInHours($letter->sla_deadline));
                            $usedHrs  = $letter->received_date->diffInHours(now());
                            $slaPct   = min(100, round($usedHrs / $totalHrs * 100));
                            $slaColor = $slaPct >= 100 ? '#ef4444' : ($slaPct >= 75 ? '#f59e0b' : '#10b981');
                        }
                        $leftBar = match($letter->priority) {
                            'urgent' => 'box-shadow:inset 3px 0 0 #ef4444',
                            'high'   => 'box-shadow:inset 3px 0 0 #f59e0b',
                            default  => '',
                        };
                    @endphp
                    <tr x-show="letterVisible('{{ $q }}','{{ $letter->letter_type }}','{{ $letter->letter_category ?? '' }}','{{ $letter->priority }}','{{ $letter->assigned_to ?? '' }}','{{ $letter->status }}',{{ $letter->is_overdue ? 'true' : 'false' }})"
                        class="group {{ $letter->is_overdue ? 'bg-red-50/40 dark:bg-red-900/10' : '' }}"
                        style="{{ $leftBar }}">

                        @can('manage_letters')
                        <td class="w-8 pl-4">
                            <input type="checkbox" :value="{{ $letter->id }}" x-model="selected"
                                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        </td>
                        @endcan

                        <td class="whitespace-nowrap">
                            <span class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $letter->reference_number }}</span>
                            @if($letter->confidential)<span title="Confidential" class="ml-1">🔒</span>@endif
                        </td>

                        <td class="max-w-xs">
                            <a href="{{ route('admin.letters.show',$letter) }}"
                               class="block font-medium text-sm text-gray-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400 line-clamp-1 transition-colors">
                                {{ $letter->subject }}
                            </a>
                            @if($letter->watchers->count())
                            <span class="text-[11px] text-gray-400">👁 {{ $letter->watchers->count() }} watching</span>
                            @endif
                        </td>

                        <td>
                            <p class="text-sm text-gray-800 dark:text-gray-200 truncate max-w-[110px]">{{ $letter->sender_name }}</p>
                            <p class="text-xs text-gray-400 capitalize">{{ str_replace('_',' ',$letter->sender_type) }}</p>
                        </td>

                        <td class="whitespace-nowrap">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400">
                                {{ \App\Models\Letter::categories()[$letter->letter_category] ?? $letter->letter_category }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold
                                bg-{{ $pc }}-100 text-{{ $pc }}-700 dark:bg-{{ $pc }}-900/30 dark:text-{{ $pc }}-300">
                                @if($letter->priority==='urgent')<span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse flex-shrink-0"></span>@endif
                                {{ ucfirst($letter->priority) }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap">
                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $letter->received_date?->format('d M Y') }}</p>
                            <p class="text-xs text-gray-400">{{ $letter->days_open_label }}</p>
                        </td>

                        <td class="whitespace-nowrap min-w-[100px]">
                            @if($letter->sla_deadline)
                                @if($letter->is_overdue)
                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-red-600 dark:text-red-400">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                    Overdue
                                </span>
                                @else
                                <span class="text-xs text-gray-500">Due {{ $letter->sla_deadline->diffForHumans() }}</span>
                                @endif
                                @if($slaPct !== null)
                                <div class="w-20 h-1.5 bg-gray-200 dark:bg-gray-700 rounded-full mt-1.5 overflow-hidden">
                                    <div class="h-full rounded-full" style="width:{{ $slaPct }}%;background:{{ $slaColor }}"></div>
                                </div>
                                @endif
                            @else
                                <span class="text-xs text-gray-300 dark:text-gray-600">—</span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap">
                            <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold capitalize
                                bg-{{ $sc }}-100 text-{{ $sc }}-700 dark:bg-{{ $sc }}-900/30 dark:text-{{ $sc }}-300">
                                {{ str_replace('_',' ',$letter->status) }}
                            </span>
                        </td>

                        <td>
                            @if($letter->assignedTo)
                            <div class="flex items-center gap-1.5">
                                <div class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-bold text-white flex-shrink-0"
                                     style="background:var(--primary)">
                                    {{ strtoupper(substr($letter->assignedTo->name,0,1)) }}
                                </div>
                                <span class="text-xs text-gray-600 dark:text-gray-400 truncate max-w-[80px]">{{ Str::limit($letter->assignedTo->name,12) }}</span>
                            </div>
                            @else
                            <span class="text-xs text-gray-400 dark:text-gray-600">Unassigned</span>
                            @endif
                        </td>

                        <td>
                            <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                <a href="{{ route('admin.letters.show',$letter) }}"
                                   title="View"
                                   class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 hover:bg-primary-100 dark:hover:bg-primary-900/50 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>
                                @can('manage_letters')
                                @if(in_array($letter->status,['received','under_review']))
                                <form method="POST" action="{{ route('admin.letters.status',$letter) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $letter->status==='received' ? 'under_review' : 'responded' }}">
                                    <button type="submit"
                                            title="{{ $letter->status==='received' ? 'Move to Review' : 'Mark Responded' }}"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 text-indigo-500 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </button>
                                </form>
                                @endif
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    @endforelse
                </tbody>
            </table>
            </div>{{-- end overflow-x-auto --}}

            {{-- No results --}}
            <div x-show="visibleIds.length === 0 && (hasFilters || activeStatus !== '' || onlyOverdue)" x-cloak class="py-16 text-center">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                        <svg class="w-5 h-5 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    </div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">No letters match your filters</p>
                    <button @click="clearFilters(); activeStatus=''; onlyOverdue=false" class="text-xs text-primary-600 hover:underline font-medium">Clear filters</button>
                </div>
            </div>

            {{-- True empty --}}
            @if($letters->isEmpty())
            <div class="py-16 text-center">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center" style="background:rgba(var(--primary-rgb,16,185,129),0.1)">
                        <svg class="w-8 h-8" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-600 dark:text-gray-400">No letters logged yet</p>
                        <p class="text-xs text-gray-400 mt-0.5">Start tracking your school's correspondence.</p>
                    </div>
                    @can('manage_letters')
                    <a href="{{ route('admin.letters.create') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-xl text-white"
                       style="background:var(--primary)">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        Log your first letter
                    </a>
                    @endcan
                </div>
            </div>
            @endif

            @if($letters->isNotEmpty())
            <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <p class="text-xs text-gray-400">
                    Showing <span class="font-semibold text-gray-700 dark:text-gray-300" x-text="visibleIds.length"></span>
                    of {{ $letters->count() }} letters
                </p>
            </div>
            @endif
        </div>
    </div>

    {{-- ── KANBAN VIEW ──────────────────────────────────────────────────────── --}}
    <div x-show="view==='kanban'" x-transition>
        @php
            $kanbanCols = [
                'received'     => ['label'=>'Received',     'color'=>'blue'],
                'under_review' => ['label'=>'Under Review', 'color'=>'amber'],
                'responded'    => ['label'=>'Responded',    'color'=>'indigo'],
                'approved'     => ['label'=>'Approved',     'color'=>'green'],
                'rejected'     => ['label'=>'Rejected',     'color'=>'red'],
                'archived'     => ['label'=>'Archived',     'color'=>'gray'],
            ];
            $kanbanGroups = $letters->groupBy('status');
        @endphp
        <div class="flex gap-4 overflow-x-auto pb-4" style="min-height:520px">
            @foreach($kanbanCols as $status => $col)
            @php $colLetters = $kanbanGroups->get($status, collect()); @endphp
            <div class="flex-shrink-0" style="width:240px">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-{{ $col['color'] }}-400 flex-shrink-0"></span>
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $col['label'] }}</span>
                    </div>
                    <span class="text-[11px] bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 px-2 py-0.5 rounded-full font-medium">{{ $colLetters->count() }}</span>
                </div>
                <div class="space-y-2">
                    @forelse($colLetters as $letter)
                    @php $pc = $letter->priority_color; @endphp
                    <a href="{{ route('admin.letters.show',$letter) }}"
                       class="block bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700
                              p-3 shadow-sm hover:shadow-md hover:border-primary-300 dark:hover:border-primary-700 transition-all group
                              {{ $letter->is_overdue ? 'border-l-4 !border-l-red-500' : match($letter->priority) {
                                  'urgent' => 'border-l-4 !border-l-red-400',
                                  'high'   => 'border-l-4 !border-l-amber-400',
                                  default  => ''
                              } }}">
                        <div class="flex items-start justify-between gap-1 mb-1.5">
                            <span class="font-mono text-[11px] text-gray-400">{{ $letter->reference_number }}</span>
                            <span class="text-[11px] px-1.5 py-0.5 rounded-full font-semibold bg-{{ $pc }}-100 text-{{ $pc }}-700 dark:bg-{{ $pc }}-900/30 dark:text-{{ $pc }}-300">
                                {{ ucfirst($letter->priority) }}
                            </span>
                        </div>
                        <p class="text-xs font-medium text-gray-800 dark:text-gray-100 line-clamp-2 mb-2 group-hover:text-primary-600 transition-colors">{{ $letter->subject }}</p>
                        <div class="flex items-center justify-between text-[11px] text-gray-400">
                            <span class="truncate max-w-[100px]">{{ $letter->sender_name }}</span>
                            <span class="{{ $letter->is_overdue ? 'text-red-500 font-semibold' : '' }}">{{ $letter->days_open_label }}</span>
                        </div>
                        @if($letter->assignedTo)
                        <div class="mt-2 flex items-center gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-700">
                            <div class="w-4 h-4 rounded-full flex items-center justify-center text-[9px] font-bold text-white flex-shrink-0" style="background:var(--primary)">
                                {{ strtoupper(substr($letter->assignedTo->name,0,1)) }}
                            </div>
                            <span class="text-[11px] text-gray-400 truncate">{{ Str::limit($letter->assignedTo->name,16) }}</span>
                        </div>
                        @endif
                    </a>
                    @empty
                    <div class="flex items-center justify-center py-8 border-2 border-dashed border-gray-200 dark:border-gray-700 rounded-xl">
                        <p class="text-xs text-gray-300 dark:text-gray-600">Empty</p>
                    </div>
                    @endforelse
                </div>
            </div>
            @endforeach
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function letterIndex() {
    const allLetters = @json($lettersJson);
    const usersMap   = @json($users->keyBy('id'));

    return {
        view: localStorage.getItem('letters_view') || 'table',
        selected: [],
        search: '', filterType: '', filterCategory: '',
        filterPriority: '', filterAssignee: '',
        activeStatus: '', onlyOverdue: false,

        init() {
            this.$watch('view', v => localStorage.setItem('letters_view', v));
        },

        get hasFilters() {
            return !!(this.search || this.filterType || this.filterCategory ||
                      this.filterPriority || this.filterAssignee || this.onlyOverdue);
        },

        get visibleIds() {
            return allLetters
                .filter(l => this.letterVisible(l.q, l.type, l.category, l.priority, l.assignee, l.status, l.overdue))
                .map(l => l.id);
        },

        letterVisible(q, type, category, priority, assignee, status, overdue) {
            if (this.activeStatus && status !== this.activeStatus) return false;
            if (this.onlyOverdue && !overdue) return false;
            if (this.filterType && type !== this.filterType) return false;
            if (this.filterCategory && category !== this.filterCategory) return false;
            if (this.filterPriority && priority !== this.filterPriority) return false;
            if (this.filterAssignee && String(assignee) !== String(this.filterAssignee)) return false;
            if (this.search && !q.includes(this.search.toLowerCase())) return false;
            return true;
        },

        clearFilters() {
            this.search = '';
            this.filterType = '';
            this.filterCategory = '';
            this.filterPriority = '';
            this.filterAssignee = '';
            this.onlyOverdue = false;
        },

        assigneeName(id) {
            return usersMap[id] ? usersMap[id].name : id;
        },

        toggleAll(e) {
            this.selected = e.target.checked ? [...this.visibleIds] : [];
        },
    };
}
</script>
@endpush
