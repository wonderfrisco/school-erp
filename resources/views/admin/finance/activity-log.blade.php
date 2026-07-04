@extends('layouts.app')
@section('page_title', 'Finance Activity Log')
@section('breadcrumb')
    <a href="{{ route('admin.finance.index') }}" class="hover:text-primary-600">Finance</a>
    <span class="mx-2">/</span><span>Activity Log</span>
@endsection
@section('content')

@php
    $actionLabels = [
        'finance.payment_recorded'     => ['Payment Recorded',     'emerald'],
        'finance.payment_voided'       => ['Payment Voided',       'red'],
        'finance.bulk_void'            => ['Bulk Void',            'red'],
        'finance.expense_recorded'     => ['Expense Recorded',     'orange'],
        'finance.expense_updated'      => ['Expense Updated',      'blue'],
        'finance.expense_deleted'      => ['Expense Deleted',      'red'],
        'finance.online_payment'       => ['Online Payment',       'indigo'],
        'finance.category_created'     => ['Category Created',     'violet'],
        'finance.category_updated'     => ['Category Updated',     'blue'],
        'finance.category_toggled'     => ['Category Toggled',     'amber'],
        'finance.category_deleted'     => ['Category Deleted',     'red'],
        'finance.fee_schedule_created' => ['Fee Schedule Created', 'teal'],
        'finance.fee_schedule_updated' => ['Fee Schedule Updated', 'blue'],
        'finance.fee_schedule_deleted' => ['Fee Schedule Deleted', 'red'],
        'finance.fee_schedule_copied'  => ['Fee Schedule Copied',  'cyan'],
        'finance.fee_category_created' => ['Fee Category Created', 'violet'],
        'finance.fee_category_updated' => ['Fee Category Updated', 'blue'],
        'finance.fee_category_toggled' => ['Fee Category Toggled', 'amber'],
        'finance.fee_category_deleted' => ['Fee Category Deleted', 'red'],
        'finance.receipt_viewed'       => ['Receipt Viewed',       'gray'],
    ];

    $iconPaths = [
        'emerald' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'red'     => 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636',
        'orange'  => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'blue'    => 'M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z',
        'indigo'  => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
        'violet'  => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
        'amber'   => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
        'teal'    => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
        'cyan'    => 'M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2',
        'gray'    => 'M15 12a3 3 0 11-6 0 3 3 0 016 0z',
    ];

    $colorClasses = [
        'emerald' => ['bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400', 'border-emerald-200 dark:border-emerald-500/30'],
        'red'     => ['bg-red-50 text-red-600 dark:bg-red-900/20 dark:text-red-400', 'border-red-200 dark:border-red-500/30'],
        'orange'  => ['bg-orange-50 text-orange-600 dark:bg-orange-900/20 dark:text-orange-400', 'border-orange-200 dark:border-orange-500/30'],
        'blue'    => ['bg-blue-50 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400', 'border-blue-200 dark:border-blue-500/30'],
        'indigo'  => ['bg-indigo-50 text-indigo-600 dark:bg-indigo-900/20 dark:text-indigo-400', 'border-indigo-200 dark:border-indigo-500/30'],
        'violet'  => ['bg-violet-50 text-violet-600 dark:bg-violet-900/20 dark:text-violet-400', 'border-violet-200 dark:border-violet-500/30'],
        'amber'   => ['bg-amber-50 text-amber-600 dark:bg-amber-900/20 dark:text-amber-400', 'border-amber-200 dark:border-amber-500/30'],
        'teal'    => ['bg-teal-50 text-teal-600 dark:bg-teal-900/20 dark:text-teal-400', 'border-teal-200 dark:border-teal-500/30'],
        'cyan'    => ['bg-cyan-50 text-cyan-600 dark:bg-cyan-900/20 dark:text-cyan-400', 'border-cyan-200 dark:border-cyan-500/30'],
        'gray'    => ['bg-gray-100 text-gray-500 dark:bg-gray-700/50 dark:text-gray-400', 'border-gray-200 dark:border-gray-600'],
    ];

    $fieldLabels = [
        'amount' => 'Amount', 'description' => 'Description', 'method' => 'Method',
        'payment_method' => 'Method', 'receipt' => 'Receipt', 'receipt_number' => 'Receipt',
        'payer' => 'Payer', 'payer_name' => 'Payer', 'student_id' => 'Student', 'student' => 'Student',
        'reason' => 'Reason', 'void_reason' => 'Reason', 'name' => 'Name',
        'gateway' => 'Gateway', 'channel' => 'Channel', 'category' => 'Category',
        'count' => 'Count', 'from' => 'From', 'to' => 'To',
    ];

    $detailActions = [
        'finance.payment_recorded', 'finance.payment_voided',
        'finance.expense_recorded', 'finance.expense_updated', 'finance.expense_deleted',
        'finance.online_payment',
    ];

    $currency = school_currency();

    function formatAuditValue($key, $val, $currency) {
        if (is_array($val)) return json_encode($val);
        if ($key === 'amount' && is_numeric($val)) return $currency . ' ' . number_format((float)$val, 2);
        if ($key === 'is_active') return $val ? 'Active' : 'Inactive';
        if ($key === 'is_compulsory') return $val ? 'Yes' : 'No';
        if ($key === 'finance_category_id' || $key === 'fee_category_id') {
            $cat = \App\Models\FinanceCategory::find($val) ?? \App\Models\FeeCategory::find($val);
            return $cat ? $cat->name : $val;
        }
        if ($key === 'student_id' && is_numeric($val)) {
            $s = \App\Models\Student::find($val);
            return $s ? $s->full_name : $val;
        }
        if (in_array($key, ['payment_method', 'method'])) {
            return \App\Models\FinancePayment::PAYMENT_METHODS[$val] ?? ucfirst(str_replace('_', ' ', $val));
        }
        return $val;
    }

    $exportParams = array_filter([
        'action' => request('action'), 'user_id' => request('user_id'),
        'group' => request('group'), 'search' => request('search'),
        'from' => request('from'), 'to' => request('to'),
    ], fn($v) => $v !== null && $v !== '');

    $activeGroup = request('group', 'all');
