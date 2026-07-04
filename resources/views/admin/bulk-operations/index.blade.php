@extends('layouts.app')
@section('page_title', 'Bulk Operations')
@section('breadcrumb')<span>Bulk Operations</span>@endsection

@section('content')
<div class="space-y-5" x-data="bulkOps()">

<div>
    <h1 style="font-size:20px;font-weight:800;color:#111827">Bulk Operations</h1>
    <p style="font-size:12px;color:#9ca3af">Fee waivers, class assignments, and batch actions</p>
</div>

{{-- Tabs --}}
<div style="display:flex;gap:4px;border-bottom:2px solid #f3f4f6;padding-bottom:0">
    @foreach(['waiver' => 'Fee Waiver', 'history' => 'Waiver History'] as $tab => $label)
    <button type="button" @click="tab = '{{ $tab }}'" style="padding:8px 16px;font-size:12px;font-weight:600;border:none;cursor:pointer;border-radius:8px 8px 0 0;transition:all .15s"
            :style="tab === '{{ $tab }}' ? 'background:var(--primary);color:#fff' : 'background:transparent;color:#6b7280'">{{ $label }}</button>
    @endforeach
</div>

{{-- Fee Waiver Tab --}}
<div x-show="tab === 'waiver'" x-cloak>
    <form method="POST" action="{{ route('admin.bulk-ops.fee-waiver') }}">
        @csrf
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start">

            {{-- Student Selection --}}
            <div class="card" style="padding:18px">
                <h3 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:12px">Select Students</h3>

                <div style="display:flex;gap:8px;margin-bottom:12px">
                    <select x-model="filterClass" @change="loadStudents()" class="form-input" style="width:auto;font-size:12px;flex:1">
                        <option value="">All Classes</option>
                        @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </select>
                    <input type="text" x-model="searchQ" @input.debounce.300ms="loadStudents()" class="form-input" style="font-size:12px;flex:1" placeholder="Search...">
                </div>

                <div style="max-height:300px;overflow-y:auto;border:1px solid #e5e7eb;border-radius:8px;scrollbar-width:thin">
                    <template x-for="s in students" :key="s.id">
                        <label style="display:flex;align-items:center;gap:8px;padding:8px 12px;border-bottom:1px solid #f9fafb;cursor:pointer;font-size:12px;transition:background .1s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                            <input type="checkbox" :name="'student_ids[]'" :value="s.id" x-model="selectedIds" style="accent-color:var(--primary)">
                            <span style="flex:1;font-weight:500;color:#111827" x-text="s.name"></span>
                            <span style="font-size:9px;color:#9ca3af" x-text="s.class || ''"></span>
                        </label>
                    </template>
                    <div x-show="students.length === 0" style="padding:20px;text-align:center;font-size:12px;color:#9ca3af">No students found</div>
                </div>

                <div style="display:flex;align-items:center;justify-content:space-between;margin-top:8px">
                    <span style="font-size:10px;font-weight:600;color:var(--primary)" x-text="selectedIds.length + ' selected'"></span>
                    <div style="display:flex;gap:6px">
                        <button type="button" @click="selectAllStudents()" style="font-size:9px;font-weight:600;color:#3b82f6;background:none;border:none;cursor:pointer">Select All</button>
                        <button type="button" @click="selectedIds = []" style="font-size:9px;font-weight:600;color:#6b7280;background:none;border:none;cursor:pointer">Clear</button>
                    </div>
                </div>
            </div>

            {{-- Waiver Details --}}
            <div class="card" style="padding:18px">
                <h3 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:12px">Waiver Details</h3>
                <div style="display:flex;flex-direction:column;gap:12px">
                    <div>
                        <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Fee Category</label>
                        <select name="fee_category_id" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
                            <option value="">All Fees</option>
                            @foreach($feeCategories as $fc)<option value="{{ $fc->id }}">{{ $fc->name }}</option>@endforeach
                        </select>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                        <div>
                            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Term</label>
                            <select name="term_id" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
                                <option value="">All Terms</option>
                                @foreach($terms as $t)<option value="{{ $t->id }}" {{ $activeTerm && $t->id === $activeTerm->id ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Year</label>
                            <select name="academic_year_id" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
                                <option value="">All Years</option>
                                @foreach($years as $y)<option value="{{ $y->id }}" {{ $currentYear && $y->id === $currentYear->id ? 'selected' : '' }}>{{ $y->name }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Waiver Type</label>
                        <select name="waiver_type" x-model="waiverType" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
                            <option value="full">Full Waiver (100%)</option>
                            <option value="partial">Partial (Fixed Amount)</option>
                            <option value="percentage">Percentage Discount</option>
                        </select>
                    </div>
                    <div x-show="waiverType === 'partial'">
                        <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Waiver Amount</label>
                        <input type="number" name="amount" step="0.01" min="0" class="form-input" style="width:100%;margin-top:4px;font-size:12px" placeholder="0.00">
                    </div>
                    <div x-show="waiverType === 'percentage'">
                        <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Percentage (%)</label>
                        <input type="number" name="percentage" step="0.5" min="0" max="100" class="form-input" style="width:100%;margin-top:4px;font-size:12px" placeholder="e.g. 50">
                    </div>
                    <div>
                        <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Reason <span style="color:#ef4444">*</span></label>
                        <textarea name="reason" required rows="3" class="form-input" style="width:100%;margin-top:4px;font-size:12px" placeholder="e.g. Scholarship, staff ward, financial hardship..."></textarea>
                    </div>
                    <button type="submit" class="btn-primary" style="justify-content:center" :disabled="selectedIds.length === 0">
                        Apply Waiver to <span x-text="selectedIds.length"></span> Student(s)
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- Waiver History Tab --}}
<div x-show="tab === 'history'" x-cloak>
    <div class="card" style="padding:0;overflow:hidden">
        <table class="school-table">
            <thead><tr><th>Student</th><th>Category</th><th>Type</th><th>Value</th><th>Reason</th><th>By</th><th>Date</th><th></th></tr></thead>
            <tbody>
                @forelse($recentWaivers as $w)
                <tr>
                    <td style="font-weight:600">{{ $w->student?->full_name ?? '—' }}</td>
                    <td>{{ $w->feeCategory?->name ?? 'All Fees' }}</td>
                    <td><span style="font-size:10px;font-weight:600;padding:2px 6px;border-radius:6px;{{ $w->waiver_type === 'full' ? 'background:#ecfdf5;color:#059669' : 'background:#eff6ff;color:#3b82f6' }}">{{ ucfirst($w->waiver_type) }}</span></td>
                    <td>{{ $w->waiver_type === 'full' ? '100%' : ($w->waiver_type === 'percentage' ? $w->percentage . '%' : number_format($w->amount, 2)) }}</td>
                    <td style="max-width:200px" title="{{ $w->reason }}">{{ Str::limit($w->reason, 30) }}</td>
                    <td style="font-size:11px;color:#9ca3af">{{ $w->approver?->name ?? '—' }}</td>
                    <td style="font-size:11px;color:#9ca3af">{{ $w->created_at?->format('d M Y') }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.bulk-ops.revoke-waiver', $w) }}" style="display:inline">@csrf @method('DELETE')
                            <button type="submit" style="font-size:10px;color:#ef4444;background:none;border:none;cursor:pointer;font-weight:600" onclick="return confirm('Revoke this waiver?')">Revoke</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" style="text-align:center;padding:30px;color:#9ca3af">No waivers recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

</div>

<script>
function bulkOps() {
    return {
        tab: 'waiver',
        filterClass: '', searchQ: '', students: [], selectedIds: [], waiverType: 'full',
        init() { this.loadStudents(); },
        loadStudents() {
            var url = '{{ route("admin.bulk-ops.search-students") }}?q=' + encodeURIComponent(this.searchQ);
            if (this.filterClass) url += '&class_id=' + this.filterClass;
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(d => { this.students = d; });
        },
        selectAllStudents() { this.selectedIds = this.students.map(s => String(s.id)); }
    };
}
</script>
@endsection
