@extends('layouts.app')
@section('page_title', 'Health Analytics')
@section('breadcrumb')<a href="{{ route('admin.health.index') }}" class="hover:text-emerald-600">Health</a><span class="mx-2">/</span><span>Analytics</span>@endsection

@section('content')
<div class="space-y-5">

{{-- Header --}}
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

{{-- Stats --}}
@php
    $statCards = [
        ['label'=>'Visits Today',  'value'=>$stats['today'],    'color'=>'#3b82f6','bg'=>'#eff6ff','sub'=>'clinic visits recorded today',   'path'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        ['label'=>'In Sick Bay',   'value'=>$stats['admitted'], 'color'=>'#f97316','bg'=>'#fff7ed','sub'=>'students currently admitted',     'path'=>'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
        ['label'=>'This Month',    'value'=>$stats['month'],   'color'=>'#10b981','bg'=>'#ecfdf5','sub'=>'total visits this month',         'path'=>'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['label'=>'Referred',      'value'=>$stats['referred'],'color'=>'#ef4444','bg'=>'#fef2f2','sub'=>'hospital referrals this month',   'path'=>'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
    ];
@endphp
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    @foreach($statCards as $sc)
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-4 flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:{{ $sc['bg'] }}">
            <svg class="w-5 h-5" style="color:{{ $sc['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $sc['path'] }}"/></svg>
        </div>
        <div class="min-w-0">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white leading-none">{{ $sc['value'] }}</p>
            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mt-0.5">{{ $sc['label'] }}</p>
            <p class="text-[10px] text-gray-400 mt-0.5 truncate">{{ $sc['sub'] }}</p>
        </div>
    </div>
    @endforeach
</div>

{{-- Tabs --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
    <nav class="flex items-center gap-1 px-4 pt-3 pb-0 border-b border-gray-100 dark:border-gray-700">
        @php
            $tabs = [
                ['route'=>'admin.health.index',    'label'=>'Overview', 'path'=>'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                ['route'=>'admin.health.sick-bay', 'label'=>'Sick Bay', 'path'=>'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z', 'badge'=>$stats['admitted']],
                ['route'=>'admin.health.analytics','label'=>'Analytics','path'=>'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
            ];
        @endphp
        @foreach($tabs as $tab)
        @php $active = request()->routeIs($tab['route']); @endphp
        <a href="{{ route($tab['route']) }}"
           class="flex items-center gap-1.5 px-3 py-2.5 text-sm font-semibold rounded-t-lg border-b-2 -mb-px transition-colors
                  {{ $active ? 'border-emerald-500 text-emerald-600 dark:text-emerald-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['path'] }}"/></svg>
            {{ $tab['label'] }}
            @if(!empty($tab['badge']) && $tab['badge'] > 0)
            <span class="ml-1 min-w-[18px] h-[18px] rounded-full bg-orange-500 text-white text-[10px] font-bold flex items-center justify-center px-1">{{ $tab['badge'] }}</span>
            @endif
        </a>
        @endforeach
    </nav>

    <div class="p-5 space-y-6">

        {{-- Key metrics row --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 p-4 text-center">
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $referredThisMonth }}</p>
                <p class="text-xs text-gray-400 mt-1">Referrals this month</p>
            </div>
            <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 p-4 text-center">
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $avgStayDays ? round($avgStayDays, 1) : '—' }}</p>
                <p class="text-xs text-gray-400 mt-1">Avg. sick bay stay (days)</p>
            </div>
            <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 p-4 text-center">
                @php $peakDay = collect($daily)->sortByDesc('count')->first(); @endphp
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $peakDay['count'] ?? 0 }}</p>
                <p class="text-xs text-gray-400 mt-1">Peak day (30 days)</p>
            </div>
            <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 p-4 text-center">
                @php $totalMonth = array_sum(array_column(array_slice($daily, -30), 'count')); @endphp
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $totalMonth }}</p>
                <p class="text-xs text-gray-400 mt-1">Total visits (30 days)</p>
            </div>
        </div>

        {{-- Daily visits bar chart --}}
        <div class="rounded-xl border border-gray-100 dark:border-gray-700 p-5">
            <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 mb-4">Daily Clinic Visits — Last 30 Days</h3>
            <div class="flex items-end gap-0.5 h-28">
                @foreach($daily as $day)
                @php $pct = $dailyMax > 0 ? ($day['count'] / $dailyMax * 100) : 0; @endphp
                <div class="flex-1 flex flex-col items-center gap-1 group relative"
                     title="{{ $day['label'] }}: {{ $day['count'] }} visit{{ $day['count'] != 1 ? 's' : '' }}">
                    <div class="w-full rounded-t transition-all"
                         style="height:{{ max($pct, 2) }}%; background:{{ $day['count'] > 0 ? '#10b981' : '#e5e7eb' }}; min-height:3px"></div>
                    <span class="absolute -top-6 left-1/2 -translate-x-1/2 text-[10px] bg-gray-900 text-white px-1.5 py-0.5 rounded hidden group-hover:block whitespace-nowrap z-10">{{ $day['count'] }}</span>
                </div>
                @endforeach
            </div>
            <div class="flex justify-between mt-2 text-[10px] text-gray-400">
                <span>{{ $daily[0]['label'] ?? '' }}</span>
                <span>{{ $daily[14]['label'] ?? '' }}</span>
                <span>{{ end($daily)['label'] ?? '' }}</span>
            </div>
        </div>

        {{-- Visit type + class breakdown --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

            {{-- By type --}}
            <div class="rounded-xl border border-gray-100 dark:border-gray-700 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 mb-4">Visits by Type</h3>
                @php
                    $typeLabels  = ['illness'=>'Illness','injury'=>'Injury','mental_health'=>'Mental Health','routine'=>'Routine','other'=>'Other'];
                    $typeColors  = ['illness'=>'#3b82f6','injury'=>'#f97316','mental_health'=>'#8b5cf6','routine'=>'#10b981','other'=>'#6b7280'];
                    $typeTotal   = array_sum($byType) ?: 1;
                @endphp
                @if(empty($byType))
                <p class="text-sm text-gray-400 text-center py-4">No visit data yet.</p>
                @else
                <div class="space-y-3">
                    @foreach($typeLabels as $k => $l)
                    @php $cnt = $byType[$k] ?? 0; $pct = round($cnt / $typeTotal * 100); @endphp
                    <div class="flex items-center gap-3">
                        <div class="w-24 text-xs text-gray-500 text-right flex-shrink-0">{{ $l }}</div>
                        <div class="flex-1 bg-gray-100 dark:bg-gray-700 rounded-full h-5 overflow-hidden">
                            <div class="h-full rounded-full flex items-center pl-2 text-white text-[10px] font-bold transition-all"
                                 style="width:{{ max($pct, 4) }}%; background:{{ $typeColors[$k] }}">
                                @if($pct >= 12){{ $cnt }}@endif
                            </div>
                        </div>
                        <div class="w-12 text-xs text-gray-500 flex-shrink-0">{{ $cnt }} <span class="text-gray-300">({{ $pct }}%)</span></div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            {{-- By class --}}
            <div class="rounded-xl border border-gray-100 dark:border-gray-700 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 mb-1">Visits by Class <span class="text-xs font-normal text-gray-400">(last 120 days)</span></h3>
                @if($byClass->isEmpty())
                <p class="text-sm text-gray-400 text-center py-4">No visit data yet.</p>
                @else
                <div class="space-y-3 mt-3">
                    @foreach($byClass as $row)
                    @php $pct = round($row->total / $byClassMax * 100); @endphp
                    <div class="flex items-center gap-3">
                        <div class="w-24 text-xs text-gray-500 text-right flex-shrink-0 truncate" title="{{ $row->class_name }}">{{ $row->class_name }}</div>
                        <div class="flex-1 bg-gray-100 dark:bg-gray-700 rounded-full h-5 overflow-hidden">
                            <div class="h-full rounded-full flex items-center pl-2 text-white text-[10px] font-bold"
                                 style="width:{{ max($pct, 4) }}%; background:linear-gradient(90deg,#10b981,#059669)">
                                @if($pct >= 12){{ $row->total }}@endif
                            </div>
                        </div>
                        <div class="w-10 text-xs text-gray-500 flex-shrink-0">{{ $row->total }}</div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

    </div>
</div>

</div>
@endsection
