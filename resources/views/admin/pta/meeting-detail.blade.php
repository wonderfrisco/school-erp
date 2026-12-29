@extends('layouts.app')
@section('page_title', $meeting->title)
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><a href="{{ route('admin.pta.meetings') }}" class="hover:underline" style="color:var(--primary)">Meetings</a><span class="mx-2">/</span><span>{{ Str::limit($meeting->title, 30) }}</span>@endsection

@include('admin.pta._styles')

@php
    $types      = \App\Models\PtaMeeting::TYPES;
    $statusPill = ['scheduled' => 'p-idle', 'ongoing' => 'p-never', 'completed' => 'p-active', 'cancelled' => 'p-none'];
    $resPill    = ['passed' => 'p-active', 'rejected' => 'p-red', 'tabled' => 'p-never', 'pending' => 'p-none'];
    $workPill   = ['pending' => 'p-none', 'in_progress' => 'p-idle', 'completed' => 'p-active', 'overdue' => 'p-red'];
    $d          = (int) today()->diffInDays($meeting->meeting_date, false);
    $isPast     = $meeting->status === 'completed' || $d < 0;
    $rate       = $stats['total'] ? (int) round($stats['attended'] / $stats['total'] * 100) : 0;
    $quorumPct  = $stats['quorum_needed'] ? min(100, (int) round($stats['attended'] / $stats['quorum_needed'] * 100)) : 0;
    $noReply    = max(0, $stats['total'] - $stats['rsvp_yes'] - $stats['rsvp_no'] - $stats['rsvp_maybe']);
    $tab        = $errors->any() ? 'resolutions' : (request()->hasAny(['att_page', 'att_q', 'att']) ? 'attendance' : ($meeting->status === 'completed' && ! $meeting->minutes ? 'minutes' : 'attendance'));
@endphp

