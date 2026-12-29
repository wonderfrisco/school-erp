@extends('layouts.app')
@section('page_title',"Class of $year")
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.year-groups.index') }}" class="hover:text-primary-600">Year Groups</a>
    <span class="mx-2">/</span><span>{{ $year }}</span>
@endsection

@include('admin.alumni._styles')

@php
    $canManage  = auth()->user()->can('manage_alumni');
    $canFinance = auth()->user()->can('manage_alumni_finance');
    $n          = max($stats['members'], 1);
    $reachPct   = (int) round($stats['verified'] / $n * 100);
    $phoneOnly  = max(0, $stats['with_phone'] - $stats['verified']);
    $noPhone    = max(0, $stats['members'] - max($stats['with_phone'], $stats['verified']));
    $current    = $leaders->filter(fn ($l) => $l->isCurrent());
    $done       = count(array_filter($checks));
    $setupPct   = (int) round($done / count($checks) * 100);
    $currency   = school_currency();
    $collected  = $dues->sum(fn ($d) => $d['row']['collected'] ?? 0);
    $expected   = $dues->sum(fn ($d) => $d['row']['expected'] ?? 0);
    $initials   = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue        = fn ($name) => 'hsl('.(crc32((string) $name) % 360).' 62% 42%)';
    $prev       = in_array((string) ($year - 1), $neighbours, true) ? (string) ($year - 1) : null;
    $next       = in_array((string) ($year + 1), $neighbours, true) ? (string) ($year + 1) : null;
    $reachViews = [
        ''            => ['All', $stats['members']],
        'confirmed'   => ['Phone confirmed', $stats['verified']],
        'unconfirmed' => ['Not confirmed', $phoneOnly],
        'no_phone'    => ['No phone', $noPhone],
        'portal'      => ['Portal account', $stats['with_account']],
    ];
@endphp

