@extends('layouts.app')
@section('page_title','Alumni Year Groups')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Year Groups</span>
@endsection

@include('admin.alumni._styles')

@php
    $flagLabel = [
        'no_leader'   => 'No leader',
        'no_whatsapp' => 'No WhatsApp link',
        'low_reach'   => 'Low reach',
    ];
    $cards = $rows->map(fn ($r) => [
        'year' => $r->year, 'name' => (string) $r->name, 'members' => $r->members, 'reach' => $r->reach, 'flags' => $r->flags,
    ])->values();
@endphp

@push('styles')
<style>
.ax-yg-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:14px}
.ax-yg{display:flex;flex-direction:column;gap:12px;padding:16px;border-radius:16px;background:var(--ax-surface);border:1px solid var(--ax-border);box-shadow:var(--ax-shadow);transition:all .15s}
.ax-yg:hover{border-color:color-mix(in srgb,var(--ax-accent) 40%,var(--ax-border));transform:translateY(-2px);box-shadow:0 10px 24px -14px rgba(15,23,42,.35)}
.ax-yg-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}
.ax-yg-y{font-size:11px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--ax-faint)}
.ax-yg-n{font-size:24px;font-weight:800;letter-spacing:-.02em;line-height:1.05;margin-top:2px;font-variant-numeric:tabular-nums}
.ax-yg-nick{font-size:12.5px;color:var(--ax-accent);font-weight:600;margin-top:3px;min-height:16px}
.ax-yg-m{text-align:right}
.ax-yg-m b{display:block;font-size:20px;font-weight:800;font-variant-numeric:tabular-nums;line-height:1}
.ax-yg-m span{font-size:11px;color:var(--ax-muted)}
.ax-stack{display:flex;height:8px;border-radius:99px;overflow:hidden;background:var(--ax-s3);gap:2px}
.ax-stack span{display:block;height:100%}
.ax-stack .s1{background:var(--ax-s1)} .ax-stack .s2{background:var(--ax-s2)} .ax-stack .s3{background:var(--ax-s3)}
.ax-stack-l{display:flex;justify-content:space-between;font-size:11.5px;color:var(--ax-muted);margin-top:6px;font-variant-numeric:tabular-nums}
.ax-stack-l b{color:var(--ax-text)}
.ax-yg-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.ax-yg-stats div{padding:8px 10px;border-radius:10px;background:var(--ax-surface-2)}
.ax-yg-stats b{display:block;font-size:15px;font-weight:700;font-variant-numeric:tabular-nums}
.ax-yg-stats span{font-size:10.5px;color:var(--ax-muted);font-weight:600}
.ax-yg-f{margin-top:auto;display:flex;align-items:center;justify-content:space-between;gap:8px;padding-top:10px;border-top:1px dashed var(--ax-border);font-size:12px}
.ax-yg-lead{display:flex;align-items:center;gap:7px;min-width:0;color:var(--ax-sub)}
.ax-yg-lead span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ax-yg-lead svg{width:14px;height:14px;flex-shrink:0;color:var(--ax-faint)}
.ax-wa{display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:600;white-space:nowrap}
.ax-wa svg{width:14px;height:14px}
.ax-wa.on{color:var(--ax-green)} .ax-wa.off{color:var(--ax-faint)}
.ax-flags{display:flex;flex-wrap:wrap;gap:5px}
.ax-flag{font-size:10.5px;font-weight:700;padding:2px 7px;border-radius:6px;background:var(--ax-amber-soft);color:var(--ax-amber)}
.ax-flag.red{background:var(--ax-red-soft);color:var(--ax-red)}
.ax-legend{display:flex;flex-wrap:wrap;gap:14px;font-size:12px;color:var(--ax-muted);align-items:center}
.ax-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px;vertical-align:-1px}
.ax-yg-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;margin-bottom:14px}
.ax-yg-bar .ax-in{flex:0 1 300px}
.ax-yg-bar .ax-in input{padding-right:12px;background:var(--ax-surface)}
.ax-none{padding:40px 20px;text-align:center;color:var(--ax-muted);font-size:13px}
</style>
@endpush

