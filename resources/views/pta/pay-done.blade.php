@extends('pta._layout')
@section('title', 'PTA dues payment')
@section('header')
    <h1>{{ $outcome === 'paid' ? 'Thank you!' : 'Almost there' }}</h1>
    <p>PTA dues payment</p>
@endsection
@section('foot')Payments are processed securely by Paystack.@endsection

@section('body')
    @php $cur = $school->currency() ?? 'GHS'; @endphp
    @if($outcome === 'paid')
    <div class="card pass">
        <svg viewBox="0 0 24 24" fill="none" stroke="#047857" stroke-width="2" style="width:64px;height:64px"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <h2 style="margin-top:6px">Payment confirmed</h2>
        <div class="big" style="color:#047857">{{ $cur }} {{ number_format($payment->amount, 2) }}</div>
        <p class="muted">Receipt number</p>
        <div class="code" style="font-size:20px">{{ $payment->receipt_number }}</div>
        <p class="muted" style="margin-bottom:0">{{ $payment->paid_at?->format('j M Y, g:ia') }}. Keep this number. It is also on the school’s PTA records.</p>
    </div>
    @if($left > 0)
    <div class="card"><p class="muted" style="margin:0">You still owe {{ $cur }} {{ number_format($left, 2) }}. <a href="{{ route('pta.pay', $token) }}">Pay the rest</a></p></div>
    @endif
    @else
    <div class="card">
        <h2>We’re confirming your payment</h2>
        <p class="muted" style="margin:0">Paystack hasn’t confirmed it yet. If money left your account, your dues will update shortly and the school can check it for you. Please don’t pay again.</p>
    </div>
    @endif
@endsection
