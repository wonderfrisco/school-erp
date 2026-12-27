@extends('layouts.app')
@section('page_title','Alumni Overview')

@section('content')
<div class="space-y-5">

{{-- ── Header ── --}}
<div class="flex items-start justify-between gap-4 flex-wrap">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Alumni Overview</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Your school's graduates at a glance</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <a href="{{ route('admin.alumni.analytics') }}" class="btn-secondary">Analytics</a>
        <a href="{{ route('admin.alumni.directory.index') }}" class="btn-secondary">Open Directory</a>
        @can('send_alumni_messages')
        <a href="{{ route('admin.alumni.communication.index') }}" class="btn-secondary">Send SMS</a>
        @endcan
        @can('manage_alumni')
        <a href="{{ route('admin.alumni.directory.create') }}" class="btn-primary">Add Alumni</a>
        @endcan
    </div>
</div>

{{-- ── KPI strip ── --}}
@php
    $total = max($stats['total'], 1);
    $kpis = [
        ['Total Alumni',          number_format($stats['total']),      null],
        [date('Y').' Year Group', number_format($stats['this_year']),  null],
        ['In Directory',          number_format($stats['listed']),     'chose to be listed'],
        ['Have Phone',            number_format($stats['with_phone']), round($stats['with_phone'] / $total * 100).'% of alumni'],
        ['Phone Confirmed',       number_format($stats['verified']),   round($stats['verified'] / $total * 100).'% of alumni'],
    ];
@endphp
@if($stats['removal_requests'] > 0)
<a href="{{ route('admin.alumni.directory.index', ['removal' => 1]) }}" class="block rounded-xl border border-red-200 bg-red-50 dark:bg-red-500/10 dark:border-red-500/25 px-4 py-3 text-sm text-red-800 dark:text-red-200">
    <strong>{{ $stats['removal_requests'] }}</strong> alumni asked for their data to be removed →
</a>
@endif

@if($stats['pending'] > 0)
@can('approve_alumni_signups')
<a href="{{ route('admin.alumni.signups.index') }}" class="block rounded-xl border border-amber-200 bg-amber-50 dark:bg-amber-500/10 dark:border-amber-500/25 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
    <strong>{{ $stats['pending'] }}</strong> alumni sign-up(s) are waiting for approval →
</a>
@endcan
@endif

<div class="grid grid-cols-2 md:grid-cols-5 gap-3">
    @foreach($kpis as [$label, $value, $sub])
    <div class="rounded-2xl bg-white dark:bg-white/5 border border-gray-100 dark:border-white/8 p-4">
        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">{{ $label }}</p>
        <p class="text-2xl font-black text-gray-900 dark:text-white tabular-nums leading-tight mt-1">{{ $value }}</p>
        @if($sub)<p class="text-[11px] text-gray-400 mt-0.5">{{ $sub }}</p>@endif
    </div>
    @endforeach
</div>

@if($stats['total'] === 0)
<div class="card py-16 text-center">
    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">No alumni yet</p>
    <p class="text-xs text-gray-400 mt-1">Alumni records are created automatically when a final-year class is graduated.</p>
