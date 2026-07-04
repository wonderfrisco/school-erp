@extends('layouts.app')
@section('page_title', 'HOD Dashboard')
@section('content')
<div class="space-y-5">
@include('admin.dashboard._role-switcher')

@if(!($dept ?? null))
<div class="card p-10 text-center"><p class="text-sm text-gray-400">No department assigned.</p></div>
@else
<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $dept->name }} Department</h1>
        <p class="text-xs text-gray-400 mt-0.5">HOD Dashboard &middot; {{ $deptTeachers->count() }} teachers &middot; {{ count($subjectIds) }} subjects</p>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5" style="background:var(--primary)"></div>
        <p class="text-2xl font-black text-gray-900 dark:text-white">{{ $deptTeachers->count() }}</p><p class="text-[10px] text-gray-400 mt-1">Teachers</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-violet-500"></div>
        <p class="text-2xl font-black text-violet-600">{{ count($subjectIds) }}</p><p class="text-[10px] text-gray-400 mt-1">Subjects</p></div>
    @php $avgPass = count($subjectStats) > 0 ? round(collect($subjectStats)->avg('pass_rate')) : 0; @endphp
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-emerald-500"></div>
        <p class="text-2xl font-black {{ $avgPass >= 70 ? 'text-emerald-600' : ($avgPass >= 50 ? 'text-amber-500' : 'text-red-500') }}">{{ $avgPass }}%</p><p class="text-[10px] text-gray-400 mt-1">Avg Pass Rate</p></div>
    @php $avgScore = count($subjectStats) > 0 ? round(collect($subjectStats)->avg('avg'), 1) : 0; @endphp
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-blue-500"></div>
        <p class="text-2xl font-black text-blue-600">{{ $avgScore }}</p><p class="text-[10px] text-gray-400 mt-1">Dept Average</p></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Subject Pass Rates --}}
    <div class="card p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Subject Performance</h3>
        @if(count($subjectStats) > 0)
        <div style="height:{{ min(count($subjectStats) * 32 + 20, 280) }}px"><canvas id="subjChart"></canvas></div>
        @else
        <p class="text-xs text-gray-400 text-center py-8">No grade data yet</p>
        @endif
    </div>

    {{-- Teacher Workload --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Teacher Workload</h3>
        </div>
        <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
            @foreach($teacherWorkloads as $tw)
            <div class="px-5 py-2.5 flex items-center gap-3">
                <div class="flex-1 min-w-0"><p class="text-xs font-medium text-gray-700 dark:text-gray-300 truncate">{{ $tw['name'] }}</p></div>
                <div class="w-20 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                    <div class="h-full rounded-full {{ $tw['pct'] > 90 ? 'bg-red-500' : ($tw['pct'] > 70 ? 'bg-amber-400' : '') }}" style="width:{{ min($tw['pct'], 100) }}%;{{ $tw['pct'] <= 70 ? 'background:var(--primary)' : '' }}"></div>
                </div>
                <span class="text-[10px] font-bold w-14 text-right {{ $tw['pct'] > 90 ? 'text-red-500' : 'text-gray-500' }}">{{ $tw['periods'] }}/{{ $tw['max'] }}</span>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if(count($subjectStats ?? []) > 0)
    const stats = @json($subjectStats);
    const pc = '{{ school_primary_color() }}';
    new Chart(document.getElementById('subjChart'), {
        type: 'bar', data: {
            labels: stats.map(s => s.name),
            datasets: [{ label: 'Pass Rate %', data: stats.map(s => s.pass_rate),
                backgroundColor: stats.map(s => s.pass_rate >= 70 ? '#10b981' : (s.pass_rate >= 50 ? '#f59e0b' : '#ef4444')),
                borderRadius: 4, barThickness: 16 }]
        }, options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            scales: { x: { max: 100, grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { callback: v => v+'%' } }, y: { grid: { display: false }, ticks: { font: { size: 10 } } } },
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ctx.raw + '% pass rate' } } }
        }
    });
    @endif
});
</script>
@endpush
@endsection
