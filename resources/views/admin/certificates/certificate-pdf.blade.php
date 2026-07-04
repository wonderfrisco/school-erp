<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
@page { size: A4 landscape; margin: 0; }
body { font-family: 'DejaVu Serif', serif; background: #fff; width: 297mm; }

/* ── Outer wrap: table-cell padding for reliable DomPDF margins ── */
.wrap { width:100%; border-collapse:collapse; }
.wrap td { padding: 5mm; }

/* ── Multi-layer border frame ── */
.b1 { border: 6px solid #1e3a8a; padding: 4px; background: #fff; }
.b2 { border: 2px solid #c8a400; padding: 3px; background: #fff; }
.b3 { border: 1px solid #1e3a8a; padding: 6mm 7mm; background: #fff; position: relative; }

/* ── Background micro-pattern (fixed, behind content) ── */
.bg-dots {
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18'%3E%3Ccircle cx='9' cy='9' r='0.9' fill='%231e3a8a' opacity='0.45'/%3E%3C/svg%3E");
    background-repeat: repeat;
    opacity: 0.055;
    z-index: 0;
}

/* ── Watermark ── */
.watermark {
    position: fixed;
    top: 50%; left: 50%;
    transform: translate(-50%, -50%);
    z-index: 0;
    opacity: 0.07;
    width: 160px;
    height: 160px;
}
.watermark img { width: 160px; height: 160px; object-fit: contain; display: block; }
.watermark-text {
    position: fixed;
    top: 50%; left: 50%;
    transform: translate(-50%, -50%) rotate(-22deg);
    font-size: 62px;
    color: rgba(30,58,138,0.05);
    font-weight: bold;
    text-transform: uppercase;
    white-space: nowrap;
    z-index: 0;
    letter-spacing: 4px;
}

/* ── Corner ornaments ── */
.corner { position: absolute; width: 52px; height: 52px; z-index: 2; }
.corner-tl { top: -1px; left: -1px; }
.corner-tr { top: -1px; right: -1px; }
.corner-bl { bottom: -1px; left: -1px; }
.corner-br { bottom: -1px; right: -1px; }

/* ── All visible content above the watermark ── */
.cert-body { position: relative; z-index: 1; }

/* ── Header table ── */
.hdr { width:100%; border-collapse:collapse; table-layout:fixed; margin-bottom:4px; }
.hdr td { vertical-align:middle; padding:0; }
.hdr-logo { width:58px; }
.hdr-mid  { text-align:center; padding:0 6px; }
.hdr-photo { width:58px; text-align:right; }

.school-name {
    font-size: 15px; font-weight: bold; color: #1e3a8a;
    text-transform: uppercase; letter-spacing: 2.5px;
    font-family: 'DejaVu Sans', sans-serif;
}
.school-sub {
    font-size: 7px; color: #6b7280; margin-top: 2px;
    font-family: 'DejaVu Sans', sans-serif; letter-spacing: 0.5px;
}

/* ── Ornamental divider ── */
.orn-rule {
    text-align: center; margin: 5px 0 3px;
    font-size: 11px; color: #c8a400;
    font-family: 'DejaVu Serif', serif;
    letter-spacing: 2px;
}
.orn-rule-line {
    border: none; border-top: 1.5px solid #c8a400;
    width: 60%; margin: 0 auto;
}

/* ── Certificate title ── */
.cert-title {
    font-size: 20px; color: #1e3a8a; font-style: italic;
    text-align: center; font-family: 'DejaVu Serif', serif;
    letter-spacing: 1px; margin: 3px 0;
}
.cert-title-under {
    font-size: 7px; font-family: 'DejaVu Sans', sans-serif;
    color: #6b7280; text-transform: uppercase;
    letter-spacing: 4px; text-align: center; margin-bottom: 4px;
}

/* ── Achievement tier band ── */
.tier-band {
    text-align: center; padding: 4px 0; margin: 5px 0;
    font-family: 'DejaVu Sans', sans-serif;
    font-size: 8.5px; font-weight: bold;
    letter-spacing: 4px; text-transform: uppercase;
    border-top: 1px solid rgba(255,255,255,0.3);
    border-bottom: 1px solid rgba(255,255,255,0.3);
}

/* ── Body 2-column layout ── */
.body-tbl { width:100%; border-collapse:collapse; table-layout:fixed; margin-top: 6px; }
.body-tbl > tbody > tr > td { vertical-align:top; padding:0; }

/* Left col: photo + student info */
.col-left { width:33%; padding-right:10px; text-align:center; }

.photo-box {
    width: 72px; height: 88px;
    border: 3px solid #c8a400;
    border-radius: 4px;
    margin: 0 auto 7px;
    overflow: hidden;
}
.photo-box img { width:72px; height:88px; object-fit:cover; object-position:top; display:block; }
.photo-init {
    width: 72px; height: 88px;
    background: #eff6ff; border-radius: 2px;
    font-size: 28px; font-weight: bold; color: #1e3a8a;
    font-family: 'DejaVu Serif', serif;
    text-align: center; line-height: 88px;
}

.stu-name {
    font-size: 12px; font-weight: bold; color: #1e3a8a;
    text-transform: uppercase; letter-spacing: 0.5px;
    font-family: 'DejaVu Serif', serif; line-height: 1.2;
}
.stu-idx {
    font-size: 7px; color: #9ca3af; margin-top: 2px;
    font-family: 'DejaVu Sans', sans-serif; letter-spacing: 0.5px;
}
.col-divider {
    border: none; border-top: 1px solid #e5e7eb;
    margin: 7px auto; width: 80%;
}

/* Chips */
.chip-lbl {
    font-size: 6.5px; color: #9ca3af; text-transform: uppercase;
    letter-spacing: 0.8px; font-family: 'DejaVu Sans', sans-serif;
    margin-bottom: 2px;
}
.chip {
    display: inline-block; padding: 2px 10px; border-radius: 12px;
    font-size: 7.5px; font-family: 'DejaVu Sans', sans-serif;
    font-weight: bold; margin-bottom: 5px;
}
.chip-blue { background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; }
.chip-gold { background:#fffbeb; color:#92400e; border:1px solid #fde68a; }

/* Score pill */
.score-pill {
    display: inline-block; padding: 3px 14px; border-radius: 20px;
    font-size: 8px; font-weight: bold; margin-top: 4px;
    font-family: 'DejaVu Sans', sans-serif;
}

/* Right col: certification text */
.col-right {
    width: 67%;
    padding-left: 12px;
    border-left: 1.5px solid #e8c84a;
}

.certify-label {
    font-size: 7px; font-family: 'DejaVu Sans', sans-serif;
    color: #9ca3af; text-transform: uppercase;
    letter-spacing: 3px; margin-bottom: 8px;
    text-align: center;
}

/* Drop-cap via table (DomPDF reliable) */
.dropcap-tbl { width:100%; border-collapse:collapse; margin-bottom:8px; }
.dropcap-tbl td { vertical-align:top; padding:0; }
.dropcap-cell { width:26px; padding-right:2px; }
.dropcap-letter {
    font-size: 44px; color: #c8a400; font-weight: bold;
    font-family: 'DejaVu Serif', serif;
    line-height: 0.78; display:block;
}
.cert-text {
    font-size: 9px; color: #374151; line-height: 1.7;
    font-family: 'DejaVu Serif', serif; text-align: justify;
}
.cert-text strong { color: #1e3a8a; }

.gold-rule { border:none; border-top:1px solid #c8a400; margin: 9px 0; }

/* Stats row */
.stats-tbl { width:100%; border-collapse:collapse; margin-bottom:8px; }
.stats-tbl td { text-align:center; padding:4px 6px; }
.stat-val { font-size:13px; font-weight:bold; color:#1e3a8a; font-family:'DejaVu Serif',serif; }
.stat-lbl { font-size:6.5px; color:#9ca3af; text-transform:uppercase; letter-spacing:0.5px; font-family:'DejaVu Sans',sans-serif; margin-top:1px; }
.stat-div { border-right:1px solid #e5e7eb; }

/* Formal date */
.formal-date {
    font-size: 8.5px; color: #555; font-style: italic;
    font-family: 'DejaVu Serif', serif; margin-top: 8px;
    text-align: right;
}

/* ── Footer: 4 columns ── */
.footer-tbl { width:100%; border-collapse:collapse; margin-top:10px; border-top:1px solid #e5e7eb; padding-top:6px; }
.footer-tbl td { text-align:center; vertical-align:bottom; padding:6px 6px 0; }
.sig-sp { height:22px; }
.sig-line { border-top:1px solid #374151; padding-top:3px; }
.sig-lbl { font-size:7.5px; font-weight:bold; color:#374151; font-family:'DejaVu Sans',sans-serif; }
.sig-sub { font-size:6px; color:#9ca3af; margin-top:1px; font-family:'DejaVu Sans',sans-serif; }

/* Serial + QR */
.serial-lbl { font-size:6px; color:#9ca3af; text-transform:uppercase; letter-spacing:0.8px; font-family:'DejaVu Sans',sans-serif; }
.serial-val { font-size:6.5px; font-weight:bold; color:#1e3a8a; font-family:'DejaVu Sans',sans-serif; letter-spacing:0.3px; word-break:break-all; }
.qr-img { width:52px; height:52px; display:block; margin:0 auto 3px; }

/* Logo helpers */
.logo-img { width:50px; height:50px; object-fit:contain; display:block; }
.logo-circle {
    width:50px; height:50px; border-radius:50%;
    border:2px solid #1e3a8a; background:#eff6ff;
    text-align:center; line-height:50px;
    font-size:16px; font-weight:bold; color:#1e3a8a;
    font-family:'DejaVu Sans',sans-serif; display:block;
}
</style>
</head>
<body>
@include('partials.pdf-watermark')

{{-- Fixed background elements (rendered behind everything) --}}
<div class="bg-dots"></div>
@if($logoData)
<div class="watermark">
    <img src="data:{{ $logoMime }};base64,{{ $logoData }}" alt="">
</div>
@else
<div class="watermark-text">{{ strtoupper($school->name) }}</div>
@endif

<table class="wrap"><tr><td>
<div class="b1"><div class="b2"><div class="b3">

    {{-- ── Corner ornaments ── --}}
    <div class="corner corner-tl">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52" width="52" height="52">
            <path d="M1 1 L1 43 L6 43 L6 6 L43 6 L43 1 Z" fill="#1e3a8a"/>
            <path d="M8 8 L8 38 L10 38 L10 10 L38 10 L38 8 Z" fill="#c8a400"/>
            <circle cx="4" cy="4" r="4" fill="#c8a400"/>
            <polygon points="6,42 3.5,45.5 1,42 3.5,38.5" fill="#c8a400"/>
            <polygon points="42,6 45.5,3.5 42,1 38.5,3.5" fill="#c8a400"/>
        </svg>
    </div>
    <div class="corner corner-tr">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52" width="52" height="52">
            <path d="M51 1 L51 43 L46 43 L46 6 L9 6 L9 1 Z" fill="#1e3a8a"/>
            <path d="M44 8 L44 38 L42 38 L42 10 L14 10 L14 8 Z" fill="#c8a400"/>
            <circle cx="48" cy="4" r="4" fill="#c8a400"/>
            <polygon points="46,42 48.5,45.5 51,42 48.5,38.5" fill="#c8a400"/>
            <polygon points="10,6 6.5,3.5 10,1 13.5,3.5" fill="#c8a400"/>
        </svg>
    </div>
    <div class="corner corner-bl">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52" width="52" height="52">
            <path d="M1 51 L1 9 L6 9 L6 46 L43 46 L43 51 Z" fill="#1e3a8a"/>
            <path d="M8 44 L8 14 L10 14 L10 42 L38 42 L38 44 Z" fill="#c8a400"/>
            <circle cx="4" cy="48" r="4" fill="#c8a400"/>
            <polygon points="6,10 3.5,6.5 1,10 3.5,13.5" fill="#c8a400"/>
            <polygon points="42,46 45.5,48.5 42,51 38.5,48.5" fill="#c8a400"/>
        </svg>
    </div>
    <div class="corner corner-br">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52" width="52" height="52">
            <path d="M51 51 L51 9 L46 9 L46 46 L9 46 L9 51 Z" fill="#1e3a8a"/>
            <path d="M44 44 L44 14 L42 14 L42 42 L14 42 L14 44 Z" fill="#c8a400"/>
            <circle cx="48" cy="48" r="4" fill="#c8a400"/>
            <polygon points="46,10 48.5,6.5 51,10 48.5,13.5" fill="#c8a400"/>
            <polygon points="10,46 6.5,48.5 10,51 13.5,48.5" fill="#c8a400"/>
        </svg>
    </div>

    <div class="cert-body">

    {{-- ══ HEADER ══ --}}
    <table class="hdr">
        <tr>
            {{-- Logo --}}
            <td class="hdr-logo">
                @if($logoData)
                <img src="data:{{ $logoMime }};base64,{{ $logoData }}" class="logo-img" alt="Logo">
                @else
                <div class="logo-circle">{{ strtoupper(substr($school->name, 0, 2)) }}</div>
                @endif
            </td>

            {{-- School info --}}
            <td class="hdr-mid">
                <div class="school-name">{{ strtoupper($school->name) }}</div>
                <div class="school-sub">{{ $school->address }}</div>
                @if($school->motto)
                <div class="school-sub" style="font-style:italic;margin-top:1px;">"{{ $school->motto }}"</div>
                @endif
                <div class="orn-rule">&diams; &mdash; &diams;</div>
                <div class="cert-title">{{ $school->certificateTitle() }}</div>
                <div class="cert-title-under">of Achievement</div>
            </td>

            {{-- Student photo --}}
            <td class="hdr-photo">
                @if($photoData)
                <div class="photo-box" style="margin-left:auto;margin-right:0;">
                    <img src="data:image/jpeg;base64,{{ $photoData }}" alt="Photo">
                </div>
                @else
                <div class="photo-init" style="margin-left:auto;margin-right:0;">
                    {{ strtoupper(substr($student->full_name, 0, 1)) }}
                </div>
                @endif
            </td>
        </tr>
    </table>

    {{-- ══ ACHIEVEMENT TIER BAND ══ --}}
    @if($tierLabel)
    <div class="tier-band" style="background:{{ $tierBg }};color:{{ $tierColor }};">
        &diams; &nbsp; {{ strtoupper($tierLabel) }} &nbsp; &diams;
    </div>
    @else
    <hr style="border:none;border-top:1px solid #e5e7eb;margin:5px 0;">
    @endif

    {{-- ══ BODY (2 columns) ══ --}}
    <table class="body-tbl">
        <tr>

            {{-- LEFT: Student profile --}}
            <td class="col-left">
                @if(!$photoData)
                {{-- Show photo here if not shown in header --}}
                <div class="photo-init">{{ strtoupper(substr($student->full_name, 0, 1)) }}</div>
                @endif

                <div class="stu-name">{{ $student->full_name }}</div>
                <div class="stu-idx">Index: {{ $student->index_number }}</div>

                <hr class="col-divider">

                @if($student->program)
                <div class="chip-lbl">Programme</div>
                <div><span class="chip chip-blue">{{ $student->program->name }}</span></div>
                @endif

                @if($student->class)
                <div class="chip-lbl">Class</div>
                <div><span class="chip chip-gold">{{ $student->class->name }}</span></div>
                @endif

                @if($certificate->academicYear)
                <div class="chip-lbl">Academic Year</div>
                <div><span class="chip chip-blue">{{ $certificate->academicYear->name }}</span></div>
                @endif

                @if($avgScore !== null)
                <hr class="col-divider">
                <div><span class="score-pill" style="background:{{ $tierBg }};color:{{ $tierColor }};">
                    {{ number_format($avgScore, 1) }}% &bull; {{ $tierLabel }}
                </span></div>
                @endif
            </td>

            {{-- RIGHT: Certification text --}}
            <td class="col-right">
                <div class="certify-label">This is to Certify</div>

                {{-- Drop cap via table (DomPDF-safe) --}}
                <table class="dropcap-tbl">
                    <tr>
                        <td class="dropcap-cell">
                            <span class="dropcap-letter">T</span>
                        </td>
                        <td>
                            <span class="cert-text">his is to certify that
                            <strong>{{ strtoupper($student->full_name) }}</strong>,
                            bearing Index Number <strong>{{ $student->index_number }}</strong>,
                            has successfully completed the prescribed course of study for the
                            <strong>{{ $student->program?->name ?? 'General' }}</strong> programme
                            at <strong>{{ $school->name }}</strong>
                            @if($certificate->academicYear)
                            during the <strong>{{ $certificate->academicYear->name }}</strong> academic year
                            @endif
                            and is hereby awarded this certificate in recognition of their
                            academic accomplishment and dedication.</span>
                        </td>
                    </tr>
                </table>

                <hr class="gold-rule">

                {{-- Achievement stats (if grades available) --}}
                @if($totalCount > 0)
                <table class="stats-tbl">
                    <tr>
                        <td class="stat-div">
                            <div class="stat-val">{{ number_format($avgScore, 1) }}%</div>
                            <div class="stat-lbl">Overall Average</div>
                        </td>
                        <td class="stat-div">
                            <div class="stat-val">{{ $totalPassed }}/{{ $totalCount }}</div>
                            <div class="stat-lbl">Subjects Passed</div>
                        </td>
                        <td>
                            <div class="stat-val" style="color:{{ $tierBg }};">{{ $tierLabel }}</div>
                            <div class="stat-lbl">Classification</div>
                        </td>
                    </tr>
                </table>
                @else
                <div style="font-size:8px;color:#9ca3af;font-family:'DejaVu Sans',sans-serif;text-align:center;margin:6px 0;">
                    Certificate of Programme Completion
                </div>
                @endif

                <div class="formal-date">
                    Given this {{ now()->format('jS') }} day of {{ now()->format('F, Y') }}.
                </div>
            </td>
        </tr>
    </table>

    {{-- ══ FOOTER: 4 columns ── sig | sig | seal | QR+serial ══ --}}
    <table class="footer-tbl">
        <tr>
            {{-- Class Teacher --}}
            <td style="width:25%;">
                <div class="sig-sp"></div>
                <div class="sig-line">
                    <div class="sig-lbl">Class Teacher</div>
                    <div class="sig-sub">{{ $school->name }}</div>
                </div>
            </td>

            {{-- Headmaster --}}
            <td style="width:25%;">
                <div class="sig-sp"></div>
                <div class="sig-line">
                    <div class="sig-lbl">{{ $school->headmaster_name ?? 'Headmaster / Headmistress' }}</div>
                    <div class="sig-sub">{{ $school->name }}</div>
                </div>
            </td>

            {{-- Official seal --}}
            <td style="width:25%;vertical-align:bottom;">
                <div style="width:68px;height:68px;border-radius:50%;border:3px solid #1e3a8a;background:#eff6ff;margin:0 auto;position:relative;">
                    <div style="position:absolute;top:4px;left:4px;width:56px;height:56px;border-radius:50%;border:1.5px dashed #c8a400;text-align:center;">
                        <div style="padding-top:9px;">
                            <div style="font-size:5.5px;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px;font-family:'DejaVu Sans',sans-serif;">Official</div>
                            <div style="font-size:15px;font-weight:bold;color:#1e3a8a;font-family:'DejaVu Serif',serif;line-height:1.1;">{{ strtoupper(substr(preg_replace('/[^A-Za-z]/','', $school->name), 0, 3)) }}</div>
                            <div style="font-size:5px;color:#9ca3af;text-transform:uppercase;letter-spacing:0.5px;font-family:'DejaVu Sans',sans-serif;">Seal</div>
                        </div>
                    </div>
                </div>
            </td>

            {{-- QR + serial --}}
            <td style="width:25%;text-align:right;vertical-align:bottom;">
                <img src="{{ $qrCode }}" class="qr-img" alt="QR">
                <div class="serial-lbl">Certificate No.</div>
                <div class="serial-val">{{ $serialNo }}</div>
                <div class="serial-lbl" style="margin-top:2px;">Scan to verify authenticity</div>
            </td>
        </tr>
    </table>

    </div>{{-- end cert-body --}}
</div></div></div>
</td></tr></table>

</body>
</html>
