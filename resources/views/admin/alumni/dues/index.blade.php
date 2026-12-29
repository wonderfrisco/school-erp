@extends('layouts.app')
@section('page_title','Alumni Dues')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Dues</span>
@endsection

@include('admin.alumni._styles')

@php
    $cur      = school_currency();
    $rate     = $summary['expected'] > 0 ? (int) min(100, round($summary['collected'] / $summary['expected'] * 100)) : 0;
    $outstanding = max(0, $summary['expected'] - $summary['collected']);
    $peak     = max($months->max('total'), 1);
    $mixTotal = max($methodMix->sum('total'), 1);
    $money    = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($name) => 'hsl('.(crc32((string) $name) % 360).' 62% 42%)';
    $dueState = function ($due) {
        if (! $due->is_active) return ['p-none', 'Closed'];
        if (! $due->due_date) return ['p-active', 'Open'];
        $days = (int) today()->diffInDays($due->due_date, false);
        return match (true) {
            $days < 0   => ['p-red', 'Overdue by '.abs($days).' '.Str::plural('day', abs($days))],
            $days === 0 => ['p-never', 'Due today'],
            $days <= 30 => ['p-never', 'Due in '.$days.' '.Str::plural('day', $days)],
            default     => ['p-active', 'Due '.$due->due_date->format('j M Y')],
        };
    };
@endphp

@push('styles')
<style>
.ax-pane{display:flex;flex-direction:column;gap:16px;min-width:0}
.ax-due{display:block;padding:16px 18px;transition:background .12s}
.ax-due+.ax-due{border-top:1px solid var(--ax-border-soft)}
.ax-due:hover{background:var(--ax-surface-2)}
.ax-due.closed{opacity:.72}
.ax-due-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap}
.ax-due-t{font-size:15px;font-weight:700;letter-spacing:-.01em}
.ax-due:hover .ax-due-t{color:var(--ax-accent)}
.ax-due-m{font-size:12px;color:var(--ax-muted);margin-top:3px}
.ax-due-amt{text-align:right}
.ax-due-amt b{display:block;font-size:17px;font-weight:800;font-variant-numeric:tabular-nums}
.ax-due-amt span{font-size:11.5px;color:var(--ax-muted)}
.ax-split{display:flex;height:8px;border-radius:99px;overflow:hidden;background:var(--ax-surface-3);gap:2px;margin-top:12px}
.ax-split span{display:block;height:100%}
.ax-split .s1{background:var(--ax-s1)} .ax-split .s2{background:var(--ax-s2)}
.ax-due-l{display:flex;flex-wrap:wrap;gap:6px 16px;font-size:12px;color:var(--ax-muted);margin-top:8px;font-variant-numeric:tabular-nums}
.ax-due-l b{color:var(--ax-text)}
.ax-due-l i{display:inline-block;width:9px;height:9px;border-radius:3px;margin-right:5px;vertical-align:-1px}
.ax-bars6{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;align-items:end;height:150px;padding-top:18px}
.ax-b6{display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;position:relative}
.ax-b6-v{font-size:10.5px;font-weight:700;color:var(--ax-sub);margin-bottom:4px;font-variant-numeric:tabular-nums;white-space:nowrap}
.ax-b6-bar{width:100%;max-width:38px;border-radius:6px 6px 0 0;background:var(--ax-accent);min-height:2px}
.ax-b6-bar.zero{background:var(--ax-surface-3)}
.ax-b6-l{font-size:11px;color:var(--ax-muted);margin-top:6px;font-weight:600}
.ax-b6.now .ax-b6-l{color:var(--ax-text)}
.ax-mix div+div{margin-top:10px}
.ax-mix .h{display:flex;justify-content:space-between;font-size:12.5px;gap:10px}
.ax-mix .h span:last-child{color:var(--ax-muted);font-variant-numeric:tabular-nums}
.ax-mix .b{height:6px;border-radius:99px;background:var(--ax-surface-3);margin-top:5px;overflow:hidden}
.ax-mix .b span{display:block;height:100%;background:var(--ax-accent);border-radius:99px}
.ax-row{display:flex;align-items:center;gap:10px;padding:9px 0}
.ax-row+.ax-row{border-top:1px solid var(--ax-border-soft)}
.ax-row .ax-av{width:32px;height:32px;border-radius:9px;font-size:11.5px}
.ax-banner{display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:14px;margin-bottom:16px;font-size:13px;
    background:var(--ax-amber-soft);color:var(--ax-amber);border:1px solid color-mix(in srgb,var(--ax-amber) 25%,transparent)}
