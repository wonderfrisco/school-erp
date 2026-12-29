@extends('layouts.app')
@section('page_title','Alumni Fundraising')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Fundraising</span>
@endsection

@include('admin.alumni._styles')

@php
    $cur      = school_currency();
    $money    = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $short    = fn ($v) => $v >= 1000000 ? number_format($v / 1000000, 1).'m' : ($v >= 1000 ? number_format($v / 1000, 1).'k' : number_format($v));
    $openPct  = $openTarget > 0 ? (int) min(100, floor($openRaised / $openTarget * 100)) : 0;
    $peak     = max($months->max('total'), 1);
    $mixTotal = max($methodMix->sum('total'), 1);
    $yearMax  = max($byYear->max('total') ?? 0, 1);
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($name) => 'hsl('.(crc32((string) $name) % 360).' 62% 42%)';
    $group    = fn ($p) => match ($p->status) { 'active' => 'open', 'draft' => 'draft', default => 'done' };
    $counts   = $projects->groupBy($group)->map->count();
    $timing   = function ($p) {
        if ($p->status === 'draft') return ['p-none', 'Draft — hidden from alumni'];
        if ($p->status === 'completed') return ['p-idle', 'Completed'];
        if ($p->status === 'closed') return ['p-none', 'Closed'];
        if ($p->starts_on && $p->starts_on->gt(today())) return ['p-idle', 'Opens '.$p->starts_on->format('j M')];
        if ($p->ends_on && $p->ends_on->lt(today())) return ['p-red', 'Ended '.$p->ends_on->format('j M Y')];
        if ($p->ends_on) {
            $d = (int) today()->diffInDays($p->ends_on);
            return [$d <= 14 ? 'p-never' : 'p-active', $d === 0 ? 'Last day' : $d.' '.Str::plural('day', $d).' left'];
        }
        return ['p-active', 'Open for donations'];
    };
@endphp

@push('styles')
<style>
.ax-pane{display:flex;flex-direction:column;gap:16px;min-width:0}
.ax-banner{display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:14px;margin-bottom:16px;font-size:13px;
    background:var(--ax-amber-soft);color:var(--ax-amber);border:1px solid color-mix(in srgb,var(--ax-amber) 25%,transparent)}
