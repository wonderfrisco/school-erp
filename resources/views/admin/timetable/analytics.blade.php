@extends('layouts.app')
@section('page_title', 'Timetable Analytics')
@section('breadcrumb')
<a href="{{ route('admin.timetable.index') }}" class="hover:underline" style="color:var(--primary)">Timetable</a>
<span class="mx-2">/</span><span>Analytics</span>
@endsection

@php
    $pc = school_primary_color();
    $totalSlots = $data['totalCapacity'] ?? 0;
    $filledSlots = $data['classCoverage']->sum('filled');
    $overallPct = $totalSlots > 0 ? round($filledSlots / $totalSlots * 100) : 0;
    $totalTeachers = $data['teacherUtil']->count();
    $totalSubjects = $data['subjectDist']->count();
    $avgUtil = $totalTeachers > 0 ? round($data['teacherUtil']->avg('utilization')) : 0;
@endphp

@section('content')
<div class="space-y-5">

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Timetable Analytics</h1>
            <p class="text-xs text-gray-400 mt-0.5">Utilization, distribution and coverage insights</p>
        </div>
    </div>
    <a href="{{ route('admin.timetable.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Timetable
    </a>
</div>

{{-- Summary stats --}}
<div class="card p-0 overflow-hidden">
    <div class="p-4 flex flex-wrap items-center gap-5">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black" style="background:var(--primary-soft);color:var(--primary)">{{ $filledSlots }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $filledSlots }}<span class="text-gray-300 font-semibold">/{{ $totalSlots }}</span></p><p class="text-[9px] text-gray-400">Slots Filled</p></div>
        </div>
        <div class="hidden sm:block h-6 w-px bg-gray-200 dark:bg-gray-700"></div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black {{ $overallPct >= 80 ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20' : 'bg-amber-50 text-amber-600 dark:bg-amber-900/20' }}">{{ $overallPct }}%</span>
            <div><p class="text-xs font-bold leading-none {{ $overallPct >= 80 ? 'text-emerald-600' : 'text-amber-500' }}">{{ $overallPct }}%</p><p class="text-[9px] text-gray-400">Coverage</p></div>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-blue-50 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400">{{ $totalTeachers }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $totalTeachers }}</p><p class="text-[9px] text-gray-400">Teachers</p></div>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-violet-50 text-violet-600 dark:bg-violet-900/20 dark:text-violet-400">{{ $totalSubjects }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $totalSubjects }}</p><p class="text-[9px] text-gray-400">Subjects</p></div>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black {{ $avgUtil > 70 ? 'bg-red-50 text-red-600 dark:bg-red-900/20' : 'bg-gray-100 text-gray-500 dark:bg-gray-700' }}">{{ $avgUtil }}%</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $avgUtil }}%</p><p class="text-[9px] text-gray-400">Avg Teacher Load</p></div>
        </div>
    </div>
    <div class="px-4 pb-3">
        <div class="flex items-center gap-3">
            <span class="text-[9px] font-bold text-gray-400 uppercase tracking-wider">Overall</span>
            <div class="flex-1 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                <div class="h-full rounded-full transition-all" style="width:{{ $overallPct }}%;background:var(--primary)"></div>
            </div>
            <span class="text-[10px] font-bold" style="color:var(--primary)">{{ $overallPct }}%</span>
        </div>
    </div>
</div>

{{-- Charts row 1: Subject Distribution (doughnut) + Teacher Utilization (bar) --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

    {{-- Subject Distribution - Doughnut --}}
    <div class="card p-5">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Subject Distribution</h3>
                <p class="text-[10px] text-gray-400">Periods allocated per subject</p>
            </div>
            <span class="text-[9px] font-bold px-2 py-1 rounded-full uppercase tracking-wider" style="background:var(--primary-soft);color:var(--primary)">{{ $totalSubjects }} subjects</span>
        </div>
        @if($data['subjectDist']->isNotEmpty())
        <div class="flex items-center gap-6">
            <div class="w-44 h-44 flex-shrink-0"><canvas id="subjectChart"></canvas></div>
            <div class="flex-1 space-y-1.5 max-h-44 overflow-y-auto">
                @foreach($data['subjectDist']->take(10) as $i => $sd)
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-sm flex-shrink-0" style="background:{{ ['#3b82f6','#8b5cf6','#ec4899','#f59e0b','#10b981','#06b6d4','#ef4444','#84cc16','#6366f1','#f97316'][$i % 10] }}"></span>
                    <span class="text-[10px] text-gray-600 dark:text-gray-400 truncate flex-1">{{ $sd['subject'] }}</span>
                    <span class="text-[10px] font-bold text-gray-700 dark:text-gray-300">{{ $sd['count'] }}</span>
                </div>
                @endforeach
            </div>
        </div>
        @else
        <p class="text-sm text-gray-400 text-center py-8">No data yet</p>
        @endif
    </div>

    {{-- Teacher Utilization - Horizontal Bar --}}
    <div class="card p-5">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Teacher Utilization</h3>
                <p class="text-[10px] text-gray-400">Percentage of available periods used</p>
            </div>
            <span class="text-[9px] font-bold px-2 py-1 rounded-full bg-blue-50 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400 uppercase tracking-wider">{{ $totalTeachers }} teachers</span>
        </div>
        @if($data['teacherUtil']->isNotEmpty())
        <div style="height:{{ min($data['teacherUtil']->count() * 28 + 20, 280) }}px"><canvas id="teacherChart"></canvas></div>
        @else
        <p class="text-sm text-gray-400 text-center py-8">No data yet</p>
        @endif
    </div>
</div>

{{-- Charts row 2: Class Coverage (bar) + Peak Load (line) --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

    {{-- Class Coverage - Vertical Bar --}}
    <div class="card p-5">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Class Coverage</h3>
                <p class="text-[10px] text-gray-400">Timetable completion per class</p>
            </div>
        </div>
        @if($data['classCoverage']->isNotEmpty())
        <div style="height:260px"><canvas id="classChart"></canvas></div>
        @else
        <p class="text-sm text-gray-400 text-center py-8">No data yet</p>
        @endif
    </div>

    {{-- Room Utilization - Polar Area / List --}}
    <div class="card p-5">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Room Utilization</h3>
                <p class="text-[10px] text-gray-400">Usage across configured rooms</p>
            </div>
            @if($data['roomUtil']->isNotEmpty())
            <a href="{{ route('admin.timetable.rooms') }}" class="text-[10px] font-semibold hover:underline" style="color:var(--primary)">Manage Rooms</a>
            @endif
        </div>
        @if($data['roomUtil']->isNotEmpty())
        <div class="flex items-center gap-6">
            <div class="w-40 h-40 flex-shrink-0"><canvas id="roomChart"></canvas></div>
            <div class="flex-1 space-y-2">
                @foreach($data['roomUtil'] as $ru)
                <div class="flex items-center gap-2">
                    <div class="flex-1">
                        <div class="flex items-center justify-between mb-0.5">
                            <span class="text-[10px] font-semibold text-gray-700 dark:text-gray-300">{{ $ru['room'] }}</span>
                            <span class="text-[10px] font-bold {{ $ru['utilization'] > 80 ? 'text-red-500' : 'text-gray-500' }}">{{ $ru['utilization'] }}%</span>
                        </div>
                        <div class="h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all {{ $ru['utilization'] > 80 ? 'bg-red-500' : ($ru['utilization'] > 50 ? 'bg-amber-400' : '') }}" style="width:{{ $ru['utilization'] }}%;{{ $ru['utilization'] <= 50 ? 'background:var(--primary)' : '' }}"></div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @else
        <div class="text-center py-8">
            <p class="text-sm text-gray-400 mb-2">No rooms configured</p>
            <a href="{{ route('admin.timetable.rooms') }}" class="text-xs font-semibold hover:underline" style="color:var(--primary)">Add Rooms</a>
        </div>
        @endif
    </div>
</div>

{{-- Peak Load --}}
@if($data['peakLoad']->isNotEmpty())
<div class="card p-5">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Peak Load by Period</h3>
            <p class="text-[10px] text-gray-400">Average concurrent classes running per period</p>
        </div>
    </div>
    <div style="height:200px"><canvas id="peakChart"></canvas></div>
</div>
@endif

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const pc = '{{ $pc }}';
    const isDark = document.documentElement.classList.contains('dark');
    const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.04)';
    const textColor = isDark ? '#9ca3af' : '#6b7280';

    Chart.defaults.font.family = "'Inter', 'system-ui', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = textColor;

    // Subject Distribution - Doughnut
    @if($data['subjectDist']->isNotEmpty())
    new Chart(document.getElementById('subjectChart'), {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($data['subjectDist']->take(10)->pluck('subject')->values()) !!},
            datasets: [{
                data: {!! json_encode($data['subjectDist']->take(10)->pluck('count')->values()) !!},
                backgroundColor: ['#3b82f6','#8b5cf6','#ec4899','#f59e0b','#10b981','#06b6d4','#ef4444','#84cc16','#6366f1','#f97316'],
                borderWidth: 2,
                borderColor: isDark ? '#1f2937' : '#fff',
                hoverOffset: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            cutout: '65%',
            plugins: {
                legend: { display: false },
                tooltip: { boxPadding: 4, padding: 10, cornerRadius: 8 }
            }
        }
    });
    @endif

    // Teacher Utilization - Horizontal Bar
    @if($data['teacherUtil']->isNotEmpty())
    @php $sorted = $data['teacherUtil']->sortByDesc('utilization')->take(15)->values(); @endphp
    new Chart(document.getElementById('teacherChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($sorted->pluck('teacher')) !!},
            datasets: [{
                data: {!! json_encode($sorted->pluck('utilization')) !!},
                backgroundColor: {!! json_encode($sorted->map(fn($t) => $t['utilization'] > 80 ? '#ef4444' : ($t['utilization'] > 50 ? '#f59e0b' : $pc))->values()) !!},
                borderRadius: 4,
                borderSkipped: false,
                barThickness: 14,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { max: 100, grid: { color: gridColor }, ticks: { callback: v => v + '%' } },
                y: { grid: { display: false }, ticks: { font: { size: 10 } } }
            },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ctx.raw + '% utilization' }, boxPadding: 4, padding: 10, cornerRadius: 8 }
            }
        }
    });
    @endif

    // Class Coverage - Vertical Bar
    @if($data['classCoverage']->isNotEmpty())
    @php $cc = $data['classCoverage']->sortByDesc('percentage')->take(20)->values(); @endphp
    new Chart(document.getElementById('classChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($cc->pluck('class')) !!},
            datasets: [{
                label: 'Coverage %',
                data: {!! json_encode($cc->pluck('percentage')) !!},
                backgroundColor: {!! json_encode($cc->map(fn($c) => $c['percentage'] >= 80 ? '#10b981' : ($c['percentage'] >= 40 ? '#f59e0b' : '#ef4444'))->values()) !!},
                borderRadius: 6,
                borderSkipped: false,
                barThickness: 20,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { max: 100, grid: { color: gridColor }, ticks: { callback: v => v + '%' } },
                x: { grid: { display: false }, ticks: { font: { size: 9 }, maxRotation: 45 } }
            },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ctx.raw + '% filled' }, boxPadding: 4, padding: 10, cornerRadius: 8 }
            }
        }
    });
    @endif

    // Room Utilization - Polar Area
    @if($data['roomUtil']->isNotEmpty())
    new Chart(document.getElementById('roomChart'), {
        type: 'polarArea',
        data: {
            labels: {!! json_encode($data['roomUtil']->pluck('room')) !!},
            datasets: [{
                data: {!! json_encode($data['roomUtil']->pluck('utilization')) !!},
                backgroundColor: ['rgba(59,130,246,0.5)','rgba(139,92,246,0.5)','rgba(236,72,153,0.5)','rgba(245,158,11,0.5)','rgba(16,185,129,0.5)','rgba(6,182,212,0.5)'],
                borderWidth: 1,
                borderColor: isDark ? '#374151' : '#e5e7eb',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: { r: { ticks: { display: false }, grid: { color: gridColor } } },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ctx.label + ': ' + ctx.raw + '%' }, boxPadding: 4, padding: 10, cornerRadius: 8 }
            }
        }
    });
    @endif

    // Peak Load - Line
    @if($data['peakLoad']->isNotEmpty())
    new Chart(document.getElementById('peakChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode($data['peakLoad']->pluck('period')) !!},
            datasets: [{
                label: 'Avg Classes',
                data: {!! json_encode($data['peakLoad']->pluck('avg')) !!},
                borderColor: pc,
                backgroundColor: pc + '20',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: pc,
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, grid: { color: gridColor }, ticks: { stepSize: 1 } },
                x: { grid: { display: false } }
            },
            plugins: {
                legend: { display: false },
                tooltip: { boxPadding: 4, padding: 10, cornerRadius: 8 }
            }
        }
    });
    @endif
});
</script>
@endpush
@endsection
