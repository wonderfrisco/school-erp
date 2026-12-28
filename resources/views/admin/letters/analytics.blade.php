@extends('layouts.app')
@section('page_title', 'Letter reports')

@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span><span>Reports</span>
@endsection

@include('admin.letters._styles')

@php
    $fmtH = fn ($h) => $h === null ? '—' : ($h < 48 ? max(1, round($h)) . ' h' : round($h / 24, 1) . ' d');
    $q    = array_filter(['range' => $f['range'], 'from' => $f['range'] === 'custom' ? $f['from']->toDateString() : null,
                          'to' => $f['range'] === 'custom' ? $f['to']->toDateString() : null, 'type' => $f['type'], 'category' => $f['category']]);
    $url  = fn (array $over) => route('admin.letters.analytics', array_filter(array_merge($q, $over), fn ($v) => $v !== null && $v !== ''));

    // Period-over-period change. $good: which direction is an improvement ('up', 'down' or null for neutral)
    $delta = function ($now, $prev, string $unit, ?string $good) use ($fmtH) {
        if ($now === null || $prev === null) return null;
        if ($unit === 'pct') {
            if ($prev == 0) return null;
            $d = round(($now - $prev) / $prev * 100); $txt = abs($d) . '%';
        } elseif ($unit === 'pts') {
            $d = $now - $prev; $txt = abs($d) . ' pts';
        } else {
            $d = $now - $prev; $txt = $fmtH(abs($d));
        }
        if (abs($d) < ($unit === 'hours' ? 1 : 1)) return ['text' => 'No change', 'tone' => '', 'arrow' => ''];
        $better = $good === null ? null : (($d > 0) === ($good === 'up'));
        return ['text' => $txt, 'arrow' => $d > 0 ? '▲' : '▼', 'tone' => $better === null ? '' : ($better ? 'good' : 'bad')];
    };

    $volMax   = max(1, collect($volume)->max(fn ($v) => $v['incoming'] + $v['outgoing'] + $v['internal']));
    $niceMax  = (function ($m) { $p = 10 ** floor(log10(max(1, $m))); foreach ([1, 2, 2.5, 5, 10] as $s) { if ($s * $p >= $m) return (int) max(2, ceil($s * $p)); } return (int) $m; })($volMax);
    $volTotals = ['incoming' => collect($volume)->sum('incoming'), 'outgoing' => collect($volume)->sum('outgoing'), 'internal' => collect($volume)->sum('internal')];
    $labelEvery = max(1, (int) ceil(count($volume) / 12));
    $catMax    = max(1, $byCategory->max('count') ?? 1);
    $senderMax = max(1, $bySender->max('count') ?? 1);
    $distMax   = max(1, $responseDist->max('count'));
    $ageMax    = max(1, $ageing->max('count'));
    $wdMax     = max(1, $weekdays->max('count'));
    $statusTotal = max(1, $statusMix->sum('count'));
    $received  = $kpis['received']['now'];
    $rateTone  = fn ($r) => $r === null ? null : ($r >= 90 ? ['good', 'On track'] : ($r >= 70 ? ['warn', 'Watch'] : ['bad', 'Off track']));
@endphp

