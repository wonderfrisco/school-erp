@extends('layouts.app')
@section('page_title', 'Report Preview')
@section('breadcrumb')<a href="{{ route('admin.report-builder.index') }}" style="color:var(--primary)">Report Builder</a><span class="mx-2">/</span><span>Preview</span>@endsection

@section('content')
<div class="space-y-5">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">Report Preview</h1>
        <p style="font-size:12px;color:#9ca3af">{{ ucfirst($source) }} · {{ $rows->count() }} record{{ $rows->count() !== 1 ? 's' : '' }} · {{ count($fields) }} fields</p>
    </div>
    <div style="display:flex;gap:6px">
        <form method="POST" action="{{ route('admin.report-builder.generate') }}" style="display:inline">
            @csrf
            <input type="hidden" name="source" value="{{ $source }}">
            <input type="hidden" name="format" value="csv">
            @foreach($fields as $f)<input type="hidden" name="fields[]" value="{{ $f }}">@endforeach
            @foreach($filters as $k => $v)@if($v)<input type="hidden" name="filters[{{ $k }}]" value="{{ $v }}">@endif @endforeach
            <button type="submit" style="font-size:11px;font-weight:600;padding:8px 14px;border-radius:8px;background:#f3f4f6;color:#374151;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:4px">
                <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export CSV
            </button>
        </form>
        <a href="{{ route('admin.report-builder.index') }}" style="font-size:11px;font-weight:600;padding:8px 14px;border-radius:8px;background:var(--primary-soft);color:var(--primary);text-decoration:none">New Report</a>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden">
    <div style="overflow-x:auto">
        <table class="school-table">
            <thead><tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse($rows as $row)
                <tr>
                    @foreach($fields as $f)
                    <td style="font-size:12px;white-space:nowrap">{{ Str::limit($row->$f ?? '—', 40) }}</td>
                    @endforeach
                </tr>
                @empty
                <tr><td colspan="{{ count($fields) }}" style="text-align:center;padding:40px;color:#9ca3af">No records match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($rows->count() >= 5000)
<div style="padding:10px 16px;background:#fffbeb;border-radius:8px;font-size:11px;color:#d97706">Results limited to 5,000 rows. Apply filters to narrow down.</div>
@endif

</div>
@endsection