@push('styles')
<style>
.ax-cls{display:flex;flex-wrap:wrap;gap:18px;align-items:center;justify-content:space-between;padding:20px}
.ax-cls-badge{width:78px;height:78px;border-radius:22px;display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0;
    background:linear-gradient(135deg,var(--ax-accent),color-mix(in srgb,var(--ax-accent) 60%,#0f172a));color:#fff;box-shadow:0 10px 24px -10px color-mix(in srgb,var(--ax-accent) 70%,transparent)}
.ax-cls-badge small{font-size:9.5px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;opacity:.8}
.ax-cls-badge b{font-size:22px;font-weight:800;letter-spacing:-.02em;line-height:1}
.ax-cls-main{display:flex;gap:16px;align-items:center;min-width:0;flex:1}
.ax-cls h1{font-size:24px;font-weight:800;letter-spacing:-.02em;line-height:1.15}
.ax-cls-nick{display:inline-flex;align-items:center;height:24px;padding:0 10px;border-radius:99px;background:var(--ax-accent-soft);color:var(--ax-accent);font-size:12px;font-weight:700;margin-left:8px;vertical-align:4px}
.ax-cls-sub{font-size:13px;color:var(--ax-muted);margin-top:4px}
.ax-cls-sub b{color:var(--ax-text)}
.ax-cls-nav{display:flex;gap:6px;margin-top:8px;font-size:12px}
.ax-cls-nav a{color:var(--ax-muted);font-weight:600}
.ax-cls-nav a:hover{color:var(--ax-accent)}
.ax-stack{display:flex;height:10px;border-radius:99px;overflow:hidden;background:var(--ax-s3);gap:2px}
.ax-stack span{display:block;height:100%}
.ax-stack .s1{background:var(--ax-s1)} .ax-stack .s2{background:var(--ax-s2)}
.ax-legend{display:flex;flex-wrap:wrap;gap:14px;font-size:12px;color:var(--ax-muted);margin-top:10px}
.ax-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px;vertical-align:-1px}
.ax-legend b{color:var(--ax-text);font-variant-numeric:tabular-nums}
.ax-ld{display:flex;align-items:center;gap:11px;padding:10px 0}
.ax-ld+.ax-ld{border-top:1px solid var(--ax-border-soft)}
.ax-ld.past{opacity:.6}
.ax-ld-acts{margin-left:auto;display:flex;gap:4px;align-items:center}
.ax-ld-acts button{white-space:nowrap;font-size:11.5px;font-weight:600;padding:4px 8px;border-radius:7px;color:var(--ax-muted);background:none;border:0;cursor:pointer}
.ax-ld-acts button:hover{background:var(--ax-surface-3);color:var(--ax-text)}
.ax-ld-acts button.del:hover{background:var(--ax-red-soft);color:var(--ax-red)}
.ax-f{display:block;font-size:12px;font-weight:600;color:var(--ax-sub);margin-bottom:5px}
.ax-f small{font-weight:500;color:var(--ax-faint)}
.ax-fi{width:100%;height:38px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:0 11px;font-size:13px;outline:none;font-family:inherit}
textarea.ax-fi{height:auto;padding:9px 11px;resize:vertical}
.ax-fi:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-err{font-size:11.5px;color:var(--ax-red);margin-top:4px}
.ax-hint{font-size:11px;color:var(--ax-faint);margin-top:4px}
.ax-form-g{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.ax-form-g .full{grid-column:1/-1}
.ax-chk{display:flex;align-items:center;gap:10px;font-size:13px;padding:6px 0}
.ax-chk i{width:20px;height:20px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.ax-chk i svg{width:12px;height:12px}
.ax-chk.ok i{background:var(--ax-green-soft);color:var(--ax-green)}
.ax-chk.no i{background:var(--ax-surface-3);color:var(--ax-faint)}
.ax-chk.no span{color:var(--ax-muted)}
.ax-bars div+div{margin-top:10px}
.ax-bars .h{display:flex;justify-content:space-between;font-size:12.5px;gap:10px}
.ax-bars .h span:last-child{color:var(--ax-muted);font-variant-numeric:tabular-nums}
.ax-bars .b{height:6px;border-radius:99px;background:var(--ax-surface-3);margin-top:5px;overflow:hidden}
.ax-bars .b span{display:block;height:100%;background:var(--ax-accent);border-radius:99px}
.ax-mbar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:12px 14px;border-top:1px solid var(--ax-border)}
.ax-mbar .ax-in{flex:1 1 220px}
.ax-mbar .ax-in input{padding-right:12px}
.ax-mviews{display:flex;flex-wrap:wrap;gap:6px;padding:0 14px 12px}
.ax-mviews a{font-size:12px;font-weight:600;padding:5px 10px;border-radius:99px;border:1px solid var(--ax-border);color:var(--ax-sub)}
.ax-mviews a b{font-weight:700;color:var(--ax-faint);margin-left:4px;font-variant-numeric:tabular-nums}
.ax-mviews a.on{background:var(--ax-text);border-color:var(--ax-text);color:var(--ax-surface)}
.ax-mviews a.on b{color:inherit;opacity:.7}
.ax-due{display:block;padding:12px 0}
.ax-due+.ax-due{border-top:1px solid var(--ax-border-soft)}
.ax-due:hover .ax-due-t{color:var(--ax-accent)}
.ax-due-t{font-weight:700;font-size:13.5px}
.ax-due-l{display:flex;gap:12px;flex-wrap:wrap;font-size:11.5px;margin-top:6px;color:var(--ax-muted)}
.ax-due-l b{font-variant-numeric:tabular-nums}
.ax-pane{display:flex;flex-direction:column;gap:16px;min-width:0}
</style>
@endpush

@section('content')
<div class="ax">

{{-- ── Class header ── --}}
<div class="ax-card" style="margin-bottom:16px">
    <div class="ax-cls">
        <div class="ax-cls-main">
            <div class="ax-cls-badge"><small>Class of</small><b>{{ $year }}</b></div>
            <div style="min-width:0">
                <h1>Class of {{ $year }}@if($group->name)<span class="ax-cls-nick">{{ $group->name }}</span>@endif</h1>
                <div class="ax-cls-sub">
                    <b>{{ number_format($stats['members']) }}</b> {{ Str::plural('member', $stats['members']) }}
                    · <b>{{ $reachPct }}%</b> phone confirmed
                    @if($current->isNotEmpty()) · Led by <b>{{ $current->first()->alumni?->full_name }}</b>@endif
                </div>
                <div class="ax-cls-nav">
                    <a href="{{ route('admin.alumni.year-groups.index') }}">All year groups</a>
                    @if($prev)<span style="color:var(--ax-faint)">·</span><a href="{{ route('admin.alumni.year-groups.show', $prev) }}">← {{ $prev }}</a>@endif
                    @if($next)<span style="color:var(--ax-faint)">·</span><a href="{{ route('admin.alumni.year-groups.show', $next) }}">{{ $next }} →</a>@endif
                </div>
            </div>
        </div>
        <div class="ax-tools">
            @if($group->whatsapp_link)
            <a href="{{ $group->whatsapp_link }}" target="_blank" rel="noopener" class="ax-tb">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                WhatsApp group
            </a>
            @endif
            <a href="{{ route('admin.alumni.directory.export.excel', ['year' => $year]) }}" class="ax-tb">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export
            </a>
            <a href="{{ route('admin.alumni.directory.index', ['year' => $year]) }}" class="ax-tb">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                In directory
            </a>
            @can('send_alumni_messages')
            <a href="{{ route('admin.alumni.communication.index', ['year' => $year]) }}" class="ax-tb ax-tb-primary">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                SMS this class
            </a>
            @endcan
        </div>
    </div>
</div>

{{-- ── KPIs ── --}}
<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Members</div>
        <div class="ax-kpi-v">{{ number_format($stats['members']) }}</div>
        <div class="ax-kpi-f">{{ number_format($stats['with_email']) }} with an email address</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Phone confirmed</div>
        <div class="ax-kpi-v">{{ $reachPct }}%</div>
        <div class="ax-meter"><span style="width: {{ $reachPct }}%"></span></div>
        <div class="ax-kpi-f">{{ number_format($stats['verified']) }} of {{ number_format($stats['members']) }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Portal accounts</div>
        <div class="ax-kpi-v">{{ number_format($stats['with_account']) }}</div>
        <div class="ax-kpi-f">{{ number_format($stats['active']) }} active in the last 90 days</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Leaders</div>
        <div class="ax-kpi-v">{{ $current->count() }}</div>
        <div class="ax-kpi-f">{{ $current->isEmpty() ? 'Add one below' : $current->pluck('position')->unique()->implode(', ') }}</div>
    </div>
    @if($canFinance && $dues->isNotEmpty())
    <div class="ax-kpi">
        <div class="ax-kpi-l">Dues collected</div>
        <div class="ax-kpi-v" style="font-size:22px">{{ $currency }} {{ number_format($collected) }}</div>
        @php $duePct = $expected > 0 ? (int) min(100, round($collected / $expected * 100)) : 0; @endphp
        <div class="ax-meter"><span style="width: {{ $duePct }}%"></span></div>
        <div class="ax-kpi-f">{{ $duePct }}% of {{ $currency }} {{ number_format($expected) }} expected</div>
    </div>
    @else
    <div class="ax-kpi">
        <div class="ax-kpi-l">Setup</div>
        <div class="ax-kpi-v">{{ $setupPct }}%</div>
        <div class="ax-meter"><span style="width: {{ $setupPct }}%"></span></div>
        <div class="ax-kpi-f">{{ $done }} of {{ count($checks) }} steps done</div>
    </div>
    @endif
</div>

<div class="ax-grid ax-g-main">
    {{-- ═════ Main column ═════ --}}
    <div class="ax-pane">
        {{-- Reach --}}
        <div class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Can we reach them?</div><div class="ax-card-s">How many of the class an SMS will get to</div></div>
            </div>
            <div class="ax-card-b">
                <div class="ax-stack" role="img" aria-label="{{ $stats['verified'] }} phone confirmed, {{ $phoneOnly }} not confirmed, {{ $noPhone }} without a phone">
                    @if($stats['verified'])<span class="s1" style="width: {{ round($stats['verified'] / $n * 100, 2) }}%"></span>@endif
                    @if($phoneOnly)<span class="s2" style="width: {{ round($phoneOnly / $n * 100, 2) }}%"></span>@endif
                </div>
                <div class="ax-legend">
                    <span><i style="background:var(--ax-s1)"></i>Phone confirmed <b>{{ number_format($stats['verified']) }}</b></span>
                    <span><i style="background:var(--ax-s2)"></i>Not confirmed <b>{{ number_format($phoneOnly) }}</b></span>
                    <span><i style="background:var(--ax-s3)"></i>No phone <b>{{ number_format($noPhone) }}</b></span>
                </div>
            </div>
        </div>

        {{-- Dues --}}
        @if($canFinance && $dues->isNotEmpty())
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Dues for this class</div><div class="ax-card-s">Open a due to record payments or see who owes</div></div></div>
            <div class="ax-card-b" style="padding-top:4px">
                @foreach($dues as ['due' => $due, 'row' => $row])
                @php $p = ($row['expected'] ?? 0) > 0 ? (int) min(100, round(($row['collected'] ?? 0) / $row['expected'] * 100)) : 0; @endphp
                <a href="{{ route('admin.alumni.dues.show', [$due, 'year' => $year]) }}" class="ax-due">
                    <div class="ax-prog-h" style="display:flex;justify-content:space-between;gap:10px">
                        <span class="ax-due-t">{{ $due->title }}</span>
                        <span style="font-size:12.5px;color:var(--ax-muted);white-space:nowrap">{{ $currency }} {{ number_format($row['collected'] ?? 0, 2) }} of {{ number_format($row['expected'] ?? 0, 2) }}</span>
                    </div>
                    <div class="ax-prog-bar"><span style="width: {{ $p }}%"></span></div>
                    <div class="ax-due-l">
                        <span>{{ $currency }} {{ number_format($due->amount, 2) }} each</span>
                        <span style="color:var(--ax-green)"><b>{{ $row['paid_full'] ?? 0 }}</b> paid</span>
                        @if($row['part_paid'] ?? 0)<span style="color:var(--ax-amber)"><b>{{ $row['part_paid'] }}</b> part-paid</span>@endif
                        <span style="color:var(--ax-red)"><b>{{ $row['owing'] ?? 0 }}</b> owe</span>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
        @endif
        {{-- Members --}}
        <div class="ax-card" id="members">
            <div class="ax-card-h" style="padding-bottom:12px">
                <div><div class="ax-card-t">Members</div><div class="ax-card-s">{{ number_format($members->total()) }} {{ $q !== '' || $reach !== '' ? 'match' : 'in this class' }}</div></div>
                @can('manage_alumni')
                <a href="{{ route('admin.alumni.directory.create') }}" class="ax-tb ax-tb-sm">+ Add alumni</a>
                @endcan
            </div>
            <form method="GET" action="{{ route('admin.alumni.year-groups.show', $year) }}#members" class="ax-mbar">
                @if($reach !== '')<input type="hidden" name="reach" value="{{ $reach }}">@endif
                <label class="ax-in">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Search by name, index number or phone…" aria-label="Search members">
                </label>
                <button class="ax-tb">Search</button>
            </form>
            <div class="ax-mviews">
                @foreach($reachViews as $key => [$label, $count])
                <a href="{{ route('admin.alumni.year-groups.show', array_filter(['year' => $year, 'reach' => $key, 'q' => $q])) }}#members" class="{{ $reach === $key ? 'on' : '' }}">{{ $label }}<b>{{ number_format($count) }}</b></a>
                @endforeach
            </div>

            @if($members->isEmpty())
                <div class="ax-none" style="padding:30px 18px;text-align:center;color:var(--ax-muted);font-size:13px">No members match.</div>
            @else
            <div style="overflow-x:auto">
                <table class="ax-table">
                    <thead><tr><th>Name</th><th class="h-md">Programme</th><th>Phone</th><th class="h-lg">Portal</th></tr></thead>
                    <tbody>
                    @foreach($members as $m)
                    @php
                        $portal = match (true) {
                            $m->last_login_at && $m->last_login_at->gte(now()->subDays(90)) => ['p-active', 'Active'],
                            (bool) $m->last_login_at => ['p-idle', 'Seen '.$m->last_login_at->format('M Y')],
                            (bool) $m->user_id => ['p-never', 'Never signed in'],
                            default => ['p-none', 'No account'],
                        };
                    @endphp
                    <tr onclick="if(!event.target.closest('a'))location.href='{{ route('admin.alumni.directory.show', $m) }}'">
                        <td>
                            <div class="ax-person">
                                <div class="ax-av" style="--h: {{ $hue($m->full_name) }}">
                                    @if($m->profile_photo)<img src="{{ route('admin.alumni.directory.photo', $m) }}" alt="" loading="lazy">@else{{ $initials($m->full_name) }}@endif
                                </div>
                                <div style="min-width:0">
                                    <a href="{{ route('admin.alumni.directory.show', $m) }}" class="ax-name">{{ $m->full_name }}
                                        @if($m->status !== 'active')<span class="ax-tag">{{ $m->status }}</span>@endif</a>
                                    <div class="ax-meta ax-mono">{{ $m->index_number }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="h-md" style="color:var(--ax-sub)">{{ $m->program ?: '—' }}</td>
                        <td>
                            @if($m->phone_number)
                                <div style="font-variant-numeric:tabular-nums">{{ $m->phone_number }}</div>
                                @if($m->contact_verified_at)<span class="ax-v ok">✓ confirmed</span>@else<span class="ax-v no">not confirmed</span>@endif
                            @else<span style="color:var(--ax-faint)">—</span>@endif
                        </td>
                        <td class="h-lg"><span class="ax-pill {{ $portal[0] }}"><i></i>{{ $portal[1] }}</span></td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @endif
            @if($members->hasPages())<div class="ax-pager"><span>Page {{ $members->currentPage() }} of {{ $members->lastPage() }}</span>{{ $members->fragment('members')->links() }}</div>@endif
        </div>

    </div>

    {{-- ═════ Side column ═════ --}}
    <div class="ax-pane">
        {{-- Setup checklist --}}
        <div class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Year group setup</div><div class="ax-card-s">{{ $done === count($checks) ? 'All done — this class is well set up' : 'What would make this class easier to rally' }}</div></div>
                <span class="ax-ring" style="--p: {{ $setupPct }}"><span>{{ $setupPct }}%</span></span>
            </div>
            <div class="ax-card-b" style="padding-top:8px">
                @foreach($checks as $label => $ok)
                <div class="ax-chk {{ $ok ? 'ok' : 'no' }}">
                    <i>@if($ok)<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>@endif</i>
                    <span>{{ $label }}</span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Leaders --}}
        <div class="ax-card" id="leaders">
            <div class="ax-card-h"><div><div class="ax-card-t">Year group leaders</div><div class="ax-card-s">The people who speak for this class</div></div></div>
            <div class="ax-card-b" style="padding-top:6px">
                @forelse($leaders as $l)
                <div class="ax-ld {{ $l->isCurrent() ? '' : 'past' }}">
                    <div class="ax-av" style="--h: {{ $hue($l->alumni?->full_name) }}">{{ $initials($l->alumni?->full_name) }}</div>
                    <div style="min-width:0;flex:1">
                        <div class="ax-name">
                            @if($l->alumni)<a href="{{ route('admin.alumni.directory.show', $l->alumni) }}">{{ $l->alumni->full_name }}</a>@else Removed alumni @endif
                            @unless($l->isCurrent())<span class="ax-tag">past</span>@endunless
                        </div>
                        <div class="ax-meta">{{ $l->position }}@if($l->termLabel()) · {{ $l->termLabel() }}@endif @if($l->alumni?->phone_number) · {{ $l->alumni->phone_number }}@endif</div>
                    </div>
                    @can('manage_alumni')
                    <div class="ax-ld-acts">
                        @if($l->isCurrent())
                        <form method="POST" action="{{ route('admin.alumni.association.officers.end', $l) }}">@csrf
                            <button title="End this term today">End term</button>
                        </form>
                        @endif
                        <form method="POST" action="{{ route('admin.alumni.association.officers.destroy', $l) }}" onsubmit="return confirm('Remove this entry?')">@csrf @method('DELETE')
                            <button class="del">Remove</button>
                        </form>
                    </div>
                    @endcan
                </div>
                @empty
                <p class="ax-empty">No leaders yet. A year group leader helps collect dues and spread news.</p>
                @endforelse

                @can('manage_alumni')
                <form method="POST" action="{{ route('admin.alumni.year-groups.leaders.store', $year) }}" class="ax-form-g" style="margin-top:12px;padding-top:14px;border-top:1px dashed var(--ax-border)">
                    @csrf
                    <div class="full">
                        <label class="ax-f" for="ld-alumni">Member</label>
                        <select id="ld-alumni" name="alumni_id" required class="ax-fi">
                            <option value="">Choose a member…</option>
                            @foreach($choices as $c)<option value="{{ $c->id }}" @selected(old('alumni_id') == $c->id)>{{ $c->full_name }} ({{ $c->index_number }})</option>@endforeach
                        </select>
                        @error('alumni_id')<p class="ax-err">{{ $message }}</p>@enderror
                    </div>
                    <div class="full">
                        <label class="ax-f" for="ld-pos">Position</label>
                        <input id="ld-pos" type="text" name="position" required maxlength="60" value="{{ old('position', 'Year Group Leader') }}" list="leader-positions" class="ax-fi">
                        <datalist id="leader-positions">
                            @foreach(config('school-erp.alumni.officer_positions', []) as $p)<option value="{{ $p }}">@endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="ax-f" for="ld-from">From</label>
                        <input id="ld-from" type="date" name="starts_on" value="{{ old('starts_on') }}" class="ax-fi">
                    </div>
                    <div>
                        <label class="ax-f" for="ld-to">Until <small>(optional)</small></label>
                        <input id="ld-to" type="date" name="ends_on" value="{{ old('ends_on') }}" class="ax-fi">
                        @error('ends_on')<p class="ax-err">{{ $message }}</p>@enderror
                    </div>
                    <div class="full"><button class="ax-tb ax-tb-primary" style="width:100%;justify-content:center">Add leader</button></div>
                </form>
                @endcan
            </div>
        </div>

        {{-- Details --}}
        <div class="ax-card" id="details">
            <div class="ax-card-h"><div><div class="ax-card-t">Year group details</div><div class="ax-card-s">Nickname, WhatsApp group and a short note</div></div></div>
            <div class="ax-card-b">
                @can('manage_alumni')
                <form method="POST" action="{{ route('admin.alumni.year-groups.update', $year) }}" style="display:flex;flex-direction:column;gap:12px">
                    @csrf @method('PUT')
                    <div>
                        <label class="ax-f" for="yg-name">Nickname <small>(optional)</small></label>
                        <input id="yg-name" type="text" name="name" value="{{ old('name', $group->name) }}" maxlength="100" class="ax-fi" placeholder="e.g. Golden Class">
                    </div>
                    <div>
                        <label class="ax-f" for="yg-wa">WhatsApp group link</label>
                        <input id="yg-wa" type="url" name="whatsapp_link" value="{{ old('whatsapp_link', $group->whatsapp_link) }}" class="ax-fi" placeholder="https://chat.whatsapp.com/…">
                        @error('whatsapp_link')<p class="ax-err">{{ $message }}</p>@enderror
                        <p class="ax-hint">Shown only to members of this year group on the alumni portal.</p>
                    </div>
                    <div>
                        <label class="ax-f" for="yg-about">About</label>
                        <textarea id="yg-about" name="description" rows="3" maxlength="2000" class="ax-fi">{{ old('description', $group->description) }}</textarea>
                    </div>
                    <button class="ax-tb ax-tb-primary" style="justify-content:center">Save details</button>
                </form>
                @else
                <p style="font-size:13px;color:var(--ax-sub);white-space:pre-line">{{ $group->description ?: 'No details yet.' }}</p>
                @endcan
            </div>
        </div>

        {{-- Programme mix --}}
        @if($programmes->isNotEmpty())
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Programmes</div><div class="ax-card-s">What this class studied</div></div></div>
            <div class="ax-card-b ax-bars">
                @php $top = max($programmes->max(), 1); @endphp
                @foreach($programmes as $label => $total)
                <div>
                    <div class="h"><span>{{ $label }}</span><span>{{ number_format($total) }}</span></div>
                    <div class="b"><span style="width: {{ round($total / $top * 100, 2) }}%"></span></div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>

</div>
@endsection
