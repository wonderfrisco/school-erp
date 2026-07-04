<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { size: A4 landscape; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1e293b; }
  .tbl { width: 100%; border-collapse: collapse; }
  .tbl th { background: #059669; color: #fff; font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.5px; padding: 6px 8px; text-align: left; }
  .tbl td { padding: 5px 8px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
  .tbl tr:nth-child(even) td { background: #f8fafc; }
  .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 7px; font-weight: 700; }
</style>
</head>
<body>
@include('partials.pdf-watermark')
@php
    $hasLogo = !empty($school->logo) && file_exists($school->logo_path);
    $logoSrc = $hasLogo ? 'data:' . mime_content_type($school->logo_path) . ';base64,' . base64_encode(file_get_contents($school->logo_path)) : null;
@endphp
<table style="width:100%;border-collapse:collapse">
  <tr><td style="padding:12mm 14mm 8mm">

    <table style="width:100%;margin-bottom:10px">
      <tr>
        <td style="vertical-align:middle">
          @if($hasLogo)<img src="{{ $logoSrc }}" style="height:32px;margin-right:8px;vertical-align:middle">@endif
          <span style="font-size:14px;font-weight:bold">{{ $school->name ?? 'School' }}</span>
        </td>
        <td style="text-align:right">
          <div style="font-size:13px;font-weight:bold;color:#059669">Clinic Visit Report</div>
          <div style="font-size:8px;color:#94a3b8">Generated: {{ now()->format('d M Y, H:i') }} &middot; {{ $visits->count() }} records</div>
        </td>
      </tr>
    </table>
    <div style="height:2px;background:linear-gradient(to right,#059669,#10b981);margin-bottom:10px"></div>

    <table class="tbl">
      <thead><tr>
        <th style="width:4%">#</th><th style="width:10%">Date</th><th style="width:16%">Student</th>
        <th style="width:10%">Class</th><th style="width:8%">Type</th><th style="width:18%">Complaint</th>
        <th style="width:14%">Diagnosis</th><th style="width:10%">Status</th><th style="width:10%">Attended By</th>
      </tr></thead>
      <tbody>
        @foreach($visits as $i => $v)
        <tr>
          <td style="text-align:center;color:#94a3b8">{{ $i + 1 }}</td>
          <td>{{ $v->visit_date->format('d M Y') }}</td>
          <td style="font-weight:600">{{ $v->student?->full_name }}</td>
          <td>{{ $v->student?->class?->name }}</td>
          <td>{{ $v->visitTypeLabel() }}</td>
          <td>{{ Str::limit($v->complaint, 60) }}</td>
          <td>{{ Str::limit($v->diagnosis, 50) }}</td>
          <td>{{ $v->statusLabel() }}</td>
          <td>{{ $v->attendingStaff?->full_name ?? $v->attended_by_name }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>

    <table style="width:100%;margin-top:10px">
      <tr>
        <td style="font-size:7px;color:#94a3b8">{{ $school->name }} &mdash; Confidential Medical Records</td>
        <td style="text-align:right;font-size:7px;color:#94a3b8">{{ $visits->count() }} records</td>
      </tr>
    </table>

  </td></tr>
</table>
</body>
</html>
