@extends('layouts.app')
@section('page_title', 'Lesson Plans')

@section('breadcrumb')
    <a href="{{ route('admin.academic.years') }}" class="hover:text-emerald-600">Academic</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Lesson Plans</span>
@endsection

@section('content')
<div class="space-y-6">

@if(session('success'))
<div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400">
    {{ session('success') }}
</div>
@endif

{{-- Header --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Lesson Plans</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Weekly teaching plans submitted for review</p>
    </div>
    <a href="{{ route('admin.academic.lesson-plans.create') }}"
       class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        New Plan
    </a>
</div>

{{-- Status tabs --}}
@php
    $tabs = [
        ''          => ['label' => 'All',            'count' => $counts['all']],
        'submitted' => ['label' => 'Pending Review', 'count' => $counts['submitted']],
        'approved'  => ['label' => 'Approved',       'count' => $counts['approved']],
        'returned'  => ['label' => 'Returned',       'count' => $counts['returned']],
        'draft'     => ['label' => 'Draft',          'count' => $counts['draft']],
    ];
    $activeTab = request('status', '');
@endphp
<div class="flex gap-1 bg-gray-100 dark:bg-slate-800/60 rounded-xl p-1 overflow-x-auto">
    @foreach($tabs as $val => $tab)
    <a href="{{ request()->fullUrlWithQuery(['status' => $val ?: null, 'page' => null]) }}"
       class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium whitespace-nowrap transition-colors
           {{ $activeTab === $val
               ? 'bg-white dark:bg-slate-700 text-gray-900 dark:text-white shadow-sm'
               : 'text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-200' }}">
        {{ $tab['label'] }}
        <span class="text-xs font-bold {{ $activeTab === $val ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400 dark:text-slate-500' }}">
            {{ $tab['count'] }}
        </span>
    </a>
    @endforeach
</div>

{{-- Filters --}}
<form method="GET" class="flex flex-wrap gap-2 items-end">
    @if(request('status')) <input type="hidden" name="status" value="{{ request('status') }}"> @endif
    <select name="term_id" onchange="this.form.submit()"
            class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">All Terms</option>
        @foreach($terms as $t)
        <option value="{{ $t->id }}" {{ request('term_id') == $t->id ? 'selected' : '' }}>
            {{ $t->name }} — {{ $t->academicYear?->name }}
        </option>
        @endforeach
    </select>
    <select name="subject_id" onchange="this.form.submit()"
            class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">All Subjects</option>
        @foreach($subjects as $s)
        <option value="{{ $s->id }}" {{ request('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
        @endforeach
    </select>
    <select name="class_id" onchange="this.form.submit()"
            class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">All Classes</option>
        @foreach($classes as $c)
        <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
        @endforeach
    </select>
</form>

{{-- Table --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 dark:bg-slate-800/50 border-b border-gray-100 dark:border-slate-700/60">
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Teacher</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Subject / Class</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide hidden sm:table-cell">Week</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Topic</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Status</th>
                <th class="px-5 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50 dark:divide-slate-700/40">
        @forelse($plans as $plan)
        @php $badge = $plan->statusBadge(); @endphp
        <tr class="hover:bg-gray-50/60 dark:hover:bg-slate-800/30 transition-colors">
            <td class="px-5 py-3.5">
                <p class="font-semibold text-gray-900 dark:text-white text-xs">{{ $plan->teacher?->name }}</p>
                @if($plan->submitted_at)
                <p class="text-[10px] text-gray-400 dark:text-slate-500 mt-0.5">
                    Submitted {{ $plan->submitted_at->format('d M') }}
                </p>
                @endif
            </td>
            <td class="px-5 py-3.5">
                <p class="font-medium text-gray-900 dark:text-white">{{ $plan->subject?->name }}</p>
                <p class="text-xs text-gray-400 dark:text-slate-500">{{ $plan->class_?->name }}</p>
            </td>
            <td class="px-5 py-3.5 hidden sm:table-cell">
                <p class="font-semibold text-gray-900 dark:text-white">Week {{ $plan->week_number }}</p>
                <p class="text-xs text-gray-400 dark:text-slate-500">
                    {{ $plan->week_start_date->format('d M Y') }}
                </p>
            </td>
            <td class="px-5 py-3.5 max-w-[200px]">
                <p class="text-gray-900 dark:text-white truncate">{{ $plan->topic }}</p>
            </td>
            <td class="px-5 py-3.5">
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $badge['bg'] }} {{ $badge['color'] }}">
                    {{ $badge['label'] }}
                </span>
            </td>
            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                <a href="{{ route('admin.academic.lesson-plans.show', $plan) }}"
                   class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">View →</a>
                @if($plan->isSubmitted())
                <form method="POST" action="{{ route('admin.academic.lesson-plans.approve', $plan) }}" class="inline ml-2">
                    @csrf @method('PATCH')
                    <button type="submit" class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">Approve</button>
                </form>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" class="px-5 py-16 text-center text-sm text-gray-400 dark:text-slate-500">
                No lesson plans found.
                <a href="{{ route('admin.academic.lesson-plans.create') }}" class="text-emerald-600 dark:text-emerald-400 hover:underline ml-1">Create the first one</a>.
            </td>
        </tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

{{ $plans->links() }}

</div>
@endsection