</div>
@else
<div class="grid lg:grid-cols-2 gap-5">

    {{-- Year group sizes --}}
    <div class="card">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Year groups</h2>
        <p class="text-xs text-gray-400 mb-4">Alumni per graduation year (last {{ $cohorts->count() }})</p>
        @php $maxCohort = max($cohorts->max() ?: 1, 1); @endphp
        <div class="space-y-2">
            @foreach($cohorts as $year => $count)
            <a href="{{ route('admin.alumni.directory.index', ['year' => $year]) }}" class="flex items-center gap-3 group">
                <span class="w-12 text-xs font-semibold text-gray-500 tabular-nums">{{ $year }}</span>
                <span class="flex-1 h-5 rounded-md bg-gray-100 dark:bg-white/5 overflow-hidden">
                    <span class="block h-full rounded-md bg-emerald-500 group-hover:bg-emerald-600 transition-colors"
                          style="width: {{ max(round($count / $maxCohort * 100), 2) }}%"></span>
                </span>
                <span class="w-12 text-right text-xs font-semibold text-gray-700 dark:text-gray-200 tabular-nums">{{ number_format($count) }}</span>
            </a>
            @endforeach
        </div>
    </div>

    {{-- Programmes --}}
    <div class="card">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Programmes</h2>
        <p class="text-xs text-gray-400 mb-4">Largest programmes among alumni</p>
        @if($programmes->isEmpty())
        <p class="text-xs text-gray-400">No programme recorded on alumni yet.</p>
        @else
        @php $maxProg = max($programmes->max() ?: 1, 1); @endphp
        <div class="space-y-2">
            @foreach($programmes as $program => $count)
            <a href="{{ route('admin.alumni.directory.index', ['program' => $program]) }}" class="flex items-center gap-3 group">
                <span class="w-36 truncate text-xs font-medium text-gray-600 dark:text-gray-300" title="{{ $program }}">{{ $program }}</span>
                <span class="flex-1 h-5 rounded-md bg-gray-100 dark:bg-white/5 overflow-hidden">
                    <span class="block h-full rounded-md bg-emerald-500 group-hover:bg-emerald-600 transition-colors"
                          style="width: {{ max(round($count / $maxProg * 100), 2) }}%"></span>
                </span>
                <span class="w-12 text-right text-xs font-semibold text-gray-700 dark:text-gray-200 tabular-nums">{{ number_format($count) }}</span>
            </a>
            @endforeach
        </div>
        @endif
    </div>
</div>

{{-- Industries (filled in by alumni on the portal) --}}
@if($industries->isNotEmpty())
<div class="card">
    <h2 class="text-sm font-bold text-gray-900 dark:text-white">Where alumni work</h2>
    <p class="text-xs text-gray-400 mb-4">Industries alumni have entered on the alumni portal</p>
    @php $maxInd = max($industries->max() ?: 1, 1); @endphp
    <div class="grid md:grid-cols-2 gap-x-8 gap-y-2">
        @foreach($industries as $industry => $count)
        <a href="{{ route('admin.alumni.directory.index', ['industry' => $industry]) }}" class="flex items-center gap-3 group">
            <span class="w-40 truncate text-xs font-medium text-gray-600 dark:text-gray-300" title="{{ $industry }}">{{ $industry }}</span>
            <span class="flex-1 h-5 rounded-md bg-gray-100 dark:bg-white/5 overflow-hidden">
                <span class="block h-full rounded-md bg-emerald-500 group-hover:bg-emerald-600 transition-colors"
                      style="width: {{ max(round($count / $maxInd * 100), 2) }}%"></span>
            </span>
            <span class="w-10 text-right text-xs font-semibold text-gray-700 dark:text-gray-200 tabular-nums">{{ number_format($count) }}</span>
        </a>
        @endforeach
    </div>
</div>
@endif

{{-- Recently added --}}
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 border-b border-gray-100 dark:border-white/5 flex items-center justify-between">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Recently added</h2>
        <a href="{{ route('admin.alumni.directory.index') }}" class="text-xs text-emerald-600 hover:underline">View all</a>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-white/[0.04]">
        @foreach($recent as $a)
        <a href="{{ route('admin.alumni.directory.show', $a) }}" class="flex items-center justify-between px-5 py-3 hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
            <div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $a->full_name }}</p>
                <p class="text-[11px] text-gray-400">{{ $a->program ?: 'No programme' }} · Class of {{ $a->graduation_year }}</p>
            </div>
            <span class="text-[11px] text-gray-400">{{ $a->created_at?->diffForHumans() }}</span>
        </a>
        @endforeach
    </div>
</div>
@endif

</div>
@endsection
