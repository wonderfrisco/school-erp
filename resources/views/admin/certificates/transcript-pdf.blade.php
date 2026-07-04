<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    /*
     * A4 Portrait 210×297mm.
     * Margins via table-cell padding (DomPDF-safe).
     */
    @page { size: A4 portrait; margin: 0; }
    * { margin: 0; padding: 0; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1a1a1a; width: 100%; }

    /* ── Watermark ── */
    .wm { position: fixed; top: 85mm; left: 55mm; width: 100mm; height: 100mm;
          opacity: 0.03; z-index: -1; }

    /* ── Outer wrapper uses table-cell padding — reliable in all DomPDF versions ── */
    .wrap { width: 100%; border-collapse: collapse; }
    .wrap td { padding: 8mm; padding-top: 5mm; padding-bottom: 8mm; vertical-align: top; }

    /* ── Header ── */
    .hdr { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 4px;
           border-bottom: 4px solid #1e3a8a; padding-bottom: 6px; }
    .hdr-logo  { width: 14%; vertical-align: middle; }
    .hdr-mid   { text-align: center; vertical-align: middle; padding: 0 6px; }
    .hdr-photo { width: 12%; vertical-align: middle; text-align: right; border: none; padding: 0; }
    .logo-circle { width: 50px; height: 50px; border: 2px solid #1e3a8a; border-radius: 50%;
                   background: #eff6ff; text-align: center; line-height: 50px;
                   font-size: 16px; font-weight: bold; color: #1e3a8a; display: inline-block; }
    .school-name { font-size: 13px; font-weight: bold; color: #1e3a8a; text-transform: uppercase; letter-spacing: 0.5px; }
    .school-sub  { font-size: 7.5px; color: #555; margin-top: 2px; }
    .doc-title   { display: inline-block; margin-top: 5px; font-size: 11px; font-weight: bold;
                   color: #92400e; background: #fef3c7; border: 1.5px solid #d97706;
                   padding: 3px 18px; border-radius: 3px; letter-spacing: 1.5px; text-transform: uppercase; }

    /* ── Student info box ── */
    .stu-box { border: 1px solid #d1d5db; border-left: 4px solid #1e3a8a;
               background: #f8fafc; padding: 7px 10px; margin-bottom: 10px; }
    .stu-tbl { width: 100%; border-collapse: collapse; table-layout: fixed; max-width: 100%; }
    .stu-tbl td { padding: 2px 0; font-size: 8.5px; }
    .s-lbl { font-size: 7px; color: #6b7280; text-transform: uppercase; font-weight: bold;
             display: block; margin-bottom: 1px; letter-spacing: 0.2px; }
    .s-val { font-size: 9px; font-weight: bold; color: #111; }

    /* ── Term section ── */
    .term-section { margin-bottom: 10px; page-break-inside: avoid; }
    .term-hdr { background: #1e3a8a; color: #fff; font-size: 8px;
                font-weight: bold; text-transform: uppercase; letter-spacing: 0.3px; }
    .gt { width: 100%; border-collapse: collapse; font-size: 8px; table-layout: fixed; }
    .gt th { background: #f1f5f9; padding: 3px 6px; text-align: center; border: 1px solid #d1d5db;
             font-size: 8px; font-weight: bold; color: #374151; }
    .gt th.l { text-align: left; }
    .gt td { padding: 3px 6px; border: 1px solid #e5e7eb; text-align: center; }
    .gt td.l { text-align: left; }
    .gt tr:nth-child(even) td { background: #f8fafc; }
    .agg-row td { background: #eff6ff !important; font-weight: bold; font-size: 8.5px; }

    /* ── Grade colours — full map ── */
    .ga { color: #15803d; font-weight: bold; }   /* A1 */
    .gb { color: #1d4ed8; font-weight: bold; }   /* B2, B3 */
    .gc { color: #0369a1; }                       /* C4, C5, C6 */
    .gd { color: #b45309; }                       /* D7, E8 */
    .gf { color: #dc2626; font-weight: bold; }   /* F9 */

    /* ── Cumulative summary ── */
    .summary { width: 100%; border-collapse: collapse; margin: 8px 0; table-layout: fixed; }
    .summary td { text-align: center; border: 1px solid #d1d5db; padding: 6px 4px;
                  background: #f9fafb; }
    .sum-lbl { font-size: 7px; color: #6b7280; text-transform: uppercase; font-weight: bold; }
    .sum-val { font-size: 16px; font-weight: bold; color: #1e3a8a; margin-top: 2px; }
    .tier { display: inline-block; padding: 3px 10px; border-radius: 20px;
            font-size: 10px; font-weight: bold; text-transform: uppercase; }

    /* ── Certification statement ── */
    .cert-stmt { border: 1px solid #e5e7eb; border-left: 3px solid #d97706;
                 background: #fffbeb; padding: 7px 10px; margin: 10px 0;
                 font-size: 8.5px; color: #374151; line-height: 1.5; }

    /* ── Signature + QR row ── */
    .sig-qr { width: 100%; border-collapse: collapse; margin-top: 12px; }
    .sig-qr td { vertical-align: bottom; }
    .sig-block { text-align: center; }
    .sig-sp   { height: 28px; }
    .sig-line { border-top: 1px solid #374151; padding-top: 3px; }
    .sig-lbl  { font-size: 7.5px; font-weight: bold; color: #374151; }
    .sig-sub  { font-size: 7px; color: #6b7280; margin-top: 1px; }

    /* ── Grade scale ── */
    .grade-scale { border-top: 1px solid #e5e7eb; margin-top: 10px; padding-top: 5px;
                   font-size: 6.5px; color: #9ca3af; text-align: center; }

    /* ── QR code ── */
    .qr-box img { display: block; width: 60px; height: 60px; }
</style>
</head>
<body>
@include('partials.pdf-watermark')

@php
    use Illuminate\Support\Facades\Storage;

    /*
     * Variables from CertificateService:
     *   $passMark, $pdfSystemName, $academicYearRange
     *   ($caWeight / $examWeight removed — transcript shows totals only)
     */

    /* ── Cumulative stats across all terms ── */
    $allGrades    = $grades->flatten();
    $totalSubjects= $allGrades->count();
    $totalAgg     = $allGrades->sum(fn($g) => $g->total_score ?? 0);
    $avgScore     = $totalSubjects > 0 ? $totalAgg / $totalSubjects : 0;
    $totalPassed  = $allGrades->filter(fn($g) => ($g->total_score ?? 0) >= ($passMark ?? 50))->count();

    /* ── Performance tier — from school settings ── */
    $tier      = $school->performanceTier($avgScore);
    $tierLabel = $totalSubjects > 0 ? $tier['label'] : '—';
    $tierBg    = $tier['bg']    ?? '#6b7280';
    $tierColor = $tier['color'] ?? '#fff';

    /* ── Grade colour helper — full map ── */
    $gc = fn($g) => match(true) {
        str_starts_with($g ?? '', 'A')       => 'ga',
        str_starts_with($g ?? '', 'B')       => 'gb',
        str_starts_with($g ?? '', 'C')       => 'gc',
        in_array($g ?? '', ['D7', 'E8'])     => 'gd',
        default                              => 'gf',
    };
@endphp

<table class="wrap"><tr><td>

{{-- Watermark — must be inside the first block element so DomPDF
     doesn't create a blank page before the content. position:fixed
     still renders it on every page regardless of DOM position. --}}
@if($logoData)
<img src="data:{{ $logoMime }};base64,{{ $logoData }}"
     class="wm" style="object-fit:contain;">
@endif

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
            <div class="school-name">{{ $school->name }}</div>
            @if($school->address)<div class="school-sub">{{ $school->address }}</div>@endif
            <div class="school-sub">
                @if($school->phone)Tel: {{ $school->phone }}@endif
                @if($school->phone && $school->email) &nbsp;|&nbsp; @endif
                @if($school->email){{ $school->email }}@endif
            </div>
            <div class="doc-title">{{ strtoupper($school->transcriptTitle()) }}</div>
        </td>
        <td class="hdr-photo">
            @if($photoData)
            <img src="data:image/jpeg;base64,{{ $photoData }}"
                 style="width:50px;height:60px;object-fit:cover;object-position:top;
                        border:1.5px solid #d1d5db;border-radius:3px;display:block;margin-left:auto;">
            @endif
        </td>
    </tr>
</table>

{{-- ══ STUDENT INFO ══ --}}
<div class="stu-box">
    <table class="stu-tbl">
        <tr>
            <td style="width:34%;">
                <span class="s-lbl">Full Name</span>
                <span class="s-val">{{ $student->full_name }}</span>
            </td>
            <td style="width:22%;">
                <span class="s-lbl">Index Number</span>
                <span class="s-val">{{ $student->index_number }}</span>
            </td>
            <td style="width:22%;">
                <span class="s-lbl">Programme</span>
                <span class="s-val">{{ $student->program?->name ?? '—' }}</span>
            </td>
            <td style="width:22%;">
                <span class="s-lbl">Academic Year(s)</span>
                <span class="s-val">{{ $academicYearRange }}</span>
            </td>
        </tr>
        <tr>
            <td style="width:34%;">
                <span class="s-lbl" style="margin-top:4px;">Gender</span>
                <span class="s-val">{{ ucfirst($student->gender ?? '—') }}</span>
            </td>
            <td colspan="3">
                <span class="s-lbl" style="margin-top:4px;">Date of Issue</span>
                <span class="s-val">{{ now()->format('d F Y') }}</span>
            </td>
        </tr>
    </table>
</div>

{{-- ══ TERM SECTIONS ══ --}}
@forelse($grades as $termId => $termGrades)
@php
    $term        = $termGrades->first()->term;
    $termAgg     = $termGrades->sum('total_score');
    $termCount   = $termGrades->count();
    $termAvg     = $termCount > 0 ? $termAgg / $termCount : 0;
    $termPassed  = $termGrades->filter(fn($g) => ($g->total_score ?? 0) >= ($passMark ?? 50))->count();
    $termAvgPass = $termAvg >= ($passMark ?? 50);
    $pos         = $termPositions[$termId] ?? null;
    $ordSuffix   = function(int $n): string {
        $s = ['th','st','nd','rd']; $v = $n % 100;
        return $n . ($s[($v - 20) % 10] ?? $s[$v] ?? $s[0]);
    };
    $termClass   = $termGrades->first()->class ?? null;
    $formLabel   = $termClass?->bandLabel() ?? $student->class?->bandLabel() ?? null;
@endphp
<div class="term-section">
    {{-- Term header — title left, pass summary right --}}
    <div class="term-hdr">
        <table style="width:100%;border-collapse:collapse;">
            <tr>
                <td style="padding:4px 8px;text-align:left;color:#fff;font-weight:bold;
                           font-size:8px;text-transform:uppercase;letter-spacing:0.3px;">
                    @if($formLabel){{ $formLabel }} &mdash; @endif{{ $term?->name }}, {{ $term?->academicYear?->name }}
                </td>
                <td style="padding:4px 8px;text-align:right;color:#93c5fd;font-size:7.5px;white-space:nowrap;">
                    {{ $termPassed }}/{{ $termCount }} passed
                    &nbsp;&middot;&nbsp;
                    <strong style="color:{{ $termAvgPass ? '#86efac' : '#fca5a5' }};">{{ number_format($termAvg, 1) }}%</strong>
                </td>
            </tr>
        </table>
    </div>
    <table class="gt">
        <thead>
            <tr>
                <th class="l" style="width:55%;">Subject</th>
                <th style="width:15%;">Score</th>
                <th style="width:12%;">Grade</th>
                <th style="width:18%;">Remark</th>
            </tr>
        </thead>
        <tbody>
            @foreach($termGrades as $g)
            <tr>
                <td class="l">{{ $g->subject?->name }}</td>
                <td style="font-weight:bold;">{{ number_format($g->total_score ?? 0, 1) }}</td>
                <td class="{{ $gc($g->grade) }}" style="font-weight:bold;">{{ $g->grade }}</td>
                <td style="font-style:italic;color:#555;font-size:7.5px;">{{ $g->remark }}</td>
            </tr>
            @endforeach
            {{-- Single merged summary row (#3) --}}
            <tr class="agg-row">
                <td style="text-align:right;font-size:7px;color:#6b7280;padding-right:8px;
                           text-transform:uppercase;letter-spacing:0.2px;">Term Summary</td>
                <td style="text-align:center;">
                    <div style="font-weight:bold;font-size:8.5px;">{{ number_format($termAgg, 1) }}</div>
                    <div style="font-size:6.5px;color:{{ $termAvgPass ? '#15803d' : '#dc2626' }};font-weight:bold;">
                        avg {{ number_format($termAvg, 1) }}%
                    </div>
                </td>
                <td style="text-align:center;">
                    <span style="background:{{ $termAvgPass ? '#dcfce7' : '#fee2e2' }};
                                 color:{{ $termAvgPass ? '#15803d' : '#dc2626' }};
                                 font-weight:bold;padding:1px 6px;border-radius:8px;font-size:7px;">
                        {{ $termAvgPass ? 'Pass' : 'Fail' }}
                    </span>
                </td>
                <td style="text-align:center;font-size:7px;color:#6b7280;">
                    {{ $termPassed }}/{{ $termCount }} passed
                </td>
            </tr>
        </tbody>
    </table>
</div>
@empty
<div style="text-align:center;padding:16px;color:#9ca3af;font-size:9px;">No academic records found.</div>
@endforelse

{{-- ══ CUMULATIVE SUMMARY ══ --}}
@if($totalSubjects > 0)
@php $avgPass = $avgScore >= ($passMark ?? 50); @endphp
<div style="background:#eff6ff;border:1px solid #bfdbfe;border-left:4px solid #1e3a8a;
            padding:5px 10px;margin-top:6px;">
    <table style="width:100%;border-collapse:collapse;">
        <tr>
            <td style="font-weight:bold;color:#1e3a8a;font-size:8px;text-transform:uppercase;
                       letter-spacing:0.3px;vertical-align:middle;">
                Overall Academic Summary
            </td>
            <td style="text-align:center;font-size:8px;vertical-align:middle;">
                <span style="color:#6b7280;">Aggregate</span>
                <strong style="color:#1e3a8a;margin-left:3px;">{{ number_format($totalAgg, 1) }}</strong>
            </td>
            <td style="text-align:center;font-size:8px;vertical-align:middle;">
                <span style="color:#6b7280;">Average</span>
                <strong style="color:{{ $avgPass ? '#15803d' : '#dc2626' }};margin-left:3px;">{{ number_format($avgScore, 1) }}%</strong>
            </td>
            <td style="text-align:center;font-size:8px;vertical-align:middle;">
                <span style="color:#6b7280;">Passed</span>
                <strong style="margin-left:3px;">{{ $totalPassed }}/{{ $totalSubjects }}</strong>
            </td>
            <td style="text-align:right;vertical-align:middle;">
                <span style="background:{{ $tierBg }};color:{{ $tierColor }};
                             padding:2px 8px;border-radius:10px;font-size:7.5px;font-weight:bold;">
                    {{ $tierLabel }}
                </span>
            </td>
        </tr>
    </table>
</div>
@endif

{{-- ══ CERTIFICATION STATEMENT ══ --}}
<div style="font-size:7.5px;font-weight:bold;color:#374151;text-transform:uppercase;
            letter-spacing:0.5px;margin:8px 0 3px 0;border-bottom:1px solid #e5e7eb;padding-bottom:2px;">
    Certification
</div>
<div class="cert-stmt">
    This is to certify that <strong>{{ strtoupper($student->full_name) }}</strong>
    was a student at
    <strong>{{ $school->name }}</strong>@if($academicYearRange !== '—') during the <strong>{{ $academicYearRange }}</strong> academic year(s)@endif,
    and that the grades recorded above represent a true and accurate account of their academic
    performance as held in the official records of this institution.
    This transcript is issued upon request and is valid only with the official seal or
    authorised signature of the school.
</div>

{{-- ══ SIGNATURE + QR CODE ══ --}}
<table class="sig-qr">
    <tr>
        {{-- Signature block --}}
        <td style="width:40%;">
            <div class="sig-block">
                <div class="sig-sp"></div>
                <div class="sig-line">
                    <div class="sig-lbl">Headmaster / Headmistress</div>
                    <div class="sig-sub">{{ $school->name }}</div>
                    <div class="sig-sub" style="margin-top:3px;">Date: ______________________</div>
                </div>
            </div>
        </td>

        {{-- Spacer --}}
        <td style="width:20%;"></td>

        {{-- QR + verification --}}
        <td style="width:40%;text-align:right;vertical-align:bottom;">
            <table style="width:100%;border-collapse:collapse;">
                <tr>
                    <td style="vertical-align:bottom;text-align:right;padding-right:8px;">
                        <div style="font-size:7.5px;font-weight:bold;color:#374151;margin-bottom:2px;">
                            Scan to view this transcript
                        </div>
                        <div style="font-size:6.5px;color:#6b7280;line-height:1.5;">
                            Opens the official PDF directly.<br>
                            Token: {{ $transcript->unique_token ? substr($transcript->unique_token, 0, 8) : '—' }}
                        </div>
                        <div style="font-size:6px;color:#9ca3af;margin-top:3px;">
                            Issued: {{ now()->format('d M Y') }}
                        </div>
                    </td>
                    <td style="vertical-align:bottom;width:60px;text-align:right;">
                        <div class="qr-box"><img src="{{ $qrCode }}" alt="QR" width="60" height="60"></div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- ══ GRADE SCALE — dynamic from school settings ══ --}}
<div class="grade-scale">
    <strong style="color:#374151;">Grade Scale:</strong>
    @foreach($school->gradeScale() as $band)
        &nbsp; {{ $band['grade'] }} ({{ $band['min'] }}–{{ $band['max'] }}) {{ $band['label'] ?? $band['remark'] ?? '' }}@if(!$loop->last) &nbsp;|&nbsp; @endif
    @endforeach
    <span style="margin-left:8px;color:#9ca3af;">|</span>
    <span style="margin-left:8px;">Pass mark: {{ $passMark }}/100</span>
    &nbsp;&mdash;&nbsp;
    Generated by {{ $pdfSystemName }} &bull; {{ now()->format('d/m/Y H:i') }}
</div>

</td></tr></table>{{-- end wrap --}}

</body>
</html>
