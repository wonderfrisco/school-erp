@extends('layouts.app')
@section('page_title', 'PTA Dashboard')

@include('admin.pta._styles')

@php
    $cur      = school_currency();
    $money    = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $initials = fn ($n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($n) => 'hsl('.(crc32((string) $n) % 360).' 62% 42%)';
    $roles    = \App\Models\PtaMember::ROLES;
    $daysTo   = $nextMeeting ? (int) today()->diffInDays($nextMeeting->meeting_date, false) : null;
    $todo = [];
    if ($pendingExpenses) $todo[] = ['amber', $pendingExpenses, Str::plural('expense', $pendingExpenses).' waiting for approval', route('admin.pta.finance').'#approvals', 'Review'];
    if ($owingCount) $todo[] = ['blue', number_format($owingCount), Str::plural('member', $owingCount).' owe '.$money($owingAmount), route('admin.pta.finance', ['status' => 'unpaid']), 'See who'];
    if ($pendingResolutions) $todo[] = ['amber', $pendingResolutions, Str::plural('resolution', $pendingResolutions).' not started', route('admin.pta.meetings'), 'Meetings'];
    if (! $nextMeeting) $todo[] = ['red', '!', 'No meeting is scheduled', route('admin.pta.meetings', ['new' => 1]), 'Schedule'];
@endphp

@section('content')
@include('admin.dashboard._role-switcher')
<div class="ax">

<section class="ax-hero">
    <div class="ax-hero-row">
        <div>
            <div class="ax-eyebrow">PTA dashboard · {{ now()->format('l j F') }}</div>
            <h1 class="ax-title">Parent-Teacher Association</h1>
            <div class="ax-lede">
                <span><b>{{ number_format($totalMembers) }}</b> active {{ Str::plural('member', $totalMembers) }}</span>
                <span><b>{{ $duesPct }}%</b> of dues collected</span>
                @if($nextMeeting)<span>Next meeting <b>{{ $daysTo === 0 ? 'today' : ($daysTo === 1 ? 'tomorrow' : $nextMeeting->meeting_date->format('D j M')) }}</b></span>@endif
            </div>
        </div>
        <div class="ax-hero-tools">
            <a href="{{ route('admin.pta.finance') }}" class="ax-btn">Finance</a>
            <a href="{{ route('admin.pta.index') }}" class="ax-btn ax-btn-primary">Open PTA</a>
        </div>
    </div>
</section>

<div class="ax-kpis">
    <a href="{{ route('admin.pta.members') }}" class="ax-kpi">
        <div class="ax-kpi-l">Active members</div>
        <div class="ax-kpi-v">{{ number_format($totalMembers) }}</div>
        <div class="ax-kpi-f">{{ $executives->count() }} on the executive</div>
    </a>
    <a href="{{ route('admin.pta.finance') }}" class="ax-kpi">
        <div class="ax-kpi-l">Dues collected</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($duesIncome) }}</div>
        <div class="ax-meter"><span style="width: {{ min(100, $duesPct) }}%"></span></div>
        <div class="ax-kpi-f">{{ $duesPct }}% of {{ $money($duesTarget) }} billed</div>
    </a>
    <a href="{{ route('admin.pta.donations') }}" class="ax-kpi">
        <div class="ax-kpi-l">Donations</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($donationsTotal) }}</div>
        <div class="ax-kpi-f">All time</div>
    </a>
    <a href="{{ route('admin.pta.finance') }}" class="ax-kpi">
        <div class="ax-kpi-l">Cash position</div>
        <div class="ax-kpi-v" style="font-size:23px;{{ $balance < 0 ? 'color:var(--ax-red)' : '' }}">{{ $money($balance) }}</div>
        <div class="ax-kpi-f">After {{ $money($expenses) }} spent</div>
    </a>
</div>

