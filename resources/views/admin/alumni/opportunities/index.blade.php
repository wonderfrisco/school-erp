@extends('layouts.app')
@section('page_title','Opportunities')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Opportunities</span>
@endsection

@include('admin.alumni._styles')

@use('App\Models\AlumniOpportunity')

@php
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($name) => 'hsl('.(crc32((string) $name) % 360).' 62% 42%)';
    $tabs     = ['pending' => 'Waiting', 'approved' => 'Live', 'expired' => 'Deadline passed', 'rejected' => 'Rejected'];
    $typeMax  = max($byType->max() ?? 0, 1);
    $link     = fn (array $over) => route('admin.alumni.opportunities.index', array_filter(array_merge(['status' => $status, 'q' => $q, 'type' => $type, 'audience' => $audience], $over), fn ($v) => $v !== '' && $v !== null));
    $typeIcon = [
        'job'          => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'internship'   => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
        'attachment'   => 'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z',
        'scholarship'  => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
        'volunteering' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
    ];
    $deadline = function ($o) {
        if (! $o->deadline) return ['p-none', 'No deadline'];
        $d = (int) today()->diffInDays($o->deadline, false);
        return match (true) {
            $d < 0   => ['p-red', 'Closed '.$o->deadline->format('j M')],
            $d === 0 => ['p-red', 'Closes today'],
            $d <= 7  => ['p-never', $d.' '.Str::plural('day', $d).' left'],
            default  => ['p-active', 'Closes '.$o->deadline->format('j M Y')],
        };
    };
@endphp

