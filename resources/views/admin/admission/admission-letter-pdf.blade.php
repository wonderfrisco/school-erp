<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 11px;
            color: #111;
        }

        /* ── Page border ── */
        @page {
            margin: 10mm;
        }

        .border-frame {
            position: fixed;
            top: 4mm;
            left: 4mm;
            right: 4mm;
            bottom: 4mm;
            border: 2.5pt solid #1a3a6b;
            pointer-events: none;
            z-index: 1000;
        }

        .border-frame-inner {
            position: fixed;
            top: 6.5mm;
            left: 6.5mm;
            right: 6.5mm;
            bottom: 6.5mm;
            border: 0.75pt solid #1a3a6b;
            pointer-events: none;
            z-index: 1000;
        }

        .page {
            padding: 15mm 18mm;
        }

        /* ── Watermark ── */
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.06;
            z-index: -1;
        }

        .watermark img {
            width: 130mm;
            height: 130mm;
            object-fit: contain;
        }

        /* ── Header ── */
        .header-name {
            text-align: center;
            font-size: 22px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 1mm;
        }

        .header-sub {
            text-align: center;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 0.5mm;
        }

        .header-box {
            text-align: center;
            font-size: 10px;
            margin-bottom: 3mm;
        }

        /* ── Meta table ── */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin: 2mm 0;
        }

        .meta-table td {
            vertical-align: top;
            font-size: 10px;
        }

        .meta-left {
            width: 35%;
            line-height: 1.9;
        }

        .meta-logo {
            width: 30%;
            text-align: center;
        }

        .meta-logo img {
            width: 22mm;
            height: 22mm;
        }

        .meta-logo-placeholder {
            width: 22mm;
            height: 22mm;
            margin: 0 auto;
            border: 1px solid #999;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: bold;
            color: #1a3a6b;
        }

        .meta-right {
            width: 35%;
            text-align: right;
            line-height: 1.9;
        }

        /* ── Divider ── */
        .divider {
            border: none;
            border-top: 1px solid #333;
            margin: 2mm 0 5mm 0;
        }

        /* ── Body ── */
        .salutation {
            margin-bottom: 6mm;
            font-size: 11px;
        }

        .letter-title {
            text-align: center;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            font-size: 12px;
            margin-bottom: 7mm;
            line-height: 1.6;
        }

        .body-para {
            font-size: 11px;
            line-height: 1.85;
            margin-bottom: 5mm;
            text-align: justify;
        }

        .body-para b { font-weight: bold; }
        .body-para u { text-decoration: underline; }
        .body-para p { margin-bottom: 5mm; text-align: justify; }
        .body-para p:last-child { margin-bottom: 0; }

        .congrats {
            margin-top: 7mm;
            margin-bottom: 7mm;
            font-size: 11px;
        }

        /* ── Signature ── */
        .sign-section {
            margin-top: 3mm;
            font-size: 11px;
        }

        .sign-label {
            margin-bottom: 8mm;
        }

        .sign-line {
            border-top: 1px solid #333;
            width: 50mm;
            margin: 1mm 0;
        }

        .sign-name {
            font-weight: bold;
            font-size: 10.5px;
            text-transform: uppercase;
        }

        .sign-title {
            font-size: 10px;
            color: #333;
        }
    </style>
</head>

<body>
@include('partials.pdf-watermark')
    {{-- Page border (double line) --}}
    @if($showBorder ?? true)
    <div class="border-frame"></div>
    <div class="border-frame-inner"></div>
    @endif

    <div class="page">

        {{-- WATERMARK --}}
        @if ($school->logo_path && file_exists($school->logo_path))
            <div class="watermark"><img src="{{ $school->logo_path }}"></div>
        @endif

        {{-- SCHOOL HEADER --}}
        <div class="header-name">{{ strtoupper($school->name) }}</div>
        @if ($school->motto)
            <div class="header-sub">({{ strtoupper($school->motto) }})</div>
        @endif
        @if ($school->address)
            <div class="header-box">{{ strtoupper($school->address) }}</div>
        @endif

        {{-- META ROW: TEL + REF | LOGO | ADDRESS + DATE --}}
        @php
            $abbr = \App\Services\StudentIdService::schoolAbbreviation($school->name ?? '');
            $admittedAt = $student->admitted_at ?? now();
            $ref = $abbr . '/AD' . $student->id . '/' . $admittedAt->format('m') . '/' . $admittedAt->format('y');
            $dateStr = strtoupper($admittedAt->format('F d, Y'));
        @endphp
        <table class="meta-table">
            <tr>
                <td class="meta-left">
                    @if ($school->phone)
                        TEL. {{ $school->phone }}<br>
                    @endif
                    OUR REF.: {{ $ref }}
                </td>
                <td class="meta-logo">
                    @if ($school->logo_path && file_exists($school->logo_path))
                        <img src="{{ $school->logo_path }}">
                    @else
                        <div class="meta-logo-placeholder">{{ strtoupper(substr($school->name, 0, 2)) }}</div>
                    @endif
                </td>
                <td class="meta-right">
                    @if ($school->address)
                        {{ strtoupper($school->address) }}<br>
                    @endif
                    GHANA<br>
                    DATE: {{ $dateStr }}
                </td>
            </tr>
        </table>

        <hr class="divider">

        {{-- SALUTATION --}}
        <div class="salutation">{{ $salutation }}</div>

        {{-- TITLE --}}
        <div class="letter-title">
            OFFER OF ADMISSION INTO {{ strtoupper($school->name) }} -<br>
            {{ strtoupper($academicYear) }} ACADEMIC YEAR
        </div>

        {{-- BODY (rendered from template or default) --}}
        <div class="body-para">{!! $renderedBody !!}</div>

        <div class="congrats">{{ $closing }}</div>

        {{-- SIGNATURE --}}
        <div class="sign-section">
            <div class="sign-label">Yours faithfully,</div>
            @php
                $sigPath = null;
                if (!empty($school->head_signature)) {
                    $sigPath = storage_path('app/public/' . $school->head_signature);
                } elseif (!empty($school->headmaster_signature)) {
                    $sigPath = storage_path('app/public/' . $school->headmaster_signature);
                }
            @endphp
            @if ($sigPath && file_exists($sigPath))
                <img src="{{ $sigPath }}" style="height:12mm; display:block; margin-bottom:1mm;">
            @else
                <br><br>
            @endif
            <div class="sign-line"></div>
            <div class="sign-name">{{ strtoupper($school->headmaster_name ?? 'HEADMASTER/HEADMISTRESS') }}</div>
            <div class="sign-title">Headmaster/Headmistress</div>
            <div class="sign-title">{{ strtoupper($school->name) }}</div>
        </div>

    </div>
</body>

</html>
