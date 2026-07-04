@extends('layouts.app')
@section('page_title', 'Subject Coordinator Dashboard')
@section('content')
<div class="space-y-5">
@include('admin.dashboard._role-switcher')

<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Subject Coordinator</h1>
        <p class="text-xs text-gray-400 mt-0.5">{{ $subjects->pluck('name')->implode(', ') }} &middot; {{ $teachers->count() }} teachers &middot; {{ count($classStats) }} class entries</p>
    </div>
</div>

@php
    $avgAll = count($classStats) > 0 ? round(collect($classStats)->avg('avg'), 1) : 0;
    $avgPass = count($classStats) > 0 ? round(collect($classStats)->avg('pass_rate')) : 0;
@endphp
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5" style="background:var(--primary)"></div>
        <p class="text-2xl font-black text-gray-900 dark:text-white">{{ $subjects->count() }}</p><p class="text-[10px] text-gray-400 mt-1">Subjects</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-blue-500"></div>
        <p class="text-2xl font-black text-blue-600">{{ count($classStats) }}</p><p class="text-[10px] text-gray-400 mt-1">Classes</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-emerald-500"></div>
        <p class="text-2xl font-black {{ $avgPass >= 70 ? 'text-emerald-600' : 'text-amber-500' }}">{{ $avgPass }}%</p><p class="text-[10px] text-gray-400 mt-1">Avg Pass Rate</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-violet-500"></div>
        <p class="text-2xl font-black text-violet-600">{{ $avgAll }}</p><p class="text-[10px] text-gray-400 mt-1">Avg Score</p></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Pass Rate by Class Chart --}}
    <div class="card p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Pass Rate by Class</h3>
        @if(count($classStats) > 0)
        <div style="height:{{ min(count($classStats) * 28 + 20, 300) }}px"><canvas id="classPassChart"></canvas></div>
        @else
        <p class="text-xs text-gray-400 text-center py-8">No data yet</p>
        @endif
    </div>

    {{-- Teachers --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Teaching Staff ({{ $teachers->count() }})</h3>
        </div>
        @foreach($teachers as $t)
        @php $tStats = collect($classStats)->where('class', '!=', null)->filter(fn($cs) => true); @endphp
        <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
            <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[9px] font-bold" style="background:var(--primary-soft);color:var(--primary)">{{ strtoupper(substr($t->name, 0, 2)) }}</span>
            <p class="text-xs font-medium text-gray-700 dark:text-gray-300 flex-1">{{ $t->name }}</p>
        </div>
        @endforeach
    </div>
</div>

{{-- Detailed class stats --}}
@if(count($classStats) > 0)
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700">
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Class-by-Class Breakdown</h3>
    </div>
    <div class="hidden sm:grid grid-cols-12 gap-2 px-5 py-2 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
        <div class="col-span-3">Class</div><div class="col-span-2">Subject</div><div class="col-span-1 text-center">Avg</div><div class="col-span-1 text-center">Pass %</div><div class="col-span-1 text-center">Entries</div><div class="col-span-4">Progress</div>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50 max-h-80 overflow-y-auto">
        @foreach(collect($classStats)->sortByDesc('pass_rate') as $cs)
        <div class="grid grid-cols-12 gap-2 items-center px-5 py-2.5 text-xs">
            <div class="col-span-6 sm:col-span-3 font-semibold text-gray-900 dark:text-white">{{ $cs['class'] }}</div>
            <div class="col-span-6 sm:col-span-2 text-gray-500">{{ $cs['subject'] }}</div>
            <div class="col-span-3 sm:col-span-1 text-center font-bold text-gray-700 dark:text-gray-300">{{ $cs['avg'] }}</div>
            <div class="col-span-3 sm:col-span-1 text-center font-bold {{ $cs['pass_rate'] >= 70 ? 'text-emerald-600' : ($cs['pass_rate'] >= 50 ? 'text-amber-500' : 'text-red-500') }}">{{ $cs['pass_rate'] }}%</div>
            <div class="col-span-3 sm:col-span-1 text-center text-gray-400">{{ $cs['entries'] }}</div>
            <div class="col-span-3 sm:col-span-4">
                <div class="h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                    <div class="h-full rounded-full {{ $cs['pass_rate'] >= 70 ? 'bg-emerald-500' : ($cs['pass_rate'] >= 50 ? 'bg-amber-400' : 'bg-red-400') }}" style="width:{{ $cs['pass_rate'] }}%"></div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if(count($classStats) > 0)
    const cs = @json(collect($classStats)->sortByDesc('pass_rate')->values());
    new Chart(document.getElementById('classPassChart'), {
        type: 'bar', data: {
            labels: cs.map(c => c.class),
            datasets: [{ data: cs.map(c => c.pass_rate),
                backgroundColor: cs.map(c => c.pass_rate >= 70 ? '#10b981' : (c.pass_rate >= 50 ? '#f59e0b' : '#ef4444')),
                borderRadius: 4, barThickness: 14 }]
        }, options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            scales: { x: { max: 100, grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { callback: v => v+'%' } }, y: { grid: { display: false }, ticks: { font: { size: 10 } } } },
            plugins: { legend: { display: false } } }
    });
    @endif
});
</script>
@endpush
@endsection
