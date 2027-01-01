@php $title = $type === 'slips' ? 'Library clearance slips' : 'Library books and fines outstanding'; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}{{ $class ? ' — '.$class->name : '' }}</title>
<style>
@page{size:A4 portrait;margin:14mm}
*{box-sizing:border-box}
body{font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#0f172a;margin:0;font-size:12px}
.bar{padding:10px 0;display:flex;gap:8px}.bar button{font:inherit;font-weight:600;padding:7px 14px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;cursor:pointer}
h1{font-size:17px;margin:0 0 2px}.muted{color:#64748b}
table{width:100%;border-collapse:collapse;margin-top:12px}th,td{text-align:left;padding:6px 6px;border-bottom:1px solid #e2e8f0;vertical-align:top}
th{font-size:10px;text-transform:uppercase;letter-spacing:.04em;color:#64748b}td.n{text-align:right;white-space:nowrap}
.slips{display:grid;grid-template-columns:1fr 1fr;gap:10mm}
.slip{border:1.5px solid #0f172a;border-radius:8px;padding:10px 12px;page-break-inside:avoid;min-height:62mm;display:flex;flex-direction:column}
.slip h2{font-size:13px;margin:0}.slip .big{font-size:15px;font-weight:800;margin:10px 0 2px}
.slip .ok{margin-top:8px;font-weight:700;color:#166534}
.sig{margin-top:auto;display:flex;gap:12px;padding-top:18px}.sig div{flex:1;border-top:1px solid #94a3b8;padding-top:3px;color:#64748b;font-size:10px}
@media print{.bar{display:none}}
</style>
</head>
<body>
<div class="bar"><button type="button" onclick="window.print()">Print</button><button type="button" onclick="window.close()">Close</button></div>

@if($type === 'owing')
    <h1>{{ $school?->name }} — {{ $title }}</h1>
    <div class="muted">{{ $class ? $class->name : 'All classes' }} · printed {{ now()->format('j F Y') }} · please return books and settle fines at the library</div>
    <table>
        <thead><tr><th>#</th><th>Student</th><th>Class</th><th>Books to return</th><th class="n">Fines</th><th>Signed</th></tr></thead>
        <tbody>
        @forelse($list as $i => $s)
            @php $o = $owed->get($s->id); @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><b>{{ $s->full_name }}</b><div class="muted">{{ $s->index_number }}</div></td>
                <td>{{ $s->class?->name }}</td>
                <td>@forelse($o['loans'] as $l)<div>{{ $l->book?->title }}@if($l->copy) ({{ $l->copy->accession_number }})@endif — due {{ $l->due_date?->format('d M Y') }}</div>@empty — @endforelse</td>
                <td class="n">{{ $o['fines'] > 0 ? $currency.' '.number_format($o['fines'], 2) : '—' }}</td>
                <td style="width:22mm"></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">Nobody owes the library.</td></tr>
        @endforelse
        </tbody>
    </table>
@else
    @if($list->isEmpty())
        <p class="muted" style="text-align:center;margin-top:40px">No cleared students to print.</p>
    @endif
    <div class="slips">
    @foreach($list as $s)
        <div class="slip">
            <h2>{{ $school?->name }}</h2>
            <div class="muted">Library clearance</div>
            <div class="big">{{ $s->full_name }}</div>
            <div class="muted">{{ $s->class?->name }} · {{ $s->index_number }}</div>
            <div class="ok">✓ No library books outstanding and no unpaid library fines as at {{ now()->format('j F Y') }}.</div>
            <div class="sig"><div>Librarian</div><div>Stamp / date</div></div>
        </div>
    @endforeach
    </div>
@endif
</body>
</html>
