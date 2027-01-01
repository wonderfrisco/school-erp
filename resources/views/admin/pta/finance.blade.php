@extends('layouts.app')
@section('page_title', 'PTA Finance')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Finance</span>@endsection

@include('admin.pta._styles')

@php
    $cur      = school_currency();
    $money    = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $initials = fn ($n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($n) => 'hsl('.(crc32((string) $n) % 360).' 62% 42%)';
    $owed     = max(0, $totalTarget - $totalIncome);
    $pct      = $totalTarget > 0 ? (int) round($totalIncome / $totalTarget * 100) : 0;
    $cnt      = fn ($s) => (int) ($byStatus[$s]->c ?? 0);
    $allCnt   = $cnt('unpaid') + $cnt('partial') + $cnt('paid');
    $stUrl    = fn ($s) => route('admin.pta.finance', array_filter(['status' => $s, 'q' => $q, 'bill' => $bill, 'meeting' => $fineMeeting?->id]));
    $peak     = max($trend->max('in'), $trend->max('out'), 1);
    $catMax   = max($byCategory->max() ?? 0, 1);
    $duePill  = ['paid' => 'p-active', 'partial' => 'p-never', 'unpaid' => 'p-red'];
    $expPill  = ['approved' => 'p-active', 'pending' => 'p-never', 'rejected' => 'p-red'];
    $budPill  = ['approved' => 'p-active', 'proposed' => 'p-never', 'rejected' => 'p-red'];
    $canCollect = auth()->user()->canAny(['manage_pta', 'collect_pta_dues']);
    $ledger   = app(\App\Services\PtaPaymentLedger::class);
    $categories = $expenses->pluck('category')->merge($budgets->pluck('category'))->merge(['Stationery', 'Repairs', 'Construction', 'Transport', 'Refreshments', 'Welfare'])->filter()->unique()->take(10)->values();
@endphp

@section('content')
<div class="ax" x-data="{ showDue: false, showExpense: false, showBudget: false, pay: null, reject: null, rev: null }"
     @keydown.escape.window="showDue = false; showExpense = false; showBudget = false; pay = null; reject = null; rev = null">

<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA</div>
        <h1 class="ax-title">Finance</h1>
        <div class="ax-head-sub">Dues, spending, budgets and approvals @if($term) · <b>{{ $term->name }}</b>@endif</div>
    </div>
    <div class="ax-tools">
        <button type="button" class="ax-tb" @click="showBudget = true">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>Propose budget
        </button>
        <button type="button" class="ax-tb" @click="showExpense = true">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>Record expense
        </button>
        @if($canCollect)
        <a href="{{ route('admin.pta.money-log') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>Money log
        </a>
        @endif
        <a href="{{ route('admin.pta.collections') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>Who owes, by group
        </a>
        <a href="{{ route('admin.pta.follow-ups') }}" class="ax-tb" title="Parents who keep owing">Follow-up</a>
        <a href="{{ route('admin.pta.fines.report') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>Fines report
        </a>
        <a href="{{ route('admin.pta.bulk-dues') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>Bill dues
        </a>
        <button type="button" class="ax-tb ax-tb-primary" @click="showDue = true">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Record a due
        </button>
    </div>
</div>

@include('admin.pta._nav')

@if(session('pta_receipt'))
<div class="ax-card" style="margin-bottom:14px;padding:12px 16px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;border-color:color-mix(in srgb,var(--ax-green) 40%,var(--ax-border))">
    <span style="font-size:13px;font-weight:600;flex:1">Payment saved. Print a receipt for the parent?</span>
    <a href="{{ session('pta_receipt') }}" target="_blank" class="ax-tb ax-tb-primary ax-tb-sm">Print receipt</a>
</div>
@endif

<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Dues collected</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($totalIncome) }}</div>
        <div class="ax-meter"><span style="width: {{ min(100, $pct) }}%"></span></div>
        <div class="ax-kpi-f">{{ $pct }}% of {{ $money($totalTarget) }} billed @if($online->n) · <a href="#online-payments" class="ax-link">{{ $money($online->total) }} online</a>@endif</div>
    </div>
    <a href="{{ $stUrl('unpaid') }}" class="ax-kpi">
        <div class="ax-kpi-l">Still owed</div>
        <div class="ax-kpi-v" style="font-size:23px;{{ $owed > 0 ? 'color:var(--ax-red)' : '' }}">{{ $money($owed) }}</div>
        <div class="ax-kpi-f">{{ number_format($cnt('unpaid') + $cnt('partial')) }} bills not fully paid</div>
    </a>
    <a href="{{ route('admin.pta.donations') }}" class="ax-kpi">
        <div class="ax-kpi-l">Donations</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($donationsTotal) }}</div>
        <div class="ax-kpi-f">All time</div>
    </a>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Spent</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($totalExpense) }}</div>
        <div class="ax-kpi-f">Approved and pending expenses</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Balance</div>
        <div class="ax-kpi-v" style="font-size:23px;{{ $balance < 0 ? 'color:var(--ax-red)' : 'color:var(--ax-green)' }}">{{ $money($balance) }}</div>
        <div class="ax-kpi-f">Dues + donations − spending</div>
    </div>
