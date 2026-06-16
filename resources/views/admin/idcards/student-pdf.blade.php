<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: Arial, Helvetica, sans-serif; }

/* CR80 landscape: 85.6mm × 54mm = 242.65pt × 153.07pt */
@page { size: 242.65pt 153.07pt; margin: 0; }

/* ════════════════════════════════════════════════════
   FRONT — all layout via position:absolute (no flex)
   Left section : 0 – 168pt
   Right panel  : 168pt – 242.65pt  (74.65pt wide)
   ════════════════════════════════════════════════════ */
.card-front {
    width: 242.65pt; height: 153.07pt;
    position: relative; overflow: hidden;
    background: {{ $progColor['bg'] }};
    page-break-after: always;
}

/* Top / bottom accent bars */
.top-accent    { position:absolute; top:0;    left:0; right:0; height:3pt; background:{{ $progColor['accent'] }}; }
.bottom-accent { position:absolute; bottom:0; left:0; right:0; height:3pt; background:{{ $progColor['accent'] }}; }

/* Right panel subtle overlay */
.right-panel-bg { position:absolute; top:0; bottom:0; left:168pt; right:0; background:rgba(0,0,0,0.18); }

/* Vertical accent separator */
.vert-sep { position:absolute; top:0; bottom:0; left:168pt; width:2pt; background:{{ $progColor['accent'] }}; }

/* ── LEFT SECTION ── */

/* School logo circle */
.logo-wrap {
    position:absolute; top:12pt; left:14pt;
    width:26pt; height:26pt;
    border:1.5pt solid {{ $progColor['accent'] }};
    border-radius:50%; overflow:hidden;
    background:rgba(255,255,255,0.10); text-align:center;
}
.logo-wrap img   { width:100%; height:100%; }
.logo-initials   { font-size:10pt; font-weight:bold; color:{{ $progColor['accent'] }}; line-height:26pt; }

/* School name — 7pt so two lines end by ~31pt, well clear of tagline */
.school-name {
    position:absolute; top:12pt; left:50pt; right:80pt;
    font-size:7pt; font-weight:bold; color:#ffffff;
    text-transform:uppercase; letter-spacing:0.4pt; line-height:1.3;
    overflow:hidden;
}
/* School tagline — starts at 34pt, safely below any 2-line school name */
.school-tagline {
    position:absolute; top:34pt; left:50pt; right:80pt;
    font-size:4pt; color:rgba(255,255,255,0.50); line-height:1.3;
    overflow:hidden;
}

