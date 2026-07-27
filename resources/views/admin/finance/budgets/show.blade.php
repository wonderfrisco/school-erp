@extends('layouts.app')
@section('page_title', 'Budget — ' . $budget->title)

@section('breadcrumb')
    <a href="{{ route('admin.finance.index') }}" class="hover:text-emerald-600">Finance</a>
    <span class="mx-2 text-gray-400">/</span>
    <a href="{{ route('admin.finance.budgets') }}" class="hover:text-emerald-600">Budgets</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">{{ Str::limit($budget->title, 40) }}</span>
@endsection

@section('content')
@php
    $badge    = $budget->statusBadge();
    $currency = current_school()->currency();
    $pctClass = $totalPct >= 100 ? 'bg-red-500' : ($totalPct >= 80 ? 'bg-amber-500' : 'bg-emerald-500');
@endphp
<div class="space-y-6">

@if(session('success'))
<div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400">
    {{ session('success') }}
</div>
@endif

{{-- Header --}}
<div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
    <div>
        <div class="flex items-center gap-3 flex-wrap mb-1">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $budget->title }}</h1>
            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $badge['bg'] }} {{ $badge['color'] }}">
                {{ $badge['label'] }}
            </span>
        </div>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ $budget->term?->name }} — {{ $budget->term?->academicYear?->name }}
            &middot; Created by {{ $budget->createdBy?->name }}
        </p>
    </div>
    <div class="flex items-center gap-2 flex-shrink-0 flex-wrap">
        @if($budget->isDraft())
        <form method="POST" action="{{ route('admin.finance.budgets.activate', $budget) }}">
            @csrf @method('PATCH')
            <button type="submit"
                    class="text-sm font-semibold px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white transition-colors">
                Activate
            </button>
        </form>
        <form method="POST" action="{{ route('admin.finance.budgets.destroy', $budget) }}"
              onsubmit="return confirm('Delete this budget?')">
            @csrf @method('DELETE')
            <button type="submit"
                    class="text-sm font-semibold px-4 py-2 rounded-xl border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                Delete
            </button>
        </form>
        @endif
        @if($budget->isActive())
        <form method="POST" action="{{ route('admin.finance.budgets.close', $budget) }}">
            @csrf @method('PATCH')
            <button type="submit"
                    class="text-sm font-semibold px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-600 text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors">
                Close Budget
            </button>
        </form>
        @endif
    </div>
</div>

