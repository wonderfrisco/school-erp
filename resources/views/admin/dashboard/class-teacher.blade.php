@extends('layouts.app')
@section('page_title', 'Class Teacher Dashboard')
@section('content')
<div class="space-y-5">
@include('admin.dashboard._role-switcher')

@if(!$class)
<div class="card p-10 text-center"><p class="text-sm text-gray-400">You are not assigned as a class teacher.</p></div>
@else
<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $class->name }}</h1>
        <p class="text-xs text-gray-400 mt-0.5">Class Teacher Dashboard &middot; {{ $studentCount }} students</p>
    </div>
</div>

{{-- KPIs --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5" style="background:var(--primary)"></div>
        <p class="text-2xl font-black text-gray-900 dark:text-white">{{ $studentCount }}</p><p class="text-[10px] text-gray-400 mt-1">Total Students</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-emerald-500"></div>
        <p class="text-2xl font-black text-emerald-600">{{ (int)($att->present ?? 0) }}</p><p class="text-[10px] text-gray-400 mt-1">Present Today</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-red-500"></div>
        <p class="text-2xl font-black text-red-500">{{ (int)($att->absent ?? 0) }}</p><p class="text-[10px] text-gray-400 mt-1">Absent Today</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-amber-500"></div>
        <p class="text-2xl font-black text-amber-500">{{ (int)($att->late ?? 0) }}</p><p class="text-[10px] text-gray-400 mt-1">Late Today</p></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Today's Schedule --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">My Schedule Today</h3>
        </div>
        @forelse($todaySlots as $s)
        <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-bold" style="background:var(--primary-soft);color:var(--primary)">{{ substr($s->period?->start_time, 0, 5) }}</span>
            <div><p class="text-xs font-semibold text-gray-900 dark:text-white">{{ $s->subject?->name }}</p><p class="text-[9px] text-gray-400">{{ $s->period?->name }} &middot; {{ $s->period?->timeRange() }}</p></div>
        </div>
        @empty
        <div class="py-6 text-center text-xs text-gray-400">No classes today</div>
        @endforelse
    </div>

    {{-- Grade Entry Status --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Grade Entry Progress</h3>
        </div>
        @forelse($gradeStatus as $g)
        <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
            <div class="flex-1"><p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $g['subject'] }}</p></div>
            <div class="w-20 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden"><div class="h-full rounded-full {{ $g['pct'] >= 100 ? 'bg-emerald-500' : 'bg-amber-400' }}" style="width:{{ $g['pct'] }}%"></div></div>
            <span class="text-[10px] font-bold w-14 text-right {{ $g['pct'] >= 100 ? 'text-emerald-600' : 'text-amber-500' }}">{{ $g['entered'] }}/{{ $g['total'] }}</span>
        </div>
        @empty
        <div class="py-6 text-center text-xs text-gray-400">No grade data</div>
        @endforelse
    </div>
</div>

{{-- At-risk students --}}
@if($atRisk->isNotEmpty())
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 bg-red-50/50 dark:bg-red-900/10 border-b border-red-100 dark:border-red-900/20">
        <h3 class="text-xs font-bold text-red-600 uppercase tracking-wider">At-Risk Students ({{ $atRisk->count() }})</h3>
    </div>
    @foreach($atRisk as $s)
    <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
        <span class="w-7 h-7 rounded-full bg-red-50 text-red-500 flex items-center justify-center text-[9px] font-bold">{{ strtoupper(substr($s->full_name ?? '?', 0, 2)) }}</span>
        <div class="flex-1"><p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $s->full_name }}</p>
        <p class="text-[9px] text-red-400">{{ $s->disciplineRecords->count() }} discipline record(s) this month</p></div>
    </div>
    @endforeach
</div>
@endif
@endif
</div>
@endsection
