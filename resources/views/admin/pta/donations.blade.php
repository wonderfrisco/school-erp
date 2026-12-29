@extends('layouts.app')
@section('page_title', 'PTA Donations')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Donations</span>@endsection

@include('admin.pta._styles')

@php
    $cur      = school_currency();
    $money    = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $initials = fn ($n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($n) => 'hsl('.(crc32((string) $n) % 360).' 62% 42%)';
    $types    = \App\Models\PtaDonation::DONOR_TYPES;
    $methods  = ['cash' => 'Cash', 'mobile_money' => 'Mobile money', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque'];
    $peak     = max($trend->max('gifts'), 1);
    $typeTotal = max((float) $byType->sum('total'), 1);
    $typeColor = ['parent' => 'var(--ax-accent)', 'alumni' => '#6366f1', 'corporate' => '#f59e0b', 'individual' => '#0ea5e9', 'organization' => '#ec4899'];
    $avgGift  = $giftCount ? $totalDonations / $giftCount : 0;
    $openNew  = (request('new') && ! session('success')) || $errors->any();
    $tyUrl    = fn ($t) => route('admin.pta.donations', array_filter(['type' => $t, 'q' => $q]));
@endphp

@section('content')
<div class="ax" x-data="{ showAdd: {{ $openNew ? 'true' : 'false' }} }" @keydown.escape.window="showAdd = false">

<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA</div>
        <h1 class="ax-title">Donations</h1>
        <div class="ax-head-sub"><b>{{ $money($thisYear) }}</b> given in {{ now()->year }} · {{ number_format($donorCount) }} {{ Str::plural('donor', $donorCount) }}</div>
    </div>
    <div class="ax-tools">
        <button type="button" class="ax-tb ax-tb-primary" @click="showAdd = true">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Record donation
        </button>
    </div>
</div>

@include('admin.pta._nav')

<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">All time</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($totalDonations) }}</div>
        <div class="ax-kpi-f">{{ number_format($giftCount) }} {{ Str::plural('gift', $giftCount) }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">This year</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($thisYear) }}</div>
        <div class="ax-kpi-f">Since 1 January</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">This month</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($thisMonth) }}</div>
        <div class="ax-kpi-f">{{ now()->format('F') }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Average gift</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money(round($avgGift, 2)) }}</div>
        <div class="ax-kpi-f">From {{ number_format($donorCount) }} {{ Str::plural('donor', $donorCount) }}</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
<section class="ax-card" style="overflow:hidden">
    <div class="ax-card-h"><div><div class="ax-card-t">All donations</div><div class="ax-card-s">Newest first</div></div></div>
    <div class="ax-views" style="padding:0 14px;margin-bottom:10px">
        <a href="{{ $tyUrl(null) }}" class="ax-view {{ ! $type ? 'on' : '' }}">Everyone <b>{{ number_format($giftCount) }}</b></a>
        @foreach($byType as $t)
        <a href="{{ $tyUrl($t->donor_type) }}" class="ax-view {{ $type === $t->donor_type ? 'on' : '' }}">{{ $types[$t->donor_type] ?? ucfirst($t->donor_type) }} <b>{{ number_format($t->c) }}</b></a>
        @endforeach
    </div>
    <form method="GET" action="{{ route('admin.pta.donations') }}" class="ax-bar" style="border-top:1px solid var(--ax-border)">
        @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
        <label class="ax-in">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
            <input type="search" name="q" value="{{ $q }}" placeholder="Search donor, phone, receipt or purpose" aria-label="Search donations">
        </label>
        <button type="submit" class="ax-tb">Search</button>
        @if($q !== '')<a href="{{ route('admin.pta.donations', array_filter(['type' => $type])) }}" class="ax-link" style="font-size:12.5px">Clear</a>@endif
    </form>

    @if($donations->isEmpty())
    <div class="pt-none">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
        <b>{{ $q !== '' || $type ? 'No donations match' : 'No donations yet' }}</b>
        @if($q === '' && ! $type)Record gifts from parents, alumni and companies. Each one gets a receipt number.@endif
    </div>
    @else
    <div style="overflow-x:auto">
    <table class="ax-table">
        <thead><tr><th>Donor</th><th>Amount</th><th class="h-md">For</th><th class="h-lg">Receipt</th><th>Date</th></tr></thead>
        <tbody>
        @foreach($donations as $d)
        <tr style="cursor:default">
            <td>
                <div class="ax-person">
                    <span class="ax-av" style="--h: {{ $hue($d->donor_name) }};width:34px;height:34px;font-size:12px;border-radius:10px">{{ $initials($d->donor_name) }}</span>
                    <div class="min-w-0">
                        <div class="ax-name">{{ $d->donor_name }}</div>
                        <div class="ax-meta">{{ $types[$d->donor_type] ?? ucfirst($d->donor_type) }}@if($d->donor_phone) · {{ $d->donor_phone }}@endif</div>
                    </div>
                </div>
            </td>
            <td><span class="pt-amt">{{ $money($d->amount) }}</span>@if($d->payment_method)<div class="ax-sub">{{ $methods[$d->payment_method] ?? ucfirst(str_replace('_', ' ', $d->payment_method)) }}</div>@endif</td>
            <td class="h-md">
                @if($d->project)<a href="{{ route('admin.pta.projects.show', $d->project) }}" class="ax-link" style="font-size:12.5px">{{ $d->project->name }}</a>@endif
                @if($d->purpose)<div class="ax-sub" style="{{ $d->project ? '' : 'margin:0;font-size:12.5px;color:var(--ax-sub)' }}">{{ Str::limit($d->purpose, 40) }}</div>@elseif(! $d->project)<span class="ax-sub">General fund</span>@endif
            </td>
            <td class="h-lg"><span class="ax-mono">{{ $d->receipt_number ?? '—' }}</span></td>
            <td><span class="ax-sub" style="margin:0;white-space:nowrap">{{ $d->donation_date->format('j M Y') }}</span></td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @if($donations->hasPages())<div class="ax-pager"><span>Page {{ $donations->currentPage() }} of {{ $donations->lastPage() }}</span>{{ $donations->links() }}</div>@endif
    @endif
</section>

<div class="pt-stack" style="gap:16px">
    <section class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">Last 6 months</div><div class="ax-card-s">Donations received each month</div></div></div>
        <div class="ax-card-b">
            <div class="pt-bars" style="height:120px">
                @foreach($trend as $m)
                <div class="pt-bar">
                    <span class="a" style="height: {{ $m['gifts'] / $peak * 100 }}%;max-width:26px"></span>
                    <div class="ax-tip"><b>{{ $m['full'] }}</b><br>{{ $money($m['gifts']) }}</div>
                </div>
                @endforeach
            </div>
            <div class="pt-xl">@foreach($trend as $m)<span class="{{ $m['now'] ? 'now' : '' }}">{{ $m['label'] }}</span>@endforeach</div>
        </div>
    </section>

    <section class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">Who gives</div><div class="ax-card-s">Share of all donations by donor type</div></div></div>
        <div class="ax-card-b">
            @if($byType->isEmpty())
            <div class="ax-empty">Nothing yet.</div>
            @else
            <div class="pt-split" style="height:10px">
                @foreach($byType as $t)<span style="width: {{ $t->total / $typeTotal * 100 }}%;background:{{ $typeColor[$t->donor_type] ?? 'var(--ax-faint)' }}" title="{{ $types[$t->donor_type] ?? $t->donor_type }}"></span>@endforeach
            </div>
            <div style="margin-top:12px">
                @foreach($byType as $t)
                <div style="display:flex;align-items:center;gap:8px;padding:5px 0;font-size:12.8px">
                    <i style="width:10px;height:10px;border-radius:3px;background:{{ $typeColor[$t->donor_type] ?? 'var(--ax-faint)' }}"></i>
                    <span style="font-weight:600">{{ $types[$t->donor_type] ?? ucfirst($t->donor_type) }}</span>
                    <span style="color:var(--ax-faint)">{{ (int) round($t->total / $typeTotal * 100) }}%</span>
                    <span class="pt-amt" style="margin-left:auto;font-weight:700">{{ $money($t->total) }}</span>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </section>

    <section class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">Top donors</div><div class="ax-card-s">By total given</div></div></div>
        <div class="ax-card-b" style="padding-top:0">
            @forelse($topDonors as $i => $t)
            <div class="pt-row">
                <span class="ax-av" style="--h: {{ $hue($t->donor_name) }}">{{ $initials($t->donor_name) }}</span>
                <div class="min-w-0 flex-1"><div class="pt-row-t truncate">{{ $t->donor_name }}</div><div class="pt-row-s">{{ $types[$t->donor_type] ?? ucfirst($t->donor_type) }} · {{ $t->c }} {{ Str::plural('gift', $t->c) }}</div></div>
                <span class="pt-amt">{{ $money($t->total) }}</span>
            </div>
            @empty
            <div class="ax-empty">Nothing yet.</div>
            @endforelse
        </div>
    </section>

    @if($byProject->isNotEmpty())
    <section class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">By project</div><div class="ax-card-s">Donations against each project's budget</div></div></div>
        <div class="ax-card-b" style="padding-top:2px">
            @foreach($byProject as $bp)
            @php $bud = (float) ($bp->project?->budget ?? 0); $cov = $bud > 0 ? min(100, (int) round($bp->total / $bud * 100)) : null; @endphp
            <div style="padding:7px 0">
                <div style="display:flex;justify-content:space-between;gap:8px;font-size:12.8px;margin-bottom:5px">
                    @if($bp->project)<a href="{{ route('admin.pta.projects.show', $bp->project) }}" style="font-weight:600" class="truncate">{{ $bp->project->name }}</a>@else<span>Removed project</span>@endif
                    <span class="pt-amt" style="font-weight:700">{{ $money($bp->total) }}</span>
                </div>
                @if($cov !== null)
                <div class="pt-pb"><span style="width: {{ $cov }}%"></span></div>
                <div class="pt-row-s" style="font-size:11px">{{ $cov }}% of {{ $money($bud) }} budget</div>
                @endif
            </div>
            @endforeach
        </div>
    </section>
    @endif
</div>
</div>

{{-- Record a donation --}}
<div x-show="showAdd" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="showAdd = false"></div>
    <form method="POST" action="{{ route('admin.pta.donations.store') }}" class="pt-dlg-box lg" @click.stop role="dialog" aria-modal="true" x-data="{ dt: '{{ old('donor_type', 'parent') }}', pm: '{{ old('payment_method', 'mobile_money') }}' }">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i" style="background:#fce7f3;color:#db2777"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg></div>
            <div><div class="pt-dlg-t">Record a donation</div><div class="pt-dlg-s">A receipt number is created automatically.</div></div>
            <button type="button" class="pt-dlg-x" @click="showAdd = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            @if($errors->any())<div class="pt-banner red" style="margin:0">{{ $errors->first() }}</div>@endif
            <div>
                <span class="pt-f">Donor type</span>
                <div class="pt-opts">
                    @foreach($types as $k => $v)
                    <label class="pt-opt"><input type="radio" name="donor_type" value="{{ $k }}" x-model="dt"><span>{{ $v }}</span></label>
                    @endforeach
                </div>
            </div>
            <div class="pt-g2">
                <div><label class="pt-f" for="dn-name" x-text="dt === 'corporate' || dt === 'organization' ? 'Organisation name' : 'Donor name'">Donor name</label><input id="dn-name" type="text" name="donor_name" required maxlength="150" class="pt-fi" value="{{ old('donor_name') }}"></div>
                <div><label class="pt-f" for="dn-phone">Phone <small>optional</small></label><input id="dn-phone" type="tel" name="donor_phone" maxlength="20" class="pt-fi" value="{{ old('donor_phone') }}" placeholder="024 000 0000"></div>
            </div>
            <div x-show="dt === 'parent'"><label class="pt-f">PTA member <small>optional, links the gift to their record</small></label>@include('admin.pta._member-picker', ['name' => 'member_id', 'required' => false, 'placeholder' => 'Search a member…'])</div>
            <div class="pt-g2">
                <div><label class="pt-f" for="dn-amt">Amount ({{ $cur }})</label><input id="dn-amt" type="number" name="amount" required step="0.01" min="0.01" class="pt-fi" value="{{ old('amount') }}"></div>
                <div><label class="pt-f" for="dn-date">Date</label><input id="dn-date" type="date" name="donation_date" required class="pt-fi" value="{{ old('donation_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}"></div>
            </div>
            <div>
                <span class="pt-f">Paid by</span>
                <div class="pt-opts">
                    @foreach($methods as $k => $v)
                    <label class="pt-opt"><input type="radio" name="payment_method" value="{{ $k }}" x-model="pm"><span>{{ $v }}</span></label>
                    @endforeach
                </div>
            </div>
            <div class="pt-g2">
                <div>
                    <label class="pt-f" for="dn-proj">Towards a project <small>optional</small></label>
                    <select id="dn-proj" name="project_id" class="pt-fi">
                        <option value="">General fund</option>
                        @foreach($projects as $p)<option value="{{ $p->id }}" @selected(old('project_id') == $p->id)>{{ $p->name }}</option>@endforeach
                    </select>
                </div>
                <div><label class="pt-f" for="dn-purpose">Purpose <small>optional</small></label><input id="dn-purpose" type="text" name="purpose" maxlength="200" class="pt-fi" value="{{ old('purpose') }}" placeholder="e.g. Speech day prizes"></div>
            </div>
            <div><label class="pt-f" for="dn-notes">Notes <small>optional</small></label><textarea id="dn-notes" name="notes" rows="2" class="pt-fi">{{ old('notes') }}</textarea></div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="showAdd = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Record donation</button>
        </div>
    </form>
</div>

</div>
@endsection
