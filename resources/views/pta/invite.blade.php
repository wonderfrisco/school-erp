@extends('pta._layout')
@section('title', $meeting->title)

@php
    $done = $meeting->status === 'completed';
    $cancelled = $meeting->status === 'cancelled';
    $canReply = ! $done && ! $cancelled && ! ($meeting->meeting_date->isPast() && ! $meeting->meeting_date->isToday());
    $open = $meeting->checkInOpen();
    $pill = ['passed' => 'g', 'rejected' => 'r'];
@endphp

@section('body')
    <div class="card">
        <div class="muted">Dear</div>
        <h2 style="font-size:18px;margin:2px 0 0">{{ $row['name'] }}</h2>
        @if($row['children'])
        <ul class="kids">
            @foreach($row['children'] as $c)
            <li>👤 {{ ucwords(strtolower($c['name'])) }}{{ $c['class'] ? ' · '.$c['class'] : '' }}{{ $c['house'] ? ' · '.$c['house'] : '' }}</li>
            @endforeach
        </ul>
        @endif
    </div>

    @if($cancelled)
        <div class="card"><h2>This meeting has been cancelled</h2><p class="muted">The school will let you know the new date.</p></div>
    @endif

    @if($staffCanCheckIn && ! $done && ! $cancelled)
    <div class="card" style="border:2px solid #047857">
        <h2>Staff: check this parent in</h2>
        @if($a->attended)
            <div class="alert ok">Already checked in at {{ $a->checked_in_at?->format('H:i') }}.</div>
        @else
            <form method="POST" action="{{ route('admin.pta.meetings.attendance.code', $meeting) }}">@csrf
                <input type="hidden" name="code" value="{{ $a->token }}">
                <button class="btn primary" type="submit">✓ Check in {{ $row['name'] }}</button>
            </form>
        @endif
    </div>
    @endif

    @if($a->attended)
    <div class="card" style="text-align:center">
        <div style="font-size:44px">✅</div>
        <h2 style="margin:4px 0 0">You’re checked in</h2>
        <p class="muted" style="margin:4px 0 0">Arrived {{ $a->checked_in_at?->format('H:i') }}. Thank you for coming.</p>
    </div>
    @elseif($open && $atVenue)
    <div class="card">
        <h2>At the meeting?</h2>
        <form method="POST" action="{{ route('pta.invite.here', $a->token) }}">@csrf
            <button class="btn primary" type="submit">I’m here: check me in</button>
        </form>
    </div>
    @endif

    @if($fineNotice && ! $done && ! $cancelled && ! $a->attended)
    <div class="card" style="border-color:#fcd34d;background:#fffbeb">
        <p style="margin:0;font-size:14px"><b>{{ $fineNotice }}</b><br><span class="muted">Set by the PTA. Be on time, or send your apologies to the PTA secretary.</span></p>
    </div>
    @endif

    @if($canReply)
    <div class="card">
        <h2>Will you attend?</h2>
        <form method="POST" action="{{ route('pta.invite.rsvp', $a->token) }}" class="btns">@csrf
            <button class="btn {{ $a->rsvp_status === 'yes' ? 'on' : '' }}" name="response" value="yes">Yes</button>
            @if($opts['allow_maybe'])<button class="btn maybe {{ $a->rsvp_status === 'maybe' ? 'on' : '' }}" name="response" value="maybe">Maybe</button>@endif
            <button class="btn no {{ $a->rsvp_status === 'no' ? 'on' : '' }}" name="response" value="no">No</button>
        </form>
        @if($a->rsvp_status && $a->rsvp_status !== 'pending')<p class="muted" style="margin:10px 0 0">You can change your answer any time before the meeting.</p>@endif
    </div>
    @endif

    @if($opts['show_pass'] && ! $done && ! $cancelled && ! $a->attended)
    <div class="card pass">
        <h2>Your entry pass</h2>
        <p class="muted" style="margin:0 0 8px">Show this at the gate, or read out the code.</p>
        {!! $qr !!}
        <div class="code">{{ $a->token }}</div>
    </div>
    @endif

    @if($done)
        <div class="card">
            <h2>Decisions taken</h2>
            @forelse($meeting->resolutions as $r)
                <div class="res">{{ $r->description }}<span class="pill {{ $pill[$r->result] ?? 'n' }}">{{ strtoupper($r->result) }}</span>@if($r->deadline)<div class="muted">By {{ $r->deadline->format('j M Y') }}</div>@endif</div>
            @empty
                <p class="muted">No resolutions were recorded.</p>
            @endforelse
        </div>
        @if($meeting->minutes)
        <div class="card"><h2>Minutes</h2><div class="minutes">{{ $meeting->minutes }}</div></div>
        @endif
    @else
        @if($opts['show_agenda'] && $meeting->agendaItems())
        <div class="card">
            <h2>Agenda</h2>
            <ol>@foreach($meeting->agendaItems() as $item)<li>{{ $item }}</li>@endforeach</ol>
        </div>
        @endif
        @if($previous)
        <div class="card">
            <details>
                <summary>Minutes of the last meeting ({{ $previous->meeting_date->format('j M Y') }})</summary>
                <div class="minutes" style="margin-top:10px">{{ $previous->minutes }}</div>
            </details>
        </div>
        @endif
    @endif
@endsection
