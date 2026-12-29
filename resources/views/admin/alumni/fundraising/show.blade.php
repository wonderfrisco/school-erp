@extends('layouts.app')
@section('page_title', $project->title)
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.fundraising.index') }}" class="hover:text-primary-600">Fundraising</a>
    <span class="mx-2">/</span><span>{{ $project->title }}</span>
@endsection

@include('admin.alumni._styles')

@php
    $cur      = school_currency();
    $money    = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $short    = fn ($v) => $v >= 1000000 ? number_format($v / 1000000, 1).'m' : ($v >= 1000 ? number_format($v / 1000, 1).'k' : number_format($v));
    $target   = (float) $project->target_amount;
    $pct      = $target > 0 ? (int) min(100, floor($totals['raised'] / $target * 100)) : 0;
    $peak     = max($months->max('total'), 1);
    $mixTotal = max($methodMix->sum('total'), 1);
    $yearMax  = max($byYear->max('total') ?? 0, 1);
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($name) => 'hsl('.(crc32((string) $name) % 360).' 62% 42%)';
    $state = match (true) {
        $project->status === 'draft' => ['p-none', 'Draft — hidden from alumni'],
        $project->status === 'completed' => ['p-idle', 'Completed'],
        $project->status === 'closed' => ['p-none', 'Closed'],
        $project->acceptsDonations() => ['p-active', 'Open for donations'],
        (bool) ($project->starts_on && $project->starts_on->gt(today())) => ['p-idle', 'Opens '.$project->starts_on->format('j M Y')],
        default => ['p-red', 'Past its end date'],
    };
    $portalUrl = $project->status !== 'draft' ? route('alumni.giving.show', [current_school()->slug, $project]) : null;
    $donorErrors = $errors->hasAny(['index_number', 'donor_name', 'donor_phone', 'amount', 'method', 'note']);
    $methodIcons = [
        'cash'   => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'bank'   => 'M3 21h18M5 21V10m4 11V10m6 11V10m4 11V10M12 3l9 5H3l9-5z',
        'momo'   => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z',
        'cheque' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    ];
@endphp