/* Horizontal dividers */
.h-div-top {
    position:absolute; top:47pt; left:14pt; right:80pt;
    height:0.5pt; background:rgba(255,255,255,0.15);
}
/* ── CONTENT FIELDS (below school header divider) ── */
/* Flow wrapper: fields stack naturally after the name — no gap when name is short */
.content-wrap {
    position:absolute; top:50pt; left:14pt; right:80pt;
    overflow:hidden; height:98pt;
}
.id-header-label {
    font-size:4.5pt; font-weight:bold;
    text-transform:uppercase; letter-spacing:1pt;
    color:{{ $progColor['accent'] }};
    margin-bottom:3pt;
}
.student-name {
    font-size:7pt; font-weight:bold; color:#ffffff;
    line-height:1.2; margin-bottom:4pt;
}
.fi-lbl      { font-size:3pt; color:rgba(255,255,255,0.42); text-transform:uppercase; letter-spacing:0.7pt; }
.fi-val      { font-size:5.5pt; font-weight:bold; color:#ffffff; line-height:1.25; }
.fi-val-mono { font-size:6pt; font-weight:bold; color:#ffffff; font-family:'Courier New',monospace; }
.fi-item     { margin-bottom:4pt; }
.fi-validity { font-size:4pt; color:rgba(255,255,255,0.55); margin-top:1pt; }

/* ── RIGHT PANEL — circular passport photo ── */
/* Right panel is 74.65pt wide; circle 50pt → centred: right ≈ 12pt */
.front-photo {
    position:absolute; top:42pt; right:12pt;
    width:50pt; height:50pt;
    border:2.5pt solid {{ $progColor['accent'] }};
    border-radius:50%; overflow:hidden;
    background:rgba(255,255,255,0.10); text-align:center;
}
.front-photo img { width:100%; height:100%; border-radius:50%; }
.front-photo-ph  { font-size:18pt; color:rgba(255,255,255,0.28); line-height:50pt; }


/* ════════════════════════════════════════════════════
   BACK CARD — no flex
   Photo (right) + QR below | Info block (left)
   ════════════════════════════════════════════════════ */
.card-back {
    width:242.65pt; height:153.07pt;
    position:relative; overflow:hidden; background:#f8fafc;
}
.back-top-bar    { position:absolute; top:0;    left:0; right:0; height:28pt; background:{{ $progColor['bg'] }}; }
.back-bottom-bar { position:absolute; bottom:0; left:0; right:0; height:4pt;  background:{{ $progColor['accent'] }}; }

/* Back header */
.back-logo-wrap {
    position:absolute; top:5pt; left:8pt;
    width:18pt; height:18pt;
    background:rgba(255,255,255,0.15); border-radius:50%;
    border:1.5pt solid {{ $progColor['accent'] }};
    overflow:hidden; text-align:center;
}
.back-logo-wrap img { width:100%; height:100%; }
.back-logo-init     { font-size:7pt; font-weight:bold; color:{{ $progColor['accent'] }}; line-height:18pt; }
.back-school-name {
    position:absolute; top:7pt; left:33pt; right:50pt;
    font-size:5.5pt; font-weight:bold; color:rgba(255,255,255,0.95);
    text-transform:uppercase; letter-spacing:0.4pt; line-height:1.25;
}
.back-badge {
    position:absolute; top:8pt; right:8pt;
    font-size:5pt; font-weight:bold;
    color:{{ $progColor['bg'] }}; background:{{ $progColor['accent'] }};
    padding:2pt 5pt; border-radius:2pt;
    text-transform:uppercase; letter-spacing:0.5pt;
}

/* Back: QR code (enlarged — photo is now on front) */
.back-qr-wrap { position:absolute; top:33pt; right:8pt; width:64pt; text-align:center; }
.back-qr-wrap img { width:64pt; height:64pt; display:block; }
.back-qr-label { font-size:3.5pt; color:#9ca3af; text-align:center; margin-top:2pt; line-height:1.3; }

/* Back info block */
.back-info { position:absolute; top:33pt; left:8pt; right:80pt; }
.found-box {
    background:#fff7ed; border:0.75pt solid #fed7aa;
    border-left:2.5pt solid {{ $progColor['accent'] }};
    border-radius:2pt; padding:3pt 5pt; margin-bottom:5pt;
}
.found-title { font-size:5pt; font-weight:bold; color:#92400e; text-transform:uppercase; letter-spacing:0.3pt; margin-bottom:2pt; }
.found-text  { font-size:4.5pt; color:#78350f; line-height:1.4; }
.contact-title { font-size:4.5pt; font-weight:bold; color:#374151; text-transform:uppercase; letter-spacing:0.3pt; margin-bottom:3pt; }
.contact-row   { font-size:5pt; color:#374151; margin-bottom:2pt; line-height:1.3; }
.contact-icon  { font-weight:bold; color:{{ $progColor['bg'] }}; }

/* Signature block — sits above footer */
.sig-block {
    position:absolute; bottom:18pt; left:8pt; width:90pt;
}
.sig-img { display:block; max-width:80pt; max-height:22pt; margin-bottom:1.5pt; }
.sig-line { width:80pt; height:0.5pt; background:#374151; margin-bottom:2pt; }
.sig-title { font-size:4pt; color:#6b7280; text-transform:uppercase; letter-spacing:0.5pt; }
.sig-name  { font-size:4.5pt; font-weight:bold; color:#374151; margin-top:0.5pt; }

/* Back footer */
.back-footer-line { position:absolute; bottom:13.5pt; left:8pt; right:8pt; height:0.5pt; background:#e5e7eb; }
.back-serial { position:absolute; bottom:6.5pt; left:8pt;  font-size:4pt;   color:#9ca3af; font-family:'Courier New',monospace; }
.back-expiry { position:absolute; bottom:6.5pt; right:8pt; font-size:4.5pt; color:#6b7280; }
.back-expiry strong { color:#374151; }
</style>
</head>
<body>

{{-- ═══════════════════════ FRONT ═══════════════════════ --}}
<div class="card-front">
    <div class="top-accent"></div>
    <div class="bottom-accent"></div>
    <div class="right-panel-bg"></div>
    <div class="vert-sep"></div>

    {{-- School logo --}}
    <div class="logo-wrap">
        @if($logoB64)
            <img src="data:{{ $logoMime }};base64,{{ $logoB64 }}" alt="logo">
        @else
            <div class="logo-initials">{{ strtoupper(substr($school->name, 0, 2)) }}</div>
        @endif
    </div>

    {{-- School name + tagline --}}
    <div class="school-name">{{ $school->name }}</div>
    @if($school->address)
    <div class="school-tagline">{{ Str::limit($school->address, 48) }}</div>
    @elseif($school->email)
    <div class="school-tagline">{{ $school->email }}</div>
    @endif

    {{-- Top divider (separates school header from card body) --}}
    <div class="h-div-top"></div>

    {{-- Content flow wrapper: fields stack right below the name — short names don't leave a gap --}}
    <div class="content-wrap">

    {{-- "STUDENT IDENTIFICATION CARD" header --}}
    <div class="id-header-label">Student Identification Card</div>

    {{-- Full name — no fixed height; wraps to 2 lines for long names, gap auto-adjusts --}}
    <div class="student-name">{{ $model->full_name }}</div>

    {{-- Student ID --}}
    <div class="fi-item">
        <div class="fi-lbl">Student ID</div>
        <div class="fi-val-mono">{{ $model->student_id_number ?? '—' }}</div>
    </div>

    {{-- Programme --}}
    <div class="fi-item">
        <div class="fi-lbl">Programme</div>
        <div class="fi-val">{{ $model->program ? (string)$model->program : '—' }}</div>
    </div>

    {{-- House --}}
    <div class="fi-item">
        <div class="fi-lbl">House</div>
        <div class="fi-val">{{ $model->house?->name ?? '—' }}</div>
    </div>

    {{-- Academic Year / Validity --}}
    <div class="fi-item">
        <div class="fi-lbl">Academic Year</div>
        <div class="fi-val">{{ $academicYearName ?? '—' }}</div>
        @if($expiryDate)
        <div class="fi-validity">Valid until {{ $expiryDate }}</div>
        @endif
    </div>

    {{-- Status --}}
    <div class="fi-item">
        <div class="fi-lbl">Status</div>
        <div class="fi-val">{{ $model->status ? ucwords(str_replace(['_','-'], ' ', $model->status)) : 'Active' }}</div>
    </div>

    </div>{{-- /content-wrap --}}

    {{-- Right panel: passport photo --}}
    <div class="front-photo">
        @if($photoB64)
            <img src="data:{{ $photoMime }};base64,{{ $photoB64 }}" alt="photo">
        @else
            <div class="front-photo-ph">&#128100;</div>
        @endif
    </div>
</div>

{{-- ═══════════════════════ BACK ═══════════════════════ --}}
<div class="card-back">
    <div class="back-top-bar"></div>
    <div class="back-bottom-bar"></div>

    <div class="back-logo-wrap">
        @if($logoB64)
            <img src="data:{{ $logoMime }};base64,{{ $logoB64 }}" alt="logo">
        @else
            <div class="back-logo-init">{{ strtoupper(substr($school->name, 0, 2)) }}</div>
        @endif
    </div>
    <div class="back-school-name">{{ $school->name }}</div>
    <div class="back-badge">Student ID</div>

    {{-- Back: QR code — explicit width/height so DomPDF never divides by 0 --}}
    <div class="back-qr-wrap">
        <img src="{{ $qrCode }}" alt="QR" width="64" height="64">
        <div class="back-qr-label">Scan to verify</div>
    </div>

    {{-- Info block --}}
    <div class="back-info">
        <div class="found-box">
            <div class="found-title">If Found, Please Return To:</div>
            <div class="found-text">
                {{ $school->name }}<br>
                @if($school->address){{ $school->address }}<br>@endif
                @if($school->phone)Tel: {{ $school->phone }}@endif
            </div>
        </div>
        <div class="contact-title">Contact Information</div>
        @if($school->phone)
        <div class="contact-row"><span class="contact-icon">Tel: </span>{{ $school->phone }}</div>
        @endif
        @if($school->email)
        <div class="contact-row"><span class="contact-icon">Email: </span>{{ $school->email }}</div>
        @endif
    </div>

    {{-- Signature block --}}
    <div class="sig-block">
        @if($sigB64)
            <img class="sig-img" src="data:{{ $sigMime }};base64,{{ $sigB64 }}" alt="signature">
        @endif
        <div class="sig-line"></div>
        <div class="sig-title">Head of School</div>
        @if($headName)
        <div class="sig-name">{{ $headName }}</div>
        @endif
    </div>

    <div class="back-footer-line"></div>
    <div class="back-serial">S/N: {{ $serial }}</div>
    @if($expiryDate)
    <div class="back-expiry">Valid until <strong>{{ $expiryDate }}</strong></div>
    @endif
</div>

</body>
</html>
