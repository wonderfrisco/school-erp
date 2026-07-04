<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { size: A4 portrait; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1e293b; }
  .label { font-size: 9px; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; margin-bottom: 3px; }
  .value { font-size: 13px; font-weight: 700; margin-bottom: 12px; }
  .box { border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 16px; margin-bottom: 12px; }
  .divider { height: 1px; background: #e2e8f0; margin: 16px 0; }
</style>
</head>
<body>
@include('partials.pdf-watermark')
@php
    $hasLogo = !empty($school->logo) && file_exists($school->logo_path);
    $logoSrc = $hasLogo ? 'data:'.mime_content_type($school->logo_path).';base64,'.base64_encode(file_get_contents($school->logo_path)) : null;
    $s = $substitution;
@endphp
<table style="width:100%;border-collapse:collapse"><tr><td style="padding:15mm 18mm">

    {{-- Header --}}
    <table style="width:100%;margin-bottom:12px"><tr>
        <td>@if($hasLogo)<img src="{{ $logoSrc }}" style="height:36px;margin-right:10px;vertical-align:middle">@endif<span style="font-size:18px;font-weight:bold">{{ $school->name }}</span></td>
        <td style="text-align:right"><span style="font-size:16px;font-weight:bold;color:#2563eb">COVER SHEET</span><br><span style="font-size:9px;color:#94a3b8">Substitution Record</span></td>
    </tr></table>
    <div style="height:2px;background:#2563eb;margin-bottom:20px"></div>

    {{-- Details grid --}}
    <table style="width:100%;border-collapse:separate;border-spacing:8px">
        <tr>
            <td style="width:50%;vertical-align:top">
                <div class="box">
                    <div class="label">Date</div>
                    <div class="value">{{ $s->date->format('l, d F Y') }}</div>
                    <div class="label">Period</div>
                    <div class="value">{{ $s->slot?->period?->name }} ({{ $s->slot?->period?->timeRange() }})</div>
                </div>
            </td>
            <td style="width:50%;vertical-align:top">
                <div class="box">
                    <div class="label">Class</div>
                    <div class="value">{{ $s->slot?->class_?->name }}</div>
                    <div class="label">Subject</div>
                    <div class="value">{{ $s->slot?->subject?->name }}</div>
                </div>
            </td>
        </tr>
        <tr>
            <td style="vertical-align:top">
                <div class="box" style="background:#fef2f2">
                    <div class="label">Absent Teacher</div>
                    <div class="value" style="color:#dc2626">{{ $s->originalTeacher?->name ?? '—' }}</div>
                    <div class="label">Reason</div>
                    <div style="font-size:11px">{{ $s->reason ?? 'Not specified' }}</div>
                </div>
            </td>
            <td style="vertical-align:top">
                <div class="box" style="background:#f0fdf4">
                    <div class="label">Substitute Teacher</div>
                    <div class="value" style="color:#16a34a">{{ $s->substituteTeacher?->name ?? 'Unassigned' }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    {{-- Lesson notes section --}}
    <div style="margin-bottom:16px">
        <div class="label" style="margin-bottom:6px">Lesson Notes / Instructions for Substitute</div>
        <div style="border:1px solid #e2e8f0;border-radius:6px;min-height:120px;padding:10px">
            <span style="font-size:9px;color:#94a3b8">(To be filled by class teacher or department head)</span>
        </div>
    </div>

    {{-- Feedback section --}}
    <div style="margin-bottom:16px">
        <div class="label" style="margin-bottom:6px">Substitute's Feedback</div>
        <div style="border:1px solid #e2e8f0;border-radius:6px;min-height:80px;padding:10px">
            <span style="font-size:9px;color:#94a3b8">(To be filled by substitute teacher after the lesson)</span>
        </div>
    </div>

    <div class="divider"></div>

    {{-- Signatures --}}
    <table style="width:100%"><tr>
        <td style="width:33%;text-align:center;padding-top:30px">
            <div style="border-top:1px solid #94a3b8;width:70%;margin:0 auto;padding-top:4px">
                <span style="font-size:8px;color:#94a3b8">Substitute Teacher</span>
            </div>
        </td>
        <td style="width:33%;text-align:center;padding-top:30px">
            <div style="border-top:1px solid #94a3b8;width:70%;margin:0 auto;padding-top:4px">
                <span style="font-size:8px;color:#94a3b8">Department Head</span>
            </div>
        </td>
        <td style="width:33%;text-align:center;padding-top:30px">
            <div style="border-top:1px solid #94a3b8;width:70%;margin:0 auto;padding-top:4px">
                <span style="font-size:8px;color:#94a3b8">Administration</span>
            </div>
        </td>
    </tr></table>

    <div style="text-align:center;font-size:7px;color:#94a3b8;margin-top:20px">{{ $school->name }} &middot; Cover Sheet &middot; Generated {{ now()->format('d M Y H:i') }}</div>
</td></tr></table>
</body>
</html>