@push('styles')
<style>
.ax-pane{display:flex;flex-direction:column;gap:16px;min-width:0}
.ax-tabs{display:flex;gap:4px;padding:0 18px;border-bottom:1px solid var(--ax-border);overflow-x:auto;overflow-y:hidden;scrollbar-width:none}
.ax-tabs a{display:inline-flex;align-items:center;gap:7px;padding:11px 4px;margin-right:14px;font-size:13px;font-weight:600;color:var(--ax-muted);border-bottom:2px solid transparent;margin-bottom:-1px;white-space:nowrap}
.ax-tabs a:hover{color:var(--ax-text)}
.ax-tabs a.on{color:var(--ax-text);border-bottom-color:var(--ax-accent)}
.ax-tabs a b{font-size:11px;font-weight:700;padding:1px 7px;border-radius:99px;background:var(--ax-surface-3);color:var(--ax-muted)}
.ax-tabs a.warn b{background:var(--ax-amber-soft);color:var(--ax-amber)}
.ax-mbar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:12px 14px;border-bottom:1px solid var(--ax-border)}
.ax-mbar .ax-in{flex:1 1 200px}
.ax-mbar .ax-in input{padding-right:12px}
.ax-mbar .ax-sel{flex:0 1 160px;min-width:0;width:auto}
.ax-op{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:14px;padding:16px 18px}
.ax-op+.ax-op{border-top:1px solid var(--ax-border-soft)}
@media (max-width:760px){.ax-op{grid-template-columns:auto minmax(0,1fr)}.ax-op-acts{grid-column:1/-1;align-items:flex-start!important}}
.ax-op-i{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:var(--ax-accent-soft);color:var(--ax-accent)}
.ax-op-i svg{width:22px;height:22px}
.ax-op-k{font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--ax-accent);display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.ax-op-k span{color:var(--ax-faint)}
.ax-op-t{font-size:15px;font-weight:700;letter-spacing:-.01em;margin-top:3px}
.ax-op-org{font-size:12.5px;color:var(--ax-muted);margin-top:2px;display:flex;gap:6px 12px;flex-wrap:wrap;align-items:center}
.ax-op-org svg{display:inline;width:13px;height:13px;vertical-align:-2px;margin-right:3px;color:var(--ax-faint)}
.ax-op-desc{font-size:12.5px;color:var(--ax-sub);margin-top:8px;white-space:pre-line;line-height:1.5}
.ax-op-desc.clip{display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.ax-more{font-size:12px;font-weight:600;color:var(--ax-accent);background:none;border:0;padding:0;cursor:pointer;margin-top:3px;font-family:inherit}
.ax-op-apply{display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;color:var(--ax-accent);margin-top:8px;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ax-op-apply svg{width:13px;height:13px;flex-shrink:0}
.ax-op-by{font-size:11.5px;color:var(--ax-faint);margin-top:10px;display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.ax-op-by .ax-av{width:20px;height:20px;border-radius:6px;font-size:9px}
.ax-op-by q{font-style:italic;color:var(--ax-muted)}
.ax-op-acts{display:flex;flex-direction:column;align-items:flex-end;gap:8px;min-width:160px}
.ax-op-acts .row{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;align-items:center}
.ax-btn-ok{background:var(--ax-green);border-color:transparent;color:#fff}
.ax-btn-ok:hover{color:#fff;filter:brightness(1.06)}
.ax-btn-red{color:var(--ax-red)}
.ax-btn-red:hover{border-color:color-mix(in srgb,var(--ax-red) 40%,var(--ax-border));color:var(--ax-red)}
.ax-rej{display:flex;flex-direction:column;gap:6px;width:240px;max-width:100%}
.ax-fi{width:100%;height:36px;border-radius:9px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:0 10px;font-size:12.5px;outline:none;font-family:inherit}
.ax-fi:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-bars div+div{margin-top:10px}
.ax-bars .h{display:flex;justify-content:space-between;font-size:12.5px;gap:10px}
.ax-bars .h a:hover{color:var(--ax-accent)}
.ax-bars .h span:last-child{color:var(--ax-muted);font-variant-numeric:tabular-nums}
.ax-bars .b{height:6px;border-radius:99px;background:var(--ax-surface-3);margin-top:5px;overflow:hidden}
.ax-bars .b span{display:block;height:100%;background:var(--ax-accent);border-radius:99px}
.ax-row{display:flex;align-items:center;gap:10px;padding:9px 0}
.ax-row+.ax-row{border-top:1px solid var(--ax-border-soft)}
.ax-row .ax-av{width:32px;height:32px;border-radius:9px;font-size:11.5px}
.ax-cal{width:40px;flex-shrink:0;border-radius:9px;overflow:hidden;text-align:center;border:1px solid var(--ax-border);background:var(--ax-surface)}
.ax-cal small{display:block;font-size:9px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;background:var(--ax-red);color:#fff;padding:2px 0}
.ax-cal b{display:block;font-size:15px;font-weight:800;padding:2px 0 3px;font-variant-numeric:tabular-nums}
.ax-none{padding:40px 20px;text-align:center;color:var(--ax-muted);font-size:13px}
.ax-banner{display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:14px;margin-bottom:16px;font-size:13px;background:var(--ax-red-soft);color:var(--ax-red);border:1px solid color-mix(in srgb,var(--ax-red) 25%,transparent)}
</style>
@endpush

@section('content')
<div class="ax">

{{-- ── Header ── --}}
<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.overview') }}">Alumni</a></div>
        <h1 class="ax-title">Opportunities</h1>
        <div class="ax-head-sub">
            @if($stats['live'])
                <b>{{ number_format($stats['live']) }}</b> live {{ Str::plural('opportunity', $stats['live']) }} · <b>{{ number_format($stats['for_students']) }}</b> open to current students
            @else
                Jobs, internships and scholarships. Posts from alumni appear only after you approve them.
            @endif
        </div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.alumni.mentorship.index') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Mentorship
        </a>
        <a href="{{ route('admin.alumni.opportunities.create') }}" class="ax-tb ax-tb-primary">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Post an opportunity
        </a>
    </div>
</div>

@if($errors->any())<div class="ax-banner">{{ $errors->first() }}</div>@endif

{{-- ── KPIs ── --}}
<div class="ax-kpis">
    <a href="{{ route('admin.alumni.opportunities.index', ['status' => 'approved']) }}" class="ax-kpi">
        <div class="ax-kpi-l">Live now</div>
        <div class="ax-kpi-v">{{ number_format($stats['live']) }}</div>
        <div class="ax-kpi-f">Visible on the portals</div>
    </a>
    <a href="{{ route('admin.alumni.opportunities.index', ['status' => 'pending']) }}" class="ax-kpi">
        <div class="ax-kpi-l">Waiting for approval</div>
        <div class="ax-kpi-v" @if($counts['pending']) style="color:var(--ax-amber)" @endif>{{ number_format($counts['pending']) }}</div>
        <div class="ax-kpi-f">{{ $counts['pending'] ? 'Posted by alumni' : 'Nothing to review' }}</div>
    </a>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Closing within 7 days</div>
        <div class="ax-kpi-v" @if($stats['closing']) style="color:var(--ax-red)" @endif>{{ number_format($stats['closing']) }}</div>
        <div class="ax-kpi-f">Worth a reminder to students</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Open to students</div>
        <div class="ax-kpi-v">{{ number_format($stats['for_students']) }}</div>
        <div class="ax-meter"><span style="width: {{ $stats['live'] ? round($stats['for_students'] / $stats['live'] * 100) : 0 }}%"></span></div>
        <div class="ax-kpi-f">Of live opportunities</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Shared by alumni</div>
        <div class="ax-kpi-v">{{ number_format($stats['from_alumni']) }}</div>
        <div class="ax-kpi-f">{{ number_format($stats['posted_90']) }} posted in the last 90 days</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
    {{-- ═════ Main ═════ --}}
    <div class="ax-pane">
        <div class="ax-card" id="list">
            <div class="ax-card-h" style="padding-bottom:10px">
                <div><div class="ax-card-t">Opportunity board</div><div class="ax-card-s">Approve what alumni share, or post your own</div></div>
            </div>
            <nav class="ax-tabs" aria-label="Status">
                @foreach($tabs as $key => $label)
                <a href="{{ route('admin.alumni.opportunities.index', ['status' => $key]) }}#list" class="{{ $status === $key ? 'on' : '' }} {{ $key === 'pending' && $counts[$key] ? 'warn' : '' }}">{{ $label }} <b>{{ number_format($counts[$key]) }}</b></a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('admin.alumni.opportunities.index') }}#list" class="ax-mbar">
                <input type="hidden" name="status" value="{{ $status }}">
                <label class="ax-in">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Search title, organisation or place…" aria-label="Search opportunities">
                </label>
                <select name="type" class="ax-sel {{ $type ? 'on' : '' }}" onchange="this.form.submit()" aria-label="Type">
                    <option value="">All types</option>
                    @foreach(AlumniOpportunity::TYPES as $k => $label)<option value="{{ $k }}" @selected($type === $k)>{{ $label }}</option>@endforeach
                </select>
                <select name="audience" class="ax-sel {{ $audience ? 'on' : '' }}" onchange="this.form.submit()" aria-label="Who it is for">
                    <option value="">Everyone</option>
                    @foreach(AlumniOpportunity::AUDIENCES as $k => $label)<option value="{{ $k }}" @selected($audience === $k)>{{ $label }}</option>@endforeach
                </select>
                <button class="ax-tb">Search</button>
            </form>

            @forelse($opportunities as $o)
            @php $dl = $deadline($o); $by = $o->alumni?->full_name ?? $o->poster?->name ?? 'Staff'; @endphp
            <div class="ax-op" x-data="{ reject: {{ $errors->has('note') && old('opportunity_id') == $o->id ? 'true' : 'false' }}, more: false }">
                <div class="ax-op-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $typeIcon[$o->type] ?? $typeIcon['job'] }}"/></svg></div>
                <div style="min-width:0">
                    <div class="ax-op-k">{{ $o->typeLabel() }} <span>·</span> <span>{{ AlumniOpportunity::AUDIENCES[$o->audience] ?? $o->audience }}</span></div>
                    <div class="ax-op-t">{{ $o->title }}</div>
                    <div class="ax-op-org">
                        <span><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>{{ $o->organisation }}</span>
                        @if($o->location)<span><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>{{ $o->location }}</span>@endif
                        <span class="ax-pill {{ $dl[0] }}" style="height:22px;font-size:11px"><i></i>{{ $dl[1] }}</span>
                    </div>
                    <div class="ax-op-desc" :class="!more && 'clip'">{{ $o->description }}@if($o->how_to_apply)

How to apply: {{ $o->how_to_apply }}@endif</div>
                    @if(mb_strlen($o->description.$o->how_to_apply) > 220)<button type="button" class="ax-more" @click="more = !more" x-text="more ? 'Show less' : 'Read more'">Read more</button>@endif
                    @if($o->apply_url)
                    <div><a href="{{ $o->apply_url }}" target="_blank" rel="noopener noreferrer nofollow" class="ax-op-apply" title="{{ $o->apply_url }}">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>{{ parse_url($o->apply_url, PHP_URL_HOST) ?: $o->apply_url }}</a></div>
                    @endif
                    <div class="ax-op-by">
                        <span class="ax-av" style="--h: {{ $hue($by) }}">{{ $initials($by) }}</span>
                        @if($o->alumni)<a href="{{ route('admin.alumni.directory.show', $o->alumni) }}" style="color:var(--ax-sub);font-weight:600">{{ $o->posterLabel() }}</a>@else<span style="color:var(--ax-sub);font-weight:600">{{ $o->poster ? $o->poster->name.' (staff)' : 'School staff' }}</span>@endif
                        <span>· {{ $o->created_at->diffForHumans() }}</span>
                        @if($o->reviewer && $o->alumni)<span>· {{ $o->status === 'rejected' ? 'rejected' : 'approved' }} by {{ $o->reviewer->name }}</span>@endif
                        @if($o->review_note)<span>· <q>{{ $o->review_note }}</q></span>@endif
                    </div>
                </div>
                <div class="ax-op-acts">
                    <div class="row">
                        @if($o->status !== 'approved')
                        <form method="POST" action="{{ route('admin.alumni.opportunities.review', $o) }}">@csrf
                            <input type="hidden" name="status" value="approved">
                            <button class="ax-tb ax-tb-sm ax-btn-ok">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                {{ $o->status === 'pending' ? 'Approve' : 'Approve now' }}
                            </button>
                        </form>
                        @endif
                        @if($o->status === 'pending')
                        <button type="button" @click="reject = !reject" class="ax-tb ax-tb-sm" :class="reject && 'on'">Reject…</button>
                        @endif
                    </div>
                    <div class="row">
                        <a href="{{ route('admin.alumni.opportunities.edit', $o) }}" class="ax-ib" title="Edit"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg></a>
                        <form method="POST" action="{{ route('admin.alumni.opportunities.destroy', $o) }}" onsubmit="return confirm('Delete this opportunity?')">@csrf @method('DELETE')
                            <button class="ax-ib" title="Delete" style="color:var(--ax-red)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>
                        </form>
                    </div>
                    <form method="POST" action="{{ route('admin.alumni.opportunities.review', $o) }}" x-show="reject" x-cloak class="ax-rej">@csrf
                        <input type="hidden" name="status" value="rejected">
                        <input type="hidden" name="opportunity_id" value="{{ $o->id }}">
                        <input type="text" name="note" required maxlength="255" class="ax-fi" placeholder="Reason, shown to the poster">
                        <button class="ax-tb ax-tb-sm ax-btn-red" style="justify-content:center">Send rejection</button>
                    </form>
                </div>
            </div>
            @empty
            <div class="ax-none">
                @if($q !== '' || $type !== '' || $audience !== '')
                    Nothing matches those filters. <a href="{{ route('admin.alumni.opportunities.index', ['status' => $status]) }}#list" style="color:var(--ax-accent);font-weight:600">Clear filters</a>
                @elseif($status === 'pending')
                    Nothing waiting for review. Opportunities alumni share on the portal will appear here.
                @elseif($status === 'approved')
                    No live opportunities. <a href="{{ route('admin.alumni.opportunities.create') }}" style="color:var(--ax-accent);font-weight:600">Post one</a> to get started.
                @else
                    Nothing here.
                @endif
            </div>
            @endforelse
            @if($opportunities->hasPages())<div class="ax-pager"><span>Page {{ $opportunities->currentPage() }} of {{ $opportunities->lastPage() }}</span>{{ $opportunities->fragment('list')->links() }}</div>@endif
        </div>
    </div>

    {{-- ═════ Side ═════ --}}
    <div class="ax-pane">
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Closing soon</div><div class="ax-card-s">Live, with a deadline in the next 14 days</div></div></div>
            <div class="ax-card-b" style="padding-top:6px">
                @forelse($closingSoon as $o)
                <a href="{{ route('admin.alumni.opportunities.edit', $o) }}" class="ax-row">
                    <div class="ax-cal"><small>{{ $o->deadline->format('M') }}</small><b>{{ $o->deadline->format('j') }}</b></div>
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $o->title }}</div>
                        <div class="ax-meta">{{ $o->organisation }} · {{ $o->deadline->isToday() ? 'today' : $o->deadline->diffForHumans(today(), ['parts' => 1, 'syntax' => \Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW]) }}</div>
                    </div>
                </a>
                @empty
                <p class="ax-empty">No deadlines in the next two weeks.</p>
                @endforelse
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Live by type</div><div class="ax-card-s">What's on offer right now</div></div></div>
            <div class="ax-card-b ax-bars">
                @forelse($byType as $t => $n)
                <div>
                    <div class="h"><a href="{{ route('admin.alumni.opportunities.index', ['status' => 'approved', 'type' => $t]) }}#list">{{ AlumniOpportunity::TYPES[$t] ?? ucfirst($t) }}</a><span>{{ $n }}</span></div>
                    <div class="b"><span style="width: {{ round($n / $typeMax * 100, 2) }}%"></span></div>
                </div>
                @empty
                <p class="ax-empty">Nothing live yet.</p>
                @endforelse
                @php $missing = collect(AlumniOpportunity::TYPES)->except($byType->keys()->all()); @endphp
                @if($byType->isNotEmpty() && $missing->isNotEmpty())
                <p style="font-size:11.5px;color:var(--ax-muted);margin-top:14px;padding-top:12px;border-top:1px dashed var(--ax-border)"><b style="color:var(--ax-amber)">Nothing live for:</b> {{ $missing->implode(', ') }}.</p>
                @endif
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Alumni who share most</div><div class="ax-card-s">Approved posts</div></div></div>
            <div class="ax-card-b" style="padding-top:6px">
                @forelse($topPosters as $p)
                @continue(! $p->alumni)
                <a href="{{ route('admin.alumni.directory.show', $p->alumni) }}" class="ax-row">
                    <div class="ax-av" style="--h: {{ $hue($p->alumni->full_name) }}">{{ $initials($p->alumni->full_name) }}</div>
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600">{{ $p->alumni->full_name }}</div>
                        <div class="ax-meta">Class of {{ $p->alumni->graduation_year }}</div>
                    </div>
                    <div style="font-size:13px;font-weight:700">{{ $p->total }} <span style="font-weight:500;color:var(--ax-muted);font-size:11.5px">{{ Str::plural('post', $p->total) }}</span></div>
                </a>
                @empty
                <p class="ax-empty">No alumni posts yet. Alumni can share opportunities from the alumni portal.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

</div>
@endsection