</div>

@if($pendingExpenses->isNotEmpty())
<section class="ax-card" id="approvals" style="margin-bottom:16px;border-color:color-mix(in srgb,var(--ax-amber) 40%,var(--ax-border))">
    <div class="ax-card-h">
        <div><div class="ax-card-t">Waiting for approval</div><div class="ax-card-s">{{ $pendingExpenses->count() }} {{ Str::plural('expense', $pendingExpenses->count()) }} · {{ $money($pendingExpenses->sum('amount')) }}</div></div>
    </div>
    <div class="ax-card-b" style="padding-top:0">
        @foreach($pendingExpenses as $e)
        <div class="pt-row" style="flex-wrap:wrap">
            <div class="min-w-0 flex-1">
                <div class="pt-row-t">{{ $e->description ?: $e->category }}</div>
                <div class="pt-row-s">{{ $e->category }} · {{ $e->expense_date->format('j M Y') }}@if($e->project) · {{ $e->project->name }}@endif</div>
            </div>
            <span class="pt-amt">{{ $money($e->amount) }}</span>
            <div style="display:flex;gap:6px">
                <button type="button" class="ax-tb ax-tb-sm" @click="reject = @js(['url' => route('admin.pta.expenses.approve', $e), 'name' => $e->description ?: $e->category])">Reject</button>
                <form method="POST" action="{{ route('admin.pta.expenses.approve', $e) }}">@csrf @method('PUT')
                    <input type="hidden" name="approval_status" value="approved">
                    <button type="submit" class="ax-tb ax-tb-sm ax-tb-primary">Approve</button>
                </form>
            </div>
        </div>
        @endforeach
    </div>
</section>
@endif

