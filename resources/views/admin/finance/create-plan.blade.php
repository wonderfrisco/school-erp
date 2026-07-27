@extends('layouts.app')
@section('page_title', 'New Payment Plan')

@section('content')
@php $currency = current_school()?->currency() ?? 'GHS'; @endphp

<div style="max-width:720px;margin:0 auto;display:flex;flex-direction:column;gap:16px"
     x-data="paymentPlanForm('{{ csrf_token() }}', '{{ route('admin.finance.plan.suggest-total') }}', '{{ route('admin.finance.plan.preview-split') }}')"
     x-init="init()">

<div style="display:flex;align-items:center;gap:10px">
    <a href="{{ route('admin.finance.plans') }}" style="color:#9ca3af;text-decoration:none;font-size:20px">←</a>
    <h1 style="font-size:20px;font-weight:800;color:#111827">New Payment Plan</h1>
</div>

@if($errors->any())
<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:12px 16px">
    @foreach($errors->all() as $e)<p style="font-size:12px;color:#dc2626">• {{ $e }}</p>@endforeach
</div>
@endif

<form method="POST" action="{{ route('admin.finance.plan.store') }}">
@csrf

{{-- Student + Term --}}
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:20px;display:flex;flex-direction:column;gap:14px">
    <p style="font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em">Plan Details</p>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Student *</label>
            <select name="student_id" required x-model="studentId" @change="onStudentOrTermChange()"
                style="width:100%;margin-top:4px;font-size:12px;padding:7px 10px;border:1px solid #e5e7eb;border-radius:6px">
                <option value="">Select student…</option>
                @foreach($students as $s)
                <option value="{{ $s->id }}" {{ old('student_id') == $s->id ? 'selected' : '' }}>
                    {{ $s->full_name }} ({{ $s->index_number }})
                </option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Term *</label>
            <select name="term_id" required x-model="termId" @change="onStudentOrTermChange()"
                style="width:100%;margin-top:4px;font-size:12px;padding:7px 10px;border:1px solid #e5e7eb;border-radius:6px">
                <option value="">Select term…</option>
                @foreach($terms as $t)
                <option value="{{ $t->id }}" data-year="{{ $t->academic_year_id }}" {{ old('term_id') == $t->id ? 'selected' : '' }}>
                    {{ $t->name }} — {{ $t->academicYear?->name }}
                </option>
                @endforeach
            </select>
            <input type="hidden" name="academic_year_id" :value="yearId">
        </div>
    </div>

    <div>
        <div style="display:flex;align-items:center;gap:8px">
            <div style="flex:1">
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Total Amount ({{ $currency }}) *</label>
                <input type="number" name="total_amount" step="0.01" min="1" required
                    x-model="total" @input="schedulePreview()"
                    style="width:100%;margin-top:4px;font-size:14px;font-weight:700;padding:7px 10px;border:1px solid #e5e7eb;border-radius:6px">
            </div>
            <div style="padding-top:18px">
                <button type="button" @click="fetchSuggestedTotal()"
                    :disabled="!studentId || !termId"
                    style="font-size:11px;padding:8px 12px;border-radius:6px;background:#eff6ff;color:#3b82f6;border:1px solid #bfdbfe;cursor:pointer;white-space:nowrap"
                    :style="(!studentId || !termId) ? 'opacity:.5;cursor:not-allowed' : ''">
                    💡 Suggest from fee schedule
                </button>
            </div>
        </div>
        <p x-show="suggestedTotal > 0" style="font-size:10px;color:#6b7280;margin-top:4px">
            Fee schedule total: <strong x-text="'{{ $currency }} ' + suggestedTotal.toFixed(2)"></strong>
            <button type="button" @click="total = suggestedTotal; schedulePreview()" style="margin-left:6px;font-size:10px;color:#059669;background:none;border:none;cursor:pointer;text-decoration:underline">Use this</button>
        </p>
    </div>

    <div>
        <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Notes</label>
        <textarea name="notes" rows="2" style="width:100%;margin-top:4px;font-size:12px;padding:7px 10px;border:1px solid #e5e7eb;border-radius:6px" placeholder="Optional notes about this plan…">{{ old('notes') }}</textarea>
    </div>