@push('styles')
<style>
.ax-pane{display:flex;flex-direction:column;gap:16px;min-width:0}
.ax-ph{padding:20px}
.ax-ph-top{display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start;justify-content:space-between}
.ax-ph h1{font-size:24px;font-weight:800;letter-spacing:-.02em;line-height:1.15}
.ax-ph-sum{font-size:13.5px;color:var(--ax-sub);margin-top:6px;max-width:680px}
.ax-ph-meta{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:10px;font-size:12.5px;color:var(--ax-muted)}
.ax-goal{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:16px;align-items:end;margin-top:20px;padding-top:18px;border-top:1px solid var(--ax-border-soft)}
.ax-goal-v{font-size:32px;font-weight:800;letter-spacing:-.03em;line-height:1;font-variant-numeric:tabular-nums}
.ax-goal-v small{font-size:14px;font-weight:600;color:var(--ax-muted);letter-spacing:0;margin-left:6px}
.ax-goal-pct{font-size:28px;font-weight:800;color:var(--ax-accent);font-variant-numeric:tabular-nums;line-height:1}
.ax-gbar{grid-column:1/-1;height:12px;border-radius:99px;background:var(--ax-surface-3);overflow:hidden;position:relative}
.ax-gbar span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,var(--ax-accent),color-mix(in srgb,var(--ax-accent) 70%,#22d3ee))}
.ax-gbar.done span{background:var(--ax-green)}
.ax-stats{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));border-top:1px solid var(--ax-border)}
@media (max-width:900px){.ax-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
.ax-stat{padding:14px 20px;border-right:1px solid var(--ax-border-soft)}
.ax-stat:last-child{border-right:0}
.ax-stat-l{font-size:11.5px;color:var(--ax-muted);font-weight:600}
.ax-stat-v{font-size:18px;font-weight:800;margin-top:4px;font-variant-numeric:tabular-nums;letter-spacing:-.01em}
.ax-stat-f{font-size:11.5px;color:var(--ax-faint);margin-top:2px}
.ax-bars6{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;align-items:end;height:140px;padding-top:18px}
.ax-b6{display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%}
.ax-b6-v{font-size:10.5px;font-weight:700;color:var(--ax-sub);margin-bottom:4px;font-variant-numeric:tabular-nums;white-space:nowrap}
.ax-b6-bar{width:100%;max-width:38px;border-radius:6px 6px 0 0;background:var(--ax-accent);min-height:2px}
.ax-b6-bar.zero{background:var(--ax-surface-3)}
.ax-b6-l{font-size:11px;color:var(--ax-muted);margin-top:6px;font-weight:600}
.ax-bars div+div{margin-top:10px}
.ax-bars .h{display:flex;justify-content:space-between;font-size:12.5px;gap:10px}
.ax-bars .h span:last-child{color:var(--ax-muted);font-variant-numeric:tabular-nums;white-space:nowrap}
.ax-bars .b{height:6px;border-radius:99px;background:var(--ax-surface-3);margin-top:5px;overflow:hidden}
.ax-bars .b span{display:block;height:100%;background:var(--ax-accent);border-radius:99px}
.ax-row{display:flex;align-items:center;gap:10px;padding:9px 0}
.ax-row+.ax-row{border-top:1px solid var(--ax-border-soft)}
.ax-row .ax-av{width:32px;height:32px;border-radius:9px;font-size:11.5px}
.ax-rankn{width:20px;font-size:12px;font-weight:800;color:var(--ax-faint);text-align:center}
.ax-f{display:block;font-size:12px;font-weight:600;color:var(--ax-sub);margin-bottom:5px}
.ax-f small{font-weight:500;color:var(--ax-faint)}
.ax-fi{width:100%;height:38px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:0 11px;font-size:13px;outline:none;font-family:inherit}
.ax-fi:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-err{font-size:11.5px;color:var(--ax-red);margin-top:4px}
.ax-pick{position:relative}
.ax-pick-list{position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:30;background:var(--ax-surface);border:1px solid var(--ax-border);border-radius:12px;
    box-shadow:0 16px 40px -12px rgba(15,23,42,.3);max-height:290px;overflow-y:auto;padding:4px}
.ax-pick-list button{display:flex;align-items:center;gap:10px;width:100%;padding:8px;border-radius:9px;border:0;background:none;text-align:left;cursor:pointer;color:var(--ax-text);font-family:inherit}
.ax-pick-list button:hover,.ax-pick-list button.hi{background:var(--ax-surface-3)}
.ax-pick-list .ax-av,.ax-pick-sel .ax-av{width:30px;height:30px;border-radius:9px;font-size:11px}
.ax-pick-sel{display:flex;align-items:center;gap:10px;min-height:44px;padding:6px 6px 6px 8px;border-radius:10px;border:1px solid var(--ax-accent);background:var(--ax-accent-soft)}
.ax-pick-sel button{margin-left:auto;width:26px;height:26px;border-radius:7px;border:0;background:none;color:var(--ax-muted);cursor:pointer}
.ax-who{display:grid;grid-template-columns:1fr 1fr;gap:2px;padding:3px;border-radius:10px;background:var(--ax-surface-3)}
.ax-who button{border:0;background:none;padding:7px;border-radius:8px;font-size:12px;font-weight:600;color:var(--ax-muted);cursor:pointer;font-family:inherit}
.ax-who button.on{background:var(--ax-surface);color:var(--ax-text);box-shadow:var(--ax-shadow)}
.ax-meth{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}
.ax-meth label{display:flex;flex-direction:column;align-items:center;gap:4px;padding:9px 4px;border-radius:10px;border:1px solid var(--ax-border);cursor:pointer;font-size:11px;font-weight:600;color:var(--ax-sub);text-align:center;transition:all .12s}
.ax-meth input{position:absolute;opacity:0;pointer-events:none}
.ax-meth label.on{border-color:var(--ax-accent);background:var(--ax-accent-soft);color:var(--ax-text)}
.ax-meth svg{width:18px;height:18px}
.ax-amt{position:relative}
.ax-amt span{position:absolute;left:11px;top:50%;transform:translateY(-50%);font-size:12px;font-weight:700;color:var(--ax-faint)}
.ax-amt input{padding-left:46px;font-weight:700;font-variant-numeric:tabular-nums}
.ax-quick{display:flex;gap:6px;margin-top:6px;flex-wrap:wrap}
.ax-quick button{font-size:11.5px;font-weight:600;padding:3px 9px;border-radius:7px;border:1px solid var(--ax-border);background:var(--ax-surface);color:var(--ax-sub);cursor:pointer;font-family:inherit}
.ax-quick button:hover{border-color:var(--ax-accent);color:var(--ax-accent)}
.ax-chk{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--ax-sub);cursor:pointer}
.ax-mbar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:12px 14px;border-top:1px solid var(--ax-border)}
.ax-mbar .ax-in{flex:1 1 220px}
.ax-mbar .ax-in input{padding-right:12px}
.ax-msg{font-size:12px;color:var(--ax-sub);font-style:italic;margin-top:3px;max-width:380px}
.ax-banner{display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:14px;margin-bottom:16px;font-size:13px;background:var(--ax-red-soft);color:var(--ax-red);border:1px solid color-mix(in srgb,var(--ax-red) 25%,transparent)}
.ax-pace{display:flex;gap:10px;align-items:flex-start;padding:12px 14px;border-radius:12px;font-size:12.5px;margin-top:14px}
.ax-pace svg{width:18px;height:18px;flex-shrink:0;margin-top:1px}
.ax-pace.ok{background:var(--ax-green-soft);color:var(--ax-green)}
.ax-pace.warn{background:var(--ax-amber-soft);color:var(--ax-amber)}
.ax-pace b{font-variant-numeric:tabular-nums}
</style>
@endpush

