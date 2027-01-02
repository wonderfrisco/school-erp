@extends('layouts.app')
@section('page_title', 'My Work')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">My work</span>
@endsection

@section('content')
<div class="space-y-5 max-w-5xl">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">My work</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ $term ? $term->name.' · '.$year?->name : 'No current term set' }}. What is waiting for you, most urgent first.</p>
    </div>

    @if(!$staff)
    <div class="card text-sm text-gray-600 dark:text-gray-300">Your account is not linked to a staff record, so there are no classes or subjects to show.</div>
    @endif

    @if($myClass)
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="card">
            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Today's register · {{ $myClass->name }}</p>
            @if(!$register->school_day)
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">No school today ({{ $register->reason }}).</p>
            @elseif($register->taken)
            <p class="mt-2 text-sm font-semibold text-emerald-600">Taken ✓</p>
            @else
            <p class="mt-2 text-sm font-semibold text-amber-600">Not taken yet</p>
            <a href="{{ $register->url }}" class="btn-primary text-xs mt-3 inline-flex">Take register</a>
            @endif
        </div>
        @if($remarks)
        <div class="card">
            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Report card remarks</p>
            @if($remarks->total === 0)
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">No report cards for this term yet.</p>
            @elseif($remarks->missing === 0)
            <p class="mt-2 text-sm font-semibold text-emerald-600">All {{ $remarks->total }} written ✓</p>
            @else
            <p class="mt-2 text-sm font-semibold text-amber-600">{{ $remarks->missing }} of {{ $remarks->total }} still to write</p>
            <a href="{{ $remarks->url }}" class="btn-secondary text-xs mt-3 inline-flex">Write remarks</a>
            @endif
        </div>
        @endif
        @if($risk)
        <div class="card">
            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Students at risk</p>
            <p class="mt-2 text-sm font-semibold {{ $risk->count ? 'text-red-600' : 'text-emerald-600' }}">{{ $risk->count ? $risk->count.' in your class' : 'None ✓' }}</p>
            @if($risk->count)<a href="{{ $risk->url }}" class="btn-secondary text-xs mt-3 inline-flex">See list</a>@endif
        </div>
        @endif
    </div>
    @endif

    @if($staff)
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">Score sheets</h2>
            <p class="text-xs text-gray-500">Subjects you are assigned to teach this year.</p>
        </div>
        @if($sheets->isEmpty())
        <p class="px-5 py-6 text-sm text-gray-500">You have no subject assignments for {{ $year?->name ?? 'this year' }}. Ask the academic office to assign your subjects.</p>
        @else
        <table class="school-table text-sm">
            <thead><tr><th>Class</th><th>Subject</th><th class="w-56">Scores entered</th><th class="w-28"></th></tr></thead>
            <tbody>
            @foreach($sheets as $s)
            @php $pct = $s->size ? min(100, round($s->entered / $s->size * 100)) : 0; @endphp
            <tr>
                <td class="font-medium text-gray-800 dark:text-gray-200">{{ $s->class }}</td>
                <td class="text-gray-700 dark:text-gray-300">{{ $s->subject }}</td>
                <td>
                    <div class="flex items-center gap-2">
                        <div class="flex-1 h-2 rounded-full bg-gray-100 dark:bg-white/10 overflow-hidden" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $s->class }} {{ $s->subject }}">
                            <div class="h-2 rounded-full {{ $pct >= 100 ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ $pct }}%"></div>
                        </div>
                        <span class="text-xs tabular-nums text-gray-600 dark:text-gray-300 w-16 text-right">{{ $s->entered }}/{{ $s->size }}</span>
                    </div>
                </td>
                <td class="text-right">
                    @if($s->locked)
                    <span class="text-xs font-semibold text-gray-500">Locked</span>
                    @elseif($s->url)
                    <a href="{{ $s->url }}" class="btn-secondary text-xs">{{ $s->entered ? 'Continue' : 'Start' }}</a>
                    @endif
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </div>

    <div class="card">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">Lesson plans to finish</h2>
            @if(Route::has('admin.academic.lesson-plans.index'))<a href="{{ route('admin.academic.lesson-plans.index') }}" class="text-xs font-semibold" style="color:var(--primary)">All lesson plans</a>@endif
        </div>
        @if($plans->isEmpty())
        <p class="mt-2 text-sm text-gray-500">Nothing in draft or sent back. ✓</p>
        @else
        <ul class="mt-3 divide-y divide-gray-100 dark:divide-white/5">
            @foreach($plans as $p)
            <li class="py-2 flex items-center justify-between gap-3 text-sm">
                <span class="min-w-0 truncate text-gray-800 dark:text-gray-200">Week {{ $p->week_number }} · {{ $p->title }}</span>
                <span class="flex items-center gap-2 shrink-0">
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $p->status === 'returned' ? 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300' : 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' }}">{{ $p->status === 'returned' ? 'Sent back' : 'Draft' }}</span>
                    @if(Route::has('admin.academic.lesson-plans.edit'))<a href="{{ route('admin.academic.lesson-plans.edit', $p->id) }}" class="text-xs font-semibold" style="color:var(--primary)">Open</a>@endif
                </span>
            </li>
            @endforeach
        </ul>
        @endif
    </div>
    @endif
</div>
@endsection
