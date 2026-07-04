<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { size: A4 landscape; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1e293b; }
</style>
</head>
<body>
@include('partials.pdf-watermark')
@php
    $hasLogo = !empty($school->logo) && file_exists($school->logo_path);
    if ($hasLogo) {
        $logoMime = mime_content_type($school->logo_path);
        $logoSrc  = 'data:' . $logoMime . ';base64,' . base64_encode(file_get_contents($school->logo_path));
    } else {
        $logoSrc = null;
    }
@endphp

<table style="width:100%;border-collapse:collapse">
  <tr>
    <td style="padding:14mm 14mm 8mm">

      {{-- Header --}}
      <table style="width:100%;margin-bottom:10px">
        <tr>
          <td style="vertical-align:middle">
            @if($hasLogo)
            <img src="{{ $logoSrc }}" alt="" style="height:14mm;width:auto;vertical-align:middle;margin-right:8px">
            @endif
            <span style="vertical-align:middle">
              <div style="font-size:17px;font-weight:700;color:#059669">{{ $school->name }}</div>
              <div style="font-size:11px;font-weight:600;color:#1e293b;margin-top:2px">Finance — Payments Register</div>
              <div style="font-size:9px;color:#64748b;margin-top:1px">
                  {{ $term?->name ?? 'All Terms' }}
                  @if(request('search')) &nbsp;·&nbsp; Search: "{{ request('search') }}" @endif
                  @if(request('method')) &nbsp;·&nbsp; Method: {{ request('method') }} @endif
                  @if(request('status')) &nbsp;·&nbsp; {{ ucfirst(request('status')) }} only @endif
                  &nbsp;·&nbsp; Generated {{ now()->format('d M Y, h:i A') }}
              </div>
            </span>
          </td>
          <td style="text-align:right;vertical-align:top">
            <div style="display:inline-block;background:#059669;color:#fff;padding:5px 14px;border-radius:20px;font-size:9px;font-weight:700;letter-spacing:.05em">
              PAYMENTS REPORT
            </div>
            <div style="margin-top:6px;font-size:9px;color:#64748b">{{ $payments->count() }} {{ Str::plural('record', $payments->count()) }}</div>
          </td>
        </tr>
      </table>

      {{-- Summary chips --}}
      <table style="width:100%;margin-bottom:12px">
        <tr>
          <td style="width:33%">
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:8px 12px">
              <div style="font-size:8px;font-weight:700;color:#059669;text-transform:uppercase;letter-spacing:.05em">Total Income</div>
              <div style="font-size:14px;font-weight:800;color:#059669;margin-top:2px">{{ school_currency() }} {{ number_format($payments->sum('amount'), 2) }}</div>
            </div>
          </td>
          <td style="width:33%;padding-left:8px">
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px">
              <div style="font-size:8px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em">Cash</div>
              <div style="font-size:14px;font-weight:800;color:#1e293b;margin-top:2px">{{ school_currency() }} {{ number_format($payments->where('payment_method','cash')->sum('amount'), 2) }}</div>
            </div>
          </td>
          <td style="width:33%;padding-left:8px">
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px">
              <div style="font-size:8px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em">Mobile / Bank / Other</div>
              <div style="font-size:14px;font-weight:800;color:#1e293b;margin-top:2px">{{ school_currency() }} {{ number_format($payments->whereNotIn('payment_method',['cash'])->sum('amount'), 2) }}</div>
            </div>
          </td>
        </tr>
      </table>

      {{-- Table --}}
      <table style="width:100%;border-collapse:collapse;font-size:9px">
        <thead>
          <tr style="background:#059669;color:#fff">
            <th style="padding:6px 8px;text-align:left;font-weight:700">#</th>
            <th style="padding:6px 8px;text-align:left;font-weight:700">Date</th>
            <th style="padding:6px 8px;text-align:left;font-weight:700">Receipt No.</th>
            <th style="padding:6px 8px;text-align:left;font-weight:700">Student</th>
            <th style="padding:6px 8px;text-align:left;font-weight:700">Payer</th>
            <th style="padding:6px 8px;text-align:left;font-weight:700">Category</th>
            <th style="padding:6px 8px;text-align:left;font-weight:700">Method</th>
            <th style="padding:6px 8px;text-align:right;font-weight:700">Amount ({{ school_currency() }})</th>
          </tr>
        </thead>
        <tbody>
          @foreach($payments as $i => $p)
          <tr style="background:{{ $i % 2 === 0 ? '#f8fafc' : '#fff' }};border-bottom:1px solid #e2e8f0">
            <td style="padding:5px 8px;color:#94a3b8">{{ $i + 1 }}</td>
            <td style="padding:5px 8px">{{ $p->payment_date?->format('d/m/Y') }}</td>
            <td style="padding:5px 8px;font-family:monospace;font-size:8px">{{ $p->receipt_number }}</td>
            <td style="padding:5px 8px">{{ $p->student?->full_name ?? '—' }}</td>
            <td style="padding:5px 8px;font-weight:600">{{ $p->payer_name }}</td>
            <td style="padding:5px 8px;color:#475569">{{ $p->category?->name ?? '—' }}</td>
            <td style="padding:5px 8px">
              <span style="background:#d1fae5;color:#059669;padding:2px 7px;border-radius:20px;font-weight:700;font-size:8px">
                {{ \App\Models\FinancePayment::PAYMENT_METHODS[$p->payment_method] ?? $p->payment_method }}
              </span>
            </td>
            <td style="padding:5px 8px;text-align:right;font-weight:700;color:#059669">{{ number_format($p->amount, 2) }}</td>
          </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr style="background:#d1fae5;border-top:2px solid #059669">
            <td colspan="7" style="padding:7px 8px;font-weight:700;font-size:10px;text-align:right;color:#059669">TOTAL</td>
            <td style="padding:7px 8px;text-align:right;font-weight:800;font-size:11px;color:#059669">
              {{ number_format($payments->sum('amount'), 2) }}
            </td>
          </tr>
        </tfoot>
      </table>

      @if($payments->isEmpty())
      <div style="text-align:center;padding:30px;color:#94a3b8;font-size:11px">No payments recorded for this term.</div>
      @endif

      {{-- Footer --}}
      <div style="margin-top:14px;text-align:center;font-size:8px;color:#94a3b8;border-top:1px solid #e2e8f0;padding-top:6px">
        {{ $school->name }} &nbsp;·&nbsp; {{ $term?->name ?? 'All Terms' }} &nbsp;·&nbsp; Printed {{ now()->format('d M Y') }} &nbsp;·&nbsp; Confidential
      </div>

    </td>
  </tr>
</table>

{{-- Logo watermark (position:fixed — placed after table so it doesn't push content) --}}
@if($hasLogo)
<div style="position:fixed;top:20%;left:0;right:0;text-align:center;z-index:-1">
    <img src="{{ $logoSrc }}" alt="" style="width:130mm;opacity:0.07">
</div>
@endif
</body>
</html>
