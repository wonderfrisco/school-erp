@php
    $cur   = $school->currency();
    $money = fn ($v) => $cur.' '.number_format((float) $v, 2);
    $name  = $member->user?->name ?? 'PTA member';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PTA statement · {{ $name }}</title>
<style>
*{box-sizing:border-box}
body{font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#0f172a;margin:0;background:#f1f5f9;font-size:13px}
.page{max-width:820px;margin:24px auto;background:#fff;padding:32px 36px;border-radius:14px;box-shadow:0 10px 30px -12px rgba(15,23,42,.25)}
h1{font-size:20px;margin:0}.muted{color:#64748b}
.top{display:flex;justify-content:space-between;gap:16px;border-bottom:2px solid #0f172a;padding-bottom:14px;margin-bottom:16px}
.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:14px 0 18px}
.box{border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px}.box b{display:block;font-size:16px;margin-top:2px}
table{width:100%;border-collapse:collapse;margin-top:6px}th,td{text-align:left;padding:7px 8px;border-bottom:1px solid #e2e8f0;vertical-align:top}
th{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#64748b}td.n,th.n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.tag{display:inline-block;font-size:10.5px;font-weight:700;padding:1px 7px;border-radius:99px;background:#fee2e2;color:#b91c1c;margin-left:4px}
.tag.g{background:#e2e8f0;color:#475569}
h2{font-size:13px;margin:20px 0 4px}
.bar{max-width:820px;margin:16px auto 0;display:flex;justify-content:flex-end;gap:8px}
.bar button,.bar a{font:inherit;font-weight:600;padding:8px 14px;border-radius:9px;border:1px solid #cbd5e1;background:#fff;color:#0f172a;text-decoration:none;cursor:pointer}
@media print{body{background:#fff}.bar{display:none}.page{box-shadow:none;margin:0;padding:0;max-width:none}}
</style>
</head>
<body>
<div class="bar"><a href="{{ $back ?? url()->previous() }}">← Back</a><button type="button" onclick="window.print()">Print</button></div>
<div class="page">
    <div class="top">
        <div><h1>{{ $school->name }} PTA</h1><div class="muted">Statement of PTA dues</div></div>
        <div style="text-align:right"><b>{{ $name }}</b><div class="muted">{{ $member->user?->phone }}</div><div class="muted">{{ now()->format('j F Y') }}</div></div>
    </div>
    @if($children->isNotEmpty())<div class="muted">Parent of {{ $children->map(fn ($c) => $c->full_name.($c->class_name ? ' ('.$c->class_name.')' : ''))->implode(', ') }}</div>@endif

    <div class="grid">
        <div class="box"><span class="muted">Billed</span><b>{{ $money($billed) }}</b></div>
        <div class="box"><span class="muted">Paid</span><b>{{ $money($paid) }}</b></div>
        <div class="box"><span class="muted">Waived</span><b>{{ $money($waived) }}</b></div>
        <div class="box" style="border-color:{{ $owed > 0 ? '#fca5a5' : '#86efac' }}"><span class="muted">Balance</span><b style="color:{{ $owed > 0 ? '#b91c1c' : '#047857' }}">{{ $money($owed) }}</b></div>
    </div>

    <h2>Bills</h2>
    <table>
        <thead><tr><th>Date</th><th>Bill</th><th class="n">Amount</th><th class="n">Paid</th><th class="n">Balance</th></tr></thead>
        <tbody>
        @forelse($dues as $d)
        <tr>
            <td>{{ $d->created_at?->format('j M Y') }}</td>
            <td>{{ $d->name() }}@if($d->isArrears($activeTerm))<span class="tag">Arrears</span>@endif @if($d->isWaived())<span class="tag g">Waived {{ $money($d->waived_amount) }}{{ $d->waive_reason ? ': '.$d->waive_reason : '' }}</span>@endif
                @if($d->payment_date)<div class="muted">Last paid {{ $d->payment_date->format('j M Y') }}{{ $d->payment_reference ? ', receipt '.$d->payment_reference : '' }}</div>@endif</td>
            <td class="n">{{ $money($d->amount + (float) $d->waived_amount) }}</td>
            <td class="n">{{ $money($d->paid_amount) }}</td>
            <td class="n" style="{{ $d->balance() > 0 ? 'color:#b91c1c;font-weight:700' : '' }}">{{ $money($d->balance()) }}</td>
        </tr>
        @empty
        <tr><td colspan="5" class="muted">No bills.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if($payments->isNotEmpty())
    <h2>Payments</h2>
    <table>
        <thead><tr><th>Date</th><th>Receipt</th><th>How</th><th class="n">Amount</th></tr></thead>
        <tbody>
        @foreach($payments as $p)
        <tr style="{{ $p->isReversed() ? 'color:#94a3b8' : '' }}">
            <td>{{ $p->paid_at?->format('j M Y, H:i') }}</td>
            <td>@if(! $p->isReversed() && $receiptUrl)<a href="{{ $receiptUrl($p) }}" style="color:inherit">{{ $p->receipt_number }}</a>@else{{ $p->receipt_number }}@endif
                @if($p->isReversed())<span class="tag g">Reversed{{ $p->reverse_reason ? ': '.$p->reverse_reason : '' }}</span>@endif</td>
            <td>{{ $p->methodLabel() }}</td>
            <td class="n" style="{{ $p->isReversed() ? 'text-decoration:line-through' : '' }}">{{ $money($p->amount) }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>
    @endif
    <p class="muted" style="margin-top:22px">Pay at the school office or online through the parent portal. Keep this statement for your records.</p>
</div>
</body>
</html>