.ax-banner svg{width:20px;height:20px;flex-shrink:0}
.ax-banner a{margin-left:auto;font-weight:700;white-space:nowrap}
.ax-banner.red{background:var(--ax-red-soft);color:var(--ax-red);border-color:color-mix(in srgb,var(--ax-red) 25%,transparent)}
.ax-tabs{display:inline-flex;gap:2px;padding:3px;border-radius:10px;background:var(--ax-surface-3);flex-wrap:wrap}
.ax-tabs button{border:0;background:none;padding:5px 11px;border-radius:8px;font-size:12px;font-weight:600;color:var(--ax-muted);cursor:pointer;font-family:inherit}
.ax-tabs button b{font-weight:700;margin-left:4px;color:var(--ax-faint)}
.ax-tabs button.on{background:var(--ax-surface);color:var(--ax-text);box-shadow:var(--ax-shadow)}
.ax-projs{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px;padding:4px 18px 18px}
.ax-proj{display:flex;flex-direction:column;gap:12px;padding:16px;border-radius:14px;border:1px solid var(--ax-border);background:var(--ax-surface);transition:all .15s}
.ax-proj:hover{border-color:color-mix(in srgb,var(--ax-accent) 40%,var(--ax-border));transform:translateY(-2px);box-shadow:0 10px 24px -14px rgba(15,23,42,.35)}
.ax-proj.draft{background:var(--ax-surface-2);border-style:dashed}
.ax-proj-t{font-size:15px;font-weight:700;letter-spacing:-.01em;line-height:1.3}
.ax-proj:hover .ax-proj-t{color:var(--ax-accent)}
.ax-proj-s{font-size:12.5px;color:var(--ax-muted);margin-top:4px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.ax-proj-raised{display:flex;align-items:baseline;justify-content:space-between;gap:8px}
.ax-proj-raised b{font-size:20px;font-weight:800;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
.ax-proj-raised span{font-size:12px;color:var(--ax-muted);font-variant-numeric:tabular-nums}
.ax-pbar{height:9px;border-radius:99px;background:var(--ax-surface-3);overflow:hidden;margin-top:8px}
.ax-pbar span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,var(--ax-accent),color-mix(in srgb,var(--ax-accent) 70%,#22d3ee))}
.ax-pbar.done span{background:var(--ax-green)}
.ax-proj-f{margin-top:auto;display:flex;align-items:center;justify-content:space-between;gap:8px;padding-top:10px;border-top:1px dashed var(--ax-border);font-size:12px;color:var(--ax-muted)}
.ax-proj-f b{color:var(--ax-text);font-variant-numeric:tabular-nums}
.ax-bars6{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;align-items:end;height:150px;padding-top:18px}
.ax-b6{display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%}
.ax-b6-v{font-size:10.5px;font-weight:700;color:var(--ax-sub);margin-bottom:4px;font-variant-numeric:tabular-nums;white-space:nowrap}
.ax-b6-bar{width:100%;max-width:38px;border-radius:6px 6px 0 0;background:var(--ax-accent);min-height:2px}
.ax-b6-bar.zero{background:var(--ax-surface-3)}
.ax-b6-l{font-size:11px;color:var(--ax-muted);margin-top:6px;font-weight:600}
.ax-b6.now .ax-b6-l{color:var(--ax-text)}
.ax-bars div+div{margin-top:10px}
.ax-bars .h{display:flex;justify-content:space-between;font-size:12.5px;gap:10px}
.ax-bars .h span:last-child{color:var(--ax-muted);font-variant-numeric:tabular-nums;white-space:nowrap}
.ax-bars .b{height:6px;border-radius:99px;background:var(--ax-surface-3);margin-top:5px;overflow:hidden}
.ax-bars .b span{display:block;height:100%;background:var(--ax-accent);border-radius:99px}
.ax-row{display:flex;align-items:center;gap:10px;padding:9px 0}
.ax-row+.ax-row{border-top:1px solid var(--ax-border-soft)}
.ax-row .ax-av{width:32px;height:32px;border-radius:9px;font-size:11.5px}
.ax-rankn{width:20px;font-size:12px;font-weight:800;color:var(--ax-faint);text-align:center;font-variant-numeric:tabular-nums}
.ax-none{padding:46px 20px;text-align:center;color:var(--ax-muted);font-size:13px}
</style>
@endpush

@section('content')
<div class="ax" x-data="{ tab: '{{ ($counts['open'] ?? 0) ? 'open' : 'all' }}' }">

{{-- ── Header ── --}}
<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.overview') }}">Alumni</a></div>
        <h1 class="ax-title">Fundraising</h1>
        <div class="ax-head-sub">
            @if($totals['raised'] > 0)
                <b>{{ $money($totals['raised']) }}</b> raised from <b>{{ number_format($totals['donors']) }}</b> {{ Str::plural('donor', $totals['donors']) }} across {{ $projects->count() }} {{ Str::plural('project', $projects->count()) }}
            @else
                Projects alumni can give to, and how much each year group has given.
            @endif
        </div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.alumni.dues.index') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            Dues
        </a>
        <a href="{{ route('admin.alumni.fundraising.create') }}" class="ax-tb ax-tb-primary">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            New project
        </a>
    </div>
</div>

@error('project')
<div class="ax-banner red"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>{{ $message }}</div>
@enderror

@unless($onlineEnabled)
<div class="ax-banner">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
    <span><b>Online giving is off</b> until the association's Paystack subaccount is set. Donations received by executives can still be recorded.</span>
    <a href="{{ route('admin.alumni.settings') }}">Set it up →</a>
</div>
@endunless

{{-- ── KPIs ── --}}
<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Total raised</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($totals['raised']) }}</div>
        <div class="ax-kpi-f">All projects, all time</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Open projects</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $openPct }}%</div>
        <div class="ax-meter"><span style="width: {{ $openPct }}%"></span></div>
        <div class="ax-kpi-f">{{ $money($openRaised) }} of {{ $money($openTarget) }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Donors</div>
        <div class="ax-kpi-v">{{ number_format($totals['donors']) }}</div>
        <div class="ax-kpi-f">Alumni and friends</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Gifts</div>
        <div class="ax-kpi-v">{{ number_format($totals['donations']) }}</div>
        <div class="ax-kpi-f">{{ number_format($months->last()['count']) }} this month</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Average gift</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($totals['average']) }}</div>
        <div class="ax-kpi-f">Per donation</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
    {{-- ═════ Projects ═════ --}}
    <div class="ax-pane">
        <div class="ax-card">
            <div class="ax-card-h" style="padding-bottom:12px;align-items:center;flex-wrap:wrap">
                <div><div class="ax-card-t">Projects</div><div class="ax-card-s">Open one to record gifts and see who gave</div></div>
                @if($projects->isNotEmpty())
                <div class="ax-tabs" role="tablist">
                    @foreach(['open' => 'Open', 'draft' => 'Drafts', 'done' => 'Finished', 'all' => 'All'] as $k => $label)
                        @if($k === 'all' || ($counts[$k] ?? 0))
                        <button type="button" :class="tab === '{{ $k }}' && 'on'" @click="tab = '{{ $k }}'">{{ $label }}<b>{{ $k === 'all' ? $projects->count() : $counts[$k] }}</b></button>
                        @endif
                    @endforeach
                </div>
                @endif
            </div>

            @if($projects->isEmpty())
                <div class="ax-none" style="border-top:1px solid var(--ax-border)">
                    <p style="font-weight:700;color:var(--ax-text);font-size:14px">No projects yet</p>
                    <p style="margin-top:4px">Create one, e.g. "New ICT lab" or "Dormitory renovation".</p>
                    <a href="{{ route('admin.alumni.fundraising.create') }}" class="ax-tb ax-tb-primary" style="margin-top:14px">New project</a>
                </div>
            @else
            <div class="ax-projs">
                @foreach($projects as $p)
                @php $g = $group($p); $st = $timing($p); $pr = $p->progress(); @endphp
                <a href="{{ route('admin.alumni.fundraising.show', $p) }}" class="ax-proj {{ $p->status === 'draft' ? 'draft' : '' }}"
                   x-show="tab === 'all' || tab === '{{ $g }}'">
                    <div>
                        <span class="ax-pill {{ $st[0] }}"><i></i>{{ $st[1] }}</span>
                        <div class="ax-proj-t" style="margin-top:10px">{{ $p->title }}</div>
                        @if($p->summary)<div class="ax-proj-s">{{ $p->summary }}</div>@endif
                    </div>
                    <div>
                        <div class="ax-proj-raised"><b>{{ $money($p->raised()) }}</b><span>{{ $pr }}% of {{ $money($p->target_amount) }}</span></div>
                        <div class="ax-pbar {{ $pr >= 100 ? 'done' : '' }}"><span style="width: {{ $pr }}%"></span></div>
                    </div>
                    <div class="ax-proj-f">
                        <span><b>{{ number_format($p->gifts_count) }}</b> {{ Str::plural('gift', $p->gifts_count) }}</span>
                        <span>{{ $p->raised() >= (float) $p->target_amount ? 'Target reached 🎉' : $money(max(0, (float) $p->target_amount - $p->raised())).' to go' }}</span>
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
            <div class="ax-card-h"><div><div class="ax-card-t">Giving, last 6 months</div><div class="ax-card-s">All projects</div></div></div>
            <div class="ax-card-b">
                <div class="ax-bars6">
                    @foreach($months as $mo)
                    <div class="ax-b6 {{ $loop->last ? 'now' : '' }}" title="{{ $mo['full'] }}: {{ $money($mo['total']) }} from {{ $mo['count'] }} {{ Str::plural('gift', $mo['count']) }}">
                        @if($mo['total'] > 0)<div class="ax-b6-v">{{ $short($mo['total']) }}</div>@endif
                        <div class="ax-b6-bar {{ $mo['total'] > 0 ? '' : 'zero' }}" style="height: {{ $mo['total'] > 0 ? max(4, round($mo['total'] / $peak * 100)) : 2 }}%"></div>
                        <div class="ax-b6-l">{{ $mo['label'] }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Top alumni givers</div><div class="ax-card-s">All projects, all time</div></div></div>
            <div class="ax-card-b" style="padding-top:6px">
                @forelse($topDonors as $i => $d)
                <a href="{{ route('admin.alumni.directory.show', $d->alumni) }}" class="ax-row">
                    <span class="ax-rankn">{{ $i + 1 }}</span>
                    <div class="ax-av" style="--h: {{ $hue($d->alumni->full_name) }}">{{ $initials($d->alumni->full_name) }}</div>
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $d->alumni->full_name }}</div>
                        <div class="ax-meta">Class of {{ $d->alumni->graduation_year }} · {{ $d->gifts }} {{ Str::plural('gift', $d->gifts) }}</div>
                    </div>
                    <div style="font-size:13px;font-weight:700;font-variant-numeric:tabular-nums">{{ $money($d->total) }}</div>
                </a>
                @empty
                <p class="ax-empty">No alumni gifts yet.</p>
                @endforelse
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Giving by year group</div><div class="ax-card-s">Top {{ $byYear->count() ?: 8 }} classes</div></div></div>
            <div class="ax-card-b ax-bars">
                @forelse($byYear as $r)
                <div>
                    <div class="h"><span><a href="{{ route('admin.alumni.year-groups.show', $r->graduation_year) }}" style="font-weight:600">Class of {{ $r->graduation_year }}</a> <span style="color:var(--ax-faint)">· {{ $r->donors }} {{ Str::plural('donor', $r->donors) }}</span></span><span>{{ $money($r->total) }}</span></div>
                    <div class="b"><span style="width: {{ round($r->total / $yearMax * 100, 2) }}%"></span></div>
                </div>
                @empty
                <p class="ax-empty">No alumni donations yet.</p>
                @endforelse
            </div>
        </div>

        @if($methodMix->isNotEmpty())
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">How people give</div><div class="ax-card-s">By payment method</div></div></div>
            <div class="ax-card-b ax-bars">
                @foreach($methodMix as $mm)
                <div>
                    <div class="h"><span>{{ $mm['label'] }}</span><span>{{ $money($mm['total']) }} · {{ round($mm['total'] / $mixTotal * 100) }}%</span></div>
                    <div class="b"><span style="width: {{ round($mm['total'] / $mixTotal * 100, 2) }}%"></span></div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Latest gifts</div><div class="ax-card-s">Across every project</div></div></div>
            <div class="ax-card-b" style="padding-top:6px">
                @forelse($recent as $d)
                <div class="ax-row">
                    <div class="ax-av" style="--h: {{ $hue($d->donorLabel()) }}">{{ $initials($d->donorLabel()) }}</div>
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $d->donorLabel() }}@if($d->is_anonymous) <span class="ax-tag">anonymous</span>@endif</div>
                        <div class="ax-meta">{{ $d->project?->title }} · {{ $d->methodLabel() }}</div>
                    </div>
                    <div style="text-align:right">
                        <div style="font-size:13px;font-weight:700;font-variant-numeric:tabular-nums">{{ $money($d->amount) }}</div>
                        <div class="ax-meta">{{ $d->paid_at?->diffForHumans(short: true) }}</div>
                    </div>
                </div>
                @empty
                <p class="ax-empty">No gifts yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

</div>
@endsection
