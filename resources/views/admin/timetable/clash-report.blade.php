@extends('layouts.app')
@section('page_title', 'Clash Report')
@section('breadcrumb')
<a href="{{ route('admin.timetable.index') }}" class="hover:underline" style="color:var(--primary)">Timetable</a>
<span class="mx-2">/</span><span>Clash Report</span>
@endsection

@section('content')
<div class="space-y-5">

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Timetable Health Check</h1>
            <p class="text-xs text-gray-400 mt-0.5">Clash detection &middot; Constraint validation &middot; Pre-generation audit</p>
        </div>
    </div>
    <a href="{{ route('admin.timetable.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 transition-colors">
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Timetable
    </a>
</div>

{{-- Summary --}}
<div class="card p-0 overflow-hidden">
    <div class="p-4 flex flex-wrap items-center gap-5">
        @php $totalIssues = count($clashes) + count($constraints); @endphp
        <div class="flex items-center gap-2.5">
            <span class="w-10 h-10 rounded-xl flex items-center justify-center text-sm font-black {{ $totalIssues === 0 ? 'bg-emerald-50 text-emerald-600' : ($critical + $constraintCritical > 0 ? 'bg-red-50 text-red-600' : 'bg-amber-50 text-amber-600') }}">
                @if($totalIssues === 0)<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>@else{{ $totalIssues }}@endif
            </span>
            <div>
                <p class="text-sm font-bold {{ $totalIssues === 0 ? 'text-emerald-600' : 'text-gray-900 dark:text-white' }}">{{ $totalIssues === 0 ? 'All Clear' : $totalIssues . ' Issue' . ($totalIssues > 1 ? 's' : '') . ' Found' }}</p>
                <p class="text-[10px] text-gray-400">{{ $totalIssues === 0 ? 'No conflicts or constraint violations detected' : 'Review and resolve before term starts' }}</p>
            </div>
        </div>
        @if($totalIssues > 0)
        <div class="hidden sm:block h-6 w-px bg-gray-200 dark:bg-gray-700"></div>
        @if($critical > 0)<div class="flex items-center gap-1.5"><span class="w-6 h-6 rounded-lg bg-red-50 text-red-600 flex items-center justify-center text-[10px] font-black">{{ $critical }}</span><span class="text-[10px] text-gray-400">Critical clashes</span></div>@endif
        @if($warnings > 0)<div class="flex items-center gap-1.5"><span class="w-6 h-6 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] font-black">{{ $warnings }}</span><span class="text-[10px] text-gray-400">Warnings</span></div>@endif
        @if($constraintCritical > 0)<div class="flex items-center gap-1.5"><span class="w-6 h-6 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-[10px] font-black">{{ $constraintCritical }}</span><span class="text-[10px] text-gray-400">Constraint issues</span></div>@endif
        @endif
    </div>
</div>

{{-- Clashes --}}
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700 flex items-center gap-2">
        <svg class="w-4 h-4 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Active Clashes ({{ count($clashes) }})</h3>
    </div>
    @if(empty($clashes))
    <div class="py-10 text-center">
        <svg class="w-10 h-10 text-emerald-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        <p class="text-sm font-semibold text-emerald-600">No clashes detected</p>
        <p class="text-xs text-gray-400 mt-1">All teacher and room assignments are conflict-free</p>
    </div>
    @else
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
        @foreach($clashes as $c)
        <div class="px-5 py-3 flex items-start gap-3">
            <span class="w-6 h-6 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5 {{ $c['severity'] === 'critical' ? 'bg-red-50 text-red-500' : 'bg-amber-50 text-amber-500' }}">
                @if($c['severity'] === 'critical')<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                @else<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01"/></svg>@endif
            </span>
            <div class="flex-1 min-w-0">
                <p class="text-xs text-gray-700 dark:text-gray-300">{{ $c['message'] }}</p>
                <div class="flex items-center gap-2 mt-1">
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full uppercase tracking-wider {{ $c['severity'] === 'critical' ? 'bg-red-50 text-red-500' : 'bg-amber-50 text-amber-500' }}">{{ $c['severity'] }}</span>
                    <span class="text-[9px] text-gray-400">{{ str_replace('_', ' ', $c['type']) }}</span>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>

{{-- Constraints --}}
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700 flex items-center gap-2">
        <svg class="w-4 h-4 text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Constraint Validation ({{ count($constraints) }})</h3>
    </div>
    @if(empty($constraints))
    <div class="py-10 text-center">
        <svg class="w-10 h-10 text-emerald-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        <p class="text-sm font-semibold text-emerald-600">All constraints satisfied</p>
        <p class="text-xs text-gray-400 mt-1">Ready for auto-generation</p>
    </div>
    @else
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
        @foreach($constraints as $c)
        <div class="px-5 py-3 flex items-start gap-3">
            <span class="w-6 h-6 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5 {{ $c['severity'] === 'critical' ? 'bg-red-50 text-red-500' : ($c['severity'] === 'warning' ? 'bg-amber-50 text-amber-500' : 'bg-blue-50 text-blue-400') }}">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01"/></svg>
            </span>
            <div class="flex-1">
                <p class="text-xs text-gray-700 dark:text-gray-300">{{ $c['message'] }}</p>
                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full uppercase tracking-wider mt-1 inline-block {{ $c['severity'] === 'critical' ? 'bg-red-50 text-red-500' : ($c['severity'] === 'warning' ? 'bg-amber-50 text-amber-500' : 'bg-blue-50 text-blue-400') }}">{{ $c['severity'] }}</span>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>

</div>
@endsection
