@extends('pta._layout')
@section('title', 'Check in')

@section('body')
    @if(! $meeting->checkInOpen())
        <div class="card">
            <h2>Check-in isn’t open</h2>
            <p class="muted">Self check-in works from two hours before the meeting until the end of the day. {{ $meeting->status === 'completed' ? 'This meeting has ended.' : 'Please check in at the desk.' }}</p>
        </div>
    @elseif($step === 'phone')
        <div class="card">
            <h2>Check yourself in</h2>
            <p class="muted" style="margin-top:0">Enter the phone number the school has for you. We’ll text you a 6-digit code.</p>
            <form method="POST" action="{{ route('pta.venue.send', $meeting->checkin_token) }}" style="display:flex;flex-direction:column;gap:10px">@csrf
                <input class="in" type="tel" name="phone" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="024 123 4567" required autofocus>
                <button class="btn primary" type="submit">Text me a code</button>
            </form>
        </div>
        <div class="card">
            <p class="muted" style="margin:0">Got the SMS invitation from the school? Open its link on this phone now and tap <b>“I’m here”</b>, with no code needed.</p>
        </div>
    @else
        <div class="card">
            <h2>Enter your code</h2>
            <p class="muted" style="margin-top:0">If your number is on the PTA list, a code is on its way. It expires in 10 minutes.</p>
            <form method="POST" action="{{ route('pta.venue.verify', $meeting->checkin_token) }}" style="display:flex;flex-direction:column;gap:10px">@csrf
                <input class="in" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6-digit code" required autofocus style="letter-spacing:.3em;text-align:center">
                <button class="btn primary" type="submit">Check me in</button>
            </form>
            <form method="POST" action="{{ route('pta.venue.restart', $meeting->checkin_token) }}" style="margin-top:10px">@csrf
                <button class="btn" type="submit" style="height:42px;font-size:13px">Use a different number</button>
            </form>
        </div>
        <div class="card"><p class="muted" style="margin:0">No code? Your number may be different on our records. Please check in at the desk.</p></div>
    @endif
@endsection
