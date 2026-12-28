<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
@page { size: A4 portrait; margin: 0; }
body  { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; color: #1a1a1a; margin: 0; padding: 0; }
p     { margin: 0 0 12px; padding: 0; }
</style>
</head>
<body>

@php
    /* ── Logo → base64 (DomPDF cannot fetch http:// URLs) ── */
    $logoSrc = null;
    if ($school->logo_path && file_exists($school->logo_path)) {
        $ext     = strtolower(pathinfo($school->logo_path, PATHINFO_EXTENSION));
        $mime    = match($ext) { 'jpg','jpeg'=>'image/jpeg','gif'=>'image/gif','svg'=>'image/svg+xml',default=>'image/png' };
        $logoSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($school->logo_path));
    }

    /* ── Signature → base64 ── */
    $sigSrc = null;
    if ($school->signature_path && file_exists($school->signature_path)) {
        $sExt   = strtolower(pathinfo($school->signature_path, PATHINFO_EXTENSION));
        $sMime  = match($sExt) { 'jpg','jpeg'=>'image/jpeg','gif'=>'image/gif',default=>'image/png' };
        $sigSrc = 'data:' . $sMime . ';base64,' . base64_encode(file_get_contents($school->signature_path));
    }

    /* ── Body parsing ── */
    $raw = trim($letter->body_html ?? $letter->response_note ?? '');
    $raw = html_entity_decode(strip_tags($raw));
    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    $raw = preg_replace('/\n*yours\s+(sincerely|faithfully)[,.]?\s*\n[\s\S]*/i', '', $raw);
    $raw = trim($raw);

    $paragraphs = array_values(array_filter(
        preg_split('/\n{2,}/', $raw),
        fn($p) => trim($p) !== ''
    ));

    $salutation = null;
    if (!empty($paragraphs) && preg_match('/^dear\s/i', trim($paragraphs[0]))) {
        $salutation = array_shift($paragraphs);
    }
@endphp


{{-- ══════════════════════════════════════════════════════════════
     FOOTER  (fixed at bottom)
     ══════════════════════════════════════════════════════════════ --}}
<div style="position:fixed; bottom:0; left:0; right:0;">
    <table width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td width="5%" style="background:#1e3a8a; height:2px; font-size:0;">&nbsp;</td>
            <td width="20%" style="background:#3b82f6; height:2px; font-size:0;">&nbsp;</td>
            <td width="75%" style="background:#dbeafe; height:2px; font-size:0;">&nbsp;</td>
        </tr>
        <tr>
            <td colspan="3" style="background:#ffffff; padding:3px 22mm; border-top:1px solid #e5e7eb;">
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="font-size:7.5pt; color:#9ca3af; text-align:left;">{{ $school->name }}</td>
                        <td style="font-size:7.5pt; color:#9ca3af; text-align:center;">Ref: {{ $letter->reference_number }} &bull; {{ now()->format('d/m/Y') }}</td>
                        <td style="font-size:7.5pt; color:#9ca3af; text-align:right;">Page 1 of 1</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>

{{-- ══════════════════════════════════════════════════════════════
     HEADER BAND
     ══════════════════════════════════════════════════════════════ --}}
<table width="100%" cellpadding="0" cellspacing="0">

    {{-- Top navy band --}}
    <tr>
        {{-- Left: logo + school info --}}
        <td style="background:#1e3a8a; padding:12mm 10mm 11mm 22mm; width:62%; vertical-align:middle;">
            <table cellpadding="0" cellspacing="0">
                <tr>
                    @if($logoSrc)
                    <td style="vertical-align:middle; padding-right:12px;">
                        <img src="{{ $logoSrc }}" style="height:52px; width:auto;">
                    </td>
                    @endif
                    <td style="vertical-align:middle;">
                        <div style="font-size:16pt; font-weight:bold; color:#ffffff; line-height:1.2;">{{ $school->name }}</div>
                        <div style="font-size:8pt; color:#93c5fd; line-height:1.7; margin-top:3px;">
                            @if($school->address){{ $school->address }}<br>@endif
                            @if($school->phone)Tel: {{ $school->phone }}@endif
                            @if($school->phone && $school->email) &nbsp;&bull;&nbsp; @endif
                            @if($school->email){{ $school->email }}@endif
                        </div>
                    </td>
                </tr>
            </table>
        </td>

        {{-- Right: ref + date --}}
        <td style="background:#1e3a8a; padding:12mm 22mm 11mm 10mm; width:38%; vertical-align:middle; text-align:right;">
            <div style="display:inline-block; font-family:monospace; font-size:8.5pt; color:#bfdbfe; background:#1d4ed8; padding:4px 12px; border:1px solid #3b82f6; margin-bottom:7px;">{{ $letter->reference_number }}</div>
            <br>
            <span style="font-size:10pt; color:#e0f2fe;">{{ now()->format('d F Y') }}</span>
        </td>
    </tr>

    {{-- Three-tone accent strip --}}
    <tr>
        <td colspan="2" style="padding:0; font-size:0; line-height:0;">
            <table width="100%" cellpadding="0" cellspacing="0">
                <tr>
                    <td width="5%"  style="background:#1e3a8a; height:4px; font-size:0;">&nbsp;</td>
                    <td width="20%" style="background:#3b82f6; height:4px; font-size:0;">&nbsp;</td>
                    <td width="75%" style="background:#dbeafe; height:4px; font-size:0;">&nbsp;</td>
                </tr>
            </table>
        </td>
    </tr>

