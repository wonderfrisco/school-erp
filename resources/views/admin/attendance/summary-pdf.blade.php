<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size:10px; color:#1e293b; background:#fff; }
    .body-inner { padding: 0 12mm 20mm; }

    /* Header */
    .h-logo  { width:54px; height:54px; border-radius:50%; object-fit:contain; border:1px solid #e2e8f0; display:block; }
    .h-logoph{ width:54px; height:54px; border-radius:50%; background:#f1f5f9; display:block; }
    .h-name  { font-size:16px; font-weight:bold; text-transform:uppercase; letter-spacing:.06em; color:#0f172a; }
    .h-sub   { font-size:9px;  text-transform:uppercase; letter-spacing:.14em; color:#475569; margin-top:3px; font-weight:bold; }
    .hbar    { width:100%; height:3px; background:linear-gradient(to right,#10b981,#0ea5e9,#6366f1); }

    .title   { text-align:center; padding:18px 0 14px; }
    .t1      { font-family:DejaVu Serif,serif; font-size:12px; font-weight:bold; text-transform:uppercase; letter-spacing:.14em; color:#0f172a; margin-bottom:5px; }
    .t2      { font-size:10px; color:#475569; }
    .divider { border:none; border-top:1px solid #e2e8f0; margin-bottom:12px; }

    /* Stats row */
    table.stats { width:100%; border-collapse:separate; border-spacing:0; margin-bottom:14px; }
    .stat-cell  { width:25%; border:1px solid #e2e8f0; border-radius:5px; text-align:center; padding:8px 4px; background:#f8fafc; }
    .stat-num   { font-size:15px; font-weight:bold; color:#0f172a; }
    .stat-lbl   { font-size:7px; text-transform:uppercase; letter-spacing:.1em; color:#94a3b8; margin-top:2px; }
    .stat-p     { color:#059669; }
    .stat-a     { color:#ef4444; }
    .stat-l     { color:#f59e0b; }
    .stat-e     { color:#6366f1; }

    /* Main table */
    table.main  { width:100%; border-collapse:collapse; margin-bottom:18px; }
    table.main thead th { font-size:7px; font-weight:bold; text-transform:uppercase; letter-spacing:.1em;
                          color:#64748b; padding:7px 8px; text-align:left;
                          background:#f8fafc; border-bottom:2px solid #e2e8f0; }
    table.main thead th.c { text-align:center; }
    table.main td { padding:8px 8px; font-size:10px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
    tr.risk td  { background:#fff5f5; }
    tr.risk td:first-child { border-left:3px solid #ef4444; padding-left:6px; }

    .bar-wrap{ display:inline-block; width:50px; height:5px; background:#e2e8f0; border-radius:3px; vertical-align:middle; overflow:hidden; margin-right:4px; }
    .bar-fill{ display:block; height:5px; border-radius:3px; }
    .bar-ok  { background: linear-gradient(to right,#059669,#34d399); }
    .bar-bad { background: linear-gradient(to right,#ef4444,#fca5a5); }

    .badge { display:inline-block; padding:2px 6px; border-radius:3px; font-size:7.5px; font-weight:bold; }
    .b-ok  { background:#d1fae5; color:#065f46; }
    .b-bad { background:#fee2e2; color:#991b1b; }

    /* Footer */
    .footer { position:fixed; bottom:0; left:0; right:0; border-top:2px solid #e2e8f0; background:#fff; }
    table.ft { width:100%; border-collapse:collapse; }
    table.ft td { padding:6px 12mm; font-size:7.5px; color:#94a3b8; vertical-align:middle; }
    table.ft td.fc { text-align:center; }
    table.ft td.fr { text-align:right; }
    .ft-wonda { font-size:8px; font-weight:bold; color:#64748b; }
    .ft-tek   { font-size:8px; font-weight:bold; color:#f97316; }
    .ft-brand { font-size:6.5px; color:#94a3b8; }
</style>
</head>
<body>

@php $logoPath = $school?->logo_path && file_exists($school->logo_path) ? $school->logo_path : null; @endphp

{{-- Header --}}
<table style="width:100%;border-collapse:collapse">
<tr>
    <td style="width:72px;padding:12px 0 12px 12mm;vertical-align:middle">
        @if($logoPath)<img src="{{ $logoPath }}" class="h-logo" alt="">
        @else<span class="h-logoph"></span>@endif
    </td>
    <td style="text-align:center;vertical-align:middle;padding:12px 10px">
        <div class="h-name">{{ $school?->name ?? 'School Name' }}</div>
        <div class="h-sub">Attendance Report</div>
    </td>
    <td style="width:72px;padding:12px 12mm 12px 0;vertical-align:middle;text-align:right">
        @if($logoPath)<img src="{{ $logoPath }}" class="h-logo" alt="" style="margin-left:auto">
        @else<span class="h-logoph" style="margin-left:auto"></span>@endif
    </td>
</tr>
</table>
<div class="hbar"></div>

<div class="body-inner">
    <div class="title">
        <div class="t1">Attendance Summary</div>
        <div class="t2">{{ $class->name }} &nbsp;&middot;&nbsp; {{ $term->name }} &nbsp;&middot;&nbsp; {{ $term->academicYear?->name }}</div>
        <div class="t2" style="margin-top:3px;color:#94a3b8;font-size:8.5px">{{ $totalDays }} school days &nbsp;&middot;&nbsp; Generated {{ now()->format('d M Y, H:i') }}</div>
    </div>
    <hr class="divider">

    {{-- Summary stats --}}
    @php
        $allPresent = $studentRows->sum('present');
        $allAbsent  = $studentRows->sum('absent');
        $allLate    = $studentRows->sum('late');
        $allExcused = $studentRows->sum('excused');
    @endphp
    <table class="stats"><tr>
        <td style="padding-right:4px"><div class="stat-cell"><div class="stat-num stat-p">{{ $allPresent }}</div><div class="stat-lbl">Total Present</div></div></td>
        <td style="padding:0 4px"><div class="stat-cell"><div class="stat-num stat-a">{{ $allAbsent }}</div><div class="stat-lbl">Total Absent</div></div></td>
        <td style="padding:0 4px"><div class="stat-cell"><div class="stat-num stat-l">{{ $allLate }}</div><div class="stat-lbl">Total Late</div></div></td>
        <td style="padding-left:4px"><div class="stat-cell"><div class="stat-num stat-e">{{ $allExcused }}</div><div class="stat-lbl">Total Excused</div></div></td>
    </tr></table>

    {{-- Student table --}}
    <table class="main">
        <thead>
            <tr>
                <th style="width:24px">#</th>
                <th>Student</th>
                <th>Index No.</th>
                <th class="c" style="width:44px">Present</th>
                <th class="c" style="width:44px">Absent</th>
                <th class="c" style="width:36px">Late</th>
                <th class="c" style="width:44px">Excused</th>
                <th class="c" style="width:110px">Attendance %</th>
                <th class="c" style="width:70px">Status</th>
            </tr>
        </thead>
        <tbody>
        @foreach($studentRows as $i => $row)
        @php $atRisk = $row->pct < 75; @endphp
        <tr class="{{ $atRisk ? 'risk' : '' }}">
            <td style="color:#94a3b8">{{ $i+1 }}</td>
            <td style="font-weight:bold;color:{{ $atRisk ? '#991b1b' : '#1e293b' }}">{{ $row->name }}</td>
            <td style="font-family:monospace;font-size:9px;color:#64748b">{{ $row->index }}</td>
            <td style="text-align:center;color:#059669;font-weight:bold">{{ $row->present }}</td>
            <td style="text-align:center;color:#ef4444;font-weight:bold">{{ $row->absent }}</td>
            <td style="text-align:center;color:#f59e0b;font-weight:bold">{{ $row->late }}</td>
            <td style="text-align:center;color:#6366f1;font-weight:bold">{{ $row->excused }}</td>
            <td style="text-align:center">
                <span class="bar-wrap"><span class="bar-fill {{ $atRisk ? 'bar-bad' : 'bar-ok' }}" style="width:{{ min(100,$row->pct) }}%"></span></span>
                <span style="font-size:9px;font-weight:bold;color:{{ $atRisk ? '#ef4444' : '#059669' }}">{{ $row->pct }}%</span>
            </td>
            <td style="text-align:center">
                <span class="badge {{ $atRisk ? 'b-bad' : 'b-ok' }}">{{ $atRisk ? 'At Risk' : 'Good' }}</span>
            </td>
        </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="footer">
    <table class="ft"><tr>
        <td style="width:40%">{{ $class->name }} — {{ $term->name }}</td>
        <td class="fc" style="width:30%">
            <span style="font-size:7.5px;color:#94a3b8">{{ $studentRows->count() }} students &nbsp;&middot;&nbsp; {{ $studentRows->where('pct','<',75)->count() }} at risk</span>
        </td>
        <td class="fr" style="width:30%">
            <span class="ft-brand">Powered by <span class="ft-wonda">Wonda</span><span class="ft-tek">Tek</span></span>
        </td>
    </tr></table>
</div>

</body>
</html>