.ax-banner svg{width:20px;height:20px;flex-shrink:0}
.ax-banner b{color:inherit}
.ax-banner a{margin-left:auto;font-weight:700;white-space:nowrap}
.ax-banner.red{background:var(--ax-red-soft);color:var(--ax-red);border-color:color-mix(in srgb,var(--ax-red) 25%,transparent)}
.ax-none{padding:46px 20px;text-align:center;color:var(--ax-muted);font-size:13px}
.ax-seg2{display:inline-flex;gap:2px;padding:3px;border-radius:10px;background:var(--ax-surface-3)}
.ax-seg2 button{border:0;background:none;padding:5px 11px;border-radius:8px;font-size:12px;font-weight:600;color:var(--ax-muted);cursor:pointer;font-family:inherit}
.ax-seg2 button.on{background:var(--ax-surface);color:var(--ax-text);box-shadow:var(--ax-shadow)}
</style>
@endpush

@section('content')
<div class="ax" x-data="{ show: 'open' }">

{{-- ── Header ── --}}
<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.overview') }}">Alumni</a></div>
        <h1 class="ax-title">Dues</h1>
        <div class="ax-head-sub">
            @if($summary['open'])
                <b>{{ $summary['open'] }}</b> open {{ Str::plural('charge', $summary['open']) }} · <b>{{ $money($summary['collected']) }}</b> collected of {{ $money($summary['expected']) }}
            @else
                Association dues, and who still owes in each year group.
            @endif
        </div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.alumni.association.index') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            Association
        </a>
        <a href="{{ route('admin.alumni.dues.create') }}" class="ax-tb ax-tb-primary">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            New dues charge
        </a>
    </div>
</div>

@error('due')
<div class="ax-banner red"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>{{ $message }}</div>
@enderror

@unless($onlineEnabled)
<div class="ax-banner">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
    <span><b>Online payment is off</b> until the association's Paystack subaccount is set. Payments taken by executives can still be recorded.</span>
    <a href="{{ route('admin.alumni.settings') }}">Set it up →</a>
</div>
@endunless

