@extends('layouts.app')
@section('page_title','Alumni Mentorship')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Mentorship</span>
@endsection

@include('admin.alumni._styles')

@php
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($name) => 'hsl('.(crc32((string) $name) % 360).' 62% 42%)';
    $tabLabel = ['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Not approved', 'suspended' => 'Suspended'];
    $fieldMax = max($fieldCounts->max() ?? 0, 1);
    $usedPct  = $stats['capacity'] > 0 ? (int) round(($stats['capacity'] - $stats['places']) / $stats['capacity'] * 100) : 0;
    $reqPill  = ['pending' => 'p-never', 'accepted' => 'p-active', 'declined' => 'p-none', 'cancelled' => 'p-none', 'closed' => 'p-idle'];
    $link     = fn (array $over) => route('admin.alumni.mentorship.index', array_filter(array_merge(['status' => $status, 'q' => $q, 'field' => $field, 'req' => $req], $over), fn ($v) => $v !== '' && $v !== null));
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
.ax-mbar .ax-in{flex:1 1 220px}
.ax-mbar .ax-in input{padding-right:12px}
.ax-mentor{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:14px;padding:16px 18px}
.ax-mentor+.ax-mentor{border-top:1px solid var(--ax-border-soft)}
@media (max-width:760px){.ax-mentor{grid-template-columns:auto minmax(0,1fr)}.ax-mentor-acts{grid-column:1/-1}}
.ax-mentor .ax-av{width:48px;height:48px;border-radius:14px;font-size:15px}
.ax-mentor-h{font-size:14.5px;font-weight:700;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ax-mentor-h a:hover{color:var(--ax-accent)}
.ax-mentor-job{font-size:12.5px;color:var(--ax-muted);margin-top:2px}
.ax-mentor-hl{font-size:13.5px;color:var(--ax-sub);margin-top:8px;font-weight:500}
.ax-mentor-about{font-size:12.5px;color:var(--ax-sub);margin-top:6px;white-space:pre-line;line-height:1.5}
.ax-mentor-about.clip{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.ax-more{font-size:12px;font-weight:600;color:var(--ax-accent);background:none;border:0;padding:0;cursor:pointer;margin-top:3px;font-family:inherit}
.ax-mentor-tags{display:flex;flex-wrap:wrap;gap:5px;margin-top:10px}
.ax-mentor-tags a{font-size:11px;font-weight:600;padding:2px 8px;border-radius:6px;background:var(--ax-surface-3);color:var(--ax-sub)}
.ax-mentor-tags a:hover{background:var(--ax-accent-soft);color:var(--ax-accent)}
.ax-mentor-meta{display:flex;flex-wrap:wrap;gap:6px 14px;margin-top:10px;font-size:11.5px;color:var(--ax-muted);align-items:center}
.ax-mentor-meta svg{display:inline;width:13px;height:13px;vertical-align:-2px;margin-right:3px;color:var(--ax-faint)}
.ax-cap{display:inline-flex;align-items:center;gap:8px}
.ax-cap-b{width:70px;height:6px;border-radius:99px;background:var(--ax-surface-3);overflow:hidden}
.ax-cap-b span{display:block;height:100%;background:var(--ax-accent);border-radius:99px}
.ax-cap-b.full span{background:var(--ax-amber)}
.ax-mentor-acts{display:flex;flex-direction:column;align-items:flex-end;gap:8px;min-width:150px}
.ax-mentor-acts .row{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end}
.ax-btn-ok{background:var(--ax-green);border-color:transparent;color:#fff}
.ax-btn-ok:hover{color:#fff;filter:brightness(1.06)}
.ax-btn-red{color:var(--ax-red)}
.ax-btn-red:hover{border-color:color-mix(in srgb,var(--ax-red) 40%,var(--ax-border));color:var(--ax-red)}
.ax-rej{display:flex;flex-direction:column;gap:6px;width:240px;max-width:100%}
.ax-fi{width:100%;height:36px;border-radius:9px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:0 10px;font-size:12.5px;outline:none;font-family:inherit}
.ax-fi:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-review{font-size:11.5px;color:var(--ax-faint);margin-top:8px}
.ax-review q{font-style:italic;color:var(--ax-muted)}
.ax-req{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.3fr) auto;gap:14px;align-items:flex-start;padding:13px 18px}
.ax-req+.ax-req{border-top:1px solid var(--ax-border-soft)}
@media (max-width:760px){.ax-req{grid-template-columns:minmax(0,1fr)}}
.ax-req-who{display:flex;align-items:center;gap:10px;min-width:0}
.ax-req-who .ax-av{width:34px;height:34px;border-radius:10px;font-size:12px}
.ax-req-arrow{font-size:11.5px;color:var(--ax-muted);margin-top:2px}
.ax-req-topic{font-size:13px;font-weight:600}
.ax-req-msg{font-size:12px;color:var(--ax-muted);margin-top:2px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.ax-req-r{display:flex;flex-direction:column;align-items:flex-end;gap:6px;white-space:nowrap}
.ax-req-r button{font-size:11.5px;font-weight:600;color:var(--ax-red);background:none;border:0;cursor:pointer;padding:2px 4px;font-family:inherit}
.ax-seg2{display:inline-flex;gap:2px;padding:3px;border-radius:10px;background:var(--ax-surface-3)}
.ax-seg2 a{padding:5px 11px;border-radius:8px;font-size:12px;font-weight:600;color:var(--ax-muted)}
.ax-seg2 a b{margin-left:4px;color:var(--ax-faint)}
.ax-seg2 a.on{background:var(--ax-surface);color:var(--ax-text);box-shadow:var(--ax-shadow)}
.ax-seg2 a.warn b{color:var(--ax-amber)}
.ax-bars div+div{margin-top:10px}
.ax-bars .h{display:flex;justify-content:space-between;font-size:12.5px;gap:10px}
.ax-bars .h a:hover{color:var(--ax-accent)}
.ax-bars .h span:last-child{color:var(--ax-muted);font-variant-numeric:tabular-nums}
.ax-bars .b{height:6px;border-radius:99px;background:var(--ax-surface-3);margin-top:5px;overflow:hidden}
.ax-bars .b span{display:block;height:100%;background:var(--ax-accent);border-radius:99px}
.ax-row{display:flex;align-items:center;gap:10px;padding:9px 0}
.ax-row+.ax-row{border-top:1px solid var(--ax-border-soft)}
.ax-row .ax-av{width:32px;height:32px;border-radius:9px;font-size:11.5px}
.ax-rankn{width:20px;font-size:12px;font-weight:800;color:var(--ax-faint);text-align:center}
.ax-how{display:flex;flex-direction:column;gap:10px;font-size:12.5px;color:var(--ax-sub)}
.ax-how div{display:flex;gap:10px;align-items:flex-start}
.ax-how i{flex-shrink:0;width:22px;height:22px;border-radius:50%;background:var(--ax-accent-soft);color:var(--ax-accent);font-style:normal;font-size:11px;font-weight:800;display:flex;align-items:center;justify-content:center}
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
        <h1 class="ax-title">Mentorship</h1>
        <div class="ax-head-sub">
            @if($stats['approved'])
                <b>{{ number_format($stats['approved']) }}</b> approved {{ Str::plural('mentor', $stats['approved']) }} · <b>{{ number_format($stats['helped']) }}</b> {{ Str::plural('student', $stats['helped']) }} mentored so far
            @else
                Alumni who offer to mentor students. Students only see mentors you approve.
            @endif
        </div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.alumni.opportunities.index') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            Opportunities
        </a>
        @if($stats['pending'])
        <a href="{{ route('admin.alumni.mentorship.index', ['status' => 'pending']) }}" class="ax-tb ax-tb-primary">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Review {{ $stats['pending'] }} {{ Str::plural('mentor', $stats['pending']) }}
        </a>
        @endif
    </div>
</div>

@if($errors->any())<div class="ax-banner">{{ $errors->first() }}</div>@endif

{{-- ── KPIs ── --}}
<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Approved mentors</div>
        <div class="ax-kpi-v">{{ number_format($stats['approved']) }}</div>
        <div class="ax-kpi-f">{{ number_format($stats['accepting']) }} taking new students</div>
    </div>
    <a href="{{ route('admin.alumni.mentorship.index', ['status' => 'pending']) }}" class="ax-kpi">
        <div class="ax-kpi-l">Waiting for approval</div>
        <div class="ax-kpi-v" @if($stats['pending']) style="color:var(--ax-amber)" @endif>{{ number_format($stats['pending']) }}</div>
        <div class="ax-kpi-f">{{ $stats['pending'] ? 'Students can\'t see them yet' : 'Nothing to review' }}</div>
    </a>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Active mentoring</div>
        <div class="ax-kpi-v">{{ number_format($stats['active']) }}</div>
        <div class="ax-kpi-f">{{ number_format($stats['waiting']) }} {{ Str::plural('request', $stats['waiting']) }} waiting for a mentor</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Open places</div>
        <div class="ax-kpi-v">{{ number_format($stats['places']) }}</div>
        <div class="ax-meter"><span style="width: {{ $usedPct }}%"></span></div>
        <div class="ax-kpi-f">{{ $usedPct }}% of {{ number_format($stats['capacity']) }} places in use</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Requests accepted</div>
        <div class="ax-kpi-v">{{ $stats['accept_pct'] === null ? '—' : $stats['accept_pct'].'%' }}</div>
        <div class="ax-kpi-f">Of requests mentors answered</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
    {{-- ═════ Main ═════ --}}
    <div class="ax-pane">
        {{-- Mentors --}}
        <div class="ax-card" id="mentors">
            <div class="ax-card-h" style="padding-bottom:10px">
                <div><div class="ax-card-t">Mentors</div><div class="ax-card-s">Approve alumni before students can see and contact them</div></div>
            </div>
            <nav class="ax-tabs" aria-label="Mentor status">
                @foreach(\App\Models\AlumniMentor::STATUSES as $key => $label)
                <a href="{{ route('admin.alumni.mentorship.index', array_filter(['status' => $key, 'req' => $req !== 'open' ? $req : null])) }}#mentors" class="{{ $status === $key ? 'on' : '' }} {{ $key === 'pending' && ($counts[$key] ?? 0) ? 'warn' : '' }}">
                    {{ $tabLabel[$key] ?? $label }} <b>{{ number_format($counts[$key] ?? 0) }}</b>
                </a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('admin.alumni.mentorship.index') }}#mentors" class="ax-mbar">
                <input type="hidden" name="status" value="{{ $status }}">
                @if($req !== 'open')<input type="hidden" name="req" value="{{ $req }}">@endif
                <label class="ax-in">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Search by name, headline or employer…" aria-label="Search mentors">
                </label>
                <select name="field" class="ax-sel {{ $field ? 'on' : '' }}" onchange="this.form.submit()" aria-label="Field">
                    <option value="">All fields</option>
                    @foreach($fields as $f)<option value="{{ $f }}" @selected($field === $f)>{{ $f }}</option>@endforeach
                </select>
                <button class="ax-tb">Search</button>
            </form>

            @forelse($mentors as $m)
            @php
                $a = $m->alumni;
                $full = $m->active_count >= $m->max_mentees;
                $shares = collect(['phone' => $m->share_phone, 'email' => $m->share_email])->filter()->keys()->implode(' and ');
            @endphp
            <div class="ax-mentor" x-data="{ reject: {{ $errors->has('note') && old('mentor_id') == $m->id ? 'true' : 'false' }}, more: false }">
                <div class="ax-av" style="--h: {{ $hue($a?->full_name) }}">
                    @if($a?->profile_photo)<img src="{{ route('admin.alumni.directory.photo', $a) }}" alt="" loading="lazy">@else{{ $initials($a?->full_name ?? '?') }}@endif
                </div>
                <div style="min-width:0">
                    <div class="ax-mentor-h">
                        @if($a)<a href="{{ route('admin.alumni.directory.show', $a) }}">{{ $a->full_name }}</a>@else Removed alumni @endif
                        @if($a)<a href="{{ route('admin.alumni.year-groups.show', $a->graduation_year) }}" class="ax-year">{{ $a->graduation_year }}</a>@endif
                        @if($m->status === 'approved')
                            <span class="ax-pill {{ ! $m->is_accepting ? 'p-none' : ($full ? 'p-never' : 'p-active') }}"><i></i>{{ ! $m->is_accepting ? 'Not taking students' : ($full ? 'Full' : 'Taking students') }}</span>
                        @endif
                    </div>
                    @if($a?->job_title || $a?->employer)<div class="ax-mentor-job">{{ collect([$a->job_title, $a->employer])->filter()->implode(' at ') }}</div>@endif
                    <div class="ax-mentor-hl">{{ $m->headline }}</div>
                    @if($m->about)
                        <div class="ax-mentor-about" :class="!more && 'clip'">{{ $m->about }}</div>
                        @if(mb_strlen($m->about) > 160)<button type="button" class="ax-more" @click="more = !more" x-text="more ? 'Show less' : 'Read more'">Read more</button>@endif
                    @endif
                    @if($m->fields)
                    <div class="ax-mentor-tags">
                        @foreach($m->fields as $f)<a href="{{ $link(['field' => $f]) }}#mentors">{{ $f }}</a>@endforeach
                    </div>
                    @endif
                    <div class="ax-mentor-meta">
                        <span class="ax-cap" title="{{ $m->active_count }} of {{ $m->max_mentees }} places used">
                            <span class="ax-cap-b {{ $full ? 'full' : '' }}"><span style="width: {{ $m->max_mentees ? min(100, round($m->active_count / $m->max_mentees * 100)) : 0 }}%"></span></span>
                            {{ $m->active_count }} / {{ $m->max_mentees }} {{ Str::plural('student', $m->max_mentees) }}
                        </span>
                        <span><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>Shares {{ $shares ?: 'no contact details' }} with accepted students</span>
                        <span>Signed up {{ $m->created_at?->diffForHumans() }}</span>
                    </div>
                    @if($m->reviewer || $m->review_note)
                    <div class="ax-review">
                        @if($m->reviewer){{ $m->statusLabel() }} by {{ $m->reviewer->name }} {{ $m->reviewed_at?->diffForHumans() }}@endif
                        @if($m->review_note) · <q>{{ $m->review_note }}</q>@endif
                    </div>
                    @endif
                </div>
                <div class="ax-mentor-acts">
                    <div class="row">
                        @if($m->status !== 'approved')
                        <form method="POST" action="{{ route('admin.alumni.mentorship.review', $m) }}">@csrf
                            <input type="hidden" name="status" value="approved">
                            <button class="ax-tb ax-tb-sm ax-btn-ok">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                {{ $m->status === 'pending' ? 'Approve' : 'Approve now' }}
                            </button>
                        </form>
                        @endif
                        @if($m->status === 'pending')
                        <button type="button" @click="reject = !reject" class="ax-tb ax-tb-sm" :class="reject && 'on'">Reject…</button>
                        @endif
                        @if($m->status === 'approved')
                        <form method="POST" action="{{ route('admin.alumni.mentorship.review', $m) }}" onsubmit="return confirm('Suspend this mentor? Their open mentoring will be ended.')">@csrf
                            <input type="hidden" name="status" value="suspended">
                            <button class="ax-tb ax-tb-sm ax-btn-red">Suspend</button>
                        </form>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('admin.alumni.mentorship.review', $m) }}" x-show="reject" x-cloak class="ax-rej">@csrf
                        <input type="hidden" name="status" value="rejected">
                        <input type="hidden" name="mentor_id" value="{{ $m->id }}">
                        <input type="text" name="note" required maxlength="255" class="ax-fi" placeholder="Reason, shown to the alumnus">
                        <button class="ax-tb ax-tb-sm ax-btn-red" style="justify-content:center">Send rejection</button>
                    </form>
                </div>
            </div>
            @empty
            <div class="ax-none">
                @if($q !== '' || $field !== '')
                    No {{ strtolower($tabLabel[$status] ?? $status) }} mentors match. <a href="{{ route('admin.alumni.mentorship.index', ['status' => $status]) }}#mentors" style="color:var(--ax-accent);font-weight:600">Clear filters</a>
                @elseif($status === 'pending')
                    Nothing waiting for review. New mentor sign-ups from the alumni portal will appear here.
                @else
                    No mentors here.
                @endif
            </div>
            @endforelse
            @if($mentors->hasPages())<div class="ax-pager"><span>Page {{ $mentors->currentPage() }} of {{ $mentors->lastPage() }}</span>{{ $mentors->fragment('mentors')->links() }}</div>@endif
        </div>

        {{-- Requests --}}
        <div class="ax-card" id="requests">
            <div class="ax-card-h" style="padding-bottom:12px;align-items:center;flex-wrap:wrap">
                <div><div class="ax-card-t">Mentoring requests</div><div class="ax-card-s">Students asking alumni for help (latest 30)</div></div>
                <div class="ax-seg2">
                    <a href="{{ $link(['req' => 'open']) }}#requests" class="{{ $req === 'open' ? 'on' : '' }}">Open<b>{{ ($reqCounts['pending'] ?? 0) + ($reqCounts['accepted'] ?? 0) }}</b></a>
                    @if($stats['stale'])<a href="{{ $link(['req' => 'stale']) }}#requests" class="warn {{ $req === 'stale' ? 'on' : '' }}">No reply {{ $staleDays }}d+<b>{{ $stats['stale'] }}</b></a>@endif
                    <a href="{{ $link(['req' => 'all']) }}#requests" class="{{ $req === 'all' ? 'on' : '' }}">All<b>{{ $reqCounts->sum() }}</b></a>
                </div>
            </div>
            <div style="border-top:1px solid var(--ax-border)">
                @forelse($requests as $r)
                @php $stale = $r->status === 'pending' && $r->created_at->lt(now()->subDays($staleDays)); @endphp
                <div class="ax-req">
                    <div style="min-width:0">
                        <div class="ax-req-who">
                            <div class="ax-av" style="--h: {{ $hue($r->student?->full_name) }}">{{ $initials($r->student?->full_name ?? '?') }}</div>
                            <div style="min-width:0">
                                <div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $r->student?->full_name ?? 'Removed student' }}</div>
                                <div class="ax-meta">{{ $r->student?->class?->name ?? 'Student' }}</div>
                            </div>
                        </div>
                        <div class="ax-req-arrow">→ {{ $r->mentor?->alumni?->full_name ?? 'Removed mentor' }}@if($r->mentor?->alumni) · {{ $r->mentor->alumni->graduation_year }}@endif</div>
                    </div>
                    <div style="min-width:0">
                        <div class="ax-req-topic">{{ $r->topic }}</div>
                        @if($r->message)<div class="ax-req-msg" title="{{ $r->message }}">{{ $r->message }}</div>@endif
                    </div>
                    <div class="ax-req-r">
                        <span class="ax-pill {{ $stale ? 'p-red' : ($reqPill[$r->status] ?? 'p-none') }}"><i></i>{{ $stale ? 'No reply in '.(int) $r->created_at->diffInDays().' days' : $r->statusLabel() }}</span>
                        <span class="ax-meta">{{ $r->created_at->format('j M Y') }}</span>
                        @if(in_array($r->status, \App\Models\MentorshipRequest::OPEN_STATUSES, true))
                        <form method="POST" action="{{ route('admin.alumni.mentorship.requests.close', $r) }}" onsubmit="return confirm('End this mentoring?')">@csrf
                            <button>End</button>
                        </form>
                        @endif
                    </div>
                </div>
                @empty
                <div class="ax-none">{{ $req === 'open' ? 'No open requests right now.' : 'No requests yet.' }}</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ═════ Side ═════ --}}
    <div class="ax-pane">
        @if($stats['pending'] || $stats['stale'] || $stats['full'])
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Needs attention</div><div class="ax-card-s">Keep mentoring moving</div></div></div>
            <div class="ax-card-b">
                @if($stats['pending'])
                <a href="{{ route('admin.alumni.mentorship.index', ['status' => 'pending']) }}#mentors" class="ax-att amber">
                    <div class="ax-att-n">{{ $stats['pending'] }}</div>
                    <div><div class="ax-att-t">{{ Str::plural('Mentor', $stats['pending']) }} to review</div><div class="ax-meta">Students can't see them until approved</div></div>
                </a>
                @endif
                @if($stats['stale'])
                <a href="{{ $link(['req' => 'stale']) }}#requests" class="ax-att red">
                    <div class="ax-att-n">{{ $stats['stale'] }}</div>
                    <div><div class="ax-att-t">No reply for {{ $staleDays }}+ days</div><div class="ax-meta">Nudge the mentor or end the request</div></div>
                </a>
                @endif
                @if($stats['full'])
                <a href="{{ route('admin.alumni.mentorship.index', ['status' => 'approved']) }}#mentors" class="ax-att blue">
                    <div class="ax-att-n">{{ $stats['full'] }}</div>
                    <div><div class="ax-att-t">{{ Str::plural('Mentor', $stats['full']) }} at capacity</div><div class="ax-meta">They can't take more students</div></div>
                </a>
                @endif
            </div>
        </div>
        @endif

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Fields covered</div><div class="ax-card-s">What approved mentors can help with</div></div></div>
            <div class="ax-card-b ax-bars">
                @forelse($fieldCounts->take(8) as $f => $n)
                <div>
                    <div class="h"><a href="{{ route('admin.alumni.mentorship.index', ['status' => 'approved', 'field' => $f]) }}#mentors">{{ $f }}</a><span>{{ $n }} {{ Str::plural('mentor', $n) }}</span></div>
                    <div class="b"><span style="width: {{ round($n / $fieldMax * 100, 2) }}%"></span></div>
                </div>
                @empty
                <p class="ax-empty">No approved mentors yet.</p>
                @endforelse
                @php $gaps = collect($fields)->reject(fn ($f) => $fieldCounts->has($f))->reject(fn ($f) => in_array($f, ['Student', 'Other'], true)); @endphp
                @if($fieldCounts->isNotEmpty() && $gaps->isNotEmpty())
                <p style="font-size:11.5px;color:var(--ax-muted);margin-top:14px;padding-top:12px;border-top:1px dashed var(--ax-border)">
                    <b style="color:var(--ax-amber)">No mentors yet in:</b> {{ $gaps->take(6)->implode(', ') }}{{ $gaps->count() > 6 ? ' and '.($gaps->count() - 6).' more' : '' }}.
                </p>
                @endif
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Most active mentors</div><div class="ax-card-s">By students mentored</div></div></div>
            <div class="ax-card-b" style="padding-top:6px">
                @forelse($topMentors as $i => $m)
                <div class="ax-row">
                    <span class="ax-rankn">{{ $i + 1 }}</span>
                    <div class="ax-av" style="--h: {{ $hue($m->alumni?->full_name) }}">{{ $initials($m->alumni?->full_name ?? '?') }}</div>
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $m->alumni?->full_name }}</div>
                        <div class="ax-meta">{{ Str::limit($m->headline, 40) }}</div>
                    </div>
                    <div style="text-align:right;font-size:12px;color:var(--ax-muted)"><b style="font-size:14px;color:var(--ax-text)">{{ $m->helped_count }}</b><br>{{ Str::plural('student', $m->helped_count) }}</div>
                </div>
                @empty
                <p class="ax-empty">No students mentored yet.</p>
                @endforelse
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">How it works</div><div class="ax-card-s">Privacy is built in</div></div></div>
            <div class="ax-card-b ax-how">
                <div><i>1</i><span>Alumni offer to mentor from the alumni portal.</span></div>
                <div><i>2</i><span>You approve them here. Only then can students see them.</span></div>
                <div><i>3</i><span>Students send a request. Mentors see only the student's first name and class, never their contact details.</span></div>
                <div><i>4</i><span>Once a mentor accepts, the student sees whatever contact details that mentor chose to share.</span></div>
            </div>
        </div>
    </div>
</div>

</div>
@endsection
