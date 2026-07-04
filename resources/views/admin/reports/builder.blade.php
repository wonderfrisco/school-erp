@extends('layouts.app')
@section('page_title', 'Report Builder')
@section('breadcrumb')<span>Report Builder</span>@endsection

@section('content')
<div class="space-y-5" x-data="reportBuilder()">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">Custom Report Builder</h1>
        <p style="font-size:12px;color:#9ca3af">Select a data source, pick fields, apply filters, then preview or export</p>
    </div>
</div>

<form method="POST" action="{{ route('admin.report-builder.generate') }}">
@csrf

<div style="display:grid;grid-template-columns:280px 1fr;gap:20px;align-items:start">

{{-- Left: Source & Fields --}}
<div style="display:flex;flex-direction:column;gap:16px">

    {{-- Data Source --}}
    <div class="card" style="padding:16px">
        <h3 style="font-size:12px;font-weight:700;color:#111827;margin-bottom:10px">1. Data Source</h3>
        <div style="display:flex;flex-direction:column;gap:6px">
            @foreach($sources as $key => $src)
            <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:8px;cursor:pointer;transition:background .15s;font-size:12px;font-weight:500;color:#374151"
                   :style="source === '{{ $key }}' ? 'background:var(--primary-soft);color:var(--primary)' : ''"
                   onmouseover="if(!this.querySelector('input').checked)this.style.background='#f9fafb'" onmouseout="if(!this.querySelector('input').checked)this.style.background=''">
                <input type="radio" name="source" value="{{ $key }}" x-model="source" @change="resetFields()" style="accent-color:var(--primary)">
                {{ $src['label'] }}
                <span style="font-size:9px;color:#9ca3af;margin-left:auto">{{ count($src['fields']) }} fields</span>
            </label>
            @endforeach
        </div>
    </div>

    {{-- Fields --}}
    <div class="card" style="padding:16px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
            <h3 style="font-size:12px;font-weight:700;color:#111827">2. Select Fields</h3>
            <button type="button" @click="toggleAll()" style="font-size:9px;font-weight:600;color:var(--primary);background:none;border:none;cursor:pointer" x-text="selectedFields.length === availableFields.length ? 'Deselect All' : 'Select All'"></button>
        </div>
        <div style="display:flex;flex-direction:column;gap:4px;max-height:360px;overflow-y:auto;scrollbar-width:thin">
            <template x-for="[key, label] in availableFields" :key="key">
                <label style="display:flex;align-items:center;gap:8px;padding:5px 8px;border-radius:6px;cursor:pointer;font-size:11px;color:#374151;transition:background .12s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                    <input type="checkbox" :name="'fields[]'" :value="key" x-model="selectedFields" style="accent-color:var(--primary)">
                    <span x-text="label"></span>
                </label>
            </template>
        </div>
        <p style="font-size:9px;color:#9ca3af;margin-top:8px" x-text="selectedFields.length + ' field(s) selected'"></p>
    </div>
</div>

{{-- Right: Filters & Actions --}}
<div style="display:flex;flex-direction:column;gap:16px">

    {{-- Filters --}}
    <div class="card" style="padding:16px">
        <h3 style="font-size:12px;font-weight:700;color:#111827;margin-bottom:12px">3. Filters (optional)</h3>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div x-show="source === 'students' || source === 'grades' || source === 'attendance'">
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Class</label>
                <select name="filters[class_id]" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
                    <option value="">All Classes</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div x-show="source === 'students'">
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Gender</label>
                <select name="filters[gender]" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
                    <option value="">All</option><option value="male">Male</option><option value="female">Female</option>
                </select>
            </div>
            <div x-show="source === 'students'">
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Status</label>
                <select name="filters[status]" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
                    <option value="">All</option><option value="admitted">Admitted</option><option value="imported">Imported</option><option value="form_completed">Form Completed</option>
                </select>
            </div>
            <div x-show="source === 'staff'">
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Status</label>
                <select name="filters[status]" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
                    <option value="">All</option><option value="active">Active</option><option value="inactive">Inactive</option>
                </select>
            </div>
            <div x-show="source === 'payments' || source === 'grades'">
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Term</label>
                <select name="filters[term_id]" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
                    <option value="">All Terms</option>
                    @foreach($terms as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                </select>
            </div>
            <div x-show="source === 'payments' || source === 'attendance'">
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">From Date</label>
                <input type="date" name="filters[date_from]" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
            </div>
            <div x-show="source === 'payments' || source === 'attendance'">
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">To Date</label>
                <input type="date" name="filters[date_to]" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
            </div>
        </div>
    </div>

    {{-- Actions --}}
    <div class="card" style="padding:16px">
        <h3 style="font-size:12px;font-weight:700;color:#111827;margin-bottom:12px">4. Generate</h3>
        <div style="display:flex;gap:10px">
            <button type="submit" name="format" value="preview" class="btn-primary" style="flex:1;justify-content:center;gap:6px" :disabled="selectedFields.length === 0">
                <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                Preview
            </button>
            <button type="submit" name="format" value="csv" style="flex:1;justify-content:center;gap:6px;padding:10px 20px;font-size:13px;font-weight:600;background:#f3f4f6;color:#374151;border:none;border-radius:8px;cursor:pointer;display:inline-flex;align-items:center" :disabled="selectedFields.length === 0">
                <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export CSV
            </button>
        </div>
        <p x-show="selectedFields.length === 0" style="font-size:10px;color:#ef4444;margin-top:8px">Select at least one field to generate a report</p>
    </div>

    {{-- Summary --}}
    <div style="padding:14px 18px;background:var(--primary-soft);border-radius:12px">
        <div style="display:flex;align-items:center;gap:6px;margin-bottom:6px">
            <svg style="width:14px;height:14px;color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span style="font-size:11px;font-weight:700;color:var(--primary)">Report Summary</span>
        </div>
        <p style="font-size:11px;color:#374151;line-height:1.6">
            Source: <strong x-text="sourceLabel"></strong><br>
            Fields: <strong x-text="selectedFields.length"></strong> selected<br>
            Max rows: 5,000
        </p>
    </div>
</div>
</div>

</form>
</div>

<script>
function reportBuilder() {
    const allFields = @json(collect($sources)->map(fn($s) => $s['fields']));
    const sourceLabels = @json(collect($sources)->map(fn($s) => $s['label']));
    return {
        source: 'students',
        selectedFields: [],
        get availableFields() { return Object.entries(allFields[this.source] || {}); },
        get sourceLabel() { return sourceLabels[this.source] || this.source; },
        resetFields() { this.selectedFields = []; },
        toggleAll() {
            if (this.selectedFields.length === this.availableFields.length) {
                this.selectedFields = [];
            } else {
                this.selectedFields = this.availableFields.map(([k]) => k);
            }
        }
    };
}
</script>
@endsection
