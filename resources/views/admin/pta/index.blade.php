@extends('layouts.app')
@section('page_title', 'PTA')
@section('breadcrumb')<span>PTA</span>@endsection

@include('admin.pta._styles')

@php
    $cur      = school_currency();
    $money    = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $initials = fn ($n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($n) => 'hsl('.(crc32((string) $n) % 360).' 62% 42%)';
    $daysTo   = $nextMeeting ? (int) today()->diffInDays($nextMeeting->meeting_date, false) : null;
    $peak     = max($trend->max('in'), $trend->max('out'), 1);
    $lastRate = $recentMeeting && $recentMeeting->attendances_count ? (int) round($recentMeeting->attended_count / $recentMeeting->attendances_count * 100) : null;

    // Things that need someone to act
    $attention = [];
    if ($pendingExpenses) $attention[] = ['amber', $pendingExpenses, Str::plural('expense', $pendingExpenses).' waiting for approval', 'Check and approve or reject them', route('admin.pta.finance').'#approvals', 'Review'];
    if ($pendingBudgets) $attention[] = ['amber', $pendingBudgets, 'budget '.Str::plural('proposal', $pendingBudgets).' to decide', 'Approve or reject the proposed amounts', route('admin.pta.finance').'#budgets', 'Decide'];
    if ($overdueResolutions) $attention[] = ['red', $overdueResolutions, 'overdue '.Str::plural('resolution', $overdueResolutions), 'Past their deadline and not marked done', route('admin.pta.meetings'), 'See meetings'];
    foreach ($overBudget as $p) $attention[] = ['red', round($p->spent / max($p->budget, 1) * 100).'%', $p->name.' is over budget', 'Spent '.$money($p->spent).' of '.$money($p->budget), route('admin.pta.projects.show', $p), 'Open'];
    if ($owingCount) $attention[] = ['blue', number_format($owingCount), Str::plural('member', $owingCount).' still owe dues', $money($owingAmount).' outstanding in total', route('admin.pta.finance', ['status' => 'unpaid']), 'See who'];

    // Suggestions worked out from the figures: [icon, html text, action label, alpine call or null, url]
    $tips = [];
    if ($notEnrolled > 0) $tips[] = ['users', '<b>'.number_format($notEnrolled).'</b> '.'first '.Str::plural('guardian', $notEnrolled).' of current students '.($notEnrolled === 1 ? 'is' : 'are').' not PTA members yet.', 'Enrol them all', "showConfirm('".route('admin.pta.auto-enroll')."', 'Enrol first guardians', 'The first guardian of every current student becomes a PTA member (one account per family). Second guardians do not get an account.', 'Enrol all', '', 'action', 'POST')", null];
    if ($owingCount > 0) $tips[] = ['sms', '<b>'.number_format($owingCount).'</b> '.Str::plural('member', $owingCount).' owe <b>'.e($money($owingAmount)).'</b>. A reminder text usually brings in the next wave of payments.', 'Send dues reminder', "showConfirm('".route('admin.pta.dues.reminder')."', 'Send dues reminders', 'Text every member with unpaid dues this term. Messages go out in the background.', 'Send SMS', '', 'info', 'POST')", null];
    if (! $nextMeeting) {
        $tips[] = ['cal', 'No meeting is scheduled. Most PTAs meet at least once a term.', 'Schedule a meeting', null, route('admin.pta.meetings', ['new' => 1])];
    } elseif ($daysTo !== null && $daysTo <= 7 && $nextMeeting->attendances_count > 0 && $nextMeeting->rsvp_yes_count < $nextMeeting->attendances_count * 0.2) {
        $tips[] = ['sms', 'The next meeting is '.($daysTo === 0 ? '<b>today</b>' : 'in <b>'.$daysTo.' '.Str::plural('day', $daysTo).'</b>').' and only <b>'.number_format($nextMeeting->rsvp_yes_count).'</b> '.($nextMeeting->rsvp_yes_count === 1 ? 'parent has' : 'parents have').' said they will come.', 'Send a reminder', "showConfirm('".route('admin.pta.meetings.reminder', $nextMeeting)."', 'Send meeting reminder', 'Text every parent invited to this meeting, each with their own RSVP link.', 'Send SMS', '', 'info', 'POST')", null];
    }
    if ($lastRate !== null && ! $recentMeeting->quorum_met) $tips[] = ['warn', 'The last meeting had <b>'.$lastRate.'%</b> attendance, below the '.$recentMeeting->quorum_percentage.'% quorum. Decisions taken there may need confirming.', 'Open meeting', null, route('admin.pta.meetings.show', $recentMeeting)];
    if ($expenses > $duesIncome + $donationsTotal && $expenses > 0) $tips[] = ['warn', 'Spending (<b>'.e($money($expenses)).'</b>) is ahead of the money collected.', 'Open finance', null, route('admin.pta.finance')];
    if ($noPhone > 0) $tips[] = ['phone', '<b>'.number_format($noPhone).'</b> '.Str::plural('member', $noPhone).' have no phone number, so SMS reminders miss them.', 'See them', null, route('admin.pta.members', ['view' => 'nophone'])];
    if ($duesTarget == 0 && $totalMembers > 0) $tips[] = ['bill', 'No dues have been billed yet. Bill every member for the term in one step.', 'Bill dues', null, route('admin.pta.bulk-dues')];
    $tipIcon = [
        'users' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z',
        'sms'   => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
        'cal'   => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        'warn'  => 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z',
        'phone' => 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z',
        'bill'  => 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
    ];
    $evIcon = ['dues' => ['dues', 'M5 13l4 4L19 7'], 'gift' => ['joined', 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
               'spend' => ['signup', 'M20 12H4'], 'meeting' => ['', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z']];
@endphp

@push('styles')
<style>
.pt-att-bars{display:flex;align-items:flex-end;gap:10px;height:120px;padding-top:14px;border-bottom:1px solid var(--ax-border);position:relative}
.pt-att-bars .q{position:absolute;left:0;right:0;border-top:1px dashed var(--ax-red);opacity:.6;pointer-events:none}
.pt-att-bars .q span{position:absolute;right:0;top:-16px;font-size:10px;font-weight:700;color:var(--ax-red)}
.pt-att-col{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%;position:relative}
.pt-att-col i{display:block;width:100%;max-width:30px;border-radius:5px 5px 0 0;background:var(--ax-accent);min-height:2px}
.pt-att-col i.low{background:var(--ax-faint)}
.pt-att-col b{font-size:10.5px;font-weight:700;margin-bottom:3px;font-variant-numeric:tabular-nums}
.pt-att-col:hover .ax-tip{opacity:1}
.pt-exec{display:flex;align-items:center;gap:10px;padding:7px 0}
.pt-exec+.pt-exec{border-top:1px solid var(--ax-border-soft)}
.pt-exec .ax-av{width:32px;height:32px;border-radius:10px;font-size:11.5px}
</style>
@endpush

@section('content')
<div class="ax" x-data="{ confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '', confirmBtnText: 'Confirm', confirmBtnClass: '', confirmIcon: 'action', confirmFormMethod: 'POST',
    showConfirm(a,t,m,btn,cls,icon,method) { this.confirmAction=a; this.confirmTitle=t; this.confirmMsg=m; this.confirmBtnText=btn||'Confirm'; this.confirmBtnClass=cls||''; this.confirmIcon=icon||'action'; this.confirmFormMethod=method||'POST'; this.confirmModal=true; } }">

<section class="ax-hero">
    <div class="ax-hero-row">
        <div>
            <div class="ax-eyebrow">Parent-Teacher Association</div>
            <h1 class="ax-title">PTA</h1>
            <div class="ax-lede">
                <span><b>{{ number_format($totalMembers) }}</b> active {{ Str::plural('member', $totalMembers) }}</span>
                <span><b>{{ $duesPct }}%</b> of dues collected</span>
                @if($nextMeeting)
                <span>Next meeting <b>{{ $daysTo === 0 ? 'today' : ($daysTo === 1 ? 'tomorrow' : $nextMeeting->meeting_date->format('D j M')) }}</b></span>
                @endif
            </div>
        </div>
        <div class="ax-hero-tools">
            <a href="{{ route('admin.pta.donations', ['new' => 1]) }}" class="ax-btn">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>Record donation
            </a>
            <a href="{{ route('admin.pta.bulk-dues') }}" class="ax-btn">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>Bill dues
            </a>
            <a href="{{ route('admin.pta.meetings', ['new' => 1]) }}" class="ax-btn ax-btn-primary">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Schedule meeting
            </a>
        </div>
    </div>
</section>

@include('admin.pta._nav')

<div class="ax-kpis">
    <a href="{{ route('admin.pta.members') }}" class="ax-kpi">
        <div class="ax-kpi-l">Active members</div>
        <div class="ax-kpi-v">{{ number_format($totalMembers) }}</div>
        <div class="ax-kpi-f"><span>{{ $executives->count() }} on the executive @if($notEnrolled) · <b style="color:var(--ax-amber);font-weight:600">{{ number_format($notEnrolled) }} not enrolled</b>@endif</span></div>
    </a>
    <a href="{{ route('admin.pta.finance') }}" class="ax-kpi">
        <div class="ax-kpi-l">Dues collected</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($duesIncome) }}</div>
        <div class="ax-meter"><span style="width: {{ min(100, $duesPct) }}%"></span></div>
        <div class="ax-kpi-f">{{ $duesPct }}% of {{ $money($duesTarget) }} billed</div>
    </a>
    <a href="{{ route('admin.pta.finance', ['status' => 'unpaid']) }}" class="ax-kpi">
        <div class="ax-kpi-l">Outstanding</div>
        <div class="ax-kpi-v" style="font-size:23px;{{ $owingAmount > 0 ? 'color:var(--ax-red)' : '' }}">{{ $money($owingAmount) }}</div>
        <div class="ax-kpi-f">{{ number_format($owingCount) }} {{ Str::plural('member', $owingCount) }} owing</div>
    </a>
    <a href="{{ route('admin.pta.finance') }}" class="ax-kpi">
        <div class="ax-kpi-l">Cash position</div>
        <div class="ax-kpi-v" style="font-size:23px;{{ $balance < 0 ? 'color:var(--ax-red)' : '' }}">{{ $money($balance) }}</div>
        <div class="ax-kpi-f">Dues + donations − spending</div>
    </a>
    <a href="{{ route('admin.pta.projects') }}" class="ax-kpi">
        <div class="ax-kpi-l">Active projects</div>
        <div class="ax-kpi-v">{{ number_format($activeProjects) }}</div>
        <div class="ax-kpi-f">{{ $money($donationsTotal) }} donated in total</div>
    </a>
</div>

<div class="ax-grid ax-g-main">
    <div class="pt-stack" style="gap:16px">
        <section class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Needs attention</div><div class="ax-card-s">Things waiting for someone to act</div></div></div>
            <div class="ax-card-b">
                @forelse($attention as [$tone, $n, $title, $desc, $url, $cta])
                <a href="{{ $url }}" class="ax-att {{ $tone }}">
                    <span class="ax-att-n">{{ $n }}</span>
                    <span class="min-w-0"><span class="ax-att-t" style="display:block">{{ $title }}</span><span class="ax-att-d" style="display:block">{{ $desc }}</span></span>
                    <span class="ax-att-c">{{ $cta }} →</span>
                </a>
                @empty
                <div class="ax-clear">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    All clear. Nothing is waiting for approval and no one owes dues.
                </div>
                @endforelse
            </div>
        </section>

        <section class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Money in and out</div><div class="ax-card-s">Last 6 months. Dues are counted in the month of the latest payment.</div></div>
                <div class="pt-key"><span><i style="background:var(--ax-accent)"></i>In</span><span><i style="background:#f59e0b"></i>Spent</span></div>
            </div>
            <div class="ax-card-b">
                <div class="pt-bars">
                    @foreach($trend as $m)
                    <div class="pt-bar">
                        <span class="a" style="height: {{ $m['in'] / $peak * 100 }}%"></span>
                        <span class="b" style="height: {{ $m['out'] / $peak * 100 }}%"></span>
                        <div class="ax-tip"><b>{{ $m['full'] }}</b><br>
                            <i style="background:var(--ax-s2)"></i>In {{ $money($m['in']) }} <span style="opacity:.6">(dues {{ $money($m['dues']) }}, gifts {{ $money($m['gifts']) }})</span><br>
                            <i style="background:#f59e0b"></i>Spent {{ $money($m['out']) }}</div>
                    </div>
                    @endforeach
                </div>
                <div class="pt-xl">@foreach($trend as $m)<span class="{{ $m['now'] ? 'now' : '' }}">{{ $m['label'] }}</span>@endforeach</div>
                <div class="ax-money" style="margin-top:14px">
                    <div class="ax-mbox"><div class="ax-mbox-l">In (6 months)</div><div class="ax-mbox-v">{{ $money($trend->sum('in')) }}</div></div>
                    <div class="ax-mbox"><div class="ax-mbox-l">Spent (6 months)</div><div class="ax-mbox-v">{{ $money($trend->sum('out')) }}</div></div>
                    <div class="ax-mbox"><div class="ax-mbox-l">Net</div><div class="ax-mbox-v" style="{{ $trend->sum('in') - $trend->sum('out') < 0 ? 'color:var(--ax-red)' : 'color:var(--ax-green)' }}">{{ $money($trend->sum('in') - $trend->sum('out')) }}</div></div>
                </div>
            </div>
        </section>

        <section class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Meeting attendance</div><div class="ax-card-s">Share of members present at recent completed meetings</div></div>
                <a href="{{ route('admin.pta.meetings') }}" class="ax-link">All meetings →</a>
            </div>
            <div class="ax-card-b">
                @if($attendanceTrend->isEmpty())
                <div class="ax-empty">No completed meetings yet. Attendance appears here once a meeting is marked completed.</div>
                @else
                @php $quorum = (int) ($attendanceTrend->last()->quorum_percentage ?? current_school()?->ptaQuorumPercent() ?? 50); @endphp
                <div class="pt-att-bars">
                    <div class="q" style="bottom: {{ $quorum }}%"><span>Quorum {{ $quorum }}%</span></div>
                    @foreach($attendanceTrend as $m)
                    @php $rate = $m->attendances_count ? (int) round($m->attended_count / $m->attendances_count * 100) : 0; @endphp
                    <a href="{{ route('admin.pta.meetings.show', $m) }}" class="pt-att-col">
                        <b>{{ $rate }}%</b>
                        <i class="{{ $rate < $m->quorum_percentage ? 'low' : '' }}" style="height: {{ max(2, $rate) }}%"></i>
                        <div class="ax-tip"><b>{{ $m->title }}</b><br>{{ $m->meeting_date->format('j M Y') }}<br>{{ number_format($m->attended_count) }} of {{ number_format($m->attendances_count) }} present</div>
                    </a>
                    @endforeach
                </div>
                <div class="ax-xlab">@foreach($attendanceTrend as $m)<span>{{ $m->meeting_date->format('j M') }}</span>@endforeach</div>
                @endif
            </div>
        </section>
    </div>

    <div class="pt-stack" style="gap:16px">
        <section class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Suggestions</div><div class="ax-card-s">Worked out from your PTA's figures</div></div></div>
            <div class="ax-card-b" style="padding-top:4px">
                @forelse($tips as $tip)
                <div class="ax-ins">
                    <div class="ax-ins-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $tipIcon[$tip[0]] }}"/></svg></div>
                    <div>
                        <p>{!! $tip[1] !!}</p>
                        @if($tip[3])
                        <a href="#" @click.prevent="{{ $tip[3] }}">{{ $tip[2] }} →</a>
                        @else
                        <a href="{{ $tip[4] }}">{{ $tip[2] }} →</a>
                        @endif
                    </div>
                </div>
                @empty
                <div class="ax-empty">Nothing to suggest right now. Your PTA is in good shape.</div>
                @endforelse
            </div>
        </section>

        <section class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Coming up</div><div class="ax-card-s">Scheduled meetings</div></div>
                <a href="{{ route('admin.pta.meetings', ['new' => 1]) }}" class="ax-link">+ Schedule</a>
            </div>
            <div class="ax-card-b" style="padding-top:6px">
                @forelse($upcoming as $m)
                @php $d = (int) today()->diffInDays($m->meeting_date, false); @endphp
                <a href="{{ route('admin.pta.meetings.show', $m) }}" class="pt-row">
                    <div class="pt-cal"><i>{{ $m->meeting_date->format('M') }}</i><b>{{ $m->meeting_date->format('j') }}</b></div>
                    <div class="min-w-0 flex-1">
                        <div class="pt-row-t truncate">{{ $m->title }}</div>
                        <div class="pt-row-s">{{ $d === 0 ? 'Today' : ($d === 1 ? 'Tomorrow' : 'In '.$d.' days') }} · {{ $m->timeRange() }}@if($m->venue) · {{ $m->venue }}@endif</div>
                        <div class="pt-row-s">{{ number_format($m->rsvp_yes_count) }} of {{ number_format($m->attendances_count) }} said they will come</div>
                    </div>
                </a>
                @empty
                <div class="ax-empty">No meetings scheduled.</div>
                @endforelse
            </div>
        </section>

        <section class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Executive committee</div><div class="ax-card-s">{{ $executives->count() }} {{ Str::plural('officer', $executives->count()) }}</div></div>
                <a href="{{ route('admin.pta.members', ['view' => 'exec']) }}" class="ax-link">Manage →</a>
            </div>
            <div class="ax-card-b" style="padding-top:6px">
                @forelse($executives as $e)
                <div class="pt-exec">
                    <span class="ax-av" style="--h: {{ $hue($e->user?->name) }}">{{ $initials($e->user?->name ?? '?') }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="pt-row-t truncate">{{ $e->user?->name }}</div>
                        <div class="pt-row-s">{{ \App\Models\PtaMember::ROLES[$e->role] ?? $e->role }}@if($e->user?->phone) · {{ $e->user->phone }}@endif</div>
                    </div>
                </div>
                @empty
                <div class="ax-empty">No executives set. Give members a role on the <a href="{{ route('admin.pta.members') }}" class="ax-link">Members</a> page.</div>
                @endforelse
            </div>
        </section>

        <section class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Recent activity</div><div class="ax-card-s">Payments, gifts, spending and meetings</div></div></div>
            <div class="ax-card-b ax-feed" style="padding-top:6px">
                @forelse($activity as $ev)
                <a href="{{ $ev['url'] }}" class="ax-ev">
                    <span class="ax-ev-i {{ $evIcon[$ev['type']][0] }}"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $evIcon[$ev['type']][1] }}"/></svg></span>
                    <span class="min-w-0">
                        <span class="ax-ev-t" style="display:block"><b>{{ $ev['who'] }}</b> {{ $ev['what'] }}@if($ev['amount'] !== null) · <b>{{ $money($ev['amount']) }}</b>@endif</span>
                        <span class="ax-ev-w" style="display:block">{{ $ev['at']->diffForHumans() }}</span>
                    </span>
                </a>
                @empty
                <div class="ax-empty">Nothing yet. Payments, donations and meetings will show here.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>

@include('admin.pta._confirm-modal')
</div>
@endsection