@section('content')
<div class="ax" x-data="axYearGroups(@js($cards))">

{{-- ── Header ── --}}
<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.overview') }}">Alumni</a></div>
        <h1 class="ax-title">Year groups</h1>
        <div class="ax-head-sub">
            @if($summary['groups'])
                <b>{{ number_format($summary['groups']) }}</b> classes · <b>{{ number_format($summary['members']) }}</b> alumni · every graduation year is its own group
            @else
                Every graduation year becomes a year group with its own leaders and WhatsApp group.
            @endif
        </div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.alumni.directory.index') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Directory
        </a>
        @can('manage_alumni')
        <a href="{{ route('admin.alumni.association.index') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            Association
        </a>
        @endcan
    </div>
</div>

@if($rows->isEmpty())
    <div class="ax-card ax-none">
        <p style="font-weight:700;color:var(--ax-text);font-size:14px">No year groups yet</p>
        <p style="margin-top:4px">Year groups appear once alumni are added or a class graduates.</p>
        @can('manage_alumni')
        <div style="margin-top:14px;display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
            <a href="{{ route('admin.alumni.directory.create') }}" class="ax-tb ax-tb-primary">Add alumni</a>
            <a href="{{ route('admin.alumni.import.index') }}" class="ax-tb">Import a list</a>
        </div>
        @endcan
    </div>
@else

{{-- ── KPIs ── --}}
<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Year groups</div>
        <div class="ax-kpi-v">{{ number_format($summary['groups']) }}</div>
        <div class="ax-kpi-f">Largest: Class of {{ $summary['largest']->year }} ({{ number_format($summary['largest']->members) }})</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Alumni</div>
        <div class="ax-kpi-v">{{ number_format($summary['members']) }}</div>
        <div class="ax-kpi-f">{{ number_format($summary['active']) }} active on the portal in 90 days</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Phone confirmed</div>
        <div class="ax-kpi-v">{{ $summary['reach'] }}%</div>
        <div class="ax-meter"><span style="width: {{ $summary['reach'] }}%"></span></div>
        <div class="ax-kpi-f">@if($summary['best'])Best: Class of {{ $summary['best']->year }} at {{ $summary['best']->reach }}%@else Across all classes @endif</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">With a leader</div>
        <div class="ax-kpi-v">{{ $summary['led'] }}<span style="font-size:15px;color:var(--ax-faint);font-weight:700"> / {{ $summary['groups'] }}</span></div>
        <div class="ax-meter"><span style="width: {{ (int) round($summary['led'] / max($summary['groups'], 1) * 100) }}%"></span></div>
        <div class="ax-kpi-f">Leaders can rally their class</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">WhatsApp linked</div>
        <div class="ax-kpi-v">{{ $summary['whatsapp'] }}<span style="font-size:15px;color:var(--ax-faint);font-weight:700"> / {{ $summary['groups'] }}</span></div>
        <div class="ax-meter"><span style="width: {{ (int) round($summary['whatsapp'] / max($summary['groups'], 1) * 100) }}%"></span></div>
        <div class="ax-kpi-f">Shown to members on the portal</div>
    </div>
</div>

{{-- ── Quick views + search ── --}}
<nav class="ax-views" aria-label="Quick views">
    <button type="button" class="ax-view" :class="view === '' && 'on'" @click="view = ''">All classes <b>{{ $summary['groups'] }}</b></button>
    @foreach($flagLabel as $key => $label)
        @if($flagCounts[$key])
        <button type="button" class="ax-view warn" :class="view === '{{ $key }}' && 'on'" @click="view = view === '{{ $key }}' ? '' : '{{ $key }}'">{{ $label }} <b>{{ $flagCounts[$key] }}</b></button>
        @endif
    @endforeach
</nav>

