@extends('layouts.app')
@section('page_title', 'Attendance Alerts')

@section('breadcrumb')
    <a href="{{ route('admin.attendance.index') }}" class="hover:text-primary-600">Attendance</a>
    <span class="mx-2">/</span>
    <span>Alerts</span>
@endsection

@section('content')
@php
    $typeParam   = request('type', '');
    $statusParam = request('status', '');
@endphp

<div class="space-y-6" x-data="{
    yearId: '{{ $yearId }}',
    termId: '{{ $termId }}',
    allTerms: {{ $termsJson }},
    get filteredTerms() {
        if (!this.yearId) return this.allTerms;
        return this.allTerms.filter(t => String(t.year_id) === String(this.yearId));
    },
    onYearChange() {
        const match = this.filteredTerms.find(t => t.active) ?? this.filteredTerms[0];
        this.termId = match ? String(match.id) : '';
        this.$nextTick(() => this.$refs.filterForm.submit());
    }
}">

{{-- ── Page header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#ef4444,#f97316)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Attendance Alerts</h1>
            <p class="text-sm text-gray-400 mt-0.5">
                Students flagged for low attendance or consecutive absences
                @if($term) &mdash; <span class="font-medium text-gray-600 dark:text-gray-300">{{ $term->name }}, {{ $term->academicYear?->name }}</span>@endif
            </p>
        </div>
    </div>

    <div class="flex items-center gap-2 flex-wrap">
        <a href="{{ route('admin.attendance.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                  bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                  text-gray-500 dark:text-gray-400 hover:border-gray-300 transition-colors shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Attendance
        </a>
        @if($summary['open'] > 0)
        <form method="POST" action="{{ route('admin.attendance.alerts.acknowledge-all') }}" x-ref="ackAllForm">
            @csrf
            @if($termId)<input type="hidden" name="term_id" value="{{ $termId }}">@endif
            <button type="submit"
                    onclick="return confirm('Acknowledge all {{ $summary['open'] }} open alerts?')"
                    class="inline-flex items-center gap-1.5 text-xs font-bold px-3.5 py-2 rounded-xl
                           bg-emerald-600 text-white hover:bg-emerald-700 transition-colors shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                Acknowledge All ({{ $summary['open'] }})
            </button>
        </form>
        @endif
    </div>
</div>

{{-- ── Filters ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#ef4444,#f97316)"></div>
    <form method="GET" x-ref="filterForm" class="p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            {{-- Academic Year --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Academic Year</label>
                <select name="year_id" class="form-input w-full text-sm"
                        x-model="yearId" @change="onYearChange()">
                    <option value="">All Years</option>
                    @foreach($academicYears as $y)
                    <option value="{{ $y->id }}" {{ $yearId == $y->id ? 'selected' : '' }}>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Term (filtered by year) --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Term</label>
                <select name="term_id" class="form-input w-full text-sm"
                        x-model="termId" @change="$refs.filterForm.submit()">
                    <option value="">All Terms</option>
                    <template x-for="t in filteredTerms" :key="t.id">
                        <option :value="t.id" x-text="t.name" :selected="String(t.id) === String(termId)"></option>
                    </template>
                </select>
            </div>

            {{-- Type --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Alert Type</label>
                <select name="type" class="form-input w-full text-sm" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <option value="low_attendance"      {{ $typeParam === 'low_attendance'      ? 'selected' : '' }}>Low Attendance</option>
                    <option value="consecutive_absence" {{ $typeParam === 'consecutive_absence' ? 'selected' : '' }}>Consecutive Absence</option>
                </select>
            </div>

            {{-- Status --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Status</label>
                <select name="status" class="form-input w-full text-sm" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="open"   {{ $statusParam === 'open'   ? 'selected' : '' }}>Open</option>
                    <option value="closed" {{ $statusParam === 'closed' ? 'selected' : '' }}>Acknowledged</option>
                </select>
            </div>

            {{-- Clear --}}
            <div class="flex items-end">
                <a href="{{ route('admin.attendance.alerts.index') }}"
                   class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold
                          bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300
                          hover:bg-gray-200 dark:hover:bg-white/15 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Clear Filters
                </a>
            </div>
        </div>
    </form>
</div>

{{-- ── Summary stat cards ── --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @php
        $statCards = [
            ['label'=>'Open Alerts',         'value'=>$summary['open'],  'color'=>'#ef4444', 'bg'=>'rgba(239,68,68,.1)',   'status'=>'open',
             'icon'=>'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
            ['label'=>'Low Attendance',      'value'=>$summary['low'],   'color'=>'#f59e0b', 'bg'=>'rgba(245,158,11,.1)', 'type'=>'low_attendance',
             'icon'=>'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
            ['label'=>'Consecutive Absence', 'value'=>$summary['consec'],'color'=>'#f97316', 'bg'=>'rgba(249,115,22,.1)', 'type'=>'consecutive_absence',
             'icon'=>'M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z'],
            ['label'=>'Acknowledged',        'value'=>$summary['acked'], 'color'=>'#10b981', 'bg'=>'rgba(16,185,129,.1)', 'status'=>'closed',
             'icon'=>'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
        ];
    @endphp
    @foreach($statCards as $card)
    @php
        $href = route('admin.attendance.alerts.index', array_filter([
            'term_id' => $termId,
            'year_id' => $yearId,
            'type'    => $card['type'] ?? null,
            'status'  => $card['status'] ?? null,
        ]));
        $isActive = (isset($card['type']) && $typeParam === $card['type'])
                 || (isset($card['status']) && $statusParam === $card['status']);
    @endphp
    <a href="{{ $href }}"
       class="group bg-white dark:bg-gray-800 rounded-2xl border shadow-sm p-4 flex items-center gap-3 transition-all hover:shadow-md hover:-translate-y-0.5
              {{ $isActive ? 'ring-2' : 'border-gray-200 dark:border-gray-700' }}"
       style="{{ $isActive ? "ring-color:{$card['color']};border-color:{$card['color']}" : '' }}">
        <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0 transition-transform group-hover:scale-110"
             style="background:{{ $card['bg'] }}">
            <svg class="w-5 h-5" style="color:{{ $card['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/>
            </svg>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight" style="{{ $card['value'] > 0 ? "color:{$card['color']}" : '' }}">
                {{ $card['value'] }}
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $card['label'] }}</p>
        </div>
    </a>
    @endforeach
</div>

{{-- ── Alerts table ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#ef4444,#f97316)"></div>

    <div class="px-5 py-4 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <h2 class="text-sm font-bold text-gray-800 dark:text-white">Alert Records</h2>
            <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 dark:bg-white/10 text-gray-500 dark:text-gray-400 font-medium">
                {{ $alerts->total() }} total
            </span>
        </div>
        @if($typeParam || $statusParam)
        <a href="{{ route('admin.attendance.alerts.index', array_filter(['term_id'=>$termId,'year_id'=>$yearId])) }}"
           class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 flex items-center gap-1 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            Clear type/status filter
        </a>
        @endif
    </div>

    @forelse($alerts as $alert)
    @php
        $isOpen  = is_null($alert->acknowledged_at);
        $isConsec = $alert->type === 'consecutive_absence';
        $pct     = $alert->total_days > 0 ? round($alert->present_days / $alert->total_days * 100) : 0;
        $pctColor = $pct >= 75 ? '#10b981' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
        $escalClass = match($alert->escalation_level ?? 0) {
            1 => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
            2 => 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400',
            3 => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
            default => '',
        };
        $typeColor = $isConsec ? ['bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400','#f97316'] : ['bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400','#f59e0b'];
    @endphp
    <div class="px-5 py-4 border-b border-gray-50 dark:border-white/[0.04] last:border-0
                {{ $isOpen ? '' : 'opacity-60' }} hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors">
        <div class="flex flex-wrap items-center gap-4">

            {{-- Student avatar + info --}}
            <div class="flex items-center gap-3 flex-1 min-w-48">
                <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold text-white flex-shrink-0"
                     style="background:{{ $pctColor }}">
                    {{ strtoupper(substr($alert->student?->full_name ?? '?', 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <div class="font-semibold text-sm text-gray-900 dark:text-white truncate">
                        {{ $alert->student?->full_name ?? '—' }}
                    </div>
                    <div class="text-xs text-gray-400 mt-0.5 flex items-center gap-2">
                        <span>{{ $alert->student?->index_number ?? '' }}</span>
                        @if($alert->student?->class)
                        <span class="w-1 h-1 rounded-full bg-gray-300 dark:bg-gray-600 flex-shrink-0"></span>
                        <a href="{{ route('admin.attendance.class', $alert->student->class_id) }}?term_id={{ $alert->term_id }}"
                           class="hover:text-blue-500 transition-colors">
                            {{ $alert->student->class->name }}
                        </a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Type badge --}}
            <div class="flex-shrink-0">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold {{ $typeColor[0] }}">
                    @if($isConsec)
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    {{ $alert->current_value }}d Consecutive
                    @else
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M3 3a1 1 0 000 2v8a2 2 0 002 2h2.586l-1.293 1.293a1 1 0 101.414 1.414L10 15.414l2.293 2.293a1 1 0 001.414-1.414L12.414 15H15a2 2 0 002-2V5a1 1 0 100-2H3zm11 4a1 1 0 10-2 0v4a1 1 0 102 0V7zm-3 1a1 1 0 10-2 0v3a1 1 0 102 0V8zM8 9a1 1 0 00-2 0v2a1 1 0 102 0V9z" clip-rule="evenodd"/>
                    </svg>
                    Low Attendance
                    @endif
                </span>
            </div>

            {{-- Attendance bar --}}
            <div class="flex-shrink-0 w-36">
                <div class="flex items-center justify-between mb-1 text-[10px]">
                    <span class="text-gray-400">{{ $alert->present_days }}/{{ $alert->total_days }} days</span>
                    <span class="font-bold" style="color:{{ $pctColor }}">{{ $pct }}%</span>
                </div>
                <div class="h-1.5 rounded-full overflow-hidden" style="background:#e5e7eb">
                    <div class="h-full rounded-full transition-all" style="width:{{ min(100,$pct) }}%;background:{{ $pctColor }}"></div>
                </div>
            </div>

            {{-- Term --}}
            <div class="flex-shrink-0 text-xs text-gray-500 dark:text-gray-400 hidden md:block">
                {{ $alert->term?->name }}
            </div>

            {{-- Escalation --}}
            <div class="flex-shrink-0">
                @if(($alert->escalation_level ?? 0) > 0)
                <span class="px-2 py-0.5 text-xs font-bold rounded-full {{ $escalClass }}">
                    L{{ $alert->escalation_level }} {{ $alert->escalation_label ?? '' }}
                </span>
                @else
                <span class="text-xs text-gray-300 dark:text-gray-600">—</span>
                @endif
            </div>

            {{-- Status + Actions --}}
            <div class="flex items-center gap-2 flex-shrink-0">
                @if($isOpen)
                <span class="inline-flex items-center gap-1 text-xs font-semibold text-red-600 dark:text-red-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
                    Open
                </span>
                <form method="POST" action="{{ route('admin.attendance.alerts.acknowledge', $alert) }}" class="inline">
                    @csrf @method('PATCH')
                    <button type="submit"
                            class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-emerald-200 dark:border-emerald-800
                                   text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 transition-colors">
                        <svg class="w-3.5 h-3.5 inline -mt-0.5 mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Acknowledge
                    </button>
                </form>
                @else
                <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Done
                </span>
                @endif
                <a href="{{ route('admin.attendance.class', $alert->student?->class_id ?? 0) }}?term_id={{ $alert->term_id }}"
                   class="text-xs px-2.5 py-1.5 rounded-lg bg-gray-100 dark:bg-white/10 text-gray-500 dark:text-gray-400
                          hover:bg-gray-200 dark:hover:bg-white/15 transition-colors font-medium">
                    View Class
                </a>
            </div>
        </div>

        {{-- Acknowledged info (collapsed row) --}}
        @if(! $isOpen && $alert->acknowledged_at)
        <div class="mt-2 ml-13 text-[10px] text-gray-400 flex items-center gap-1.5 pl-13" style="padding-left:52px">
            <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            Acknowledged {{ $alert->acknowledged_at->diffForHumans() }}
        </div>
        @endif
    </div>
    @empty
    <div class="flex flex-col items-center justify-center py-16">
        <div class="w-16 h-16 rounded-2xl flex items-center justify-center mb-4"
             style="background:rgba(239,68,68,.08)">
            <svg class="w-8 h-8" style="color:#ef4444" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <p class="text-sm font-semibold text-gray-600 dark:text-gray-400">
            @if($termId) No alerts for this term @else Select a term to view alerts @endif
        </p>
        <p class="text-xs text-gray-400 mt-1">
            @if($termId) All students are within attendance thresholds @else Use the filters above to select a year and term @endif
        </p>
    </div>
    @endforelse
</div>

{{-- Pagination --}}
{{ $alerts->links() }}

</div>
@endsection
