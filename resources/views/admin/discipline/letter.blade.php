<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Discipline Letter</title>
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 10pt;
        color: #1a1a1a;
        background: #fff;
    }
    @page { margin: 0; }

    /* Outer wrapper — cell padding acts as page margins */
    .page-wrap { width: 100%; border-collapse: collapse; }
    .page-wrap > tbody > tr > td {
        padding: 12mm 16mm 10mm 16mm;
        vertical-align: top;
    }

    /* Header */
    .school-name {
        font-size: 16pt;
        font-weight: bold;
        text-align: center;
        color: #1a3a5c;
    }
    .school-sub {
        font-size: 8pt;
        text-align: center;
        color: #555;
        margin-top: 1.5mm;
    }

    /* Horizontal rule */
    .rule-outer { width: 100%; border-collapse: collapse; margin: 4mm 0; }
    .rule-outer td { padding: 0; }
    .rule-thick { border-top: 3pt solid #1a3a5c; }
    .rule-thin  { border-top: 1pt solid #c8a951; margin-top: 1pt; }

    .doc-title {
        font-size: 13pt;
        font-weight: bold;
        color: #1a3a5c;
        text-align: center;
        margin-top: 4mm;
        margin-bottom: 6mm;
    }

    /* Ref / Date */
    .meta-tbl   { width: 100%; border-collapse: collapse; margin-bottom: 4mm; font-size: 8.5pt; }
    .meta-tbl .lbl { font-weight: bold; color: #333; }

    /* Badge */
    .conf-badge {
        background: #1a3a5c;
        color: #fff;
        font-size: 7pt;
        font-weight: bold;
        padding: 1mm 3mm;
        margin-bottom: 5mm;
        display: inline-block;
    }

    /* Section heading */
    .sec-head {
        font-size: 8pt;
        font-weight: bold;
        color: #1a3a5c;
        border-bottom: 1pt solid #b8ccdf;
        padding-bottom: 1.5mm;
        margin-top: 5mm;
        margin-bottom: 3mm;
    }

    /* Detail grid */
    .dg { width: 100%; border-collapse: collapse; margin-bottom: 3mm; font-size: 9.5pt; }
    .dg td  { padding: 1.5mm 3mm 1.5mm 0; vertical-align: top; }
    .dg .lbl { width: 28%; font-weight: bold; color: #444; white-space: nowrap; }
    .dg .val { color: #1a1a1a; }

    /* Body text */
    .body { font-size: 10pt; line-height: 1.7; margin-bottom: 4mm; text-align: justify; }

    /* Sanction highlight box */
    .sanction-box {
        border: 1.5pt solid #1a3a5c;
        background: #f0f4f9;
        padding: 4mm;
        margin: 5mm 0;
        font-size: 9.5pt;
    }
    .sanction-title { font-size: 10pt; font-weight: bold; color: #1a3a5c; margin-bottom: 2mm; }
    .s-row { margin-top: 1.5mm; }
    .s-lbl  { font-weight: bold; color: #333; }

    /* Signatures */
    .sig-tbl { width: 100%; border-collapse: collapse; margin-top: 12mm; }
    .sig-tbl td { width: 50%; vertical-align: bottom; padding-right: 8mm; }
    .sig-line  { border-top: 1pt solid #333; padding-top: 1.5mm; margin-top: 14mm; }
    .sig-name  { font-weight: bold; font-size: 9pt; }
    .sig-role  { color: #555; font-size: 8pt; margin-top: 0.5mm; }

    /* Tear-off */
    .tear-wrap { margin-top: 12mm; border-top: 2pt dashed #1a3a5c; padding-top: 4mm; }
    .tear-note { font-size: 8pt; color: #666; text-align: center; margin-bottom: 4mm; }
    .tear-tbl  { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
    .tear-tbl td { vertical-align: top; padding-right: 5mm; }
    .tear-sig  { border-bottom: 1pt solid #333; margin-top: 12mm; font-size: 8pt; color: #666; }

    /* Footer bar — inside content, no position:fixed */
    .footer-bar {
        margin-top: 8mm;
        background: #1a3a5c;
        color: #fff;
        font-size: 7.5pt;
        text-align: center;
        padding: 2.5mm 0;
    }
</style>
</head>
<body>

@php
    $hasLogo = !empty($school->logo) && file_exists($school->logo_path);
    if ($hasLogo) {
        $logoMime = mime_content_type($school->logo_path);
        $logoSrc  = 'data:' . $logoMime . ';base64,' . base64_encode(file_get_contents($school->logo_path));
    } else {
        $logoSrc = null;
    }
@endphp

{{-- Main content — table cell padding = page margins --}}
<table class="page-wrap"><tbody><tr><td>

    {{-- ── Logo + School Name ── --}}
    <table style="width:100%;border-collapse:collapse;margin-bottom:3mm">
        <tr>
            @if($hasLogo)
            <td style="width:20mm;vertical-align:middle;text-align:center">
                <img src="{{ $logoSrc }}" alt="" style="height:16mm;width:auto">
            </td>
            <td style="vertical-align:middle;text-align:center">
            @else
            <td style="vertical-align:middle;text-align:center">
            @endif
                <div class="school-name">{{ $school->name ?? 'School Name' }}</div>
                <div class="school-sub">
                    {{ $school->address ?? '' }}
                    @if(!empty($school->phone)) &nbsp;|&nbsp; Tel: {{ $school->phone }} @endif
                    @if(!empty($school->email)) &nbsp;|&nbsp; {{ $school->email }} @endif
                </div>
            </td>
        </tr>
    </table>

    {{-- Double rule --}}
    <table class="rule-outer"><tr><td class="rule-thick"></td></tr></table>
    <table class="rule-outer" style="margin-top:1.5pt"><tr><td class="rule-thin"></td></tr></table>

    <div class="doc-title">
        @if(($record->sanction_type ?? 'none') === 'expulsion') EXPULSION NOTICE
        @elseif(($record->sanction_type ?? 'none') === 'suspension') SUSPENSION NOTICE
        @elseif(($record->sanction_type ?? 'none') === 'deboardenisation') DEBOARDENISATION NOTICE
        @else DISCIPLINARY NOTICE
        @endif
    </div>

    {{-- Ref / Date --}}
    <table class="meta-tbl">
        <tr>
            <td><span class="lbl">Ref No:</span>&nbsp; DISC/{{ $record->id }}/{{ $record->incident_date?->format('Y') }}</td>
            <td style="text-align:right"><span class="lbl">Date:</span>&nbsp; {{ now()->format('d F Y') }}</td>
        </tr>
    </table>

    <div class="conf-badge">CONFIDENTIAL</div>

    {{-- Student Information --}}
    <div class="sec-head">STUDENT INFORMATION</div>
    <table class="dg">
        <tr>
            <td class="lbl">Full Name</td>
            <td class="val"><strong>{{ $record->student?->full_name }}</strong></td>
            <td class="lbl" style="padding-left:5mm">Index Number</td>
            <td class="val">{{ $record->student?->index_number }}</td>
        </tr>
        <tr>
            <td class="lbl">Class / Form</td>
            <td class="val">{{ $record->student?->class?->name ?? 'N/A' }}</td>
            <td class="lbl" style="padding-left:5mm">Date of Incident</td>
            <td class="val">{{ $record->incident_date?->format('d F Y') }}</td>
        </tr>
        @if($record->student?->primaryGuardian)
        <tr>
            <td class="lbl">Parent / Guardian</td>
            <td class="val" colspan="3">
                {{ $record->student->primaryGuardian->full_name }}
                @if(!empty($record->student->primaryGuardian->phone))
                &nbsp;&mdash;&nbsp; {{ $record->student->primaryGuardian->phone }}
                @endif
            </td>
        </tr>
        @endif
    </table>

    {{-- Salutation --}}
    <p class="body">
        Dear Parent / Guardian of <strong>{{ $record->student?->full_name }}</strong>,
    </p>

    {{-- Nature of Misconduct --}}
    <div class="sec-head">NATURE OF MISCONDUCT</div>
    <p class="body">
        We write to bring to your attention that your ward was found to have committed the
        following offense on <strong>{{ $record->incident_date?->format('d F Y') }}</strong>
        @if($record->time_of_incident)
        at <strong>{{ \Carbon\Carbon::parse($record->time_of_incident)->format('H:i') }}</strong>
        @endif
        @if($record->location)
        at <strong>{{ $record->location }}</strong>
        @endif:
    </p>
    <table class="dg">
        <tr>
            <td class="lbl">Offense</td>
            <td class="val" colspan="3"><strong>{{ $record->offense?->name }}</strong></td>
        </tr>
        <tr>
            <td class="lbl">Severity</td>
            <td class="val" colspan="3">{{ $record->severityLabel() }}</td>
        </tr>
        @if($record->description)
        <tr>
            <td class="lbl" style="vertical-align:top">Description</td>
            <td class="val" colspan="3">{{ $record->description }}</td>
        </tr>
        @endif
        @if($record->witnessed_by)
        <tr>
            <td class="lbl">Witnessed By</td>
            <td class="val" colspan="3">{{ $record->witnessed_by }}</td>
        </tr>
        @endif
    </table>

    {{-- Sanction Box --}}
    @if(($record->sanction_type ?? 'none') !== 'none')
    <div class="sanction-box">
        <div class="sanction-title">Disciplinary Sanction: {{ $record->sanctionLabel() }}</div>
        @if($record->hasDatedSanction())
            @if($record->sanction_start_date)
            <div class="s-row"><span class="s-lbl">From:</span>&nbsp; {{ $record->sanction_start_date->format('d F Y') }}</div>
            @endif
            @if($record->sanction_end_date)
            @php
                $days = ($record->sanction_start_date && $record->sanction_end_date)
                    ? $record->sanction_start_date->diffInDays($record->sanction_end_date) + 1
                    : null;
            @endphp
            <div class="s-row">
                <span class="s-lbl">Until:</span>&nbsp; {{ $record->sanction_end_date->format('d F Y') }}
                @if($days) &nbsp;({{ $days }} school day{{ $days != 1 ? 's' : '' }}) @endif
            </div>
            <p style="margin-top:3mm;font-size:9pt">
                Your ward is expected to report back to school on
                <strong>{{ $record->sanction_end_date->copy()->addDay()->format('d F Y') }}</strong>
                accompanied by a parent or guardian for a mandatory meeting with the administration.
            </p>
            @endif
        @endif
    </div>
    @endif

    {{-- Action Taken --}}
    @if($record->action_taken)
    <div class="sec-head">ACTION TAKEN BY SCHOOL</div>
    <p class="body">{{ $record->action_taken }}</p>
    @endif

    {{-- Notice --}}
    <div class="sec-head">NOTICE TO PARENT / GUARDIAN</div>
    <p class="body">
        We take all matters of student conduct very seriously. This action has been taken in the
        best interest of the school community. We strongly urge you to have a thorough
        conversation with your ward regarding acceptable conduct and the expectations of this
        institution. Continued misconduct may result in more severe measures, including
        permanent exclusion.
    </p>
    <p class="body">
        Please sign and return the acknowledgement slip below to confirm receipt. For queries,
        kindly visit the school administration during working hours.
    </p>
    <p class="body">Yours faithfully,</p>

    {{-- Signatures --}}
    <table class="sig-tbl">
        <tr>
            <td>
                <div class="sig-line">
                    <div class="sig-name">{{ $record->reportedBy?->name ?? '_______________________________' }}</div>
                    <div class="sig-role">Reporting Teacher / Staff</div>
                </div>
            </td>
            <td>
                <div class="sig-line">
                    <div class="sig-name">_______________________________</div>
                    <div class="sig-role">Headmaster / Principal</div>
                </div>
            </td>
        </tr>
    </table>

    {{-- Tear-off --}}
    <div class="tear-wrap">
        <p class="tear-note">- - - DETACH AND RETURN THIS PORTION TO THE SCHOOL - - -</p>
        <table class="tear-tbl">
            <tr>
                <td style="width:55%">
                    <p><strong>Student Name:</strong>&nbsp; {{ $record->student?->full_name }}</p>
                    <p style="margin-top:2mm"><strong>Class / Form:</strong>&nbsp; {{ $record->student?->class?->name ?? 'N/A' }}</p>
                    <p style="margin-top:2mm"><strong>Letter Date:</strong>&nbsp; {{ now()->format('d F Y') }}</p>
                </td>
                <td style="width:45%">
                    <p><strong>Parent / Guardian Acknowledgement:</strong></p>
                    <div class="tear-sig">Signature &amp; Date</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Footer bar — inside content cell, no position:fixed --}}
    <div class="footer-bar">
        CONFIDENTIAL &nbsp;|&nbsp; {{ $school->name ?? '' }} &nbsp;|&nbsp; Generated {{ now()->format('d M Y') }}
    </div>

</td></tr></tbody></table>


</body>
</html>