@push('styles')
<style>
.rp{
    --s-in:#257de0; --s-out:#f47230; --s-int:#00b894; --seq:#257de0; --seq-soft:#cce3fd;
    --age-1:#84b9f3; --age-2:#519ced; --age-3:#257de0; --age-4:#1b64be; --age-5:#0f4a96;
    --grid:rgba(15,23,42,.07);
}
.dark .rp{
    --s-in:#338ced; --s-out:#e76624; --s-int:#00a888; --seq:#338ced; --seq-soft:rgba(51,140,237,.18);
    --age-1:#84b9f3; --age-2:#519ced; --age-3:#338ced; --age-4:#2370cd; --age-5:#1757ac;
    --grid:rgba(255,255,255,.07);
}
.rp-filters{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:10px 12px;margin-bottom:16px}
.rp-filters .lx-seg a{display:inline-flex;align-items:center;height:32px;padding:0 11px;border-radius:8px;color:var(--lx-muted);font-size:12.5px;font-weight:650;text-decoration:none}
.rp-filters .lx-seg a.is-on{background:var(--lx-surface);color:var(--lx-text);box-shadow:var(--lx-shadow)}
.rp-custom{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.rp-custom input{height:34px;width:auto}
.rp-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px;margin-bottom:16px}
@media (max-width:1280px){.rp-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:640px){.rp-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
.rp-kpis a.lx-kpi{text-decoration:none}
.rp-delta{font-size:11.5px;font-weight:650;color:var(--lx-muted);margin-top:4px}
.rp-delta.good{color:var(--lx-green)} .rp-delta.bad{color:var(--lx-red)}
.rp-delta span{font-weight:500;color:var(--lx-faint)}
.rp-grid{display:grid;gap:16px;margin-bottom:16px}
.rp-g2{grid-template-columns:minmax(0,2fr) minmax(0,1fr)}
.rp-g11{grid-template-columns:repeat(2,minmax(0,1fr))}
.rp-g3{grid-template-columns:repeat(3,minmax(0,1fr))}
@media (max-width:1100px){.rp-g2,.rp-g11,.rp-g3{grid-template-columns:1fr}}
.rp-card{padding:18px 20px}
.rp-h{display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:8px;margin-bottom:14px}
.rp-h h2{font-size:14.5px;font-weight:750;margin:0}
.rp-h small{font-size:12px;color:var(--lx-muted)}
.rp-legend{display:flex;flex-wrap:wrap;gap:14px;font-size:12px;color:var(--lx-sub);margin-bottom:10px}
.rp-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px;vertical-align:-1px}
.rp-legend b{color:var(--lx-text);margin-left:4px}
.rp-chart{position:relative;height:300px;margin-left:30px}
.rp-gridline{position:absolute;left:0;right:0;border-top:1px solid var(--grid)}
.rp-gridline span{position:absolute;right:calc(100% + 6px);top:-7px;font-size:10.5px;color:var(--lx-faint);font-variant-numeric:tabular-nums}
.rp-cols{position:absolute;inset:0;display:flex;align-items:flex-end;gap:3px}
.rp-col{flex:1;height:100%;display:flex;align-items:flex-end;justify-content:center;position:relative;cursor:default;min-width:0}
.rp-col:hover{background:var(--lx-surface-2)}
.rp-stack{width:min(100%,26px);display:flex;flex-direction:column-reverse;gap:2px;border-radius:4px 4px 0 0;overflow:hidden}
.rp-stack div{min-height:0}
.rp-xl{display:flex;gap:3px;margin:6px 0 0 30px}
.rp-xl span{flex:1;text-align:center;font-size:10.5px;color:var(--lx-faint);white-space:nowrap;overflow:visible;min-width:0}
.rp-tip{position:absolute;bottom:calc(100% + 8px);left:50%;transform:translateX(-50%);z-index:5;background:var(--lx-text);color:var(--lx-surface);border-radius:10px;padding:8px 10px;font-size:11.5px;white-space:nowrap;pointer-events:none;box-shadow:var(--lx-shadow-lg)}
.rp-tip b{display:block;font-size:12px;margin-bottom:3px}
.rp-tip i{display:inline-block;width:8px;height:8px;border-radius:2px;margin-right:5px}
.rp-bars{display:grid;gap:9px}
.rp-bar{display:grid;grid-template-columns:minmax(90px,140px) minmax(0,1fr) 44px;gap:10px;align-items:center;font-size:12.5px}
.rp-bar-l{color:var(--lx-sub);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.rp-track{height:10px;border-radius:99px;background:var(--lx-surface-3);overflow:hidden}
.rp-fill{height:100%;border-radius:99px;background:var(--seq)}
.rp-bar-v{text-align:right;font-weight:700;font-variant-numeric:tabular-nums}
.rp-vbars{display:flex;align-items:flex-end;gap:8px;height:150px;padding-top:18px}
.rp-vbar{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;min-width:0}
.rp-vbar .rp-v{font-size:11.5px;font-weight:700;margin-bottom:4px;font-variant-numeric:tabular-nums}
.rp-vbar .rp-m{width:min(100%,34px);border-radius:4px 4px 0 0;background:var(--seq);min-height:2px}
.rp-vlabels{display:flex;gap:8px;margin-top:6px;border-top:1px solid var(--lx-border-soft);padding-top:6px}
.rp-vlabels span{flex:1;text-align:center;font-size:10.5px;color:var(--lx-muted);line-height:1.25;min-width:0}
.rp-tbl{width:100%;border-collapse:collapse;font-size:12.5px}
.rp-tbl th{text-align:left;font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--lx-faint);padding:0 8px 8px;border-bottom:1px solid var(--lx-border-soft);white-space:nowrap}
.rp-tbl td{padding:9px 8px;border-bottom:1px solid var(--lx-border-soft);vertical-align:middle;font-variant-numeric:tabular-nums}
.rp-tbl tr:last-child td{border-bottom:0}
.rp-tbl .num{text-align:right}
.rp-tbl tbody tr:hover{background:var(--lx-surface-2)}
.rp-tbl a{color:inherit;text-decoration:none;font-weight:650}
.rp-tbl a:hover{color:var(--lx-accent)}
.rp-wrap{overflow-x:auto}
.rp-mini{display:flex;align-items:center;gap:8px;min-width:120px}
.rp-mini .rp-track{flex:1;height:8px}
.rp-red{color:var(--lx-red);font-weight:700}
.rp-muted{color:var(--lx-faint)}
.rp-state{display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:700}
.rp-state::before{content:"";width:7px;height:7px;border-radius:99px;background:currentColor}
.rp-state.good{color:var(--lx-green)} .rp-state.warn{color:var(--lx-amber)} .rp-state.bad{color:var(--lx-red)}
.rp-ins{display:grid;gap:8px}
.rp-in{display:flex;gap:10px;align-items:flex-start;font-size:13px;line-height:1.5;color:var(--lx-sub)}
.rp-in svg{width:16px;height:16px;flex-shrink:0;margin-top:2px;color:var(--lx-faint)}
.rp-in.warn svg{color:var(--lx-amber)} .rp-in.ok svg{color:var(--lx-green)}
.rp-in b{color:var(--lx-text)}
.rp-statusbar{display:flex;gap:2px;height:12px;border-radius:99px;overflow:hidden;margin-bottom:14px;background:var(--lx-surface-3)}
.rp-statusbar div{height:100%}
.rp-slist{display:grid;gap:7px}
.rp-slist div{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--lx-sub)}
.rp-slist b{margin-left:auto;color:var(--lx-text);font-variant-numeric:tabular-nums}
.rp-slist em{font-style:normal;color:var(--lx-faint);width:38px;text-align:right;font-size:11.5px}
.rp-pri{display:grid;gap:12px}
.rp-pri-row{display:grid;grid-template-columns:88px minmax(0,1fr) 84px;gap:12px;align-items:center}
.rp-pri-row .lx-pill{justify-self:start}
.rp-pri-meta{font-size:11.5px;color:var(--lx-muted);margin-top:4px}
.rp-empty{font-size:12.5px;color:var(--lx-faint);font-style:italic;padding:18px 0;text-align:center}
@media print{
    .rp-noprint{display:none!important}
    .rp .lx-card{box-shadow:none;break-inside:avoid}
}
</style>
@endpush

