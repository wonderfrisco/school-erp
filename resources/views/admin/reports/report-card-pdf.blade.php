<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    /*
     * A4 Landscape 297×210mm.
     * Margins via table-cell padding — DomPDF always handles cell padding correctly.
     * box-sizing:border-box on a div is unreliable in DomPDF (adds padding on top of width).
     * .wrap-cell padding: 12mm → content area 273mm × 186mm.
     * Extra bottom padding reserves space for fixed sig/footer.
     */
    @page { size: A4 portrait; margin: 0; }
    * { margin: 0; padding: 0; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1a1a1a; }
    .wrap-tbl  { width: 100%; border-collapse: collapse; }
    .wrap-cell { padding: 12mm; padding-bottom: 50mm; vertical-align: top; }

    /* ── Header ── */
    .hdr { width: 100%; border-collapse: collapse; padding-bottom: 6px; margin-bottom: 6px;
           border-bottom: 3px solid #1e3a8a; }
    .hdr-logo  { width: 15%; vertical-align: middle; }
    .hdr-mid   { text-align: center; vertical-align: middle; padding: 0 6px; }
    .hdr-photo { width: 12%; vertical-align: middle; text-align: right; border: none; padding: 0; }
    .logo-circle { width: 50px; height: 50px; border: 2px solid #1e3a8a; border-radius: 50%;
                   background: #eff6ff; text-align: center; line-height: 50px;
                   font-size: 16px; font-weight: bold; color: #1e3a8a; display: inline-block; }
    .sname  { font-size: 14px; font-weight: bold; color: #1e3a8a; text-transform: uppercase; letter-spacing: 0.5px; }
    .ssub   { font-size: 8px; color: #555; margin-top: 2px; }
    .rtitle { display: inline-block; margin-top: 5px; font-size: 10px; font-weight: bold;
              color: #fff; background: #1e3a8a; padding: 3px 16px; border-radius: 3px; letter-spacing: 0.3px; }

    /* ── Student info bar ── */
    .si { width: 100%; border-collapse: collapse; margin: 5px 0; table-layout: fixed; }
    .si td { border: 1px solid #d1d5db; padding: 3px 6px; background: #fafafa; }
    .lbl { font-size: 7px; color: #6b7280; text-transform: uppercase; display: block;
           margin-bottom: 1px; letter-spacing: 0.2px; }
    .val { font-size: 9px; font-weight: bold; color: #111; word-break: break-word; }

    /* ── Grades table ── */
    .gt { width: 100%; border-collapse: collapse; margin: 5px 0; font-size: 8px; table-layout: fixed; }
    .gt th { background: #1e3a8a; color: #fff; padding: 4px 4px; text-align: center;
             border: 1px solid #1e40af; font-size: 7.5px; }
    .gt th.l { text-align: left; }
    .gt td { padding: 3px 4px; border: 1px solid #e5e7eb; text-align: center; }
    .gt td.l { text-align: left; }
    .gt tr:nth-child(even) td { background: #f8fafc; }
    .sc { background: #dbeafe !important; font-weight: bold; font-size: 7.5px;
          color: #1e3a8a; text-align: left; padding: 2px 6px; }
    .se { background: #dcfce7 !important; font-weight: bold; font-size: 7.5px;
          color: #166534; text-align: left; padding: 2px 6px; }
    .ga { color: #15803d; font-weight: bold; }
    .gb { color: #1d4ed8; font-weight: bold; }
    .gc { color: #0369a1; }
    .gd { color: #b45309; }
    .gf { color: #dc2626; font-weight: bold; }

    /* ── Performance strip ── */
    .ps { width: 100%; border-collapse: collapse; margin: 5px 0; border: 1px solid #d1d5db;
          table-layout: fixed; }
    .ps td { text-align: center; border-right: 1px solid #d1d5db; vertical-align: middle; padding: 5px 3px; }
    .ps td:last-child { border-right: none; }
    .pl    { font-size: 7px; color: #6b7280; text-transform: uppercase; font-weight: bold; letter-spacing: 0.3px; }
    .pv    { font-size: 13px; font-weight: bold; color: #1e3a8a; margin-top: 2px; }
    .pv-lg { font-size: 17px; font-weight: bold; margin-top: 2px; }
    .tier  { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 10px;
             font-weight: bold; letter-spacing: 0.3px; text-transform: uppercase; }

    /* ── Section heading ── */
    .sh { background: #f1f5f9; font-size: 7px; font-weight: bold; color: #374151;
          text-transform: uppercase; padding: 2px 6px; border: 1px solid #d1d5db;
          border-bottom: none; letter-spacing: 0.3px; }

    /* ── Attendance ── */
    .att { width: 100%; border-collapse: collapse; border: 1px solid #d1d5db; table-layout: fixed; }
    .att td { padding: 4px 3px; border-right: 1px solid #d1d5db; text-align: center; }
    .att td:last-child { border-right: none; }

    /* ── Remarks ── */
    .rm { width: 100%; border-collapse: collapse; border: 1px solid #d1d5db; }
    .rm td { border: 1px solid #d1d5db; padding: 5px 7px; vertical-align: top; }
    .rl { font-size: 7px; font-weight: bold; color: #374151; text-transform: uppercase;
          margin-bottom: 3px; letter-spacing: 0.2px; }
    .rt { font-size: 8.5px; color: #333; min-height: 16px; font-style: italic; }

    /* ── Signatures — fixed to page bottom, inset 12mm to match .page padding ── */
    .sig-wrap {
        position: fixed;
        bottom: 36mm;   /* 12mm padding + ~24mm for footer block (with QR) */
        left: 12mm;
        width: 186mm;   /* 210mm page - 2×12mm padding = 186mm */
    }
    .sig { width: 100%; border-collapse: collapse; }
    .sig td { width: 33.33%; padding: 0 8px; text-align: center; vertical-align: bottom; }
    .sig-sp   { height: 22px; }
    .sig-line { border-top: 1px solid #374151; padding-top: 3px; }
    .sig-lbl  { font-size: 7.5px; font-weight: bold; color: #374151; }
    .sig-dt   { font-size: 7px; color: #6b7280; margin-top: 3px;
                border-top: 1px dashed #d1d5db; padding-top: 2px; }

    /* ── Footer — fixed, inset 12mm to match .page padding ── */
    .ftr-wrap {
        position: fixed;
        bottom: 12mm;
        left: 12mm;
        width: 186mm;   /* 210mm page - 2×12mm padding = 186mm */
    }
    .ftr { border-top: 2px solid #e5e7eb; padding-top: 4px; text-align: center; }
    .fm  { font-size: 8px; color: #374151; font-weight: 600; }
    .fg  { font-size: 7px; color: #9ca3af; margin-top: 2px; }
    .fs  { font-size: 6px; color: #b0b8c4; margin-top: 2px; }
    .ftr-t { width: 100%; border-collapse: collapse; }
    .ftr-qr { width: 19mm; text-align: center; vertical-align: middle; padding-left: 2mm; }
    .ftr-qr img { width: 16mm; height: 16mm; }
    .ftr-qr div { font-size: 5.5px; color: #6b7280; }

    /* ── Progress across terms ── */
    .pg { width: 100%; border-collapse: collapse; border: 1px solid #d1d5db; }
    .pg th { background: #f3f4f6; font-size: 6.5px; color: #4b5563; padding: 2px 3px; border: 1px solid #d1d5db; text-align: center; }
    .pg td { font-size: 7.5px; padding: 2px 3px; border: 1px solid #e5e7eb; text-align: center; }
    .pg td.l { text-align: left; }
    .pg .cur td { font-weight: bold; background: #f0fdf4; }
    .pg-bar { height: 4px; background: #e5e7eb; }
    .pg-fill { height: 4px; }
</style>
</head>
<body>
@include('partials.pdf-watermark')

@php
    /* ── Data passed from ReportCardService: logoData, logoMime, photoData, attendanceData ── */

    /* ── Grade grouping — subject_type set by ReportCardService::collectData ── */
    $isCoreSubject  = fn($g) => ($g->subject_type ?? '') === 'core';
    $coreGrades     = $grades->filter($isCoreSubject);
    $electiveGrades = $grades->reject($isCoreSubject);

    $totalAggregate = $grades->sum(fn($g) => $g->total_score ?? 0);
    $subjectCount   = $grades->count();
    $avgScore       = $subjectCount > 0 ? $totalAggregate / $subjectCount : 0;
    // Use school-configured pass mark (falls back to config default of 50)
    $passed         = $grades->filter(fn($g) => ($g->total_score ?? 0) >= ($passMark ?? 50))->count();

    /* ── Performance tier — from school settings, not hardcoded ── */
    $tier      = $school->performanceTier($avgScore);
    $tierLabel = $subjectCount > 0 ? $tier['label'] : '—';
    $tierBg    = $tier['bg']    ?? '#6b7280';
    $tierColor = $tier['color'] ?? '#fff';

    /* ── Ordinal position ── */
    $pos     = $classPosition;
    $ordinal = $pos !== null ? $pos . match(true) {
        ($pos % 100 >= 11 && $pos % 100 <= 13) => 'th',
        $pos % 10 === 1 => 'st',
        $pos % 10 === 2 => 'nd',
        $pos % 10 === 3 => 'rd',
        default         => 'th',
    } : '—';

    /* ── Attendance — only show when real records exist ── */
    $present       = (int) ($attendanceData['present']   ?? 0);
    $absent        = (int) ($attendanceData['absent']    ?? 0);
    $late          = (int) ($attendanceData['late']      ?? 0);
    $totalDays     = (int) ($attendanceData['totalDays'] ?? 0);
    $hasAttendance = ($present + $absent + $late) > 0;
    $attTotal      = $present + $absent + $late;
    $attPct        = $attTotal > 0 ? (int) round($present / $attTotal * 100) : 0;
    $attColor      = $attPct >= 80 ? '#15803d' : ($attPct >= 60 ? '#b45309' : '#dc2626');
    $attFill       = $attPct >= 80 ? '#16a34a' : ($attPct >= 60 ? '#f59e0b' : '#ef4444');

    /* ── Grade colour ── */
    $gc = fn($g) => match(true) {
        str_starts_with($g ?? '', 'A') => 'ga',
        str_starts_with($g ?? '', 'B') => 'gb',
        str_starts_with($g ?? '', 'C') => 'gc',
        in_array($g ?? '', ['D7','E8']) => 'gd',
        default => 'gf',
    };

    /* ── Conduct ── */
    $conductData = $student->conductRecord ?? null;
    $hasConduct  = $conductData && collect(['conduct','neatness','punctuality','sports','cultural_activities','responsibility'])
        ->some(fn($f) => !empty($conductData->$f));

    /* ── Progress (shown once there are at least two terms) ── */
    $progress    = $progress ?? [];
    $hasProgress = count($progress) > 1;
    $leftCol     = $hasAttendance || $hasConduct || $hasProgress;
    $reopen      = $reopeningDate ?? $term->reopening_date;
@endphp

{{-- ── WATERMARK — centred on A4 landscape (page centre 148.5mm, 105mm) ── --}}
@if($logoData)
<img src="data:{{ $logoMime }};base64,{{ $logoData }}"
     style="position:fixed; top:108mm; left:65mm; width:80mm; height:80mm;
            object-fit:contain; opacity:0.02; z-index:-1;">
@endif

{{-- ── OUTER WRAPPER — table cell padding is reliable in all DomPDF versions ── --}}
<table class="wrap-tbl"><tr><td class="wrap-cell">

{{-- ══ HEADER ══ --}}
<table class="hdr">
    <tr>
        <td class="hdr-logo">
            @if($logoData)
            <img src="data:{{ $logoMime }};base64,{{ $logoData }}"
                 style="width:50px;height:50px;object-fit:contain;display:block;">
            @else
            <span class="logo-circle">{{ strtoupper(substr($school->name, 0, 2)) }}</span>
            @endif
        </td>
        <td class="hdr-mid">
            <div class="sname">{{ $school->name }}</div>
            @if($school->address)<div class="ssub">{{ $school->address }}</div>@endif
            <div class="ssub">
                @if($school->phone)Tel: {{ $school->phone }}@endif
                @if($school->phone && $school->email) &nbsp;|&nbsp; @endif
                @if($school->email){{ $school->email }}@endif
            </div>
            <div class="rtitle">{{ strtoupper($school->reportCardTitle()) }} &mdash; {{ strtoupper($term->name) }}, {{ $year->name }}</div>
        </td>
        <td class="hdr-photo">
            @if($photoData)
            <img src="data:{{ $photoMime ?? 'image/jpeg' }};base64,{{ $photoData }}"
                 style="width:50px;height:60px;object-fit:cover;object-position:top;
                        border:1.5px solid #d1d5db;border-radius:3px;display:block;margin-left:auto;">
            @endif
            {{-- No placeholder when photo missing — just empty space --}}
        </td>
    </tr>
</table>

{{-- ══ STUDENT INFO — 7 columns across full landscape width ══ --}}
<table class="si">
    <tr>
        <td style="width:22%;"><span class="lbl">Student Name</span><span class="val">{{ $student->full_name }}</span></td>
        <td style="width:13%;"><span class="lbl">Index Number</span><span class="val">{{ $student->index_number }}</span></td>
        <td style="width:13%;"><span class="lbl">Class</span><span class="val">{{ $student->class?->name }}</span></td>
        <td style="width:16%;"><span class="lbl">Programme</span><span class="val">{{ $student->program?->name ?? '—' }}</span></td>
        <td style="width:8%;"><span class="lbl">Gender</span><span class="val">{{ ucfirst($student->gender ?? '—') }}</span></td>
        <td style="width:14%;"><span class="lbl">Term</span><span class="val">{{ $term->name }}</span></td>
        <td style="width:14%;"><span class="lbl">Academic Year</span><span class="val">{{ $year->name }}</span></td>
    </tr>
</table>

{{-- ══ GRADES TABLE ══ --}}
<table class="gt">
    <thead>
        <tr>
            <th class="l" style="width:5%;">No.</th>
            <th class="l" style="width:32%;">Subject</th>
            <th style="width:12%;">Class Score<br><span style="font-size:6px;">/{{ $caWeight }}</span></th>
            <th style="width:12%;">Exam Score<br><span style="font-size:6px;">/{{ $examWeight }}</span></th>
            <th style="width:11%;">Total<br><span style="font-size:6px;">/100</span></th>
            <th style="width:9%;">Grade</th>
            <th style="width:19%;">Remark</th>
        </tr>
    </thead>
    <tbody>
        @if($coreGrades->count())
        <tr><td colspan="7" class="sc">CORE SUBJECTS</td></tr>
        @foreach($coreGrades as $grade)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td class="l">{{ $grade->subject?->name }}</td>
            <td>{{ number_format($grade->class_score ?? 0, 1) }}</td>
            <td>{{ number_format($grade->exam_score ?? 0, 1) }}</td>
            <td style="font-weight:bold;">{{ number_format($grade->total_score ?? 0, 1) }}</td>
            <td class="{{ $gc($grade->grade) }}" style="font-weight:bold;font-size:9px;">{{ $grade->grade }}</td>
            <td style="text-align:left;font-style:italic;color:#555;font-size:7.5px;">{{ $grade->remark }}</td>
        </tr>
        @endforeach
        @endif

        @if($electiveGrades->count())
        <tr><td colspan="7" class="se">ELECTIVE SUBJECTS</td></tr>
        @foreach($electiveGrades as $grade)
        <tr>
            <td>{{ $coreGrades->count() + $loop->iteration }}</td>
            <td class="l">{{ $grade->subject?->name }}</td>
            <td>{{ number_format($grade->class_score ?? 0, 1) }}</td>
            <td>{{ number_format($grade->exam_score ?? 0, 1) }}</td>
            <td style="font-weight:bold;">{{ number_format($grade->total_score ?? 0, 1) }}</td>
            <td class="{{ $gc($grade->grade) }}" style="font-weight:bold;font-size:9px;">{{ $grade->grade }}</td>
            <td style="text-align:left;font-style:italic;color:#555;font-size:7.5px;">{{ $grade->remark }}</td>
        </tr>
        @endforeach
        @endif
    </tbody>
    <tfoot>
        <tr style="background:#f3f4f6;">
            <td colspan="4" style="text-align:right;padding:3px 6px;font-size:8px;font-weight:bold;">Total Aggregate:</td>
            <td style="text-align:center;font-size:11px;font-weight:bold;">{{ number_format($totalAggregate, 1) }}</td>
            <td colspan="2"></td>
        </tr>
    </tfoot>
</table>

{{-- ══ PERFORMANCE STRIP ══ --}}
<table class="ps">
    <tr>
        <td style="width:18%;background:#eff6ff;border-right:2px solid #bfdbfe;">
            <div class="pl" style="color:#1e40af;">Aggregate</div>
            <div class="pv-lg" style="color:#1e3a8a;">{{ number_format($totalAggregate, 1) }}</div>
        </td>
        <td style="width:18%;background:{{ $avgScore >= $passMark ? '#f0fdf4' : '#fef2f2' }};border-right:2px solid {{ $avgScore >= $passMark ? '#bbf7d0' : '#fecaca' }};">
            <div class="pl" style="color:{{ $avgScore >= $passMark ? '#15803d' : '#b91c1c' }};">Average</div>
            <div class="pv-lg" style="color:{{ $avgScore >= $passMark ? '#15803d' : '#dc2626' }};">
                {{ $subjectCount > 0 ? number_format($avgScore, 1) : '—' }}%
            </div>
        </td>
        <td style="width:15%;">
            <div class="pl">Subjects Passed</div>
            <div class="pv">{{ $passed }}<span style="font-size:9px;color:#6b7280;">/{{ $subjectCount }}</span></div>
        </td>
        <td style="width:16%;">
            <div class="pl">Position in Class</div>
            <div class="pv">{{ $ordinal }}</div>
        </td>
        <td style="width:12%;">
            <div class="pl">Class Size</div>
            <div class="pv">{{ $classSize }}</div>
        </td>
        <td style="width:21%;padding:5px 6px;">
            <div class="pl" style="margin-bottom:4px;">Overall Performance</div>
            <span class="tier" style="background:{{ $tierBg }};color:{{ $tierColor }};">{{ $tierLabel }}</span>
        </td>
    </tr>
</table>

{{-- ══ ATTENDANCE + REMARKS — remarks expand full width when no attendance ══ --}}
<table style="width:100%;border-collapse:collapse;margin-top:5px;table-layout:fixed;">
    <tr>
        <td style="width:{{ $leftCol ? '46%' : '0%' }};vertical-align:top;padding-right:{{ $leftCol ? '4px' : '0' }};{{ !$leftCol ? 'display:none;' : '' }}">
            @if($hasAttendance)
            <div class="sh">Attendance Record &mdash; {{ $term->name }}</div>
            <table class="att">
                <tr>
                    <td style="width:20%;">
                        <div style="font-size:7px;color:#6b7280;">Total Days</div>
                        <div style="font-size:12px;font-weight:bold;color:#111;">{{ $totalDays }}</div>
                    </td>
                    <td style="width:20%;">
                        <div style="font-size:7px;color:#6b7280;">Present</div>
                        <div style="font-size:12px;font-weight:bold;color:#15803d;">{{ $present }}</div>
                    </td>
                    <td style="width:20%;">
                        <div style="font-size:7px;color:#6b7280;">Absent</div>
                        <div style="font-size:12px;font-weight:bold;color:#dc2626;">{{ $absent }}</div>
                    </td>
                    <td style="width:20%;">
                        <div style="font-size:7px;color:#6b7280;">Late</div>
                        <div style="font-size:12px;font-weight:bold;color:#d97706;">{{ $late }}</div>
                    </td>
                    <td style="width:20%;padding:4px 5px;">
                        <div style="font-size:7px;color:#6b7280;margin-bottom:2px;">Attendance %</div>
                        <div style="font-size:12px;font-weight:bold;color:{{ $attColor }};">{{ $attPct }}%</div>
                        <table style="width:100%;border-collapse:collapse;height:4px;margin-top:3px;">
                            <tr>
                                @if($attPct > 0)<td style="width:{{ $attPct }}%;background:{{ $attFill }};height:4px;"></td>@endif
                                @if($attPct < 100)<td style="background:#e5e7eb;height:4px;"></td>@endif
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            @endif

            @if($hasConduct && ($school->getSetting('report_card_character_traits', 'false') === 'true' || !$school->getSetting('report_card_character_traits')))
            <div class="sh" style="margin-top:5px;">Conduct &amp; Participation</div>
            <table style="width:100%;border-collapse:collapse;border:1px solid #d1d5db;table-layout:fixed;">
                <tr>
                    @foreach(['Conduct'=>'conduct','Neatness'=>'neatness','Punctuality'=>'punctuality','Sports'=>'sports','Cultural'=>'cultural_activities','Responsibility'=>'responsibility'] as $lbl => $fld)
                    <td style="padding:3px 2px;border:1px solid #d1d5db;text-align:center;width:16.6%;">
                        <div style="font-size:6.5px;color:#6b7280;margin-bottom:1px;">{{ $lbl }}</div>
                        <div style="font-size:9px;font-weight:bold;">{{ $conductData->$fld ?? '—' }}</div>
                    </td>
                    @endforeach
                </tr>
            </table>
            @endif

            @if($hasProgress)
            <div class="sh" style="margin-top:5px;">Progress Across Terms</div>
            <table class="pg">
                <tr><th style="text-align:left;">Term</th><th>Average</th><th style="width:34%;"></th><th>Position</th><th>Failed</th></tr>
                @foreach($progress as $p)
                @php $fill = $p['average'] >= $passMark ? '#16a34a' : '#dc2626'; $w = max(0, min(100, (int) round($p['average']))); @endphp
                <tr class="{{ $p['current'] ? 'cur' : '' }}">
                    <td class="l">{{ $p['label'] }}</td>
                    <td>{{ number_format($p['average'], 1) }}</td>
                    <td>
                        <table style="width:100%;border-collapse:collapse;"><tr>
                            @if($w > 0)<td class="pg-fill" style="width:{{ $w }}%;background:{{ $fill }};padding:0;border:0;"></td>@endif
                            @if($w < 100)<td class="pg-bar" style="padding:0;border:0;"></td>@endif
                        </tr></table>
                    </td>
                    <td>{{ $p['position'] ? $p['position'].' / '.$p['class_size'] : '—' }}</td>
                    <td>{{ $p['failed'] }}</td>
                </tr>
                @endforeach
            </table>
            @php $trend = \App\Services\StudentProgressService::trend($progress); @endphp
            @if($trend !== null)
            <div style="font-size:6.5px;color:#6b7280;margin-top:2px;">
                Since last term: <strong style="color:{{ $trend >= 0 ? '#16a34a' : '#dc2626' }}">{{ $trend >= 0 ? '+' : '' }}{{ number_format($trend, 1) }}</strong> points on average.
            </div>
            @endif
            @endif
        </td>

        <td style="width:{{ $leftCol ? '54%' : '100%' }};vertical-align:top;padding-left:{{ $leftCol ? '4px' : '0' }};">
            @php
                $showTeacherRemarks = $school->getSetting('report_card_teacher_remarks', 'true') !== 'false';
                $showHeadRemarks    = $school->getSetting('report_card_head_remarks', 'true') !== 'false';
            @endphp
            @if($showTeacherRemarks || $showHeadRemarks)
            <div class="sh">Remarks</div>
            <table class="rm">
                <tr>
                    @if($showTeacherRemarks)
                    <td style="width:{{ $showHeadRemarks ? '50%' : '100%' }};">
                        <div class="rl">Class Teacher's Remarks</div>
                        <div class="rt">{{ $classTeacherRemark ?: '—' }}</div>
                    </td>
                    @endif
                    @if($showHeadRemarks)
                    <td style="width:{{ $showTeacherRemarks ? '50%' : '100%' }};">
                        <div class="rl">Headmaster's Remarks</div>
                        <div class="rt">{{ $headmasterRemark ?: '—' }}</div>
                    </td>
                    @endif
                </tr>
            </table>
            @endif
        </td>
    </tr>
</table>

</td></tr></table>{{-- end wrap-cell --}}

{{-- ══ SIGNATURES — fixed to bottom of page ══ --}}
<div class="sig-wrap">
    <table class="sig">
        <tr>
            <td>
                <div class="sig-sp"></div>
                <div class="sig-line">
                    <div class="sig-lbl">Class Teacher's Signature</div>
                    <div class="sig-dt">Date: _________________________</div>
                </div>
            </td>
            <td>
                <div class="sig-sp"></div>
                <div class="sig-line">
                    <div class="sig-lbl">Headmaster's Signature</div>
                    <div class="sig-dt">Date: _________________________</div>
                </div>
            </td>
            <td>
                <div class="sig-sp"></div>
                <div class="sig-line">
                    <div class="sig-lbl">Parent / Guardian's Signature</div>
                    <div class="sig-dt">Date: _________________________</div>
                </div>
            </td>
        </tr>
    </table>
</div>

{{-- ══ FOOTER — fixed to very bottom ══ --}}
<div class="ftr-wrap">
    <div class="ftr">
        <table class="ftr-t"><tr><td style="vertical-align:middle;text-align:center;">
        <div class="fm">
            Next Term Begins: <strong>{{ $reopen ? $reopen->format('d F Y') : '—' }}</strong>
        </div>
        <div class="fg">Generated by {{ $school->pdfSystemName() }} &bull; {{ now()->format('d/m/Y H:i') }} &bull; {{ $student->index_number }}</div>
        <div class="fs">
            Grade Scale:
            @foreach($school->gradeScale() as $band)
                {{ $band['grade'] }} ({{ $band['min'] }}–{{ $band['max'] }}) {{ $band['label'] ?? $band['remark'] ?? '' }}@if(!$loop->last) &nbsp;|&nbsp; @endif
            @endforeach
        </div>
        @if(!empty($verifyUrl))
        <div class="fs">Check this report card is genuine: {{ $verifyUrl }}</div>
        @endif
        </td>
        @if(!empty($verifyQr))
        <td class="ftr-qr">
            <img src="{{ $verifyQr }}" alt="">
            <div>Scan to verify</div>
        </td>
        @endif
        </tr></table>
    </div>
</div>

</body>
</html>
