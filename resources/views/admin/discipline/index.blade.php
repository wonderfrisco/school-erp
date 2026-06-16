@extends('layouts.app')
@section('page_title', 'Discipline')
@section('breadcrumb')<span>Discipline</span>@endsection

@section('content')
@php
    $sevCfg = [
        'minor'            => ['label'=>'Minor',           'color'=>'#6b7280','bg'=>'rgba(107,114,128,0.1)'],
        'moderate'         => ['label'=>'Moderate',        'color'=>'#f59e0b','bg'=>'rgba(245,158,11,0.1)'],
        'serious'          => ['label'=>'Serious',         'color'=>'#f97316','bg'=>'rgba(249,115,22,0.1)'],
        'gross_misconduct' => ['label'=>'Gross Misconduct','color'=>'#ef4444','bg'=>'rgba(239,68,68,0.1)'],
    ];
    $staCfg = [
        'open'         => ['label'=>'Open',         'color'=>'#ef4444','bg'=>'rgba(239,68,68,0.1)'],
        'under_review' => ['label'=>'Under Review', 'color'=>'#f59e0b','bg'=>'rgba(245,158,11,0.1)'],
        'action_taken' => ['label'=>'Action Taken', 'color'=>'#3b82f6','bg'=>'rgba(59,130,246,0.1)'],
        'closed'       => ['label'=>'Closed',       'color'=>'#059669','bg'=>'rgba(5,150,105,0.1)'],
    ];
    $oldStudentId = old('student_id','');
@endphp

<div class="space-y-5">

