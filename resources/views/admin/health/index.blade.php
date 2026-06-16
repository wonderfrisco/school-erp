@extends('layouts.app')
@section('page_title', 'Health & Clinic')
@section('breadcrumb')<span>Health & Clinic</span>@endsection

@section('content')
<div class="space-y-5">

{{-- Header --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#10b981,#059669)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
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
            class="inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2 rounded-xl text-white shadow-sm transition-all hover:opacity-90"
            style="background:linear-gradient(135deg,#10b981,#059669)">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Log Visit
    </button>
    @endcan
</div>

{{-- Flash --}}
@if(session('success'))
<div class="rounded-xl bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 px-4 py-3 text-sm text-green-700 dark:text-green-300">{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-300">{{ session('error') }}</div>
@endif

{{-- Stat strip --}}
@php
    $statCards = [
        ['label'=>'Visits Today',      'value'=>$stats['today'],    'color'=>'#3b82f6','bg'=>'#eff6ff','dark'=>'#1e40af','sub'=>'clinic visits recorded today',       'path'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        ['label'=>'In Sick Bay',       'value'=>$stats['admitted'], 'color'=>'#f97316','bg'=>'#fff7ed','dark'=>'#c2410c','sub'=>'students currently admitted',         'path'=>'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
        ['label'=>'This Month',        'value'=>$stats['month'],   'color'=>'#10b981','bg'=>'#ecfdf5','dark'=>'#065f46','sub'=>'total visits this month',             'path'=>'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['label'=>'Referred',          'value'=>$stats['referred'],'color'=>'#ef4444','bg'=>'#fef2f2','dark'=>'#991b1b','sub'=>'hospital referrals this month',       'path'=>'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
    ];
@endphp
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    @foreach($statCards as $sc)
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-4 flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0"
             style="background:{{ $sc['bg'] }}">
            <svg class="w-5 h-5" style="color:{{ $sc['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $sc['path'] }}"/>
            </svg>
        </div>
        <div class="min-w-0">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white leading-none">{{ $sc['value'] }}</p>
            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mt-0.5">{{ $sc['label'] }}</p>
            <p class="text-[10px] text-gray-400 mt-0.5 truncate">{{ $sc['sub'] }}</p>
        </div>
    </div>
    @endforeach
</div>

{{-- Nav + content --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">

    {{-- Tabs --}}
    <nav class="flex items-center gap-1 px-4 pt-3 pb-0 border-b border-gray-100 dark:border-gray-700">
        @php
            $tabs = [
                ['route'=>'admin.health.index',    'label'=>'Overview',  'path'=>'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                ['route'=>'admin.health.sick-bay', 'label'=>'Sick Bay',  'path'=>'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z', 'badge'=>$stats['admitted']],
                ['route'=>'admin.health.analytics','label'=>'Analytics', 'path'=>'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
            ];
        @endphp
        @foreach($tabs as $tab)
        @php $active = request()->routeIs($tab['route']); @endphp
        <a href="{{ route($tab['route']) }}"
           class="flex items-center gap-1.5 px-3 py-2.5 text-sm font-semibold rounded-t-lg border-b-2 -mb-px transition-colors
                  {{ $active ? 'border-emerald-500 text-emerald-600 dark:text-emerald-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['path'] }}"/>
            </svg>
            {{ $tab['label'] }}
            @if(!empty($tab['badge']) && $tab['badge'] > 0)
            <span class="ml-1 min-w-[18px] h-[18px] rounded-full bg-orange-500 text-white text-[10px] font-bold flex items-center justify-center px-1">{{ $tab['badge'] }}</span>
            @endif
        </a>
        @endforeach
    </nav>

    {{-- Currently admitted alert strip --}}
    @if($admitted->count())
    <div class="mx-4 mt-4 rounded-xl border border-orange-200 dark:border-orange-800 bg-orange-50 dark:bg-orange-900/20 overflow-hidden">
        <div class="flex items-center justify-between px-4 py-2.5 border-b border-orange-100 dark:border-orange-800">
            <span class="text-sm font-semibold text-orange-700 dark:text-orange-300 flex items-center gap-2">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-orange-500"></span>
                </span>
                {{ $admitted->count() }} student{{ $admitted->count() > 1 ? 's' : '' }} currently in sick bay
            </span>
            <a href="{{ route('admin.health.sick-bay') }}" class="text-xs text-orange-600 dark:text-orange-400 font-medium hover:underline">Manage →</a>
        </div>
        @foreach($admitted->take(3) as $adm)
        <div class="flex items-center gap-3 px-4 py-2.5 {{ !$loop->last ? 'border-b border-orange-100 dark:border-orange-800' : '' }}">
            <div class="w-7 h-7 rounded-full bg-orange-200 dark:bg-orange-800 text-orange-700 dark:text-orange-300 flex items-center justify-center text-xs font-bold flex-shrink-0">
                {{ strtoupper(substr($adm->student?->full_name ?? '?', 0, 1)) }}
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">{{ $adm->student?->full_name }}</p>
                <p class="text-xs text-gray-500">{{ $adm->student?->class?->name }} &middot; Since {{ $adm->visit_date->format('d M') }} &middot; {{ Str::limit($adm->complaint, 50) }}</p>
            </div>
            @if($adm->student?->healthRecord?->hasConditions())
            <span class="text-xs bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 px-2 py-0.5 rounded-full font-medium flex-shrink-0">⚠ Alert</span>
            @endif
        </div>
        @endforeach
        @if($admitted->count() > 3)
        <div class="px-4 py-2 text-xs text-center text-gray-400">+{{ $admitted->count() - 3 }} more — <a href="{{ route('admin.health.sick-bay') }}" class="text-orange-600 font-medium hover:underline">view all</a></div>
        @endif
    </div>
    @endif

    {{-- Filter --}}
    <form method="GET" id="health-filter-form"
          x-data="{
              q:'{{ addslashes(request('search','')) }}', sid:'{{ request('student_id','') }}', open:false,
              students:{{ $studentsJson }},
              get filtered() { const s=this.q.toLowerCase().trim(); if(!s) return []; return this.students.filter(st=>st.name.toLowerCase().includes(s)||st.index.toLowerCase().includes(s)).slice(0,10); },
              pick(st){ this.q=st.name+' ('+st.index+')'; this.sid=st.id; this.open=false; this.$nextTick(()=>window._hf()); },
              clear(){ this.q=''; this.sid=''; this.$refs.si.focus(); this.$nextTick(()=>window._hf()); }
          }"
          @click.outside="open=false"
          class="px-4 pt-4 pb-3 space-y-2">
        <input type="hidden" name="student_id" :value="sid">

        {{-- Row 1: student search + type + class --}}
        <div class="grid grid-cols-1 sm:grid-cols-[1fr_160px_160px] gap-2">
            {{-- Student autocomplete --}}
            <div class="relative">
                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                    <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <input type="text" name="search" x-model="q" x-ref="si"
                       @focus="open=true" @input="open=true; sid=''; clearTimeout(window._hfT); window._hfT=setTimeout(()=>window._hf(),400)"
                       placeholder="Search by student name or index…"
                       class="form-input w-full text-sm" style="padding-left:2.25rem;padding-right:2rem" autocomplete="off">
                <button type="button" x-show="q" x-cloak @click="clear()"
                        class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 hover:text-gray-600">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                <div x-show="open && filtered.length>0" x-cloak
                     class="absolute z-30 top-full left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg overflow-hidden">
                    <template x-for="st in filtered" :key="st.id">
                        <button type="button" @click="pick(st)"
                                class="w-full flex items-center justify-between px-3 py-2.5 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            <span class="font-medium text-gray-900 dark:text-gray-100" x-text="st.name"></span>
                            <span class="text-xs text-gray-400 ml-2 flex-shrink-0" x-text="st.class||st.index"></span>
                        </button>
                    </template>
                </div>
            </div>
            <select name="type" onchange="window._hf()" class="form-select text-sm">
                <option value="">All Types</option>
                @foreach(['illness'=>'Illness','injury'=>'Injury','mental_health'=>'Mental Health','routine'=>'Routine','other'=>'Other'] as $v=>$l)
                <option value="{{ $v }}" {{ request('type')===$v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
            <select name="class_id" onchange="window._hf()" class="form-select text-sm">
                <option value="">All Classes</option>
                @foreach($classes as $cls)
                <option value="{{ $cls->id }}" {{ request('class_id')==$cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Row 2: dates + actions --}}
        <div class="flex items-center gap-2 flex-wrap">
            <div class="flex items-center gap-1.5 flex-shrink-0">
                <span class="text-xs text-gray-400 font-medium whitespace-nowrap">From</span>
                <input type="date" name="date_from" value="{{ request('date_from') }}" onchange="window._hf()"
                       class="form-input text-sm w-36">
            </div>
            <div class="flex items-center gap-1.5 flex-shrink-0">
                <span class="text-xs text-gray-400 font-medium whitespace-nowrap">To</span>
                <input type="date" name="date_to" value="{{ request('date_to') }}" onchange="window._hf()"
                       class="form-input text-sm w-36">
            </div>
            <div class="flex items-center gap-2 ml-auto">
                <button type="button" onclick="healthFilterReset()"
                        class="inline-flex items-center gap-1.5 px-3 py-2 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 border border-gray-200 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    Clear
                </button>
                <button type="button" onclick="window._hf()"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2 rounded-xl text-white shadow-sm"
                        style="background:linear-gradient(135deg,#10b981,#059669)">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    Apply Filter
                </button>
            </div>
        </div>
    </form>

    <div id="health-results" class="border-t border-gray-100 dark:border-gray-800">
        @include('admin.health._visits-table', ['visits' => $visits])
    </div>
</div>

{{-- ── Log Visit Drawer ── --}}
<div id="health-visit-drawer" class="fixed inset-0 z-50 flex justify-end"
     x-data="{
         open:false, sickBay:false, referred:false,
         studentId:'', q3:'', openDrop:false,
         students:{{ $studentsJson }},
         get filtered3(){ const s=this.q3.toLowerCase(); if(!s) return []; return this.students.filter(st=>st.name.toLowerCase().includes(s)||st.index.toLowerCase().includes(s)).slice(0,10); },
         pick3(st){ this.q3=st.name+' ('+st.index+')'; this.studentId=st.id; this.openDrop=false; window._hvSid=st.id; },
         init(){ window.addEventListener('open-health-visit-drawer', ()=>{ this.open=true; window._hvSid=''; }); }
     }"
     x-show="open" x-cloak
     @keydown.escape.window="open=false">
    <div class="absolute inset-0 bg-black/40" x-show="open" x-transition.opacity @click="open=false"></div>
    <div class="relative w-full max-w-lg bg-white dark:bg-gray-900 h-full shadow-2xl flex flex-col"
         x-show="open"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200"  x-transition:leave-start="translate-x-0"  x-transition:leave-end="translate-x-full">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex-shrink-0">
            <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">Log Clinic Visit</h2>
            <button @click="open=false" class="text-gray-400 hover:text-gray-600"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="flex-1 overflow-y-auto px-6 py-5">
            <form id="health-visit-form" method="POST" action="/admin/health/1/visit">
                @csrf
                <div class="mb-4" @click.outside="openDrop=false">
                    <label class="form-label">Student <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input type="text" x-model="q3" @focus="openDrop=true" @input="openDrop=true; studentId=''"
                               placeholder="Search student…" autocomplete="off" class="form-input w-full text-sm">
                        <div x-show="openDrop && filtered3.length>0" x-cloak
                             class="absolute left-0 top-full mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg z-50 py-1 max-h-52 overflow-y-auto">
                            <template x-for="st in filtered3" :key="st.id">
                                <button type="button" @click="pick3(st)" class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 flex justify-between">
                                    <span class="font-medium text-gray-900 dark:text-gray-100" x-text="st.name"></span>
                                    <span class="text-xs text-gray-400" x-text="st.class||st.index"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <p class="text-xs text-amber-600 mt-1" x-show="!studentId && q3.length > 1">Select a student from the dropdown.</p>
                </div>
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div><label class="form-label">Visit Date <span class="text-red-500">*</span></label><input type="date" name="visit_date" value="{{ today()->toDateString() }}" required class="form-input w-full"></div>
                    <div><label class="form-label">Visit Time</label><input type="time" name="visit_time" class="form-input w-full"></div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Visit Type <span class="text-red-500">*</span></label>
                    <select name="visit_type" required class="form-select w-full">
                        @foreach(['illness'=>'Illness','injury'=>'Injury','mental_health'=>'Mental Health','routine'=>'Routine Check','other'=>'Other'] as $v=>$l)
                        <option value="{{ $v }}">{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-4">
                    <label class="form-label">Complaint / Presenting Condition <span class="text-red-500">*</span></label>
                    <textarea name="complaint" rows="2" required class="form-input w-full resize-none" placeholder="Describe the complaint…"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div><label class="form-label">Diagnosis</label><textarea name="diagnosis" rows="2" class="form-input w-full resize-none"></textarea></div>
                    <div><label class="form-label">Treatment Given</label><textarea name="treatment_given" rows="2" class="form-input w-full resize-none"></textarea></div>
                </div>
                <div class="mb-4"><label class="form-label">Medication Prescribed</label><input type="text" name="medication" class="form-input w-full" placeholder="Drug, dosage, duration…"></div>
                <div class="mb-4"><label class="form-label">Attending Nurse / Doctor</label><input type="text" name="attended_by_name" class="form-input w-full" placeholder="Name of attending staff"></div>
                <div class="flex items-center gap-6 mb-4">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="admitted_to_sick_bay" value="0">
                        <input type="checkbox" name="admitted_to_sick_bay" value="1" x-model="sickBay" class="h-4 w-4 rounded border-gray-300 text-emerald-500 focus:ring-emerald-500">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Admit to Sick Bay</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="referred_to_hospital" value="0">
                        <input type="checkbox" name="referred_to_hospital" value="1" x-model="referred" class="h-4 w-4 rounded border-gray-300 text-red-500 focus:ring-red-500">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Referred to Hospital</span>
                    </label>
                </div>
                <div x-show="referred" class="mb-4"><label class="form-label">Hospital Name</label><input type="text" name="hospital_name" class="form-input w-full" placeholder="Referral hospital name"></div>
                <div class="mb-1"><label class="form-label">Additional Notes</label><textarea name="notes" rows="2" class="form-input w-full resize-none"></textarea></div>
            </form>
        </div>
        <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex gap-3 justify-end flex-shrink-0">
            <button type="button" @click="open=false" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
            <button type="button" onclick="submitVisitForm()" class="px-5 py-2 text-sm font-semibold text-white rounded-xl" style="background:linear-gradient(135deg,#10b981,#059669)">Save Visit</button>
        </div>
    </div>
</div>

{{-- Discharge modal --}}
<div id="discharge-modal" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4" style="display:none!important">
    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-sm p-6">
        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Discharge Student</h3>
        <form id="discharge-form" method="POST">
            @csrf @method('PATCH')
            <div class="mb-3"><label class="form-label">Discharge Notes</label><textarea name="discharge_notes" rows="3" class="form-input w-full resize-none" placeholder="Condition on discharge, follow-up instructions…"></textarea></div>
            <div class="mb-4">
                <label class="form-label">Outcome</label>
                <select name="discharge_outcome" class="form-select w-full">
                    <option value="recovered">Recovered — sent back to class</option>
                    <option value="collected_by_parent">Collected by parent/guardian</option>
                    <option value="referred">Referred to hospital</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="flex gap-3 justify-end">
                <button type="button" onclick="closeDischargeModal()" class="px-4 py-2 text-sm font-medium text-gray-700 border border-gray-300 rounded-xl hover:bg-gray-50">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl">Confirm Discharge</button>
            </div>
        </form>
    </div>
</div>

{{-- Delete confirm --}}
<div id="health-delete-modal" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4" style="display:none!important">
    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-sm p-6">
        <div class="flex items-start gap-4 mb-5">
            <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </div>
            <div><h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Delete Visit</h3><p class="text-sm text-gray-500 mt-1">This visit record will be permanently deleted.</p></div>
        </div>
        <div class="flex gap-3 justify-end">
            <button onclick="closeHealthDelete()" class="px-4 py-2 text-sm font-medium text-gray-700 border border-gray-300 rounded-xl hover:bg-gray-50">Cancel</button>
            <button id="health-delete-ok" class="px-4 py-2 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-xl">Delete</button>
        </div>
    </div>
</div>

</div>{{-- /space-y-5 --}}
@endsection

@push('scripts')
<script>
window._hvSid = '';
function openVisitDrawer() {
    window.dispatchEvent(new CustomEvent('open-health-visit-drawer'));
}
function submitVisitForm() {
    if (!window._hvSid) { alert('Please select a student from the dropdown.'); return; }
    const form = document.getElementById('health-visit-form');
    form.action = '/admin/health/' + window._hvSid + '/visit';
    form.submit();
}
function openDischargeModal(visitId) {
    document.getElementById('discharge-form').action = '/admin/health/visits/' + visitId + '/discharge';
    document.getElementById('discharge-modal').style.setProperty('display','flex','important');
}
function closeDischargeModal() { document.getElementById('discharge-modal').style.setProperty('display','none','important'); }
let _hDelForm = null;
function openHealthDelete(form) { _hDelForm=form; document.getElementById('health-delete-modal').style.setProperty('display','flex','important'); document.getElementById('health-delete-ok').onclick=()=>{ _hDelForm.submit(); closeHealthDelete(); }; return false; }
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
    results.style.opacity='0.5'; results.style.pointerEvents='none';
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
