<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { size: A4 landscape; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1e293b; }
  .tbl { width: 100%; border-collapse: collapse; }
  .tbl th { background: #059669; color: #fff; font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.5px; padding: 7px 8px; text-align: left; }
  .tbl td { padding: 6px 8px; border-bottom: 1px solid #f1f5f9; vertical-align: top; font-size: 8.5px; }
  .tbl tr:nth-child(even) td { background: #f8fafc; }
  .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 7px; font-weight: 700; letter-spacing: 0.3px; }
  .badge-green { background: #d1fae5; color: #065f46; }
  .badge-red { background: #fee2e2; color: #991b1b; }
  .badge-orange { background: #ffedd5; color: #9a3412; }
  .badge-blue { background: #dbeafe; color: #1e40af; }
  .badge-indigo { background: #e0e7ff; color: #3730a3; }
  .badge-gray { background: #f1f5f9; color: #475569; }
  .change-old { color: #ef4444; text-decoration: line-through; font-size: 7.5px; }
  .change-new { color: #059669; font-weight: 700; font-size: 7.5px; }
  .change-arrow { color: #94a3b8; }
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

    $badgeMap = [
        'finance.payment_recorded' => ['Payment Recorded', 'green'],
        'finance.payment_voided'   => ['Payment Voided', 'red'],
        'finance.bulk_void'        => ['Bulk Void', 'red'],
        'finance.expense_recorded' => ['Expense Recorded', 'orange'],
        'finance.expense_updated'  => ['Expense Updated', 'blue'],
        'finance.expense_deleted'  => ['Expense Deleted', 'red'],
        'finance.online_payment'   => ['Online Payment', 'indigo'],
        'finance.category_created' => ['Category Created', 'gray'],
        'finance.category_updated' => ['Category Updated', 'gray'],
        'finance.category_toggled' => ['Category Toggled', 'gray'],
        'finance.category_deleted' => ['Category Deleted', 'red'],
        'finance.fee_schedule_created' => ['Schedule Created', 'green'],
        'finance.fee_schedule_updated' => ['Schedule Updated', 'blue'],
        'finance.fee_schedule_deleted' => ['Schedule Deleted', 'red'],
        'finance.fee_schedule_copied'  => ['Schedule Copied', 'blue'],
        'finance.fee_category_created' => ['Fee Cat. Created', 'green'],
        'finance.fee_category_updated' => ['Fee Cat. Updated', 'blue'],
        'finance.fee_category_toggled' => ['Fee Cat. Toggled', 'gray'],
        'finance.fee_category_deleted' => ['Fee Cat. Deleted', 'red'],
        'finance.receipt_viewed'       => ['Receipt Viewed', 'gray'],
    ];

    $currency = school_currency();
@endphp

<table style="width:100%;border-collapse:collapse">
  <tr>
    <td style="padding:12mm 14mm 8mm">

      {{-- Header --}}
      <table style="width:100%;margin-bottom:12px">
        <tr>
          <td style="vertical-align:middle">
            @if($hasLogo)
            <img src="{{ $logoSrc }}" style="height:32px;margin-right:8px;vertical-align:middle">
            @endif
            <span style="font-size:14px;font-weight:bold;color:#0f172a">{{ $school->name ?? 'School' }}</span>
          </td>
          <td style="text-align:right;vertical-align:middle">
            <div style="font-size:13px;font-weight:bold;color:#059669">Finance Activity Log</div>
            <div style="font-size:8px;color:#94a3b8;margin-top:2px">
              Generated: {{ now()->format('d M Y, H:i') }} &middot; {{ $logs->count() }} records
              @if(request('action'))<br>Filter: {{ $badgeMap[request('action')][0] ?? request('action') }}@endif
              @if(request('from') || request('to'))<br>Period: {{ request('from', '...') }} to {{ request('to', '...') }}@endif
            </div>
          </td>
        </tr>
      </table>

      <div style="height:2px;background:linear-gradient(to right,#059669,#10b981,#6ee7b7);margin-bottom:10px;border-radius:1px"></div>

      {{-- Table --}}
      <table class="tbl">
        <thead>
          <tr>
            <th style="width:4%">#</th>
            <th style="width:12%">Date & Time</th>
            <th style="width:14%">Action</th>
            <th style="width:10%">User</th>
            <th style="width:28%">Description</th>
            <th style="width:32%">Details</th>
          </tr>
        </thead>
        <tbody>
          @foreach($logs as $i => $log)
          @php
              $badge = $badgeMap[$log->action] ?? [Str::title(str_replace(['finance.', '_'], ['', ' '], $log->action)), 'gray'];
              $new = $log->new_values ?? [];
              $old = $log->old_values ?? [];
              $vals = !empty($new) ? $new : $old;

              $fieldLabels = [
                  'amount' => 'Amount', 'description' => 'Description', 'method' => 'Method',
                  'payment_method' => 'Method', 'receipt' => 'Receipt', 'receipt_number' => 'Receipt',
                  'payer' => 'Payer', 'payer_name' => 'Payer', 'student' => 'Student',
                  'reason' => 'Reason', 'void_reason' => 'Reason', 'name' => 'Name',
                  'gateway' => 'Gateway', 'channel' => 'Channel', 'category' => 'Category',
                  'count' => 'Count', 'from' => 'From', 'to' => 'To',
              ];
              $methods = \App\Models\FinancePayment::PAYMENT_METHODS;
              $parts = [];
              foreach ($vals as $k => $v) {
                  if (str_starts_with($k, '_') || in_array($k, ['student_id', 'finance_category_id', 'fee_category_id', 'ids'])) continue;
                  $label = $fieldLabels[$k] ?? null;
                  if (!$label) continue;
                  $fmtVal = is_array($v) ? json_encode($v) : (string) $v;
                  if ($k === 'amount' && is_numeric($v)) $fmtVal = $currency . ' ' . number_format((float)$v, 2);
                  if (in_array($k, ['payment_method', 'method']) && !is_array($v)) $fmtVal = $methods[$v] ?? ucfirst(str_replace('_', ' ', $v));
                  if (isset($old[$k]) && isset($new[$k]) && $old[$k] !== $new[$k]) {
                      $oldFmt = (string) $old[$k];
                      if ($k === 'amount' && is_numeric($old[$k])) $oldFmt = $currency . ' ' . number_format((float)$old[$k], 2);
                      if (in_array($k, ['payment_method', 'method']) && !is_array($old[$k])) $oldFmt = $methods[$old[$k]] ?? ucfirst(str_replace('_', ' ', $old[$k]));
                      $parts[] = '<b>' . $label . ':</b> <span class="change-old">' . e($oldFmt) . '</span> <span class="change-arrow">→</span> <span class="change-new">' . e($fmtVal) . '</span>';
                  } else {
                      $parts[] = '<b>' . $label . ':</b> ' . e($fmtVal);
                  }
              }
              $detailsHtml = implode('<br>', $parts);
          @endphp
          <tr>
            <td style="text-align:center;color:#94a3b8;font-size:7.5px">{{ $i + 1 }}</td>
            <td>
              <div>{{ $log->created_at->format('d M Y') }}</div>
              <div style="color:#94a3b8;font-size:7.5px">{{ $log->created_at->format('H:i:s') }}</div>
            </td>
            <td><span class="badge badge-{{ $badge[1] }}">{{ $badge[0] }}</span></td>
            <td>{{ $log->user?->name ?? 'System' }}</td>
            <td>{{ $log->description ?? '' }}</td>
            <td style="font-size:7.5px;color:#475569">{!! $detailsHtml !!}</td>
          </tr>
          @endforeach
        </tbody>
      </table>

      {{-- Footer --}}
      <table style="width:100%;margin-top:12px">
        <tr>
          <td style="font-size:7px;color:#94a3b8">{{ $school->name }} &mdash; Confidential Finance Audit Trail</td>
          <td style="text-align:right;font-size:7px;color:#94a3b8">{{ $logs->count() }} records &middot; Page 1</td>
        </tr>
      </table>

    </td>
  </tr>
</table>
</body>
</html>
