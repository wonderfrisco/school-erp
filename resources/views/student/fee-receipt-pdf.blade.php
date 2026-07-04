<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1e293b; width: 80mm; }
  .wrap { padding: 6mm; }
  .center { text-align: center; }
  .sep { border-top: 1px dashed #cbd5e1; margin: 4mm 0; }
  .row { display: flex; justify-content: space-between; margin-bottom: 2px; }
  table { width: 100%; border-collapse: collapse; }
  table td { padding: 2px 0; vertical-align: top; }
  .label { color: #64748b; font-size: 9px; }
  .val { font-weight: 700; text-align: right; }
  .total-row td { border-top: 1.5px solid #1e293b; padding-top: 4px; font-weight: 700; font-size: 12px; }
</style>
</head>
<body>
@include('partials.pdf-watermark')
<div class="wrap">
    {{-- Header --}}
    <div class="center" style="margin-bottom:4mm">
        <p style="font-size:13px;font-weight:700">{{ $school->name ?? 'School' }}</p>
        <p style="font-size:8px;color:#64748b;margin-top:2px">Online Fee Payment Receipt</p>
    </div>

    <div class="sep"></div>

    {{-- Receipt info --}}
    <table>
        <tr><td class="label">Receipt No.</td><td class="val">{{ $payment->receipt_number }}</td></tr>
        <tr><td class="label">Date</td><td class="val">{{ $payment->paid_at?->format('d M Y, H:i') }}</td></tr>
        <tr><td class="label">Reference</td><td class="val" style="font-size:8px">{{ $payment->reference }}</td></tr>
        <tr><td class="label">Gateway</td><td class="val">{{ ucfirst($payment->gateway) }} ({{ ucfirst($payment->channel ?? 'online') }})</td></tr>
    </table>

    <div class="sep"></div>

    {{-- Student info --}}
    <table>
        <tr><td class="label">Student</td><td class="val">{{ $student->full_name }}</td></tr>
        <tr><td class="label">Index No.</td><td class="val">{{ $student->index_number }}</td></tr>
        @if($student->class)<tr><td class="label">Class</td><td class="val">{{ $student->class->name }}</td></tr>@endif
    </table>

    <div class="sep"></div>

    {{-- Allocation breakdown --}}
    @if($allocations->isNotEmpty())
    <p style="font-size:8px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:3px">Payment Applied To</p>
    <table>
        @foreach($allocations as $a)
        <tr>
            <td style="font-size:9px">{{ $a->category?->name ?? 'Fee Payment' }}</td>
            <td class="val">{{ school_currency() }} {{ number_format($a->amount, 2) }}</td>
        </tr>
        @endforeach
    </table>
    <div class="sep"></div>
    @endif

    {{-- Total --}}
    <table>
        <tr class="total-row">
            <td>TOTAL PAID</td>
            <td class="val">{{ school_currency() }} {{ number_format($payment->amount, 2) }}</td>
        </tr>
    </table>

    <div class="sep"></div>

    <div class="center" style="margin-top:3mm">
        <p style="font-size:8px;color:#94a3b8">This is a computer-generated receipt.</p>
        <p style="font-size:8px;color:#94a3b8">{{ $school->name }} &middot; {{ now()->format('d M Y') }}</p>
    </div>
</div>
</body>
</html>