<div class="ax-yg-bar">
    <label class="ax-in">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        <input type="search" x-model.debounce.150ms="q" placeholder="Find a year or nickname…" aria-label="Find a year group">
    </label>
    <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
        <div class="ax-legend" aria-hidden="true">
            <span><i style="background:var(--ax-s1)"></i>Phone confirmed</span>
            <span><i style="background:var(--ax-s2)"></i>Phone not confirmed</span>
            <span><i style="background:var(--ax-s3)"></i>No phone</span>
        </div>
        <select class="ax-sel" x-model="sort" aria-label="Sort year groups">
            <option value="new">Newest class first</option>
            <option value="old">Oldest class first</option>
            <option value="big">Largest first</option>
            <option value="reach">Lowest reach first</option>
        </select>
    </div>
</div>

{{-- ── Cards ── --}}
<div class="ax-yg-grid">
    @foreach($rows as $r)
    @php
        $m = max($r->members, 1);
        $w1 = round($r->verified / $m * 100, 2);
        $w2 = round($r->phone_only / $m * 100, 2);
    @endphp
    <a href="{{ route('admin.alumni.year-groups.show', $r->year) }}" class="ax-yg"
       x-show="shows('{{ $r->year }}')" :style="'order:' + rank('{{ $r->year }}')">
        <div class="ax-yg-top">
            <div style="min-width:0">
                <div class="ax-yg-y">Class of</div>
                <div class="ax-yg-n">{{ $r->year }}</div>
                <div class="ax-yg-nick">{{ $r->name }}</div>
            </div>
            <div class="ax-yg-m"><b>{{ number_format($r->members) }}</b><span>{{ Str::plural('member', $r->members) }}</span></div>
        </div>

        <div>
            <div class="ax-stack" role="img" aria-label="{{ $r->verified }} phone confirmed, {{ $r->phone_only }} not confirmed, {{ $r->no_phone }} without a phone">
                @if($w1 > 0)<span class="s1" style="width: {{ $w1 }}%"></span>@endif
                @if($w2 > 0)<span class="s2" style="width: {{ $w2 }}%"></span>@endif
            </div>
            <div class="ax-stack-l"><span><b>{{ $r->reach }}%</b> confirmed</span><span>{{ $r->no_phone ? number_format($r->no_phone).' without a phone' : 'All have a phone' }}</span></div>
        </div>

        <div class="ax-yg-stats">
            <div><b>{{ number_format($r->with_account) }}</b><span>Portal</span></div>
            <div><b>{{ number_format($r->active) }}</b><span>Active 90d</span></div>
            <div><b>{{ $r->leaders }}</b><span>{{ Str::plural('Leader', $r->leaders) }}</span></div>
        </div>

        @if($r->flags)
        <div class="ax-flags">
            @foreach($r->flags as $f)<span class="ax-flag {{ $f === 'low_reach' ? 'red' : '' }}">{{ $flagLabel[$f] }}</span>@endforeach
        </div>
        @endif

        <div class="ax-yg-f">
            <div class="ax-yg-lead">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                <span>{{ $r->leader ?? 'No leader yet' }}</span>
            </div>
            <span class="ax-wa {{ $r->whatsapp ? 'on' : 'off' }}">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                {{ $r->whatsapp ? 'WhatsApp' : 'No group' }}
            </span>
        </div>
    </a>
    @endforeach
</div>
<div class="ax-card ax-none" x-show="visible === 0" x-cloak style="margin-top:4px">No year group matches. <button type="button" @click="q = ''; view = ''" style="color:var(--ax-accent);font-weight:600">Show all</button></div>
@endif

</div>
@endsection

@push('scripts')
<script>
function axYearGroups(cards) {
    return {
        cards, q: '', view: '', sort: 'new',
        get list() {
            const q = this.q.trim().toLowerCase();
            let l = this.cards.filter(c =>
                (!this.view || c.flags.includes(this.view)) &&
                (!q || c.year.includes(q) || c.name.toLowerCase().includes(q)));
            const by = {
                new: (a, b) => b.year.localeCompare(a.year),
                old: (a, b) => a.year.localeCompare(b.year),
                big: (a, b) => b.members - a.members,
                reach: (a, b) => a.reach - b.reach || b.members - a.members,
            }[this.sort];
            return l.sort(by);
        },
        get visible() { return this.list.length; },
        shows(y) { return this.list.some(c => c.year === y); },
        rank(y) { return this.list.findIndex(c => c.year === y); },
    };
}
</script>
@endpush
