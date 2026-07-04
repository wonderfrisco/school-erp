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
              <div style="font-size:17px;font-weight:700;color:#dc2626">{{ $school->name }}</div>
              <div style="font-size:11px;font-weight:600;color:#1e293b;margin-top:2px">Finance — Expenses Register</div>
              <div style="font-size:9px;color:#64748b;margin-top:1px">
                  {{ $term?->name ?? 'All Terms' }}
                  @if(request('exp_search')) &nbsp;·&nbsp; Search: "{{ request('exp_search') }}" @endif
                  @if(request('exp_method')) &nbsp;·&nbsp; Method: {{ request('exp_method') }} @endif
                  &nbsp;·&nbsp; Generated {{ now()->format('d M Y, h:i A') }}
              </div>
            </span>
          </td>
          <td style="text-align:right;vertical-align:top">
            <div style="display:inline-block;background:#dc2626;color:#fff;padding:5px 14px;border-radius:20px;font-size:9px;font-weight:700;letter-spacing:.05em">
              EXPENSES REPORT
            </div>
            <div style="margin-top:6px;font-size:9px;color:#64748b">{{ $expenses->count() }} {{ Str::plural('record', $expenses->count()) }}</div>
          </td>
        </tr>
      </table>

      {{-- Summary chips --}}
      <table style="width:100%;margin-bottom:12px">
        <tr>
          <td style="width:33%">
            <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:8px 12px">
              <div style="font-size:8px;font-weight:700;color:#dc2626;text-transform:uppercase;letter-spacing:.05em">Total Expenses</div>
              <div style="font-size:14px;font-weight:800;color:#dc2626;margin-top:2px">{{ school_currency() }} {{ number_format($expenses->sum('amount'), 2) }}</div>
            </div>
          </td>
          <td style="width:33%;padding-left:8px">
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px">
              <div style="font-size:8px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em">Cash</div>
              <div style="font-size:14px;font-weight:800;color:#1e293b;margin-top:2px">{{ school_currency() }} {{ number_format($expenses->where('payment_method','cash')->sum('amount'), 2) }}</div>
            </div>
          </td>
          <td style="width:33%;padding-left:8px">
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px">
              <div style="font-size:8px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em">Mobile / Bank / Other</div>
              <div style="font-size:14px;font-weight:800;color:#1e293b;margin-top:2px">{{ school_currency() }} {{ number_format($expenses->whereNotIn('payment_method',['cash'])->sum('amount'), 2) }}</div>
            </div>
          </td>
        </tr>
      </table>

      {{-- Table --}}
      <table style="width:100%;border-collapse:collapse;font-size:9px">
        <thead>
          <tr style="background:#dc2626;color:#fff">
            <th style="padding:6px 8px;text-align:left;font-weight:700">#</th>
            <th style="padding:6px 8px;text-align:left;font-weight:700">Date</th>
            <th style="padding:6px 8px;text-align:left;font-weight:700">Description</th>
            <th style="padding:6px 8px;text-align:left;font-weight:700">Category</th>
            <th style="padding:6px 8px;text-align:left;font-weight:700">Method</th>
            <th style="padding:6px 8px;text-align:right;font-weight:700">Amount ({{ school_currency() }})</th>
            <th style="padding:6px 8px;text-align:left;font-weight:700">Recorded By</th>
          </tr>
        </thead>
        <tbody>
          @foreach($expenses as $i => $e)
          <tr style="background:{{ $i % 2 === 0 ? '#fef2f2' : '#fff' }};border-bottom:1px solid #e2e8f0">
            <td style="padding:5px 8px;color:#94a3b8">{{ $i + 1 }}</td>
            <td style="padding:5px 8px">{{ $e->expense_date?->format('d/m/Y') }}</td>
            <td style="padding:5px 8px;font-weight:600">{{ Str::limit($e->description, 60) }}</td>
            <td style="padding:5px 8px;color:#475569">{{ $e->category?->name ?? '—' }}</td>
            <td style="padding:5px 8px">
              <span style="background:#fee2e2;color:#dc2626;padding:2px 7px;border-radius:20px;font-weight:700;font-size:8px">
                {{ \App\Models\FinancePayment::PAYMENT_METHODS[$e->payment_method] ?? $e->payment_method }}
              </span>
            </td>
            <td style="padding:5px 8px;text-align:right;font-weight:700;color:#dc2626">{{ number_format($e->amount, 2) }}</td>
            <td style="padding:5px 8px;color:#64748b;font-size:8px">{{ $e->recordedBy?->name ?? '—' }}</td>
          </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr style="background:#fecaca;border-top:2px solid #dc2626">
            <td colspan="5" style="padding:7px 8px;font-weight:700;font-size:10px;text-align:right;color:#dc2626">TOTAL</td>
            <td style="padding:7px 8px;text-align:right;font-weight:800;font-size:11px;color:#dc2626">
              {{ number_format($expenses->sum('amount'), 2) }}
            </td>
            <td></td>
          </tr>
        </tfoot>
      </table>

      @if($expenses->isEmpty())
      <div style="text-align:center;padding:30px;color:#94a3b8;font-size:11px">No expenses recorded for this term.</div>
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
