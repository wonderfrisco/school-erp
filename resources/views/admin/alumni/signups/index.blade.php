@extends('layouts.app')
@section('page_title','Pending Alumni Sign-ups')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Pending Sign-ups</span>
@endsection

@include('admin.alumni._styles')

@php
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($name) => 'hsl('.(crc32((string) $name) % 360).' 62% 42%)';
    $flagged  = collect($checks)->filter(fn ($list) => collect($list)->contains(fn ($c) => $c[0] === 'warn'))->count();
    $toneIcon = [
        'good' => 'M5 13l4 4L19 7',
        'warn' => 'M12 7v6m0 4h.01',
        'info' => 'M12 11v6m0-10h.01',
    ];
@endphp

@push('styles')
<style>
.ax-pane{display:flex;flex-direction:column;gap:16px;min-width:0}
.su{padding:18px}
.su+.su{border-top:1px solid var(--ax-border)}
.su-top{display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap}
.su-top .ax-av{width:44px;height:44px;border-radius:12px;font-size:15px}
.su-name{font-size:15.5px;font-weight:800;letter-spacing:-.01em}
.su-sub{font-size:12.5px;color:var(--ax-muted);margin-top:2px;display:flex;flex-wrap:wrap;gap:4px 10px;align-items:center}
.su-act{margin-left:auto;display:flex;gap:8px;align-items:center}
.su-act form{margin:0}
.su-rej{height:34px;padding:0 12px;border-radius:9px;border:1px solid var(--ax-border);background:var(--ax-surface);color:var(--ax-red);font-size:12.5px;font-weight:600;cursor:pointer;font-family:inherit}
.su-rej:hover{background:var(--ax-red-soft);border-color:color-mix(in srgb,var(--ax-red) 30%,transparent)}
.su-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-top:14px}
@media (max-width:860px){.su-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
.su-grid div{padding:10px 12px;border-radius:10px;background:var(--ax-surface-2);border:1px solid var(--ax-border-soft);min-width:0}
.su-grid small{display:block;font-size:11px;font-weight:600;color:var(--ax-muted);text-transform:uppercase;letter-spacing:.04em}
.su-grid b{display:block;font-size:13.5px;font-weight:700;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.su-grid em{display:block;font-style:normal;font-size:10.5px;font-weight:700;color:var(--ax-green);margin-top:1px}
.su-checks{margin-top:12px;display:flex;flex-direction:column;gap:6px}
.su-ck{display:flex;gap:9px;align-items:flex-start;font-size:12.5px;line-height:1.5}
.su-ck i{flex-shrink:0;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin-top:1px}
.su-ck i svg{width:11px;height:11px}
.su-ck.good i{background:var(--ax-green-soft);color:var(--ax-green)}
.su-ck.warn i{background:var(--ax-amber-soft);color:var(--ax-amber)}
.su-ck.info i{background:var(--ax-surface-3);color:var(--ax-muted)}
.su-ck.warn span{color:var(--ax-text)}
.su-ck.info span{color:var(--ax-sub)}
.su-vouch{margin-top:12px;padding:10px 12px;border-radius:10px;background:var(--ax-blue-soft);font-size:12.5px;color:var(--ax-sub);line-height:1.55}
.su-vouch b{color:var(--ax-text)}
.su-verdict{display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px}
.su-verdict.good{background:var(--ax-green-soft);color:var(--ax-green)}
.su-verdict.warn{background:var(--ax-amber-soft);color:var(--ax-amber)}
.su-verdict.info{background:var(--ax-surface-3);color:var(--ax-muted)}
.su-how{display:flex;flex-direction:column;gap:11px;font-size:12.5px;color:var(--ax-sub)}
.su-how div{display:flex;gap:10px;align-items:flex-start;line-height:1.5}
.su-how i{flex-shrink:0;width:22px;height:22px;border-radius:50%;background:var(--ax-accent-soft);color:var(--ax-accent);font-style:normal;font-size:11px;font-weight:800;display:flex;align-items:center;justify-content:center}
.su-empty{padding:56px 24px;text-align:center}
.su-empty .ic{width:56px;height:56px;border-radius:16px;margin:0 auto 12px;background:var(--ax-green-soft);color:var(--ax-green);display:flex;align-items:center;justify-content:center}
.su-empty .ic svg{width:28px;height:28px}
.su-empty b{display:block;font-size:15px}
.su-empty span{display:block;font-size:12.5px;color:var(--ax-muted);margin-top:4px}
</style>
@endpush

@section('content')
<div class="ax">

{{-- ── Header ── --}}
<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.overview') }}">Alumni</a></div>
        <h1 class="ax-title">Pending sign-ups</h1>
        <div class="ax-head-sub">
            @if($stats['waiting'])
                <b>{{ number_format($stats['waiting']) }}</b> {{ Str::plural('person', $stats['waiting']) }} waiting for a decision. Their phone numbers are already confirmed by SMS code.
            @else
                People who sign up on the alumni portal but don't match the school's records wait here for a decision.
            @endif
        </div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.alumni.settings') }}#portal" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
            Sign-up link
        </a>
    </div>
</div>

{{-- ── KPIs ── --}}
<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Waiting</div>
        <div class="ax-kpi-v" @if($stats['waiting']) style="color:var(--ax-amber)" @endif>{{ number_format($stats['waiting']) }}</div>
        <div class="ax-kpi-f">{{ $stats['waiting'] ? 'Need a decision' : 'All caught up' }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Oldest waiting</div>
        <div class="ax-kpi-v" @if(($stats['oldest'] ?? 0) > 7) style="color:var(--ax-red)" @endif>{{ $stats['oldest'] === null ? '—' : $stats['oldest'].' '.Str::plural('day', $stats['oldest']) }}</div>
        <div class="ax-kpi-f">{{ ($stats['oldest'] ?? 0) > 7 ? 'Over a week — they may give up' : 'Since they signed up' }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Would update a record</div>
        <div class="ax-kpi-v">{{ number_format($stats['updates']) }}</div>
        <div class="ax-kpi-f">Index number already on record</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Flagged for a look</div>
        <div class="ax-kpi-v" @if($flagged) style="color:var(--ax-amber)" @endif>{{ number_format($flagged) }}</div>
        <div class="ax-kpi-f">{{ $signups->hasPages() ? 'On this page' : 'Something doesn\'t match' }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Joined by sign-up</div>
        <div class="ax-kpi-v">{{ number_format($stats['joined']) }}</div>
        <div class="ax-kpi-f">Approved or matched, last 30 days</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
    <div class="ax-pane">
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">To review</div><div class="ax-card-s">Oldest first · the checks below come from the school's records</div></div></div>

            @forelse($signups as $s)
                @php
                    $d      = $s->signup_details ?? [];
                    $name   = $d['full_name'] ?? $s->full_name;
                    $year   = (string) ($d['graduation_year'] ?? $s->graduation_year);
                    $list   = $checks[$s->id] ?? [];
                    $tones  = collect($list)->pluck(0);
                    $verdict = $tones->contains('warn') ? ['warn', 'Check before approving'] : ($tones->contains('good') ? ['good', 'Matches school records'] : ['info', 'Nothing to compare with']);
                    $lead   = $leaders->get($year, collect());
                    $match  = isset($d['existing_alumni_id']) ? $existing->get($d['existing_alumni_id']) : null;
                @endphp
                <div class="su" id="signup-{{ $s->id }}">
                    <div class="su-top">
                        <div class="ax-av" style="--h: {{ $hue($name) }}">{{ $initials($name) }}</div>
                        <div style="min-width:0;flex:1">
                            <div class="su-name">{{ $name }}</div>
                            <div class="su-sub">
                                <span class="su-verdict {{ $verdict[0] }}">{{ $verdict[1] }}</span>
                                <span>Signed up {{ $s->created_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                        <div class="su-act">
                            <form method="POST" action="{{ route('admin.alumni.signups.reject', $s) }}" onsubmit="return confirm('Reject {{ addslashes($name) }}\'s sign-up? It will be deleted.')">
                                @csrf
                                <button type="submit" class="su-rej">Reject</button>
                            </form>
                            <form method="POST" action="{{ route('admin.alumni.signups.approve', $s) }}" @if($match) onsubmit="return confirm('Approving updates {{ addslashes($match->full_name) }}\'s existing record with these details. Continue?')" @endif>
                                @csrf
                                <button type="submit" class="ax-tb ax-tb-primary ax-tb-sm">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    {{ $match ? 'Approve & update' : 'Approve' }}
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="su-grid">
                        <div><small>Class of</small><b><a href="{{ route('admin.alumni.year-groups.show', $year) }}" style="color:inherit">{{ $year }}</a></b></div>
                        <div><small>Index number</small><b class="ax-mono">{{ $s->index_number }}</b></div>
                        <div><small>Date of birth</small><b>{{ isset($d['date_of_birth']) ? school_date($d['date_of_birth']) : '—' }}</b></div>
                        <div><small>Phone</small><b>{{ $d['phone_number'] ?? '—' }}</b>@if(! empty($d['phone_number']))<em>✓ confirmed by SMS</em>@endif</div>
                    </div>
                    @if(! empty($d['email']))<div class="ax-meta" style="margin-top:8px">Email: {{ $d['email'] }}</div>@endif

                    <div class="su-checks">
                        @foreach($list as [$tone, $text])
                        <div class="su-ck {{ $tone }}">
                            <i><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $toneIcon[$tone] }}"/></svg></i>
                            <span>{{ $text }}</span>
                        </div>
                        @endforeach
                    </div>

                    <div class="su-vouch">
                        @if($lead->isNotEmpty())
                            Not sure? Ask the class of {{ $year }}
                            {{ Str::plural('leader', $lead->count()) }} to vouch:
                            @foreach($lead as $l)<b>{{ $l->alumni?->full_name }}</b>@if($l->alumni?->phone_number) ({{ $l->alumni->phone_number }})@endif{{ $loop->last ? '.' : ', ' }}@endforeach
                        @else
                            The class of {{ $year }} has {{ number_format($classSize[$year] ?? 0) }} {{ Str::plural('person', $classSize[$year] ?? 0) }} on record and no year-group leader to vouch.
                            <a href="{{ route('admin.alumni.year-groups.show', $year) }}" style="color:var(--ax-blue);font-weight:700;white-space:nowrap">Open the year group →</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="su-empty">
                    <div class="ic"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
                    <b>No pending sign-ups</b>
                    <span>Sign-ups that match the school's records are approved automatically.</span>
                </div>
            @endforelse
            @if($signups->hasPages())<div class="ax-pager"><span>Page {{ $signups->currentPage() }} of {{ $signups->lastPage() }}</span>{{ $signups->links() }}</div>@endif
        </div>
    </div>

    {{-- ═════ Side ═════ --}}
    <div class="ax-pane">
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">How sign-ups work</div></div></div>
            <div class="ax-card-b su-how" style="padding-top:2px">
                <div><i>1</i><span>Someone signs up on the portal with their index number, date of birth, class and phone, and confirms the phone with an SMS code.</span></div>
                <div><i>2</i><span>If the index number and date of birth match a former student, they're let in straight away and never appear here.</span></div>
                <div><i>3</i><span>Otherwise they wait here. <b>Approve</b> lets them in and texts them a link to sign in. <b>Reject</b> deletes the sign-up; existing records are never touched.</span></div>
            </div>
        </div>
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">What the checks mean</div></div></div>
            <div class="ax-card-b su-checks" style="padding-top:2px;margin-top:0">
                <div class="su-ck good"><i><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $toneIcon['good'] }}"/></svg></i><span>Agrees with the school's records.</span></div>
                <div class="su-ck warn"><i><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $toneIcon['warn'] }}"/></svg></i><span>Doesn't agree, or may be a duplicate. Worth a call before approving.</span></div>
                <div class="su-ck info"><i><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $toneIcon['info'] }}"/></svg></i><span>Useful to know; not a problem on its own.</span></div>
            </div>
        </div>
    </div>
</div>

</div>
@endsection