@push('styles')
<style>
.pt-att{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px}
.pt-att label{display:flex;align-items:center;gap:10px;padding:9px 11px;border-radius:11px;border:1px solid var(--ax-border);background:var(--ax-surface);cursor:pointer;transition:all .12s;min-width:0}
.pt-att label:hover{border-color:color-mix(in srgb,var(--ax-green) 50%,var(--ax-border))}
.pt-att label:has(input:checked){border-color:color-mix(in srgb,var(--ax-green) 55%,transparent);background:var(--ax-green-soft)}
.pt-att input[type=checkbox]{width:17px;height:17px;accent-color:var(--ax-green);flex-shrink:0}
.pt-att .n{display:block;font-size:12.8px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pt-att .s{display:block;font-size:11px;color:var(--ax-faint);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pt-res{border:1px solid var(--ax-border);border-radius:14px;padding:14px 16px;background:var(--ax-surface)}
.pt-res+.pt-res{margin-top:10px}
.pt-res p{font-size:13.5px;line-height:1.5;color:var(--ax-text)}
.pt-vote{display:flex;flex-wrap:wrap;align-items:center;gap:12px;font-size:11.8px;color:var(--ax-muted);margin-top:7px}
.pt-vote i{display:inline-block;width:8px;height:8px;border-radius:2px;margin-right:5px}
.pt-side .pt-split{height:10px}
.pt-leg{display:grid;grid-template-columns:1fr 1fr;gap:8px 14px;margin-top:12px;font-size:12px;color:var(--ax-muted)}
.pt-leg b{color:var(--ax-text);font-variant-numeric:tabular-nums;margin-left:auto}
.pt-leg span{display:flex;align-items:center;gap:6px}
.pt-leg i{width:9px;height:9px;border-radius:3px;flex-shrink:0}
.pt-minutes{white-space:pre-wrap;font-size:13.5px;line-height:1.7;color:var(--ax-sub)}
</style>
@endpush

@section('content')
<div class="ax" x-data="{ tab: '{{ $tab }}', showResolution: {{ $errors->any() ? 'true' : 'false' }}, editMinutes: {{ $meeting->minutes ? 'false' : 'true' }},
    confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '', confirmBtnText: 'Confirm', confirmBtnClass: '', confirmIcon: 'action', confirmFormMethod: 'POST',
    showConfirm(a,t,m,btn,cls,icon,method) { this.confirmAction=a; this.confirmTitle=t; this.confirmMsg=m; this.confirmBtnText=btn||'Confirm'; this.confirmBtnClass=cls||''; this.confirmIcon=icon||'action'; this.confirmFormMethod=method||'POST'; this.confirmModal=true; } }"
    @keydown.escape.window="showResolution = false">

<div class="ax-head">
    <div style="display:flex;gap:14px;align-items:center">
        <div class="pt-cal {{ $isPast ? 'past' : '' }}" style="width:58px"><i>{{ $meeting->meeting_date->format('M') }}</i><b style="font-size:22px">{{ $meeting->meeting_date->format('j') }}</b></div>
        <div>
            <div class="ax-eyebrow">{{ $types[$meeting->type] ?? ucfirst($meeting->type) }} meeting</div>
            <h1 class="ax-title" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">{{ $meeting->title }}
                <span class="ax-pill {{ $statusPill[$meeting->status] ?? 'p-none' }}"><i></i>{{ ucfirst($meeting->status) }}</span></h1>
            <div class="ax-head-sub">{{ $meeting->meeting_date->format('l j F Y') }} · {{ $meeting->timeRange() }} · {{ $meeting->venue ?: 'Venue not set' }}
                @if(! $isPast) · <b>{{ $d === 0 ? 'today' : ($d === 1 ? 'tomorrow' : 'in '.$d.' days') }}</b>@endif</div>
        </div>
    </div>
    <div class="ax-tools">
        @if(in_array($meeting->status, ['scheduled', 'ongoing']))
        <button type="button" class="ax-tb" @click="showConfirm(@js(route('admin.pta.meetings.reminder', $meeting)), 'Send meeting reminder', @js('Text all <b>'.number_format($stats['active_members']).'</b> active members about this meeting. Messages go out in the background.'), 'Send SMS', '', 'info', 'POST')">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>Send reminder
        </button>
        @endif
        @if($meeting->status === 'completed' && $meeting->resolutions->isNotEmpty())
        <button type="button" class="ax-tb" @click="showConfirm(@js(route('admin.pta.meetings.notify-resolutions', $meeting)), 'Share the resolutions', 'Text every member the outcome of each resolution from this meeting.', 'Send SMS', '', 'info', 'POST')">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>Share resolutions
        </button>
        @endif
        <a href="{{ route('admin.pta.meetings.minutes-pdf', $meeting) }}" target="_blank" rel="noopener" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>Minutes PDF
        </a>
        <a href="{{ route('admin.pta.meetings.ical', $meeting) }}" class="ax-tb" title="Download a calendar file">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>.ics
        </a>
        <form method="POST" action="{{ route('admin.pta.meetings.sync-calendar', $meeting) }}">@csrf
            <button type="submit" class="ax-tb">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>Add to school calendar
            </button>
        </form>
    </div>
</div>

@include('admin.pta._nav')

@if($meeting->status === 'completed')
<div class="pt-banner {{ $meeting->quorum_met ? 'green' : 'amber' }}">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $meeting->quorum_met ? 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' : 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z' }}"/></svg>
    <span>@if($meeting->quorum_met)Quorum was met. {{ number_format($stats['attended']) }} members were present and {{ number_format($stats['quorum_needed']) }} were needed.@else Quorum was not met. {{ number_format($stats['attended']) }} members were present and {{ number_format($stats['quorum_needed']) }} were needed ({{ $meeting->quorum_percentage }}%). Decisions may need confirming at the next meeting.@endif</span>
</div>
@elseif(! $isPast && $stats['total'] && $stats['rsvp_yes'] < $stats['quorum_needed'])
<div class="pt-banner amber">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
    <span>Only <b>{{ number_format($stats['rsvp_yes']) }}</b> {{ $stats['rsvp_yes'] === 1 ? 'member has' : 'members have' }} said they will come. Quorum needs <b>{{ number_format($stats['quorum_needed']) }}</b>.</span>
    <button type="button" @click="showConfirm(@js(route('admin.pta.meetings.reminder', $meeting)), 'Send meeting reminder', @js('Text all <b>'.number_format($stats['active_members']).'</b> active members about this meeting.'), 'Send SMS', '', 'info', 'POST')">Send reminder →</button>
</div>
@endif

<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Present</div>
        <div class="ax-kpi-v">{{ number_format($stats['attended']) }}</div>
        <div class="ax-meter"><span style="width: {{ $rate }}%"></span></div>
        <div class="ax-kpi-f">{{ $rate }}% of {{ number_format($stats['total']) }} invited</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Quorum</div>
        <div class="ax-kpi-v">{{ number_format($stats['quorum_needed']) }}</div>
        <div class="ax-meter"><span style="width: {{ $quorumPct }}%;{{ $quorumPct >= 100 ? 'background:var(--ax-green)' : '' }}"></span></div>
        <div class="ax-kpi-f">{{ $meeting->quorum_percentage }}% of {{ number_format($stats['active_members']) }} active members</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Said they'd come</div>
        <div class="ax-kpi-v">{{ number_format($stats['rsvp_yes']) }}</div>
        <div class="ax-kpi-f">{{ number_format($stats['rsvp_maybe']) }} maybe · {{ number_format($stats['rsvp_no']) }} can't</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Resolutions</div>
        <div class="ax-kpi-v">{{ $meeting->resolutions->count() }}</div>
        <div class="ax-kpi-f">{{ $meeting->resolutions->where('result', 'passed')->count() }} passed</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
