@extends('layouts.app')
@section('page_title', 'Health & Clinic')
@section('breadcrumb')<span>Health &amp; Clinic</span>@endsection

@section('content')
<div class="space-y-5">

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow flex-shrink-0"
             style="background:linear-gradient(135deg,#10b981,#059669)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Health &amp; Clinic</h1>
            <p class="text-sm text-gray-400 mt-0.5">Clinic visits, sick bay &amp; student medical records</p>
        </div>
    </div>
    @can('manage_health')
    <button onclick="openVisitDrawer()"
            class="inline-flex items-center gap-2 text-sm font-semibold px-5 py-2.5 rounded-xl text-white shadow-sm hover:shadow-md hover:opacity-90 transition-all"
            style="background:linear-gradient(135deg,#10b981,#059669)">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
        </svg>
        Log Visit
    </button>
    @endcan
</div>

{{-- Flash --}}
@if(session('success'))
<div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300 flex items-center gap-2">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    {{ session('success') }}
</div>
@endif
@if(session('error'))
<div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-300">{{ session('error') }}</div>
@endif

@include('admin.health._stats')

{{-- Main card --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">

    @include('admin.health._tabs')

    {{-- Admitted strip --}}
    @if($admitted->count())
    <div class="border-b border-orange-100 dark:border-orange-900/40 bg-gradient-to-r from-orange-50 to-amber-50 dark:from-orange-900/20 dark:to-amber-900/10">
        <div class="flex items-center justify-between px-5 py-2.5">
            <div class="flex items-center gap-2.5">
                <span class="relative flex h-2.5 w-2.5 flex-shrink-0">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-orange-500"></span>
                </span>
                <span class="text-sm font-semibold text-orange-800 dark:text-orange-300">
                    {{ $admitted->count() }} student{{ $admitted->count() > 1 ? 's' : '' }} in sick bay
                </span>
                <div class="hidden sm:flex items-center gap-1.5 flex-wrap">
                    @foreach($admitted->take(3) as $adm)
                    <span class="inline-flex items-center gap-1 bg-white dark:bg-gray-800 border border-orange-200 dark:border-orange-700 text-orange-700 dark:text-orange-300 text-xs font-medium px-2 py-0.5 rounded-full">
                        {{ $adm->student?->full_name }}
                        @if($adm->student?->healthRecord?->hasConditions())
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500 flex-shrink-0"></span>
                        @endif
                    </span>
                    @endforeach
                    @if($admitted->count() > 3)
                    <span class="text-xs text-orange-500">+{{ $admitted->count() - 3 }} more</span>
                    @endif
                </div>
            </div>
            <a href="{{ route('admin.health.sick-bay') }}"
               class="flex items-center gap-1 text-xs font-semibold text-orange-600 dark:text-orange-400 hover:text-orange-800 transition-colors whitespace-nowrap">
                Manage
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
    </div>
    @endif

    {{-- Filter bar --}}
    @php
        $hasFilters = request()->hasAny(['search','student_id','type','class_id','date_from','date_to'])
            && array_filter(request()->only(['search','student_id','type','class_id','date_from','date_to']));
        $exportParams = array_filter(request()->only(['type','class_id','date_from','date_to']), fn($v) => $v);
    @endphp
    <form method="GET" id="health-filter-form"
          x-data="{
              q:'{{ addslashes(request('search','')) }}', sid:'{{ request('student_id','') }}', open:false,
              students:{{ $filterStudentsJson }},
              get filtered() { const s=this.q.toLowerCase().trim(); if(!s) return []; return this.students.filter(st=>st.name.toLowerCase().includes(s)||st.index.toLowerCase().includes(s)).slice(0,10); },
              pick(st){ this.q=st.name+' ('+st.index+')'; this.sid=st.id; this.open=false; this.$nextTick(()=>window._hf()); },
              clear(){ this.q=''; this.sid=''; this.$refs.si.focus(); this.$nextTick(()=>window._hf()); }
          }"
          @click.outside="open=false"
          class="p-3 space-y-2.5 border-b border-gray-100 dark:border-gray-700">
        <input type="hidden" name="student_id" :value="sid">

        {{-- Row 1: Search + Export --}}
        <div class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0">
                <svg class="w-3.5 h-3.5 text-gray-300 dark:text-gray-600 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" name="search" x-model="q" x-ref="si"
                       @focus="open=true" @input="open=true; sid=''; clearTimeout(window._hfT); window._hfT=setTimeout(()=>window._hf(),500)"
                       placeholder="Search student by name or index..."
                       class="w-full h-9 pl-9 pr-8 text-xs border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-900/50 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white dark:focus:bg-gray-800" autocomplete="off">
                <button type="button" x-show="q" x-cloak @click="clear()"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-300 hover:text-gray-500">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                {{-- Autocomplete dropdown --}}
                <div x-show="open && filtered.length>0" x-cloak
                     class="absolute z-40 top-full left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl overflow-hidden max-h-64 overflow-y-auto">
                    <template x-for="st in filtered" :key="st.id">
                        <button type="button" @click="pick(st)"
                                class="w-full flex items-center gap-2.5 px-3 py-2 text-xs hover:bg-emerald-50 dark:hover:bg-gray-700 transition-colors border-b border-gray-50 dark:border-gray-700/50 last:border-0">
                            <div class="w-6 h-6 rounded-md bg-emerald-500 flex items-center justify-center text-white text-[10px] font-bold flex-shrink-0">
                                <span x-text="(st.name||'?').charAt(0).toUpperCase()"></span>
                            </div>
                            <span class="font-semibold text-gray-900 dark:text-gray-100 flex-1 text-left" x-text="st.name"></span>
                            <span class="text-[10px] text-gray-400 bg-gray-100 dark:bg-gray-700 px-1.5 py-0.5 rounded flex-shrink-0" x-text="st.class||st.index"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Export buttons --}}
            <a href="{{ route('admin.health.export.excel') }}?{{ http_build_query($exportParams) }}"
               class="inline-flex items-center gap-1 text-[10px] font-semibold px-2.5 py-1.5 rounded-lg border shadow-sm flex-shrink-0" style="background:#f0fdf4;border-color:#bbf7d0;color:#059669">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Excel
            </a>
            <a href="{{ route('admin.health.export.pdf') }}?{{ http_build_query($exportParams) }}"
               class="inline-flex items-center gap-1 text-[10px] font-semibold px-2.5 py-1.5 rounded-lg border shadow-sm flex-shrink-0" style="background:#fff7ed;border-color:#fed7aa;color:#ea580c">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                PDF
            </a>
        </div>

        {{-- Row 2: Filter dropdowns + date range + clear --}}
        <div class="flex items-center gap-2 flex-wrap">
            <select name="type" onchange="window._hf()"
                    class="h-8 text-[11px] border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 bg-white dark:bg-gray-900/50 focus:outline-none focus:ring-2 focus:ring-emerald-500
                    {{ request('type') ? 'text-emerald-700 dark:text-emerald-400 border-emerald-300 dark:border-emerald-600 bg-emerald-50 dark:bg-emerald-900/20 font-semibold' : 'text-gray-500 dark:text-gray-400' }}">
                <option value="">All Types</option>
                @foreach(['illness'=>'Illness','injury'=>'Injury','mental_health'=>'Mental Health','routine'=>'Routine','other'=>'Other'] as $v=>$l)
                <option value="{{ $v }}" {{ request('type')===$v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>

            <select name="class_id" onchange="window._hf()"
                    class="h-8 text-[11px] border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 bg-white dark:bg-gray-900/50 focus:outline-none focus:ring-2 focus:ring-emerald-500
                    {{ request('class_id') ? 'text-emerald-700 dark:text-emerald-400 border-emerald-300 dark:border-emerald-600 bg-emerald-50 dark:bg-emerald-900/20 font-semibold' : 'text-gray-500 dark:text-gray-400' }}">
                <option value="">All Classes</option>
                @foreach($classes as $cls)
                <option value="{{ $cls->id }}" {{ request('class_id')==$cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                @endforeach
            </select>

            <div class="h-4 w-px bg-gray-200 dark:bg-gray-600"></div>

            {{-- Date range with quick presets --}}
            <div class="relative flex items-center gap-1.5" x-data="{
                from: '{{ request('date_from', '') }}',
                to: '{{ request('date_to', '') }}',
                showPicker: false,
                setRange(f, t) {
                    this.from = f; this.to = t; this.showPicker = false;
                    this.$nextTick(() => window._hf());
                },
                clearDates() {
                    this.from = ''; this.to = '';
                    this.$nextTick(() => window._hf());
                },
                today() { return new Date().toISOString().split('T')[0]; },
                daysAgo(n) { const d = new Date(); d.setDate(d.getDate()-n); return d.toISOString().split('T')[0]; },
                monthStart() { const d = new Date(); return d.getFullYear()+'-'+(d.getMonth()+1).toString().padStart(2,'0')+'-01'; },
            }">
                <input type="hidden" name="date_from" :value="from">
                <input type="hidden" name="date_to" :value="to">

                <button type="button" @click="showPicker = !showPicker"
                        class="h-8 flex items-center gap-1.5 px-2.5 text-[11px] border rounded-lg transition-all
                        {{ (request('date_from') || request('date_to')) ? 'border-emerald-300 dark:border-emerald-600 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 font-semibold' : 'border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-900/50 text-gray-500 dark:text-gray-400' }}">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span x-text="from && to ? from.split('-').reverse().join('/') + ' – ' + to.split('-').reverse().join('/') : (from ? 'From ' + from.split('-').reverse().join('/') : 'Date Range')"></span>
                    <svg class="w-3 h-3 transition-transform" :class="showPicker ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>

                {{-- Dropdown --}}
                <div x-show="showPicker" x-cloak @click.outside="showPicker=false"
                     x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                     class="absolute z-50 mt-1 top-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl p-3 w-64">

                    {{-- Quick presets --}}
                    <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-1.5">Quick Select</p>
                    <div class="grid grid-cols-2 gap-1 mb-3">
                        <button type="button" @click="setRange(today(), today())"
                                class="text-[10px] font-medium px-2 py-1.5 rounded-lg text-left hover:bg-emerald-50 dark:hover:bg-emerald-900/20 text-gray-600 dark:text-gray-400 hover:text-emerald-700 transition-colors">Today</button>
                        <button type="button" @click="setRange(daysAgo(6), today())"
                                class="text-[10px] font-medium px-2 py-1.5 rounded-lg text-left hover:bg-emerald-50 dark:hover:bg-emerald-900/20 text-gray-600 dark:text-gray-400 hover:text-emerald-700 transition-colors">Last 7 Days</button>
                        <button type="button" @click="setRange(daysAgo(29), today())"
                                class="text-[10px] font-medium px-2 py-1.5 rounded-lg text-left hover:bg-emerald-50 dark:hover:bg-emerald-900/20 text-gray-600 dark:text-gray-400 hover:text-emerald-700 transition-colors">Last 30 Days</button>
                        <button type="button" @click="setRange(monthStart(), today())"
                                class="text-[10px] font-medium px-2 py-1.5 rounded-lg text-left hover:bg-emerald-50 dark:hover:bg-emerald-900/20 text-gray-600 dark:text-gray-400 hover:text-emerald-700 transition-colors">This Month</button>
                    </div>

                    {{-- Custom range --}}
                    <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-1.5">Custom Range</p>
                    <div class="grid grid-cols-2 gap-2 mb-3">
                        <div>
                            <label class="text-[9px] text-gray-400 mb-0.5 block">From</label>
                            <input type="date" x-model="from"
                                   class="w-full h-8 text-[11px] border border-gray-200 dark:border-gray-600 rounded-lg px-2 bg-gray-50 dark:bg-gray-900/50 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="text-[9px] text-gray-400 mb-0.5 block">To</label>
                            <input type="date" x-model="to"
                                   class="w-full h-8 text-[11px] border border-gray-200 dark:border-gray-600 rounded-lg px-2 bg-gray-50 dark:bg-gray-900/50 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="setRange(from, to)" :disabled="!from"
                                class="flex-1 h-8 text-[11px] font-semibold text-white rounded-lg disabled:opacity-40" style="background:linear-gradient(135deg,#10b981,#059669)">Apply</button>
                        <button type="button" @click="clearDates()" x-show="from || to"
                                class="h-8 px-3 text-[11px] font-medium text-gray-400 border border-gray-200 dark:border-gray-600 rounded-lg hover:text-red-500 hover:border-red-300 transition-colors">Clear</button>
                    </div>
                </div>
            </div>

            @if($hasFilters)
            <button type="button" onclick="healthFilterReset()"
                    class="h-8 flex items-center gap-1 px-2.5 text-[10px] font-semibold text-gray-400 hover:text-red-500 border border-gray-200 dark:border-gray-600 rounded-lg hover:border-red-300 hover:bg-red-50 dark:hover:bg-red-900/20 transition-all" title="Clear all filters">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                Clear
            </button>
            @endif
        </div>
    </form>

    <div id="health-results">
        @include('admin.health._visits-table', ['visits' => $visits])
    </div>
</div>

{{-- ── Log Visit Drawer ── --}}
<div id="health-visit-drawer" class="fixed inset-0 z-50 flex justify-end"
     x-data="{
         open:false, sickBay:false, referred:false, visitType:'illness',
         studentId:'', q3:'', openDrop:false,
         students:{{ $studentsJson }},
         get filtered3(){ const s=this.q3.toLowerCase(); if(!s) return []; return this.students.filter(st=>st.name.toLowerCase().includes(s)||st.index.toLowerCase().includes(s)).slice(0,10); },
         pick3(st){ this.q3=st.name+' ('+st.index+')'; this.studentId=st.id; this.openDrop=false; window._hvSid=st.id; window._vstClearErr(); },
         init(){ window.addEventListener('open-health-visit-drawer', ()=>{ this.open=true; window._hvSid=''; this.q3=''; this.studentId=''; this.sickBay=false; this.referred=false; this.visitType='illness'; }); }
     }"
     x-show="open" x-cloak
     @keydown.escape.window="open=false">
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" x-show="open" x-transition.opacity @click="open=false"></div>
    <div class="relative w-full max-w-lg bg-white dark:bg-gray-900 h-full shadow-2xl flex flex-col"
         x-show="open"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200"  x-transition:leave-start="translate-x-0"  x-transition:leave-end="translate-x-full">

        {{-- Rich gradient header --}}
        <div class="flex-shrink-0 relative overflow-hidden" style="background:linear-gradient(135deg,#047857 0%,#10b981 60%,#34d399 100%)">
            <div class="absolute inset-0" style="background:radial-gradient(ellipse at 15% 50%,rgba(255,255,255,0.12) 0%,transparent 55%),radial-gradient(ellipse at 85% 10%,rgba(255,255,255,0.08) 0%,transparent 40%)"></div>
            <div class="relative flex items-center justify-between px-5 py-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:rgba(255,255,255,0.18);backdrop-filter:blur(4px)">
                        <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-white leading-tight">Log Clinic Visit</h2>
                        <p class="text-xs mt-0.5" style="color:rgba(255,255,255,0.7)">Record a new student clinic visit</p>
                    </div>
                </div>
                <button @click="open=false"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-white transition-colors flex-shrink-0"
                        style="background:rgba(255,255,255,0.12)" onmouseover="this.style.background='rgba(255,255,255,0.22)'" onmouseout="this.style.background='rgba(255,255,255,0.12)'">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            {{-- Step indicators --}}
            <div class="relative flex items-center gap-0 px-5 pb-3">
                @foreach(['Patient','Visit Details','Clinical Notes','Outcome'] as $si => $sl)
                <div class="flex items-center {{ $si > 0 ? 'flex-1' : '' }}">
                    @if($si > 0)<div class="flex-1 h-px" style="background:rgba(255,255,255,0.25)"></div>@endif
                    <div class="flex items-center gap-1.5">
                        <div class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold" style="background:rgba(255,255,255,0.25);color:white">{{ $si+1 }}</div>
                        <span class="text-[10px] font-semibold hidden sm:block" style="color:rgba(255,255,255,0.8)">{{ $sl }}</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Scrollable form body --}}
        <div class="flex-1 overflow-y-auto">

            {{-- Validation error banner --}}
            <div id="visit-student-error"
                 class="hidden mx-5 mt-4 flex items-center gap-2.5 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm px-4 py-3 rounded-xl">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                Please select a student from the dropdown before saving.
            </div>

            <form id="health-visit-form" method="POST" action="{{ url('admin/health/1/visit') }}" enctype="multipart/form-data">
                @csrf

                {{-- ① Patient --}}
                <div class="px-5 pt-5 pb-4">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold text-white flex-shrink-0" style="background:#10b981">1</span>
                        <span class="text-[11px] font-bold tracking-widest uppercase text-gray-400 dark:text-gray-500">Patient</span>
                    </div>
                    <div @click.outside="openDrop=false">
                        <label class="form-label">Student <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            </div>
                            <input type="text" id="visit-student-input" x-model="q3"
                                   @focus="openDrop=true" @input="openDrop=true; studentId=''"
                                   placeholder="Search by name or index number…" autocomplete="off"
                                   class="form-input w-full text-sm transition-colors" style="padding-left:2.25rem">
                            {{-- Checkmark when selected --}}
                            <div x-show="studentId" x-cloak class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <div class="w-5 h-5 rounded-full flex items-center justify-center" style="background:#d1fae5">
                                    <svg class="w-3 h-3" style="color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                </div>
                            </div>
                            {{-- Dropdown --}}
                            <div x-show="openDrop && filtered3.length>0" x-cloak
                                 class="absolute left-0 top-full mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl z-50 overflow-hidden">
                                <template x-for="st in filtered3" :key="st.id">
                                    <button type="button" @click="pick3(st)"
                                            class="w-full flex items-center gap-3 px-3 py-2.5 hover:bg-emerald-50 dark:hover:bg-gray-700 transition-colors border-b border-gray-50 dark:border-gray-700/50 last:border-0">
                                        <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white text-xs font-bold flex-shrink-0" style="background:#10b981">
                                            <span x-text="(st.name||'?').charAt(0).toUpperCase()"></span>
                                        </div>
                                        <div class="flex-1 text-left min-w-0">
                                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate" x-text="st.name"></p>
                                            <p class="text-xs text-gray-400 truncate" x-text="(st.class||'') + (st.class && st.index ? ' · ' : '') + (st.index||'')"></p>
                                        </div>
                                        <svg class="w-4 h-4 text-gray-300 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <p class="text-xs text-amber-600 dark:text-amber-400 mt-1.5" x-show="!studentId && q3.length > 1" x-cloak>
                            Select a student from the list to continue.
                        </p>
                    </div>
                </div>

                <div class="mx-5 border-t border-dashed border-gray-200 dark:border-gray-700/80"></div>

                {{-- ② Visit Details --}}
                <div class="px-5 py-4">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold text-white flex-shrink-0" style="background:#10b981">2</span>
                        <span class="text-[11px] font-bold tracking-widest uppercase text-gray-400 dark:text-gray-500">Visit Details</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <div>
                            <label class="form-label">Visit Date <span class="text-red-500">*</span></label>
                            <input type="date" name="visit_date" value="{{ today()->toDateString() }}" required class="form-input w-full text-sm">
                        </div>
                        <div>
                            <label class="form-label">Visit Time</label>
                            <input type="time" name="visit_time" class="form-input w-full text-sm">
                        </div>
                    </div>

                    {{-- Visit type custom dropdown --}}
                    @php
                        $vTypes = [
                            'illness'       => ['label'=>'Illness',       'sub'=>'General sickness or fever',        'color'=>'#3b82f6','bg'=>'#eff6ff','icon'=>'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
                            'injury'        => ['label'=>'Injury',        'sub'=>'Physical wound or trauma',         'color'=>'#f97316','bg'=>'#fff7ed','icon'=>'M13 10V3L4 14h7v7l9-11h-7z'],
                            'mental_health' => ['label'=>'Mental Health', 'sub'=>'Emotional or psychological issue', 'color'=>'#8b5cf6','bg'=>'#f5f3ff','icon'=>'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z'],
                            'routine'       => ['label'=>'Routine Check', 'sub'=>'Scheduled or preventive visit',   'color'=>'#10b981','bg'=>'#ecfdf5','icon'=>'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                            'other'         => ['label'=>'Other',         'sub'=>'Specify below',                   'color'=>'#6b7280','bg'=>'#f9fafb','icon'=>'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                        ];
                    @endphp
                    <div x-data="{ vtOpen:false }" @click.outside="vtOpen=false">
                        <label class="form-label">Visit Type <span class="text-red-500">*</span></label>
                        <input type="hidden" name="visit_type" :value="visitType">
                        {{-- Trigger button --}}
                        <button type="button" @click="vtOpen=!vtOpen"
                                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl border text-sm text-left transition-all"
                                :style="vtOpen ? 'border-color:#10b981;box-shadow:0 0 0 3px rgba(16,185,129,0.12)' : 'border-color:#d1d5db'">
                            @foreach($vTypes as $vk => $vt)
                            <template x-if="visitType==='{{ $vk }}'">
                                <span class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0"
                                      style="background:{{ $vt['bg'] }}">
                                    <svg class="w-4 h-4" style="color:{{ $vt['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $vt['icon'] }}"/>
                                    </svg>
                                </span>
                            </template>
                            @endforeach
                            <span class="flex-1 min-w-0">
                                @foreach($vTypes as $vk => $vt)
                                <template x-if="visitType==='{{ $vk }}'">
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $vt['label'] }}</span>
                                </template>
                                @endforeach
                            </span>
                            <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform" :class="vtOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        {{-- Options panel --}}
                        <div x-show="vtOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-1"
                             class="mt-1 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xl overflow-hidden z-50">
                            @foreach($vTypes as $vk => $vt)
                            <button type="button" @click="visitType='{{ $vk }}'; vtOpen=false"
                                    class="w-full flex items-center gap-3 px-3 py-2.5 text-sm text-left transition-colors border-b border-gray-50 dark:border-gray-700/50 last:border-0"
                                    :style="visitType==='{{ $vk }}' ? 'background:{{ $vt['bg'] }}' : ''"
                                    onmouseover="if('{{ $vk }}'!==document.querySelector('[name=visit_type]').value) this.style.background='#f9fafb'"
                                    onmouseout="if('{{ $vk }}'!==document.querySelector('[name=visit_type]').value) this.style.background=''">
                                <span class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0" style="background:{{ $vt['bg'] }}">
                                    <svg class="w-4 h-4" style="color:{{ $vt['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $vt['icon'] }}"/>
                                    </svg>
                                </span>
                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold text-gray-800 dark:text-gray-100" style="{{ "color:{$vt['color']}" }}" x-show="visitType==='{{ $vk }}'">{{ $vt['label'] }}</p>
                                    <p class="font-semibold text-gray-700 dark:text-gray-200" x-show="visitType!=='{{ $vk }}'">{{ $vt['label'] }}</p>
                                    <p class="text-[11px] text-gray-400 mt-0.5">{{ $vt['sub'] }}</p>
                                </div>
                                <svg x-show="visitType==='{{ $vk }}'" class="w-4 h-4 flex-shrink-0" style="color:{{ $vt['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </button>
                            @endforeach
                        </div>
                        {{-- Other specify --}}
                        <div x-show="visitType==='other'" x-cloak class="mt-2">
                            <input type="text" name="visit_type_other"
                                   class="form-input w-full text-sm" placeholder="Please specify the visit type…">
                        </div>
                    </div>
                </div>

                <div class="mx-5 border-t border-dashed border-gray-200 dark:border-gray-700/80"></div>

                {{-- ③ Clinical Notes --}}
                <div class="px-5 py-4">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold text-white flex-shrink-0" style="background:#10b981">3</span>
                        <span class="text-[11px] font-bold tracking-widest uppercase text-gray-400 dark:text-gray-500">Clinical Notes</span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Complaint / Presenting Condition <span class="text-red-500">*</span></label>
                        <textarea name="complaint" rows="2" required class="form-input w-full resize-none text-sm" placeholder="Describe the presenting complaint…"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <div>
                            <label class="form-label">Diagnosis</label>
                            <textarea name="diagnosis" rows="2" class="form-input w-full resize-none text-sm" placeholder="Clinical diagnosis…"></textarea>
                        </div>
                        <div>
                            <label class="form-label">Treatment Given</label>
                            <textarea name="treatment_given" rows="2" class="form-input w-full resize-none text-sm" placeholder="Treatment administered…"></textarea>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Medication Prescribed</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                            </div>
                            <input type="text" name="medication" class="form-input w-full text-sm" style="padding-left:2.25rem" placeholder="Drug · dosage · duration…">
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Attending Staff</label>
                        <select name="attending_staff_id" class="form-input w-full text-sm">
                            <option value="">Select staff...</option>
                            @foreach($staffList as $staff)
                            <option value="{{ $staff->id }}">{{ $staff->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Follow-up Date</label>
                        <input type="date" name="follow_up_date" class="form-input w-full text-sm" min="{{ today()->format('Y-m-d') }}">
                    </div>
                    <div>
                        <label class="form-label">Attachment</label>
                        <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="form-input w-full text-xs">
                    </div>
                </div>

                <div class="mx-5 border-t border-dashed border-gray-200 dark:border-gray-700/80"></div>

                {{-- ④ Outcome --}}
                <div class="px-5 py-4">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold text-white flex-shrink-0" style="background:#10b981">4</span>
                        <span class="text-[11px] font-bold tracking-widest uppercase text-gray-400 dark:text-gray-500">Outcome</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        {{-- Sick Bay card --}}
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                               :class="sickBay ? 'border-orange-400 bg-orange-50 dark:bg-orange-900/20 dark:border-orange-500/40' : 'border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800'"
                            <input type="hidden" name="admitted_to_sick_bay" value="0">
                            <input type="checkbox" name="admitted_to_sick_bay" value="1" x-model="sickBay"
                                   class="h-4 w-4 mt-0.5 rounded flex-shrink-0"
                                   style="accent-color:#f97316">
                            <div>
                                <div class="flex items-center gap-1.5 mb-0.5">
                                    <svg class="w-3.5 h-3.5" :style="sickBay ? 'color:#ea580c' : 'color:#9ca3af'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                                    <p class="text-sm font-semibold" :style="sickBay ? 'color:#c2410c' : 'color:#374151'">Sick Bay</p>
                                </div>
                                <p class="text-[11px] text-gray-400">Admit for observation</p>
                            </div>
                        </label>
                        {{-- Referral card --}}
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                               :class="referred ? 'border-red-400 bg-red-50 dark:bg-red-900/20 dark:border-red-500/40' : 'border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800'"
                            <input type="hidden" name="referred_to_hospital" value="0">
                            <input type="checkbox" name="referred_to_hospital" value="1" x-model="referred"
                                   class="h-4 w-4 mt-0.5 rounded flex-shrink-0"
                                   style="accent-color:#ef4444">
                            <div>
                                <div class="flex items-center gap-1.5 mb-0.5">
                                    <svg class="w-3.5 h-3.5" :style="referred ? 'color:#dc2626' : 'color:#9ca3af'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                    <p class="text-sm font-semibold" :style="referred ? 'color:#b91c1c' : 'color:#374151'">Refer Out</p>
                                </div>
                                <p class="text-[11px] text-gray-400">Send to hospital</p>
                            </div>
                        </label>
                    </div>
                    <div x-show="referred" x-cloak class="mb-3">
                        <label class="form-label">Hospital / Facility Name</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            </div>
                            <input type="text" name="hospital_name" class="form-input w-full text-sm" style="padding-left:2.25rem" placeholder="Referral hospital or facility name">
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Additional Notes</label>
                        <textarea name="notes" rows="2" class="form-input w-full resize-none text-sm" placeholder="Any additional observations or follow-up instructions…"></textarea>
                    </div>
                </div>
                <div class="h-2"></div>
            </form>
        </div>

        {{-- Footer --}}
        <div class="flex-shrink-0 border-t border-gray-100 dark:border-gray-800 px-5 py-3.5 flex items-center justify-between gap-3 bg-gray-50 dark:bg-gray-800/50">
            <div class="text-xs">
                <span x-show="studentId" x-cloak class="inline-flex items-center gap-1.5 font-semibold" style="color:#059669">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    Student selected
                </span>
                <span x-show="!studentId" class="text-gray-400">No student selected</span>
            </div>
            <div class="flex gap-2.5">
                <button type="button" @click="open=false"
                        class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Cancel
                </button>
                <button type="button" onclick="submitVisitForm()"
                        class="inline-flex items-center gap-2 px-5 py-2 text-sm font-semibold text-white rounded-xl shadow-sm hover:opacity-90 transition-opacity"
                        style="background:linear-gradient(135deg,#10b981,#059669)">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    Save Visit
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Discharge modal --}}
<div id="discharge-modal" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4" style="display:none!important">
    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden">
        <div class="h-1" style="background:linear-gradient(to right,#10b981,#059669)"></div>
        <div class="p-6">
            <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-1">Discharge Student</h3>
            <p class="text-xs text-gray-400 mb-4">Record the discharge outcome and any follow-up notes</p>
            <form id="discharge-form" method="POST">
                @csrf @method('PATCH')
                <div class="mb-3"><label class="form-label">Discharge Notes</label><textarea name="discharge_notes" rows="3" class="form-input w-full resize-none" placeholder="Condition on discharge, follow-up instructions…"></textarea></div>
                <div class="mb-5">
                    <label class="form-label">Outcome</label>
                    <select name="discharge_outcome" class="form-select w-full">
                        <option value="recovered">Recovered — sent back to class</option>
                        <option value="collected_by_parent">Collected by parent/guardian</option>
                        <option value="referred">Referred to hospital</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="flex gap-3 justify-end">
                    <button type="button" onclick="closeDischargeModal()" class="px-4 py-2 text-sm font-medium text-gray-700 border border-gray-200 rounded-xl hover:bg-gray-50">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl">Confirm Discharge</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Delete confirm --}}
<div id="health-delete-modal" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4" style="display:none!important">
    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-sm p-6">
        <div class="flex items-start gap-4 mb-5">
            <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">Delete Visit Record</h3>
                <p class="text-sm text-gray-500 mt-1">This visit will be permanently removed and cannot be recovered.</p>
            </div>
        </div>
        <div class="flex gap-3 justify-end">
            <button onclick="closeHealthDelete()" class="px-4 py-2 text-sm font-medium text-gray-700 border border-gray-200 rounded-xl hover:bg-gray-50">Cancel</button>
            <button id="health-delete-ok" class="px-4 py-2 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-xl">Delete</button>
        </div>
    </div>
</div>

{{-- ── Edit Visit Modal ── --}}
<div id="edit-visit-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" onclick="closeEditVisit()"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-lg w-full z-10 overflow-hidden max-h-[90vh] overflow-y-auto">
        <div class="px-6 py-4 sticky top-0 z-10" style="background:linear-gradient(90deg,#059669,#10b981)">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-white">Edit Visit</h3>
                <button onclick="closeEditVisit()" class="text-white/70 hover:text-white"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
        </div>
        <form id="edit-visit-form" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">Visit Type <span class="text-red-500">*</span></label>
                    <select name="visit_type" id="ev-visit_type" required class="form-input w-full text-sm">
                        <option value="illness">Illness</option><option value="injury">Injury</option><option value="mental_health">Mental Health</option><option value="routine">Routine Check</option><option value="other">Other</option>
                    </select>
                </div>
                <div><label class="form-label">Attended By</label>
                    <select name="attending_staff_id" id="ev-attending_staff_id" class="form-input w-full text-sm">
                        <option value="">Select staff...</option>
                        @foreach($staffList as $staff)<option value="{{ $staff->id }}">{{ $staff->full_name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-span-2"><label class="form-label">Complaint <span class="text-red-500">*</span></label><textarea name="complaint" id="ev-complaint" rows="2" required class="form-input w-full text-sm"></textarea></div>
                <div><label class="form-label">Diagnosis</label><textarea name="diagnosis" id="ev-diagnosis" rows="2" class="form-input w-full text-sm"></textarea></div>
                <div><label class="form-label">Treatment Given</label><textarea name="treatment_given" id="ev-treatment_given" rows="2" class="form-input w-full text-sm"></textarea></div>
                <div><label class="form-label">Medication</label><input type="text" name="medication" id="ev-medication" class="form-input w-full text-sm"></div>
                <div><label class="form-label">Follow-up Date</label><input type="date" name="follow_up_date" id="ev-follow_up_date" class="form-input w-full text-sm"></div>
                <div class="col-span-2"><label class="form-label">Notes</label><textarea name="notes" id="ev-notes" rows="2" class="form-input w-full text-sm"></textarea></div>
                <div class="col-span-2 flex items-center gap-6 text-sm">
                    <label class="flex items-center gap-2"><input type="hidden" name="admitted_to_sick_bay" value="0"><input type="checkbox" name="admitted_to_sick_bay" id="ev-admitted_to_sick_bay" value="1" class="rounded"> Admit to Sick Bay</label>
                    <label class="flex items-center gap-2"><input type="hidden" name="referred_to_hospital" value="0"><input type="checkbox" name="referred_to_hospital" id="ev-referred_to_hospital" value="1" class="rounded"> Referred to Hospital</label>
                </div>
                <div class="col-span-2"><label class="form-label">Attachment</label><input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="form-input w-full text-sm"></div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditVisit()" class="px-4 py-2 text-sm text-gray-600 border border-gray-300 rounded-xl hover:bg-gray-50">Cancel</button>
                <button type="submit" class="px-5 py-2 text-sm font-semibold text-white rounded-xl" style="background:linear-gradient(135deg,#10b981,#059669)">Save Changes</button>
            </div>
        </form>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
window._hvSid = '';
function openVisitDrawer() {
    window.dispatchEvent(new CustomEvent('open-health-visit-drawer'));
}
window._vstClearErr = function() {
    document.getElementById('visit-student-error')?.classList.add('hidden');
    const inp = document.getElementById('visit-student-input');
    if (inp) { inp.style.borderColor = ''; inp.style.boxShadow = ''; }
};
function submitVisitForm() {
    if (!window._hvSid) {
        const err = document.getElementById('visit-student-error');
        const inp = document.getElementById('visit-student-input');
        if (err) { err.classList.remove('hidden'); err.scrollIntoView({ behavior:'smooth', block:'nearest' }); clearTimeout(window._vstErrT); window._vstErrT = setTimeout(window._vstClearErr, 4000); }
        if (inp) { inp.style.borderColor = '#f87171'; inp.style.boxShadow = '0 0 0 3px rgba(248,113,113,0.2)'; inp.focus(); }
        return;
    }
    window._vstClearErr();
    const form = document.getElementById('health-visit-form');
    form.action = '{{ url("admin/health") }}/' + window._hvSid + '/visit';
    form.submit();
}
function openEditVisit(visitId, data) {
    const form = document.getElementById('edit-visit-form');
    form.action = '{{ url("admin/health/visits") }}/' + visitId;
    ['visit_type','complaint','diagnosis','treatment_given','medication','notes','follow_up_date'].forEach(f => {
        const el = document.getElementById('ev-' + f);
        if (el) el.value = data[f] || '';
    });
    const staffEl = document.getElementById('ev-attending_staff_id');
    if (staffEl) staffEl.value = data.attending_staff_id || '';
    document.getElementById('ev-admitted_to_sick_bay').checked = !!data.admitted_to_sick_bay;
    document.getElementById('ev-referred_to_hospital').checked = !!data.referred_to_hospital;
    document.getElementById('edit-visit-modal').classList.remove('hidden');
}
function closeEditVisit() { document.getElementById('edit-visit-modal').classList.add('hidden'); }

function openDischargeModal(visitId) {
    document.getElementById('discharge-form').action = '{{ url("admin/health/visits") }}/' + visitId + '/discharge';
    document.getElementById('discharge-modal').style.setProperty('display','flex','important');
}
function closeDischargeModal() { document.getElementById('discharge-modal').style.setProperty('display','none','important'); }
let _hDelForm = null;
function openHealthDelete(form) {
    _hDelForm = form;
    document.getElementById('health-delete-modal').style.setProperty('display','flex','important');
    document.getElementById('health-delete-ok').onclick = () => { _hDelForm.submit(); closeHealthDelete(); };
    return false;
}
function closeHealthDelete() { document.getElementById('health-delete-modal').style.setProperty('display','none','important'); }
window.healthFilterReset = function() {
    const form = document.getElementById('health-filter-form'); if (!form) return;
    ['type','class_id'].forEach(n=>{ const e=form.querySelector('select[name="'+n+'"]'); if(e) e.value=''; });
    ['date_from','date_to','search','student_id'].forEach(n=>{ const e=form.querySelector('[name="'+n+'"]'); if(e) e.value=''; });
    window._hf();
};
window._hf = function() {
    const form=document.getElementById('health-filter-form'), results=document.getElementById('health-results');
    if (!form||!results) return;
    const params=new URLSearchParams(new FormData(form));
    for (const [k,v] of [...params.entries()]) { if(!v) params.delete(k); }
    const url=window.location.pathname+(params.toString()?'?'+params.toString():'');
    results.style.opacity='0.4'; results.style.pointerEvents='none';
    fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest','Accept':'text/html'}})
        .then(r=>r.text()).then(html=>{
            const doc=new DOMParser().parseFromString(html,'text/html');
            const fresh=doc.getElementById('health-results');
            if(fresh){results.innerHTML=fresh.innerHTML; if(window.Alpine) Alpine.initTree(results);}
            history.replaceState({},'',url);
        }).finally(()=>{results.style.opacity=''; results.style.pointerEvents='';});
};
</script>
@endpush
