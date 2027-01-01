@php
    $cur = $school?->currency() ?? 'GHS';
    $money = fn ($v) => $cur.' '.number_format((float) $v, 2);
    $methods = \App\Models\BookBorrowing::FINE_METHODS;
    $reason = match (true) {
        $b->condition_at_return === 'lost' => 'Lost book (replacement)',
        $b->condition_at_return === 'damaged' => 'Damaged book',
        default => 'Late return',
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Library receipt {{ $b->fine_receipt_number }}</title>
<style>
*{box-sizing:border-box}
body{font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#0f172a;margin:0;background:#f1f5f9;font-size:13px}
.page{max-width:520px;margin:24px auto;background:#fff;padding:28px 30px;border-radius:14px;box-shadow:0 10px 30px -12px rgba(15,23,42,.25)}
h1{font-size:18px;margin:0}.muted{color:#64748b}
.top{display:flex;justify-content:space-between;gap:16px;border-bottom:2px solid #0f172a;padding-bottom:12px;margin-bottom:14px}
.amt{font-size:30px;font-weight:800;letter-spacing:-.02em;font-variant-numeric:tabular-nums;margin:6px 0 2px}
dl{display:grid;grid-template-columns:130px 1fr;gap:7px 10px;margin:16px 0}dt{color:#64748b}dd{margin:0;font-weight:600}
.sign{display:flex;justify-content:space-between;gap:20px;margin-top:34px}.sign div{flex:1;border-top:1px solid #94a3b8;padding-top:5px;color:#64748b;font-size:12px}
.bar{max-width:520px;margin:16px auto 0;display:flex;justify-content:flex-end;gap:8px}
.bar button,.bar a{font:inherit;font-weight:600;padding:8px 14px;border-radius:9px;border:1px solid #cbd5e1;background:#fff;color:#0f172a;text-decoration:none;cursor:pointer}
@media print{body{background:#fff}.bar{display:none}.page{box-shadow:none;margin:0 auto;padding:0}}
</style>
</head>
<body>
<div class="bar"><a href="{{ route('admin.library.fines', ['tab' => 'collected']) }}">← Fines</a><button type="button" onclick="window.print()">Print</button></div>
<div class="page">
    <div class="top">
        <div><h1>{{ $school?->name }}</h1><div class="muted">Library · official receipt</div></div>
        <div style="text-align:right"><b>{{ $b->fine_receipt_number }}</b><div class="muted">{{ $b->fine_paid_at?->format('j F Y, g:ia') }}</div></div>
    </div>
    <div class="muted">Received from</div>
    <div style="font-size:16px;font-weight:700">{{ $b->borrower_name }}</div>
    <div class="muted">{{ $b->student ? trim(($b->student->class?->name ?? '').' · '.($b->student->index_number ?? ''), ' ·') : 'Staff' }}</div>
    <div class="amt">{{ $money($b->fine_amount) }}</div>
    <div class="muted">Library fine — {{ $reason }}</div>
    <dl>
        <dt>Book</dt><dd>{{ $b->book?->title ?? '—' }}@if($b->copy) <span class="muted">(copy {{ $b->copy->accession_number }})</span>@endif</dd>
        <dt>Due / returned</dt><dd>{{ $b->due_date?->format('d M Y') }} / {{ $b->returned_date?->format('d M Y') ?? 'not yet' }}</dd>
        <dt>Paid by</dt><dd>{{ $methods[$b->fine_payment_method] ?? ucfirst((string) $b->fine_payment_method) }}@if($b->fine_payment_reference) · Ref {{ $b->fine_payment_reference }}@endif</dd>
        <dt>Received by</dt><dd>{{ $b->finePaidByUser?->name ?? '—' }}</dd>
    </dl>
    <div class="sign"><div>Librarian</div><div>Date</div></div>
</div>
</body>
</html>