<div class="ax-grid ax-g-main">
<section class="ax-card" style="overflow:hidden">
    <div class="ax-card-h"><div><div class="ax-card-t">Dues</div><div class="ax-card-s">Unpaid bills first.{{ $canCollect ? ' Click a bill to record a payment.' : '' }}</div></div></div>
    <div class="ax-views" style="padding:0 14px;margin-bottom:10px">
        <a href="{{ $stUrl(null) }}" class="ax-view {{ ! $status ? 'on' : '' }}">All <b>{{ number_format($allCnt) }}</b></a>
        <a href="{{ $stUrl('unpaid') }}" class="ax-view {{ $status === 'unpaid' ? 'on' : ($cnt('unpaid') ? 'warn' : '') }}">Unpaid <b>{{ number_format($cnt('unpaid')) }}</b></a>
        <a href="{{ $stUrl('partial') }}" class="ax-view {{ $status === 'partial' ? 'on' : '' }}">Part paid <b>{{ number_format($cnt('partial')) }}</b></a>
        <a href="{{ $stUrl('paid') }}" class="ax-view {{ $status === 'paid' ? 'on' : '' }}">Paid <b>{{ number_format($cnt('paid')) }}</b></a>
    </div>
    <form method="GET" action="{{ route('admin.pta.finance') }}" class="ax-bar" style="border-top:1px solid var(--ax-border)">
        @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        @if($fineMeeting)<input type="hidden" name="meeting" value="{{ $fineMeeting->id }}">@endif
        <label class="ax-in">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
            <input type="search" name="q" value="{{ $q }}" placeholder="Search member name or phone" aria-label="Search dues">
        </label>
        <select name="bill" class="ax-sel {{ $bill ? 'on' : '' }}" aria-label="Kind of bill" onchange="this.form.submit()">
            <option value="">Dues and fines</option>
            <option value="dues" @selected($bill === 'dues')>Dues only</option>
            <option value="fines" @selected($bill === 'fines')>Meeting fines only</option>
            <option value="arrears" @selected($bill === 'arrears')>Arrears from earlier terms</option>
        </select>
        <button type="submit" class="ax-tb">Search</button>
        @if($q !== '' || $bill)<a href="{{ route('admin.pta.finance', array_filter(['status' => $status])) }}" class="ax-link" style="font-size:12.5px">Clear</a>@endif
        @if($fineMeeting)<div class="pt-help" style="flex-basis:100%;margin:0">Fines for <b>{{ $fineMeeting->title }}</b>, {{ $fineMeeting->meeting_date->format('j M Y') }}. <a href="{{ route('admin.pta.finance', ['bill' => 'fines']) }}" class="ax-link">All fines</a></div>@endif
    </form>

    @if($dues->isEmpty())
    <div class="pt-none">
        <b>{{ $q !== '' || $status ? 'No bills match' : 'No dues billed yet' }}</b>
        @if($q === '' && ! $status)Bill every member for the term in one step from <a href="{{ route('admin.pta.bulk-dues') }}" class="ax-link">Bill dues</a>.@endif
    </div>
    @else
    <div style="overflow-x:auto">
    <table class="ax-table">
        <thead><tr><th>Member</th><th>Paid</th><th>Balance</th><th class="h-lg">Status</th><th class="c-act"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        @foreach($dues as $d)
        @php $name = $d->member?->user?->name ?? 'Unknown member'; $bal = $d->balance(); $p = $d->amount > 0 ? min(100, $d->paid_amount / $d->amount * 100) : 100; @endphp
        <tr @if($bal > 0 && $canCollect) @click="pay = @js(['url' => route('admin.pta.dues.pay', $d), 'name' => $name, 'bal' => round($bal, 2), 'owed' => round((float) ($owedBy[$d->member_id] ?? $bal), 2)])" @else style="cursor:default" @endif>
            <td>
                <div class="ax-person">
                    <span class="ax-av" style="--h: {{ $hue($name) }};width:32px;height:32px;font-size:11.5px;border-radius:9px">{{ $initials($name) }}</span>
                    <div class="min-w-0"><div class="ax-name" style="white-space:nowrap">{{ $name }}</div><div class="ax-meta">{{ $d->member?->user?->phone ?: 'No phone' }}· {{ $d->name() }}@if($d->isArrears($term?->id)) · <span style="color:var(--ax-red);font-weight:700">Arrears</span>@endif @if($d->payment_method === 'online')· <span title="Paid online{{ $d->payment_reference ? ', receipt '.$d->payment_reference : '' }}" style="color:var(--ax-green);font-weight:700">Online</span>@endif</div></div>
                </div>
            </td>
            <td style="min-width:120px">
                <div style="font-size:12.5px;font-variant-numeric:tabular-nums;white-space:nowrap"><b>{{ $money($d->paid_amount) }}</b> <span style="color:var(--ax-faint)">of {{ $money($d->amount) }}</span></div>
                <div class="pt-pb" style="margin-top:5px"><span style="width: {{ $p }}%;{{ $p >= 100 ? 'background:var(--ax-green)' : '' }}"></span></div>
            </td>
            <td><span class="pt-amt" style="{{ $bal > 0 ? 'color:var(--ax-red)' : 'color:var(--ax-faint)' }}">{{ $bal > 0 ? $money($bal) : '—' }}</span></td>
            <td class="h-lg">@if($d->isWaived())<span class="ax-pill p-none" title="{{ $d->waive_reason ? 'Waived: '.$d->waive_reason : 'Waived' }}{{ $d->waived_at ? ', '.$d->waived_at->format('j M') : '' }}"><i></i>Waived {{ $money($d->waived_amount) }}</span>@else<span class="ax-pill {{ $duePill[$d->status] ?? 'p-none' }}"><i></i>{{ $d->status === 'partial' ? 'Part paid' : ucfirst($d->status) }}</span>@endif</td>
            <td class="c-act" @click.stop>
                @if($bal > 0 && $canCollect)
                <button type="button" class="ax-tb ax-tb-sm" @click="pay = @js(['url' => route('admin.pta.dues.pay', $d), 'name' => $name, 'bal' => round($bal, 2), 'owed' => round((float) ($owedBy[$d->member_id] ?? $bal), 2)])">Record</button>
                @endif
                @can('manage_pta')
                @if($d->paid_amount <= 0 && ! $d->isWaived())
                @if($d->fine)
                <form method="POST" action="{{ route('admin.pta.dues.waive', $d) }}" style="display:inline" onsubmit="const r = prompt(@js('Waive this '.strtolower(\App\Services\PtaFineService::KINDS[$d->fine] ?? '').' fine for '.$name.'? Reason (optional):'), ''); if (r === null) return false; this.reason.value = r; return true;">
                    @csrf @method('DELETE')<input type="hidden" name="reason">
                    <button type="submit" class="ax-tb ax-tb-sm" title="Let the parent off this fine; it stays on record as waived">Waive</button>
                </form>
                @else
                <form method="POST" action="{{ route('admin.pta.dues.cancel', $d) }}" style="display:inline" onsubmit="return confirm(@js('Cancel this bill for '.$name.'? It is removed from their dues.'))">
                    @csrf @method('DELETE')
                    <button type="submit" class="ax-tb ax-tb-sm" title="Remove this bill (nothing has been paid on it)">Cancel</button>
                </form>
                @endif
                @endif
                @endcan
            </td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @if($dues->hasPages())<div class="ax-pager"><span>Page {{ $dues->currentPage() }} of {{ $dues->lastPage() }}</span>{{ $dues->links() }}</div>@endif
    @endif
