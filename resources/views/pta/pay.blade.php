@extends('pta._layout')
@section('title', 'Pay PTA dues')
@section('header')
    <h1>Pay PTA dues</h1>
    <p>Mobile money or card, in a minute. No sign-in needed.</p>
@endsection
@section('foot')Payments are processed securely by Paystack.@endsection

@section('body')
    @if(! $online)
        <div class="card">
            <h2>Online payment is not available</h2>
            <p class="muted" style="margin:0">Please pay your PTA dues at the school office or to the PTA treasurer.</p>
        </div>
    @elseif($step === 'phone')
        <div class="card">
            <h2>Your phone number</h2>
            <p class="muted" style="margin-top:0">Enter the phone number the school has for you. We’ll text you a 6-digit code to confirm it’s you.</p>
            <form method="POST" action="{{ route('pta.pay.send', $token) }}" style="display:flex;flex-direction:column;gap:10px">@csrf
                <input class="in" type="tel" name="phone" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="024 123 4567" required autofocus>
                <button class="btn primary" type="submit">Text me a code</button>
            </form>
        </div>
    @elseif($step === 'code')
        <div class="card">
            <h2>Enter your code</h2>
            <p class="muted" style="margin-top:0">If your number is on the PTA list, a code is on its way. It expires in 10 minutes.</p>
            <form method="POST" action="{{ route('pta.pay.verify', $token) }}" style="display:flex;flex-direction:column;gap:10px">@csrf
                <input class="in" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6-digit code" required autofocus style="letter-spacing:.3em;text-align:center">
                <button class="btn primary" type="submit">Continue</button>
            </form>
            <form method="POST" action="{{ route('pta.pay.restart', $token) }}" style="margin-top:10px">@csrf
                <button class="btn" type="submit" style="height:42px;font-size:13px">Use a different number</button>
            </form>
        </div>
        <div class="card"><p class="muted" style="margin:0">No code? Your number may be different on the school’s records. Please pay at the school office or ask the PTA desk.</p></div>
    @else
        @php $owed = (float) $dues->sum(fn ($d) => $d->balance()); $cur = $school->currency() ?? 'GHS'; @endphp
        <div class="card">
            <div class="muted">Signed in as</div>
            <div style="font-size:17px;font-weight:800">{{ $member->user?->name }}</div>
            @if($children->isNotEmpty())
            <ul class="kids">@foreach($children as $c)<li>Parent of <b>{{ $c->full_name }}</b>{{ $c->class_name ? ' · '.$c->class_name : '' }}</li>@endforeach</ul>
            @endif
        </div>
        @if($owed <= 0)
        <div class="card">
            <h2>You’re up to date</h2>
            <p class="muted" style="margin:0">You have no PTA dues to pay. Thank you for supporting the PTA!</p>
        </div>
        @else
        <div class="card">
            <h2>What you owe</h2>
            @foreach($dues as $d)
            <div class="owe"><span>{{ $d->term?->name ?? 'PTA dues' }}@if($d->paid_amount > 0) <span class="muted">({{ $cur }} {{ number_format($d->paid_amount, 2) }} paid)</span>@endif</span><b>{{ $cur }} {{ number_format($d->balance(), 2) }}</b></div>
            @endforeach
            <div style="text-align:center;margin:14px 0 12px"><div class="muted">Total</div><div class="big">{{ $cur }} {{ number_format($owed, 2) }}</div></div>
            <form method="POST" action="{{ route('pta.pay.start', $token) }}" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Opening Paystack…'">@csrf
                <button class="btn primary" type="submit" style="height:54px;font-size:16px">Pay {{ $cur }} {{ number_format($owed, 2) }}</button>
            </form>
            <p class="muted" style="margin:10px 0 0;text-align:center">You’ll choose mobile money or card on Paystack’s page.</p>
        </div>
        @endif
        <form method="POST" action="{{ route('pta.pay.restart', $token) }}">@csrf
            <button class="btn" type="submit" style="height:42px;font-size:13px">Not you? Use a different number</button>
        </form>
    @endif
@endsection