@section('content')
<div class="ax" x-data="axGift({ oldIndex: @js(old('index_number', '')), oldName: @js(old('donor_name', '')), oldMethod: @js(old('method', 'cash')), oldAmount: @js(old('amount', '')), mode: @js(old('donor_name') && ! old('index_number') ? 'other' : 'alumni') })">

{{-- ── Header ── --}}
<div class="ax-card" style="margin-bottom:16px">
    <div class="ax-ph">
        <div class="ax-ph-top">
            <div style="min-width:0;flex:1">
                <span class="ax-pill {{ $state[0] }}"><i></i>{{ $state[1] }}</span>
                <h1 style="margin-top:10px">{{ $project->title }}</h1>
                @if($project->summary)<div class="ax-ph-sum">{{ $project->summary }}</div>@endif
                <div class="ax-ph-meta">
                    @if($project->starts_on || $project->ends_on)
                        <span>{{ $project->starts_on?->format('j M Y') ?? 'Open now' }} – {{ $project->ends_on?->format('j M Y') ?? 'no end date' }}</span><span>·</span>
                    @endif
                    <span>Donor wall {{ $project->show_donor_wall ? 'on'.($project->show_amounts ? ', with amounts' : ', without amounts') : 'off' }}</span>
                </div>
            </div>
            <div class="ax-tools">
                @if($portalUrl)
                <button type="button" class="ax-tb" @click="navigator.clipboard?.writeText(@js($portalUrl)); copied = true; setTimeout(() => copied = false, 1600)" title="Link alumni can open after signing in to the portal">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                    <span x-text="copied ? 'Copied!' : 'Copy portal link'">Copy portal link</span>
                </button>
                @endif
                <a href="{{ route('admin.alumni.fundraising.donations.export', $project) }}" class="ax-tb">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    CSV
                </a>
                <a href="{{ route('admin.alumni.fundraising.edit', $project) }}" class="ax-tb">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    Edit
                </a>
                @if($totals['donations'] === 0)
                <form method="POST" action="{{ route('admin.alumni.fundraising.destroy', $project) }}" onsubmit="return confirm('Delete this project?')">@csrf @method('DELETE')
                    <button class="ax-tb" style="color:var(--ax-red)">Delete</button>
                </form>
                @endif
                <button type="button" class="ax-tb ax-tb-primary" @click="focusGift()">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    Record donation
                </button>
            </div>
        </div>

        <div class="ax-goal">
            <div class="ax-goal-v">{{ $money($totals['raised']) }}<small>raised of {{ $money($target) }}</small></div>
            <div class="ax-goal-pct">{{ $pct }}%</div>
            <div class="ax-gbar {{ $pct >= 100 ? 'done' : '' }}"><span style="width: {{ $pct }}%"></span></div>
        </div>

        @if($pct >= 100)
            <div class="ax-pace ok"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span><b>Target reached.</b> {{ $totals['raised'] > $target ? $money($totals['raised'] - $target).' over target. ' : '' }}Consider marking the project completed once the work is done.</span></div>
        @elseif($perDay)
            <div class="ax-pace {{ $last30 / 30 >= $perDay ? 'ok' : 'warn' }}">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                <span><b>{{ $money($remaining) }}</b> to go with <b>{{ $daysLeft }}</b> {{ Str::plural('day', $daysLeft) }} left: that's about <b>{{ $money($perDay) }} a day</b>.
                    The last 30 days averaged <b>{{ $money(round($last30 / 30, 2)) }} a day</b>{{ $last30 / 30 >= $perDay ? ', so you are on track.' : ', so giving needs to pick up.' }}</span>
            </div>
        @endif
    </div>
    <div class="ax-stats">
        <div class="ax-stat"><div class="ax-stat-l">Donors</div><div class="ax-stat-v">{{ number_format($totals['donors']) }}</div><div class="ax-stat-f">Alumni and friends</div></div>
        <div class="ax-stat"><div class="ax-stat-l">Gifts</div><div class="ax-stat-v">{{ number_format($totals['donations']) }}</div><div class="ax-stat-f">Successful</div></div>
        <div class="ax-stat"><div class="ax-stat-l">Average gift</div><div class="ax-stat-v">{{ $money($totals['average']) }}</div><div class="ax-stat-f">Per donation</div></div>
        <div class="ax-stat"><div class="ax-stat-l">Last 30 days</div><div class="ax-stat-v">{{ $money($last30) }}</div><div class="ax-stat-f">Recent momentum</div></div>
        <div class="ax-stat"><div class="ax-stat-l">Still needed</div><div class="ax-stat-v" @if($remaining > 0) style="color:var(--ax-red)" @endif>{{ $money($remaining) }}</div><div class="ax-stat-f">{{ $daysLeft ? $daysLeft.' '.Str::plural('day', $daysLeft).' left' : ($project->ends_on ? 'End date passed' : 'No end date') }}</div></div>
    </div>
