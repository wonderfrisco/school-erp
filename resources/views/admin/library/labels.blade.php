@php
    // 24-up: 70 × 37 mm (3 across, 8 down). 40-up: 52.5 × 29.7 mm (4 across, 10 down).
    [$cols, $w, $h] = $layout === 40 ? [4, 52.5, 29.7] : [3, 70, 37.125];
    $cells = array_merge(array_fill(0, max(0, $start - 1), null), $copies->all());
    $pages = array_chunk($cells, $layout);
    $short = \Illuminate\Support\Str::limit($school?->name ?? 'Library', 34, '');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Book labels ({{ $copies->count() }})</title>
<style>
@page{size:A4 portrait;margin:0}
*{box-sizing:border-box}
body{margin:0;font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#0f172a;background:#e2e8f0}
.bar{position:sticky;top:0;z-index:5;background:#0f172a;color:#fff;padding:10px 16px;display:flex;flex-wrap:wrap;align-items:center;gap:10px;font-size:13px}
.bar form{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0}
.bar select,.bar input{font:inherit;padding:5px 8px;border-radius:7px;border:0}
.bar button,.bar a{font:inherit;font-weight:600;padding:6px 12px;border-radius:8px;border:0;background:#fff;color:#0f172a;text-decoration:none;cursor:pointer}
.bar .primary{background:#22c55e;color:#04210f}
.note{flex:1 1 100%;color:#cbd5e1;font-size:12px}
.sheet{width:210mm;height:297mm;margin:12px auto;background:#fff;padding:13.5mm 0 0 0;display:grid;grid-template-columns:repeat({{ $cols }}, {{ $w }}mm);grid-auto-rows:{{ $h }}mm;justify-content:center;page-break-after:always;overflow:hidden}
.label{padding:2.2mm 3mm;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between;border:1px dashed #e2e8f0}
.school{font-size:{{ $layout === 40 ? '6' : '7' }}pt;color:#475569;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-transform:uppercase;letter-spacing:.04em}
.title{font-size:{{ $layout === 40 ? '7' : '8.5' }}pt;font-weight:700;line-height:1.15;max-height:2.3em;overflow:hidden}
.meta{font-size:{{ $layout === 40 ? '6' : '7' }}pt;color:#334155;display:flex;justify-content:space-between;gap:4px}
svg.bc{width:100%;height:{{ $layout === 40 ? '9' : '12' }}mm}
@media print{body{background:#fff}.bar{display:none}.sheet{margin:0;box-shadow:none}.label{border-color:transparent}}
</style>
</head>
<body>
<div class="bar">
    <a href="{{ route('admin.library.books') }}">← Catalogue</a>
    <form method="GET" action="{{ route('admin.library.books.labels') }}">
        @foreach(($filters['book_ids'] ?? []) as $id)<input type="hidden" name="book_ids[]" value="{{ $id }}">@endforeach
        @foreach(($filters['copy_ids'] ?? []) as $id)<input type="hidden" name="copy_ids[]" value="{{ $id }}">@endforeach
        <label>Sheet <select name="layout" onchange="this.form.submit()">
            <option value="24" @selected($layout === 24)>24 per page (70 × 37 mm)</option>
            <option value="40" @selected($layout === 40)>40 per page (52 × 30 mm)</option>
        </select></label>
        <label>Start at label <input type="number" name="start" min="1" max="{{ $layout }}" value="{{ $start }}" style="width:64px"></label>
        <label><input type="checkbox" name="only_new" value="1" @checked($onlyNew) onchange="this.form.submit()"> Only copies never printed</label>
        <button type="submit">Update</button>
    </form>
    <button type="button" class="primary" onclick="window.print()">Print</button>
    <button type="button" id="markBtn" @disabled($copies->isEmpty())>Mark these as printed</button>
    <span class="note">
        {{ $copies->count() }} {{ \Illuminate\Support\Str::plural('label', $copies->count()) }}@if($total > $copies->count()) (first {{ $max }} of {{ $total }} — print these, mark them printed, then reload for the rest)@endif.
        Print at 100% scale (no "fit to page"). "Start at" skips used labels on a part-used sheet.
    </span>
</div>

@if($copies->isEmpty())
    <p style="text-align:center;margin:40px;color:#475569">No copies to label{{ $onlyNew ? ' — every copy has been printed already. Untick “Only copies never printed” to print again.' : '.' }}</p>
@endif

@foreach($pages as $page)
<div class="sheet">
    @foreach($page as $c)
        @if($c === null)
            <div class="label"></div>
        @else
            <div class="label">
                <div class="school">{{ $short }} Library</div>
                <div class="title">{{ $c->book?->title }}</div>
                <svg class="bc" data-code="{{ $c->barcode }}"></svg>
                <div class="meta"><span>{{ $c->accession_number }}</span><span>{{ $c->book?->shelf_location ?: \Illuminate\Support\Str::limit($c->book?->category ?? '', 14, '') }}</span></div>
            </div>
        @endif
    @endforeach
</div>
@endforeach

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
document.querySelectorAll('svg.bc').forEach(el => {
    try { JsBarcode(el, el.dataset.code, { format: 'CODE128', displayValue: false, margin: 0, height: 40, width: 1.6 }); }
    catch (e) { el.outerHTML = '<div style="font:9pt monospace">' + el.dataset.code + '</div>'; }
});
document.getElementById('markBtn')?.addEventListener('click', async (ev) => {
    const btn = ev.currentTarget; btn.disabled = true;
    const r = await fetch(@json(route('admin.library.books.labels.printed')), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
        body: JSON.stringify({ copy_ids: @json($copies->pluck('id')) }),
    }).catch(() => null);
    const d = r ? await r.json().catch(() => ({})) : {};
    btn.textContent = r && r.ok ? (d.message || 'Marked as printed') : 'Could not save — try again';
    if (!(r && r.ok)) btn.disabled = false;
});
</script>
</body>
</html>
