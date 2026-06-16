<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: DejaVu Serif, Georgia, serif; font-size: 11px; color: #111; }

@page { margin: 10mm; }

.border-frame       { position: fixed; top: 4mm; left: 4mm; right: 4mm; bottom: 4mm; border: 2.5pt solid #1a3a6b; pointer-events: none; z-index: 1000; }
.border-frame-inner { position: fixed; top: 6.5mm; left: 6.5mm; right: 6.5mm; bottom: 6.5mm; border: 0.75pt solid #1a3a6b; pointer-events: none; z-index: 1000; }

.page { padding: 14mm 18mm; }

.watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0.05; z-index: -1; }
.watermark img { width: 130mm; height: 130mm; object-fit: contain; }

/* ── Header ── */
.school-name { text-align: center; font-size: 21px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 1mm; }
.school-motto { text-align: center; font-size: 10.5px; font-style: italic; margin-bottom: 0.5mm; }
.school-contact { text-align: center; font-size: 10px; color: #444; margin-bottom: 3mm; }

/* ── Meta row ── */
.meta-table { width: 100%; border-collapse: collapse; margin: 2mm 0; }
.meta-table td { vertical-align: middle; font-size: 10px; }
.meta-left  { width: 35%; line-height: 1.9; vertical-align: top; }
.meta-logo  { width: 30%; text-align: center; }
.meta-logo img { width: 22mm; height: 22mm; }
.meta-logo-placeholder { width: 22mm; height: 22mm; margin: 0 auto; border: 1px solid #999; border-radius: 50%; text-align: center; line-height: 22mm; font-size: 16px; font-weight: bold; color: #1a3a6b; }
.meta-right { width: 35%; text-align: right; line-height: 1.9; vertical-align: top; }

/* ── Divider ── */
.divider { border: none; border-top: 1.5pt solid #1a3a6b; margin: 3mm 0 4mm; }
.divider-thin { border: none; border-top: 0.5pt solid #ccc; margin: 3mm 0; }

/* ── Title ── */
.cert-title { text-align: center; font-size: 16px; font-weight: bold; text-transform: uppercase; letter-spacing: 2px; margin: 4mm 0 1.5mm; color: #1a3a6b; }
.cert-subtitle { text-align: center; font-size: 10px; color: #666; margin-bottom: 5mm; }

/* ── Body ── */
.body-text { font-size: 11px; line-height: 1.8; text-align: justify; margin-bottom: 4mm; }
.body-text strong { font-weight: bold; }

/* ── Details table ── */
.details-table { width: 100%; border-collapse: collapse; margin: 4mm 0; font-size: 10.5px; }
.details-table tr td { padding: 2.5mm 3mm; vertical-align: top; }
.details-table tr td:first-child { width: 42%; font-weight: bold; color: #333; border-bottom: 0.3pt solid #e0e0e0; }
.details-table tr td:last-child  { border-bottom: 0.3pt solid #e0e0e0; }
.details-table tr:last-child td  { border-bottom: none; }
.details-table tr:nth-child(even) td { background: #f9f9f9; }

/* ── Closing ── */
.closing-text { font-size: 11px; line-height: 1.8; margin-top: 5mm; margin-bottom: 6mm; text-align: justify; }

/* ── Signature ── */
.sign-section { margin-top: 8mm; }
.sign-table { width: 100%; border-collapse: collapse; }
.sign-table td { vertical-align: bottom; font-size: 10.5px; }
.sign-line { border-top: 1pt solid #333; width: 55mm; margin-bottom: 1mm; }
.sign-name  { font-weight: bold; font-size: 11px; text-transform: uppercase; }
.sign-title { font-size: 10px; color: #555; }
.sign-date  { text-align: right; font-size: 10px; color: #555; padding-top: 2mm; }

/* ── Official stamp box ── */
.stamp-box { width: 30mm; height: 30mm; border: 1pt dashed #aaa; border-radius: 50%; margin: 0 auto; text-align: center; line-height: 30mm; font-size: 9px; color: #aaa; }
</style>
</head>
<body>

<div class="border-frame"></div>
<div class="border-frame-inner"></div>

<div class="page">

    {{-- Watermark --}}
    @if($school->logo_path && file_exists($school->logo_path))
    <div class="watermark"><img src="{{ $school->logo_path }}"></div>
    @endif

    {{-- School header --}}
    <div class="school-name">{{ strtoupper($school->name) }}</div>
    @if($school->motto)
    <div class="school-motto">({{ $school->motto }})</div>
    @endif
    @if($school->address || $school->phone || $school->email)
    <div class="school-contact">
        @if($school->address){{ $school->address }}@endif
        @if($school->phone) &bull; Tel: {{ $school->phone }}@endif
        @if($school->email) &bull; {{ $school->email }}@endif
    </div>
    @endif

    {{-- Meta row: ref + logo + date --}}
    <table class="meta-table">
        <tr>
            <td class="meta-left">
                @if($school->phone)TEL. {{ $school->phone }}<br>@endif
                OUR REF: {{ $certNum }}
            </td>
            <td class="meta-logo">
                @if($school->logo_path && file_exists($school->logo_path))
                    <img src="{{ $school->logo_path }}">
                @else
                    <div class="meta-logo-placeholder">{{ strtoupper(substr($school->name, 0, 2)) }}</div>
                @endif
            </td>
            <td class="meta-right">
                DATE: {{ strtoupper($effectiveDate) }}
            </td>
        </tr>
    </table>

    <hr class="divider">

    {{-- Title --}}
    <div class="cert-title">Transfer Certificate</div>
    <div class="cert-subtitle">This document is issued to certify the transfer of the student named below</div>

    <hr class="divider-thin">

    {{-- Opening paragraph --}}
    <p class="body-text">
        This is to certify that <strong>{{ strtoupper($student->full_name) }}</strong>,
        bearing Index Number <strong>{{ $student->index_number }}</strong>,
        was a student of <strong>{{ strtoupper($school->name) }}</strong>
        @if($student->class)
        in <strong>{{ $student->class->name }}</strong>
        @endif
        @if($student->academicYear)
        during the <strong>{{ $student->academicYear->name }}</strong> academic year
        @endif
        and has been duly transferred from this institution
        @if(!empty($transferData['destination_school']))
        to <strong>{{ strtoupper($transferData['destination_school']) }}</strong>
        @endif
        with effect from <strong>{{ strtoupper($effectiveDate) }}</strong>.
    </p>

    {{-- Student details table --}}
    <table class="details-table">
        <tr><td>Full Name</td><td>{{ strtoupper($student->full_name) }}</td></tr>
        <tr><td>Index Number</td><td>{{ $student->index_number }}</td></tr>
        @if($student->date_of_birth)
        <tr><td>Date of Birth</td><td>{{ $student->date_of_birth->format('d F Y') }}</td></tr>
        @endif
        <tr><td>Gender</td><td>{{ ucfirst($student->gender ?? '—') }}</td></tr>
        @if($student->class)
        <tr><td>Class / Form</td><td>{{ $student->class->name }}</td></tr>
        @endif
        @if($student->program)
        <tr><td>Programme</td><td>{{ $student->program->name }}</td></tr>
        @endif
        @if($student->academicYear)
        <tr><td>Academic Year</td><td>{{ $student->academicYear->name }}</td></tr>
        @endif
        @if(!empty($transferData['destination_school']))
        <tr><td>Transferred To</td><td>{{ $transferData['destination_school'] }}</td></tr>
        @endif
        <tr><td>Date of Transfer</td><td>{{ $effectiveDate }}</td></tr>
        <tr><td>Certificate Reference</td><td>{{ $certNum }}</td></tr>
    </table>

    {{-- Closing paragraph --}}
    <p class="closing-text">
        This certificate is issued at the request of the student / parent / guardian for the purpose
        of seeking admission to another institution. The school wishes the student well in future
        academic endeavours.
    </p>

    {{-- Signature + stamp --}}
    <div class="sign-section">
        <table class="sign-table">
            <tr>
                <td style="width:45%">
                    <div class="sign-line"></div>
                    <div class="sign-name">Headmaster / Principal</div>
                    <div class="sign-title">{{ strtoupper($school->name) }}</div>
                    <div class="sign-date">Date: ____________________</div>
                </td>
                <td style="width:25%; text-align:center; vertical-align:middle;">
                    <div class="stamp-box">OFFICIAL<br>STAMP</div>
                </td>
                <td style="width:30%; text-align:right; vertical-align:bottom;">
                    <div class="sign-line" style="margin-left:auto;"></div>
                    <div class="sign-name" style="text-align:right">Parent / Guardian</div>
                    <div class="sign-title" style="text-align:right">Signature</div>
                </td>
            </tr>
        </table>
    </div>

</div>
</body>
</html>
