@php
    $cur   = $school->currency();
    $money = fn ($v) => $cur.' '.number_format((float) $v, 2);
    $name  = $payment->member?->user?->name ?? 'PTA member';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PTA receipt {{ $payment->receipt_number }}</title>
<style>
*{box-sizing:border-box}
body{font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#0f172a;margin:0;background:#f1f5f9;font-size:13px}
.page{max-width:560px;margin:24px auto;background:#fff;padding:28px 30px;border-radius:14px;box-shadow:0 10px 30px -12px rgba(15,23,42,.25);position:relative;overflow:hidden}
h1{font-size:18px;margin:0}.muted{color:#64748b}
.top{display:flex;justify-content:space-between;gap:16px;border-bottom:2px solid #0f172a;padding-bottom:12px;margin-bottom:14px}
.amt{font-size:30px;font-weight:800;letter-spacing:-.02em;font-variant-numeric:tabular-nums;margin:6px 0 2px}
dl{display:grid;grid-template-columns:130px 1fr;gap:7px 10px;margin:16px 0}dt{color:#64748b}dd{margin:0;font-weight:600}
table{width:100%;border-collapse:collapse;margin-top:4px}th,td{text-align:left;padding:7px 6px;border-bottom:1px solid #e2e8f0}
th{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#64748b}td.n,th.n{text-align:right;font-variant-numeric:tabular-nums}
.void{position:absolute;top:38%;left:-10%;right:-10%;text-align:center;transform:rotate(-14deg);font-size:64px;font-weight:900;color:rgba(185,28,28,.16);letter-spacing:.1em;pointer-events:none}
.sign{display:flex;justify-content:space-between;gap:20px;margin-top:34px}.sign div{flex:1;border-top:1px solid #94a3b8;padding-top:5px;color:#64748b;font-size:12px}
.bar{max-width:560px;margin:16px auto 0;display:flex;justify-content:flex-end;gap:8px}
.bar button,.bar a{font:inherit;font-weight:600;padding:8px 14px;border-radius:9px;border:1px solid #cbd5e1;background:#fff;color:#0f172a;text-decoration:none;cursor:pointer}
@media print{body{background:#fff}.bar{display:none}.page{box-shadow:none;margin:0 auto;padding:0}}
</style>
</head>
<body>
<div class="bar"><a href="{{ $back ?? url()->previous() }}">← Back</a><button type="button" onclick="window.print()">Print</button></div>
<div class="page">
    @if($payment->isReversed())<div class="void">REVERSED</div>@endif
    <div class="top">
        <div><h1>{{ $school->name }} PTA</h1><div class="muted">Official receipt</div></div>
        <div style="text-align:right"><b>{{ $payment->receipt_number }}</b><div class="muted">{{ $payment->paid_at?->format('j F Y, g:ia') }}</div></div>
    </div>
    <div class="muted">Received from</div>
    <div style="font-size:16px;font-weight:700">{{ $name }}</div>
    <div class="amt">{{ $money($payment->amount) }}</div>

    <dl>
        <dt>Paid by</dt><dd>{{ $payment->methodLabel() }}{{ $payment->isOnline() && $payment->channel ? ' · '.ucfirst(str_replace('_', ' ', $payment->channel)) : '' }}</dd>
        @if($payment->recorder)<dt>Received by</dt><dd>{{ $payment->recorder->name }}</dd>@endif
        @if($payment->note)<dt>Note</dt><dd>{{ $payment->note }}</dd>@endif
        <dt>Balance after</dt><dd>{{ $money($balance) }} still owed today</dd>
        @if($payment->isReversed())<dt>Reversed</dt><dd style="color:#b91c1c">{{ $payment->reversed_at?->format('j M Y') }}{{ $payment->reverse_reason ? ': '.$payment->reverse_reason : '' }}</dd>@endif
    </dl>

    @if($payment->allocations->isNotEmpty())
    <table>
        <thead><tr><th>For</th><th class="n">Amount</th></tr></thead>
        <tbody>
        @foreach($payment->allocations as $a)
        <tr><td>{{ $a->due?->name() ?? 'A bill since removed' }}</td><td class="n">{{ $money($a->amount) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    @endif

    @unless($payment->isOnline())<div class="sign"><div>Received by (signature)</div><div>Date</div></div>@endunless
    <p class="muted" style="margin-top:20px;font-size:11.5px">Thank you for supporting the PTA. Keep this receipt for your records.</p>
</div>
</body>
</html>
