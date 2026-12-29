{{-- Printable receipt. Needs: $school, $association, $number, $kind, $rows (label => value), $amount, $back, $backLabel, optional $thanks. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $number }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}
        body{font-family:'Inter',system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#0f1a14;background:#f6f7f5;margin:0;padding:28px 16px}
        .bar{max-width:560px;margin:0 auto 14px;display:flex;justify-content:space-between;align-items:center;gap:10px}
        .bar a,.bar button{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 14px;border-radius:11px;font:700 13.5px inherit;font-family:inherit;text-decoration:none;cursor:pointer}
        .back{color:#3d4a43;background:#fff;border:1px solid #e7ebe8}
        .print{color:#fff;background:#047857;border:0;box-shadow:0 6px 16px -8px rgba(4,120,87,.7)}
        svg{width:16px;height:16px}
        .sheet{max-width:560px;margin:0 auto;background:#fff;border:1px solid #e7ebe8;border-radius:20px;overflow:hidden;box-shadow:0 1px 2px rgba(16,24,20,.04),0 10px 30px -12px rgba(16,24,20,.12)}
        .head{padding:26px 28px;color:#fff;background:linear-gradient(135deg,#064e3b 0%,#047857 55%,#0d9488 100%)}
        .head small{display:block;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#a7f3d0}
        .head h1{font-size:20px;font-weight:900;letter-spacing:-.02em;margin:4px 0 2px}
        .head p{margin:0;font-size:13px;color:#d1fae5}
        .paid{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:20px 28px;border-bottom:1px dashed #dfe5e1}
        .paid span{font-size:12.5px;font-weight:600;color:#6b7770}
        .paid b{display:block;font-size:30px;font-weight:900;letter-spacing:-.03em;font-variant-numeric:tabular-nums}
        .stamp{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:99px;background:#e7f6ef;color:#065f46;font-size:12px;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
        table{width:100%;border-collapse:collapse;font-size:14px}
        td{padding:11px 28px;border-bottom:1px solid #f0f3f1;vertical-align:top}
        td:first-child{color:#6b7770;width:42%}
        td:last-child{text-align:right;font-weight:600;word-break:break-word}
        tr:last-child td{border-bottom:0}
        .thanks{margin:0;padding:16px 28px 22px;font-size:14px;font-weight:600;color:#047857;border-top:1px solid #f0f3f1}
        .foot{max-width:560px;margin:12px auto 0;text-align:center;font-size:11.5px;color:#9aa59f}
        @media print{body{background:#fff;padding:0}.bar{display:none}.sheet{border:1px solid #ddd;box-shadow:none}.head{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
    </style>
</head>
<body>
<div class="bar">
    <a href="{{ $back }}" class="back"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>{{ $backLabel }}</a>
    <button type="button" class="print" onclick="window.print()"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>Print</button>
</div>
<div class="sheet">
    <div class="head">
        <small>{{ $kind }}</small>
        <h1>{{ $association }}</h1>
        <p>{{ $school->name }}</p>
    </div>
    <div class="paid">
        <div><span>Amount received</span><b>{{ school_currency() }} {{ number_format($amount, 2) }}</b></div>
        <span class="stamp"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Paid</span>
    </div>
    <table>
        @foreach($rows as $label => $value)
            @if(filled($value))<tr><td>{{ $label }}</td><td>{{ $value }}</td></tr>@endif
        @endforeach
    </table>
    @if(! empty($thanks))<p class="thanks">{{ $thanks }}</p>@endif
</div>
<p class="foot">Receipt {{ $number }} · issued {{ now()->format('d M Y') }}</p>
</body>
</html>