</section>

<div class="pt-stack" style="gap:16px">
    @if($payUrl)
    <section class="ax-card" id="pay-qr" x-data="{ copied: false }">
        <div class="ax-card-h"><div><div class="ax-card-t">Pay by QR code</div><div class="ax-card-s">Parents scan, confirm their phone by SMS code and pay. No portal sign-in</div></div></div>
        <div class="ax-card-b" style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;padding-top:0">
            <div style="width:120px;height:120px;flex-shrink:0;background:#fff;padding:6px;border-radius:12px;border:1px solid var(--ax-border)">{!! str_replace('<svg ', '<svg style="width:100%;height:100%" ', $payQr) !!}</div>
            <div class="min-w-0 flex-1" style="display:flex;flex-direction:column;gap:8px">
                <a href="{{ route('admin.pta.pay-poster') }}" target="_blank" class="ax-tb ax-tb-primary" style="justify-content:center">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>Poster to print or project
                </a>
                <button type="button" class="ax-tb" style="justify-content:center" @click="navigator.clipboard.writeText(@js($payUrl)); copied = true; setTimeout(() => copied = false, 1800)" x-text="copied ? 'Link copied' : 'Copy link'">Copy link</button>
                @can('manage_pta')
                <form method="POST" action="{{ route('admin.pta.pay-link') }}" onsubmit="return confirm('Make a new link? QR posters already printed will stop working.')">@csrf
                    <button type="submit" class="ax-link" style="font-size:12px;background:none;border:0;padding:0;cursor:pointer">Make a new link</button>
                </form>
                @endcan
            </div>
        </div>
    </section>
    @endif

    @if($plans['count'])
    <section class="ax-card" id="instalments">
        <div class="ax-card-h">
            <div><div class="ax-card-t">Instalment plans</div><div class="ax-card-s">{{ number_format($plans['count']) }} active @if($plans['overdue'])· <b style="color:var(--ax-red)">{{ $plans['overdue'] }} behind</b>@endif</div></div>
        </div>
        <div class="ax-card-b" style="padding-top:0">
            @foreach($plans['rows'] as $row)
            @php $pp = $row['progress']; $who = $row['plan']->member?->user?->name ?? 'A parent'; @endphp
            <div class="pt-row">
                <span class="ax-av" style="--h: {{ $hue($who) }}">{{ $initials($who) }}</span>
                <div class="min-w-0 flex-1">
                    <div class="pt-row-t" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $who }}</div>
                    <div class="pt-row-s">@if($pp['overdue'] > 0)<b style="color:var(--ax-red)">{{ $money($pp['overdue']) }} overdue</b>@elseif($pp['next'])Next {{ $money($pp['next']['short']) }} on {{ $pp['next']['date']->format('j M') }}@endif · {{ $pp['pct'] }}% paid</div>
                </div>
                <span class="pt-amt">{{ $money($pp['left']) }}</span>
            </div>
            @endforeach
        </div>
    </section>
    @endif

    <section class="ax-card" id="online-payments">
        <div class="ax-card-h">
            <div><div class="ax-card-t">Latest payments</div><div class="ax-card-s">
                At the office and online @if($online->n) · {{ $money($online->total) }} came in online @endif
            </div></div>
            @if($canCollect)<a href="{{ route('admin.pta.payments') }}" class="ax-link">All payments</a>@endif
        </div>
        <div class="ax-card-b" style="padding-top:0">
            @forelse($latestPayments as $op)
            @php
                $who = $op->member?->user?->name ?? 'A parent';
                $how = $op->isOnline() ? (['mobile_money' => 'Mobile money', 'card' => 'Card', 'bank' => 'Bank', 'bank_transfer' => 'Bank transfer', 'ussd' => 'USSD'][$op->channel] ?? 'Online') : $op->methodLabel();
            @endphp
            <div class="pt-row" style="{{ $op->isReversed() ? 'opacity:.6' : '' }}">
                <span class="ax-av" style="--h: {{ $hue($who) }}">{{ $initials($who) }}</span>
                <div class="min-w-0 flex-1">
                    <div class="pt-row-t" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $who }}</div>
                    <div class="pt-row-s">
                        @if($op->status === 'pending')
                        Waiting for Paystack · started {{ $op->created_at->diffForHumans() }}
                        @else
                        @if($canCollect)<a href="{{ route('admin.pta.payments.receipt', $op) }}" target="_blank" class="ax-link">{{ $op->receipt_number }}</a>@else{{ $op->receipt_number }}@endif · {{ $how }} · {{ $op->paid_at?->format('j M, g:ia') }}
                        @if($op->isReversed())· <b style="color:var(--ax-red)">Reversed</b>@elseif((float) $op->applied_amount < (float) $op->amount)<span style="color:var(--ax-red)"> · {{ $money($op->amount - $op->applied_amount) }} more than owed</span>@endif
                        @endif
                    </div>
                </div>
                <span class="pt-amt" style="color:{{ $op->status === 'success' ? 'var(--ax-green)' : 'var(--ax-faint)' }};{{ $op->isReversed() ? 'text-decoration:line-through' : '' }}">{{ $money($op->amount) }}</span>
                @if($op->status === 'pending')
                @can('manage_pta')
                <form method="POST" action="{{ route('admin.pta.online-payments.check', $op) }}">@csrf
                    <button type="submit" class="ax-tb ax-tb-sm" title="Ask Paystack whether this was paid">Check</button>
                </form>
                @endcan
                @elseif($ledger->canReverse(auth()->user(), $op))
                <button type="button" class="ax-ib" title="Reverse this payment" aria-label="Reverse this payment" @click="rev = @js(['url' => route('admin.pta.payments.reverse', $op), 'receipt' => $op->receipt_number, 'name' => $who, 'amount' => $money($op->amount), 'online' => $op->isOnline()])"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg></button>
                @endif
            </div>
            @empty
            <div class="pt-help" style="padding:10px 0 4px">No payments yet. Record one by clicking a bill, or parents pay online from the parent portal.</div>
            @endforelse
        </div>
    </section>

    <section class="ax-card">
        <div class="ax-card-h">
            <div><div class="ax-card-t">Last 6 months</div><div class="ax-card-s">Money in and spending by month</div></div>
            <div class="pt-key"><span><i style="background:var(--ax-accent)"></i>In</span><span><i style="background:#f59e0b"></i>Spent</span></div>
        </div>
        <div class="ax-card-b">
            <div class="pt-bars" style="height:130px">
                @foreach($trend as $m)
                <div class="pt-bar">
                    <span class="a" style="height: {{ $m['in'] / $peak * 100 }}%"></span>
                    <span class="b" style="height: {{ $m['out'] / $peak * 100 }}%"></span>
                    <div class="ax-tip"><b>{{ $m['full'] }}</b><br>In {{ $money($m['in']) }}<br>Spent {{ $money($m['out']) }}</div>
                </div>
                @endforeach
            </div>
            <div class="pt-xl">@foreach($trend as $m)<span class="{{ $m['now'] ? 'now' : '' }}">{{ $m['label'] }}</span>@endforeach</div>
        </div>
    </section>

    <section class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">Spending by category</div><div class="ax-card-s">Rejected expenses are left out</div></div></div>
        <div class="ax-card-b" style="padding-top:2px">
            @forelse($byCategory->take(6) as $cat => $amt)
            <div style="padding:7px 0">
                <div style="display:flex;justify-content:space-between;font-size:12.8px;margin-bottom:5px"><span style="font-weight:600">{{ $cat }}</span><span class="pt-amt" style="font-weight:700">{{ $money($amt) }}</span></div>
                <div class="pt-pb"><span style="width: {{ $amt / $catMax * 100 }}%"></span></div>
            </div>
            @empty
            <div class="ax-empty">No spending recorded yet.</div>
            @endforelse
        </div>
    </section>

    <section class="ax-card" id="budgets">
        <div class="ax-card-h">
            <div><div class="ax-card-t">Budgets</div><div class="ax-card-s">Proposed amounts wait for a decision</div></div>
            <button type="button" class="ax-link" style="background:none;border:0;cursor:pointer" @click="showBudget = true">+ Propose</button>
        </div>
        <div class="ax-card-b" style="padding-top:0">
            @forelse($budgets as $b)
            @php $used = $b->usedPct(); @endphp
            <div class="pt-row" style="flex-direction:column;align-items:stretch;gap:7px">
                <div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start">
                    <div class="min-w-0"><div class="pt-row-t">{{ $b->category }}</div>@if($b->notes)<div class="pt-row-s">{{ Str::limit($b->notes, 70) }}</div>@endif</div>
                    <span class="ax-pill {{ $budPill[$b->status] ?? 'p-none' }}" style="height:20px;font-size:10.5px;flex-shrink:0">{{ ucfirst($b->status) }}</span>
                </div>
                @if($b->status === 'approved')
                <div class="pt-pb"><span style="width: {{ min(100, $used) }}%;{{ $used > 100 ? 'background:var(--ax-red)' : '' }}"></span></div>
                <div class="pt-row-s" style="margin:0">{{ $money($b->spent) }} spent of {{ $money($b->approved) }} approved @if($used > 100) · <b style="color:var(--ax-red)">over by {{ $money($b->spent - $b->approved) }}</b>@endif</div>
                @elseif($b->status === 'proposed')
                <form method="POST" action="{{ route('admin.pta.budgets.approve', $b) }}" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
                    @csrf @method('PUT')
                    <span class="pt-row-s" style="margin:0">Proposed {{ $money($b->proposed) }}. Approve</span>
                    <input type="number" name="approved" value="{{ $b->proposed }}" step="0.01" min="0" class="pt-fi" style="width:96px;height:32px" aria-label="Amount to approve">
                    <button type="submit" name="status" value="approved" class="ax-tb ax-tb-sm ax-tb-primary">Approve</button>
                    <button type="submit" name="status" value="rejected" class="ax-tb ax-tb-sm">Reject</button>
                </form>
                @else
                <div class="pt-row-s" style="margin:0">Proposed {{ $money($b->proposed) }}</div>
                @endif
            </div>
            @empty
            <div class="ax-empty">No budget lines yet. Propose one for each area the PTA plans to spend on.</div>
            @endforelse
        </div>
    </section>