<section class="ax-card" style="overflow:hidden">
    <div class="ax-card-h" style="padding-bottom:12px">
        <div class="pt-tabs" role="tablist">
            <button type="button" :class="tab === 'attendance' && 'on'" @click="tab = 'attendance'">Attendance <b>{{ number_format($stats['attended']) }}</b></button>
            <button type="button" :class="tab === 'resolutions' && 'on'" @click="tab = 'resolutions'">Resolutions <b>{{ $meeting->resolutions->count() }}</b></button>
            <button type="button" :class="tab === 'minutes' && 'on'" @click="tab = 'minutes'">Minutes @if($meeting->minutes)<b>✓</b>@endif</button>
        </div>
    </div>

    {{-- Attendance: paged, only the members shown are saved --}}
    <div x-show="tab === 'attendance'" id="attendance">
        <form method="GET" action="{{ route('admin.pta.meetings.show', $meeting) }}#attendance" class="ax-bar">
            <label class="ax-in">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                <input type="search" name="att_q" value="{{ $attQ }}" placeholder="Search by name or phone" aria-label="Search attendance">
            </label>
            <select name="att" class="ax-sel {{ $attFilter !== 'all' ? 'on' : '' }}" onchange="this.form.submit()" aria-label="Show">
                @foreach(['all' => 'Everyone', 'present' => 'Present', 'absent' => 'Not marked present', 'rsvp' => 'Said they would come'] as $k => $v)
                <option value="{{ $k }}" @selected($attFilter === $k)>{{ $v }}</option>
                @endforeach
            </select>
            <button type="submit" class="ax-tb">Search</button>
            @if($attQ !== '' || $attFilter !== 'all')<a href="{{ route('admin.pta.meetings.show', $meeting) }}#attendance" class="ax-link" style="font-size:12.5px">Clear</a>@endif
        </form>

        @if($attendances->isEmpty())
        <div class="pt-none">{{ $stats['total'] ? 'No members match this search.' : 'Nobody is on this meeting\'s attendance list yet.' }}</div>
        @else
        <form method="POST" action="{{ route('admin.pta.meetings.attendance', $meeting) }}" x-data="{ all(v) { this.$root.querySelectorAll('input[name=\'attended[]\']').forEach(c => c.checked = v) } }">
            @csrf
            <div class="ax-res-h">
                <span>Showing <b>{{ number_format($attendances->firstItem()) }}–{{ number_format($attendances->lastItem()) }}</b> of <b>{{ number_format($attendances->total()) }}</b></span>
                <span style="display:flex;gap:12px">
                    <button type="button" class="ax-link" style="background:none;border:0;cursor:pointer;font-size:12.5px" @click="all(true)">Tick all on this page</button>
                    <button type="button" class="ax-link" style="background:none;border:0;cursor:pointer;font-size:12.5px;color:var(--ax-muted)" @click="all(false)">Untick all</button>
                </span>
            </div>
            <div class="pt-att" style="padding:0 14px 14px">
                @foreach($attendances as $att)
                <label>
                    <input type="hidden" name="shown[]" value="{{ $att->member_id }}">
                    <input type="checkbox" name="attended[]" value="{{ $att->member_id }}" @checked($att->attended)>
                    <span class="min-w-0">
                        <span class="n">{{ $att->member?->user?->name ?? 'Unknown member' }}</span>
                        <span class="s">{{ $att->member?->user?->phone ?: 'No phone' }}@if($att->rsvp_status === 'yes') · said yes @elseif($att->rsvp_status === 'maybe') · maybe @elseif($att->rsvp_status === 'no') · can't come @endif</span>
                    </span>
                </label>
                @endforeach
            </div>
            <div class="pt-dlg-f" style="border-radius:0;justify-content:space-between;flex-wrap:wrap;align-items:center">
                <span class="pt-help" style="margin:0">Saving changes only the members shown here. Save before moving to another page.</span>
                <button type="submit" class="ax-tb ax-tb-primary">Save attendance</button>
            </div>
        </form>
        @if($attendances->hasPages())<div class="ax-pager">{{ $attendances->links() }}</div>@endif
        @endif
    </div>

    {{-- Resolutions --}}
    <div x-show="tab === 'resolutions'" x-cloak style="padding:0 18px 18px">
        @forelse($meeting->resolutions as $r)
        @php $tv = $r->totalVotes(); @endphp
        <div class="pt-res">
            <div style="display:flex;gap:10px;align-items:flex-start;justify-content:space-between">
                <p>{{ $r->description }}</p>
                <span class="ax-pill {{ $resPill[$r->result] ?? 'p-none' }}" style="flex-shrink:0">{{ ucfirst($r->result) }}</span>
            </div>
            @if($tv > 0)
            <div class="pt-split" style="margin-top:10px">
                <span style="width: {{ $r->votes_yes / $tv * 100 }}%;background:var(--ax-green)"></span>
                <span style="width: {{ $r->votes_no / $tv * 100 }}%;background:var(--ax-red)"></span>
                <span style="width: {{ $r->votes_abstain / $tv * 100 }}%;background:var(--ax-faint)"></span>
            </div>
            <div class="pt-vote">
                <span><i style="background:var(--ax-green)"></i>{{ $r->votes_yes }} for</span>
                <span><i style="background:var(--ax-red)"></i>{{ $r->votes_no }} against</span>
                <span><i style="background:var(--ax-faint)"></i>{{ $r->votes_abstain }} abstained</span>
                <span>{{ $r->passPct() }}% in favour</span>
            </div>
            @endif
            <div class="pt-vote" style="margin-top:8px">
                @if($r->status)<span class="ax-pill {{ $workPill[$r->status] ?? 'p-none' }}" style="height:20px;font-size:10.5px">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span>@endif
                @if($r->assignee)<span>Owner: <b style="color:var(--ax-text)">{{ $r->assignee?->user?->name }}</b></span>@endif
                @if($r->deadline)<span style="{{ $r->deadline->isPast() && $r->status !== 'completed' ? 'color:var(--ax-red);font-weight:600' : '' }}">Due {{ $r->deadline->format('j M Y') }}</span>@endif
            </div>
        </div>
        @empty
        <div class="pt-none" style="padding:28px 10px"><b>No resolutions recorded</b>Record each decision with its vote count and who will carry it out.</div>
        @endforelse
        <button type="button" class="ax-tb" style="margin-top:12px" @click="showResolution = true">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Record a resolution
        </button>
    </div>

    {{-- Minutes and status --}}
    <div x-show="tab === 'minutes'" x-cloak style="padding:0 18px 18px">
        <form method="POST" action="{{ route('admin.pta.meetings.update', $meeting) }}" class="pt-stack">
            @csrf @method('PUT')
            <input type="hidden" name="title" value="{{ $meeting->title }}">
            <input type="hidden" name="venue" value="{{ $meeting->venue }}">
            @if($meeting->minutes)
            <div x-show="!editMinutes">
                <div class="pt-minutes">{{ $meeting->minutes }}</div>
                <button type="button" class="ax-link" style="background:none;border:0;cursor:pointer;margin-top:10px" @click="editMinutes = true">Edit minutes</button>
            </div>
            @endif
            <div x-show="editMinutes" @if($meeting->minutes) x-cloak @endif>
                <label class="pt-f" for="minutes">Minutes</label>
                <textarea id="minutes" name="minutes" rows="12" class="pt-fi" placeholder="Opening, attendance, matters arising, decisions, any other business, closing…">{{ $meeting->minutes }}</textarea>
            </div>
            <div>
                <span class="pt-f">Meeting status</span>
                <div class="pt-opts">
                    @foreach(['scheduled' => 'Not started yet', 'ongoing' => 'Happening now', 'completed' => 'Checks quorum', 'cancelled' => 'Did not hold'] as $k => $hint)
                    <label class="pt-opt"><input type="radio" name="status" value="{{ $k }}" @checked($meeting->status === $k)><span>{{ ucfirst($k) }}<small>{{ $hint }}</small></span></label>
                    @endforeach
                </div>
                <div class="pt-help">Marking it completed works out whether quorum was met from the attendance you saved.</div>
            </div>
            <div><button type="submit" class="ax-tb ax-tb-primary">Save</button></div>
        </form>
    </div>
