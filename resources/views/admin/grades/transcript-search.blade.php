@extends('layouts.app')
@section('page_title', 'Student Transcripts')

@section('breadcrumb')
    <a href="{{ route('admin.grades.index') }}" class="hover:text-emerald-600">Grades</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Transcripts</span>
@endsection

@section('content')
<div class="space-y-6 max-w-3xl">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">Student Transcripts</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Search for a student to view their complete academic record.</p>
    </div>

    {{-- Search card --}}
    <div class="card" x-data="{
        q: '{{ $query }}',
        yearId: '{{ request('year_id') ?? '' }}',
        results: [],
        loading: false,
        searched: {{ $query ? 'true' : 'false' }},
        timer: null,
        search() {
            clearTimeout(this.timer);
            if (this.q.trim().length < 2) { this.results = []; this.searched = false; return; }
            this.timer = setTimeout(() => this.doSearch(), 300);
        },
        async doSearch() {
            this.loading = true; this.searched = true;
            try {
                const url = '{{ route('admin.grades.transcripts') }}?q=' + encodeURIComponent(this.q)
                    + (this.yearId ? '&year_id=' + this.yearId : '');
                const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                this.results = await res.json();
            } catch(e) { this.results = []; }
            this.loading = false;
        },
        clear() { this.q = ''; this.results = []; this.searched = false; }
    }" x-init="if(q.trim().length >= 2) doSearch()">

        <div class="flex gap-3 items-end flex-wrap">

            {{-- Year filter --}}
            @if($years->isNotEmpty())
            <div class="flex-shrink-0">
                <label class="form-label">Filter by year</label>
                <select x-model="yearId" @change="if(q.trim().length>=2) doSearch()" class="form-input w-44">
                    <option value="">All years</option>
                    @foreach($years as $year)
                    <option value="{{ $year->id }}">{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            {{-- Search input --}}
            <div class="flex-1 min-w-0 relative">
                <label class="form-label">Student name or index number</label>
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none transition-colors z-10"
                         :class="q.length ? 'text-emerald-500' : 'text-gray-400'"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text"
                           x-model="q"
                           @input="search()"
                           @keydown.escape="clear()"
                           placeholder="Type a name or index number…"
                           class="form-input w-full"
                           style="padding-left:2.25rem;padding-right:2rem;"
                           :class="q.length ? 'border-emerald-400 dark:border-emerald-500/50' : ''"
                           autofocus autocomplete="off" spellcheck="false">
                    <button x-show="q.length" @click="clear()" type="button"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Spinner / count --}}
            <div class="flex-shrink-0 flex items-center h-10 gap-2 text-sm">
                <svg x-show="loading" class="w-5 h-5 text-emerald-500 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                <span x-show="!loading && searched && results.length > 0"
                      class="text-gray-500 dark:text-gray-400">
                    <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="results.length"></span> found
                </span>
            </div>
        </div>

        {{-- Results list --}}
        <div x-show="searched && !loading" class="mt-4 -mx-5 -mb-5">

            {{-- Empty --}}
            <div x-show="results.length === 0" class="px-5 py-10 text-center">
                <svg class="w-10 h-10 text-gray-300 dark:text-gray-600 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">No students found for "<span x-text="q"></span>"</p>
                <p class="text-xs text-gray-400 mt-1">Try a different name or index number.</p>
            </div>

            {{-- Results --}}
            <div x-show="results.length > 0"
                 class="border-t border-gray-100 dark:border-white/5 divide-y divide-gray-50 dark:divide-white/[0.04]">
                <template x-for="s in results" :key="s.id">
                    <a :href="s.url"
                       class="flex items-center gap-4 px-5 py-4 hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors group">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-sm font-bold flex-shrink-0"
                             x-text="s.initial"></div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-gray-900 dark:text-white truncate" x-text="s.full_name"></p>
                            <div class="flex flex-wrap items-center gap-x-2 mt-0.5">
                                <span class="text-xs font-mono text-gray-500 dark:text-gray-400" x-text="s.index_number"></span>
                                <template x-if="s.class_name">
                                    <span class="text-xs text-gray-400">· <span x-text="s.class_name"></span></span>
                                </template>
                                <template x-if="s.program_name">
                                    <span class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">· <span x-text="s.program_name"></span></span>
                                </template>
                            </div>
                        </div>
                        <span class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            View
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </span>
                    </a>
                </template>
            </div>
        </div>

        {{-- Initial empty state --}}
        <div x-show="!searched" class="mt-6 py-10 text-center">
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center mx-auto mb-3">
                <svg class="w-7 h-7 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Search for a student</p>
            <p class="text-xs text-gray-400 mt-1">Results appear as you type — no need to press Enter.</p>
        </div>

    </div>

</div>
@endsection