</div>

{{-- Auto-split --}}
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:20px;display:flex;flex-direction:column;gap:14px">
    <p style="font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em">Instalment Schedule</p>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">No. of Instalments</label>
            <input type="number" min="1" max="12" x-model="installments" @input="schedulePreview()"
                style="width:100%;margin-top:4px;font-size:12px;padding:7px 10px;border:1px solid #e5e7eb;border-radius:6px" value="3">
        </div>
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">First Due Date</label>
            <input type="date" x-model="firstDue" @change="schedulePreview()"
                style="width:100%;margin-top:4px;font-size:12px;padding:7px 10px;border:1px solid #e5e7eb;border-radius:6px">
        </div>
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Interval (days)</label>
            <input type="number" min="1" max="90" x-model="interval" @input="schedulePreview()"
                style="width:100%;margin-top:4px;font-size:12px;padding:7px 10px;border:1px solid #e5e7eb;border-radius:6px" value="30">
        </div>
    </div>

    {{-- Tranche table --}}
    <div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
            <p style="font-size:11px;font-weight:600;color:#374151">Instalments <span x-text="'(' + tranches.length + ')'"></span></p>
            <button type="button" @click="addTranche()" style="font-size:10px;color:var(--primary,#059669);background:none;border:none;cursor:pointer;font-weight:600">+ Add row</button>
        </div>

        <template x-if="tranches.length === 0">
            <p style="font-size:11px;color:#9ca3af;text-align:center;padding:20px 0">Fill in the details above to auto-generate instalments, or add rows manually.</p>
        </template>

        <div style="display:flex;flex-direction:column;gap:6px">
            <template x-for="(t, i) in tranches" :key="i">
                <div style="display:grid;grid-template-columns:40px 1fr 1fr auto;gap:8px;align-items:center">
                    <span style="font-size:11px;font-weight:700;color:#6b7280;text-align:center" x-text="'#' + (i+1)"></span>
                    <div>
                        <input type="number" step="0.01" min="0.01" required
                            :name="'tranches[' + i + '][amount]'"
                            x-model="t.amount"
                            style="width:100%;font-size:12px;padding:6px 10px;border:1px solid #e5e7eb;border-radius:6px"
                            placeholder="Amount">
                    </div>
                    <div>
                        <input type="date" required
                            :name="'tranches[' + i + '][due_date]'"
                            x-model="t.due_date"
                            style="width:100%;font-size:12px;padding:6px 10px;border:1px solid #e5e7eb;border-radius:6px">
                    </div>
                    <button type="button" @click="removeTranche(i)"
                        style="color:#9ca3af;background:none;border:none;cursor:pointer;font-size:16px;line-height:1;padding:0 4px"
                        :disabled="tranches.length <= 1">✕</button>
                </div>
            </template>
        </div>

        {{-- Running total vs plan total --}}
        <div x-show="tranches.length > 0" style="margin-top:10px;padding:10px 12px;border-radius:8px"
            :style="Math.abs(trancheSum - parseFloat(total || 0)) > 0.01 ? 'background:#fef2f2;border:1px solid #fecaca' : 'background:#f0fdf4;border:1px solid #bbf7d0'">
            <p style="font-size:11px;font-weight:600"
                :style="Math.abs(trancheSum - parseFloat(total || 0)) > 0.01 ? 'color:#dc2626' : 'color:#059669'">
                <span x-text="'Instalment total: {{ $currency }} ' + trancheSum.toFixed(2)"></span>
                <template x-if="Math.abs(trancheSum - parseFloat(total || 0)) > 0.01">
                    <span x-text="' (plan total: {{ $currency }} ' + parseFloat(total || 0).toFixed(2) + ')'"></span>
                </template>
                <template x-if="Math.abs(trancheSum - parseFloat(total || 0)) <= 0.01">
                    <span> ✓ Balanced</span>
                </template>
            </p>
        </div>
    </div>