</div>
</div>

<section class="ax-card" style="margin-top:16px;overflow:hidden">
    <div class="ax-card-h">
        <div><div class="ax-card-t">Expenses</div><div class="ax-card-s">{{ $expenses->count() }} recorded · {{ $money($totalExpense) }} counted</div></div>
        <button type="button" class="ax-link" style="background:none;border:0;cursor:pointer" @click="showExpense = true">+ Record expense</button>
    </div>
    @if($expenses->isEmpty())
    <div class="pt-none" style="padding:24px">No expenses recorded yet.</div>
    @else
    <div style="overflow-x:auto">
    <table class="ax-table">
        <thead><tr><th>Expense</th><th class="h-md">Category</th><th class="h-lg">Project</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
        @foreach($expenses->take(50) as $e)
        <tr style="cursor:default">
            <td><div class="ax-name">{{ $e->description ?: $e->category }}</div>@if($e->approval_status === 'rejected' && $e->rejection_reason)<div class="ax-meta" style="color:var(--ax-red)">{{ $e->rejection_reason }}</div>@elseif($e->approver?->user)<div class="ax-meta">Approved by {{ $e->approver->user->name }}</div>@endif</td>
            <td class="h-md"><span class="ax-tag">{{ $e->category }}</span></td>
            <td class="h-lg">@if($e->project)<a href="{{ route('admin.pta.projects.show', $e->project) }}" class="ax-link">{{ $e->project->name }}</a>@else<span class="ax-sub">—</span>@endif</td>
            <td><span class="ax-sub" style="margin:0;white-space:nowrap">{{ $e->expense_date->format('j M Y') }}</span></td>
            <td><span class="pt-amt" style="{{ $e->approval_status === 'rejected' ? 'text-decoration:line-through;color:var(--ax-faint)' : '' }}">{{ $money($e->amount) }}</span></td>
            <td><span class="ax-pill {{ $expPill[$e->approval_status] ?? 'p-none' }}"><i></i>{{ ucfirst($e->approval_status ?? 'approved') }}</span></td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @if($expenses->count() > 50)<div class="ax-pager"><span>Showing the latest 50 of {{ $expenses->count() }}</span></div>@endif
    @endif