</section>

<aside class="pt-stack pt-side" style="gap:16px">
    <section class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">Replies</div><div class="ax-card-s">From the parent portal</div></div></div>
        <div class="ax-card-b">
            @php $t = max(1, $stats['total']); @endphp
            <div class="pt-split">
                <span style="width: {{ $stats['rsvp_yes'] / $t * 100 }}%;background:var(--ax-green)"></span>
                <span style="width: {{ $stats['rsvp_maybe'] / $t * 100 }}%;background:#f59e0b"></span>
                <span style="width: {{ $stats['rsvp_no'] / $t * 100 }}%;background:var(--ax-red)"></span>
            </div>
            <div class="pt-leg">
                <span><i style="background:var(--ax-green)"></i>Coming<b>{{ number_format($stats['rsvp_yes']) }}</b></span>
                <span><i style="background:#f59e0b"></i>Maybe<b>{{ number_format($stats['rsvp_maybe']) }}</b></span>
                <span><i style="background:var(--ax-red)"></i>Can't come<b>{{ number_format($stats['rsvp_no']) }}</b></span>
                <span><i style="background:var(--ax-surface-3);border:1px solid var(--ax-border)"></i>No reply<b>{{ number_format($noReply) }}</b></span>
            </div>
        </div>
    </section>
    <section class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">Details</div></div></div>
        <div class="ax-card-b" style="padding-top:2px">
            <div class="pt-row"><div class="min-w-0 flex-1"><div class="pt-row-s">Type</div><div class="pt-row-t">{{ $types[$meeting->type] ?? ucfirst($meeting->type) }}</div></div></div>
            <div class="pt-row"><div class="min-w-0 flex-1"><div class="pt-row-s">When</div><div class="pt-row-t">{{ $meeting->meeting_date->format('D j M Y') }}, {{ $meeting->timeRange() }}</div></div></div>
            <div class="pt-row"><div class="min-w-0 flex-1"><div class="pt-row-s">Venue</div><div class="pt-row-t">{{ $meeting->venue ?: 'Not set' }}</div></div></div>
            @if($meeting->creator)<div class="pt-row"><div class="min-w-0 flex-1"><div class="pt-row-s">Scheduled by</div><div class="pt-row-t">{{ $meeting->creator->name }}</div></div></div>@endif
        </div>
    </section>
