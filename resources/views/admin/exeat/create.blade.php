@extends('layouts.app')
@section('page_title', 'New Exeat Request')
@section('breadcrumb')<a href="{{ route('admin.exeat.index') }}" style="color:var(--primary)">Exeat</a><span class="mx-2">/</span><span>New Request</span>@endsection

@push('styles')
<style>
.exeat-student-card { display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:12px;cursor:pointer;border:2px solid #f3f4f6;transition:all .2s;position:relative }
.exeat-student-card:hover { border-color:#e5e7eb;box-shadow:0 2px 8px rgba(0,0,0,.04) }
.exeat-student-card.selected { border-color:var(--primary);background:var(--primary-soft);box-shadow:0 0 0 3px var(--primary-ring) }
.exeat-student-card .avatar { width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:800;flex-shrink:0;transition:all .2s }
.exeat-student-card:not(.selected) .avatar { background:#f3f4f6;color:#9ca3af }
.exeat-student-card.selected .avatar { background:var(--primary);color:#fff }
.exeat-student-card .check { position:absolute;top:8px;right:8px;width:20px;height:20px;border-radius:50%;background:var(--primary);color:#fff;display:none;align-items:center;justify-content:center }
.exeat-student-card.selected .check { display:flex }

.exeat-field label { font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px }
.exeat-field label span { color:#ef4444 }
.exeat-field .form-input { width:100%;font-size:13px;padding:10px 14px;border-radius:10px;border:1.5px solid #e5e7eb;transition:border-color .15s,box-shadow .15s }
.exeat-field .form-input:focus { border-color:var(--primary);box-shadow:0 0 0 3px var(--primary-ring) }
.exeat-field select.form-input { padding-right:32px }
.exeat-field textarea.form-input { resize:vertical;min-height:80px }

.dark .exeat-student-card { border-color:#334155 }
.dark .exeat-student-card:hover { border-color:#475569 }
.dark .exeat-student-card:not(.selected) .avatar { background:#334155;color:#64748b }
.dark .exeat-field label { color:rgba(255,255,255,.7) }

.exeat-submit-btn { box-shadow:0 4px 14px rgba(5,150,105,.25);transition:all .2s ease !important }
.exeat-submit-btn:not(:disabled):hover { transform:translateY(-2px);box-shadow:0 8px 24px rgba(5,150,105,.35) }
.exeat-submit-btn:not(:disabled):active { transform:translateY(0);box-shadow:0 2px 8px rgba(5,150,105,.2) }
</style>
@endpush

@section('content')
<div x-data="exeatForm()">

<form method="POST" action="{{ route('admin.exeat.store') }}">
@csrf
<div style="display:grid;grid-template-columns:380px 1fr;gap:20px;align-items:start">

{{-- ═══ LEFT PANEL: Student Picker ═══ --}}
<div style="position:sticky;top:16px">
    <div style="background:#fff;border-radius:16px;border:1px solid rgba(0,0,0,.06);box-shadow:0 1px 3px rgba(0,0,0,.04);overflow:hidden">

        {{-- Search Header --}}
        <div style="padding:16px;border-bottom:1px solid #f3f4f6">
            <h3 style="font-size:14px;font-weight:800;color:#111827">Select Student</h3>
            <p style="font-size:10px;color:#9ca3af;margin-top:2px">Boarding students only</p>

            <div style="margin-top:12px">
                <div style="position:relative">
                    <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:14px;height:14px;color:#9ca3af;pointer-events:none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" x-model="searchQ" @input.debounce.250ms="searchStudents()" class="form-input" style="width:100%;font-size:12px;padding:9px 12px 9px 34px;border-radius:10px" placeholder="Search name or index...">
                </div>
                <select x-model="filterClass" @change="searchStudents()" class="form-input" style="width:100%;font-size:11px;padding:7px 12px;border-radius:8px;margin-top:8px">
                    <option value="">All Classes</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </div>
        </div>

        {{-- Student List --}}
        <div style="max-height:380px;overflow-y:auto;scrollbar-width:thin;padding:10px">
            <template x-for="s in students" :key="s.id">
                <div @click="selectStudent(s)" class="exeat-student-card" :class="selected?.id === s.id ? 'selected' : ''" style="margin-bottom:6px">
                    <input type="radio" name="student_id" :value="s.id" x-model="selectedId" style="display:none">
                    <div class="avatar" x-text="s.name?.charAt(0)"></div>
                    <div style="flex:1;min-width:0">
                        <p style="font-size:13px;font-weight:600;color:#111827;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" x-text="s.name"></p>
                        <p style="font-size:10px;color:#9ca3af;margin-top:1px" x-text="[s.class, s.house, s.index].filter(Boolean).join(' · ')"></p>
                    </div>
                    <div class="check"><svg style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></div>
                </div>
            </template>
            <div x-show="students.length === 0" style="padding:40px 20px;text-align:center">
                <svg style="width:32px;height:32px;color:#e5e7eb;margin:0 auto 8px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <p style="font-size:12px;font-weight:600;color:#9ca3af">No boarding students found</p>
            </div>
        </div>

        {{-- Guardian Footer --}}
        <div x-show="selected" x-cloak x-transition style="padding:12px 16px;background:#f0fdf4;border-top:1px solid #bbf7d0;display:flex;align-items:center;gap:10px">
            <div style="width:28px;height:28px;border-radius:8px;background:#dcfce7;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg style="width:12px;height:12px;color:#16a34a" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
            <div style="flex:1;min-width:0">
                <p style="font-size:9px;font-weight:700;color:#166534;text-transform:uppercase;letter-spacing:.3px">Guardian</p>
                <p style="font-size:11px;font-weight:600;color:#15803d;margin-top:1px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" x-text="(selected?.guardian || 'N/A') + ' · ' + (selected?.guardian_phone || 'N/A')"></p>
            </div>
            <span style="font-size:7px;font-weight:800;padding:2px 6px;border-radius:4px;background:#dcfce7;color:#16a34a;text-transform:uppercase;letter-spacing:.5px">Auto</span>
        </div>
    </div>

    {{-- Student count --}}
    <p style="font-size:10px;color:#9ca3af;text-align:center;margin-top:8px" x-text="students.length + ' student(s) found'"></p>
</div>

{{-- ═══ RIGHT PANEL: Request Form ═══ --}}
<div style="background:#fff;border-radius:16px;border:1px solid rgba(0,0,0,.06);box-shadow:0 1px 3px rgba(0,0,0,.04);overflow:hidden">

    {{-- Form Header --}}
    <div style="padding:16px 24px;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;justify-content:space-between">
        <div>
            <h3 style="font-size:15px;font-weight:800;color:#111827">Request Details</h3>
            <p style="font-size:10px;color:#9ca3af;margin-top:2px">Fill in the exeat information below</p>
        </div>
        <div x-show="selected" x-cloak style="display:flex;align-items:center;gap:6px;padding:6px 12px;background:var(--primary-soft);border-radius:8px">
            <div style="width:22px;height:22px;border-radius:6px;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800" x-text="selected?.name?.charAt(0)"></div>
            <span style="font-size:11px;font-weight:700;color:var(--primary);max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" x-text="selected?.name"></span>
        </div>
    </div>

    <div style="padding:24px;display:flex;flex-direction:column;gap:18px">

        {{-- Row 1: Category + Urgency --}}
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
            <div class="exeat-field">
                <label>Category <span>*</span></label>
                <select name="category" required class="form-input">
                    @foreach(\App\Models\ExeatRequest::CATEGORIES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="exeat-field">
                <label>Urgency</label>
                <select name="urgency" x-model="urgency" class="form-input">
                    <option value="normal">Normal</option><option value="urgent">Urgent</option><option value="emergency">Emergency</option>
                </select>
            </div>
        </div>

        {{-- Urgency Alert --}}
        <div x-show="urgency !== 'normal'" x-cloak x-transition style="display:flex;align-items:center;gap:8px;padding:10px 14px;border-radius:10px"
             :style="urgency === 'emergency' ? 'background:#fef2f2;border:1px solid #fecaca' : 'background:#fffbeb;border:1px solid #fde68a'">
            <svg width="16" height="16" style="flex-shrink:0;max-width:16px;max-height:16px" :style="urgency === 'emergency' ? 'color:#dc2626' : 'color:#d97706'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
            <span style="font-size:11px;font-weight:600" :style="urgency === 'emergency' ? 'color:#dc2626' : 'color:#d97706'" x-text="urgency === 'emergency' ? 'Emergency — flagged for immediate attention' : 'Urgent — approvers will be prioritized'"></span>
        </div>

        {{-- Reason --}}
        <div class="exeat-field">
            <label>Reason <span>*</span></label>
            <textarea name="reason" required class="form-input" placeholder="Explain why the student needs to leave campus..."></textarea>
        </div>

        {{-- Destination --}}
        <div class="exeat-field">
            <label>Destination <span>*</span></label>
            <input type="text" name="destination" required class="form-input" placeholder="e.g. Kumasi — Auntie Grace's house, near Central Market">
        </div>

        {{-- Guardian --}}
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
            <div class="exeat-field">
                <label>Guardian Name</label>
                <input type="text" name="guardian_name" x-model="guardianName" class="form-input" style="background:#f9fafb">
            </div>
            <div class="exeat-field">
                <label>Guardian Contact <span>*</span></label>
                <input type="text" name="guardian_contact" x-model="guardianPhone" required class="form-input" style="background:#f9fafb">
            </div>
        </div>

        {{-- Dates --}}
        <div style="padding:16px;background:#f9fafb;border-radius:12px;border:1px solid #f3f4f6">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
                <p style="font-size:11px;font-weight:700;color:#374151">Travel Dates</p>
                <div x-show="departDate && returnDate" x-cloak style="display:flex;align-items:center;gap:6px">
                    <span style="font-size:11px;font-weight:700;color:var(--primary)" x-text="daysAway + ' day(s)'"></span>
                    <span x-show="daysAway > 3" style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:4px;background:#fef2f2;color:#ef4444">Extended</span>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:10px">
                <div class="exeat-field"><label>Depart Date <span>*</span></label><input type="date" name="depart_date" x-model="departDate" required class="form-input"></div>
                <div class="exeat-field"><label>Depart Time</label><input type="time" name="depart_time" class="form-input"></div>
                <div class="exeat-field"><label>Return Date <span>*</span></label><input type="date" name="return_date" x-model="returnDate" required class="form-input"></div>
                <div class="exeat-field"><label>Return Time</label><input type="time" name="return_time" class="form-input"></div>
            </div>
        </div>

        {{-- Submit --}}
        <button type="submit" :disabled="!selectedId" class="btn-primary exeat-submit-btn" style="width:100%;padding:13px;font-size:14px;justify-content:center;gap:8px;border-radius:12px" :style="!selectedId ? 'opacity:.4;cursor:not-allowed' : ''">
            <svg style="width:16px;height:16px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
            Submit Request
        </button>
        <p style="font-size:9px;color:#9ca3af;text-align:center;margin-top:-10px">Guardian will be notified via SMS + Email</p>
    </div>
</div>

</div>
</form>
</div>

<script>
function exeatForm() {
    return {
        filterClass: '', searchQ: '', students: [], selected: null, selectedId: '',
        guardianName: '', guardianPhone: '', urgency: 'normal',
        departDate: '', returnDate: '',
        get daysAway() {
            if (!this.departDate || !this.returnDate) return 0;
            return Math.max(0, Math.round((new Date(this.returnDate) - new Date(this.departDate)) / 86400000));
        },
        init() { this.searchStudents(); },
        searchStudents() {
            var url = '{{ route("admin.exeat.search-students") }}?q=' + encodeURIComponent(this.searchQ);
            if (this.filterClass) url += '&class_id=' + this.filterClass;
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(d => { this.students = d; });
        },
        selectStudent(s) {
            this.selected = s;
            this.selectedId = String(s.id);
            this.guardianName = s.guardian || '';
            this.guardianPhone = s.guardian_phone || '';
        }
    };
}
</script>
@endsection
