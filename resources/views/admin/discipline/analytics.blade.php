@extends('layouts.app')
@section('page_title', 'Discipline Analytics')
@section('breadcrumb')
<a href="{{ route('admin.discipline.index') }}" class="hover:text-red-600 transition-colors">Discipline</a>
<span class="mx-2 text-gray-300">/</span><span>Analytics</span>
@endsection

@section('content')
@php
    $sevColors = [
        'minor'            => ['label'=>'Minor',           'color'=>'#6b7280'],
        'moderate'         => ['label'=>'Moderate',        'color'=>'#f59e0b'],
        'serious'          => ['label'=>'Serious',         'color'=>'#f97316'],
        'gross_misconduct' => ['label'=>'Gross Misconduct','color'=>'#ef4444'],
    ];
    $staColors = [
        'open'         => ['label'=>'Open',         'color'=>'#ef4444'],
        'under_review' => ['label'=>'Under Review', 'color'=>'#f59e0b'],
        'action_taken' => ['label'=>'Action Taken', 'color'=>'#3b82f6'],
        'closed'       => ['label'=>'Closed',       'color'=>'#059669'],
    ];
@endphp

<div class="space-y-5">

{{-- Header --}}
<div class="flex items-center gap-4">
    <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
         style="background:linear-gradient(135deg,#ef4444,#f97316)">
        <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
        </svg>
    </div>
    <div>
        <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Discipline Analytics</h1>
        <p class="text-sm text-gray-400 mt-0.5">Overview of incidents, patterns &amp; repeat offenders</p>
    </div>
</div>

