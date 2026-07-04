@extends('layouts.app')
@section('page_title', 'Teacher Dashboard')
@section('content')
<div class="space-y-5">
@include('admin.dashboard._role-switcher')

<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">My Teaching Dashboard</h1>
        <p class="text-xs text-gray-400 mt-0.5">{{ now()->format('l, d F Y') }}</p>
    </div>
</div>

{{-- KPIs --}}
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
    <div class="card p-3.5 text-center relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5" style="background:var(--primary)"></div>
        <p class="text-xl font-black text-gray-900 dark:text-white">{{ $workload['total_periods'] }}</p><p class="text-[10px] text-gray-400">Periods/Week</p></div>
    <div class="card p-3.5 text-center relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-emerald-500"></div>
        <p class="text-xl font-black text-emerald-600">{{ $workload['free_periods'] }}</p><p class="text-[10px] text-gray-400">Free Periods</p></div>
    <div class="card p-3.5 text-center relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-blue-500"></div>
        <p class="text-xl font-black text-blue-600">{{ $workload['utilization'] }}%</p><p class="text-[10px] text-gray-400">Utilization</p></div>
    <div class="card p-3.5 text-center relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-violet-500"></div>
        <p class="text-xl font-black text-violet-600">{{ $workload['classes_count'] }}</p><p class="text-[10px] text-gray-400">Classes</p></div>
    <div class="card p-3.5 text-center relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-amber-500"></div>
        <p class="text-xl font-black text-amber-500">{{ $workload['subjects_count'] }}</p><p class="text-[10px] text-gray-400">Subjects</p></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Today --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 dark:border-gray-700" style="background:color-mix(in srgb, var(--primary) 5%, white)">
            <h3 class="text-xs font-bold uppercase tracking-wider" style="color:var(--primary)">Today's Schedule</h3>
        </div>
        @forelse($todaySlots as $s)
        <div class="px-5 py-3 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
            <span class="w-9 h-9 rounded-xl flex items-center justify-center text-[10px] font-bold" style="background:var(--primary-soft);color:var(--primary)">{{ substr($s->period?->start_time, 0, 5) }}</span>
            <div class="flex-1">
                <p class="text-xs font-semibold text-gray-900 dark:text-white">{{ $s->class_?->name }} — {{ $s->subject?->name }}</p>
                <p class="text-[9px] text-gray-400">{{ $s->period?->name }} &middot; {{ $s->period?->timeRange() }}</p>
            </div>
        </div>
        @empty
        <div class="py-8 text-center text-xs text-gray-400">No classes scheduled for today</div>
        @endforelse
    </div>

    {{-- Grade Entry --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Grade Entry Progress</h3>
        </div>
        @forelse($gradeStatus as $g)
        <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
            <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $g['class'] }}</p>
                <p class="text-[9px] text-gray-400">{{ $g['subject'] }}</p>
            </div>
            <div class="w-16 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden"><div class="h-full rounded-full {{ $g['pct'] >= 100 ? 'bg-emerald-500' : 'bg-amber-400' }}" style="width:{{ $g['pct'] }}%"></div></div>
            <span class="text-[10px] font-bold w-12 text-right {{ $g['pct'] >= 100 ? 'text-emerald-600' : 'text-amber-500' }}">{{ $g['entered'] }}/{{ $g['total'] }}</span>
        </div>
        @empty
        <div class="py-6 text-center text-xs text-gray-400">No grade data</div>
        @endforelse
    </div>
</div>

{{-- Substitutions --}}
@if($subToday->isNotEmpty())
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 bg-amber-50/50 dark:bg-amber-900/10 border-b border-amber-100 dark:border-amber-900/20">
        <h3 class="text-xs font-bold text-amber-600 uppercase tracking-wider">Substitutions Today</h3>
    </div>
    @foreach($subToday as $sub)
    <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 text-xs">
        <span class="text-gray-500">{{ $sub->slot?->period?->name }}</span>
        <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $sub->slot?->class_?->name }} — {{ $sub->slot?->subject?->name }}</span>
        <span class="text-[9px] px-2 py-0.5 rounded-full {{ $sub->substitute_teacher_id === auth()->id() ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-500' }}">{{ $sub->substitute_teacher_id === auth()->id() ? 'Covering' : 'Absent' }}</span>
    </div>
    @endforeach
</div>
@endif
</div>
@endsection