{{-- ── KPIs ── --}}
<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Collected (open dues)</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($summary['collected']) }}</div>
        <div class="ax-meter"><span style="width: {{ $rate }}%"></span></div>
        <div class="ax-kpi-f">{{ $rate }}% of {{ $money($summary['expected']) }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Outstanding</div>
        <div class="ax-kpi-v" style="font-size:23px;{{ $outstanding > 0 ? 'color:var(--ax-red)' : '' }}">{{ $money($outstanding) }}</div>
        <div class="ax-kpi-f">{{ number_format($summary['owing']) }} {{ Str::plural('balance', $summary['owing']) }} not yet cleared</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Paid in full</div>
        <div class="ax-kpi-v">{{ number_format($summary['paid_full']) }}</div>
        <div class="ax-kpi-f">Across open dues</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">This month</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($thisMonth['total']) }}</div>
        <div class="ax-kpi-f">{{ number_format($thisMonth['count']) }} {{ Str::plural('payment', $thisMonth['count']) }} in {{ $thisMonth['full'] }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">All-time collected</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($summary['all_time']) }}</div>
        <div class="ax-kpi-f">Every dues charge, open or closed</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
    {{-- ═════ Main ═════ --}}
    <div class="ax-pane">
        <div class="ax-card">
            <div class="ax-card-h" style="padding-bottom:12px;align-items:center">
                <div><div class="ax-card-t">Dues charges</div><div class="ax-card-s">Open one to record payments, see who owes and send reminders</div></div>
                @if($dues->contains(fn ($d) => ! $d['due']->is_active))
                <div class="ax-seg2" role="tablist">
                    <button type="button" :class="show === 'open' && 'on'" @click="show = 'open'">Open</button>
                    <button type="button" :class="show === 'all' && 'on'" @click="show = 'all'">All</button>
                </div>
                @endif
            </div>

            @if($dues->isEmpty())
                <div class="ax-none" style="border-top:1px solid var(--ax-border)">
                    <p style="font-weight:700;color:var(--ax-text);font-size:14px">No dues yet</p>
                    <p style="margin-top:4px">Create a dues charge, e.g. "{{ now()->year }} annual dues".</p>
                    <a href="{{ route('admin.alumni.dues.create') }}" class="ax-tb ax-tb-primary" style="margin-top:14px">New dues charge</a>
                </div>
            @else
            <div style="border-top:1px solid var(--ax-border)">
                @foreach($dues as ['due' => $due, 'totals' => $t])
                @php
                    $m  = max($t['members'], 1);
                    $part = $t['part_paid'] ?? 0;
                    $pct = $t['expected'] > 0 ? (int) min(100, round($t['collected'] / $t['expected'] * 100)) : 0;
                    $st = $dueState($due);
                @endphp
                <a href="{{ route('admin.alumni.dues.show', $due) }}" class="ax-due {{ $due->is_active ? '' : 'closed' }}"
                   @unless($due->is_active) x-show="show === 'all'" x-cloak @endunless>
                    <div class="ax-due-top">
                        <div style="min-width:0">
                            <div class="ax-due-t">{{ $due->title }}</div>
                            <div class="ax-due-m">{{ $money($due->amount) }} each · {{ $due->yearsLabel() }} · {{ number_format($t['members']) }} {{ Str::plural('member', $t['members']) }}</div>
                        </div>
                        <div style="display:flex;gap:12px;align-items:center">
                            <span class="ax-pill {{ $st[0] }}"><i></i>{{ $st[1] }}</span>
                            <div class="ax-due-amt"><b>{{ $pct }}%</b><span>collected</span></div>
                        </div>
                    </div>
                    <div class="ax-split" role="img" aria-label="{{ $t['paid_full'] }} paid in full, {{ $part }} part paid, {{ $t['owing'] - $part }} not paid">
                        @if($t['paid_full'])<span class="s1" style="width: {{ round($t['paid_full'] / $m * 100, 2) }}%"></span>@endif
                        @if($part)<span class="s2" style="width: {{ round($part / $m * 100, 2) }}%"></span>@endif
                    </div>
                    <div class="ax-due-l">
                        <span><i style="background:var(--ax-s1)"></i><b>{{ number_format($t['paid_full']) }}</b> paid</span>
                        @if($part)<span><i style="background:var(--ax-s2)"></i><b>{{ number_format($part) }}</b> part paid</span>@endif
                        <span><i style="background:var(--ax-surface-3)"></i><b>{{ number_format($t['owing'] - $part) }}</b> not paid</span>
                        <span style="margin-left:auto"><b>{{ $money($t['collected']) }}</b> of {{ $money($t['expected']) }}</span>
                    </div>
                </a>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    {{-- ═════ Side ═════ --}}
    <div class="ax-pane">
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Collections, last 6 months</div><div class="ax-card-s">All dues payments received</div></div></div>
            <div class="ax-card-b">
                <div class="ax-bars6">
                    @foreach($months as $mo)
                    <div class="ax-b6 {{ $loop->last ? 'now' : '' }}" title="{{ $mo['full'] }}: {{ $money($mo['total']) }} from {{ $mo['count'] }} {{ Str::plural('payment', $mo['count']) }}">
                        @if($mo['total'] > 0)<div class="ax-b6-v">{{ $mo['total'] >= 1000 ? number_format($mo['total'] / 1000, 1).'k' : number_format($mo['total']) }}</div>@endif
                        <div class="ax-b6-bar {{ $mo['total'] > 0 ? '' : 'zero' }}" style="height: {{ $mo['total'] > 0 ? max(4, round($mo['total'] / $peak * 100)) : 2 }}%"></div>
                        <div class="ax-b6-l">{{ $mo['label'] }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">How alumni pay</div><div class="ax-card-s">All-time, by payment method</div></div></div>
            <div class="ax-card-b ax-mix">
                @forelse($methodMix as $mm)
                <div>
                    <div class="h"><span>{{ $mm['label'] }}</span><span>{{ $money($mm['total']) }} · {{ round($mm['total'] / $mixTotal * 100) }}%</span></div>
                    <div class="b"><span style="width: {{ round($mm['total'] / $mixTotal * 100, 2) }}%"></span></div>
                </div>
                @empty
                <p class="ax-empty">No payments yet.</p>
                @endforelse
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Latest payments</div><div class="ax-card-s">Across every dues charge</div></div></div>
            <div class="ax-card-b" style="padding-top:6px">
                @forelse($payments as $p)
                <div class="ax-row">
                    <div class="ax-av" style="--h: {{ $hue($p->alumni?->full_name) }}">{{ $initials($p->alumni?->full_name ?? '?') }}</div>
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $p->alumni?->full_name ?? 'Removed alumni' }}</div>
                        <div class="ax-meta">{{ $p->due?->title }} · {{ $p->methodLabel() }}</div>
                    </div>
                    <div style="text-align:right">
                        <div style="font-size:13px;font-weight:700;font-variant-numeric:tabular-nums">{{ $money($p->amount) }}</div>
                        <div class="ax-meta">{{ $p->paid_at?->diffForHumans(short: true) }}</div>
                    </div>
                </div>
                @empty
                <p class="ax-empty">No payments yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

</div>
@endsection