@section('content')
<div class="lx rp" x-data="{ hover: null, custom: @js($f['range'] === 'custom'), volTable: false }">

    <a href="{{ route('admin.letters.index') }}" class="lx-back rp-noprint">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        Correspondence desk
    </a>

    <header class="lx-head" style="margin-bottom:14px">
        <div>
            <div class="lx-eyebrow">Correspondence desk</div>
            <h1 class="lx-title">Letter reports</h1>
            <div class="lx-summary">
                <span><b style="color:var(--lx-text)">{{ $f['rangeLabel'] }}</b> · {{ $f['from']->format('j M Y') }} – {{ $f['to']->format('j M Y') }}</span>
                <span>· compared with {{ $prevFrom->format('j M') }} – {{ $prevTo->format('j M Y') }}</span>
                @if($f['type'])<span>· {{ ucfirst($f['type']) }} only</span>@endif
                @if($f['category'])<span>· {{ $categories[$f['category']] }} only</span>@endif
            </div>
        </div>
        <div class="lx-actions rp-noprint">
            <button type="button" class="lx-btn" onclick="window.print()">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v7H6z"/></svg>
                Print
            </button>
            <a href="{{ route('admin.letters.analytics.export', $q) }}" class="lx-btn lx-btn-primary">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                Export CSV
            </a>
        </div>
    </header>

    {{-- ═══ FILTERS ═══ --}}
    <form method="GET" action="{{ route('admin.letters.analytics') }}" class="lx-card rp-filters rp-noprint">
        <div class="lx-seg" role="tablist" aria-label="Period">
            @foreach($ranges as $k => $label)
            <a href="{{ $url(['range' => $k, 'from' => null, 'to' => null]) }}" class="{{ $f['range'] === $k ? 'is-on' : '' }}">{{ str_replace('Last ', '', $label) }}</a>
            @endforeach
            <a href="#" :class="custom && 'is-on'" @click.prevent="custom = !custom">Custom</a>
        </div>
        <div class="rp-custom" x-show="custom" x-cloak>
            <input type="date" name="from" class="lx-input" value="{{ $f['from']->toDateString() }}" max="{{ now()->toDateString() }}" aria-label="From" :disabled="!custom">
            <span style="color:var(--lx-faint)">to</span>
            <input type="date" name="to" class="lx-input" value="{{ $f['to']->toDateString() }}" max="{{ now()->toDateString() }}" aria-label="To" :disabled="!custom">
            <input type="hidden" name="range" value="custom" :disabled="!custom">
            <button type="submit" class="lx-btn lx-btn-sm">Apply</button>
        </div>
        <template x-if="!custom"><input type="hidden" name="range" value="{{ $f['range'] === 'custom' ? '90d' : $f['range'] }}"></template>
        <div style="flex:1"></div>
        <select name="type" class="lx-select {{ $f['type'] ? 'is-set' : '' }}" onchange="this.form.submit()" aria-label="Letter type">
            <option value="">All types</option>
            @foreach(['incoming' => 'Incoming', 'outgoing' => 'Outgoing', 'internal' => 'Internal'] as $v => $l)
            <option value="{{ $v }}" @selected($f['type'] === $v)>{{ $l }}</option>
            @endforeach
        </select>
        <select name="category" class="lx-select {{ $f['category'] ? 'is-set' : '' }}" onchange="this.form.submit()" aria-label="Category">
            <option value="">All categories</option>
            @foreach($categories as $v => $l)<option value="{{ $v }}" @selected($f['category'] === $v)>{{ $l }}</option>@endforeach
        </select>
        @if($f['type'] || $f['category'])
        <a href="{{ $url(['type' => null, 'category' => null]) }}" class="lx-linkbtn" style="font-size:12.5px">Clear</a>
        @endif
    </form>

    {{-- ═══ KPIs ═══ --}}
    @php
        $kd = [
            ['Received', $received, $delta($received, $kpis['received']['prev'], 'pct', null), 'letters in the period', null, ''],
            ['Resolved', $kpis['resolved']['now'], $delta($kpis['resolved']['now'], $kpis['resolved']['prev'], 'pct', 'up'),
                $kpis['resolved']['rate'] !== null ? $kpis['resolved']['rate'] . '% of the period\'s letters' : '', null, ''],
            ['On time', $kpis['onTime']['now'] !== null ? $kpis['onTime']['now'] . '%' : '—', $delta($kpis['onTime']['now'], $kpis['onTime']['prev'], 'pts', 'up'),
                $kpis['onTime']['n'] ? 'of ' . $kpis['onTime']['n'] . ' with a deadline' : 'no deadlines reached yet', null,
                $kpis['onTime']['now'] !== null && $kpis['onTime']['now'] < 70 ? 'tone-red' : ''],
            ['Typical reply', $fmtH($kpis['median']['now']), $delta($kpis['median']['now'], $kpis['median']['prev'], 'hours', 'down'), 'median time to first response', null, ''],
            ['Open now', $kpis['openNow'], null, 'received or under review', route('admin.letters.index', ['view' => 'inbox']), ''],
            ['Past SLA now', $kpis['overdueNow'], null, 'open beyond their deadline', route('admin.letters.index', ['view' => 'overdue']), $kpis['overdueNow'] ? 'tone-red' : ''],
        ];
    @endphp
    <div class="rp-kpis">
        @foreach($kd as [$label, $value, $d, $foot, $link, $tone])
        @if($link)<a href="{{ $link }}" class="lx-kpi {{ $tone }}">@else<div class="lx-kpi {{ $tone }}">@endif
            <div class="lx-kpi-label">{{ $label }}</div>
            <div class="lx-kpi-value">{{ $value }}</div>
            @if($d)
            <div class="rp-delta {{ $d['tone'] }}">{{ $d['arrow'] }} {{ $d['text'] }} <span>vs previous</span></div>
            @endif
            <div class="lx-kpi-foot">{{ $foot }}@if($link) →@endif</div>
        @if($link)</a>@else</div>@endif
        @endforeach
    </div>

    {{-- ═══ VOLUME + INSIGHTS ═══ --}}
    <div class="rp-grid rp-g2">
        <section class="lx-card rp-card">
            <div class="rp-h">
                <h2>Letters over time</h2>
                <div style="display:flex;gap:10px;align-items:baseline">
                    <small>per {{ $bucket }} · by date received</small>
                    <button type="button" class="lx-linkbtn rp-noprint" style="font-size:12px" @click="volTable = !volTable" x-text="volTable ? 'Show chart' : 'Show table'"></button>
                </div>
            </div>
            <div class="rp-legend">
                <span><i style="background:var(--s-in)"></i>Incoming<b>{{ $volTotals['incoming'] }}</b></span>
                <span><i style="background:var(--s-out)"></i>Outgoing<b>{{ $volTotals['outgoing'] }}</b></span>
                <span><i style="background:var(--s-int)"></i>Internal<b>{{ $volTotals['internal'] }}</b></span>
            </div>

            <div x-show="!volTable">
                <div class="rp-chart" @mouseleave="hover = null">
                    @foreach([1, 0.5, 0] as $g)
                    <div class="rp-gridline" style="top:{{ (1 - $g) * 100 }}%"><span>{{ rtrim(rtrim(number_format($niceMax * $g, 1), '0'), '.') }}</span></div>
                    @endforeach
                    <div class="rp-cols">
                        @foreach($volume as $i => $v)
                        @php $tot = $v['incoming'] + $v['outgoing'] + $v['internal']; @endphp
                        <div class="rp-col" @mouseenter="hover = {{ $i }}" aria-label="{{ $v['label'] }}: {{ $tot }} letters">
                            @if($tot)
                            <div class="rp-stack" style="height:{{ $tot / $niceMax * 100 }}%">
                                @if($v['incoming'])<div style="flex:{{ $v['incoming'] }};background:var(--s-in)"></div>@endif
                                @if($v['outgoing'])<div style="flex:{{ $v['outgoing'] }};background:var(--s-out)"></div>@endif
                                @if($v['internal'])<div style="flex:{{ $v['internal'] }};background:var(--s-int)"></div>@endif
                            </div>
                            @endif
                            <div class="rp-tip" x-show="hover === {{ $i }}" x-cloak style="bottom:calc({{ $tot / $niceMax * 100 }}% + 8px)">
                                <b>{{ $v['label'] }} · {{ $tot }} letter{{ $tot === 1 ? '' : 's' }}</b>
                                <div><i style="background:var(--s-in)"></i>Incoming {{ $v['incoming'] }}</div>
                                <div><i style="background:var(--s-out)"></i>Outgoing {{ $v['outgoing'] }}</div>
                                <div><i style="background:var(--s-int)"></i>Internal {{ $v['internal'] }}</div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                <div class="rp-xl">
                    @foreach($volume as $i => $v)<span>{{ $i % $labelEvery === 0 ? $v['short'] : '' }}</span>@endforeach
                </div>
            </div>
            <div x-show="volTable" x-cloak class="rp-wrap" style="max-height:260px;overflow-y:auto">
                <table class="rp-tbl">
                    <thead><tr><th>{{ ucfirst($bucket) }}</th><th class="num">Incoming</th><th class="num">Outgoing</th><th class="num">Internal</th><th class="num">Total</th></tr></thead>
                    <tbody>
                    @foreach($volume as $v)
                    <tr><td>{{ $v['label'] }}</td><td class="num">{{ $v['incoming'] }}</td><td class="num">{{ $v['outgoing'] }}</td><td class="num">{{ $v['internal'] }}</td><td class="num"><b>{{ $v['incoming'] + $v['outgoing'] + $v['internal'] }}</b></td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="lx-card rp-card">
            <div class="rp-h"><h2>What stands out</h2><small>worked out from this period</small></div>
            <div class="rp-ins">
                @foreach($insights as $in)
                <div class="rp-in {{ $in['tone'] }}">
                    @if($in['tone'] === 'warn')
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
                    @elseif($in['tone'] === 'ok')
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    @else
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 11v5M12 8h.01"/></svg>
                    @endif
                    <span>{!! $in['text'] !!}</span>
                </div>
                @endforeach
            </div>

            <div style="border-top:1px solid var(--lx-border-soft);margin-top:16px;padding-top:14px">
                <div class="rp-h" style="margin-bottom:10px"><h2 style="font-size:13px">Where this period's letters stand</h2></div>
                @if($received)
                <div class="rp-statusbar" role="img" aria-label="Status mix">
                    @foreach($statusMix as $s)@if($s['count'])<div class="lx-dot lx-st-{{ $s['key'] }}" style="width:auto;border-radius:0;flex:{{ $s['count'] }}" title="{{ $s['label'] }}: {{ $s['count'] }}"></div>@endif @endforeach
                </div>
                <div class="rp-slist">
                    @foreach($statusMix as $s)
                    <div><span class="lx-dot lx-st-{{ $s['key'] }}"></span>{{ $s['label'] }}<b>{{ $s['count'] }}</b><em>{{ round($s['count'] / $statusTotal * 100) }}%</em></div>
                    @endforeach
                </div>
                @else
                <div class="rp-empty">No letters in this period.</div>
                @endif
            </div>
        </section>
    </div>

    {{-- ═══ CATEGORIES + SENDERS ═══ --}}
    <div class="rp-grid rp-g2">
        <section class="lx-card rp-card">
            <div class="rp-h"><h2>By category</h2><small>click a category to focus the report on it</small></div>
            @if($byCategory->isNotEmpty())
            <div class="rp-wrap">
                <table class="rp-tbl">
                    <thead><tr><th>Category</th><th>Letters</th><th class="num">vs prev.</th><th class="num">Open</th><th class="num">Past SLA</th><th class="num">Typical reply</th><th class="num">On time</th></tr></thead>
                    <tbody>
                    @foreach($byCategory as $c)
                    @php $cd = $delta($c['count'], $c['prev'], 'pct', null); @endphp
                    <tr>
                        <td><a href="{{ $url(['category' => $c['key']]) }}">{{ $c['label'] }}</a></td>
                        <td><div class="rp-mini"><div class="rp-track"><div class="rp-fill" style="width:{{ $c['count'] / $catMax * 100 }}%"></div></div><b>{{ $c['count'] }}</b></div></td>
                        <td class="num rp-muted">{{ $cd ? $cd['arrow'] . ' ' . $cd['text'] : ($c['prev'] ? '' : 'new') }}</td>
                        <td class="num">{{ $c['open'] ?: '–' }}</td>
                        <td class="num {{ $c['overdue'] ? 'rp-red' : 'rp-muted' }}">{{ $c['overdue'] ?: '–' }}</td>
                        <td class="num">{{ $fmtH($c['median']) }}</td>
                        <td class="num">{{ $c['onTime'] !== null ? $c['onTime'] . '%' : '—' }}</td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="rp-empty">No letters in this period.</div>
            @endif
        </section>

        <section class="lx-card rp-card">
            <div class="rp-h"><h2>Who writes to us</h2><small>by sender type</small></div>
            @if($bySender->isNotEmpty())
            <div class="rp-bars">
                @foreach($bySender as $s)
                <div class="rp-bar" title="{{ $s['label'] }}: {{ $s['count'] }} ({{ round($s['count'] / max(1, $received) * 100) }}%)">
                    <span class="rp-bar-l">{{ $s['label'] }}</span>
                    <div class="rp-track"><div class="rp-fill" style="width:{{ $s['count'] / $senderMax * 100 }}%"></div></div>
                    <span class="rp-bar-v">{{ $s['count'] }}</span>
                </div>
                @endforeach
            </div>
            @else
            <div class="rp-empty">No letters in this period.</div>
            @endif

            <div style="border-top:1px solid var(--lx-border-soft);margin-top:16px;padding-top:14px">
                <div class="rp-h" style="margin-bottom:0"><h2 style="font-size:13px">Busiest days</h2><small>letters received per weekday</small></div>
                @php $peak = $weekdays->sortByDesc('count')->first(); @endphp
                <div class="rp-vbars" style="height:110px">
                    @foreach($weekdays as $w)
                    <div class="rp-vbar" title="{{ $w['label'] }}: {{ $w['count'] }}">
                        <span class="rp-v">{{ $w['count'] ?: '' }}</span>
                        <div class="rp-m" style="height:{{ $w['count'] / $wdMax * 100 }}%;{{ $peak && $w['label'] === $peak['label'] && $w['count'] ? '' : 'background:var(--age-1)' }}"></div>
                    </div>
                    @endforeach
                </div>
                <div class="rp-vlabels">@foreach($weekdays as $w)<span>{{ $w['label'] }}</span>@endforeach</div>
            </div>
        </section>
    </div>

    {{-- ═══ SLA + RESPONSE TIME + AGEING ═══ --}}
    <div class="rp-grid rp-g3">
        <section class="lx-card rp-card">
            <div class="rp-h"><h2>Deadlines met</h2><small>by priority</small></div>
            <div class="rp-pri">
                @foreach($byPriority as $p)
                @php $st = $rateTone($p['rate']); $n = $p['onTime'] + $p['late']; @endphp
                <div class="rp-pri-row">
                    <span class="lx-pill {{ in_array($p['key'], ['urgent', 'high']) ? 'lx-pr-' . $p['key'] : 'lx-tag' }}">{{ $p['label'] }}</span>
                    <div>
                        <div class="rp-track"><div class="rp-fill" style="width:{{ $p['rate'] ?? 0 }}%"></div></div>
                        <div class="rp-pri-meta">
                            {{ $p['target'] }} h target ·
                            @if($n){{ $p['onTime'] }} of {{ $n }} on time · typical {{ $fmtH($p['median']) }}@else no deadlines reached @endif
                        </div>
                    </div>
                    <div style="text-align:right">
                        <div style="font-weight:800;font-size:15px">{{ $p['rate'] !== null ? $p['rate'] . '%' : '—' }}</div>
                        @if($st)<span class="rp-state {{ $st[0] }}">{{ $st[1] }}</span>@endif
                    </div>
                </div>
                @endforeach
            </div>
        </section>

        <section class="lx-card rp-card">
            <div class="rp-h"><h2>How long replies take</h2><small>time to first response</small></div>
            @if($responseDist->sum('count'))
            <div class="rp-vbars">
                @foreach($responseDist as $d)
                <div class="rp-vbar" title="{{ $d['label'] }}: {{ $d['count'] }}">
                    <span class="rp-v">{{ $d['count'] }}</span>
                    <div class="rp-m" style="height:{{ $d['count'] / $distMax * 100 }}%"></div>
                </div>
                @endforeach
            </div>
            <div class="rp-vlabels">@foreach($responseDist as $d)<span>{{ $d['label'] }}</span>@endforeach</div>
            @else
            <div class="rp-empty">No letters in this period have been answered yet.</div>
            @endif
        </section>

        <section class="lx-card rp-card">
            <div class="rp-h"><h2>Open letters by age</h2><a href="{{ route('admin.letters.index', ['view' => 'inbox']) }}" class="lx-linkbtn rp-noprint" style="font-size:12px">Open the desk →</a></div>
            @if($kpis['openNow'])
            <div class="rp-vbars">
                @foreach($ageing as $i => $a)
                <div class="rp-vbar" title="{{ $a['label'] }}: {{ $a['count'] }}">
                    <span class="rp-v">{{ $a['count'] }}</span>
                    <div class="rp-m" style="height:{{ $a['count'] / $ageMax * 100 }}%;background:var(--age-{{ $i + 1 }})"></div>
                </div>
                @endforeach
            </div>
            <div class="rp-vlabels">@foreach($ageing as $a)<span>{{ $a['label'] }}</span>@endforeach</div>
            @else
            <div class="rp-empty">Every letter has been dealt with. Nothing is open.</div>
            @endif
        </section>
    </div>

    {{-- ═══ STAFF ═══ --}}
    <section class="lx-card rp-card">
        <div class="rp-h"><h2>Workload by staff</h2><small>open and overdue are as of now · resolved and reply time are for this period</small></div>
        @if($staff->isNotEmpty() || $unassigned['open'])
        <div class="rp-wrap">
            <table class="rp-tbl">
                <thead><tr><th>Staff member</th><th class="num">Open</th><th class="num">Past SLA</th><th class="num">Resolved</th><th class="num">Typical reply</th></tr></thead>
                <tbody>
                @if($unassigned['open'])
                <tr>
                    <td><a href="{{ route('admin.letters.index', ['view' => 'unassigned']) }}" style="color:var(--lx-amber)">Unassigned</a></td>
                    <td class="num">{{ $unassigned['open'] }}</td>
                    <td class="num {{ $unassigned['overdue'] ? 'rp-red' : 'rp-muted' }}">{{ $unassigned['overdue'] ?: '–' }}</td>
                    <td class="num rp-muted">–</td><td class="num rp-muted">–</td>
                </tr>
                @endif
                @foreach($staff as $s)
                <tr>
                    <td>
                        <span style="display:inline-flex;align-items:center;gap:8px">
                            <span class="lx-mini-ava">{{ strtoupper(mb_substr($s['name'], 0, 1)) }}</span>{{ $s['name'] }}
                        </span>
                    </td>
                    <td class="num">{{ $s['open'] ?: '–' }}</td>
                    <td class="num {{ $s['overdue'] ? 'rp-red' : 'rp-muted' }}">{{ $s['overdue'] ?: '–' }}</td>
                    <td class="num">{{ $s['resolved'] ?: '–' }}</td>
                    <td class="num">{{ $fmtH($s['median']) }}</td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="rp-empty">No letters have been assigned or answered yet.</div>
        @endif
    </section>
</div>
@endsection
