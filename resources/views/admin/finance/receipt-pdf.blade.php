<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
@page { margin: 0; }
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10px;
    color: #000;
    width: 72mm;
    padding: 4mm 4mm 6mm;
}

/* ── Helpers ── */
.center  { text-align: center; }
.right   { text-align: right; }
.bold    { font-weight: bold; }
.sm      { font-size: 8.5px; }
.xs      { font-size: 8px; }
.mt1     { margin-top: 3px; }
.mt2     { margin-top: 6px; }
.mt3     { margin-top: 10px; }

/* ── Dividers ── */
.dash  { border-top: 1px dashed #000; margin: 5px 0; }
.solid { border-top: 1px solid  #000; margin: 5px 0; }
.double {
    border-top: 3px double #000;
    margin: 6px 0;
}

/* ── Header ── */
.school-name {
    font-size: 13px;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.school-sub {
    font-size: 8.5px;
    margin-top: 1px;
    color: #222;
}
.receipt-title {
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-top: 5px;
}

/* ── Meta row (receipt no + date) ── */
.meta {
    display: table;
    width: 100%;
    margin: 4px 0;
}
.meta-left  { display: table-cell; text-align: left; }
.meta-right { display: table-cell; text-align: right; }

/* ── Field rows ── */
.row {
    display: table;
    width: 100%;
    padding: 2.5px 0;
    border-bottom: 1px dotted #bbb;
}
.row-label { display: table-cell; color: #333; width: 42%; }
.row-value { display: table-cell; text-align: right; font-weight: bold; width: 58%; }

/* ── Amount block ── */
.amount-block {
    text-align: center;
    border: 2px solid #000;
    padding: 5px 4px;
    margin: 7px 0;
}
.amount-label { font-size: 8px; text-transform: uppercase; letter-spacing: 1px; }
.amount-value { font-size: 20px; font-weight: bold; margin-top: 2px; letter-spacing: 0.5px; }

/* ── Signature ── */
.sig-area   { margin-top: 10px; }
.sig-line   { border-top: 1px solid #000; width: 50mm; margin: 0 auto 3px; }
.sig-label  { text-align: center; font-size: 8.5px; }

/* ── Footer ── */
.footer {
    margin-top: 10px;
    text-align: center;
    font-size: 8px;
    color: #444;
}
.thank-you {
    font-size: 11px;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 3px;
}
</style>
</head>
<body>

{{-- ── HEADER ── --}}
<div class="center">
    <div class="school-name">{{ $school->name }}</div>
    @if($school->address)
    <div class="school-sub">{{ $school->address }}</div>
    @endif
    @if($school->phone)
    <div class="school-sub">Tel: {{ $school->phone }}</div>
    @endif
    <div class="receipt-title">Official Receipt</div>
</div>

<div class="double"></div>

{{-- ── RECEIPT NO + DATE ── --}}
<div class="meta">
    <div class="meta-left">
        <span class="bold">{{ $payment->receipt_number }}</span>
    </div>
    <div class="meta-right">
        {{ $payment->payment_date?->format('d/m/Y') }}
    </div>
</div>

<div class="dash"></div>

{{-- ── PAYMENT DETAILS ── --}}
<div class="row">
    <div class="row-label">Received From</div>
    <div class="row-value">{{ $payment->payer_name }}</div>
</div>

@if($payment->student)
<div class="row">
    <div class="row-label">Student</div>
    <div class="row-value">{{ $payment->student->full_name }}</div>
</div>
@endif

<div class="row">
    <div class="row-label">Category</div>
    <div class="row-value">{{ $payment->category?->name ?? '—' }}</div>
</div>

<div class="row">
    <div class="row-label">Term</div>
    <div class="row-value">{{ $payment->term?->name ?? '—' }}</div>
</div>

<div class="row">
    <div class="row-label">Acad. Year</div>
    <div class="row-value">{{ $payment->term?->academicYear?->name ?? '—' }}</div>
</div>

<div class="row">
    <div class="row-label">Method</div>
    <div class="row-value">{{ str_replace('_', ' ', ucfirst($payment->payment_method)) }}</div>
</div>

@if($payment->notes)
<div class="row">
    <div class="row-label">Notes</div>
    <div class="row-value">{{ $payment->notes }}</div>
</div>
@endif

{{-- ── AMOUNT ── --}}
<div class="amount-block">
    <div class="amount-label">Amount Paid</div>
    <div class="amount-value">{{ $school->currency() }} {{ number_format($payment->amount, 2) }}</div>
</div>

{{-- ── SIGNATURE ── --}}
<div class="sig-area">
    <div class="sig-line"></div>
    <div class="sig-label">Cashier: {{ $payment->recordedBy?->name ?? '—' }}</div>
</div>

<div class="double mt3"></div>

{{-- ── FOOTER ── --}}
<div class="footer">
    <div class="thank-you">Thank You!</div>
    <div>Keep this receipt for your records.</div>
    <div class="mt1">Printed: {{ now()->format('d/m/Y H:i') }}</div>
</div>

</body>
</html>
