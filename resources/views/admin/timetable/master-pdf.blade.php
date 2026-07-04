<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { size: A4 landscape; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 7px; color: #1e293b; }
  .tbl { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
  .tbl th { background: #2563eb; color: #fff; font-size: 6.5px; text-transform: uppercase; padding: 4px 3px; text-align: center; }
  .tbl td { padding: 2px 3px; border: 0.5px solid #e2e8f0; text-align: center; font-size: 6.5px; }
  .tbl .period-cell { background: #f8fafc; text-align: left; font-weight: 700; }
  .class-title { font-size: 9px; font-weight: 700; color: #1e40af; margin-bottom: 3px; }
</style>
</head>
<body>
@include('partials.pdf-watermark')
@php $hasLogo = !empty($school->logo) && file_exists($school->logo_path); $logoSrc = $hasLogo ? 'data:'.mime_content_type($school->logo_path).';base64,'.base64_encode(file_get_contents($school->logo_path)) : null; @endphp
<table style="width:100%;border-collapse:collapse"><tr><td style="padding:8mm 10mm">
    <table style="width:100%;margin-bottom:8px">
      <tr>
        <td>@if($hasLogo)<img src="{{ $logoSrc }}" style="height:24px;margin-right:6px;vertical-align:middle">@endif<span style="font-size:12px;font-weight:bold">{{ $school->name }}</span></td>
        <td style="text-align:right"><span style="font-size:11px;font-weight:bold;color:#2563eb">Master Timetable</span><br><span style="font-size:7px;color:#94a3b8">{{ now()->format('d M Y') }}</span></td>
      </tr>
    </table>
    <div style="height:1.5px;background:#2563eb;margin-bottom:8px"></div>

    @foreach($classes as $class)
    @php $classSlots = $allSlots->where('class_id', $class->id)->groupBy(fn($s) => $s->period_id.'-'.$s->day); @endphp
    @if($classSlots->isNotEmpty())
    <div class="class-title">{{ $class->name }}</div>
    <table class="tbl">
      <thead><tr><th style="text-align:left;width:10%">Period</th>@foreach($days as $d)<th>{{ substr(ucfirst($d),0,3) }}</th>@endforeach</tr></thead>
      <tbody>
        @foreach($periods as $p)
        <tr>
          <td class="period-cell">{{ $p->name }}</td>
          @foreach($days as $d)
          @php $s = $classSlots->get($p->id.'-'.$d)?->first(); @endphp
          <td>{{ $s?->subject?->name ?? '' }}</td>
          @endforeach
        </tr>
        @endforeach
      </tbody>
    </table>
    @endif
    @endforeach

    <div style="text-align:right;font-size:6px;color:#94a3b8;margin-top:6px">{{ $school->name }} &middot; Master Timetable</div>
</td></tr></table>
</body>
</html>