{{-- Nav tabs --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
    <nav class="flex items-center gap-1 px-4 pt-3 pb-0 border-b border-gray-100 dark:border-gray-700">
        @php
            $tabs = [
                ['route'=>'admin.discipline.index',    'label'=>'Records',       'path'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                ['route'=>'admin.discipline.analytics','label'=>'Analytics',     'path'=>'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                ['route'=>'admin.discipline.offenses', 'label'=>'Offense Types', 'path'=>'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4'],
            ];
        @endphp
        @foreach($tabs as $tab)
        @php $active = request()->routeIs($tab['route']); @endphp
        <a href="{{ route($tab['route']) }}"
           class="flex items-center gap-1.5 px-3 py-2.5 text-sm font-semibold rounded-t-lg border-b-2 -mb-px transition-colors
                  {{ $active ? 'border-red-500 text-red-600 dark:text-red-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['path'] }}"/>
            </svg>
            {{ $tab['label'] }}
        </a>
        @endforeach
    </nav>

    {{-- Top stat strip inside tab card --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-0 divide-x divide-gray-100 dark:divide-gray-700">
        @php
            $topStats = [
                ['label'=>'Total Records',  'value'=>$total,        'color'=>'#6366f1'],
                ['label'=>'Open Cases',     'value'=>$openCount,    'color'=>'#ef4444'],
                ['label'=>'Closed',         'value'=>$closedCount,  'color'=>'#059669'],
                ['label'=>'Gross Conduct',  'value'=>$grossCount,   'color'=>'#dc2626'],
            ];
        @endphp
        @foreach($topStats as $s)
        <div class="px-5 py-4 text-center">
            <p class="text-2xl font-extrabold" style="color:{{ $s['color'] }}">{{ $s['value'] }}</p>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-0.5">{{ $s['label'] }}</p>
        </div>
        @endforeach
    </div>
</div>

{{-- Main analytics grid --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

    {{-- Incidents by Severity --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300">Incidents by Severity</h3>
        </div>
        <div class="p-5 space-y-3">
            @foreach($sevColors as $key => $cfg)
            @php $cnt = $bySeverity->get($key, 0); $pct = $total > 0 ? round(($cnt/$total)*100) : 0; @endphp
            <div>
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-semibold text-gray-600 dark:text-gray-400">{{ $cfg['label'] }}</span>
                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300">{{ $cnt }} <span class="font-normal text-gray-400">({{ $pct }}%)</span></span>
                </div>
                <div class="h-2 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-500"
                         style="width:{{ $pct }}%;background:{{ $cfg['color'] }}"></div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Incidents by Status --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300">Incidents by Status</h3>
        </div>
        <div class="p-5 space-y-3">
            @foreach($staColors as $key => $cfg)
            @php $cnt = $byStatus->get($key, 0); $pct = $total > 0 ? round(($cnt/$total)*100) : 0; @endphp
            <div>
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-semibold text-gray-600 dark:text-gray-400">{{ $cfg['label'] }}</span>
                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300">{{ $cnt }} <span class="font-normal text-gray-400">({{ $pct }}%)</span></span>
                </div>
                <div class="h-2 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-500"
                         style="width:{{ $pct }}%;background:{{ $cfg['color'] }}"></div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Incidents by Class --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300">Top Classes by Incidents</h3>
        </div>
        @if($byClass->isEmpty())
        <p class="px-5 py-8 text-center text-sm text-gray-400">No data available</p>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                        <th class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest px-5 py-2.5">Class</th>
                        <th class="text-right text-[10px] font-bold text-gray-400 uppercase tracking-widest px-5 py-2.5">Incidents</th>
                        <th class="px-5 py-2.5 w-1/2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700/50">
                    @php $maxClass = $byClass->max('count') ?: 1; @endphp
                    @foreach($byClass as $row)
                    <tr>
                        <td class="px-5 py-2.5 text-xs font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ $row->class_name }}</td>
                        <td class="px-5 py-2.5 text-xs font-bold text-gray-900 dark:text-white text-right">{{ $row->count }}</td>
                        <td class="px-5 py-2.5">
                            <div class="h-1.5 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                                <div class="h-full rounded-full" style="width:{{ round(($row->count/$maxClass)*100) }}%;background:#ef4444"></div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    {{-- Incidents by Offense Type --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300">Top Offense Types</h3>
        </div>
        @if($byOffense->isEmpty())
        <p class="px-5 py-8 text-center text-sm text-gray-400">No data available</p>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                        <th class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest px-5 py-2.5">Offense</th>
                        <th class="text-right text-[10px] font-bold text-gray-400 uppercase tracking-widest px-5 py-2.5">Count</th>
                        <th class="px-5 py-2.5 w-1/2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700/50">
                    @php $maxOff = $byOffense->max('count') ?: 1; @endphp
                    @foreach($byOffense as $row)
                    <tr>
                        <td class="px-5 py-2.5 text-xs font-medium text-gray-700 dark:text-gray-300">{{ $row->offense_name }}</td>
                        <td class="px-5 py-2.5 text-xs font-bold text-gray-900 dark:text-white text-right">{{ $row->count }}</td>
                        <td class="px-5 py-2.5">
                            <div class="h-1.5 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                                <div class="h-full rounded-full" style="width:{{ round(($row->count/$maxOff)*100) }}%;background:#f97316"></div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

</div>

{{-- Repeat Offenders + Monthly Trend --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

    {{-- Repeat Offenders --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300">Repeat Offenders</h3>
            <span class="text-[10px] font-bold text-red-500 bg-red-50 dark:bg-red-900/20 px-2 py-0.5 rounded-full">3+ incidents</span>
        </div>
        @if($repeatOffenders->isEmpty())
        <div class="px-5 py-10 text-center">
            <svg class="w-8 h-8 mx-auto mb-2 text-emerald-400 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm text-gray-400">No repeat offenders</p>
        </div>
        @else
        <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
            @foreach($repeatOffenders as $ro)
            <div class="flex items-center gap-3 px-5 py-3">
                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-extrabold flex-shrink-0 text-white"
                     style="background:linear-gradient(135deg,#dc2626,#7f1d1d)">
                    {{ mb_strtoupper(mb_substr($ro->student?->full_name ?? '?', 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <a href="{{ route('admin.discipline.student', $ro->student) }}"
                       class="text-sm font-semibold text-gray-900 dark:text-white hover:text-red-600 transition-colors truncate block">
                        {{ $ro->student?->full_name }}
                    </a>
                    <p class="text-[11px] text-gray-400">{{ $ro->student?->class?->name ?? '' }}</p>
                </div>
                <span class="text-sm font-extrabold text-red-600 flex-shrink-0">{{ $ro->incident_count }}</span>
            </div>
            @endforeach
        </div>
        @endif
    </div>

    {{-- Monthly Trend --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300">Monthly Trend (12 months)</h3>
        </div>
        @if($monthlyTrend->isEmpty())
        <p class="px-5 py-10 text-center text-sm text-gray-400">No trend data available</p>
        @else
        @php $maxMonth = $monthlyTrend->max('count') ?: 1; @endphp
        <div class="p-5 space-y-2">
            @foreach($monthlyTrend as $m)
            @php
                $label = \Carbon\Carbon::createFromFormat('Y-m', $m->month)->format('M Y');
                $pct   = round(($m->count / $maxMonth) * 100);
            @endphp
            <div class="flex items-center gap-3">
                <span class="text-[11px] font-semibold text-gray-500 w-16 flex-shrink-0">{{ $label }}</span>
                <div class="flex-1 h-2 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-500"
                         style="width:{{ $pct }}%;background:{{ $pct > 70 ? '#ef4444' : ($pct > 40 ? '#f97316' : '#6366f1') }}"></div>
                </div>
                <span class="text-xs font-bold text-gray-700 dark:text-gray-300 w-6 text-right flex-shrink-0">{{ $m->count }}</span>
            </div>
            @endforeach
        </div>
        @endif
    </div>

</div>

</div>
@endsection
