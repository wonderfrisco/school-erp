<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { size: A4 landscape; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 8px; color: #1e293b; }
  .page-break { page-break-after: always; }
  .tbl { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
  .tbl th { background: #2563eb; color: #fff; font-size: 7px; text-transform: uppercase; padding: 5px 6px; text-align: center; }
  .tbl td { padding: 4px 5px; border: 0.5px solid #e2e8f0; vertical-align: top; text-align: center; min-height: 30px; }
  .tbl .period-cell { background: #f8fafc; text-align: left; font-weight: 700; width: 13%; }
  .tbl .break-row td { background: #fef3c7; }
  .slot { background: #eff6ff; border-radius: 3px; padding: 2px 3px; }
  .header-bar { height: 2px; background: #2563eb; margin-bottom: 6px; }
</style>
</head>
<body>
@include('partials.pdf-watermark')
@php $hasLogo = !empty($school->logo) && file_exists($school->logo_path); $logoSrc = $hasLogo ? 'data:'.mime_content_type($school->logo_path).';base64,'.base64_encode(file_get_contents($school->logo_path)) : null; @endphp

@if($type === 'classes')
@foreach($classes as $idx => $class)
@php $classSlots = $allSlots->where('class_id', $class->id)->groupBy(fn($s) => $s->period_id.'-'.$s->day); @endphp
<table style="width:100%;border-collapse:collapse"><tr><td style="padding:8mm 10mm">
    <table style="width:100%;margin-bottom:6px"><tr>
        <td>@if($hasLogo)<img src="{{ $logoSrc }}" style="height:24px;margin-right:6px;vertical-align:middle">@endif<span style="font-size:12px;font-weight:bold">{{ $school->name }}</span></td>
        <td style="text-align:right"><span style="font-size:11px;font-weight:bold;color:#2563eb">{{ $class->name }} — Timetable</span><br><span style="font-size:7px;color:#94a3b8">{{ now()->format('d M Y') }}</span></td>
    </tr></table>
    <div class="header-bar"></div>
    <table class="tbl">
        <thead><tr><th style="text-align:left;width:13%">Period</th>@foreach($days as $d)<th>{{ substr(ucfirst($d),0,3) }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach($periods as $p)
        <tr class="{{ $p->is_break ? 'break-row' : '' }}">
            <td class="period-cell">{{ $p->name }}<br><span style="font-weight:normal;font-size:6.5px;color:#94a3b8">{{ $p->timeRange() }}</span></td>
            @foreach($days as $d)
            @php $s = $classSlots->get($p->id.'-'.$d)?->first(); @endphp
            <td>@if($p->blocksStudents()){{ $p->studentLabel() }}@elseif($s)<div class="slot"><strong>{{ $s->subject?->name ?? '' }}</strong>@if($s->teacher)<br><span style="font-size:6.5px;color:#3b82f6">{{ $s->teacher->name }}</span>@endif</div>@endif</td>
            @endforeach
        </tr>
        @endforeach
        </tbody>
    </table>
    <div style="text-align:right;font-size:6px;color:#94a3b8">{{ $school->name }} &middot; {{ $class->name }}</div>
</td></tr></table>
@if(!$loop->last)<div class="page-break"></div>@endif
@endforeach

@elseif($type === 'teachers')
@foreach($teachers as $idx => $teacher)
@php $tSlots = $allSlots->where('teacher_id', $teacher->id)->groupBy(fn($s) => $s->period_id.'-'.$s->day); @endphp
<table style="width:100%;border-collapse:collapse"><tr><td style="padding:8mm 10mm">
    <table style="width:100%;margin-bottom:6px"><tr>
        <td>@if($hasLogo)<img src="{{ $logoSrc }}" style="height:24px;margin-right:6px;vertical-align:middle">@endif<span style="font-size:12px;font-weight:bold">{{ $school->name }}</span></td>
        <td style="text-align:right"><span style="font-size:11px;font-weight:bold;color:#2563eb">{{ $teacher->name }} — Timetable</span><br><span style="font-size:7px;color:#94a3b8">{{ now()->format('d M Y') }}</span></td>
    </tr></table>
    <div class="header-bar"></div>
    <table class="tbl">
        <thead><tr><th style="text-align:left;width:13%">Period</th>@foreach($days as $d)<th>{{ substr(ucfirst($d),0,3) }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach($periods as $p)
        <tr class="{{ $p->is_break ? 'break-row' : '' }}">
            <td class="period-cell">{{ $p->name }}<br><span style="font-weight:normal;font-size:6.5px;color:#94a3b8">{{ $p->timeRange() }}</span></td>
            @foreach($days as $d)
            @php $s = $tSlots->get($p->id.'-'.$d)?->first(); @endphp
            <td>@if($p->blocksTeachers()){{ $p->teacherLabel() }}@elseif($s)<div class="slot"><strong>{{ $s->class_?->name ?? '' }}</strong><br><span style="font-size:6.5px;color:#3b82f6">{{ $s->subject?->name }}</span></div>@endif</td>
            @endforeach
        </tr>
        @endforeach
        </tbody>
    </table>
    <div style="text-align:right;font-size:6px;color:#94a3b8">{{ $school->name }} &middot; {{ $teacher->name }}</div>
</td></tr></table>
@if(!$loop->last)<div class="page-break"></div>@endif
@endforeach
@endif

</body>
</html>