</section>

{{-- Record a payment --}}
<div x-show="pay" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="pay = null"></div>
    <template x-if="pay">
    <form method="POST" :action="pay.url" class="pt-dlg-box" style="max-width:420px" @click.stop role="dialog" aria-modal="true" x-data="{ amt: pay.bal }">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i" style="background:var(--ax-green-soft);color:var(--ax-green)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></div>
            <div><div class="pt-dlg-t">Record a payment</div><div class="pt-dlg-s"><span x-text="pay.name"></span> owes <b>{{ $cur }} <span x-text="Number(pay.bal).toLocaleString()"></span></b></div></div>
            <button type="button" class="pt-dlg-x" @click="pay = null" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b">
            <label class="pt-f" for="pay-amt">Amount received ({{ $cur }})</label>
            <input id="pay-amt" type="number" name="amount" required step="0.01" min="0.01" class="pt-fi" x-model.number="amt" x-init="$nextTick(() => $el.select())">
            <div class="pt-quick">
                <button type="button" @click="amt = pay.bal">Full balance</button>
                <button type="button" @click="amt = Math.round(pay.bal / 2 * 100) / 100">Half</button>
            </div>
            <div class="pt-help" x-show="amt > pay.bal && amt <= pay.owed" style="color:var(--ax-amber)">More than this bill: the rest goes on the parent’s other bills, oldest first.</div>
            <div class="pt-help" x-show="amt > pay.owed" style="color:var(--ax-red)">More than the parent owes in total ({{ $cur }} <span x-text="Number(pay.owed).toLocaleString()"></span>).</div>
            <div class="pt-help" x-show="amt > 0 && amt < pay.bal">A balance of {{ $cur }} <span x-text="(Math.round((pay.bal - amt) * 100) / 100).toLocaleString()"></span> will remain.</div>
            <div class="pt-f" style="margin-top:12px">Paid by</div>
            <div class="pt-quick" style="margin-top:4px">
                @foreach(\App\Services\PtaPaymentLedger::OFFICE_METHODS as $k => $v)
                <label style="display:inline-flex;gap:5px;align-items:center;font-size:12.5px;margin-right:10px"><input type="radio" name="method" value="{{ $k }}" @checked($loop->first)> {{ $v }}</label>
                @endforeach
            </div>
            <label class="pt-f" for="pay-note" style="margin-top:12px">Note <small>optional</small></label>
            <input id="pay-note" type="text" name="note" maxlength="150" class="pt-fi" placeholder="e.g. MoMo ref 1234, or paid by the mother">
            <div class="pt-help">A numbered receipt is made{{ current_school()->ptaOption('text_receipts') ? ' and texted to the parent' : '' }}.</div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="pay = null">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary" :disabled="amt > pay.owed">Record payment</button>
        </div>
    </form>
    </template>