{{-- Header --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#ef4444,#f97316)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Discipline</h1>
            <p class="text-sm text-gray-400 mt-0.5">Track incidents, sanctions &amp; student conduct</p>
        </div>
    </div>
    @can('manage_discipline')
    <button x-data @click="$dispatch('open-incident-drawer')"
            class="inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2 rounded-xl text-white shadow-sm transition-all hover:opacity-90"
            style="background:linear-gradient(135deg,#ef4444,#f97316)">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Log Incident
    </button>
    @endcan
</div>

{{-- Stat strip --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    @php
        $statCards = [
            ['label'=>'Total Records',       'value'=>$total,         'color'=>'#6366f1','path'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
            ['label'=>'Open Cases',          'value'=>$openCount,     'color'=>'#ef4444','path'=>'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
            ['label'=>'Gross Misconduct',    'value'=>$grossCount,    'color'=>'#dc2626','path'=>'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636'],
            ['label'=>'Parent Notification', 'value'=>$notifRate.'%', 'color'=>'#059669','path'=>'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
        ];
    @endphp
    @foreach($statCards as $sc)
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-4">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                 style="background:{{ $sc['color'] }}1a">
                <svg class="w-4 h-4" style="color:{{ $sc['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $sc['path'] }}"/>
                </svg>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-widest text-gray-400">{{ $sc['label'] }}</p>
                <p class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $sc['value'] }}</p>
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- Nav + Filters card --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
    {{-- Tabs --}}
    <nav class="flex items-center gap-1 px-4 pt-3 pb-0 border-b border-gray-100 dark:border-gray-700">
        @php
            $tabs = [
                ['route'=>'admin.discipline.index',     'label'=>'Records',       'path'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2', 'guard'=>null],
                ['route'=>'admin.discipline.analytics', 'label'=>'Analytics',     'path'=>'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', 'guard'=>null],
                ['route'=>'admin.discipline.offenses',  'label'=>'Offense Types', 'path'=>'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4', 'guard'=>'manage_discipline'],
            ];
        @endphp
        @foreach($tabs as $tab)
        @if(!$tab['guard'] || auth()->user()->can($tab['guard']))
        @php $active = request()->routeIs($tab['route']); @endphp
        <a href="{{ route($tab['route']) }}"
           class="flex items-center gap-1.5 px-3 py-2.5 text-sm font-semibold rounded-t-lg border-b-2 -mb-px transition-colors
                  {{ $active ? 'border-red-500 text-red-600 dark:text-red-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['path'] }}"/>
            </svg>
            {{ $tab['label'] }}
        </a>
        @endif
        @endforeach
    </nav>

    {{-- Filter bar --}}
    <form method="GET" id="disc-filter-form"
          x-data="{
              q: '{{ addslashes(request('search')) }}',
              sid: '{{ request('student_id') }}',
              open: false,
              allStudents: {{ $disciplineStudentsJson }},
              get filtered() {
                  const s = this.q.toLowerCase().trim();
                  if (!s) return this.allStudents.slice(0, 10);
                  return this.allStudents.filter(st =>
                      st.name.toLowerCase().includes(s) ||
                      (st.index && st.index.toLowerCase().includes(s)) ||
                      (st.class && st.class.toLowerCase().includes(s))
                  ).slice(0, 10);
              },
              pick(st) {
                  this.q   = st.name + ' (' + st.index + ')';
                  this.sid = st.id;
                  this.open = false;
                  this.$nextTick(() => window._df());
              },
              clear() {
                  this.q = ''; this.sid = '';
                  this.$refs.searchInput.focus();
                  this.$nextTick(() => window._df());
              },
              resetAll() {
                  this.q = ''; this.sid = '';
                  this.$el.querySelectorAll('select').forEach(s => s.value = '');
                  this.$nextTick(() => window._df());
              }
          }"
          class="flex items-center gap-2 p-4 flex-wrap">

        {{-- hidden student_id for precise match --}}
        <input type="hidden" name="student_id" :value="sid">

        {{-- Student combobox --}}
        <div class="relative" style="flex:2;min-width:200px" @click.away="open=false">
            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </div>
            <input type="text" name="search" x-model="q" x-ref="searchInput"
                   @focus="open=true"
                   @input="open=true; sid=''; clearTimeout(window._dfT); window._dfT=setTimeout(()=>window._df(),400)"
                   placeholder="Search student by name or index…"
                   class="form-input w-full text-sm" style="padding-left:2.25rem;padding-right:2rem" autocomplete="off">
            <button type="button" x-show="q" x-cloak @click="clear()"
                    class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 hover:text-gray-600 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>

            {{-- Dropdown --}}
            <div x-show="open && filtered.length > 0" x-cloak
                 class="absolute z-30 top-full left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg overflow-hidden">
                <template x-for="st in filtered" :key="st.id">
                    <button type="button" @click="pick(st)"
                            class="w-full flex items-center gap-3 px-3 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-700/50 text-left transition-colors border-b border-gray-50 dark:border-gray-700/50 last:border-0">
                        <div class="w-7 h-7 rounded-full flex-shrink-0 flex items-center justify-center text-xs font-bold"
                             style="background:rgba(239,68,68,0.1);color:#ef4444"
                             x-text="st.name.charAt(0)"></div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="st.name"></p>
                            <p class="text-xs text-gray-400 truncate" x-text="st.index + (st.class ? ' · ' + st.class : '')"></p>
                        </div>
                        <svg class="w-3.5 h-3.5 text-gray-300 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </template>
            </div>
        </div>

        {{-- Selects --}}
        <div style="flex:1;min-width:130px">
            <select name="severity" class="form-input w-full text-sm" onchange="_df()">
                <option value="">All Severities</option>
                @foreach(['minor'=>'Minor','moderate'=>'Moderate','serious'=>'Serious','gross_misconduct'=>'Gross Misconduct'] as $v=>$l)
                <option value="{{ $v }}" {{ request('severity')===$v?'selected':'' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div style="flex:1;min-width:130px">
            <select name="status" class="form-input w-full text-sm" onchange="_df()">
                <option value="">All Statuses</option>
                @foreach(['open'=>'Open','under_review'=>'Under Review','action_taken'=>'Action Taken','closed'=>'Closed'] as $v=>$l)
                <option value="{{ $v }}" {{ request('status')===$v?'selected':'' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div style="flex:1;min-width:120px">
            <select name="class_id" class="form-input w-full text-sm" onchange="_df()">
                <option value="">All Classes</option>
                @foreach($classes as $cls)
                <option value="{{ $cls->id }}" {{ request('class_id')==$cls->id?'selected':'' }}>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>

        <button type="button" onclick="_df()" class="flex-shrink-0 inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2 rounded-xl text-white whitespace-nowrap"
                style="background:#ef4444">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/></svg>
            Filter
        </button>
        <button type="button" onclick="discFilterReset()" class="flex-shrink-0 text-xs text-gray-400 hover:text-gray-600 whitespace-nowrap">&#10005; Clear</button>
    </form>
</div>

{{-- Bulk action bar — pure vanilla JS, no Alpine dependency --}}
@can('manage_discipline')
<div id="disc-bulk-bar" style="display:none"
     class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-2xl px-4 py-3 flex items-center gap-3 flex-wrap">
    <div class="flex items-center gap-2">
        <div class="w-6 h-6 rounded-full bg-red-500 flex items-center justify-center flex-shrink-0">
            <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
        </div>
        <span class="text-sm font-semibold text-red-700 dark:text-red-400" id="disc-bulk-count">0 records selected</span>
    </div>
    <div class="h-4 w-px bg-red-200 dark:bg-red-700 hidden sm:block"></div>
    <form method="POST" action="{{ route('admin.discipline.bulk') }}"
          id="disc-bulk-form" class="flex items-center gap-2 flex-wrap"
          onsubmit="return bulkConfirm(this)">
        @csrf
        <div id="disc-bulk-ids"></div>
        <select name="action" required
                class="text-xs border border-red-200 dark:border-red-700 bg-white dark:bg-gray-800 rounded-lg px-2.5 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-1 focus:ring-red-400 focus:outline-none">
            <option value="">— Choose action —</option>
            <optgroup label="Change Status">
                <option value="status:open">Mark as Open</option>
                <option value="status:under_review">Mark as Under Review</option>
                <option value="status:action_taken">Mark as Action Taken</option>
                <option value="status:closed">Mark as Closed</option>
            </optgroup>
            <option value="notify">Notify Parents</option>
            <option value="delete">Delete Records</option>
        </select>
        <button type="submit"
                class="text-xs font-semibold px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors">
            Apply
        </button>
    </form>
    <button type="button" onclick="discClearAll()"
            class="ml-auto text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 flex items-center gap-1">
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        Deselect all
    </button>
</div>
@endcan

<div id="disc-results">
{{-- Records table --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    @if(session('success'))
    <div class="px-5 py-3 text-sm font-medium text-emerald-700 bg-emerald-50 dark:bg-emerald-900/20 border-b border-emerald-100 dark:border-emerald-800">
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div class="px-5 py-3 text-sm font-medium text-red-700 bg-red-50 dark:bg-red-900/20 border-b border-red-100 dark:border-red-800">
        {{ session('error') }}
    </div>
    @endif
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                    @can('manage_discipline')
                    <th class="px-4 py-3 w-8">
                        <input type="checkbox" id="disc-select-all"
                               onchange="discToggleAll(this.checked)"
                               class="rounded border-gray-300 text-red-500 focus:ring-red-400 cursor-pointer">
                    </th>
                    @endcan
                    <th class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest px-5 py-3">Student</th>
                    <th class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest px-4 py-3">Offense</th>
                    <th class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest px-4 py-3">Severity</th>
                    <th class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest px-4 py-3">Status</th>
                    <th class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest px-4 py-3">Date</th>
                    <th class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest px-4 py-3">Parent</th>
                    <th class="px-4 py-3 w-10"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-gray-700/50">
                @forelse($records as $r)
                @php
                    $sev = $sevCfg[$r->severity] ?? $sevCfg['minor'];
                    $sta = $staCfg[$r->status ?? 'open'] ?? $staCfg['open'];
                @endphp
                <tr class="disc-row group hover:bg-gray-50/70 dark:hover:bg-gray-700/20 transition-colors">
                    @can('manage_discipline')
                    <td class="px-4 py-3.5">
                        <input type="checkbox" value="{{ $r->id }}"
                               onchange="discCbChange(this)"
                               class="disc-cb rounded border-gray-300 text-red-500 focus:ring-red-400 cursor-pointer">
                    </td>
                    @endcan
                    <td class="px-5 py-3.5">
                        <a href="{{ route('admin.discipline.student', $r->student) }}" class="group/lnk">
                            <p class="font-semibold text-gray-900 dark:text-white group-hover/lnk:text-red-600 transition-colors">
                                {{ $r->student?->full_name }}
                            </p>
                            <p class="text-[11px] text-gray-400 mt-0.5">
                                {{ $r->student?->index_number }}
                                @if($r->student?->class) &bull; {{ $r->student->class->name }} @endif
                            </p>
                        </a>
                    </td>
                    <td class="px-4 py-3.5">
                        <p class="font-medium text-gray-700 dark:text-gray-300">{{ $r->offense?->name }}</p>
                        @if($r->location)<p class="text-[11px] text-gray-400 mt-0.5">{{ $r->location }}</p>@endif
                    </td>
                    <td class="px-4 py-3.5">
                        <span class="inline-flex text-[11px] font-bold px-2.5 py-0.5 rounded-full"
                              style="background:{{ $sev['bg'] }};color:{{ $sev['color'] }}">
                            {{ $sev['label'] }}
                        </span>
                    </td>
                    <td class="px-4 py-3.5">
                        @can('manage_discipline')
                        <form method="POST" action="{{ route('admin.discipline.records.status', $r) }}">
                            @csrf @method('PATCH')
                            <select name="status" onchange="this.form.submit()"
                                    class="text-[11px] font-bold px-2.5 py-0.5 rounded-full border-0 cursor-pointer pr-6 focus:ring-1 focus:ring-offset-0"
                                    style="background:{{ $sta['bg'] }};color:{{ $sta['color'] }}">
                                @foreach(['open'=>'Open','under_review'=>'Under Review','action_taken'=>'Action Taken','closed'=>'Closed'] as $v=>$l)
                                <option value="{{ $v }}" {{ ($r->status??'open')===$v?'selected':'' }}
                                        style="background:white;color:#111827">{{ $l }}</option>
                                @endforeach
                            </select>
                        </form>
                        @else
                        <span class="inline-flex text-[11px] font-bold px-2.5 py-0.5 rounded-full"
                              style="background:{{ $sta['bg'] }};color:{{ $sta['color'] }}">
                            {{ $sta['label'] }}
                        </span>
                        @endcan
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <p class="text-xs text-gray-600 dark:text-gray-400">{{ $r->incident_date?->format('d M Y') }}</p>
                        @if($r->time_of_incident)
                        <p class="text-[11px] text-gray-400">{{ \Carbon\Carbon::parse($r->time_of_incident)->format('H:i') }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        @if($r->parent_notified)
                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            Notified
                        </span>
                        @else
                        <span class="text-[11px] font-semibold text-gray-400">Pending</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        @php
                        $ep = json_encode([
                            'id'                  => $r->id,
                            'student'             => $r->student?->full_name,
                            'offense_id'          => $r->discipline_offense_id,
                            'severity'            => $r->severity,
                            'incident_date'       => $r->incident_date?->toDateString(),
                            'time_of_incident'    => $r->time_of_incident,
                            'location'            => $r->location,
                            'description'         => $r->description,
                            'action_taken'        => $r->action_taken,
                            'sanction_type'       => $r->sanction_type ?? 'none',
                            'sanction_start_date' => $r->sanction_start_date?->toDateString(),
                            'sanction_end_date'   => $r->sanction_end_date?->toDateString(),
                            'sanction_completed'  => (bool)$r->sanction_completed,
                            'witnessed_by'        => $r->witnessed_by,
                        ]);
                        @endphp
                        <div x-data="{ open: false }" class="relative flex justify-end" @click.outside="open=false" @keydown.escape.window="open=false">
                            <button @click.stop="open=!open"
                                    class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 dark:hover:text-gray-300 transition-colors">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                                </svg>
                            </button>
                            <div x-show="open" x-cloak @click="open=false"
                                 class="absolute right-0 top-8 z-50 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 py-1 w-48">
                                {{-- View History --}}
                                <a href="{{ route('admin.discipline.student', $r->student) }}"
                                   class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-indigo-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    View History
                                </a>
                                @can('manage_discipline')
                                {{-- Edit --}}
                                <button type="button"
                                        data-record="{{ $ep }}"
                                        @click="$dispatch('edit-record', JSON.parse($el.dataset.record))"
                                        class="w-full flex items-center gap-2.5 px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-blue-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    Edit Record
                                </button>
                                {{-- Letter --}}
                                @if(in_array($r->sanction_type??'none', ['suspension','expulsion','deboardenisation']))
                                <a href="{{ route('admin.discipline.records.letter', $r) }}" target="_blank"
                                   class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-purple-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    Discipline Letter
                                </a>
                                @endif
                                {{-- Notify --}}
                                <form method="POST" action="{{ route('admin.discipline.records.notify', $r) }}">
                                    @csrf
                                    <button type="submit"
                                            class="w-full flex items-center gap-2.5 px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                        <svg class="w-3.5 h-3.5 text-amber-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                        Resend Notification
                                    </button>
                                </form>
                                {{-- Divider + Delete --}}
                                <div class="border-t border-gray-100 dark:border-gray-700 my-1"></div>
                                <form method="POST" action="{{ route('admin.discipline.records.destroy', $r) }}"
                                      onsubmit="return discSingleDelete(this)">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="w-full flex items-center gap-2.5 px-3 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        Delete Record
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-5 py-16 text-center text-gray-400">
                        <svg class="w-10 h-10 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        <p class="text-sm font-medium">No discipline records found</p>
                        <p class="text-xs mt-1">Adjust your filters or log a new incident</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($records->hasPages())
    <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700">{{ $records->links() }}</div>
    @endif
</div>
</div>{{-- /disc-results --}}

</div>{{-- /space-y-5 --}}

{{-- Bulk action confirm modal --}}
@can('manage_discipline')
<div id="disc-confirm-modal" style="display:none" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="discConfirmCancel()"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm">
        <div class="p-6">
            <div class="flex items-start gap-4 mb-5">
                <div id="disc-confirm-icon" class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0"></div>
                <div class="flex-1 min-w-0">
                    <h3 id="disc-confirm-title" class="text-base font-bold text-gray-900 dark:text-white"></h3>
                    <p id="disc-confirm-msg" class="text-sm text-gray-500 dark:text-gray-400 mt-1"></p>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3">
                <button onclick="discConfirmCancel()"
                        class="px-4 py-2 text-sm font-semibold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded-xl transition-colors">
                    Cancel
                </button>
                <button id="disc-confirm-ok" onclick="discConfirmOk()"
                        class="px-4 py-2 text-sm font-semibold text-white rounded-xl transition-colors">
                    Confirm
                </button>
            </div>
        </div>
    </div>
</div>
@endcan

@can('manage_discipline')
{{-- ════════════════ LOG INCIDENT DRAWER ════════════════ --}}
<div x-data="{
        open: false,
        submitting: false,
        studentId: '{{ old('student_id', '') }}',
        studentSearch: '',
        studentOpen: false,
        allStudents: {{ $studentsJson }},
        sanctionType: 'none',
        get filteredStudents() {
            const q = this.studentSearch.toLowerCase().trim();
            const list = q ? this.allStudents.filter(s =>
                s.name.toLowerCase().includes(q) ||
                (s.index && s.index.toLowerCase().includes(q)) ||
                (s.class && s.class.toLowerCase().includes(q))
            ) : this.allStudents;
            return list.slice(0, 12);
        },
        selectStudent(s) {
            this.studentId = s.id;
            this.studentSearch = s.name + ' (' + s.index + ')';
            this.studentOpen = false;
        },
        clearStudent() {
            this.studentId = '';
            this.studentSearch = '';
            this.$nextTick(() => this.$refs.studentInput.focus());
        }
     }"
     @open-incident-drawer.window="open = true"
     @keydown.escape.window="open = false">

    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-black/40 backdrop-blur-sm z-40" @click="open=false"></div>

    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-250 transform" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200 transform" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
         class="fixed inset-y-0 right-0 w-full max-w-lg bg-white dark:bg-gray-900 shadow-2xl z-50 flex flex-col">

        <div class="h-1 flex-shrink-0" style="background:linear-gradient(to right,#ef4444,#f97316)"></div>
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-800 flex-shrink-0">
            <div>
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Log Incident</h2>
                <p class="text-xs text-gray-400 mt-0.5">Record a new discipline incident</p>
            </div>
            <button @click="open=false" class="w-8 h-8 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto">
            <form method="POST" action="{{ route('admin.discipline.records.store') }}"
                  @submit="submitting=true" class="px-6 py-5 space-y-5">
                @csrf
                <input type="hidden" name="student_id" :value="studentId">

                {{-- Student search --}}
                <div class="pb-4" style="border-bottom:1px dashed rgba(0,0,0,0.1)">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Student *</p>
                    <div class="relative" @click.away="studentOpen=false">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                        <input type="text" x-model="studentSearch" x-ref="studentInput"
                               @focus="studentOpen=true" @input="studentOpen=true"
                               placeholder="Search by name, index or class…"
                               class="form-input w-full text-sm" style="padding-left:2.25rem;padding-right:2rem" autocomplete="off">
                        <button type="button" x-show="studentId" @click="clearStudent()"
                                class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 hover:text-gray-600">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                        <div x-show="studentOpen && filteredStudents.length > 0" x-cloak
                             class="absolute z-30 top-full left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg max-h-52 overflow-y-auto">
                            <template x-for="s in filteredStudents" :key="s.id">
                                <button type="button" @click="selectStudent(s)"
                                        class="w-full flex items-center gap-3 px-3 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-700/50 text-left transition-colors">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0"
                                         style="background:rgba(239,68,68,0.1);color:#ef4444"
                                         x-text="s.name.charAt(0)"></div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="s.name"></p>
                                        <p class="text-xs text-gray-400" x-text="s.index + (s.class ? ' · ' + s.class : '')"></p>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Incident details --}}
                <div class="space-y-3 pb-4" style="border-bottom:1px dashed rgba(0,0,0,0.1)">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Incident Details</p>
                    <div>
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Offense *</label>
                        <select name="discipline_offense_id" class="form-input w-full text-sm" required>
                            <option value="">Select offense type…</option>
                            @foreach($offenses as $o)
                            <option value="{{ $o->id }}">{{ $o->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Severity *</label>
                            <select name="severity" class="form-input w-full text-sm" required>
                                @foreach(['minor'=>'Minor','moderate'=>'Moderate','serious'=>'Serious','gross_misconduct'=>'Gross Misconduct'] as $v=>$l)
                                <option value="{{ $v }}">{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Date *</label>
                            <input type="date" name="incident_date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="form-input w-full text-sm" required>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Time</label>
                            <input type="time" name="time_of_incident" class="form-input w-full text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Location</label>
                            <input type="text" name="location" class="form-input w-full text-sm" placeholder="e.g. Classroom 3B">
                        </div>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Description *</label>
                        <textarea name="description" rows="3" class="form-input w-full text-sm" required minlength="10" placeholder="Describe the incident in detail…"></textarea>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Witnessed By</label>
                        <input type="text" name="witnessed_by" class="form-input w-full text-sm" placeholder="Names of witnesses (optional)">
                    </div>
                </div>

                {{-- Actions & Sanctions --}}
                <div class="space-y-3">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Action &amp; Sanctions</p>
                    <div>
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Action Taken</label>
                        <textarea name="action_taken" rows="2" class="form-input w-full text-sm" placeholder="What was done in response?"></textarea>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Sanction Type</label>
                        <select name="sanction_type" x-model="sanctionType" class="form-input w-full text-sm">
                            @foreach(['none'=>'None','verbal_warning'=>'Verbal Warning','written_warning'=>'Written Warning','detention'=>'Detention','suspension'=>'Suspension','community_service'=>'Community Service','counselling'=>'Counselling','expulsion'=>'Expulsion','deboardenisation'=>'Deboardenisation'] as $v=>$l)
                            <option value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3"
                         x-show="sanctionType==='suspension'||sanctionType==='detention'||sanctionType==='community_service'||sanctionType==='deboardenisation'" x-cloak>
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Start Date</label>
                            <input type="date" name="sanction_start_date" class="form-input w-full text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">End Date</label>
                            <input type="date" name="sanction_end_date" class="form-input w-full text-sm">
                        </div>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" :disabled="submitting || !studentId"
                            class="w-full flex items-center justify-center gap-2 py-2.5 rounded-xl text-sm font-semibold text-white transition-all disabled:opacity-50"
                            style="background:linear-gradient(135deg,#ef4444,#f97316)">
                        <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span x-show="!submitting">Log Incident</span>
                        <span x-show="submitting" x-cloak>Saving…</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ════════════════ EDIT RECORD MODAL ════════════════ --}}
<div x-data="{
        open: false,
        r: {},
        sType: 'none',
        init() {
            window.addEventListener('edit-record', e => {
                this.r = e.detail;
                this.sType = e.detail.sanction_type || 'none';
                this.open = true;
            });
        }
     }"
     @keydown.escape.window="open=false">
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="open=false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-lg w-full z-10 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="h-1 flex-shrink-0" style="background:linear-gradient(to right,#3b82f6,#6366f1)"></div>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex-shrink-0">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Edit Record</h3>
                    <p class="text-xs text-gray-400 mt-0.5" x-text="r.student ?? ''"></p>
                </div>
                <button @click="open=false" class="w-8 h-8 rounded-full flex items-center justify-center text-gray-400 hover:bg-gray-100 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto px-6 py-5">
                <form method="POST" :action="`{{ url('admin/discipline/records') }}/${r.id}`" class="space-y-3">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Offense</label>
                            <select name="discipline_offense_id" class="form-input w-full text-sm" required>
                                @foreach($offenses as $o)
                                <option value="{{ $o->id }}" :selected="r.offense_id == {{ $o->id }}">{{ $o->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Severity</label>
                            <select name="severity" class="form-input w-full text-sm" required>
                                @foreach(['minor'=>'Minor','moderate'=>'Moderate','serious'=>'Serious','gross_misconduct'=>'Gross Misconduct'] as $v=>$l)
                                <option value="{{ $v }}" :selected="r.severity === '{{ $v }}'">{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Date</label>
                            <input type="date" name="incident_date" class="form-input w-full text-sm" :value="r.incident_date" required>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Time</label>
                            <input type="time" name="time_of_incident" class="form-input w-full text-sm" :value="r.time_of_incident||''">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Location</label>
                            <input type="text" name="location" class="form-input w-full text-sm" :value="r.location||''">
                        </div>
                        <div class="col-span-2">
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Description</label>
                            <textarea name="description" rows="3" class="form-input w-full text-sm" required x-text="r.description||''"></textarea>
                        </div>
                        <div class="col-span-2">
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Action Taken</label>
                            <textarea name="action_taken" rows="2" class="form-input w-full text-sm" x-text="r.action_taken||''"></textarea>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Witnessed By</label>
                            <input type="text" name="witnessed_by" class="form-input w-full text-sm" :value="r.witnessed_by||''">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Sanction Type</label>
                            <select name="sanction_type" x-model="sType" class="form-input w-full text-sm">
                                @foreach(['none'=>'None','verbal_warning'=>'Verbal Warning','written_warning'=>'Written Warning','detention'=>'Detention','suspension'=>'Suspension','community_service'=>'Community Service','counselling'=>'Counselling','expulsion'=>'Expulsion','deboardenisation'=>'Deboardenisation'] as $v=>$l)
                                <option value="{{ $v }}">{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div x-show="sType==='suspension'||sType==='detention'||sType==='community_service'||sType==='deboardenisation'" x-cloak>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Start Date</label>
                            <input type="date" name="sanction_start_date" class="form-input w-full text-sm" :value="r.sanction_start_date||''">
                        </div>
                        <div x-show="sType==='suspension'||sType==='detention'||sType==='community_service'||sType==='deboardenisation'" x-cloak>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">End Date</label>
                            <input type="date" name="sanction_end_date" class="form-input w-full text-sm" :value="r.sanction_end_date||''">
                        </div>
                        <div class="col-span-2">
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" name="sanction_completed" value="1"
                                       :checked="r.sanction_completed" class="rounded">
                                <span class="text-xs font-semibold text-gray-600 dark:text-gray-400">Mark sanction as completed</span>
                            </label>
                        </div>
                    </div>
                    <div class="flex gap-3 pt-2">
                        <button type="button" @click="open=false"
                                class="flex-1 py-2.5 rounded-xl text-sm font-semibold bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-colors">
                            Cancel
                        </button>
                        <button type="submit"
                                class="flex-1 py-2.5 rounded-xl text-sm font-semibold text-white"
                                style="background:linear-gradient(135deg,#3b82f6,#6366f1)">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endcan

@endsection

@push('scripts')
<script>
/* ── Bulk selection — 100% vanilla JS, no Alpine dependency ── */

function _discSyncBar() {
    const checked = [...document.querySelectorAll('#disc-results .disc-cb:checked')];
    const ids     = checked.map(cb => cb.value);
    const n       = ids.length;

    /* show/hide bar */
    const bar = document.getElementById('disc-bulk-bar');
    if (bar) bar.style.display = n > 0 ? 'flex' : 'none';

    /* update count label */
    const lbl = document.getElementById('disc-bulk-count');
    if (lbl) lbl.textContent = n + ' record' + (n !== 1 ? 's' : '') + ' selected';

    /* rebuild hidden id inputs */
    const idsDiv = document.getElementById('disc-bulk-ids');
    if (idsDiv) idsDiv.innerHTML = ids.map(id => `<input type="hidden" name="ids[]" value="${id}">`).join('');

    /* sync select-all header */
    const allCbs = document.querySelectorAll('#disc-results .disc-cb');
    const selAll = document.getElementById('disc-select-all');
    if (selAll) selAll.checked = allCbs.length > 0 && n >= allCbs.length;
}

window.discCbChange = function(cb) {
    cb.closest('.disc-row')?.classList.toggle('bg-red-50', cb.checked);
    _discSyncBar();
};

window.discToggleAll = function(checked) {
    document.querySelectorAll('#disc-results .disc-cb').forEach(cb => {
        cb.checked = checked;
        cb.closest('.disc-row')?.classList.toggle('bg-red-50', checked);
    });
    _discSyncBar();
};

window.discClearAll = function() {
    document.querySelectorAll('#disc-results .disc-cb').forEach(cb => {
        cb.checked = false;
        cb.closest('.disc-row')?.classList.remove('bg-red-50');
    });
    const sel = document.getElementById('disc-select-all');
    if (sel) sel.checked = false;
    const bar = document.getElementById('disc-bulk-bar');
    if (bar) bar.style.display = 'none';
    const idsDiv = document.getElementById('disc-bulk-ids');
    if (idsDiv) idsDiv.innerHTML = '';
};

let _discPendingForm = null;

window.bulkConfirm = function(form) {
    const action = form.querySelector('[name="action"]').value;
    if (!action) {
        const sel = form.querySelector('[name="action"]');
        sel.classList.add('ring-2','ring-red-400');
        setTimeout(() => sel.classList.remove('ring-2','ring-red-400'), 1500);
        return false;
    }
    /* status changes need no confirmation */
    if (action.startsWith('status:')) return true;

    const n      = document.querySelectorAll('#disc-results .disc-cb:checked').length;
    const modal  = document.getElementById('disc-confirm-modal');
    const title  = document.getElementById('disc-confirm-title');
    const msg    = document.getElementById('disc-confirm-msg');
    const okBtn  = document.getElementById('disc-confirm-ok');
    const icon   = document.getElementById('disc-confirm-icon');

    if (action === 'delete') {
        title.textContent = 'Delete Records';
        msg.textContent   = 'Permanently delete ' + n + ' record(s)? This cannot be undone.';
        icon.className    = 'w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0 bg-red-100 dark:bg-red-900/30';
        icon.innerHTML    = '<svg class="w-5 h-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
        okBtn.className   = 'px-4 py-2 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-xl transition-colors';
    } else if (action === 'notify') {
        title.textContent = 'Notify Parents';
        msg.textContent   = 'Send parent notification for ' + n + ' record(s)?';
        icon.className    = 'w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0 bg-amber-100 dark:bg-amber-900/30';
        icon.innerHTML    = '<svg class="w-5 h-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>';
        okBtn.className   = 'px-4 py-2 text-sm font-semibold text-white bg-amber-500 hover:bg-amber-600 rounded-xl transition-colors';
    }

    _discPendingForm = form;
    modal.style.display = 'flex';
    return false;
};

window.discSingleDelete = function(form) {
    const modal = document.getElementById('disc-confirm-modal');
    const title = document.getElementById('disc-confirm-title');
    const msg   = document.getElementById('disc-confirm-msg');
    const okBtn = document.getElementById('disc-confirm-ok');
    const icon  = document.getElementById('disc-confirm-icon');
    title.textContent = 'Delete Record';
    msg.textContent   = 'Permanently delete this record? This cannot be undone.';
    icon.className    = 'w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0 bg-red-100 dark:bg-red-900/30';
    icon.innerHTML    = '<svg class="w-5 h-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
    okBtn.className   = 'px-4 py-2 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-xl transition-colors';
    okBtn.textContent = 'Delete';
    _discPendingForm  = form;
    modal.style.display = 'flex';
    return false;
};

window.discConfirmOk = function() {
    document.getElementById('disc-confirm-modal').style.display = 'none';
    if (_discPendingForm) { _discPendingForm.submit(); _discPendingForm = null; }
};

window.discConfirmCancel = function() {
    document.getElementById('disc-confirm-modal').style.display = 'none';
    _discPendingForm = null;
};

/* ── Clear all filters ── */
window.discFilterReset = function() {
    const form = document.getElementById('disc-filter-form');
    if (!form) return;
    ['severity', 'status', 'class_id'].forEach(name => {
        const el = form.querySelector('select[name="' + name + '"]');
        if (el) el.value = '';
    });
    const qi = form.querySelector('input[name="search"]');
    if (qi) qi.value = '';
    const si = form.querySelector('input[name="student_id"]');
    if (si) si.value = '';
    window._df();
};

/* ── Live filter ── */
window._df = function() {
    const form    = document.getElementById('disc-filter-form');
    const results = document.getElementById('disc-results');
    if (!form || !results) return;

    const params = new URLSearchParams(new FormData(form));
    for (const [k, v] of [...params.entries()]) { if (!v) params.delete(k); }

    const url = window.location.pathname + (params.toString() ? '?' + params.toString() : '');

    results.style.opacity = '0.5';
    results.style.pointerEvents = 'none';

    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' } })
        .then(r => r.text())
        .then(html => {
            const doc   = new DOMParser().parseFromString(html, 'text/html');
            const fresh = doc.getElementById('disc-results');
            if (fresh) {
                results.innerHTML = fresh.innerHTML;
                if (window.Alpine) Alpine.initTree(results);
                discClearAll();
            }
            history.replaceState({}, '', url);
        })
        .finally(() => {
            results.style.opacity = '';
            results.style.pointerEvents = '';
        });
};
</script>
@endpush
