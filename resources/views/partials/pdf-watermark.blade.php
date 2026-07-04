@php
    $wmEnabled = false;
    $wmText = '';
    try {
        $wmSchool = $school ?? current_school();
        $wmEnabled = $wmSchool?->getSetting('pdf_watermark_enabled', 'false') === 'true';
        $wmText = $wmSchool?->getSetting('pdf_watermark_text', $wmSchool->name ?? 'CONFIDENTIAL') ?? 'CONFIDENTIAL';
    } catch (\Throwable $e) {}
@endphp
@if($wmEnabled && $wmText)
<div style="position:fixed;top:50%;left:50%;transform:translate(-50%,-50%) rotate(-45deg);z-index:0;pointer-events:none;opacity:0.04;font-size:72px;font-weight:900;letter-spacing:0.1em;text-transform:uppercase;color:#000;white-space:nowrap;">{{ $wmText }}</div>
@endif
