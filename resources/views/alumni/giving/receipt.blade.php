<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $donation->receipt_number }}</title>
    <style>
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; color: #0f172a; background: #f8fafc; margin: 0; padding: 24px; }
        .sheet { max-width: 520px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 28px; }
        h1 { font-size: 18px; margin: 0; } .muted { color: #64748b; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 14px; }
        td { padding: 8px 0; border-bottom: 1px solid #f1f5f9; } td:last-child { text-align: right; font-weight: 600; }
        .total { font-size: 22px; font-weight: 800; margin-top: 20px; text-align: right; }
        .thanks { margin-top: 16px; font-size: 14px; color: #047857; }
        .actions { max-width: 520px; margin: 16px auto 0; display: flex; justify-content: space-between; font-size: 14px; }
        a { color: #059669; } @media print { .actions { display: none; } body { background: #fff; } .sheet { border: 0; } }
    </style>
</head>
<body>
<div class="sheet">
    <h1>{{ $association }}</h1>
    <p class="muted">{{ $school->name }} · Donation receipt</p>
    <table>
        <tr><td>Receipt no.</td><td>{{ $donation->receipt_number }}</td></tr>
        <tr><td>Date</td><td>{{ $donation->paid_at?->format('d M Y, g:i A') }}</td></tr>
        <tr><td>Received from</td><td>{{ $alumni->full_name }}</td></tr>
        <tr><td>Year group</td><td>Class of {{ $alumni->graduation_year }}</td></tr>
        <tr><td>Project</td><td>{{ $donation->project?->title }}</td></tr>
        <tr><td>Method</td><td>{{ $donation->methodLabel() }}@if($donation->channel) ({{ str_replace('_', ' ', $donation->channel) }})@endif</td></tr>
        @if($donation->reference)<tr><td>Reference</td><td>{{ $donation->reference }}</td></tr>@endif
    </table>
    <p class="total">{{ school_currency() }} {{ number_format($donation->amount, 2) }}</p>
    <p class="thanks">Thank you for giving back to your school.</p>
</div>
<div class="actions">
    <a href="{{ route('alumni.giving', $school->slug) }}">← Back to giving</a>
    <a href="#" onclick="window.print(); return false;">Print</a>
</div>
</body>
</html>