</div>

@if($errors->any() && ! $donorErrors)<div class="ax-banner">{{ $errors->first() }}</div>@endif

<div class="ax-grid ax-g-main">
    {{-- ═════ Main ═════ --}}
    <div class="ax-pane">
        <div class="ax-grid ax-g-half" style="margin-bottom:0">
            <div class="ax-card">
                <div class="ax-card-h"><div><div class="ax-card-t">Giving, last 6 months</div><div class="ax-card-s">For this project</div></div></div>
                <div class="ax-card-b">
                    <div class="ax-bars6">
                        @foreach($months as $mo)
                        <div class="ax-b6" title="{{ $mo['full'] }}: {{ $money($mo['total']) }} from {{ $mo['count'] }} {{ Str::plural('gift', $mo['count']) }}">
                            @if($mo['total'] > 0)<div class="ax-b6-v">{{ $short($mo['total']) }}</div>@endif
                            <div class="ax-b6-bar {{ $mo['total'] > 0 ? '' : 'zero' }}" style="height: {{ $mo['total'] > 0 ? max(4, round($mo['total'] / $peak * 100)) : 2 }}%"></div>
                            <div class="ax-b6-l">{{ $mo['label'] }}</div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="ax-card">
                <div class="ax-card-h"><div><div class="ax-card-t">Giving by year group</div><div class="ax-card-s">Alumni gifts only</div></div></div>
                <div class="ax-card-b ax-bars" style="max-height:200px;overflow-y:auto">
                    @forelse($byYear as $r)
                    <div>
                        <div class="h"><span><b>{{ $r->graduation_year }}</b> <span style="color:var(--ax-faint)">· {{ $r->donors }} {{ Str::plural('donor', $r->donors) }}</span></span><span>{{ $money($r->total) }}</span></div>
                        <div class="b"><span style="width: {{ round($r->total / $yearMax * 100, 2) }}%"></span></div>
                    </div>
                    @empty
                    <p class="ax-empty">No gifts from alumni yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Donations --}}
        <div class="ax-card" id="gifts">
            <div class="ax-card-h" style="padding-bottom:12px">
                <div><div class="ax-card-t">Donations</div><div class="ax-card-s">{{ number_format($donations->total()) }} {{ Str::plural('gift', $donations->total()) }}{{ $q !== '' ? ' match' : '' }}</div></div>
            </div>
            <form method="GET" action="{{ route('admin.alumni.fundraising.show', $project) }}#gifts" class="ax-mbar">
                <label class="ax-in">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Search by donor, index number or receipt…" aria-label="Search donations">
                </label>
                <button class="ax-tb">Search</button>
                @if($q !== '')<a href="{{ route('admin.alumni.fundraising.show', $project) }}#gifts" class="ax-tb">Clear</a>@endif
            </form>
            @if($donations->isEmpty())
                <div style="padding:34px 18px;text-align:center;font-size:13px;color:var(--ax-muted);border-top:1px solid var(--ax-border)">{{ $q !== '' ? 'No donation matches that search.' : 'No donations yet. Record the first one on the right.' }}</div>
            @else
            <div style="overflow-x:auto">
                <table class="ax-table">
                    <thead><tr><th>Donor</th><th class="h-lg">Receipt</th><th class="h-md">Method</th><th class="h-md">Date</th><th style="text-align:right">Amount</th></tr></thead>
                    <tbody>
                    @foreach($donations as $d)
                    <tr style="cursor:default">
                        <td>
                            <div class="ax-person" style="align-items:flex-start">
                                <div class="ax-av" style="--h: {{ $hue($d->donorLabel()) }};width:34px;height:34px;border-radius:10px;font-size:12px">
                                    @if($d->alumni?->profile_photo)<img src="{{ route('admin.alumni.directory.photo', $d->alumni) }}" alt="" loading="lazy">@else{{ $initials($d->donorLabel()) }}@endif
                                </div>
                                <div style="min-width:0">
                                    <div class="ax-name">
                                        @if($d->alumni)<a href="{{ route('admin.alumni.directory.show', $d->alumni) }}">{{ $d->donorLabel() }}</a>@else{{ $d->donorLabel() }}@endif
                                    </div>
                                    <div class="ax-meta">{{ $d->alumni ? 'Class of '.$d->alumni->graduation_year : 'Friend of the school' }}@if($d->is_anonymous) · <span style="color:var(--ax-amber)">anonymous on wall</span>@endif @if($d->note) · {{ $d->note }}@endif</div>
                                    @if($d->message)<div class="ax-msg">“{{ $d->message }}”</div>@endif
                                </div>
                            </div>
                        </td>
                        <td class="h-lg"><span class="ax-mono">{{ $d->receipt_number }}</span></td>
                        <td class="h-md" style="color:var(--ax-sub)">{{ $d->methodLabel() }}@if($d->recorder)<div class="ax-meta">by {{ $d->recorder->name }}</div>@endif</td>
                        <td class="h-md" style="color:var(--ax-sub);white-space:nowrap">{{ $d->paid_at?->format('d M Y') }}</td>
                        <td style="text-align:right;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap">{{ $money($d->amount) }}</td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @endif
            @if($donations->hasPages())<div class="ax-pager"><span>Page {{ $donations->currentPage() }} of {{ $donations->lastPage() }}</span>{{ $donations->fragment('gifts')->links() }}</div>@endif
        </div>
    </div>

    {{-- ═════ Side ═════ --}}
    <div class="ax-pane">
        <div class="ax-card" id="give" x-ref="giftCard" :style="flash && 'box-shadow:0 0 0 3px var(--ax-accent-soft);border-color:var(--ax-accent)'">
            <div class="ax-card-h"><div><div class="ax-card-t">Record a donation</div><div class="ax-card-s">For gifts handed to the executives. Online gifts are recorded automatically.</div></div></div>
            <form method="POST" action="{{ route('admin.alumni.fundraising.donations.store', $project) }}" class="ax-card-b" style="display:flex;flex-direction:column;gap:12px">
                @csrf
                <div class="ax-who">
                    <button type="button" :class="mode === 'alumni' && 'on'" @click="mode = 'alumni'; donorName = ''">An alumnus</button>
                    <button type="button" :class="mode === 'other' && 'on'" @click="mode = 'other'; picked = null; manual = ''">Someone else</button>
                </div>

                <div x-show="mode === 'alumni'">
                    <label class="ax-f" for="g-q">Who gave?</label>
                    <input type="hidden" name="index_number" :value="mode === 'alumni' ? (picked ? picked.index_number : manual) : ''">
                    <div class="ax-pick" @click.outside="results = []">
                        <template x-if="picked">
                            <div class="ax-pick-sel">
                                <div class="ax-av" :style="'--h:' + hue(picked.full_name)" x-text="initials(picked.full_name)"></div>
                                <div style="min-width:0;line-height:1.25">
                                    <div style="font-size:13px;font-weight:600" x-text="picked.full_name"></div>
                                    <div style="font-size:11px;color:var(--ax-muted)" x-text="picked.index_number + ' · Class of ' + picked.graduation_year"></div>
                                </div>
                                <button type="button" @click="picked = null; manual = ''; $nextTick(() => $refs.q.focus())" title="Change">✕</button>
                            </div>
                        </template>
                        <input x-show="!picked" x-ref="q" id="g-q" type="text" class="ax-fi" autocomplete="off" x-model="manual"
                               @input.debounce.250ms="search()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)"
                               @keydown.enter="if (results.length) { $event.preventDefault(); choose(results[hi]) }"
                               placeholder="Name or index number…">
                        <div class="ax-pick-list" x-show="results.length && !picked" x-cloak>
                            <template x-for="(r, i) in results" :key="r.id">
                                <button type="button" :class="i === hi && 'hi'" @mouseenter="hi = i" @click="choose(r)">
                                    <div class="ax-av" :style="'--h:' + hue(r.full_name)" x-text="initials(r.full_name)"></div>
                                    <div style="min-width:0">
                                        <div style="font-size:13px;font-weight:600" x-text="r.full_name"></div>
                                        <div style="font-size:11.5px;color:var(--ax-muted)" x-text="r.index_number + ' · Class of ' + r.graduation_year"></div>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>
                    @error('index_number')<p class="ax-err">{{ $message }}</p>@enderror
                </div>

                <div x-show="mode === 'other'" x-cloak style="display:flex;flex-direction:column;gap:10px">
                    <div>
                        <label class="ax-f" for="g-name">Donor name <small>(person or company)</small></label>
                        <input id="g-name" type="text" name="donor_name" x-model="donorName" :disabled="mode !== 'other'" maxlength="150" class="ax-fi" placeholder="e.g. Unity Pharmacy Ltd">
                    </div>
                    <div>
                        <label class="ax-f" for="g-phone">Phone <small>(optional)</small></label>
                        <input id="g-phone" type="text" name="donor_phone" value="{{ old('donor_phone') }}" :disabled="mode !== 'other'" maxlength="20" class="ax-fi">
                    </div>
                </div>
                @error('donor_name')<p class="ax-err" style="margin-top:-6px">{{ $message }}</p>@enderror

                <div>
                    <label class="ax-f" for="g-amt">Amount</label>
                    <div class="ax-amt"><span>{{ $cur }}</span><input id="g-amt" x-ref="amt" type="number" step="0.01" min="0.01" name="amount" x-model="amount" required class="ax-fi"></div>
                    <div class="ax-quick">
                        @foreach([50, 100, 200, 500, 1000] as $q50)<button type="button" @click="amount = '{{ $q50 }}'">{{ number_format($q50) }}</button>@endforeach
                    </div>
                    @error('amount')<p class="ax-err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <span class="ax-f">Method</span>
                    <div class="ax-meth">
                        @foreach($methods as $key => $label)
                        <label :class="method === '{{ $key }}' && 'on'">
                            <input type="radio" name="method" value="{{ $key }}" x-model="method">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $methodIcons[$key] ?? $methodIcons['cash'] }}"/></svg>{{ Str::before($label, ' (') }}
                        </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="ax-f" for="g-note">Note <small>(optional)</small></label>
                    <input id="g-note" type="text" name="note" value="{{ old('note') }}" maxlength="255" class="ax-fi" placeholder="e.g. cheque number or MoMo reference">
                </div>
                <label class="ax-chk"><input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous')) class="ax-check"> Show as "Anonymous" on the donor wall</label>
                <button class="ax-tb ax-tb-primary" style="justify-content:center">Record donation</button>
            </form>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Largest gifts</div><div class="ax-card-s">For this project</div></div></div>
            <div class="ax-card-b" style="padding-top:6px">
                @forelse($topGifts as $i => $d)
                <div class="ax-row">
                    <span class="ax-rankn">{{ $i + 1 }}</span>
                    <div class="ax-av" style="--h: {{ $hue($d->donorLabel()) }}">{{ $initials($d->donorLabel()) }}</div>
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $d->donorLabel() }}</div>
                        <div class="ax-meta">{{ $d->alumni ? 'Class of '.$d->alumni->graduation_year : 'Friend of the school' }} · {{ $d->paid_at?->format('j M Y') }}</div>
                    </div>
                    <div style="font-size:13px;font-weight:700;font-variant-numeric:tabular-nums">{{ $money($d->amount) }}</div>
                </div>
                @empty
                <p class="ax-empty">No gifts yet.</p>
                @endforelse
            </div>
        </div>

        @if($methodMix->isNotEmpty())
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">How people gave</div><div class="ax-card-s">By payment method</div></div></div>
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

        @if($project->description)
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">About this project</div><div class="ax-card-s">As alumni see it on the portal</div></div></div>
            <div class="ax-card-b" style="font-size:13px;color:var(--ax-sub);white-space:pre-line;line-height:1.55">{{ $project->description }}</div>
        </div>
        @endif
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
function axGift(cfg) {
    return {
        mode: cfg.mode, copied: false, flash: false,
        manual: cfg.oldIndex, donorName: cfg.oldName, picked: null, results: [], hi: 0, seq: 0,
        amount: cfg.oldAmount, method: cfg.oldMethod || 'cash',
        focusGift() {
            this.$refs.giftCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            this.flash = true; setTimeout(() => this.flash = false, 1200);
            this.$nextTick(() => (this.mode === 'alumni' && !this.picked ? this.$refs.q : this.$refs.amt)?.focus());
        },
        async search() {
            const q = this.manual.trim();
            if (q.length < 2) { this.results = []; return; }
            const id = ++this.seq;
            try {
                const res = await fetch(@js(route('admin.alumni.directory.index')) + '?q=' + encodeURIComponent(q),
                    { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
                if (!res.ok || id !== this.seq) return;
                this.results = (await res.json()).slice(0, 8); this.hi = 0;
            } catch (e) { this.results = []; }
        },
        choose(r) { if (!r) return; this.picked = r; this.manual = r.index_number; this.results = []; this.$nextTick(() => this.$refs.amt?.focus()); },
        move(d) { if (this.results.length) this.hi = (this.hi + d + this.results.length) % this.results.length; },
        initials(n) { return (n || '').trim().split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase(); },
        hue(n) { let h = 0; for (const c of (n || '')) h = (h * 31 + c.charCodeAt(0)) >>> 0; return 'hsl(' + (h % 360) + ' 62% 42%)'; },
    };
}
</script>
@endpush