</aside>
</div>

{{-- Record a resolution --}}
<div x-show="showResolution" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="showResolution = false"></div>
    <form method="POST" action="{{ route('admin.pta.meetings.resolutions.store', $meeting) }}" class="pt-dlg-box lg" @click.stop role="dialog" aria-modal="true"
          x-data="{ y: {{ (int) old('votes_yes', 0) }}, n: {{ (int) old('votes_no', 0) }}, a: {{ (int) old('votes_abstain', 0) }} }">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
            <div><div class="pt-dlg-t">Record a resolution</div><div class="pt-dlg-s">The result is worked out from the votes.</div></div>
            <button type="button" class="pt-dlg-x" @click="showResolution = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            @if($errors->any())<div class="pt-banner red" style="margin:0">{{ $errors->first() }}</div>@endif
            <div>
                <label class="pt-f" for="rs-desc">What was decided</label>
                <textarea id="rs-desc" name="description" required rows="3" class="pt-fi" placeholder="e.g. Each family pays GHS 50 towards the new library roof">{{ old('description') }}</textarea>
            </div>
            <div class="pt-g3">
                <div><label class="pt-f" for="rs-y">For</label><input id="rs-y" type="number" name="votes_yes" min="0" class="pt-fi" x-model.number="y"></div>
                <div><label class="pt-f" for="rs-n">Against</label><input id="rs-n" type="number" name="votes_no" min="0" class="pt-fi" x-model.number="n"></div>
                <div><label class="pt-f" for="rs-a">Abstained</label><input id="rs-a" type="number" name="votes_abstain" min="0" class="pt-fi" x-model.number="a"></div>
            </div>
            <div x-show="(y + n + a) > 0" class="pt-help" style="margin-top:-6px">
                <span x-text="y + n + a"></span> votes · <span x-text="Math.round(y / Math.max(1, y + n) * 100)"></span>% of those voting in favour ·
                <b :style="y > n ? 'color:var(--ax-green)' : 'color:var(--ax-red)'" x-text="y > n ? 'passes' : (y === n ? 'tied' : 'rejected')"></b>
            </div>
            <div class="pt-g2">
                <div><label class="pt-f">Who will carry it out <small>optional</small></label>@include('admin.pta._member-picker', ['name' => 'assigned_to', 'required' => false, 'placeholder' => 'Search a member…'])</div>
                <div><label class="pt-f" for="rs-dl">Deadline <small>optional</small></label><input id="rs-dl" type="date" name="deadline" class="pt-fi" value="{{ old('deadline') }}"></div>
            </div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="showResolution = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Record resolution</button>
        </div>
    </form>
</div>

@include('admin.pta._confirm-modal')
</div>
@endsection
