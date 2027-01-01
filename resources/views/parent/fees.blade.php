@extends('parent.layout')
@section('page_title', 'Fees')

@section('content')
<div class="space-y-5 max-w-4xl">

    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Fees</h1>
            <p class="text-sm text-slate-400 mt-0.5">{{ $student->full_name }}'s fee record</p>
        </div>
        <form method="GET" action="{{ route('parent.fees') }}">
            <select name="term_id" onchange="this.form.submit()"
                    class="px-3 py-2 border border-slate-200 rounded-xl text-sm bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                @foreach($terms as $t)
                <option value="{{ $t->id }}" {{ $selectedTerm?->id === $t->id ? 'selected' : '' }}>
                    {{ $t->name }} — {{ $t->academicYear?->name }}
                </option>
                @endforeach
            </select>
        </form>
    </div>

    @if(!$selectedTerm)
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-200 p-10 text-center text-slate-400">
        <p class="text-sm">No term available.</p>
    </div>
    @else

    {{-- ── Balance summary ── --}}
    @php $balance = $totalBilled - $totalPaid; @endphp
    <div class="grid grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-200 p-5 text-center shadow-sm">
            <p class="text-2xl font-extrabold text-slate-900">{{ school_currency() }} {{ number_format($totalBilled, 2) }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 mt-1">Total Billed</p>
        </div>
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-200 p-5 text-center shadow-sm">
            <p class="text-2xl font-extrabold text-emerald-600">{{ school_currency() }} {{ number_format($totalPaid, 2) }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 mt-1">Total Paid</p>
        </div>
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border {{ $balance > 0 ? 'border-red-200' : 'border-emerald-200' }} p-5 text-center shadow-sm">
            <p class="text-2xl font-extrabold {{ $balance > 0 ? 'text-red-500' : 'text-emerald-600' }}">
                {{ school_currency() }} {{ number_format(abs($balance), 2) }}
            </p>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 mt-1">
                {{ $balance > 0 ? 'Outstanding' : ($balance < 0 ? 'Overpaid' : 'Cleared') }}
            </p>
        </div>
    </div>

    @if($balance > 0)
    <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 rounded-2xl px-5 py-4 text-sm text-amber-800">
        <strong>{{ $student->full_name }}</strong> has an outstanding balance of
        <strong>{{ school_currency() }} {{ number_format($balance, 2) }}</strong> for {{ $selectedTerm->name }}.
        Please contact the finance office.
    </div>
    @elseif($totalBilled > 0)
    <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 rounded-2xl px-5 py-4 text-sm text-emerald-700">
        All fees for {{ $selectedTerm->name }} have been fully paid. Thank you!
    </div>
    @endif

    @include('partials.pta-dues', ['ptaAudience' => 'parent', 'ptaFlash' => true])

    {{-- Payment Plan Timeline --}}
    @if(isset($activePlan) && $activePlan)
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <p class="text-sm font-bold text-slate-800">Payment Plan</p>
                <p class="text-xs text-slate-400 mt-0.5">
                    {{ $activePlan->tranches->count() }} instalment(s) &middot;
                    {{ school_currency() }} {{ number_format($activePlan->paid_amount, 2) }} paid of {{ school_currency() }} {{ number_format($activePlan->total_amount, 2) }}
                </p>
            </div>
            <div class="text-right">
                <p class="text-xs font-bold text-amber-600">Active Plan</p>
                <p class="text-xs text-slate-400 mt-0.5">{{ $activePlan->progressPercent() }}% complete</p>
            </div>
        </div>

        {{-- Progress bar --}}
        <div class="px-5 pt-4 pb-3">
            <div class="h-2 bg-slate-100 rounded-full overflow-hidden mb-1">
                <div class="h-full {{ $activePlan->progressPercent() >= 100 ? 'bg-emerald-500' : 'bg-amber-400' }} rounded-full transition-all"
                     style="width:{{ $activePlan->progressPercent() }}%"></div>
            </div>
        </div>

        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-100">
                <tr>
                    <th class="px-5 py-2 text-left text-[11px] font-semibold text-slate-500 uppercase">#</th>
                    <th class="px-5 py-2 text-right text-[11px] font-semibold text-slate-500 uppercase">Amount</th>
                    <th class="px-5 py-2 text-center text-[11px] font-semibold text-slate-500 uppercase hidden sm:table-cell">Due Date</th>
                    <th class="px-5 py-2 text-center text-[11px] font-semibold text-slate-500 uppercase">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @foreach($activePlan->tranches as $tranche)
                @php $badge = $tranche->statusBadge(); @endphp
                <tr>
                    <td class="px-5 py-3 font-bold text-slate-500 text-xs">{{ $tranche->tranche_number }}</td>
                    <td class="px-5 py-3 text-right font-bold text-slate-800">{{ school_currency() }} {{ number_format($tranche->amount, 2) }}</td>
                    <td class="px-5 py-3 text-center text-xs text-slate-400 hidden sm:table-cell">
                        {{ $tranche->due_date->format('d M Y') }}
                        @if($tranche->isPaid()) <br><span class="text-emerald-500 text-[10px]">Paid {{ $tranche->paid_at?->format('d M Y') }}</span>@endif
                    </td>
                    <td class="px-5 py-3 text-center">
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                              style="background:{{ $badge['bg'] }};color:{{ $badge['color'] }}">
                            {{ $badge['label'] }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- ── Fee Schedule ── --}}
    @if($schedules->isNotEmpty())
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <p class="text-sm font-bold text-slate-800">Fee Schedule — {{ $selectedTerm->name }}</p>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-100">
                <tr>
                    <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-slate-500 uppercase">Fee Type</th>
                    <th class="px-5 py-2.5 text-right text-[11px] font-semibold text-slate-500 uppercase">Amount ({{ school_currency() }})</th>
                    <th class="px-5 py-2.5 text-center text-[11px] font-semibold text-slate-500 uppercase hidden sm:table-cell">Due Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @foreach($schedules as $sch)
                <tr>
                    <td class="px-5 py-3 font-medium text-slate-800">
                        {{ $sch->feeCategory?->name }}
                        @if($sch->feeCategory?->is_compulsory)
                        <span class="ml-1.5 text-[9px] font-bold text-red-500 uppercase">Required</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-right font-bold text-slate-900">{{ number_format($sch->amount, 2) }}</td>
                    <td class="px-5 py-3 text-center text-xs text-slate-400 hidden sm:table-cell">
                        {{ $sch->due_date?->format('d M Y') ?? '—' }}
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-slate-50 border-t border-slate-200">
                <tr>
                    <td class="px-5 py-3 font-bold text-slate-800">Total</td>
                    <td class="px-5 py-3 text-right font-bold text-slate-900">{{ number_format($totalBilled, 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @elseif($student->class_id)
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-200 p-8 text-center shadow-sm">
        <p class="text-sm text-slate-400">No fee schedule has been set for {{ $selectedTerm->name }} yet.</p>
    </div>
    @endif

    {{-- ── Payment History ── --}}
    @if($payments->isNotEmpty())
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <p class="text-sm font-bold text-slate-800">Payment History</p>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-100">
                <tr>
                    <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-slate-500 uppercase">Date</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-slate-500 uppercase">Receipt</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-slate-500 uppercase hidden sm:table-cell">Method</th>
                    <th class="px-5 py-2.5 text-right text-[11px] font-semibold text-slate-500 uppercase">Amount ({{ school_currency() }})</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @foreach($payments as $pay)
                <tr>
                    <td class="px-5 py-3 text-slate-600">{{ $pay->payment_date->format('d M Y') }}</td>
                    <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $pay->receipt_number }}</td>
                    <td class="px-5 py-3 text-slate-500 text-xs capitalize hidden sm:table-cell">
                        {{ str_replace('_', ' ', $pay->payment_method) }}
                    </td>
                    <td class="px-5 py-3 text-right font-bold text-emerald-600">{{ number_format($pay->amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-slate-50 border-t border-slate-200">
                <tr>
                    <td colspan="3" class="px-5 py-3 font-bold text-slate-800">Total Paid</td>
                    <td class="px-5 py-3 text-right font-bold text-emerald-600">{{ number_format($totalPaid, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @elseif($totalBilled > 0)
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-200 p-8 text-center shadow-sm">
        <p class="text-sm text-slate-400">No payments have been recorded for {{ $selectedTerm->name }} yet.</p>
    </div>
    @endif

    @endif {{-- end selectedTerm guard --}}
</div>
@endsection