</table>

{{-- ══════════════════════════════════════════════════════════════
     BODY
     ══════════════════════════════════════════════════════════════ --}}
<table width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td style="padding:11mm 22mm 22mm; vertical-align:top;">

            @if($letter->confidential)
            <p style="margin-bottom:10px;">
                <span style="border:2px solid #dc2626; color:#dc2626; font-size:8pt; font-weight:bold; letter-spacing:2px; padding:2px 10px;">CONFIDENTIAL</span>
            </p>
            @endif

            {{-- RECIPIENT BLOCK --}}
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:0;">
                <tr>
                    <td style="padding-bottom:14px; border-bottom:1px solid #e5e7eb;">
                        <div style="font-size:11pt; font-weight:bold; color:#111827; margin-bottom:3px;">{{ $letter->sender_name }}</div>
                        <div style="font-size:9.5pt; color:#6b7280; line-height:1.8;">
                            @if($letter->sender_address){{ $letter->sender_address }}<br>@endif
                            @if($letter->sender_email){{ $letter->sender_email }}<br>@endif
                            @if($letter->sender_phone){{ $letter->sender_phone }}@endif
                        </div>
                    </td>
                </tr>
                <tr><td style="height:16px;">&nbsp;</td></tr>
            </table>

            {{-- SALUTATION --}}
            <p style="font-size:11pt; margin-bottom:12px;">{{ $salutation ?? 'Dear ' . $letter->sender_name . ',' }}</p>

            {{-- SUBJECT --}}
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:18px;">
                <tr>
                    <td style="background:#f0f7ff; border-left:3px solid #1e3a8a; padding:8px 14px;">
                        <div style="font-size:7.5pt; color:#6b7280; font-weight:bold; letter-spacing:0.8px; margin-bottom:3px;">SUBJECT</div>
                        <div style="font-size:11.5pt; font-weight:bold; color:#1e3a8a;">{{ $letter->subject }}</div>
                    </td>
                </tr>
            </table>

            {{-- BODY PARAGRAPHS --}}
            @if(!empty($paragraphs))
                @foreach($paragraphs as $para)
                <p style="font-size:11pt; line-height:1.9; color:#1a1a1a; margin-bottom:13px;">{{ trim($para) }}</p>
                @endforeach
            @else
                <p style="font-size:11pt; line-height:1.9; color:#1a1a1a;">{{ $raw }}</p>
            @endif

            {{-- SIGNATURE --}}
            <table cellpadding="0" cellspacing="0" style="margin-top:28px;">
                <tr>
                    <td>
                        @php $letterCfg = \App\Services\LetterSettings::for($school); @endphp
                        <p style="font-size:11pt; margin-bottom:{{ $sigSrc ? '4px' : '32px' }};">{{ $letterCfg->closing() }}</p>

                        @if($sigSrc)
                        <img src="{{ $sigSrc }}" style="height:45px; width:auto; margin-bottom:4px; display:block;">
                        @endif

                        <table cellpadding="0" cellspacing="0">
                            <tr>
                                <td style="border-top:1px solid #374151; padding-top:6px; min-width:160px;">
                                    @if($letterCfg->signatoryName())
                                    <div style="font-size:10.5pt; font-weight:bold; color:#111827;">{{ $letterCfg->signatoryName() }}</div>
                                    <div style="font-size:9.5pt; color:#6b7280; margin-top:2px;">{{ $letterCfg->signatoryTitle() }}, {{ $school->name }}</div>
                                    @else
                                    <div style="font-size:10.5pt; font-weight:bold; color:#111827;">{{ $school->name }}</div>
                                    <div style="font-size:9.5pt; color:#6b7280; margin-top:2px;">{{ $letterCfg->signatoryTitle() }}</div>
                                    @endif
                                    @if($school->address)
                                    <div style="font-size:9pt; color:#9ca3af; margin-top:1px;">{{ $school->address }}</div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

        </td>
    </tr>
</table>

</body>
</html>
