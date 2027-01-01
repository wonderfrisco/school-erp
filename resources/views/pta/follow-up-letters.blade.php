@php
    $cur    = $school->currency();
    $money  = fn ($v) => $cur.' '.number_format((float) $v, 2);
    $absent = $f['list'] === 'absent';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PTA letters · {{ $absent ? 'meeting attendance' : 'dues' }}</title>
<style>
*{box-sizing:border-box}
body{font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#0f172a;margin:0;background:#f1f5f9;font-size:13.5px;line-height:1.6}
.letter{max-width:760px;margin:20px auto;background:#fff;padding:40px 46px;border-radius:12px;box-shadow:0 10px 30px -12px rgba(15,23,42,.25)}
.head{display:flex;justify-content:space-between;gap:16px;border-bottom:2px solid #0f172a;padding-bottom:12px;margin-bottom:20px}
h1{font-size:18px;margin:0}.muted{color:#64748b}
h2{font-size:14px;text-transform:uppercase;letter-spacing:.04em;margin:18px 0 10px}
table{width:100%;border-collapse:collapse;margin:6px 0 12px}th,td{text-align:left;padding:6px 8px;border-bottom:1px solid #e2e8f0}
th{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#64748b}td.n,th.n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.sign{margin-top:46px;width:240px;border-top:1px solid #94a3b8;padding-top:5px}
.cut{margin-top:30px;border-top:1px dashed #94a3b8;padding-top:10px;font-size:12px;color:#475569}
.bar{max-width:760px;margin:16px auto 0;display:flex;justify-content:space-between;align-items:center;gap:8px}
.bar button,.bar a{font:inherit;font-weight:600;padding:8px 14px;border-radius:9px;border:1px solid #cbd5e1;background:#fff;color:#0f172a;text-decoration:none;cursor:pointer}
@media print{body{background:#fff}.bar{display:none}.letter{box-shadow:none;margin:0;max-width:none;border-radius:0;padding:14mm 16mm;page-break-after:always}.letter:last-child{page-break-after:auto}}
</style>
</head>
<body>
<div class="bar">
    <a href="{{ $back }}">← Back</a>
    <span class="muted">{{ number_format($rows->count()) }} {{ Str::plural('letter', $rows->count()) }}{{ $capped ? ' (the first '.number_format($rows->count()).'; print the rest from a narrower list)' : '' }}</span>
    <button type="button" onclick="window.print()">Print</button>
</div>
@forelse($rows as $r)
<div class="letter">
    <div class="head">
        <div><h1>{{ $school->name }}</h1><div class="muted">Parent-Teacher Association</div></div>
        <div style="text-align:right" class="muted">{{ now()->format('j F Y') }}</div>
    </div>
    <p>Dear <b>{{ $r->name }}</b>,</p>
    @if($r->children)<p class="muted" style="margin-top:-8px">Parent of {{ implode(', ', $r->children) }}</p>@endif

    @if($absent)
    <h2>PTA meeting attendance</h2>
    <p>Our records show that you were not present at <b>{{ $r->missed }} of the last {{ $r->invited }}</b> PTA {{ Str::plural('meeting', $r->invited) }} you were invited to:</p>
    <table>
        <thead><tr><th>Meeting</th><th class="n">Date</th></tr></thead>
        <tbody>@foreach($r->meetings as $m)<tr><td>{{ $m->title }}</td><td class="n">{{ $m->meeting_date->format('j M Y') }}</td></tr>@endforeach</tbody>
    </table>
    <p>PTA meetings are where parents and the school agree on matters that affect your {{ count($r->children) === 1 ? 'child' : 'children' }}, including levies, projects and welfare. Your presence and your voice count.</p>
    @if($next)<p><b>The next meeting is {{ $next->title }} on {{ $next->meeting_date->format('l j F Y') }}{{ $next->start_time ? ' at '.\Carbon\Carbon::parse($next->start_time)->format('g:ia') : '' }}{{ $next->venue ? ', '.$next->venue : '' }}.</b> We look forward to seeing you.</p>@endif
    <p>If you were unable to attend for a good reason, please let the PTA know so your apology can be recorded.</p>
    @else
    <h2>PTA dues outstanding</h2>
    <p>Our records show an outstanding PTA balance of <b>{{ $money($r->owed) }}</b>{{ $r->terms > 1 ? ', from '.$r->terms.' terms' : '' }}{{ $r->last_paid ? '. Your last payment was on '.\Carbon\Carbon::parse($r->last_paid)->format('j F Y') : '' }}.</p>
    <table>
        <thead><tr><th>Bill</th><th class="n">Amount</th><th class="n">Paid</th><th class="n">Balance</th></tr></thead>
        <tbody>
        @foreach($r->bills as $b)
        <tr><td>{{ $b->name() }}{{ $b->isArrears($activeTerm) ? ' (earlier term)' : '' }}</td><td class="n">{{ $money($b->amount) }}</td><td class="n">{{ $money($b->paid_amount) }}</td><td class="n"><b>{{ $money($b->balance()) }}</b></td></tr>
        @endforeach
        <tr><td colspan="3"><b>Total outstanding</b></td><td class="n"><b>{{ $money($r->owed) }}</b></td></tr>
        </tbody>
    </table>
    <p>Kindly pay at the school office, where you will receive a numbered receipt{{ app(\App\Services\PtaDuesPaymentService::class)->onlineEnabled($school) ? ', or online through the parent portal' : '' }}. If you have already paid, please bring your receipt so we can correct our records.</p>
    @endif

    @if($note !== '')<p>{!! nl2br(e($note)) !!}</p>@endif
    <p>Thank you for your support.</p>
    <p>Yours faithfully,</p>
    <div class="sign">{{ $signed }}<br><span class="muted">{{ $school->name }} PTA</span></div>

    <div class="cut">✂ Return slip: I, {{ $r->name }}, have received this letter.&nbsp;&nbsp; Signature ____________________&nbsp;&nbsp; Date ____________</div>
</div>
@empty
<div class="letter"><p>Nobody matches this list any more.</p></div>
@endforelse
</body>
</html>
