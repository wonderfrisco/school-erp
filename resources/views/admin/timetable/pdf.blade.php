<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { size: A4 landscape; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1e293b; }
  .tbl { width: 100%; border-collapse: collapse; }
  .tbl th { background: #2563eb; color: #fff; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px; padding: 6px 8px; text-align: center; }
  .tbl td { padding: 5px 6px; border: 1px solid #e2e8f0; vertical-align: top; text-align: center; min-height: 40px; }
  .tbl .period-cell { background: #f8fafc; text-align: left; font-weight: 700; width: 12%; }
  .tbl .break-row td { background: #fef3c7; }
  .slot { background: #eff6ff; border-radius: 4px; padding: 3px 4px; }
  .slot-subject { font-weight: 700; font-size: 9px; color: #1e40af; }
  .slot-teacher { font-size: 7.5px; color: #3b82f6; margin-top: 1px; }
  .slot-room { font-size: 7px; color: #93c5fd; }
</style>
</head>
<body>
@php
    $hasLogo = !empty($school->logo) && file_exists($school->logo_path);
    $logoSrc = $hasLogo ? 'data:' . mime_content_type($school->logo_path) . ';base64,' . base64_encode(file_get_contents($school->logo_path)) : null;
@endphp
<table style="width:100%;border-collapse:collapse"><tr><td style="padding:10mm 12mm">

    <table style="width:100%;margin-bottom:10px">
      <tr>
        <td>@if($hasLogo)<img src="{{ $logoSrc }}" style="height:30px;margin-right:8px;vertical-align:middle">@endif<span style="font-size:14px;font-weight:bold">{{ $school->name }}</span></td>
        <td style="text-align:right"><span style="font-size:13px;font-weight:bold;color:#2563eb">Class Timetable — {{ $class->name }}</span><br><span style="font-size:8px;color:#94a3b8">Generated: {{ now()->format('d M Y') }}</span></td>
      </tr>
    </table>
    <div style="height:2px;background:linear-gradient(to right,#2563eb,#3b82f6);margin-bottom:8px"></div>

    <table class="tbl">
      <thead><tr>
        <th style="text-align:left;width:12%">Period</th>
        @foreach($days as $d)<th>{{ ucfirst($d) }}</th>@endforeach
      </tr></thead>
      <tbody>
        @foreach($periods as $p)
        <tr class="{{ $p->is_break ? 'break-row' : '' }}">
          <td class="period-cell">{{ $p->name }}<br><span style="font-weight:normal;font-size:7.5px;color:#94a3b8">{{ $p->timeRange() }}</span></td>
          @foreach($days as $d)
          @php $s = $slots->get($p->id.'-'.$d)?->first(); @endphp
          <td>
            @if($p->is_break)<span style="font-size:7.5px;color:#92400e">Break</span>
            @elseif($s)<div class="slot"><div class="slot-subject">{{ $s->subject?->name ?? '—' }}</div>@if($s->teacher)<div class="slot-teacher">{{ $s->teacher->name }}</div>@endif @if($s->room_)<div class="slot-room">{{ $s->room_->name }}</div>@endif</div>
            @endif
          </td>
          @endforeach
        </tr>
        @endforeach
      </tbody>
    </table>

    <div style="margin-top:8px;text-align:right;font-size:7px;color:#94a3b8">{{ $school->name }} &middot; {{ $class->name }}</div>
</td></tr></table>
</body>
</html>