</div>

@include('admin.pta._reverse-dialog')

{{-- Reject an expense --}}
<div x-show="reject" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="reject = null"></div>
    <template x-if="reject">
    <form method="POST" :action="reject.url" class="pt-dlg-box" style="max-width:420px" @click.stop role="dialog" aria-modal="true">
        @csrf @method('PUT')
        <input type="hidden" name="approval_status" value="rejected">
        <div class="pt-dlg-h">
            <div class="pt-dlg-i" style="background:var(--ax-red-soft);color:var(--ax-red)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></div>
            <div><div class="pt-dlg-t">Reject expense</div><div class="pt-dlg-s" x-text="reject.name"></div></div>
            <button type="button" class="pt-dlg-x" @click="reject = null" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b">
            <label class="pt-f" for="rj-why">Reason <small>optional</small></label>
            <textarea id="rj-why" name="rejection_reason" rows="3" class="pt-fi" placeholder="e.g. No receipt attached"></textarea>
            <div class="pt-help">A rejected expense is not taken off the balance.</div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="reject = null">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary" style="background:var(--ax-red);box-shadow:none">Reject</button>
        </div>
    </form>
    </template>
</div>

{{-- Record a due --}}
<div x-show="showDue" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="showDue = false"></div>
    <form method="POST" action="{{ route('admin.pta.dues.store') }}" class="pt-dlg-box" @click.stop role="dialog" aria-modal="true" x-data="{ amt: '', paid: 0 }">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg></div>
            <div><div class="pt-dlg-t">Record a due</div><div class="pt-dlg-s">Bill one member{{ $term ? ' for '.$term->name : '' }}. To bill everyone, use Bill dues.</div></div>
            <button type="button" class="pt-dlg-x" @click="showDue = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            <div><label class="pt-f">Member</label>@include('admin.pta._member-picker', ['name' => 'member_id', 'required' => true, 'placeholder' => 'Search by name or phone…'])</div>
            <div class="pt-g2">
                <div><label class="pt-f" for="due-amt">Amount due ({{ $cur }})</label><input id="due-amt" type="number" name="amount" required step="0.01" min="0" class="pt-fi" x-model.number="amt"></div>
                <div><label class="pt-f" for="due-paid">Already paid</label><input id="due-paid" type="number" name="paid_amount" step="0.01" min="0" class="pt-fi" x-model.number="paid"></div>
            </div>
            <div class="pt-help" x-show="amt > 0" style="margin-top:-6px" x-text="paid >= amt ? 'Will be marked paid.' : (paid > 0 ? 'Will be marked part paid.' : 'Will be marked unpaid.')"></div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="showDue = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Record due</button>
        </div>
    </form>
