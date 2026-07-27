@extends('layouts.app')
@section('page_title', 'Expense Budgets')

@section('breadcrumb')
    <a href="{{ route('admin.finance.index') }}" class="hover:text-emerald-600">Finance</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Budgets</span>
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
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Expense Budgets</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Set budget lines per term, track actual spend, get overspend alerts</p>
    </div>
    <a href="{{ route('admin.finance.budgets.create') }}"
       class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        New Budget
    </a>
</div>

{{-- Filters --}}
<form method="GET" class="flex flex-wrap gap-2 items-end">
    <select name="term_id" onchange="this.form.submit()"
            class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">All Terms</option>
        @foreach($terms as $t)
        <option value="{{ $t->id }}" {{ request('term_id') == $t->id ? 'selected' : '' }}>
            {{ $t->name }} — {{ $t->academicYear?->name }}
        </option>
        @endforeach
    </select>
    <select name="status" onchange="this.form.submit()"
            class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">All Statuses</option>
        <option value="draft"  {{ request('status') === 'draft'  ? 'selected' : '' }}>Draft</option>
        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
    </select>
</form>

{{-- Table --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 dark:bg-slate-800/50 border-b border-gray-100 dark:border-slate-700/60">
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Budget</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide hidden sm:table-cell">Term</th>
                <th class="px-5 py-3 text-right text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Total Budget</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Status</th>
                <th class="px-5 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50 dark:divide-slate-700/40">
        @forelse($budgets as $budget)
        @php
            $badge = $budget->statusBadge();
            $total = $budget->lines->sum('budgeted_amount');
        @endphp
        <tr class="hover:bg-gray-50/60 dark:hover:bg-slate-800/30 transition-colors">
            <td class="px-5 py-3.5">
                <p class="font-semibold text-gray-900 dark:text-white">{{ $budget->title }}</p>
                <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">{{ $budget->lines->count() }} lines</p>
            </td>
            <td class="px-5 py-3.5 hidden sm:table-cell text-gray-600 dark:text-slate-300">
                {{ $budget->term?->name }} — {{ $budget->term?->academicYear?->name }}
            </td>
            <td class="px-5 py-3.5 text-right font-semibold text-gray-900 dark:text-white tabular-nums">
                {{ current_school()->currency() }} {{ number_format($total, 2) }}
            </td>
            <td class="px-5 py-3.5">
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $badge['bg'] }} {{ $badge['color'] }}">
                    {{ $badge['label'] }}
                </span>
            </td>
            <td class="px-5 py-3.5 text-right">
                <a href="{{ route('admin.finance.budgets.show', $budget) }}"
                   class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">View →</a>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="5" class="px-5 py-16 text-center text-sm text-gray-400 dark:text-slate-500">
                No budgets found.
                <a href="{{ route('admin.finance.budgets.create') }}" class="text-emerald-600 dark:text-emerald-400 hover:underline ml-1">Create one</a>.
            </td>
        </tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

{{ $budgets->links() }}

</div>
@endsection