{{-- Summary cards --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 px-5 py-4">
        <p class="text-xs font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-1">Total Budget</p>
        <p class="text-2xl font-bold text-gray-900 dark:text-white tabular-nums">
            {{ $currency }} {{ number_format($totalBudgeted, 2) }}
        </p>
    </div>
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 px-5 py-4">
        <p class="text-xs font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-1">Actual Spent</p>
        <p class="text-2xl font-bold {{ $totalActual > $totalBudgeted ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }} tabular-nums">
            {{ $currency }} {{ number_format($totalActual, 2) }}
        </p>
    </div>
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 px-5 py-4">
        <p class="text-xs font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-1">
            {{ $totalVariance >= 0 ? 'Remaining' : 'Overspent' }}
        </p>
        <p class="text-2xl font-bold {{ $totalVariance < 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }} tabular-nums">
            {{ $currency }} {{ number_format(abs($totalVariance), 2) }}
        </p>
    </div>
</div>

{{-- Overall progress --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 px-5 py-4">
    <div class="flex items-center justify-between mb-2">
        <p class="text-sm font-semibold text-gray-700 dark:text-slate-300">Overall Budget Utilisation</p>
        <span class="text-sm font-bold {{ $totalPct >= 100 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }} tabular-nums">
            {{ $totalPct }}%
        </span>
    </div>
    <div class="w-full bg-gray-100 dark:bg-slate-800 rounded-full h-2.5">
        <div class="{{ $pctClass }} h-2.5 rounded-full transition-all duration-500"
             style="width: {{ min($totalPct, 100) }}%"></div>
    </div>
    @if($totalPct >= 100)
    <p class="text-xs text-red-600 dark:text-red-400 mt-2 font-medium">Budget exceeded — total spend has surpassed the budget.</p>
    @elseif($totalPct >= 80)
    <p class="text-xs text-amber-600 dark:text-amber-400 mt-2 font-medium">Warning — {{ 100 - $totalPct }}% of the budget remains.</p>
    @endif
</div>

{{-- Line-by-line breakdown --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700/60">
        <p class="text-sm font-bold text-gray-900 dark:text-white">Budget Lines</p>
    </div>
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 dark:bg-slate-800/50">
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Line Item</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide hidden sm:table-cell">Category</th>
                <th class="px-5 py-3 text-right text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Budgeted</th>
                <th class="px-5 py-3 text-right text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Actual</th>
                <th class="px-5 py-3 text-right text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Variance</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide w-40">Used</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50 dark:divide-slate-700/40">
        @foreach($lines as $line)
        @php
            $barColor = $line->pct_used >= 100 ? 'bg-red-500' : ($line->pct_used >= 80 ? 'bg-amber-500' : 'bg-emerald-500');
        @endphp
        <tr class="{{ $line->overspent ? 'bg-red-50/40 dark:bg-red-900/10' : '' }} hover:bg-gray-50/60 dark:hover:bg-slate-800/30 transition-colors">
            <td class="px-5 py-3.5">
                <div class="flex items-center gap-2">
                    @if($line->overspent)
                    <svg class="w-4 h-4 text-red-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    @endif
                    <span class="font-medium text-gray-900 dark:text-white">{{ $line->label }}</span>
                </div>
                @if($line->overspent)
                <p class="text-[10px] text-red-600 dark:text-red-400 mt-0.5 ml-6">Overspent</p>
                @endif
            </td>
            <td class="px-5 py-3.5 text-gray-500 dark:text-slate-400 hidden sm:table-cell">
                {{ $line->category?->name ?? '—' }}
            </td>
            <td class="px-5 py-3.5 text-right font-semibold text-gray-900 dark:text-white tabular-nums">
                {{ number_format($line->budgeted_amount, 2) }}
            </td>
            <td class="px-5 py-3.5 text-right tabular-nums {{ $line->overspent ? 'text-red-600 dark:text-red-400 font-semibold' : 'text-gray-700 dark:text-slate-300' }}">
                {{ $line->finance_category_id ? number_format($line->actual, 2) : '—' }}
            </td>
            <td class="px-5 py-3.5 text-right tabular-nums {{ $line->overspent ? 'text-red-600 dark:text-red-400 font-semibold' : 'text-emerald-600 dark:text-emerald-400' }}">
                {{ $line->finance_category_id ? (($line->variance < 0 ? '(' : '') . number_format(abs($line->variance), 2) . ($line->variance < 0 ? ')' : '')) : '—' }}
            </td>
            <td class="px-5 py-3.5">
                @if($line->finance_category_id)
                <div class="flex items-center gap-2">
                    <div class="flex-1 bg-gray-100 dark:bg-slate-800 rounded-full h-1.5">
                        <div class="{{ $barColor }} h-1.5 rounded-full"
                             style="width: {{ min($line->pct_used, 100) }}%"></div>
                    </div>
                    <span class="text-xs tabular-nums text-gray-500 dark:text-slate-400 w-10 text-right">{{ $line->pct_used }}%</span>
                </div>
                @else
                <span class="text-xs text-gray-300 dark:text-slate-600">No category linked</span>
                @endif
            </td>
        </tr>
        @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-gray-200 dark:border-slate-600 bg-gray-50 dark:bg-slate-800/50">
                <td class="px-5 py-3 font-bold text-gray-900 dark:text-white" colspan="2">Totals</td>
                <td class="px-5 py-3 text-right font-bold text-gray-900 dark:text-white tabular-nums">
                    {{ number_format($totalBudgeted, 2) }}
                </td>
                <td class="px-5 py-3 text-right font-bold tabular-nums {{ $totalActual > $totalBudgeted ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">
                    {{ number_format($totalActual, 2) }}
                </td>
                <td class="px-5 py-3 text-right font-bold tabular-nums {{ $totalVariance < 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                    {{ ($totalVariance < 0 ? '(' : '') . number_format(abs($totalVariance), 2) . ($totalVariance < 0 ? ')' : '') }}
                </td>
                <td class="px-5 py-3 font-bold text-gray-900 dark:text-white tabular-nums">{{ $totalPct }}%</td>
            </tr>
        </tfoot>
    </table>
    </div>
</div>

@if($budget->notes)
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 px-5 py-4">
    <p class="text-xs font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-1">Notes</p>
    <p class="text-sm text-gray-700 dark:text-slate-300 whitespace-pre-line">{{ $budget->notes }}</p>
</div>
@endif

</div>
@endsection
