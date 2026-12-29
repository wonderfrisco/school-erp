@extends('layouts.app')
@section('page_title', 'Bill PTA dues')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Bill dues</span>@endsection

@include('admin.pta._styles')

@php
    $cur   = school_currency();
    $money = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $tTotal = (float) ($termStats->total ?? 0);
    $tPaid  = (float) ($termStats->paid ?? 0);
    $tPct   = $tTotal > 0 ? (int) round($tPaid / $tTotal * 100) : 0;
    $lastAmount = $batches->first() && $batches->first()->cnt ? round($batches->first()->total / $batches->first()->cnt, 2) : null;
@endphp

@push('styles')
<style>
.pt-calc{border-radius:16px;padding:18px;background:radial-gradient(120% 140% at 100% 0%,color-mix(in srgb,var(--ax-accent) 55%,#0f172a) 0%,#0f172a 60%);color:#fff;position:relative;overflow:hidden}
.pt-calc-l{font-size:11.5px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;opacity:.7}
.pt-calc-v{font-size:32px;font-weight:800;letter-spacing:-.02em;margin-top:4px;font-variant-numeric:tabular-nums}
.pt-calc-f{font-size:12.5px;opacity:.8;margin-top:4px}
.pt-calc-g{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:16px}
.pt-calc-g div{background:rgba(255,255,255,.1);border-radius:11px;padding:9px 11px}
.pt-calc-g b{display:block;font-size:17px;font-variant-numeric:tabular-nums}
.pt-calc-g span{font-size:11px;opacity:.75}
</style>
@endpush

@section('content')
<div class="ax" x-data="{ amount: {{ json_encode(old('amount') !== null ? (float) old('amount') : '') }}, type: '{{ old('due_type', 'per_family') }}',
    members: {{ (int) $preview['members'] }}, children: {{ (int) $preview['children'] }},
    get units() { return this.type === 'per_child' ? this.children : this.members },
    get total() { return (Number(this.amount) || 0) * this.units },
    fmt(v) { return '{{ $cur }} ' + Number(v).toLocaleString(undefined, { maximumFractionDigits: 2 }) },
    confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '', confirmBtnText: 'Confirm', confirmBtnClass: '', confirmIcon: 'action', confirmFormMethod: 'POST',
    showConfirm(a,t,m,btn,cls,icon,method) { this.confirmAction=a; this.confirmTitle=t; this.confirmMsg=m; this.confirmBtnText=btn||'Confirm'; this.confirmBtnClass=cls||''; this.confirmIcon=icon||'action'; this.confirmFormMethod=method||'POST'; this.confirmModal=true; } }">

<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA</div>
        <h1 class="ax-title">Bill dues</h1>
        <div class="ax-head-sub">Create a due for every active member in one step @if($term) · <b>{{ $term->name }}</b>@endif</div>
    </div>
    <div class="ax-tools">
        <button type="button" class="ax-tb" @click="showConfirm(@js(route('admin.pta.dues.reminder')), 'Send dues reminders', 'Text every member with unpaid dues this term. Messages go out in the background.', 'Send SMS', '', 'info', 'POST')">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>Send reminders
        </button>
        <a href="{{ route('admin.pta.finance', ['status' => 'unpaid']) }}" class="ax-tb">See unpaid bills</a>
    </div>
</div>

@include('admin.pta._nav')

@unless($term)
<div class="pt-banner red">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
    <span>There is no active term. Dues are billed per term, so set an active term before billing.</span>
</div>
@endunless

<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Active members</div>
        <div class="ax-kpi-v">{{ number_format($totalMembers) }}</div>
        <div class="ax-kpi-f">Only active members are billed</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Billed this term</div>
        <div class="ax-kpi-v">{{ number_format($existingDues) }}</div>
        <div class="ax-kpi-f">{{ number_format($preview['members']) }} {{ Str::plural('member', $preview['members']) }} not billed yet</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Collected this term</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($tPaid) }}</div>
        <div class="ax-meter"><span style="width: {{ min(100, $tPct) }}%"></span></div>
        <div class="ax-kpi-f">{{ $tPct }}% of {{ $money($tTotal) }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Fully paid</div>
        <div class="ax-kpi-v">{{ number_format((int) ($termStats->paid_cnt ?? 0)) }}</div>
        <div class="ax-kpi-f">of {{ number_format($existingDues) }} bills this term</div>
    </div>
</div>

<div class="ax-grid ax-g-half" style="margin-bottom:16px">
    <section class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">New bill</div><div class="ax-card-s">Members who already have a due this term are skipped</div></div></div>
        <form method="POST" action="{{ route('admin.pta.bulk-dues.generate') }}" class="ax-card-b pt-stack" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <div>
                <span class="pt-f">How to charge</span>
                <div class="pt-opts">
                    <label class="pt-opt"><input type="radio" name="due_type" value="per_family" x-model="type"><span>Per family<small>One amount per member</small></span></label>
                    <label class="pt-opt"><input type="radio" name="due_type" value="per_child" x-model="type"><span>Per child<small>Amount × children in school</small></span></label>
                </div>
            </div>
            <div>
                <label class="pt-f" for="bd-amt" x-text="type === 'per_child' ? 'Amount per child ({{ $cur }})' : 'Amount per family ({{ $cur }})'">Amount ({{ $cur }})</label>
                <input id="bd-amt" type="number" name="amount" required step="0.01" min="0.01" class="pt-fi" x-model="amount" placeholder="e.g. 50">
                <div class="pt-quick">
                    @foreach(array_unique(array_filter([$lastAmount, 20, 50, 100, 150])) as $v)
                    <button type="button" @click="amount = {{ $v }}">{{ $money($v) }}@if($v === $lastAmount) · last time @endif</button>
                    @endforeach
                </div>
            </div>
            <div>
                <button type="submit" class="ax-tb ax-tb-primary" :disabled="busy || !amount || units === 0 || {{ $term ? 'false' : 'true' }}" style="height:42px;padding:0 18px" @if(! $term) disabled @endif>
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span x-text="busy ? 'Billing…' : (units ? 'Bill ' + members.toLocaleString() + ' ' + (members === 1 ? 'member' : 'members') : 'Nobody left to bill')">Bill members</span>
                </button>
            </div>
        </form>
    </section>

    <section class="pt-calc" aria-live="polite">
        <div class="pt-calc-l">This bill will raise</div>
        <div class="pt-calc-v" x-text="fmt(total)">{{ $cur }} 0</div>
        <div class="pt-calc-f" x-text="amount ? fmt(amount) + ' × ' + units.toLocaleString() + (type === 'per_child' ? ' children' : ' families') : 'Enter an amount to see the total'"></div>
        <div class="pt-calc-g">
            <div><b>{{ number_format($preview['members']) }}</b><span>to bill</span></div>
            <div><b>{{ number_format($preview['children']) }}</b><span>children</span></div>
            <div><b>{{ number_format($preview['skipped']) }}</b><span>already billed</span></div>
        </div>
    </section>
</div>

<section class="ax-card" style="overflow:hidden">
    <div class="ax-card-h"><div><div class="ax-card-t">Past bills</div><div class="ax-card-s">Each time dues were billed in one step</div></div></div>
    @if($batches->isEmpty())
    <div class="pt-none" style="padding:24px"><b>No bills yet</b>Your first bill will appear here with how much of it has been collected.</div>
    @else
    <div style="overflow-x:auto">
    <table class="ax-table">
        <thead><tr><th>Billed</th><th>Members</th><th>Billed amount</th><th>Collected</th><th class="h-md">Fully paid</th></tr></thead>
        <tbody>
        @foreach($batches as $b)
        @php $p = $b->total > 0 ? (int) round($b->paid / $b->total * 100) : 0; @endphp
        <tr style="cursor:default">
            <td><div class="ax-name">{{ \Carbon\Carbon::parse($b->created)->format('j M Y') }}</div><div class="ax-meta">{{ \Carbon\Carbon::parse($b->created)->diffForHumans() }}</div></td>
            <td><span class="pt-amt" style="font-weight:700">{{ number_format($b->cnt) }}</span></td>
            <td><span class="pt-amt" style="font-weight:700">{{ $money($b->total) }}</span></td>
            <td style="min-width:160px">
                <div style="display:flex;justify-content:space-between;font-size:12.5px"><b>{{ $money($b->paid) }}</b><span style="color:var(--ax-muted)">{{ $p }}%</span></div>
                <div class="pt-pb" style="margin-top:5px"><span style="width: {{ $p }}%;{{ $p >= 80 ? 'background:var(--ax-green)' : '' }}"></span></div>
            </td>
            <td class="h-md"><span class="ax-sub" style="margin:0">{{ number_format((int) $b->paid_cnt) }} of {{ number_format($b->cnt) }}</span></td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @endif
</section>

@include('admin.pta._confirm-modal')
</div>
@endsection
