@extends('layouts.app')
@section('page_title', 'Year-end Checklist')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Year-end checklist</span>
@endsection

@section('content')
<div class="space-y-5 max-w-4xl">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Year-end checklist{{ $year ? ' · '.$year->name : '' }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Worked out from your records{{ $lastTerm ? ', using '.$lastTerm->name.' as the final term' : '' }}. Each item updates by itself as the work is done.</p>
    </div>

    @if(!$year || !$lastTerm)
    <div class="card text-sm text-gray-600 dark:text-gray-300">Set the current academic year and its terms first (Academic › Years).</div>
    @else
    @php $counted = collect($steps)->where('status', '!=', 'info')->count(); @endphp
    <div class="card flex items-center gap-4">
        <div class="flex-1">
            <div class="flex justify-between text-sm mb-1.5"><span class="font-semibold text-gray-800 dark:text-gray-200">{{ $done }} of {{ $counted }} done</span></div>
            <div class="h-2 rounded-full bg-gray-100 dark:bg-white/10 overflow-hidden" role="progressbar" aria-valuenow="{{ $done }}" aria-valuemin="0" aria-valuemax="{{ $counted }}">
                <div class="h-2 bg-emerald-500 rounded-full" style="width: {{ $counted ? round($done / $counted * 100) : 0 }}%"></div>
            </div>
        </div>
    </div>

    <ol class="card p-0 divide-y divide-gray-100 dark:divide-white/5">
        @foreach($steps as $i => $s)
        <li class="flex items-start gap-3 px-5 py-4">
            <span class="mt-0.5 w-6 h-6 shrink-0 rounded-full flex items-center justify-center text-xs font-bold
                {{ $s['status'] === 'done' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : ($s['status'] === 'todo' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400') }}">
                @if($s['status'] === 'done')
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg><span class="sr-only">Done</span>
                @else{{ $i + 1 }}<span class="sr-only">{{ $s['status'] === 'todo' ? 'To do' : 'Information' }}</span>@endif
            </span>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $s['title'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $s['detail'] }}</p>
            </div>
            @if($s['link'])
            <a href="{{ $s['link'] }}" class="btn-secondary text-xs shrink-0">{{ $s['action'] }}</a>
            @endif
        </li>
        @endforeach
    </ol>
    @endif
</div>
@endsection