<div class="ax-grid ax-g-main">
    <div class="pt-stack" style="gap:16px">
        <section class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">To do</div><div class="ax-card-s">Things waiting for the executive</div></div></div>
            <div class="ax-card-b">
                @forelse($todo as [$tone, $n, $title, $url, $cta])
                <a href="{{ $url }}" class="ax-att {{ $tone }}">
                    <span class="ax-att-n">{{ $n }}</span>
                    <span class="min-w-0"><span class="ax-att-t" style="display:block">{{ $title }}</span></span>
                    <span class="ax-att-c">{{ $cta }} →</span>
                </a>
                @empty
                <div class="ax-clear">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    All clear. Nothing is waiting.
                </div>
                @endforelse
            </div>
        </section>

        <section class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Projects under way</div><div class="ax-card-s">{{ $activeProjects }} active</div></div>
                <a href="{{ route('admin.pta.projects') }}" class="ax-link">All projects →</a>
            </div>
            <div class="ax-card-b" style="padding-top:0">
                @forelse($projects as $p)
                @php $used = $p->budgetUsedPct(); @endphp
                <a href="{{ route('admin.pta.projects.show', $p) }}" class="pt-row" style="flex-direction:column;align-items:stretch;gap:6px">
                    <div style="display:flex;justify-content:space-between;gap:8px">
                        <span class="pt-row-t">{{ $p->name }}</span>
                        <span class="pt-row-s" style="margin:0">{{ (int) $p->progress_percent }}% done</span>
                    </div>
                    <div class="pt-pb"><span style="width: {{ (int) $p->progress_percent }}%"></span></div>
                    <div class="pt-row-s" style="margin:0">{{ $money($p->spent) }} of {{ $money($p->budget) }} spent @if($used > 100) · <b style="color:var(--ax-red)">over budget</b>@endif</div>
                </a>
                @empty
                <div class="ax-empty">No projects under way.</div>
                @endforelse
            </div>
        </section>

        <section class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Executive committee</div><div class="ax-card-s">{{ $executives->count() }} {{ Str::plural('officer', $executives->count()) }}</div></div>
                <a href="{{ route('admin.pta.members') }}" class="ax-link">All members →</a>
            </div>
            <div class="ax-card-b" style="padding-top:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));column-gap:20px">
                @forelse($executives as $e)
                <div class="pt-row">
                    <span class="ax-av" style="--h: {{ $hue($e->user?->name) }}">{{ $initials($e->user?->name ?? '?') }}</span>
                    <div class="min-w-0"><div class="pt-row-t truncate">{{ $e->user?->name }}</div><div class="pt-row-s">{{ $roles[$e->role] ?? ucfirst(str_replace('_', ' ', $e->role)) }}</div></div>
                </div>
                @empty
                <div class="ax-empty">No executives assigned.</div>
                @endforelse
            </div>
        </section>
    </div>

    <div class="pt-stack" style="gap:16px">
        <section class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Coming up</div><div class="ax-card-s">Scheduled meetings</div></div>
                <a href="{{ route('admin.pta.meetings') }}" class="ax-link">All →</a>
            </div>
            <div class="ax-card-b" style="padding-top:4px">
                @forelse($upcomingMeetings as $m)
                @php $d = (int) today()->diffInDays($m->meeting_date, false); @endphp
                <a href="{{ route('admin.pta.meetings.show', $m) }}" class="pt-row">
                    <div class="pt-cal"><i>{{ $m->meeting_date->format('M') }}</i><b>{{ $m->meeting_date->format('j') }}</b></div>
                    <div class="min-w-0 flex-1">
                        <div class="pt-row-t truncate">{{ $m->title }}</div>
                        <div class="pt-row-s">{{ $d === 0 ? 'Today' : ($d === 1 ? 'Tomorrow' : 'In '.$d.' days') }} · {{ $m->venue ?: 'Venue not set' }}</div>
                        <div class="pt-row-s">{{ number_format($m->rsvp_yes_count) }} of {{ number_format($m->attendances_count) }} said they will come</div>
                    </div>
                </a>
                @empty
                <div class="ax-empty">No meetings scheduled. <a href="{{ route('admin.pta.meetings', ['new' => 1]) }}" class="ax-link">Schedule one</a></div>
                @endforelse
            </div>
        </section>

        <section class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Recent donations</div></div>
                <a href="{{ route('admin.pta.donations') }}" class="ax-link">All →</a>
            </div>
            <div class="ax-card-b" style="padding-top:0">
                @forelse($recentDonations as $g)
                <div class="pt-row">
                    <span class="ax-av" style="--h: {{ $hue($g->donor_name) }}">{{ $initials($g->donor_name) }}</span>
                    <div class="min-w-0 flex-1"><div class="pt-row-t truncate">{{ $g->donor_name }}</div><div class="pt-row-s truncate">{{ $g->purpose ?: 'General fund' }} · {{ $g->donation_date?->format('j M') }}</div></div>
                    <span class="pt-amt">{{ $money($g->amount) }}</span>
                </div>
                @empty
                <div class="ax-empty">No donations recorded yet.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>

</div>
@endsection
