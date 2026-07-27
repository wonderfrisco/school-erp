<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: 'DejaVu Sans', Arial, sans-serif;
    font-size: 8.5px;
    color: #1a1a1a;
    line-height: 1.5;
}
.page { position: relative; padding: 0; }

/* ── Watermark ── */
.watermark {
    position: fixed; top: 50%; left: 50%;
    transform: translate(-50%, -50%);
    opacity: 0.05; z-index: -1;
}
.watermark img { width: 120mm; height: 120mm; object-fit: contain; }

/* ── Letterhead ── */
.letterhead {
    background: #1a3a6b;
    padding: 6mm 14mm 5mm 14mm;
}
.lh-table { width: 100%; border-collapse: collapse; }
.lh-table td { vertical-align: middle; }
.lh-logo img { width: 17mm; height: 17mm; object-fit: contain; }
.lh-logo-ph {
    width: 17mm; height: 17mm; border: 1.5px solid rgba(255,255,255,0.5);
    border-radius: 50%; display: flex; align-items: center; justify-content: center;
    font-size: 12px; font-weight: bold; color: #fff;
}
.lh-center    { text-align: center; padding: 0 4mm; }
.lh-name      { font-size: 17px; font-weight: bold; text-transform: uppercase;
                 letter-spacing: 0.8px; color: #fff; }
.lh-motto     { font-size: 8px; font-style: italic; color: rgba(255,255,255,0.75); margin-top: 0.8mm; }
.lh-contact   { font-size: 7.5px; color: rgba(255,255,255,0.65); margin-top: 1mm; }
.lh-badge {
    display: inline-block; background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.35);
    color: #fff; font-size: 8.5px; font-weight: bold;
    text-transform: uppercase; letter-spacing: 0.8px;
    padding: 1mm 6mm; margin-top: 2mm;
    border-radius: 1mm;
}