</div>

<div style="display:flex;gap:10px;justify-content:flex-end">
    <a href="{{ route('admin.finance.plans') }}" style="padding:9px 20px;font-size:12px;border-radius:8px;background:#f3f4f6;color:#374151;text-decoration:none;font-weight:600">Cancel</a>
    <button type="submit"
        :disabled="tranches.length === 0 || Math.abs(trancheSum - parseFloat(total || 0)) > 0.01"
        style="padding:9px 20px;font-size:12px;border-radius:8px;background:var(--primary,#059669);color:#fff;border:none;cursor:pointer;font-weight:600"
        :style="(tranches.length === 0 || Math.abs(trancheSum - parseFloat(total || 0)) > 0.01) ? 'opacity:.5;cursor:not-allowed' : ''">
        Create Payment Plan
    </button>
</div>

</form>
</div>

<script>
function paymentPlanForm(csrf, suggestUrl, splitUrl) {
    return {
        studentId: '{{ old('student_id') }}',
        termId: '{{ old('term_id') }}',
        yearId: '',
        total: '{{ old('total_amount', '') }}',
        installments: 3,
        firstDue: '',
        interval: 30,
        tranches: [],
        suggestedTotal: 0,
        _previewTimer: null,

        init() {
            // Set firstDue to 30 days from today
            const d = new Date();
            d.setDate(d.getDate() + 30);
            this.firstDue = d.toISOString().slice(0, 10);

            // Resolve yearId from selected term option
            const sel = document.querySelector('select[name="term_id"]');
            if (sel) {
                sel.addEventListener('change', () => {
                    const opt = sel.options[sel.selectedIndex];
                    this.yearId = opt.dataset.year || '';
                });
                // Init from pre-selected
                const opt = sel.options[sel.selectedIndex];
                if (opt) this.yearId = opt.dataset.year || '';
            }
        },

        onStudentOrTermChange() {
            this.suggestedTotal = 0;
            // Auto-suggest when both selected
            if (this.studentId && this.termId) {
                this.fetchSuggestedTotal();
            }
            // Resolve yearId
            const sel = document.querySelector('select[name="term_id"]');
            if (sel) {
                const opt = sel.options[sel.selectedIndex];
                this.yearId = opt?.dataset.year || '';
            }
        },

        async fetchSuggestedTotal() {
            if (!this.studentId || !this.termId || !this.yearId) return;
            const res = await fetch(suggestUrl + '?' + new URLSearchParams({
                student_id: this.studentId, term_id: this.termId, year_id: this.yearId,
            }), { headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } });
            const data = await res.json();
            this.suggestedTotal = data.suggested ?? 0;
        },

        schedulePreview() {
            clearTimeout(this._previewTimer);
            this._previewTimer = setTimeout(() => this.fetchPreview(), 400);
        },

        async fetchPreview() {
            const total = parseFloat(this.total);
            const n     = parseInt(this.installments);
            if (!total || total <= 0 || !n || n <= 0 || !this.firstDue) return;

            const res = await fetch(splitUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: JSON.stringify({ total, installments: n, first_due: this.firstDue, interval: this.interval }),
            });
            const data = await res.json();
            this.tranches = data.tranches ?? [];
        },

        addTranche() {
            const last = this.tranches[this.tranches.length - 1];
            let nextDue = this.firstDue;
            if (last?.due_date) {
                const d = new Date(last.due_date);
                d.setDate(d.getDate() + parseInt(this.interval));
                nextDue = d.toISOString().slice(0, 10);
            }
            this.tranches.push({ tranche_number: this.tranches.length + 1, amount: '', due_date: nextDue });
        },

        removeTranche(i) {
            if (this.tranches.length > 1) this.tranches.splice(i, 1);
        },

        get trancheSum() {
            return this.tranches.reduce((s, t) => s + (parseFloat(t.amount) || 0), 0);
        },
    };
}
</script>
@endsection
