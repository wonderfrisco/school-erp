<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
@php
    $primary = school_primary_color();
    $hex = ltrim($primary, '#');
    if (strlen($hex) === 3) { $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2]; }
    [$pr, $pg, $pb] = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    $blend = fn($channel, $pct) => (int) round($channel + (255 - $channel) * $pct);
    $primaryLight = sprintf('#%02x%02x%02x', $blend($pr, 0.9), $blend($pg, 0.9), $blend($pb, 0.9));
    $primaryDark  = sprintf('#%02x%02x%02x', (int) round($pr * 0.6), (int) round($pg * 0.6), (int) round($pb * 0.6));
@endphp
<style>
* { margin:0; padding:0; box-sizing:border-box; }
@page { size: A4 landscape; margin: 0; }
body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; }
.wrap { width:100%; border-collapse:collapse; }
.wrap td { padding: 0; }
.banner { background: {{ $primary }}; color: #fff; padding: 14px 10mm; text-align: center; }
.banner h1 { font-size: 18px; margin: 0; }
.strip { background: {{ $primaryLight }}; color: {{ $primaryDark }}; text-align: center; padding: 6px 10mm; font-size: 10px; font-weight: bold; }
.content { padding: 8mm 10mm; }
table.reg { width: 100%; border-collapse: collapse; }
table.reg th { background: #1f2937; color: #fff; padding: 6px 8px; text-align: left; font-size: 9px; }
table.reg td { padding: 5px 8px; border-bottom: 1px solid #e5e7eb; font-size: 9px; }
table.reg tr:nth-child(even) { background: {{ $primaryLight }}; }
</style>
</head>
<body>
<table class="wrap"><tr><td>
<div class="banner"><h1>{{ strtoupper($school?->name ?? 'School') }}</h1></div>
<div class="strip">Library Accession Register &nbsp;|&nbsp; Generated {{ now()->format('d M Y, H:i') }} &nbsp;|&nbsp; {{ $books->count() }} titles</div>
<div class="content">

<table class="reg">
<thead>
<tr>
    <th>Acc. No.</th><th>Title</th><th>Author</th><th>ISBN</th><th>Category</th>
    <th>Qty</th><th>Acquired</th><th>Cost</th><th>Vendor</th><th>Shelf</th>
</tr>
</thead>
<tbody>
@foreach($books as $b)
<tr>
    <td>{{ $b->accession_number ?? '—' }}</td>
    <td>{{ $b->title }}</td>
    <td>{{ $b->author }}</td>
    <td>{{ $b->isbn ?? '—' }}</td>
    <td>{{ $b->category ?? '—' }}</td>
    <td>{{ $b->quantity }}</td>
    <td>{{ $b->acquisition_date?->format('d/m/Y') ?? '—' }}</td>
    <td>{{ $b->acquisition_cost ? number_format($b->acquisition_cost, 2) : '—' }}</td>
    <td>{{ $b->vendor ?? '—' }}</td>
    <td>{{ $b->shelf_location ?? '—' }}</td>
</tr>
@endforeach
</tbody>
</table>
</div>
</td></tr></table>
</body>
</html>
