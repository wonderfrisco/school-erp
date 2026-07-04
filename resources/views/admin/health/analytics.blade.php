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

@include('admin.health._stats')

<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
    @include('admin.health._tabs')

    <div class="p-5 space-y-6">

        {{-- Key metrics row --}}
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 p-3.5 text-center">
                <p class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $referredThisMonth }}</p>
                <p class="text-[10px] text-gray-400 mt-0.5">Referrals this month</p>
            </div>
            <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 p-3.5 text-center">
                <p class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $avgStayDays ? round($avgStayDays, 1) . 'd' : '—' }}</p>
                <p class="text-[10px] text-gray-400 mt-0.5">Avg. sick bay stay</p>
            </div>
            <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 p-3.5 text-center">
                <p class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $peakDay ?? '—' }}</p>
                <p class="text-[10px] text-gray-400 mt-0.5">Peak day (30d)</p>
            </div>
            <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 p-3.5 text-center">
                <p class="text-xl font-extrabold {{ $monthComparison['change'] >= 0 ? 'text-red-500' : 'text-emerald-600' }}">
                    {{ $monthComparison['change'] >= 0 ? '+' : '' }}{{ $monthComparison['change'] }}%
                </p>
                <p class="text-[10px] text-gray-400 mt-0.5">vs last month ({{ $monthComparison['last_month'] }}→{{ $monthComparison['this_month'] }})</p>
            </div>
            <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 p-3.5 text-center">
                <p class="text-xl font-extrabold {{ $occupancy['percentage'] > 80 ? 'text-red-500' : 'text-emerald-600' }}">
                    {{ $occupancy['percentage'] }}%
                </p>
                <p class="text-[10px] text-gray-400 mt-0.5">Sick bay occupancy ({{ $occupancy['admitted'] }}/{{ $occupancy['capacity'] }})</p>
            </div>
        </div>

        {{-- Charts row: Daily trend + Visit type --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="rounded-xl border border-gray-100 dark:border-gray-700 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Daily Visits — Last 30 Days</h3>
                <canvas id="dailyChart" height="140"></canvas>
            </div>
            <div class="rounded-xl border border-gray-100 dark:border-gray-700 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Visits by Type</h3>
                @if(!empty($byType))
                <div class="flex items-center gap-6">
                    <div class="w-36 flex-shrink-0"><canvas id="typeChart" height="140" width="140"></canvas></div>
                    <div class="flex-1 space-y-1.5">
                        @php
                            $typeLabels = ['illness'=>'Illness','injury'=>'Injury','mental_health'=>'Mental Health','routine'=>'Routine','other'=>'Other'];
                            $typeColors = ['illness'=>'#3b82f6','injury'=>'#f97316','mental_health'=>'#8b5cf6','routine'=>'#10b981','other'=>'#6b7280'];
                            $typeTotal  = array_sum($byType) ?: 1;
                        @endphp
                        @foreach($typeLabels as $k => $l)
                        @php $cnt = $byType[$k] ?? 0; @endphp
                        @if($cnt > 0)
                        <div class="flex items-center gap-2 text-xs">
                            <span class="w-2 h-2 rounded-full flex-shrink-0" style="background:{{ $typeColors[$k] }}"></span>
                            <span class="text-gray-600 dark:text-gray-400">{{ $l }}</span>
                            <span class="ml-auto font-bold text-gray-900 dark:text-white">{{ $cnt }}</span>
                            <span class="text-gray-300 dark:text-gray-600 text-[10px]">{{ round($cnt/$typeTotal*100) }}%</span>
                        </div>
                        @endif
                        @endforeach
                    </div>
                </div>
                @else
                <p class="text-sm text-gray-400 text-center py-6">No visit data yet.</p>
                @endif
            </div>
        </div>

        {{-- Row: By class + Vaccination coverage --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="rounded-xl border border-gray-100 dark:border-gray-700 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Visits by Class <span class="text-xs font-normal text-gray-400">(120 days)</span></h3>
                @if($byClass->isNotEmpty())
                <canvas id="classChart" height="160"></canvas>
                @else
                <p class="text-sm text-gray-400 text-center py-6">No data yet.</p>
                @endif
            </div>
            <div class="rounded-xl border border-gray-100 dark:border-gray-700 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Vaccination Coverage</h3>
                <div class="flex items-center gap-6">
                    <div class="relative w-28 h-28 flex-shrink-0">
                        <svg class="w-28 h-28 -rotate-90" viewBox="0 0 36 36">
                            <circle cx="18" cy="18" r="15.9" fill="none" stroke="#e5e7eb" stroke-width="3"/>
                            <circle cx="18" cy="18" r="15.9" fill="none"
                                stroke="{{ $vaccCoverage['coverage'] >= 70 ? '#10b981' : ($vaccCoverage['coverage'] >= 40 ? '#f59e0b' : '#ef4444') }}"
                                stroke-width="3" stroke-dasharray="{{ $vaccCoverage['coverage'] }} {{ 100 - $vaccCoverage['coverage'] }}" stroke-linecap="round"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="text-lg font-extrabold text-gray-900 dark:text-white">{{ $vaccCoverage['coverage'] }}%</span>
                        </div>
                    </div>
                    <div class="space-y-2 text-xs">
                        <div><span class="text-gray-400">Total Students:</span> <span class="font-bold text-gray-900 dark:text-white">{{ $vaccCoverage['total'] }}</span></div>
                        <div><span class="text-gray-400">Vaccinated:</span> <span class="font-bold text-emerald-600">{{ $vaccCoverage['vaccinated'] }}</span></div>
                        <div><span class="text-gray-400">Overdue:</span> <span class="font-bold text-red-500">{{ $vaccCoverage['overdue'] }}</span></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Row: Repeat visitors + Top conditions --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="rounded-xl border border-gray-100 dark:border-gray-700 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">
                    Repeat Visitors <span class="text-xs font-normal text-gray-400">(3+ visits in 90 days)</span>
                </h3>
                @if($repeatVisitors->isNotEmpty())
                <div class="space-y-2">
                    @foreach($repeatVisitors->take(8) as $rv)
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-6 h-6 rounded-full bg-red-50 dark:bg-red-900/20 flex items-center justify-center flex-shrink-0">
                                <span class="text-[9px] font-bold text-red-600 dark:text-red-400">{{ $rv->visit_count }}</span>
                            </div>
                            <a href="{{ route('admin.health.show', $rv->student_id) }}" class="text-xs font-semibold text-gray-700 dark:text-gray-300 truncate hover:text-emerald-600">
                                {{ $rv->student?->full_name ?? 'Unknown' }}
                            </a>
                        </div>
                        <span class="text-[10px] text-gray-400 flex-shrink-0">{{ $rv->visit_count }} visits</span>
                    </div>
                    @endforeach
                </div>
                @else
                <p class="text-sm text-gray-400 text-center py-4">No repeat visitors detected.</p>
                @endif
            </div>

            <div class="rounded-xl border border-gray-100 dark:border-gray-700 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Top Diagnoses</h3>
                @if($topConditions->isNotEmpty())
                <div class="space-y-2">
                    @foreach($topConditions->take(8) as $i => $tc)
                    @php $maxCond = $topConditions->first()->total ?? 1; $pct = round($tc->total / $maxCond * 100); @endphp
                    <div class="flex items-center gap-3">
                        <span class="text-[10px] text-gray-300 dark:text-gray-600 w-4 text-right flex-shrink-0">{{ $i + 1 }}</span>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between mb-0.5">
                                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 truncate capitalize">{{ $tc->condition_name }}</span>
                                <span class="text-[10px] font-bold text-gray-500 flex-shrink-0 ml-2">{{ $tc->total }}</span>
                            </div>
                            <div class="h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                                <div class="h-full rounded-full" style="width:{{ $pct }}%;background:linear-gradient(90deg,#10b981,#059669)"></div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <p class="text-sm text-gray-400 text-center py-4">No diagnosis data recorded.</p>
                @endif
            </div>
        </div>

    </div>
</div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
const isDark = document.documentElement.classList.contains('dark');
const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';

// Daily visits chart
new Chart(document.getElementById('dailyChart'), {
    type: 'bar',
    data: {
        labels: @json(collect($daily)->pluck('date')),
        datasets: [{
            data: @json(collect($daily)->pluck('count')),
            backgroundColor: '{{ school_primary_color() }}',
            borderRadius: 4,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: gridColor }, ticks: { stepSize: 1 } },
            x: { grid: { display: false }, ticks: { font: { size: 9 }, maxRotation: 45 } }
        }
    }
});

// Visit type doughnut
@if(!empty($byType))
@php
    $allTypeLabels = ['illness'=>'Illness','injury'=>'Injury','mental_health'=>'Mental Health','routine'=>'Routine','other'=>'Other'];
    $allTypeColors = ['illness'=>'#3b82f6','injury'=>'#f97316','mental_health'=>'#8b5cf6','routine'=>'#10b981','other'=>'#6b7280'];
    $chartTypeLabels = collect($allTypeLabels)->only(array_keys($byType))->values();
    $chartTypeColors = collect($allTypeColors)->only(array_keys($byType))->values();
@endphp
new Chart(document.getElementById('typeChart'), {
    type: 'doughnut',
    data: {
        labels: {!! $chartTypeLabels->toJson() !!},
        datasets: [{
            data: @json(array_values($byType)),
            backgroundColor: {!! $chartTypeColors->toJson() !!},
            borderWidth: 2,
            borderColor: isDark ? '#1f2937' : '#fff'
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, cutout: '65%' }
});
@endif

// By class horizontal bar
@if($byClass->isNotEmpty())
new Chart(document.getElementById('classChart'), {
    type: 'bar',
    data: {
        labels: @json($byClass->pluck('class_name')),
        datasets: [{
            data: @json($byClass->pluck('total')),
            backgroundColor: '{{ school_primary_color() }}',
            borderRadius: 4,
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, grid: { color: gridColor }, ticks: { stepSize: 1 } },
            y: { grid: { display: false }, ticks: { font: { size: 10 } } }
        }
    }
});
@endif
</script>
@endpush
