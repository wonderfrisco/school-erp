@extends('layouts.app')
@section('page_title','Alumni Analytics')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Analytics</span>
@endsection

@include('admin.alumni._styles')

@php
    $cur     = school_currency();
    $tot     = max($total, 1);
    $pct     = fn ($n, $of = null) => (int) round($n / max($of ?? $tot, 1) * 100);
    $money0  = fn ($v) => $cur.' '.number_format((float) $v, $v >= 1000 ? 0 : 2);
    $short   = fn ($v) => $v >= 1000000 ? round($v / 1000000, 1).'m' : ($v >= 1000 ? round($v / 1000, 1).'k' : number_format($v, 0));
    $growMax = max($growth->max('total'), 1);
    $moneyMax = max($money->max('total'), 0.01);
    $change  = function ($now, $was) {
        if ($was <= 0) return $now > 0 ? ['New this year', 'up'] : null;
        $d = (int) round(($now - $was) / $was * 100);
        return [($d >= 0 ? '+' : '').$d.'% on last year', $d >= 0 ? 'up' : 'down'];
    };
    $raisedChange = $change($stats['raised_now'], $stats['raised_was']);
    $rows = $yearGroups->values()->all();
@endphp

@push('styles')
<style>
.ax-pane{display:flex;flex-direction:column;gap:16px;min-width:0}
.an-delta{display:inline-block;font-size:11px;font-weight:700;padding:1px 7px;border-radius:99px;margin-left:4px}
.an-delta.up{background:var(--ax-green-soft);color:var(--ax-green)}
.an-delta.down{background:var(--ax-red-soft);color:var(--ax-red)}
/* funnel */
.an-fun{display:grid;grid-template-columns:minmax(120px,180px) minmax(0,1fr) 110px;gap:12px;align-items:center;padding:7px 0}
@media (max-width:640px){.an-fun{grid-template-columns:minmax(0,1fr) 92px}.an-fun .bar{grid-column:1 / -1;order:3}}
.an-fun .l{font-size:12.5px;font-weight:600}
.an-fun .bar{height:22px;border-radius:6px;background:var(--ax-surface-3);overflow:hidden;position:relative}
.an-fun .bar span{display:block;height:100%;border-radius:4px;background:var(--ax-accent)}
.an-fun .v{text-align:right;font-size:12.5px;font-variant-numeric:tabular-nums}
.an-fun .v b{font-weight:800}
.an-fun .v small{display:block;font-size:11px;color:var(--ax-muted)}
.an-fun .drop{color:var(--ax-red)}
/* columns */
.an-cols{display:grid;gap:8px;align-items:end;height:170px;padding-top:20px}
.an-c{display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;min-width:0}
.an-c-v{font-size:10.5px;font-weight:700;color:var(--ax-sub);margin-bottom:4px;font-variant-numeric:tabular-nums;white-space:nowrap}
.an-c-stack{width:100%;max-width:40px;display:flex;flex-direction:column-reverse;gap:2px}
.an-c-stack span{display:block;width:100%;min-height:0}
.an-c-stack span:last-child{border-radius:4px 4px 0 0}
.an-c-zero{width:100%;max-width:40px;height:2px;background:var(--ax-surface-3)}
.an-c-l{font-size:11px;color:var(--ax-muted);margin-top:6px;font-weight:600}
.an-c.now .an-c-l{color:var(--ax-text)}
.an-c:hover .an-c-stack{filter:brightness(1.08)}
.an-key{display:flex;gap:14px;flex-wrap:wrap;font-size:11.5px;color:var(--ax-muted)}
.an-key i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px;vertical-align:-1px}
.an-toggle{display:inline-flex;border:1px solid var(--ax-border);border-radius:9px;padding:2px;background:var(--ax-surface-2)}
.an-toggle button{border:0;background:none;font-size:11.5px;font-weight:600;color:var(--ax-muted);padding:4px 10px;border-radius:7px;cursor:pointer;font-family:inherit}
.an-toggle button.on{background:var(--ax-surface);color:var(--ax-text);box-shadow:var(--ax-shadow)}
.an-tbl{width:100%;border-collapse:collapse;font-size:12.5px}
.an-tbl th{text-align:left;font-size:11px;font-weight:700;color:var(--ax-muted);text-transform:uppercase;letter-spacing:.05em;padding:8px;border-bottom:1px solid var(--ax-border)}
.an-tbl td{padding:8px;border-bottom:1px solid var(--ax-border-soft);font-variant-numeric:tabular-nums}
.an-tbl .n{text-align:right}
/* year table */
.an-yt{width:100%;border-collapse:collapse;font-size:12.5px}
.an-yt th{position:sticky;top:0;background:var(--ax-surface);z-index:1;text-align:right;font-size:10.5px;font-weight:700;color:var(--ax-muted);text-transform:uppercase;letter-spacing:.03em;padding:9px 6px;border-bottom:1px solid var(--ax-border);white-space:nowrap}
.an-yt th:first-child{text-align:left;padding-left:18px}
.an-yt th button{all:unset;cursor:pointer;display:inline-flex;align-items:center;gap:3px}
.an-yt th button:hover,.an-yt th button.on{color:var(--ax-text)}
.an-yt td{padding:8px 6px;border-bottom:1px solid var(--ax-border-soft);text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.an-yt td:first-child{text-align:left;padding-left:18px}
.an-yt th:last-child,.an-yt td:last-child{padding-right:18px}
@media (max-width:1300px){.an-pc i{display:none}}
.an-yt tr:hover td{background:var(--ax-surface-2)}
.an-yt a{font-weight:700}
.an-yt a:hover{color:var(--ax-accent)}
.an-pc{display:inline-flex;align-items:center;gap:5px;justify-content:flex-end}
.an-pc i{display:block;width:26px;height:5px;border-radius:99px;background:var(--ax-surface-3);overflow:hidden}
.an-pc i span{display:block;height:100%;background:var(--ax-accent);border-radius:99px}
.an-pc b{font-weight:600;min-width:32px}
.an-pc.low b{color:var(--ax-red)}
.an-scroll{max-height:460px;overflow:auto}
/* bar lists (partial) */
.an-hb+.an-hb{margin-top:10px}
.an-hb-h{display:flex;justify-content:space-between;gap:10px;font-size:12.5px}
.an-hb-h span:first-child{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.an-hb-h span:last-child{flex-shrink:0;color:var(--ax-sub);font-weight:600;font-variant-numeric:tabular-nums}
.an-hb-h small{font-weight:500;color:var(--ax-faint);font-size:11px}
.an-hb-b{height:6px;border-radius:99px;background:var(--ax-surface-3);margin-top:5px;overflow:hidden}
.an-hb-b span{display:block;height:100%;border-radius:99px;background:var(--ax-accent)}
.an-empty{padding:18px 0;text-align:center;color:var(--ax-muted);font-size:12.5px}
.an-note{font-size:11.5px;color:var(--ax-faint);margin-top:12px}
.an-mini{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.an-mini div{padding:12px 14px;border-radius:12px;background:var(--ax-surface-2);border:1px solid var(--ax-border-soft)}
.an-mini small{display:block;font-size:11.5px;color:var(--ax-muted);font-weight:600}
.an-mini b{display:block;font-size:20px;font-weight:800;letter-spacing:-.02em;margin-top:2px;font-variant-numeric:tabular-nums}
</style>
@endpush

@section('content')
<div class="ax">

{{-- ── Header ── --}}
<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.overview') }}">Alumni</a></div>
        <h1 class="ax-title">Analytics</h1>
        <div class="ax-head-sub">How reachable and engaged alumni are, where they are, and what the association has raised.</div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.alumni.year-groups.index') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            Year groups
        </a>
    </div>
</div>

{{-- ── KPIs ── --}}
<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Alumni on record</div>
        <div class="ax-kpi-v">{{ number_format($stats['total']) }}</div>
        <div class="ax-kpi-f">{{ number_format($stats['new_12m']) }} added in the last 12 months</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Phone confirmed</div>
        <div class="ax-kpi-v">{{ $pct($stats['confirmed']) }}%</div>
        <div class="ax-meter"><span style="width: {{ $pct($stats['confirmed']) }}%"></span></div>
        <div class="ax-kpi-f">{{ number_format($stats['confirmed']) }} can be reached for sure</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Used the portal this year</div>
        <div class="ax-kpi-v">{{ $pct($stats['active']) }}%</div>
        <div class="ax-meter"><span style="width: {{ $pct($stats['active']) }}%"></span></div>
        <div class="ax-kpi-f">{{ number_format($stats['active']) }} signed in, last 12 months</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Raised in {{ now()->format('Y') }}</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money0($stats['raised_now']) }}</div>
        <div class="ax-kpi-f">@if($raisedChange)<span class="an-delta {{ $raisedChange[1] }}" style="margin-left:0">{{ $raisedChange[0] }}</span>@else Dues and donations @endif</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Living abroad</div>
        <div class="ax-kpi-v">{{ number_format($stats['abroad']) }}</div>
        <div class="ax-kpi-f">{{ $stats['countries'] ? 'In '.$stats['countries'].' '.Str::plural('country', $stats['countries']) : 'Nobody has said so yet' }}</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
    <div class="ax-pane">
        {{-- ═════ Reach funnel ═════ --}}
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Reach</div><div class="ax-card-s">Each step as a share of the {{ number_format($total) }} alumni on record</div></div></div>
            <div class="ax-card-b" style="padding-top:2px">
                @foreach($funnel as $i => [$label, $n])
                    @php
                        $prev = $i > 0 ? $funnel[$i - 1][1] : null;
                        $drop = $prev ? $prev - $n : 0;
                    @endphp
                    <div class="an-fun" title="{{ $label }}: {{ number_format($n) }} ({{ $pct($n) }}%)">
                        <div class="l">{{ $label }}</div>
                        <div class="bar"><span style="width: {{ $n ? max(1, $pct($n)) : 0 }}%"></span></div>
                        <div class="v"><b>{{ number_format($n) }}</b> · {{ $pct($n) }}%
                            @if($i > 0 && $i < 5 && $drop > 0)<small class="drop">{{ number_format($drop) }} fewer</small>@endif
                        </div>
                    </div>
                @endforeach
                <div class="an-note">Being listed in the directory is each person's own choice, so it isn't a drop-off.</div>
            </div>
        </div>

        {{-- ═════ Year groups ═════ --}}
        <div class="ax-card" x-data="anYears(@js($rows))">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Year group engagement</div><div class="ax-card-s">@if($latestDue)Dues: share paid in full for “{{ $latestDue->title }}”.@else No open dues charge yet. @endif Click a heading to sort.</div></div>
            </div>
            @if($yearGroups->isEmpty())
                <div class="an-empty" style="padding:30px">No alumni yet.</div>
            @else
            <div class="an-scroll">
                <table class="an-yt">
                    <thead><tr>
                        @foreach(['year' => 'Class', 'members' => 'Members', 'phones' => 'Phone', 'verified' => 'Confirmed', 'accounts' => 'Portal', 'recent' => 'Active', 'dues' => 'Dues paid', 'given' => 'Given'] as $k => $label)
                        <th><button type="button" @click="sortBy('{{ $k }}')" :class="key === '{{ $k }}' && 'on'">{{ $label }}<span x-show="key === '{{ $k }}'" x-text="dir === 'asc' ? '↑' : '↓'"></span></button></th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        <template x-for="r in sorted" :key="r.year">
                            <tr>
                                <td><a :href="'{{ url('admin/alumni/year-groups') }}/' + r.year" x-text="r.year"></a></td>
                                <td x-text="r.members.toLocaleString()"></td>
                                @foreach(['phones', 'verified', 'accounts', 'recent'] as $k)
                                <td><span class="an-pc" :class="r.{{ $k }} < 25 && 'low'"><i><span :style="'width:' + r.{{ $k }} + '%'"></span></i><b x-text="r.{{ $k }} + '%'"></b></span></td>
                                @endforeach
                                <td><template x-if="r.dues === null"><span style="color:var(--ax-faint)">—</span></template><template x-if="r.dues !== null"><span class="an-pc" :class="r.dues < 25 && 'low'"><i><span :style="'width:' + r.dues + '%'"></span></i><b x-text="r.dues + '%'"></b></span></template></td>
                                <td x-text="r.given > 0 ? r.given.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '—'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            @endif
        </div>

        {{-- ═════ Money ═════ --}}
        <div class="ax-card" x-data="{ table: false }">
            <div class="ax-card-h" style="align-items:center">
                <div><div class="ax-card-t">Money raised, by year</div><div class="ax-card-s">{{ $money0($stats['raised_all']) }} in all · dues and donations paid in each calendar year</div></div>
                <div class="an-toggle" role="group" aria-label="Chart or table">
                    <button type="button" :class="!table && 'on'" @click="table = false">Chart</button>
                    <button type="button" :class="table && 'on'" @click="table = true">Table</button>
                </div>
            </div>
            <div class="ax-card-b" style="padding-top:0">
                <div x-show="!table">
                    <div class="an-key"><span><i style="background:var(--ax-accent)"></i>Dues</span><span><i style="background:var(--ax-blue)"></i>Donations</span></div>
                    <div class="an-cols" style="grid-template-columns:repeat({{ $money->count() }},minmax(0,1fr))">
                        @foreach($money as $m)
                        <div class="an-c {{ $loop->last ? 'now' : '' }}" title="{{ $m['year'] }}: dues {{ $money0($m['dues']) }}, donations {{ $money0($m['gifts']) }}">
                            @if($m['total'] > 0)
                                <div class="an-c-v">{{ $short($m['total']) }}</div>
                                <div class="an-c-stack" style="height: {{ max(3, round($m['total'] / $moneyMax * 100)) }}%">
                                    @if($m['dues'] > 0)<span style="flex: {{ $m['dues'] }};background:var(--ax-accent)"></span>@endif
                                    @if($m['gifts'] > 0)<span style="flex: {{ $m['gifts'] }};background:var(--ax-blue)"></span>@endif
                                </div>
                            @else
                                <div class="an-c-zero"></div>
                            @endif
                            <div class="an-c-l">{{ $m['year'] }}</div>
                        </div>
                        @endforeach
                    </div>
                </div>
                <table class="an-tbl" x-show="table" x-cloak>
                    <thead><tr><th>Year</th><th class="n">Dues</th><th class="n">Donations</th><th class="n">Total</th></tr></thead>
                    <tbody>
                        @foreach($money->reverse() as $m)
                        <tr><td>{{ $m['year'] }}</td><td class="n">{{ number_format($m['dues'], 2) }}</td><td class="n">{{ number_format($m['gifts'], 2) }}</td><td class="n"><b>{{ number_format($m['total'], 2) }}</b></td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ax-grid ax-g-half">
            <div class="ax-card">
                <div class="ax-card-h"><div><div class="ax-card-t">Industries</div><div class="ax-card-s">Where alumni work</div></div></div>
                <div class="ax-card-b" style="padding-top:2px">@include('admin.alumni._bars', ['rows' => $industries, 'of' => $total, 'empty' => 'Alumni add their industry on the portal profile.'])</div>
            </div>
            <div class="ax-card">
                <div class="ax-card-h"><div><div class="ax-card-t">Where they studied next</div><div class="ax-card-s">Top institutions after school</div></div></div>
                <div class="ax-card-b" style="padding-top:2px">@include('admin.alumni._bars', ['rows' => $institutions, 'empty' => 'Alumni add education on the portal profile.'])</div>
            </div>
        </div>
    </div>

    {{-- ═════ Side ═════ --}}
    <div class="ax-pane">
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">New records, last 12 months</div><div class="ax-card-s">{{ number_format($stats['new_12m']) }} added · graduates, sign-ups, imports and staff</div></div></div>
            <div class="ax-card-b" style="padding-top:0">
                <div class="an-cols" style="grid-template-columns:repeat(12,minmax(0,1fr));gap:4px;height:140px">
                    @foreach($growth as $g)
                    <div class="an-c {{ $loop->last ? 'now' : '' }}" title="{{ $g['full'] }}: {{ number_format($g['total']) }} added ({{ number_format($g['graduation']) }} graduated in the system)">
                        @if($g['total'] > 0)
                            <div class="an-c-v">{{ $short($g['total']) }}</div>
                            <div class="an-c-stack" style="height: {{ max(3, round($g['total'] / $growMax * 100)) }}%"><span style="flex:1;background:var(--ax-accent)"></span></div>
                        @else
                            <div class="an-c-zero"></div>
                        @endif
                        <div class="an-c-l" style="font-size:10px">{{ mb_substr($g['label'], 0, 1) }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Regions of Ghana</div><div class="ax-card-s">{{ $stats['region_known'] ? $pct($stats['region_known']).'% have told us their region' : 'Where alumni live in Ghana' }}</div></div></div>
            <div class="ax-card-b" style="padding-top:2px">@include('admin.alumni._bars', ['rows' => $regions, 'of' => $stats['region_known'], 'empty' => 'Alumni add their region on the portal profile.'])</div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Living abroad</div><div class="ax-card-s">Top countries outside Ghana</div></div></div>
            <div class="ax-card-b" style="padding-top:2px">@include('admin.alumni._bars', ['rows' => $abroad, 'empty' => 'Nobody has said they live abroad.'])</div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Mentoring &amp; opportunities</div><div class="ax-card-s"><a href="{{ route('admin.alumni.mentorship.index') }}" style="color:var(--ax-accent);font-weight:600">Open mentorship →</a></div></div></div>
            <div class="ax-card-b" style="padding-top:2px">
                <div class="an-mini">
                    <div><small>Approved mentors</small><b>{{ number_format($mentoring['mentors']) }}</b></div>
                    <div><small>Students helped</small><b>{{ number_format($mentoring['helped']) }}</b></div>
                    <div><small>Active now</small><b>{{ number_format($mentoring['active']) }}</b></div>
                    <div><small>Live opportunities</small><b>{{ number_format($mentoring['opportunities']) }}</b></div>
                </div>
                <div class="an-note">{{ number_format($mentoring['requests']) }} mentoring {{ Str::plural('request', $mentoring['requests']) }} in all.</div>
            </div>
        </div>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
function anYears(rows) {
    return {
        rows, key: 'year', dir: 'desc',
        sortBy(k) { if (this.key === k) { this.dir = this.dir === 'asc' ? 'desc' : 'asc'; } else { this.key = k; this.dir = k === 'year' ? 'desc' : 'desc'; } },
        get sorted() {
            const k = this.key, m = this.dir === 'asc' ? 1 : -1;
            return [...this.rows].sort((a, b) => {
                const x = a[k] ?? -1, y = b[k] ?? -1;
                return (k === 'year' ? (+x - +y) : (x - y)) * m || (+b.year - +a.year);
            });
        },
    };
}
</script>
@endpush