</div>

{{-- Record an expense --}}
<div x-show="showExpense" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="showExpense = false"></div>
    <form method="POST" action="{{ route('admin.pta.expenses.store') }}" class="pt-dlg-box lg" @click.stop role="dialog" aria-modal="true">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i" style="background:var(--ax-amber-soft);color:var(--ax-amber)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg></div>
            <div><div class="pt-dlg-t">Record an expense</div><div class="pt-dlg-s">Money the PTA has spent. Link it to a project to track that project's spending.</div></div>
            <button type="button" class="pt-dlg-x" @click="showExpense = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            <div>
                <label class="pt-f" for="ex-cat">Category</label>
                <input id="ex-cat" type="text" name="category" required maxlength="50" class="pt-fi" list="pt-cats" placeholder="e.g. Stationery" x-ref="cat">
                <datalist id="pt-cats">@foreach($categories as $c)<option value="{{ $c }}">@endforeach</datalist>
                <div class="pt-quick">@foreach($categories->take(6) as $c)<button type="button" @click="$refs.cat.value = @js($c)">{{ $c }}</button>@endforeach</div>
            </div>
            <div class="pt-g2">
                <div><label class="pt-f" for="ex-amt">Amount ({{ $cur }})</label><input id="ex-amt" type="number" name="amount" required step="0.01" min="0.01" class="pt-fi"></div>
                <div><label class="pt-f" for="ex-date">Date</label><input id="ex-date" type="date" name="expense_date" required class="pt-fi" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}"></div>
            </div>
            <div>
                <label class="pt-f" for="ex-proj">Project <small>optional</small></label>
                <select id="ex-proj" name="project_id" class="pt-fi">
                    <option value="">Not for a project</option>
                    @foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                </select>
            </div>
            <div><label class="pt-f" for="ex-desc">Description <small>optional</small></label><textarea id="ex-desc" name="description" rows="2" class="pt-fi" placeholder="What was bought and from whom"></textarea></div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="showExpense = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Record expense</button>
        </div>
    </form>
</div>

{{-- Propose a budget --}}
<div x-show="showBudget" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="showBudget = false"></div>
    <form method="POST" action="{{ route('admin.pta.budgets.store') }}" class="pt-dlg-box" @click.stop role="dialog" aria-modal="true">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg></div>
            <div><div class="pt-dlg-t">Propose a budget line</div><div class="pt-dlg-s">It shows as proposed until someone approves or rejects it.</div></div>
            <button type="button" class="pt-dlg-x" @click="showBudget = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            <div class="pt-g2">
                <div><label class="pt-f" for="bg-cat">Category</label><input id="bg-cat" type="text" name="category" required maxlength="80" class="pt-fi" list="pt-cats" placeholder="e.g. Library"></div>
                <div><label class="pt-f" for="bg-amt">Amount ({{ $cur }})</label><input id="bg-amt" type="number" name="proposed" required step="0.01" min="0" class="pt-fi"></div>
            </div>
            <div><label class="pt-f" for="bg-notes">Notes <small>optional</small></label><textarea id="bg-notes" name="notes" rows="2" class="pt-fi" placeholder="What the money is for"></textarea></div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="showBudget = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Propose</button>
        </div>
    </form>
</div>

</div>
@endsection
