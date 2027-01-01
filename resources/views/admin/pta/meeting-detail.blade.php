@extends('layouts.app')
@section('page_title', $meeting->title)
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><a href="{{ route('admin.pta.meetings') }}" class="hover:underline" style="color:var(--primary)">Meetings</a><span class="mx-2">/</span><span>{{ Str::limit($meeting->title, 30) }}</span>@endsection

@include('admin.pta._styles')

@php
    $types      = \App\Models\PtaMeeting::TYPES;
    $money      = fn ($v) => school_currency().' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $statusPill = ['scheduled' => 'p-idle', 'ongoing' => 'p-never', 'completed' => 'p-active', 'cancelled' => 'p-none'];
    $resPill    = ['passed' => 'p-active', 'rejected' => 'p-red', 'tabled' => 'p-never', 'pending' => 'p-none'];
    $workPill   = ['pending' => 'p-none', 'in_progress' => 'p-idle', 'completed' => 'p-active', 'overdue' => 'p-red'];
    $d          = (int) today()->diffInDays($meeting->meeting_date, false);
    $isPast     = $meeting->status === 'completed' || $d < 0;
    $rate       = $stats['total'] ? (int) round($stats['attended'] / $stats['total'] * 100) : 0;
    $quorumPct  = $stats['quorum_needed'] ? min(100, (int) round($stats['attended'] / $stats['quorum_needed'] * 100)) : 0;
    $noReply    = max(0, $stats['total'] - $stats['rsvp_yes'] - $stats['rsvp_no'] - $stats['rsvp_maybe']);
    $resErr     = $errors->any() && ! old('_edit');   // the edit form reports its own errors
    $tab        = $resErr ? 'resolutions' : (request('tab') && in_array(request('tab'), ['attendance', 'insights', 'resolutions', 'minutes'], true) ? request('tab') : ($meeting->status === 'completed' && ! $meeting->minutes ? 'minutes' : 'attendance'));
    $isLive     = $meeting->meeting_date->isToday() && ! in_array($meeting->status, ['completed', 'cancelled'], true);
    $aiOn       = \App\Services\SmsWriterService::enabled();
    $pta        = current_school()?->ptaOptions() ?? array_fill_keys(\App\Models\School::PTA_OPTIONS, true);
    $showForecast = $pta['show_forecast'];
    $linkWord   = $pta['show_pass'] ? 'RSVP link and entry pass' : 'RSVP link';
    $showMaybe  = $pta['allow_maybe'] || $live['rsvp']['maybe'] > 0;
    $attCfg     = [
        'meeting' => $meeting->id, 'stats' => $live, 'live' => $isLive, 'per' => 48,
        'urls' => [
            'data' => route('admin.pta.meetings.attendance.data', $meeting),
            'stats' => route('admin.pta.meetings.attendance.stats', $meeting),
            'row' => route('admin.pta.meetings.attendance.check-in', [$meeting, '__ID__']),
            'code' => route('admin.pta.meetings.attendance.code', $meeting),
            'sync' => route('admin.pta.meetings.attendance.sync', $meeting),
            'bulk' => route('admin.pta.meetings.attendance.bulk', $meeting),
            'bulkUndo' => route('admin.pta.meetings.attendance.bulk-undo', $meeting),
            'outsiders' => route('admin.pta.meetings.attendance.outsiders', $meeting),
            'walkIn' => route('admin.pta.meetings.attendance.walk-in', $meeting),
        ],
    ];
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
.pa-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:10px;padding:0 14px 14px}
.pa-card{position:relative;display:flex;gap:11px;align-items:flex-start;padding:12px;border-radius:13px;border:1px solid var(--ax-border);background:var(--ax-surface);text-align:left;cursor:pointer;transition:all .12s;width:100%;font:inherit;color:inherit}
.pa-card:hover{border-color:color-mix(in srgb,var(--ax-green) 45%,var(--ax-border))}
.pa-card.on{border-color:color-mix(in srgb,var(--ax-green) 55%,transparent);background:var(--ax-green-soft)}
.pa-card .tick{width:26px;height:26px;border-radius:9px;border:1.5px solid var(--ax-border);display:flex;align-items:center;justify-content:center;flex-shrink:0;background:var(--ax-surface);color:#fff;transition:all .12s}
.pa-card.on .tick{background:var(--ax-green);border-color:var(--ax-green)}
.pa-card .nm{font-size:13.4px;font-weight:650;line-height:1.3;color:var(--ax-text);display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.pa-card .kd{font-size:12px;color:var(--ax-sub);margin-top:3px;line-height:1.35}
.pa-card .mt{display:flex;flex-wrap:wrap;gap:5px;margin-top:7px}
.pa-tag{display:inline-flex;align-items:center;gap:4px;height:19px;padding:0 7px;border-radius:99px;font-size:10.5px;font-weight:650;background:var(--ax-surface-3);color:var(--ax-muted);white-space:nowrap}
.pa-tag.g{background:var(--ax-green-soft);color:var(--ax-green)}.pa-tag.r{background:var(--ax-red-soft);color:var(--ax-red)}
.pa-tag.a{background:var(--ax-amber-soft);color:var(--ax-amber)}.pa-tag.b{background:var(--ax-blue-soft);color:var(--ax-blue)}
.pa-tabs{display:flex;gap:6px;flex-wrap:wrap;padding:0 14px 10px}
.pa-tabs button{height:30px;padding:0 11px;border-radius:99px;border:1px solid var(--ax-border);background:var(--ax-surface);font-size:12.3px;font-weight:600;color:var(--ax-muted);cursor:pointer}
.pa-tabs button.on{background:var(--ax-text);border-color:var(--ax-text);color:var(--ax-surface)}
.pa-tabs button b{font-weight:700;margin-left:4px;opacity:.75}
.pa-filters{display:flex;gap:8px;flex-wrap:wrap;align-items:center;padding:0 14px 12px}
.pa-filters label.chk{display:inline-flex;align-items:center;gap:6px;font-size:12.3px;color:var(--ax-sub);cursor:pointer;height:34px;padding:0 10px;border:1px solid var(--ax-border);border-radius:10px;background:var(--ax-surface)}
.pa-filters label.chk:has(input:checked){border-color:var(--ax-accent);color:var(--ax-accent);background:var(--ax-accent-soft)}
.pa-toast{position:fixed;left:50%;bottom:26px;transform:translateX(-50%);z-index:60;padding:10px 16px;border-radius:12px;font-size:13px;font-weight:600;color:#fff;box-shadow:0 10px 30px -10px rgba(0,0,0,.4);display:flex;gap:12px;align-items:center;max-width:92vw}
.pa-toast.ok{background:#047857}.pa-toast.warn{background:#b45309}.pa-toast.err{background:#dc2626}
.pa-toast button{background:rgba(255,255,255,.2);border:0;color:#fff;border-radius:8px;padding:4px 10px;font-weight:700;cursor:pointer}
.pa-live{display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:700;color:var(--ax-green);text-transform:uppercase;letter-spacing:.04em}
.pa-live i{width:7px;height:7px;border-radius:50%;background:var(--ax-green);animation:paPulse 1.6s infinite}
@keyframes paPulse{0%{box-shadow:0 0 0 0 rgba(4,120,87,.5)}70%{box-shadow:0 0 0 7px rgba(4,120,87,0)}100%{box-shadow:0 0 0 0 rgba(4,120,87,0)}}
.pa-bar{display:grid;grid-template-columns:72px 1fr 64px;gap:8px;align-items:center;font-size:12px;color:var(--ax-sub);padding:4px 0}
.pa-bar .tr{height:8px;border-radius:99px;background:var(--ax-surface-3);overflow:hidden}
.pa-bar .tr span{display:block;height:100%;border-radius:99px;background:var(--ax-green)}
.pa-bar b{text-align:right;font-variant-numeric:tabular-nums;color:var(--ax-text);font-size:11.5px}
.pa-spark{display:flex;align-items:flex-end;gap:3px;height:54px;margin-top:8px}
.pa-spark span{flex:1;background:color-mix(in srgb,var(--ax-green) 70%,transparent);border-radius:3px 3px 0 0;min-height:2px}
.pa-big{font-size:30px;font-weight:800;letter-spacing:-.02em;font-variant-numeric:tabular-nums;line-height:1}
.pa-sk{height:86px;border-radius:13px;background:linear-gradient(90deg,var(--ax-surface-3),var(--ax-surface-2),var(--ax-surface-3));background-size:200% 100%;animation:paSk 1.2s infinite}
@keyframes paSk{to{background-position:-200% 0}}
.pa-menu{position:absolute;right:0;top:calc(100% + 6px);z-index:30;min-width:230px;background:var(--ax-surface);border:1px solid var(--ax-border);border-radius:12px;box-shadow:0 18px 40px -14px rgba(0,0,0,.3);padding:6px}
.pa-menu a,.pa-menu button{display:flex;width:100%;gap:9px;align-items:center;padding:8px 10px;border-radius:8px;font-size:13px;color:var(--ax-sub);background:none;border:0;cursor:pointer;text-align:left}
.pa-menu a:hover,.pa-menu button:hover{background:var(--ax-surface-2);color:var(--ax-text)}
</style>
@endpush

@section('content')
<div class="ax" x-data="{ tab: '{{ $tab }}', showResolution: {{ $resErr ? 'true' : 'false' }}, editMinutes: {{ $meeting->minutes ? 'false' : 'true' }}, followUp: false, editAudience: false, editMeeting: {{ $errors->any() && old('_edit') ? 'true' : 'false' }},
    confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '', confirmBtnText: 'Confirm', confirmBtnClass: '', confirmIcon: 'action', confirmFormMethod: 'POST',
    showConfirm(a,t,m,btn,cls,icon,method) { this.confirmAction=a; this.confirmTitle=t; this.confirmMsg=m; this.confirmBtnText=btn||'Confirm'; this.confirmBtnClass=cls||''; this.confirmIcon=icon||'action'; this.confirmFormMethod=method||'POST'; this.confirmModal=true; } }"
    @keydown.escape.window="showResolution = false">

<div class="ax-head">
    <div style="display:flex;gap:14px;align-items:center">
        <div class="pt-cal {{ $isPast ? 'past' : '' }}" style="width:58px"><i>{{ $meeting->meeting_date->format('M') }}</i><b style="font-size:22px">{{ $meeting->meeting_date->format('j') }}</b></div>
        <div>
            <div class="ax-eyebrow">{{ $types[$meeting->type] ?? ucfirst($meeting->type) }} meeting · {{ $audienceLabel }}</div>
            <h1 class="ax-title" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">{{ $meeting->title }}
                <span class="ax-pill {{ $statusPill[$meeting->status] ?? 'p-none' }}"><i></i>{{ ucfirst($meeting->status) }}</span></h1>
            <div class="ax-head-sub">{{ $meeting->meeting_date->format('l j F Y') }} · {{ $meeting->timeRange() }} · {{ $meeting->venue ?: 'Venue not set' }}
                @if(! $isPast) · <b>{{ $d === 0 ? 'today' : ($d === 1 ? 'tomorrow' : 'in '.$d.' days') }}</b>@endif</div>
        </div>
    </div>
    <div class="ax-tools">
        @if($meeting->isEditable())
        @can('manage_pta')
        <button type="button" class="ax-tb" @click="editMeeting = true" title="Change the title, date, time, venue, agenda, guest list or quorum">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>Edit
        </button>
        @endcan
        @endif
        @if(! in_array($meeting->status, ['completed', 'cancelled'], true))
        <a href="{{ route('admin.pta.meetings.checkin', $meeting) }}" class="ax-tb ax-tb-primary" title="Full-screen check-in for the gate">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>Check-in mode
        </a>
        <button type="button" class="ax-tb" @click="showConfirm(@js(route('admin.pta.meetings.reminder', $meeting)), 'Send meeting reminder', @js('Text all <b>'.number_format($stats['total']).'</b> parents invited ('.e($audienceLabel).') about this meeting, each with their own '.$linkWord.'. Messages go out in the background.'), 'Send SMS', '', 'info', 'POST')">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>Send reminder
        </button>
        @endif
        @if($isPast && $meeting->status !== 'cancelled')
        <button type="button" class="ax-tb" @click="followUp = true" title="Text members who missed it, with their own link to the minutes">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>Follow up absentees
        </button>
        @endif
        @if($meeting->status === 'completed' && $meeting->resolutions->isNotEmpty())
        <button type="button" class="ax-tb" @click="showConfirm(@js(route('admin.pta.meetings.notify-resolutions', $meeting)), 'Share the resolutions', @js($meeting->invitesEveryone() ? 'Text every member the outcome of each resolution from this meeting.' : 'Text the parents invited to this meeting ('.e($audienceLabel).') the outcome of each resolution.'), 'Send SMS', '', 'info', 'POST')">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>Share resolutions
        </button>
        @endif
        <div style="position:relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" class="ax-tb" @click="open = !open" :aria-expanded="open">More
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div class="pa-menu" x-show="open" x-cloak x-transition.opacity>
                <a href="{{ route('admin.pta.meetings.screen', $meeting) }}" target="_blank" rel="noopener">📺 Projector screen (live count)</a>
                <a href="{{ route('admin.pta.meetings.poster', $meeting) }}" target="_blank" rel="noopener">🧾 Self check-in poster (QR)</a>
                <a href="{{ route('admin.pta.meetings.register', $meeting) }}" target="_blank" rel="noopener">📄 Attendance register (PDF)</a>
                <a href="{{ route('admin.pta.meetings.register', [$meeting, 'all' => 1]) }}" target="_blank" rel="noopener">✍️ Blank sign-in sheet (PDF)</a>
                <a href="{{ route('admin.pta.meetings.export', $meeting) }}">📊 Attendance for Excel (CSV)</a>
                <a href="{{ route('admin.pta.meetings.minutes-pdf', $meeting) }}" target="_blank" rel="noopener">📝 Minutes PDF</a>
                <a href="{{ route('admin.pta.meetings.ical', $meeting) }}">📅 Calendar file (.ics)</a>
                <form method="POST" action="{{ route('admin.pta.meetings.sync-calendar', $meeting) }}">@csrf<button type="submit">🗓️ Add to school calendar</button></form>
            </div>
        </div>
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

<script>window.ptaMeetingCfg = @json($attCfg);</script>
@include('admin.pta._attendance-js')
<div x-data="ptaAttendance(window.ptaMeetingCfg)">
<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l" style="display:flex;justify-content:space-between">Present @if($isLive)<span class="pa-live"><i></i>Live</span>@endif</div>
        <div class="ax-kpi-v" x-text="stats.present.toLocaleString()">{{ number_format($live['present']) }}</div>
        <div class="ax-meter"><span :style="'width:' + pct(stats.present, stats.total) + '%'"></span></div>
        <div class="ax-kpi-f"><span x-text="pct(stats.present, stats.total)"></span>% of <span x-text="stats.total.toLocaleString()"></span> invited · <span x-text="stats.late"></span> late</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Quorum</div>
        <div class="ax-kpi-v"><span x-text="stats.present.toLocaleString()"></span><span style="font-size:15px;color:var(--ax-faint)"> / <span x-text="stats.quorum_needed.toLocaleString()"></span></span></div>
        <div class="ax-meter"><span :style="'width:' + pct(stats.present, stats.quorum_needed) + '%;' + (stats.quorum_met ? 'background:var(--ax-green)' : '')"></span></div>
        <div class="ax-kpi-f" x-text="stats.quorum_met ? 'Quorum reached ✓' : ((stats.quorum_needed - stats.present).toLocaleString() + ' more needed (' + stats.quorum_pct + '% of ' + stats.active.toLocaleString() + ' ' + (stats.quorum_of || '') + ')')"></div>
    </div>
    @if($showForecast)
    <div class="ax-kpi">
        <div class="ax-kpi-l">Expected</div>
        <div class="ax-kpi-v" x-text="'≈ ' + (stats.forecast?.expected ?? 0).toLocaleString()">≈ {{ number_format($live['forecast']['expected']) }}</div>
        <div class="ax-kpi-f">{{ $live['forecast']['based_on'] ? 'From replies and turnout at your last '.$live['forecast']['based_on'].' meetings' : 'From replies so far (typical turnout)' }}</div>
    </div>
    @endif
    <div class="ax-kpi">
        <div class="ax-kpi-l">Said they'd come</div>
        <div class="ax-kpi-v" x-text="stats.rsvp.yes.toLocaleString()">{{ number_format($live['rsvp']['yes']) }}</div>
        <div class="ax-kpi-f"><span x-text="stats.yes_here"></span> of them here · <span x-text="stats.rsvp.maybe"></span> maybe · <span x-text="stats.rsvp.no"></span> can't</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
<section class="ax-card" style="overflow:hidden">
    <div class="ax-card-h" style="padding-bottom:12px">
        <div class="pt-tabs" role="tablist">
            <button type="button" :class="tab === 'attendance' && 'on'" @click="tab = 'attendance'">Attendance <b x-text="stats.present.toLocaleString()">{{ number_format($stats['attended']) }}</b></button>
            <button type="button" :class="tab === 'insights' && 'on'" @click="tab = 'insights'">Insights</button>
            <button type="button" :class="tab === 'resolutions' && 'on'" @click="tab = 'resolutions'">Resolutions <b>{{ $meeting->resolutions->count() }}</b></button>
            <button type="button" :class="tab === 'minutes' && 'on'" @click="tab = 'minutes'">Minutes @if($meeting->minutes)<b>✓</b>@endif</button>
        </div>
    </div>

    {{-- Attendance: search a parent by name, phone, child or code; tap a card to check them in --}}
    <div x-show="tab === 'attendance'" id="attendance">
        <div class="ax-bar" style="padding-top:0">
            <label class="ax-in">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                <input type="search" x-model="q" placeholder="Parent, child, last 4 digits of phone, index no. or invite code" aria-label="Search attendance" autocomplete="off">
            </label>
        </div>
        <div class="pa-tabs">
            @foreach(\App\Services\PtaAttendanceService::TABS as $k => $label)
            <button type="button" :class="view === '{{ $k }}' && 'on'" @click="view = '{{ $k }}'">{{ $label }}
                @if($k === 'all')<b x-text="stats.total.toLocaleString()"></b>@elseif($k === 'present')<b x-text="stats.present.toLocaleString()"></b>@elseif($k === 'yes_absent')<b x-text="Math.max(0, stats.rsvp.yes - stats.yes_here).toLocaleString()"></b>@elseif($k === 'cant')<b x-text="stats.rsvp.no.toLocaleString()"></b>@endif
            </button>
            @endforeach
        </div>
        <div class="pa-filters">
            <select x-model="level" class="ax-sel" :class="level && 'on'" aria-label="Form"><option value="">All forms</option>@foreach($options['levels'] as $l)<option value="{{ $l }}">Form {{ $l }}</option>@endforeach</select>
            <select x-model="class_id" class="ax-sel" :class="class_id && 'on'" aria-label="Class"><option value="">All classes</option>@foreach($options['classes'] as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
            @if($options['houses']->isNotEmpty())<select x-model="house_id" class="ax-sel" :class="house_id && 'on'" aria-label="House"><option value="">All houses</option>@foreach($options['houses'] as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</select>@endif
            <select x-model="rsvp" class="ax-sel" :class="rsvp && 'on'" aria-label="Reply"><option value="">Any reply</option><option value="yes">Said yes</option>@if($showMaybe)<option value="maybe">Maybe</option>@endif<option value="no">Can't come</option><option value="pending">No reply</option></select>
            <label class="chk"><input type="checkbox" x-model="owing"> Owing PTA dues</label>
            <label class="chk"><input type="checkbox" x-model="first_time"> Never attended</label>
            <button type="button" class="ax-link" style="background:none;border:0;cursor:pointer;font-size:12.5px" x-show="filtersOn()" x-cloak @click="clearFilters()">Clear filters</button>
        </div>

        <div class="ax-res-h">
            <span><template x-if="!loading || rows.length"><span><b x-text="total.toLocaleString()"></b> <span x-text="total === 1 ? 'member' : 'members'"></span><span x-show="q || filtersOn() || view !== 'all'"> match</span></span></template></span>
            <span style="display:flex;gap:12px;align-items:center">
                <span x-show="queue.length" x-cloak class="pa-tag a" x-text="queue.length + ' waiting to sync'"></span>
                <button type="button" class="ax-link" style="background:none;border:0;cursor:pointer;font-size:12.5px" @click="bulk(true)" :disabled="!total">Mark all shown present</button>
                <button type="button" class="ax-link" style="background:none;border:0;cursor:pointer;font-size:12.5px;color:var(--ax-muted)" @click="bulk(false)" :disabled="!total">Mark all shown absent</button>
            </span>
        </div>

        <div class="pa-cards">
            <template x-for="r in rows" :key="r.id">
                <button type="button" class="pa-card" :class="r.attended && 'on'" @click="toggle(r)" :aria-pressed="r.attended" :disabled="busy[r.id]">
                    <span class="tick"><svg x-show="r.attended" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
                    <span class="min-w-0" style="flex:1">
                        <span class="nm"><span x-text="r.name"></span><span x-show="r.role" class="pa-tag b" x-text="r.role"></span><span x-show="r.walk_in" class="pa-tag a">Walk-in</span></span>
                        <span class="kd" x-show="r.children.length" x-text="kids(r)"></span>
                        <span class="kd" style="color:var(--ax-faint)" x-text="[r.phone || 'No phone', houses(r)].filter(Boolean).join(' · ')"></span>
                        <span class="mt">
                            <span class="pa-tag" :class="{ g: r.rsvp === 'yes', r: r.rsvp === 'no', a: r.rsvp === 'maybe' }" x-text="rsvpLabel(r.rsvp)"></span>
                            <span class="pa-tag" x-show="r.attended && r.time" :class="r.late ? 'a' : 'g'" x-text="(r.late ? 'Late · ' : 'In · ') + r.time + (r.method === 'self' ? ' · self' : (r.method === 'qr' ? ' · QR' : ''))"></span>
                            <span class="pa-tag a" x-show="r.pending">Not synced</span>
                            <span class="pa-tag" :class="r.history && r.history.came === 0 && 'r'" x-text="historyLabel(r.history)"></span>
                        </span>
                    </span>
                </button>
            </template>
            <template x-if="loading && !rows.length"><template x-for="i in 6"><div class="pa-sk"></div></template></template>
        </div>
        <div x-show="!loading && !rows.length && !outsiders.length" class="pt-none" x-cloak>No members match. Try fewer filters, or search by a child's name or the last digits of a phone.</div>
        @if(! in_array($meeting->status, ['completed', 'cancelled'], true))
        <div x-show="!rows.length && outsiders.length" x-cloak style="padding:0 18px 16px">
            <div class="pt-help" style="margin:0 0 8px"><b>Not on this meeting’s list.</b> These PTA members weren’t invited. Add one as a walk-in to check them in.</div>
            <template x-for="m in outsiders" :key="'o' + m.id">
                <div class="pt-row" style="gap:10px">
                    <div class="min-w-0 flex-1"><div class="pt-row-t" x-text="m.name"></div><div class="pt-row-s" x-text="[kids(m), m.phone].filter(Boolean).join(' · ')"></div></div>
                    <button type="button" class="ax-tb ax-tb-sm ax-tb-primary" @click="walkIn(m)" :disabled="busy['w' + m.id]">Add &amp; check in</button>
                </div>
            </template>
        </div>
        @endif
        <div x-ref="sentinel" style="height:1px"></div>
        <div x-show="hasMore" style="text-align:center;padding:0 0 16px"><button type="button" class="ax-tb" @click="more()" :disabled="loading" x-text="loading ? 'Loading…' : 'Show more'"></button></div>

        <div x-show="toast" x-cloak x-transition.opacity class="pa-toast" :class="toast?.kind">
            <span x-text="toast?.text"></span>
            <button type="button" x-show="toast?.row && toast?.kind === 'ok' && toast.row.attended" @click="toggle(toast.row); toast = null">Undo</button>
        </div>
        <div x-show="undo && !toast" x-cloak class="pa-toast ok">
            <span x-text="undo ? undo.changed.toLocaleString() + ' marked ' + (undo.present ? 'present' : 'absent') : ''"></span>
            <button type="button" @click="undoBulk()">Undo</button><button type="button" @click="undo = null" aria-label="Dismiss">✕</button>
        </div>
    </div>

    {{-- Insights: turnout across meetings and who comes least --}}
    <div x-show="tab === 'insights'" x-cloak style="padding:0 18px 18px"
         x-data="{ ins: null, err: false }" x-effect="if (tab === 'insights' && !ins && !err) ptaHttp(@js(route('admin.pta.meetings.attendance.insights', $meeting))).then(d => ins = d).catch(() => err = true)">
        <div x-show="!ins && !err" class="pa-sk" style="height:180px"></div>
        <div x-show="err" class="pt-none">Could not load insights. Refresh to try again.</div>
        <template x-if="ins">
            <div class="pt-stack">
                <div>
                    <div class="ax-section-t" style="margin-bottom:8px">Turnout at recent meetings</div>
                    <template x-if="!ins.trend.length"><div class="pt-help">No completed meetings yet. Turnout shows here after the first one.</div></template>
                    <template x-for="m in ins.trend" :key="m.id">
                        <div class="pa-bar" style="grid-template-columns:150px 1fr 90px">
                            <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis" :title="m.title" x-text="m.date"></span>
                            <span class="tr"><span :style="'width:' + m.pct + '%'"></span></span>
                            <b x-text="m.pct + '% (' + m.present.toLocaleString() + ')'"></b>
                        </div>
                    </template>
                </div>
                <div class="pt-g2">
                    <div class="ax-card" style="padding:14px">
                        <div class="ax-section-t">Classes coming least (this meeting)</div>
                        <template x-for="c in ins.lowest" :key="c.label"><div class="pa-bar" style="grid-template-columns:90px 1fr 70px"><span x-text="c.label"></span><span class="tr"><span :style="'width:' + c.pct + '%;background:var(--ax-amber)'"></span></span><b x-text="c.pct + '%'"></b></div></template>
                        <div class="pt-help" x-show="!ins.lowest.length">Shows once parents check in.</div>
                    </div>
                    <div class="ax-card" style="padding:14px">
                        <div class="ax-section-t">Classes coming most</div>
                        <template x-for="c in ins.highest" :key="c.label"><div class="pa-bar" style="grid-template-columns:90px 1fr 70px"><span x-text="c.label"></span><span class="tr"><span :style="'width:' + c.pct + '%'"></span></span><b x-text="c.pct + '%'"></b></div></template>
                        <div class="pt-help" x-show="!ins.highest.length">Shows once parents check in.</div>
                    </div>
                </div>
                <div class="pt-banner amber" x-show="ins.held && ins.never" style="margin:0">
                    <span><b x-text="ins.never.toLocaleString()"></b> active members have never come to any of the <span x-text="ins.held"></span> meetings held. Filter the list by “Never attended” to reach them, and invite them personally.</span>
                </div>
            </div>
        </template>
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
        <details class="ax-card" style="padding:12px 14px;margin-bottom:14px" @if(! $meeting->agendaItems() && ! $isPast) open @endif>
            <summary style="cursor:pointer;font-size:13px;font-weight:650">Agenda <span class="pt-help" style="display:inline;margin-left:6px">{{ count($meeting->agendaItems()) ? count($meeting->agendaItems()).' items · parents see it on their invitation' : 'not set · parents see it on their invitation' }}</span></summary>
            <form method="POST" action="{{ route('admin.pta.meetings.settings', $meeting) }}" class="pt-stack" style="margin-top:10px">
                @csrf @method('PUT')
                <textarea name="agenda" rows="5" class="pt-fi" placeholder="One item per line, e.g.&#10;Opening prayer&#10;Headmaster's report&#10;PTA levy for the new dormitory&#10;Any other business">{{ implode("\n", $meeting->agendaItems()) }}</textarea>
                <div><button type="submit" class="ax-tb">Save agenda</button></div>
            </form>
        </details>
        <form method="POST" action="{{ route('admin.pta.meetings.update', $meeting) }}" class="pt-stack"
              x-data="{ drafting: false, aiNote: '', aiErr: '', async draft() {
                  this.drafting = true; this.aiErr = ''; this.aiNote = '';
                  try { const d = await ptaHttp(@js(route('admin.pta.meetings.ai', $meeting)), 'POST', { action: 'minutes', notes: this.$refs.minutes.value });
                        this.$refs.minutes.value = d.text; this.aiNote = d.note; editMinutes = true; }
                  catch (e) { this.aiErr = e.message; }
                  this.drafting = false; } }">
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
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:5px">
                    <label class="pt-f" for="minutes" style="margin:0">Minutes</label>
                    @if($aiOn)
                    <button type="button" class="ax-tb ax-tb-sm" @click="draft()" :disabled="drafting" title="Uses the agenda, attendance, quorum and resolutions, plus any rough notes you have typed below">
                        <span x-text="drafting ? 'Drafting…' : '✨ Draft with AI'"></span>
                    </button>
                    @endif
                </div>
                <textarea id="minutes" x-ref="minutes" name="minutes" rows="14" class="pt-fi" placeholder="Opening, attendance, matters arising, decisions, any other business, closing…{{ $aiOn ? '&#10;&#10;Type rough notes here and press “Draft with AI” to turn them into minutes.' : '' }}">{{ $meeting->minutes }}</textarea>
                <div class="pt-help" x-show="aiNote" x-text="'AI note: ' + aiNote" style="color:var(--ax-amber)"></div>
                <div class="pt-help" x-show="aiErr" x-text="aiErr" style="color:var(--ax-red)"></div>
                <div class="pt-help" x-show="aiNote || drafting">Check the draft and fill in anything in [square brackets] before saving.</div>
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
        <div class="ax-card-h"><div><div class="ax-card-t">Turnout</div><div class="ax-card-s">@if($isLive)<span class="pa-live"><i></i>Live · updated <span x-text="stats.updated"></span></span>@else By form and house @endif</div></div></div>
        <div class="ax-card-b">
            <div style="display:flex;justify-content:space-between;align-items:flex-end">
                <div><div class="pa-big" x-text="stats.present.toLocaleString()"></div><div class="pt-help" style="margin:4px 0 0">present of <span x-text="stats.total.toLocaleString()"></span></div></div>
                @if($showForecast)<div style="text-align:right"><div class="pa-big" style="font-size:20px;color:var(--ax-muted)" x-text="'≈' + (stats.forecast?.expected ?? 0).toLocaleString()"></div><div class="pt-help" style="margin:4px 0 0">expected</div></div>@endif
            </div>
            <template x-if="(stats.by_level || []).length">
                <div style="margin-top:14px">
                    <div class="ax-section-t" style="margin-bottom:4px">By form</div>
                    <template x-for="r in stats.by_level" :key="r.label"><div class="pa-bar"><span x-text="r.label"></span><span class="tr"><span :style="'width:' + r.pct + '%'"></span></span><b x-text="r.present + '/' + r.invited"></b></div></template>
                </div>
            </template>
            <template x-if="(stats.by_house || []).length">
                <div style="margin-top:12px">
                    <div class="ax-section-t" style="margin-bottom:4px">By house</div>
                    <template x-for="r in stats.by_house" :key="r.label"><div class="pa-bar"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap" x-text="r.label"></span><span class="tr"><span :style="'width:' + r.pct + '%'"></span></span><b x-text="r.pct + '%'"></b></div></template>
                </div>
            </template>
            <template x-if="(stats.arrivals || []).length">
                <div style="margin-top:12px">
                    <div class="ax-section-t">Arrivals per 10 minutes</div>
                    <div class="pa-spark"><template x-for="b in stats.arrivals" :key="b.at"><span :title="b.at + ': ' + b.n" :style="'height:' + Math.max(4, b.n / Math.max(...stats.arrivals.map(x => x.n)) * 100) + '%'"></span></template></div>
                    <div style="display:flex;justify-content:space-between;font-size:10.5px;color:var(--ax-faint);margin-top:3px"><span x-text="stats.arrivals[0].at"></span><span x-text="stats.arrivals[stats.arrivals.length - 1].at"></span></div>
                </div>
            </template>
        </div>
    </section>
    <section class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">Replies</div><div class="ax-card-s">From SMS links and the parent portal</div></div></div>
        <div class="ax-card-b">
            <div class="pt-split">
                <span :style="'width:' + pct(stats.rsvp.yes, stats.total) + '%;background:var(--ax-green)'"></span>
                <span :style="'width:' + pct(stats.rsvp.maybe, stats.total) + '%;background:#f59e0b'"></span>
                <span :style="'width:' + pct(stats.rsvp.no, stats.total) + '%;background:var(--ax-red)'"></span>
            </div>
            <div class="pt-leg">
                <span><i style="background:var(--ax-green)"></i>Coming<b x-text="stats.rsvp.yes.toLocaleString()"></b></span>
                @if($showMaybe)<span><i style="background:#f59e0b"></i>Maybe<b x-text="stats.rsvp.maybe.toLocaleString()"></b></span>@endif
                <span><i style="background:var(--ax-red)"></i>Can't come<b x-text="stats.rsvp.no.toLocaleString()"></b></span>
                <span><i style="background:var(--ax-surface-3);border:1px solid var(--ax-border)"></i>No reply<b x-text="stats.rsvp.pending.toLocaleString()"></b></span>
            </div>
        </div>
    </section>
    @if(! in_array($meeting->status, ['completed', 'cancelled'], true))
    <section class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">Automatic reminders</div><div class="ax-card-s">SMS with each parent's {{ $linkWord }}</div></div></div>
        <form method="POST" action="{{ route('admin.pta.meetings.settings', $meeting) }}" class="ax-card-b" style="padding-top:2px">
            @csrf @method('PUT')
            <input type="hidden" name="auto_reminders" value="0">
            <label style="display:flex;gap:10px;align-items:center;font-size:13px;cursor:pointer">
                <input type="checkbox" name="auto_reminders" value="1" @checked($meeting->auto_reminders) onchange="this.form.submit()" style="width:17px;height:17px;accent-color:var(--ax-green)">
                Send 7 days, 2 days and the morning before
            </label>
            @php $sent = (array) $meeting->reminders_sent; @endphp
            <div class="pt-help">
                @foreach(['7d' => 'A week before', '2d' => 'Two days before', 'day' => 'Morning of'] as $k => $l)
                <span style="margin-right:8px">{{ in_array($k, $sent, true) ? '✓' : '○' }} {{ $l }}</span>
                @endforeach
                <br>People who replied “can’t come” are left out. Each SMS costs about two units.
            </div>
        </form>
    </section>
    @endif
    @if(($fines['enabled'] && $meeting->status !== 'cancelled') || $fines['charged']['count'])
    <section class="ax-card" id="fines">
        <div class="ax-card-h"><div><div class="ax-card-t">Meeting fines</div><div class="ax-card-s">Absent {{ $fines['amounts']['absent'] > 0 ? $money($fines['amounts']['absent']) : 'not fined' }} · late after {{ $meeting->lateAt()->format('H:i') }} {{ $fines['amounts']['late'] > 0 ? $money($fines['amounts']['late']) : 'not fined' }}</div></div></div>
        <div class="ax-card-b pt-stack" style="padding-top:2px;gap:10px">
            @if($fines['charged']['count'])
            <div class="pt-row" style="padding:0;border:0"><div class="min-w-0 flex-1"><div class="pt-row-t">{{ number_format($fines['charged']['count']) }} {{ Str::plural('parent', $fines['charged']['count']) }} fined · {{ $money($fines['charged']['total']) }}</div><div class="pt-row-s">{{ $money($fines['charged']['paid']) }} paid so far</div></div>
                <a href="{{ route('admin.pta.finance', ['bill' => 'fines', 'meeting' => $meeting->id]) }}" class="ax-link" style="font-size:12.5px">See fines</a></div>
            @endif
            @if($fines['applies'] && (count($fines['absent']) || count($fines['late'])))
            <div style="font-size:13px;line-height:1.55">
                @if(count($fines['absent']))<div><b>{{ number_format(count($fines['absent'])) }}</b> absent × {{ $money($fines['amounts']['absent']) }}</div>@endif
                @if(count($fines['late']))<div><b>{{ number_format(count($fines['late'])) }}</b> late × {{ $money($fines['amounts']['late']) }}</div>@endif
                @if($fines['excused'])<div class="pt-row-s">{{ number_format($fines['excused']) }} sent apologies and {{ $fines['excused'] === 1 ? 'is' : 'are' }} not fined</div>@endif
            </div>
            @can('manage_pta')
            <button type="button" class="ax-tb ax-tb-primary" style="justify-content:center"
                @click="showConfirm(@js(route('admin.pta.meetings.fines', $meeting)), 'Charge meeting fines', @js('Add a fine to the PTA dues of <b>'.number_format(count($fines['absent']) + count($fines['late'])).'</b> parents, <b>'.$money($fines['total']).'</b> in all. They will see it in the parent portal and can pay online. No SMS is sent.<br><br>Check the attendance is complete first: a parent who came but was not checked in will be fined as absent.'), 'Charge fines', '', 'action', 'POST')">
                Charge fines · {{ $money($fines['total']) }}
            </button>
            @endcan
            @elseif($fines['reason'])
            <div class="pt-help" style="margin:0">{{ $fines['reason'] }}</div>
            @elseif(! $fines['charged']['count'])
            <div class="pt-help" style="margin:0">Everyone came on time. Nobody to fine.</div>
            @endif
        </div>
    </section>
    @endif
    <section class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">Details</div></div></div>
        <div class="ax-card-b" style="padding-top:2px">
            <div class="pt-row"><div class="min-w-0 flex-1"><div class="pt-row-s">Type</div><div class="pt-row-t">{{ $types[$meeting->type] ?? ucfirst($meeting->type) }}</div></div></div>
            <div class="pt-row"><div class="min-w-0 flex-1"><div class="pt-row-s">Invited</div><div class="pt-row-t">{{ $audienceLabel }} · {{ number_format($live['total']) }} {{ Str::plural('parent', $live['total']) }}@if($live['walk_ins']) <span class="pt-row-s">(+{{ $live['walk_ins'] }} walk-in)</span>@endif</div></div>
                @if(! in_array($meeting->status, ['completed', 'cancelled'], true))@can('manage_pta')<button type="button" class="ax-link" style="background:none;border:0;cursor:pointer;font-size:12.5px" @click="editAudience = true">Change</button>@endcan @endif</div>
            <div class="pt-row"><div class="min-w-0 flex-1"><div class="pt-row-s">Quorum</div><div class="pt-row-t">{{ $meeting->quorum_percentage }}% of {{ number_format($live['active']) }} {{ $live['quorum_of'] }} = {{ number_format($live['quorum_needed']) }}</div></div></div>
            <div class="pt-row"><div class="min-w-0 flex-1"><div class="pt-row-s">When</div><div class="pt-row-t">{{ $meeting->meeting_date->format('D j M Y') }}, {{ $meeting->timeRange() }}</div></div></div>
            <div class="pt-row"><div class="min-w-0 flex-1"><div class="pt-row-s">Venue</div><div class="pt-row-t">{{ $meeting->venue ?: 'Not set' }}</div></div></div>
            <div class="pt-row"><div class="min-w-0 flex-1"><div class="pt-row-s">Late after</div><div class="pt-row-t">{{ $meeting->lateAt()->format('H:i') }}</div></div></div>
            @if($meeting->creator)<div class="pt-row"><div class="min-w-0 flex-1"><div class="pt-row-s">Scheduled by</div><div class="pt-row-t">{{ $meeting->creator->name }}</div></div></div>@endif
            @if($meeting->edit_log)
            <details class="pt-row" style="display:block">
                <summary class="pt-row-s" style="cursor:pointer">Changes ({{ count($meeting->edit_log) }})</summary>
                @foreach(array_reverse($meeting->edit_log) as $e)
                <div style="margin-top:8px;font-size:12.5px;line-height:1.45"><b>{{ $e['by'] ?? 'Someone' }}</b>, {{ \Carbon\Carbon::parse($e['at'])->format('j M, H:i') }}<br><span style="color:var(--ax-muted)">{{ implode('; ', $e['changes'] ?? []) }}</span></div>
                @endforeach
            </details>
            @endif
        </div>
    </section>
</aside>
</div>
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
            @if($resErr)<div class="pt-banner red" style="margin:0">{{ $errors->first() }}</div>@endif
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

{{-- Edit the meeting --}}
@if($meeting->isEditable())
@can('manage_pta')
@php
    $orig = ['date' => $meeting->meeting_date->toDateString(), 'start' => substr((string) $meeting->start_time, 0, 5), 'end' => $meeting->end_time ? substr($meeting->end_time, 0, 5) : '', 'venue' => (string) $meeting->venue];
    $cur = old('_edit') ? ['date' => old('meeting_date'), 'start' => old('start_time'), 'end' => old('end_time', ''), 'venue' => old('venue', '')] : $orig;
@endphp
<div x-show="editMeeting" x-cloak class="pt-dlg" x-transition.opacity @keydown.escape.window="editMeeting = false">
    <div class="pt-dlg-bg" @click="editMeeting = false"></div>
    <form method="POST" action="{{ route('admin.pta.meetings.details', $meeting) }}" class="pt-dlg-box lg" @click.stop role="dialog" aria-modal="true"
          x-data="{ type: @js(old('type', $meeting->type)), f: @js($cur), orig: @js($orig),
                    get moved() { return this.f.date !== this.orig.date || this.f.start !== this.orig.start || (this.f.end || '') !== this.orig.end },
                    get changed() { return this.moved || (this.f.venue || '').trim() !== this.orig.venue } }">
        @csrf @method('PUT')
        <input type="hidden" name="_edit" value="1">
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></div>
            <div><div class="pt-dlg-t">Edit meeting</div><div class="pt-dlg-s">Replies, invitation codes and check-ins are kept.</div></div>
            <button type="button" class="pt-dlg-x" @click="editMeeting = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            @include('admin.pta._meeting-fields', ['meeting' => $meeting, 'audienceOptions' => $audienceOptions, 'named' => $namedMembers, 'defaults' => []])

            <div x-show="changed" x-cloak class="pt-banner amber" style="margin:0;display:block">
                <b x-text="moved ? 'The meeting is moving.' : 'The venue is changing.'"></b>
                <span x-show="moved"> Automatic reminders start again for the new date.</span>
                <label style="display:flex;gap:10px;align-items:flex-start;font-size:13px;cursor:pointer;margin-top:10px">
                    <input type="checkbox" name="notify" value="1" @checked(old('notify', '1') === '1') style="width:17px;height:17px;margin-top:2px;accent-color:var(--ax-green)">
                    <span>Text the {{ number_format($live['total']) }} parents on the list about the change
                        <span class="pt-help" style="display:block;margin:2px 0 0;font-family:ui-monospace,monospace;white-space:pre-line" x-text="'PTA MEETING CHANGED\n' + @js($meeting->title) + '\nNow: ' + (f.date ? new Date(f.date + 'T00:00').toDateString() : '') + ', ' + f.start + (f.end ? '-' + f.end : '') + (f.venue ? ' at ' + f.venue : '') + '\nReply: (their own link)'"></span></span>
                </label>
                <label style="display:flex;gap:10px;align-items:flex-start;font-size:13px;cursor:pointer;margin-top:8px">
                    <input type="checkbox" name="reset_yes" value="1" @checked(old('reset_yes') === '1') style="width:17px;height:17px;margin-top:2px;accent-color:var(--ax-green)">
                    <span>Ask parents who said Yes or Maybe to reply again<span class="pt-help" style="display:block;margin:2px 0 0">{{ number_format($live['rsvp']['yes'] + $live['rsvp']['maybe']) }} replies go back to “no reply”. Useful when the new date may not suit them.</span></span>
                </label>
            </div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="editMeeting = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Save changes</button>
        </div>
    </form>
</div>
@endcan
@endif

{{-- Change who's invited --}}
@if(! in_array($meeting->status, ['completed', 'cancelled'], true))
@can('manage_pta')
<div x-show="editAudience" x-cloak class="pt-dlg" x-transition.opacity @keydown.escape.window="editAudience = false">
    <div class="pt-dlg-bg" @click="editAudience = false"></div>
    <form method="POST" action="{{ route('admin.pta.meetings.audience', $meeting) }}" class="pt-dlg-box lg" @click.stop role="dialog" aria-modal="true">
        @csrf @method('PUT')
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg></div>
            <div><div class="pt-dlg-t">Who’s invited</div><div class="pt-dlg-s">Now: {{ $audienceLabel }} · {{ number_format($live['total']) }} on the list</div></div>
            <button type="button" class="pt-dlg-x" @click="editAudience = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            @include('admin.pta._audience-picker', ['value' => $meeting->audience, 'options' => $audienceOptions, 'named' => $namedMembers, 'meetingId' => $meeting->id])
            <label style="display:flex;gap:10px;align-items:flex-start;font-size:13px;cursor:pointer">
                <input type="checkbox" name="notify" value="1" @checked($pta['text_added']) style="width:17px;height:17px;margin-top:2px;accent-color:var(--ax-green)">
                <span>Text the newly added parents their invitation<span class="pt-help" style="display:block;margin:2px 0 0">Each gets their own {{ $linkWord }}. Parents removed from the list are not texted.</span></span>
            </label>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="editAudience = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Update guest list</button>
        </div>
    </form>
</div>
@endcan
@endif

{{-- Follow up members who missed the meeting --}}
<div x-show="followUp" x-cloak class="pt-dlg" x-transition.opacity @keydown.escape.window="followUp = false">
    <div class="pt-dlg-bg" @click="followUp = false"></div>
    <form method="POST" action="{{ route('admin.pta.meetings.follow-up', $meeting) }}" class="pt-dlg-box lg" @click.stop role="dialog" aria-modal="true"
          x-data="{ msg: @js($followUpDraft), busy: false, note: '', err: '', lang: '', async ai() {
              this.busy = true; this.err = ''; this.note = '';
              try { const d = await ptaHttp(@js(route('admin.pta.meetings.ai', $meeting)), 'POST', { action: 'summary', language: this.lang || null }); this.msg = d.text; this.note = d.note; }
              catch (e) { this.err = e.message; }
              this.busy = false; } }">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i" style="background:var(--ax-blue-soft);color:var(--ax-blue)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></div>
            <div><div class="pt-dlg-t">Follow up members who missed it</div><div class="pt-dlg-s">{{ number_format(max(0, $live['total'] - $live['present'])) }} members weren't marked present. Each SMS ends with their own link to the minutes and resolutions.</div></div>
            <button type="button" class="pt-dlg-x" @click="followUp = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            @if($aiOn)
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                <select x-model="lang" class="ax-sel" aria-label="Language"><option value="">English</option>@foreach(\App\Services\SmsWriterService::LANGUAGES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                <button type="button" class="ax-tb ax-tb-sm" @click="ai()" :disabled="busy" x-text="busy ? 'Writing…' : '✨ Write summary with AI'"></button>
            </div>
            @endif
            <div>
                <label class="pt-f" for="fu-msg">Message</label>
                <textarea id="fu-msg" name="message" rows="5" maxlength="600" class="pt-fi" x-model="msg" required></textarea>
                <div class="pt-help"><span x-text="msg.length"></span> characters + the minutes link (about 45). Over 160 counts as more than one SMS per parent.</div>
                <div class="pt-help" x-show="note" x-text="'AI note: ' + note" style="color:var(--ax-amber)"></div>
                <div class="pt-help" x-show="err" x-text="err" style="color:var(--ax-red)"></div>
            </div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="followUp = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Send to absent members</button>
        </div>
    </form>
</div>

@include('admin.pta._confirm-modal')
</div>
@endsection