/* ── Meta stripe ── */
.meta-stripe {
    background: #f0f4fa; border-bottom: 2px solid #1a3a6b;
    padding: 2.5mm 14mm; width: 100%; border-collapse: collapse;
}
.meta-stripe td { font-size: 8.5px; color: #333; vertical-align: middle; }
.meta-stripe .lbl { color: #1a3a6b; font-weight: bold; text-transform: uppercase;
                     letter-spacing: 0.4px; }
.id-val { font-family: 'DejaVu Sans Mono', monospace; font-size: 10px;
           font-weight: bold; color: #1a3a6b; }

/* ── Body ── */
.body-wrap { padding: 4mm 14mm 8mm 14mm; }

/* ── Top: info + photo ── */
.top-table { width: 100%; border-collapse: collapse; margin-bottom: 2mm; }
.top-table td { vertical-align: top; }

/* ── Photo ── */
.photo-cell { width: 29mm; padding-left: 4mm; }
.photo-box  {
    width: 27mm; height: 33mm;
    border: 1.5px solid #1a3a6b;
    overflow: hidden;
}
.photo-box img { width: 100%; height: 100%; object-fit: cover; object-position: top; }
.photo-ph {
    width: 27mm; height: 33mm;
    background: #f5f7fa;
    border: 1px dashed #aaa;
    text-align: center;
    font-size: 7px; color: #bbb;
    display: flex; align-items: center; justify-content: center;
}
.photo-label { font-size: 6.5px; color: #777; text-align: center; margin-top: 0.8mm; }

/* ── Section header ── */
.sec {
    background: #1a3a6b; color: #fff;
    font-size: 8px; font-weight: bold;
    text-transform: uppercase; letter-spacing: 0.6px;
    padding: 1.8mm 3mm; margin-bottom: 0;
}

/* ── Info table ── */
.tbl { width: 100%; border-collapse: collapse; margin-bottom: 2.5mm; }
.tbl td { padding: 1.5mm 2.5mm; font-size: 8.5px; border: 0.4px solid #ccc; vertical-align: top; }
.tbl .k  { width: 24%; background: #f5f7fa; color: #1a3a6b; font-weight: bold; }
.tbl .v  { width: 26%; color: #111; }
.tbl .kw { width: 24%; background: #f5f7fa; color: #1a3a6b; font-weight: bold; }
.tbl .vw { color: #111; }

/* ── Notice ── */
.notice {
    border: 1px solid #333; background: #fff;
    padding: 3mm 4mm 3.5mm 4mm; margin-top: 3mm;
}
.notice-title-wrap { text-align: center; margin-bottom: 2mm; }
.notice-title {
    font-weight: bold; text-transform: uppercase; text-decoration: underline;
    font-size: 9.5px; letter-spacing: 0.3px; color: #1a1a1a;
}
.notice-bar { background: #1a1a1a; height: 1.3mm; margin: 0 -4mm 2.5mm -4mm; }
.notice-body { font-size: 8.5px; line-height: 1.7; margin-bottom: 1.8mm; }
.notice-body:last-child { margin-bottom: 0; }

/* ── Footer ── */
.footer {
    position: fixed; bottom: 0; left: 0; right: 0;
    background: #1a3a6b;
    padding: 2mm 14mm;
    font-size: 7px; color: rgba(255,255,255,0.7); text-align: center;
}
</style>
</head>
<body>
@include('partials.pdf-watermark')
<div class="page">

@php
    $logoPath  = $school->logo_path;
    $hasLogo   = $logoPath && file_exists($logoPath);
    $photoPath = $student->passport_photo ? storage_path('app/public/'.$student->passport_photo) : null;
    $hasPhoto  = $photoPath && file_exists($photoPath);
    $gender    = ucfirst($student->gender ?? '—');
    $autoHouse = ($school->auto_assign_houses ?? true);
    $isPending = strtolower($student->status ?? '') === 'boarding' && ($student->is_full ?? false);
    $houseText = $autoHouse ? ($student->house?->name ?? 'Unassigned') : 'N/A';
    $g1        = $student->guardians->where('priority','primary')->first() ?? $student->guardians->first();
    $g2        = $student->guardians->where('priority','secondary')->first();
    $health    = $student->healthRecord;
@endphp

{{-- WATERMARK --}}
@if($hasLogo)
<div class="watermark"><img src="{{ $logoPath }}"></div>
@endif

{{-- LETTERHEAD --}}
<div class="letterhead">
    <table class="lh-table">
    <tr>
        <td width="13%" align="center">
            @if($hasLogo)
                <img src="{{ $logoPath }}" style="width:17mm;height:17mm;object-fit:contain;">
            @else
                <div class="lh-logo-ph">{{ strtoupper(substr($school->name,0,2)) }}</div>
            @endif
        </td>
        <td class="lh-center">
            <div class="lh-name">{{ strtoupper($school->name) }}</div>
            @if($school->motto)<div class="lh-motto">"{{ $school->motto }}"</div>@endif
            <div class="lh-contact">
                @if($school->address){{ $school->address }}@endif
                @if($school->phone) &nbsp;|&nbsp; Tel: {{ $school->phone }}@endif
                @if($school->email) &nbsp;|&nbsp; {{ $school->email }}@endif
            </div>
            <div><span class="lh-badge">Student Personal Record</span></div>
        </td>
        <td width="13%" align="center">
            @if($hasLogo)
                <img src="{{ $logoPath }}" style="width:17mm;height:17mm;object-fit:contain;">
            @else
                <div class="lh-logo-ph">{{ strtoupper(substr($school->name,0,2)) }}</div>
            @endif
        </td>
    </tr>
    </table>
</div>

{{-- META STRIPE --}}
<table class="meta-stripe">
<tr>
    <td width="33%">
        <span class="lbl">Student ID:</span>&nbsp;
        <span class="id-val">{{ $student->student_id_number ?? '—' }}</span>
    </td>
    <td width="33%" align="center">
        <span class="lbl">Index No:</span>&nbsp; {{ $student->index_number }}
    </td>
    <td width="33%" align="right">
        <span class="lbl">Date:</span>&nbsp; {{ now()->format('d F Y') }}
    </td>
</tr>
</table>

{{-- BODY --}}
<div class="body-wrap">

{{-- TOP: STUDENT INFO + PHOTO --}}
<table class="top-table">
<tr>
<td>
<div class="sec">Student Information</div>
<table class="tbl">
    <tr>
        <td class="k">Full Name</td>
        <td colspan="3" class="v"><strong>{{ strtoupper($student->full_name) }}</strong></td>
    </tr>
    <tr>
        <td class="k">Date of Birth</td><td class="v">{{ $student->date_of_birth?->format('d F Y') ?? '—' }}</td>
        <td class="k">Gender</td><td class="v">{{ $gender }}</td>
    </tr>
    <tr>
        <td class="k">Nationality</td><td class="v">{{ strtoupper($student->nationality ?? 'Ghanaian') }}</td>
        <td class="k">Religion</td><td class="v">{{ ucfirst($student->religion ?? '—') }}</td>
    </tr>
    <tr>
        <td class="k">Ghana Card No.</td><td class="v">{{ $student->ghana_card_number ?? 'N/A' }}</td>
        <td class="k">Contact</td><td class="v">{{ $student->contact ?? '—' }}</td>
    </tr>
    <tr>
        <td class="k">Place of Birth</td><td class="v">{{ strtoupper($student->place_of_birth ?? '—') }}</td>
        <td class="k">Home Town</td><td class="v">{{ strtoupper($student->hometown ?? '—') }}</td>
    </tr>
    <tr>
        <td class="kw">Residential Address</td>
        <td colspan="3" class="vw">{{ $student->residential_address ?? '—' }}</td>
    </tr>
</table>
</td>
<td class="photo-cell">
    @if($hasPhoto)
        <div class="photo-box"><img src="{{ $photoPath }}"></div>
    @else
        <div class="photo-ph">Passport<br>Photo</div>
    @endif
    <div class="photo-label">Passport Photograph</div>
</td>
</tr>
</table>

{{-- ACADEMIC DETAILS --}}
<div class="sec">Academic Details</div>
<table class="tbl">
    <tr>
        <td class="k">Class</td><td class="v">{{ $student->class?->name ?? '—' }}</td>
        <td class="k">Programme</td><td class="v">{{ strtoupper($student->program?->name ?? '—') }}</td>
    </tr>
    <tr>
        <td class="k">Residential Status</td><td class="v">{{ ucfirst($student->status ?? 'Day') }}{{ $isPending ? ' (Pending)' : '' }}</td>
        @if($autoHouse)
        <td class="k">House Allocated</td><td class="v">{{ strtoupper($houseText) }}{{ $isPending ? ' (PENDING)' : '' }}</td>
        @else
        <td class="k">Academic Year</td><td class="v">{{ $student->academicYear?->name ?? '—' }}</td>
        @endif
    </tr>
    <tr>
        <td class="k">Aggregate</td><td class="v">{{ $student->aggregate ?? '—' }}</td>
        <td class="k">Raw Score</td><td class="v">{{ $student->formatted_raw_score }}</td>
    </tr>
    <tr>
        <td class="k">Basic School</td><td class="v">{{ strtoupper($student->basic_school ?? '—') }}</td>
        <td class="k">Region / District</td><td class="v">{{ $student->region ?? '—' }} / {{ $student->district ?? '—' }}</td>
    </tr>
</table>


{{-- HEALTH --}}
@if($health)
<div class="sec">Health Information</div>
<table class="tbl">
    <tr>
        <td class="k">Blood Group</td><td class="v">{{ $health->blood_group ?? '—' }}</td>
        <td class="k">Known Disabilities</td><td class="v">{{ $health->disabilities ?: 'None' }}</td>
    </tr>
    <tr>
        <td class="k">Allergies</td><td class="v">{{ $health->allergies ?: 'None' }}</td>
        <td class="k">Medications</td><td class="v">{{ $health->medical_conditions ?: 'None' }}</td>
    </tr>
</table>
@endif

{{-- GUARDIAN 1 --}}
@if($g1)
<div class="sec">Parent / Guardian 1</div>
<table class="tbl">
    <tr>
        <td class="k">Name</td><td class="v"><strong>{{ strtoupper($g1->name) }}</strong></td>
        <td class="k">Relationship</td><td class="v">{{ ucfirst($g1->relationship ?? '—') }}</td>
    </tr>
    <tr>
        <td class="k">Occupation</td><td class="v">{{ strtoupper($g1->occupation ?? '—') }}</td>
        <td class="k">Phone</td><td class="v">{{ $g1->phone_number }}</td>
    </tr>
    <tr>
        <td class="k">Home Town</td><td class="v">{{ strtoupper($g1->hometown ?? '—') }}</td>
        <td class="k">Email</td><td class="v">{{ $g1->email ?? '—' }}</td>
    </tr>
    <tr>
        <td class="kw">Address</td><td colspan="3" class="vw">{{ $g1->address ?? '—' }}</td>
    </tr>
</table>
@endif

{{-- GUARDIAN 2 --}}
@if($g2)
<div class="sec">Parent / Guardian 2</div>
<table class="tbl">
    <tr>
        <td class="k">Name</td><td class="v"><strong>{{ strtoupper($g2->name) }}</strong></td>
        <td class="k">Relationship</td><td class="v">{{ ucfirst($g2->relationship ?? '—') }}</td>
    </tr>
    <tr>
        <td class="k">Occupation</td><td class="v">{{ strtoupper($g2->occupation ?? '—') }}</td>
        <td class="k">Phone</td><td class="v">{{ $g2->phone_number }}</td>
    </tr>
    <tr>
        <td class="k">Home Town</td><td class="v">{{ strtoupper($g2->hometown ?? '—') }}</td>
        <td class="k">Email</td><td class="v">{{ $g2->email ?? '—' }}</td>
    </tr>
    <tr>
        <td class="kw">Address</td><td colspan="3" class="vw">{{ $g2->address ?? '—' }}</td>
    </tr>
</table>
@endif

{{-- BOARDING NOTICE --}}
@if(strtolower($student->status ?? '') === 'boarding' && ($student->is_full ?? false))
<div class="notice">
    <div class="notice-title-wrap"><span class="notice-title">Very Important Notice</span></div>
    <div class="notice-bar"></div>
    <p class="notice-body">We wish to inform you that the <strong>BOARDING FACILITY</strong> is currently <strong>full</strong>. Consequently, you are required to <strong>commute from home</strong> until you are officially notified to report to the boarding house.</p>
    <p class="notice-body">We sincerely regret any inconvenience this may cause and appreciate your patience and understanding.</p>
</div>
@endif

</div>

{{-- FOOTER --}}
<div class="footer">
    {{ strtoupper($school->name) }} &nbsp;&bull;&nbsp; Student Personal Record &nbsp;&bull;&nbsp;
    {{ $student->index_number }}
    @if($student->student_id_number) &nbsp;&bull;&nbsp; {{ $student->student_id_number }} @endif
    &nbsp;&bull;&nbsp; Generated {{ now()->format('d F Y') }}
</div>

</div>
</body>
</html>