@endphp

<div class="space-y-5">

    {{-- ── Header ─────────────────────────────────────────────── --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0"
                 style="background:linear-gradient(135deg,#059669,#047857)">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-lg font-extrabold text-gray-900 dark:text-white">Activity Log</h1>
                <p class="text-[11px] text-gray-400">Finance audit trail</p>
            </div>
        </div>
        <div class="flex items-center gap-1.5">
            <a href="{{ route('admin.finance.activity-log.export.excel') }}?{{ http_build_query($exportParams) }}"
               class="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg border shadow-sm" style="background:#f0fdf4;border-color:#bbf7d0;color:#059669">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>Excel</a>
            <a href="{{ route('admin.finance.activity-log.export.pdf') }}?{{ http_build_query($exportParams) }}"
               class="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg border shadow-sm" style="background:#fff7ed;border-color:#fed7aa;color:#ea580c">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>PDF</a>
            <a href="{{ route('admin.finance.index') }}"
               class="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-400">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>Finance</a>
        </div>
    </div>

    {{-- ── Summary Stats ──────────────────────────────────────── --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3.5">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gray-100 dark:bg-gray-700/50 flex items-center justify-center">
                    <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <p class="text-lg font-black text-gray-900 dark:text-white leading-none">{{ number_format($stats['total']) }}</p>
                    <p class="text-[10px] text-gray-400 mt-0.5">Total Events</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3.5">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <p class="text-lg font-black text-emerald-600 dark:text-emerald-400 leading-none">{{ $stats['payments'] }}</p>
                    <p class="text-[10px] text-gray-400 mt-0.5">Payments &middot; {{ $currency }} {{ number_format($stats['pay_amt'], 0) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3.5">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 flex items-center justify-center">
                    <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
                <div>
                    <p class="text-lg font-black text-orange-600 dark:text-orange-400 leading-none">{{ $stats['expenses'] }}</p>
                    <p class="text-[10px] text-gray-400 mt-0.5">Expenses &middot; {{ $currency }} {{ number_format($stats['exp_amt'], 0) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3.5">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-900/20 flex items-center justify-center">
                    <svg class="w-4 h-4 text-red-500 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636"/></svg>
                </div>
                <div>
                    <p class="text-lg font-black text-red-500 dark:text-red-400 leading-none">{{ $stats['voids'] }}</p>
                    <p class="text-[10px] text-gray-400 mt-0.5">Voided &middot; {{ $currency }} {{ number_format($stats['void_amt'], 0) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Filter Bar ─────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
        <form method="GET" class="p-3 space-y-3">
            {{-- Action group pills --}}
            <div class="flex items-center gap-1.5 flex-wrap">
                @foreach([
                    'all'      => ['All',      'gray',    $stats['total']],
                    'payments' => ['Payments',  'emerald', $stats['payments']],
                    'expenses' => ['Expenses',  'orange',  $stats['expenses']],
                    'voids'    => ['Voids',     'red',     $stats['voids']],
                    'changes'  => ['Changes',   'blue',    $stats['total'] - $stats['payments'] - $stats['expenses'] - $stats['voids']],
                ] as $gKey => [$gLabel, $gColor, $gCount])
                <button type="submit" name="group" value="{{ $gKey }}"
                        class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-3 py-1.5 rounded-lg border transition-all
                        {{ $activeGroup === $gKey
                            ? 'bg-'.$gColor.'-50 dark:bg-'.$gColor.'-900/20 border-'.$gColor.'-300 dark:border-'.$gColor.'-500/30 text-'.$gColor.'-700 dark:text-'.$gColor.'-300 shadow-sm'
                            : 'border-gray-200 dark:border-gray-600 text-gray-400 dark:text-gray-500 hover:border-gray-300' }}">
                    {{ $gLabel }}
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full leading-none
                        {{ $activeGroup === $gKey
                            ? 'bg-'.$gColor.'-100 dark:bg-'.$gColor.'-900/30 text-'.$gColor.'-600 dark:text-'.$gColor.'-400'
                            : 'bg-gray-100 dark:bg-gray-700 text-gray-400' }}">{{ $gCount }}</span>
                </button>
                @endforeach
                {{-- Preserve other filters --}}
                @if(request('user_id'))<input type="hidden" name="user_id" value="{{ request('user_id') }}">@endif
                @if(request('from'))<input type="hidden" name="from" value="{{ request('from') }}">@endif
                @if(request('to'))<input type="hidden" name="to" value="{{ request('to') }}">@endif
                @if(request('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
            </div>

            {{-- Search + filters row --}}
            <div class="flex items-center gap-2 flex-wrap">
                <div class="relative flex-1 min-w-[200px]">
                    <svg class="w-3.5 h-3.5 text-gray-300 dark:text-gray-600 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search receipt, payer, user..."
                           class="w-full h-9 pl-9 pr-3 text-xs border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-900/50 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white dark:focus:bg-gray-800"
                           onchange="this.form.submit()">
                </div>
                <select name="user_id" class="h-9 text-xs border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 px-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500" onchange="this.form.submit()">
                    <option value="">All Users</option>
                    @foreach($users as $u)
                    <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="from" value="{{ request('from') }}" class="h-9 text-xs border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 px-2.5" onchange="this.form.submit()" title="From date">
                <input type="date" name="to" value="{{ request('to') }}" class="h-9 text-xs border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 px-2.5" onchange="this.form.submit()" title="To date">
                @if(request()->hasAny(['search', 'user_id', 'from', 'to', 'group']))
                <a href="{{ route('admin.finance.activity-log') }}" class="h-9 flex items-center px-2.5 text-[10px] font-semibold text-gray-400 hover:text-red-500 transition-colors" title="Clear filters">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </a>
                @endif
                <input type="hidden" name="group" value="{{ $activeGroup }}">
            </div>
        </form>
    </div>

    {{-- ── Timeline ───────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden"
         x-data="{ openId: null }">
        @forelse($logs as $log)
        @php
            $meta    = $actionLabels[$log->action] ?? [Str::title(str_replace(['finance.', '_'], ['', ' '], $log->action)), 'gray'];
            $label   = $meta[0];
            $color   = $meta[1];
            $iconCls = $colorClasses[$color][0] ?? $colorClasses['gray'][0];
            $icon    = $iconPaths[$color] ?? $iconPaths['gray'];
            $new     = $log->new_values ?? [];
            $old     = $log->old_values ?? [];
            $hasDetail = in_array($log->action, $detailActions) && (!empty($new) || !empty($old));
            $amount  = $new['amount'] ?? $old['amount'] ?? null;
            $isIncome = in_array($log->action, ['finance.payment_recorded', 'finance.online_payment']);
            $isExpense = $log->action === 'finance.expense_recorded';
            $isVoid  = in_array($log->action, ['finance.payment_voided', 'finance.bulk_void']);
        @endphp
        <div class="border-b border-gray-50 dark:border-white/[0.03] last:border-b-0">
            <div class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50/60 dark:hover:bg-white/[0.015] transition-colors {{ $hasDetail ? 'cursor-pointer' : '' }}"
                 @if($hasDetail) @click="openId = openId === {{ $log->id }} ? null : {{ $log->id }}" @endif>

                {{-- Timeline icon with connector --}}
                <div class="relative flex flex-col items-center flex-shrink-0 self-stretch">
                    <div class="w-7 h-7 rounded-lg flex items-center justify-center {{ $iconCls }} z-10">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    </div>
                    <div class="w-px flex-1 bg-gray-100 dark:bg-gray-700/50 mt-1"></div>
                </div>

                {{-- Content --}}
                <div class="flex-1 min-w-0 flex items-center gap-2 flex-wrap">
                    <span class="text-[12px] font-bold text-gray-800 dark:text-white">{{ $label }}</span>
                    @if($log->user)
                    <span class="inline-flex items-center gap-1 text-[10px] font-medium text-gray-400 dark:text-gray-500">
                        <span class="w-4 h-4 rounded-full flex items-center justify-center text-[8px] font-bold text-white flex-shrink-0"
                              style="background:linear-gradient(135deg,#6366f1,#8b5cf6)">{{ strtoupper(substr($log->user->name, 0, 1)) }}</span>
                        {{ $log->user->name }}
                    </span>
                    @endif
                    @if($log->description)
                    <span class="text-[10px] text-gray-300 dark:text-gray-600 hidden sm:inline">&middot;</span>
                    <span class="text-[10px] text-gray-400 dark:text-gray-500 truncate max-w-[200px] hidden sm:inline">{{ Str::limit($log->description, 50) }}</span>
                    @endif
                </div>

                {{-- Amount badge (inline) --}}
                @if($amount && is_numeric($amount))
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-md flex-shrink-0
                    {{ $isIncome ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400' : '' }}
                    {{ $isExpense ? 'bg-orange-50 text-orange-600 dark:bg-orange-900/20 dark:text-orange-400' : '' }}
                    {{ $isVoid ? 'bg-red-50 text-red-500 dark:bg-red-900/20 dark:text-red-400' : '' }}
                    {{ !$isIncome && !$isExpense && !$isVoid ? 'bg-gray-100 text-gray-500 dark:bg-gray-700/50 dark:text-gray-400' : '' }}">
                    {{ $isVoid ? '-' : ($isExpense ? '-' : '+') }}{{ $currency }} {{ number_format((float)$amount, 2) }}
                </span>
                @endif

                {{-- Timestamp --}}
                <div class="text-right flex-shrink-0 hidden sm:block">
                    <p class="text-[10px] font-medium text-gray-400 dark:text-gray-500">{{ $log->created_at->format('d M, H:i') }}</p>
                    <p class="text-[9px] text-gray-300 dark:text-gray-600">{{ $log->created_at->diffForHumans() }}</p>
                </div>

                @if($hasDetail)
                <svg class="w-3.5 h-3.5 text-gray-300 dark:text-gray-600 transition-transform duration-200 flex-shrink-0"
                     :class="openId === {{ $log->id }} ? 'rotate-180' : ''"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                @endif
            </div>

            {{-- Expandable detail --}}
            @if($hasDetail)
            <div x-show="openId === {{ $log->id }}" x-cloak x-transition.duration.150ms class="px-4 pb-3">
                <div class="ml-10 bg-gray-50 dark:bg-gray-900/40 rounded-lg p-3 space-y-1.5 border border-gray-100 dark:border-gray-700/50">
                    @if(!empty($old) && !empty($new))
                        @foreach($new as $key => $val)
                            @if(($old[$key] ?? null) !== $val && !str_starts_with($key, '_') && isset($fieldLabels[$key]))
                            <div class="flex items-center gap-2 text-xs">
                                <span class="text-gray-400 dark:text-gray-500 w-24 flex-shrink-0 font-semibold">{{ $fieldLabels[$key] }}</span>
                                @if(isset($old[$key]))
                                <span class="text-red-400/80 line-through text-[11px]">{{ formatAuditValue($key, $old[$key], $currency) }}</span>
                                <svg class="w-3 h-3 text-gray-300 dark:text-gray-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                @endif
                                <span class="text-emerald-600 dark:text-emerald-400 font-bold text-[11px]">{{ formatAuditValue($key, $val, $currency) }}</span>
                            </div>
                            @endif
                        @endforeach
                    @elseif(!empty($new))
                        @foreach($new as $key => $val)
                            @if(!str_starts_with($key, '_') && isset($fieldLabels[$key]))
                            <div class="flex items-center gap-2 text-xs">
                                <span class="text-gray-400 dark:text-gray-500 w-24 flex-shrink-0 font-semibold">{{ $fieldLabels[$key] }}</span>
                                <span class="text-gray-800 dark:text-gray-200 font-bold text-[11px]">{{ formatAuditValue($key, $val, $currency) }}</span>
                            </div>
                            @endif
                        @endforeach
                    @elseif(!empty($old))
                        @foreach($old as $key => $val)
                            @if(!str_starts_with($key, '_') && isset($fieldLabels[$key]))
                            <div class="flex items-center gap-2 text-xs">
                                <span class="text-gray-400 dark:text-gray-500 w-24 flex-shrink-0 font-semibold">{{ $fieldLabels[$key] }}</span>
                                <span class="text-red-500 font-bold text-[11px]">{{ formatAuditValue($key, $val, $currency) }}</span>
                            </div>
                            @endif
                        @endforeach
                    @endif
                </div>
            </div>
            @endif
        </div>
        @empty
        <div class="py-16 text-center">
            <div class="w-12 h-12 mx-auto mb-3 rounded-xl bg-gray-50 dark:bg-gray-700/30 flex items-center justify-center">
                <svg class="w-6 h-6 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <p class="text-sm font-semibold text-gray-400 dark:text-gray-500">No activity found</p>
            <p class="text-xs text-gray-300 dark:text-gray-600 mt-1">Try adjusting your filters or date range.</p>
        </div>
        @endforelse
    </div>

    @if($logs->hasPages())
    <div class="flex justify-center">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
