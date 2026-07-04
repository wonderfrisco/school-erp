<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { size: A4 landscape; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1e293b; }
  .tbl { width: 100%; border-collapse: collapse; }
  .tbl th { background: #2563eb; color: #fff; font-size: 8px; text-transform: uppercase; padding: 6px 8px; text-align: left; }
  .tbl td { padding: 5px 8px; border: 0.5px solid #e2e8f0; vertical-align: top; }
  .day-row td { background: #f1f5f9; font-weight: 700; font-size: 10px; }
</style>
</head>
<body>
@include('partials.pdf-watermark')
@php $hasLogo = !empty($school->logo) && file_exists($school->logo_path); $logoSrc = $hasLogo ? 'data:'.mime_content_type($school->logo_path).';base64,'.base64_encode(file_get_contents($school->logo_path)) : null; @endphp
<table style="width:100%;border-collapse:collapse"><tr><td style="padding:10mm 12mm">
    <table style="width:100%;margin-bottom:10px"><tr>
        <td>@if($hasLogo)<img src="{{ $logoSrc }}" style="height:30px;margin-right:8px;vertical-align:middle">@endif<span style="font-size:14px;font-weight:bold">{{ $school->name }}</span></td>
        <td style="text-align:right"><span style="font-size:13px;font-weight:bold;color:#2563eb">{{ $schedule->name }}</span><br><span style="font-size:8px;color:#94a3b8">{{ $schedule->start_date->format('d M') }} – {{ $schedule->end_date->format('d M Y') }}</span></td>
    </tr></table>
    <div style="height:2px;background:#2563eb;margin-bottom:10px"></div>

    <table class="tbl">
        <thead><tr><th style="width:18%">Date</th><th style="width:22%">Subject</th><th style="width:12%">Time</th><th style="width:20%">Classes</th><th style="width:14%">Room</th><th style="width:14%">Invigilator</th></tr></thead>
        <tbody>
        @php $grouped = $slots->groupBy(fn($s) => $s->exam_date->format('Y-m-d')); @endphp
        @foreach($grouped as $date => $daySlots)
        <tr class="day-row"><td colspan="6">{{ \Carbon\Carbon::parse($date)->format('l, d F Y') }}</td></tr>
        @foreach($daySlots as $s)
        <tr>
            <td>{{ $s->exam_date->format('d M Y') }}</td>
            <td style="font-weight:700">{{ $s->subject?->name }}</td>
            <td>{{ $s->timeRange() }}</td>
            <td>{{ $s->classes->pluck('name')->implode(', ') }}</td>
            <td>{{ $s->room?->name ?? '—' }}</td>
            <td>{{ $s->invigilator?->name ?? '—' }}</td>
        </tr>
        @endforeach
        @endforeach
        </tbody>
    </table>
    <div style="text-align:right;font-size:7px;color:#94a3b8;margin-top:8px">{{ $school->name }} &middot; {{ $schedule->name }}</div>
</td></tr></table>
</body>
</html>
