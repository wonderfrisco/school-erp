@php
    // ── Level colour palette ──────────────────────────────────────────────
    $rawHex = $class->levelHex(); // 6-char hex, no '#'

    $rC = hexdec(substr($rawHex, 0, 2));
    $gC = hexdec(substr($rawHex, 2, 2));
    $bC = hexdec(substr($rawHex, 4, 2));

    $lum        = (0.299 * $rC + 0.587 * $gC + 0.114 * $bC) / 255;
    $headerText = $lum > 0.55 ? '#1f2937' : '#ffffff';
    $levelColor = '#' . $rawHex;

    // 90% blend with white → very light tint for alternating rows
    $lr = (int) round($rC + (255 - $rC) * 0.90);
    $lg = (int) round($gC + (255 - $gC) * 0.90);
    $lb = (int) round($bC + (255 - $bC) * 0.90);
    $levelColorLight = sprintf('#%02x%02x%02x', $lr, $lg, $lb);

    $levelLabel = strtoupper($class->level ?? '');
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: DejaVu Serif, Georgia, serif; font-size:11px; color:#111; }
@page { margin:10mm; }
.border-frame       { position:fixed; top:4mm; left:4mm; right:4mm; bottom:4mm; border:2.5pt solid {{ $levelColor }}; pointer-events:none; z-index:1000; }
.border-frame-inner { position:fixed; top:6.5mm; left:6.5mm; right:6.5mm; bottom:6.5mm; border:0.75pt solid {{ $levelColor }}; pointer-events:none; z-index:1000; }
.page { padding:14mm 18mm; }
.watermark { position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); opacity:0.05; z-index:-1; }
.watermark img { width:130mm; height:130mm; object-fit:contain; }
.school-name { text-align:center; font-size:20px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; margin-bottom:1mm; }
.school-sub  { text-align:center; font-size:10px; font-style:italic; margin-bottom:0.5mm; }
.school-addr { text-align:center; font-size:10px; color:#444; margin-bottom:3mm; }
.meta-table  { width:100%; border-collapse:collapse; margin:2mm 0; }
.meta-table td { vertical-align:middle; font-size:10px; }
.meta-left  { width:35%; line-height:1.9; vertical-align:top; }
.meta-logo  { width:30%; text-align:center; }
.meta-logo img { width:22mm; height:22mm; }
.meta-logo-placeholder { width:22mm; height:22mm; margin:0 auto; border:1px solid {{ $levelColor }}; border-radius:50%; text-align:center; line-height:22mm; font-size:16px; font-weight:bold; color:{{ $levelColor }}; }
.meta-right { width:35%; text-align:right; line-height:1.9; vertical-align:top; }
.divider      { border:none; border-top:1.5pt solid {{ $levelColor }}; margin:3mm 0 4mm; }
.divider-thin { border:none; border-top:0.5pt solid #ccc; margin:3mm 0; }
.doc-title    { text-align:center; font-size:15px; font-weight:bold; text-transform:uppercase; letter-spacing:2px; margin:3mm 0 1mm; color:{{ $levelColor }}; }
.class-meta   { text-align:center; font-size:10px; color:#555; margin-bottom:5mm; }
.class-meta span { margin:0 3mm; }
table.students { width:100%; border-collapse:collapse; font-size:10px; }
table.students thead tr { background:{{ $levelColor }}; color:{{ $headerText }}; }
table.students thead th { padding:2.5mm 3mm; text-align:left; font-size:9px; font-weight:bold; text-transform:uppercase; letter-spacing:0.5px; }
table.students tbody tr:nth-child(even) { background:{{ $levelColorLight }}; }
table.students tbody td { padding:2mm 3mm; border-bottom:0.3pt solid #e8e8e8; vertical-align:middle; }
.footer { margin-top:8mm; font-size:9px; color:#888; text-align:center; }
</style>
</head>
<body>

<div class="border-frame"></div>
<div class="border-frame-inner"></div>

<div class="page">

    @if($school->logo_path && file_exists($school->logo_path))
    <div class="watermark"><img src="{{ $school->logo_path }}"></div>
    @endif

    {{-- School name first --}}
    <div class="school-name">{{ strtoupper($school->name) }}</div>
    @if($school->motto)<div class="school-sub">({{ $school->motto }})</div>@endif
    @if($school->address || $school->phone)
    <div class="school-addr">
        @if($school->address){{ $school->address }}@endif
        @if($school->phone) &bull; Tel: {{ $school->phone }}@endif
    </div>
    @endif

    <table class="meta-table">
        <tr>
            <td class="meta-left">
                @if($school->phone)TEL. {{ $school->phone }}<br>@endif
                DATE: {{ strtoupper(now()->format('F d, Y')) }}
            </td>
            <td class="meta-logo">
                @if($school->logo_path && file_exists($school->logo_path))
                    <img src="{{ $school->logo_path }}">
                @else
                    <div class="meta-logo-placeholder">{{ strtoupper(substr($school->name, 0, 2)) }}</div>
                @endif
            </td>
            <td class="meta-right">PRINTED: {{ now()->format('d/m/Y H:i') }}</td>
        </tr>
    </table>

    <hr class="divider">

    <div class="doc-title">{{ strtoupper($class->name) }} — Class List</div>
    <div class="class-meta">
        @php $occupied = $students->count(); @endphp
        @if($levelLabel)<span>{{ $levelLabel }}</span>@endif
        @if($class->capacity)<span>&bull; Capacity {{ $class->capacity }}</span>@endif
        <span>&bull; {{ $occupied }} student(s) listed</span>
    </div>

    <hr class="divider-thin">

    {{-- Student table --}}
    @if($students->isNotEmpty())
    <table class="students">
        <thead>
            <tr>
                <th style="width:7%">#</th>
                <th style="width:40%">Full Name</th>
                <th style="width:23%">Index No.</th>
                <th style="width:10%">Gender</th>
                <th style="width:10%">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($students as $i => $student)
            <tr>
                <td style="text-align:center">{{ $i + 1 }}</td>
                <td><strong>{{ $student->full_name }}</strong></td>
                <td style="font-family:monospace">{{ $student->index_number }}</td>
                <td style="text-transform:capitalize">{{ $student->gender ?? '—' }}</td>
                <td>{{ $student->status ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p style="text-align:center;color:#888;margin:8mm 0;">No students match the selected filters.</p>
    @endif

    <div class="footer">
        {{ strtoupper($school->name) }} &bull; {{ $class->name }} &bull; Generated {{ now()->format('d M Y, H:i') }}
    </div>

</div>
</body>
</html>
