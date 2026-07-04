<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sick Note</title>
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10pt; color: #1a1a1a; background: #fff; }
    @page { margin: 0; }
    .page-wrap { width: 100%; border-collapse: collapse; }
    .page-wrap > tbody > tr > td { padding: 14mm 18mm 10mm 18mm; vertical-align: top; }

    .school-name  { font-size: 15pt; font-weight: bold; text-align: center; color: #1a6b45; }
    .school-sub   { font-size: 8pt; text-align: center; color: #555; margin-top: 1.5mm; }
    .rule-outer   { width: 100%; border-collapse: collapse; margin: 4mm 0; }
    .rule-outer td { padding: 0; }
    .rule-thick   { border-top: 3pt solid #1a6b45; }
    .rule-thin    { border-top: 1pt solid #69b994; margin-top: 1.5pt; }

    .doc-title { font-size: 13pt; font-weight: bold; color: #1a6b45; text-align: center; margin: 5mm 0; }

    .meta-tbl   { width: 100%; border-collapse: collapse; margin-bottom: 4mm; font-size: 8.5pt; }
    .meta-tbl .lbl { font-weight: bold; color: #333; }
    .conf-badge { background: #1a6b45; color: #fff; font-size: 7pt; font-weight: bold; padding: 1mm 3mm; margin-bottom: 5mm; display: inline-block; }

    .sec-head { font-size: 8pt; font-weight: bold; color: #1a6b45; border-bottom: 1pt solid #b8dfc9; padding-bottom: 1.5mm; margin-top: 5mm; margin-bottom: 3mm; }
    .dg       { width: 100%; border-collapse: collapse; margin-bottom: 3mm; font-size: 9.5pt; }
    .dg td    { padding: 1.5mm 3mm 1.5mm 0; vertical-align: top; }
    .dg .lbl  { width: 32%; font-weight: bold; color: #444; white-space: nowrap; }
    .dg .val  { color: #1a1a1a; }
    .body     { font-size: 10pt; line-height: 1.75; margin-bottom: 4mm; text-align: justify; }

    .rec-box  { border: 1.5pt solid #1a6b45; background: #f0f9f4; padding: 4mm; margin: 5mm 0; font-size: 9.5pt; }
    .rec-title{ font-size: 10pt; font-weight: bold; color: #1a6b45; margin-bottom: 2mm; }
    .rec-row  { margin-top: 1.5mm; }
    .rec-lbl  { font-weight: bold; color: #333; }

    .sig-tbl  { width: 100%; border-collapse: collapse; margin-top: 12mm; }
    .sig-tbl td { width: 50%; vertical-align: bottom; padding-right: 8mm; }
    .sig-line { border-top: 1pt solid #333; padding-top: 1.5mm; margin-top: 14mm; }
    .sig-name { font-weight: bold; font-size: 9pt; }
    .sig-role { color: #555; font-size: 8pt; margin-top: 0.5mm; }

    .footer-bar { margin-top: 10mm; background: #1a6b45; color: #fff; font-size: 7.5pt; text-align: center; padding: 2.5mm 0; }
</style>
</head>
<body>
@include('partials.pdf-watermark')

@php
    $logoPath = $school->logo ? storage_path('app/public/' . $school->logo) : null;
    $hasLogo  = $logoPath && file_exists($logoPath);
    if ($hasLogo) {
        $logoMime = mime_content_type($logoPath);
        $logoSrc  = 'data:' . $logoMime . ';base64,' . base64_encode(file_get_contents($logoPath));
    } else {
        $logoSrc = null;
    }
    $student = $visit->student;
@endphp

<table class="page-wrap"><tbody><tr><td>

    {{-- School header --}}
    <table style="width:100%;border-collapse:collapse;margin-bottom:3mm">
        <tr>
            @if($hasLogo)
            <td style="width:20mm;vertical-align:middle;text-align:center">
                <img src="{{ $logoSrc }}" alt="" style="height:16mm;width:auto">
            </td>
            @endif
            <td style="vertical-align:middle;text-align:center">
                <div class="school-name">{{ $school->name ?? 'School Name' }}</div>
                <div class="school-sub">
                    {{ $school->address ?? '' }}
                    @if(!empty($school->phone)) &nbsp;|&nbsp; Tel: {{ $school->phone }} @endif
                    @if(!empty($school->email)) &nbsp;|&nbsp; {{ $school->email }} @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="rule-outer"><tr><td class="rule-thick"></td></tr></table>
    <table class="rule-outer" style="margin-top:1.5pt"><tr><td class="rule-thin"></td></tr></table>

    <div class="doc-title">MEDICAL / SICK NOTE</div>

    <table class="meta-tbl">
        <tr>
            <td><span class="lbl">Ref No:</span>&nbsp; HLT/{{ $visit->id }}/{{ $visit->visit_date->format('Y') }}</td>
            <td style="text-align:right"><span class="lbl">Date:</span>&nbsp; {{ now()->format('d F Y') }}</td>
        </tr>
    </table>

    <div class="conf-badge">CONFIDENTIAL</div>

    <div class="sec-head">STUDENT INFORMATION</div>
    <table class="dg">
        <tr>
            <td class="lbl">Full Name</td>
            <td class="val"><strong>{{ $student?->full_name }}</strong></td>
            <td class="lbl" style="padding-left:5mm">Index Number</td>
            <td class="val">{{ $student?->index_number }}</td>
        </tr>
        <tr>
            <td class="lbl">Class / Form</td>
            <td class="val">{{ $student?->class?->name ?? 'N/A' }}</td>
            <td class="lbl" style="padding-left:5mm">Date of Visit</td>
            <td class="val">{{ $visit->visit_date->format('d F Y') }}@if($visit->visit_time) at {{ \Carbon\Carbon::parse($visit->visit_time)->format('H:i') }}@endif</td>
        </tr>
    </table>

    <div class="sec-head">CLINICAL DETAILS</div>
    <table class="dg">
        <tr>
            <td class="lbl">Visit Type</td>
            <td class="val" colspan="3">{{ $visit->visitTypeLabel() }}</td>
        </tr>
        <tr>
            <td class="lbl">Complaint / Symptoms</td>
            <td class="val" colspan="3">{{ $visit->complaint }}</td>
        </tr>
        @if($visit->diagnosis)
        <tr>
            <td class="lbl">Diagnosis</td>
            <td class="val" colspan="3">{{ $visit->diagnosis }}</td>
        </tr>
        @endif
        @if($visit->treatment_given)
        <tr>
            <td class="lbl">Treatment Given</td>
            <td class="val" colspan="3">{{ $visit->treatment_given }}</td>
        </tr>
        @endif
        @if($visit->medication)
        <tr>
            <td class="lbl">Medication Prescribed</td>
            <td class="val" colspan="3">{{ $visit->medication }}</td>
        </tr>
        @endif
        @if($visit->attended_by_name)
        <tr>
            <td class="lbl">Attended By</td>
            <td class="val" colspan="3">{{ $visit->attended_by_name }}</td>
        </tr>
        @endif
    </table>

    {{-- Recommendation box --}}
    <div class="rec-box">
        <div class="rec-title">Medical Recommendation</div>
        @if($visit->referred_to_hospital)
        <div class="rec-row"><span class="rec-lbl">⚠ Referred to Hospital:</span> {{ $visit->hospital_name ?? 'Hospital referral recommended' }}</div>
        @elseif($visit->admitted_to_sick_bay && !$visit->discharge_date)
        <div class="rec-row">Student is currently admitted to the school sick bay and should remain under observation.</div>
        @elseif($visit->discharge_date)
        <div class="rec-row">
            <span class="rec-lbl">Discharged:</span> {{ $visit->discharge_date->format('d F Y') }}
            @if($visit->discharge_outcome) — {{ ucfirst(str_replace('_', ' ', $visit->discharge_outcome)) }} @endif
        </div>
        @if($visit->discharge_notes)
        <div class="rec-row"><span class="rec-lbl">Discharge Notes:</span> {{ $visit->discharge_notes }}</div>
        @endif
        @else
        <div class="rec-row">The above-named student attended the school clinic and was treated as an outpatient. Please excuse any absences from scheduled activities during the period of illness.</div>
        @endif
    </div>

    @if($visit->notes)
    <div class="sec-head">ADDITIONAL NOTES</div>
    <p class="body">{{ $visit->notes }}</p>
    @endif

    <p class="body" style="margin-top:5mm">Yours faithfully,</p>

    <table class="sig-tbl">
        <tr>
            <td>
                <div class="sig-line">
                    <div class="sig-name">{{ $visit->attended_by_name ?? '_______________________________' }}</div>
                    <div class="sig-role">School Nurse / Medical Officer</div>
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

    <div class="footer-bar">
        CONFIDENTIAL &nbsp;|&nbsp; {{ $school->name ?? '' }} &nbsp;|&nbsp; Issued {{ now()->format('d M Y') }}
    </div>

</td></tr></tbody></table>

</body>
</html>
