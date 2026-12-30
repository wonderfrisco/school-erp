@extends('layouts.app')
@section('page_title', $house->name)

@section('breadcrumb')
    <a href="{{ route('admin.houses.index') }}" class="hover:text-emerald-600">Houses</a>
    <span class="mx-2">/</span>
    <span class="text-gray-700 dark:text-gray-300">{{ $house->name }}</span>
@endsection

@section('content')
@php
    $hex        = $house->color?->hex_code ?? '#6366f1';
    $occupied   = $totalEnrolled;
    $available  = max(0, $house->capacity - $occupied);
    $pct        = $house->capacity > 0 ? (int) round(($occupied / $house->capacity) * 100) : 0;
    $isFiltered = request()->hasAny(['year_id','class_id','program_id','boarding_status','search']);

    $filterParts = [];
    if (request()->has('year_id')) {
        $filterParts['year_id'] = $yearFilter ?? '';
    }
    foreach (['class_id', 'program_id', 'boarding_status', 'search'] as $_fk) {
        $fv = request()->input($_fk, '');
        if ($fv !== '') $filterParts[$_fk] = $fv;
    }
    $filterQs = http_build_query($filterParts);
@endphp

<div x-data="{
    tab: '{{ request('tab', 'students') }}',
    boarding: '{{ request('boarding_status', '') }}',
    setBoarding(val) {
        this.boarding = val;
        this.$nextTick(() => this.$refs.filterForm.submit());
    }
}" class="space-y-5">

    {{-- Flash --}}
    @if(session('success'))
    <div x-data="{v:true}" x-show="v" x-init="setTimeout(()=>v=false,5000)"
         class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-700 dark:text-emerald-400">
        <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div x-data="{v:true}" x-show="v" x-init="setTimeout(()=>v=false,8000)"
         class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-sm text-red-700 dark:text-red-400">
        <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- ── HERO CARD ──────────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
        <div class="h-2 w-full" style="background-color: {{ $hex }}"></div>
        <div class="px-6 py-5">
            <div class="flex flex-wrap items-start justify-between gap-4">

                {{-- House identity --}}
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl flex items-center justify-center font-black text-white text-xl shadow-md shrink-0"
                         style="background-color: {{ $hex }}">
                        {{ strtoupper(substr($house->name, 0, 1)) }}
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $house->name }}</h1>
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full capitalize
                                {{ $house->gender === 'male' ? 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400'
                                 : ($house->gender === 'female' ? 'bg-pink-100 text-pink-700 dark:bg-pink-500/15 dark:text-pink-400'
                                 : 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-400') }}">
                                {{ ucfirst($house->gender) }}
                            </span>
                            @if($house->house_number)
                            <span class="text-xs text-gray-400 dark:text-gray-500">House {{ $house->house_number }}</span>
                            @endif
                            @if($house->is_closed)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>Closed
                                </span>
                            @elseif($pct >= 100)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>Full
                                </span>
                            @elseif($pct >= 90)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>Near Full
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Open
                                </span>
                            @endif
                        </div>
                        @if($house->houseMasters->isNotEmpty())
                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span>{{ $house->houseMasters->count() === 1 ? 'House Master' : 'House Masters' }}:</span>
                            @foreach($house->houseMasters as $m)
                                @php $issue = $m->houseAccessIssue(); @endphp
                                <span class="inline-flex items-center gap-1">
                                    <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $m->full_name }}</span>@if($m->department) <span class="text-gray-400">({{ $m->department }})</span>@endif
                                    @if($issue)
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-amber-50 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30 font-medium"
                                              title="{{ $m->full_name }} can't open this house until this is fixed">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                            {{ $issue['label'] }}
                                            @can('manage_users')
                                                <a href="{{ $issue['url'] }}" class="underline font-semibold hover:text-amber-900 dark:hover:text-amber-200">{{ $issue['fix'] }}</a>
                                            @endcan
                                        </span>
                                    @endif{{ $loop->last ? '' : ',' }}
                                </span>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Action buttons --}}
                <div class="flex items-center gap-2 flex-wrap">
                    @can('manage_houses')
                    <form method="POST" action="{{ route('admin.houses.sync-count', $house) }}" class="inline">
                        @csrf
                        <button type="submit" title="Recalculate occupancy count from live data"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl border border-violet-200 dark:border-violet-500/30 bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-400 hover:bg-violet-100 dark:hover:bg-violet-500/20 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            Recalculate
                        </button>
                    </form>
                    <a href="{{ route('admin.houses.edit', $house) }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl border border-blue-200 dark:border-blue-500/30 bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-500/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Edit
                    </a>
                    <form method="POST" action="{{ route('admin.houses.destroy', $house) }}" id="delete-house-form">
                        @csrf @method('DELETE')
                        <button type="button"
                                onclick="_showModal({title:'Delete {{ addslashes($house->name) }}?',text:'This is permanent. All assigned students must be moved first.',confirmText:'Yes, delete',danger:true}).then(ok=>ok&&document.getElementById('delete-house-form').submit())"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl border border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-500/20 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            Delete
                        </button>
                    </form>
                    @endcan
                    <a href="{{ route('admin.houses.download', [$house, 'excel']) }}{{ $filterQs ? '?' . $filterQs : '' }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Excel
                    </a>
                    <a href="{{ route('admin.houses.download', [$house, 'pdf']) }}{{ $filterQs ? '?' . $filterQs : '' }}" target="_blank"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl border border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-500/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        PDF
                    </a>
                    <a href="{{ route('admin.houses.index') }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-slate-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/10 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        Back
                    </a>
                </div>
            </div>

            {{-- Occupancy stats — always uses unfiltered $totalEnrolled --}}
            <div class="mt-5 grid grid-cols-3 sm:grid-cols-4 gap-3">
                @foreach([
                    ['Enrolled',  $occupied,       'text-gray-900 dark:text-white'],
                    ['Available', $available,       $available === 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'],
                    ['Capacity',  $house->capacity, 'text-gray-700 dark:text-gray-200'],
                ] as [$label, $value, $cls])
                <div class="text-center bg-gray-50 dark:bg-white/[0.03] rounded-xl py-3 px-2 border border-gray-100 dark:border-white/5">
                    <p class="text-xl font-extrabold {{ $cls }} leading-tight">{{ $value }}</p>
                    <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wide">{{ $label }}</p>
                </div>
                @endforeach
                <div class="col-span-3 sm:col-span-1 bg-gray-50 dark:bg-white/[0.03] rounded-xl py-3 px-4 border border-gray-100 dark:border-white/5 flex flex-col justify-center gap-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-gray-500 dark:text-gray-400 font-medium">Occupancy</span>
                        <span class="font-bold {{ $pct >= 90 ? 'text-red-500' : ($pct >= 70 ? 'text-amber-500' : 'text-emerald-600 dark:text-emerald-400') }}">{{ $pct }}%</span>
                    </div>
                    <div class="w-full h-2.5 bg-gray-100 dark:bg-white/8 rounded-full overflow-hidden">
                        <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-red-500' : ($pct >= 90 ? 'bg-orange-500' : ($pct >= 70 ? 'bg-amber-400' : 'bg-emerald-500')) }}"
                             style="width: {{ min(100, $pct) }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── TABS ────────────────────────────────────────────────────────── --}}
    <div class="flex items-center gap-1 bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-1.5">
        @foreach(['students' => 'Students', 'points' => 'House Points', 'audit' => 'Audit Log'] as $t => $label)
        <button @click="tab = '{{ $t }}'"
                :class="tab === '{{ $t }}' ? 'bg-gray-100 dark:bg-white/10 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
                class="flex-1 sm:flex-none px-4 py-2 text-sm font-semibold rounded-xl transition-all">
            {{ $label }}
            @if($t === 'students' && $totalEnrolled > 0)
            <span class="ml-1.5 px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400">{{ $totalEnrolled }}</span>
            @endif
            @if($t === 'points')
            <span class="ml-1.5 px-1.5 py-0.5 text-[10px] font-bold rounded-full {{ $pointsTotal >= 0 ? 'bg-blue-100 dark:bg-blue-500/20 text-blue-700 dark:text-blue-400' : 'bg-red-100 dark:bg-red-500/20 text-red-700 dark:text-red-400' }}">{{ $pointsTotal >= 0 ? '+' : '' }}{{ $pointsTotal }}</span>
            @endif
            @if($t === 'audit')
            <span class="ml-1.5 px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-gray-100 dark:bg-white/10 text-gray-500 dark:text-gray-400">{{ $auditLogs->count() }}</span>
            @endif
        </button>
        @endforeach
    </div>

    {{-- ═══════════════════ STUDENTS TAB ═══════════════════ --}}
    <div x-show="tab === 'students'">

        {{-- ── FILTER PANEL ──────────────────────────────────────────── --}}
        <form method="GET" action="{{ route('admin.houses.show', $house) }}" id="filterForm" x-ref="filterForm"
              class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm px-4 py-3 flex flex-wrap items-center gap-3">

            <input type="hidden" name="tab" value="students">

            <select name="year_id" onchange="this.form.submit()"
                    class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-gray-50 dark:bg-slate-700 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                <option value="" {{ $yearFilter === null ? 'selected' : '' }}>All Years</option>
                @foreach($academicYears as $ay)
                <option value="{{ $ay->id }}" {{ (string)$yearFilter === (string)$ay->id ? 'selected' : '' }}>
                    {{ $ay->name }}{{ $ay->is_active ? ' ✓' : '' }}
                </option>
                @endforeach
            </select>

            <select name="class_id" onchange="this.form.submit()"
                    class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-gray-50 dark:bg-slate-700 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                <option value="">All Classes</option>
                @foreach($classes as $cls)
                <option value="{{ $cls->id }}" {{ request('class_id') == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                @endforeach
            </select>

            @if($programs->isNotEmpty())
            <select name="program_id" onchange="this.form.submit()"
                    class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-gray-50 dark:bg-slate-700 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                <option value="">All Programmes</option>
                @foreach($programs as $prog)
                <option value="{{ $prog->id }}" {{ request('program_id') == $prog->id ? 'selected' : '' }}>{{ $prog->name }}</option>
                @endforeach
            </select>
            @endif

            <input type="hidden" name="boarding_status" :value="boarding">
            <div class="flex items-center gap-1 bg-gray-100 dark:bg-slate-700 rounded-xl p-1">
                @foreach([''=>'All','Day'=>'Day','Boarding'=>'Boarding'] as $val => $lbl)
                <button type="button"
                        @click="setBoarding('{{ $val }}')"
                        :class="boarding === '{{ $val }}' ? 'bg-white dark:bg-slate-600 shadow text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400'"
                        class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all">{{ $lbl }}</button>
                @endforeach
            </div>

            <div class="relative flex-1 min-w-[180px]">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search name or index…"
                       x-on:input.debounce.500="$el.form.submit()"
                       class="w-full pl-9 pr-3 py-2 text-sm border border-gray-200 dark:border-white/10 rounded-xl bg-gray-50 dark:bg-slate-700 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-400 transition-all">
            </div>

            @if($isFiltered)
            <a href="{{ route('admin.houses.show', $house) }}"
               class="text-xs font-semibold text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 whitespace-nowrap transition-colors">
                Clear filters
            </a>
            @endif
        </form>

        {{-- ── BULK TRANSFER BAR ──────────────────────────────────────── --}}
        @can('reassign_houses')
        <div x-data="bulkTransfer()" class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm px-4 py-2.5 flex flex-wrap items-center gap-3 text-sm">
            <label class="flex items-center gap-2 text-xs font-semibold text-gray-500 dark:text-gray-400 cursor-pointer">
                <input type="checkbox" @change="toggleAll($event)"
                       class="rounded border-gray-300 dark:border-white/20 text-emerald-600 focus:ring-emerald-400">
                Select All Visible
            </label>
            <span x-show="selected.size > 0" class="text-xs font-bold text-emerald-600 dark:text-emerald-400" x-text="selected.size + ' selected'"></span>
            <div x-show="selected.size > 0" class="flex items-center gap-2 ml-auto">
                <select x-model="targetHouseId"
                        class="text-xs border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-white dark:bg-slate-700 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-1 focus:ring-emerald-400">
                    <option value="">— Move to house —</option>
                    @foreach($availableHouses as $h)
                    <option value="{{ $h->id }}">{{ $h->name }}</option>
                    @endforeach
                </select>
                <button @click="transfer()" :disabled="!targetHouseId || transferring"
                        class="text-xs font-bold px-3 py-2 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                    <span x-show="!transferring">Transfer</span>
                    <span x-show="transferring">Moving…</span>
                </button>
            </div>
        </div>
        @endcan

        {{-- ── STUDENT TABLE ──────────────────────────────────────────── --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">

            <div class="flex items-center justify-between px-5 py-3 bg-gray-50/60 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                    {{ $students->total() }} student(s)
                    @if($isFiltered)<span class="text-amber-500 font-normal ml-1">(filtered)</span>@endif
                </span>
                @if($students->hasPages())
                <span class="text-xs text-gray-400">Page {{ $students->currentPage() }} of {{ $students->lastPage() }}</span>
                @endif
            </div>

            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-white/5 bg-gray-50/40 dark:bg-white/[0.02] text-left">
                        @can('reassign_houses')<th class="px-4 py-3 w-8"></th>@endcan
                        <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide w-10">#</th>
                        <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Student</th>
                        <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide hidden sm:table-cell">Index No.</th>
                        <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide hidden md:table-cell">Class</th>
                        <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide hidden lg:table-cell">Gender</th>
                        <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide hidden lg:table-cell">Status</th>
                        <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide hidden xl:table-cell">Guardian</th>
                        @can('reassign_houses')
                        <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide text-right">Actions</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @forelse($students as $i => $student)
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02] transition-colors">
                        @can('reassign_houses')
                        <td class="px-4 py-3">
                            <input type="checkbox" value="{{ $student->id }}"
                                   @change="toggle({{ $student->id }})"
                                   :checked="selected.has({{ $student->id }})"
                                   class="rounded border-gray-300 dark:border-white/20 text-emerald-600 focus:ring-emerald-400 bulk-cb">
                        </td>
                        @endcan
                        <td class="px-4 py-3 text-gray-400 text-xs">{{ $students->firstItem() + $i }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.admission.show', $student) }}"
                               class="font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">
                                {{ $student->full_name }}
                            </a>
                        </td>
                        <td class="px-4 py-3 hidden sm:table-cell">
                            <span class="font-mono text-xs bg-gray-100 dark:bg-white/5 text-gray-600 dark:text-gray-400 px-2 py-0.5 rounded-md">
                                {{ $student->index_number }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300 hidden md:table-cell">{{ $student->class?->name ?? '—' }}</td>
                        <td class="px-4 py-3 hidden lg:table-cell">
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full capitalize
                                {{ $student->gender === 'male' ? 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400' : 'bg-pink-50 text-pink-600 dark:bg-pink-500/10 dark:text-pink-400' }}">
                                {{ ucfirst($student->gender ?? '—') }}
                            </span>
                        </td>
                        <td class="px-4 py-3 hidden lg:table-cell">
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2 py-0.5 rounded-full
                                {{ $student->status === 'Boarding' ? 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400' : 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400' }}">
                                {{ $student->status ?? '—' }}
                            </span>
                            @if($student->status === 'Boarding' && $student->is_full)
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-amber-400 text-white shadow-sm ml-1">(Pending)</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 hidden xl:table-cell">
                            @php $guardian = $student->guardians->firstWhere('priority', 'primary') ?? $student->guardians->first(); @endphp
                            @if($guardian)
                            <div class="text-xs">
                                <span class="font-semibold text-gray-700 dark:text-gray-300 capitalize">{{ $guardian->relationship_type }}</span>
                                @if($guardian->phone_number)<br><span class="text-gray-500 dark:text-gray-400">{{ $guardian->phone_number }}</span>@endif
                            </div>
                            @else
                            <span class="text-gray-400 text-xs">—</span>
                            @endif
                        </td>
                        @can('reassign_houses')
                        @php
                            $sg = $student->gender ?? '';
                            $genderHouses = $availableHouses->filter(fn($h) =>
                                $h->gender === 'mixed' || $h->gender === $sg || $sg === ''
                            );
                        @endphp
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-2">
                                {{-- Reassign: only shows houses compatible with this student's gender --}}
                                <form method="POST" action="{{ route('admin.houses.reassign') }}"
                                      id="reassign-{{ $student->id }}"
                                      class="flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                                    <select name="house_id"
                                            class="text-xs border border-gray-200 dark:border-white/10 rounded-lg px-2 py-1.5 bg-white dark:bg-slate-700 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-1 focus:ring-emerald-400"
                                            {{ $genderHouses->isEmpty() ? 'disabled' : '' }}>
                                        @forelse($genderHouses as $h)
                                        <option value="{{ $h->id }}">{{ $h->name }}</option>
                                        @empty
                                        <option value="" disabled>No compatible houses</option>
                                        @endforelse
                                    </select>
                                    @if($genderHouses->isNotEmpty())
                                    <button type="button"
                                            onclick="confirmReassign({{ $student->id }}, '{{ addslashes($student->full_name) }}')"
                                            class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 transition-colors whitespace-nowrap">
                                        Move
                                    </button>
                                    @endif
                                </form>
                                {{-- Unassign --}}
                                <button type="button"
                                        onclick="confirmUnassign({{ $student->id }}, '{{ addslashes($student->full_name) }}')"
                                        class="text-xs font-semibold text-gray-400 hover:text-red-500 transition-colors whitespace-nowrap"
                                        title="Remove from house">
                                    Unassign
                                </button>
                            </div>
                        </td>
                        @endcan
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ auth()->user()->can('reassign_houses') ? 9 : 7 }}" class="text-center py-14 text-gray-400">
                            <svg class="w-10 h-10 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <p class="text-sm font-semibold">No students match the selected filters</p>
                            @if($isFiltered)
                            <a href="{{ route('admin.houses.show', $house) }}" class="mt-1.5 inline-block text-xs text-emerald-600 hover:underline">Clear filters</a>
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            @if($students->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-white/5">
                {{ $students->links() }}
            </div>
            @endif
        </div>
    </div>{{-- /students tab --}}

    {{-- ═══════════════════ POINTS TAB ═════════════════════ --}}
    <div x-show="tab === 'points'" x-cloak class="space-y-4">

        @can('manage_houses')
        {{-- Award Points Form --}}
        <div x-data="awardPoints()" class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-5">
            <h3 class="text-sm font-bold text-gray-700 dark:text-gray-200 mb-4">Award Points</h3>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Points</label>
                    <input type="number" x-model.number="form.points" min="-9999" max="9999"
                           placeholder="e.g. 10 or -5"
                           class="w-full px-3 py-2 text-sm border border-gray-200 dark:border-white/10 rounded-xl bg-white dark:bg-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Category</label>
                    <select x-model="form.category"
                            class="w-full px-3 py-2 text-sm border border-gray-200 dark:border-white/10 rounded-xl bg-white dark:bg-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        @foreach($pointCategories as $cat)
                        <option value="{{ $cat }}">{{ ucfirst($cat) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Description (optional)</label>
                    <div class="flex gap-2">
                        <input type="text" x-model="form.description" placeholder="e.g. Sports Day 1st place"
                               maxlength="255"
                               class="flex-1 px-3 py-2 text-sm border border-gray-200 dark:border-white/10 rounded-xl bg-white dark:bg-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        <button @click="submit()" :disabled="!form.points || saving"
                                class="px-4 py-2 text-sm font-bold rounded-xl text-white transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                :class="form.points < 0 ? 'bg-red-600 hover:bg-red-700' : 'bg-emerald-600 hover:bg-emerald-700'">
                            <span x-show="!saving">Award</span>
                            <span x-show="saving">Saving…</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @endcan

        {{-- Points History --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3 bg-gray-50/60 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Points History</span>
                <span class="text-sm font-bold {{ $pointsTotal >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500' }}">
                    Total: {{ $pointsTotal >= 0 ? '+' : '' }}{{ $pointsTotal }}
                </span>
            </div>
            @if($points->isEmpty())
            <div class="py-12 text-center text-gray-400 text-sm">No points recorded yet.</div>
            @else
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-white/5 text-left">
                        <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Date</th>
                        <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Category</th>
                        <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Description</th>
                        <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Awarded By</th>
                        <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide text-right">Points</th>
                        @can('manage_houses')<th class="px-4 py-3 w-10"></th>@endcan
                    </tr>
                </thead>
                <tbody id="pointsTableBody" class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @foreach($points as $pt)
                    <tr id="point-row-{{ $pt->id }}" class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02] transition-colors">
                        <td class="px-5 py-3 text-xs text-gray-400">{{ $pt->awarded_at->format('d M Y') }}</td>
                        <td class="px-4 py-3">
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full capitalize
                                {{ match($pt->category) {
                                    'academic'  => 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400',
                                    'sports'    => 'bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-400',
                                    'culture'   => 'bg-purple-50 text-purple-700 dark:bg-purple-500/10 dark:text-purple-400',
                                    'behavior'  => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
                                    default     => 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400',
                                } }}">{{ $pt->category }}</span>
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300 text-xs">{{ $pt->description ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs text-gray-500 dark:text-gray-400">{{ $pt->awardedBy?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">
                            <span class="font-bold text-sm {{ $pt->points > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500' }}">
                                {{ $pt->points > 0 ? '+' : '' }}{{ $pt->points }}
                            </span>
                        </td>
                        @can('manage_houses')
                        <td class="px-4 py-3">
                            <button type="button"
                                    onclick="deletePoint({{ $pt->id }})"
                                    class="text-gray-300 dark:text-gray-600 hover:text-red-500 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </td>
                        @endcan
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>{{-- /points tab --}}

    {{-- ═══════════════════ AUDIT LOG TAB ══════════════════ --}}
    <div x-show="tab === 'audit'" x-cloak>
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="px-5 py-3 bg-gray-50/60 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Change History</span>
            </div>
            @if($auditLogs->isEmpty())
            <div class="py-12 text-center text-gray-400 text-sm">No audit entries recorded.</div>
            @else
            <div class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @foreach($auditLogs as $log)
                <div class="px-5 py-3 flex items-start gap-3">
                    <div class="w-7 h-7 rounded-full bg-gray-100 dark:bg-white/8 flex items-center justify-center shrink-0 mt-0.5">
                        <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400">{{ strtoupper(substr($log->user?->name ?? '?', 0, 1)) }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">{{ $log->user?->name ?? 'System' }}</span>
                            <span class="text-[10px] text-gray-400 shrink-0">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            <span class="font-mono bg-gray-100 dark:bg-white/8 px-1.5 py-0.5 rounded text-[10px]">{{ $log->action }}</span>
                            @if($log->description) &nbsp;{{ $log->description }} @endif
                        </p>
                        @if($log->new_values)
                        <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-0.5 font-mono truncate">
                            {{ json_encode($log->new_values) }}
                        </p>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>{{-- /audit tab --}}

</div>

@push('scripts')
<script>
function confirmReassign(studentId, studentName) {
    const select = document.querySelector('#reassign-' + studentId + ' select[name="house_id"]');
    const houseName = select ? select.options[select.selectedIndex].text : '';
    _showModal({
        title: 'Move Student?',
        html: `Move <strong>${studentName}</strong> to <strong>${houseName}</strong>?`,
        confirmText: 'Yes, move',
    }).then(ok => { if (ok) document.getElementById('reassign-' + studentId).submit(); });
}

function confirmUnassign(studentId, studentName) {
    _showModal({
        title: 'Unassign Student?',
        html: `Remove <strong>${studentName}</strong> from this house? They will have no house assignment.`,
        confirmText: 'Yes, unassign',
        danger: true,
    }).then(ok => {
        if (!ok) return;
        fetch('{{ route('admin.houses.unassign') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ student_id: studentId }),
        })
        .then(async r => ({ ok: r.ok, data: await r.json() }))
        .then(({ ok, data }) => {
            window._toast(data.message, ok ? 'success' : 'error');
            if (ok) setTimeout(() => location.reload(), 900);
        })
        .catch(() => window._toast('Could not unassign student.', 'error'));
    });
}

function deletePoint(pointId) {
    _showModal({ title: 'Remove Points Entry?', text: 'This cannot be undone.', confirmText: 'Yes, remove', danger: true })
    .then(ok => {
        if (!ok) return;
        fetch('{{ route('admin.houses.points.destroy', [$house, '__ID__']) }}'.replace('__ID__', pointId), {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        })
        .then(async r => ({ ok: r.ok, data: await r.json() }))
        .then(({ ok, data }) => {
            window._toast(data.message, ok ? 'success' : 'error');
            if (ok) document.getElementById('point-row-' + pointId)?.remove();
        })
        .catch(() => window._toast('Could not delete entry.', 'error'));
    });
}

function awardPoints() {
    return {
        form: { points: '', category: 'general', description: '' },
        saving: false,
        submit() {
            if (!this.form.points || this.form.points === 0) return;
            this.saving = true;
            fetch('{{ route('admin.houses.points.store', $house) }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify(this.form),
            })
            .then(async r => ({ ok: r.ok, data: await r.json() }))
            .then(({ ok, data }) => {
                this.saving = false;
                window._toast(data.message, ok ? 'success' : 'error');
                if (ok) {
                    const pt = data.point;
                    const catColors = {academic:'bg-blue-50 text-blue-700',sports:'bg-green-50 text-green-700',culture:'bg-purple-50 text-purple-700',behavior:'bg-amber-50 text-amber-700'};
                    const cls = catColors[pt.category] ?? 'bg-gray-100 text-gray-600';
                    const row = `<tr id="point-row-${pt.id}" class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02] transition-colors">
                        <td class="px-5 py-3 text-xs text-gray-400">${pt.awarded_at}</td>
                        <td class="px-4 py-3"><span class="text-xs font-semibold px-2 py-0.5 rounded-full capitalize ${cls}">${pt.category}</span></td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300 text-xs">${pt.description || '—'}</td>
                        <td class="px-4 py-3 text-xs text-gray-500">${pt.awarded_by}</td>
                        <td class="px-4 py-3 text-right"><span class="font-bold text-sm ${pt.points > 0 ? 'text-emerald-600' : 'text-red-500'}">${pt.points > 0 ? '+' : ''}${pt.points}</span></td>
                        <td class="px-4 py-3"><button onclick="deletePoint(${pt.id})" class="text-gray-300 hover:text-red-500 transition-colors"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button></td>
                    </tr>`;
                    const tbody = document.getElementById('pointsTableBody');
                    if (tbody) tbody.insertAdjacentHTML('afterbegin', row);
                    this.form = { points: '', category: 'general', description: '' };
                }
            })
            .catch(() => { this.saving = false; window._toast('Could not save points.', 'error'); });
        }
    };
}

function bulkTransfer() {
    return {
        selected: new Set(),
        targetHouseId: '',
        transferring: false,
        toggle(id) {
            this.selected.has(id) ? this.selected.delete(id) : this.selected.add(id);
            this.selected = new Set(this.selected);
        },
        toggleAll(e) {
            document.querySelectorAll('.bulk-cb').forEach(cb => {
                cb.checked = e.target.checked;
                const id = parseInt(cb.value);
                if (e.target.checked) this.selected.add(id); else this.selected.delete(id);
            });
            this.selected = new Set(this.selected);
        },
        transfer() {
            if (!this.targetHouseId || this.selected.size === 0) return;
            const houseName = document.querySelector(`select option[value="${this.targetHouseId}"]`)?.textContent?.trim() ?? 'selected house';
            _showModal({
                title: 'Bulk Transfer?',
                html: `Move <strong>${this.selected.size}</strong> student(s) to <strong>${houseName}</strong>?`,
                confirmText: 'Yes, transfer',
            }).then(ok => {
                if (!ok) return;
                this.transferring = true;
                fetch('{{ route('admin.houses.bulk-transfer') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ student_ids: [...this.selected], house_id: this.targetHouseId }),
                })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.transferring = false;
                    window._toast(data.message, ok ? 'success' : 'error');
                    if (ok) setTimeout(() => location.reload(), 900);
                })
                .catch(() => { this.transferring = false; window._toast('Transfer failed.', 'error'); });
            });
        },
    };
}
</script>
@endpush

@endsection
