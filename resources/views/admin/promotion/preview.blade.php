@extends('layouts.app')
@section('page_title', 'Promotion Preview')
@section('breadcrumb')<a href="{{ route('admin.promotion.index') }}" style="color:var(--primary)">Promotion</a><span class="mx-2">/</span><span>Preview</span>@endsection

@section('content')
<div class="space-y-5" x-data="promotionForm()">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">Promotion Preview</h1>
        <p style="font-size:12px;color:#9ca3af">{{ $fromYear->name }} &rarr; {{ $toYear->name }} &middot; {{ count($preview) }} students</p>
    </div>
    <div style="display:flex;align-items:center;gap:8px">
        <span style="font-size:11px;font-weight:600;padding:4px 12px;border-radius:8px;background:#ecfdf5;color:#059669" x-text="counts.promote + ' promote'"></span>
        <span style="font-size:11px;font-weight:600;padding:4px 12px;border-radius:8px;background:#fffbeb;color:#d97706" x-text="counts.repeat + ' repeat'"></span>
        <span style="font-size:11px;font-weight:600;padding:4px 12px;border-radius:8px;background:#eff6ff;color:#3b82f6" x-text="counts.graduate + ' graduate'"></span>
    </div>
</div>

{{-- Bulk Actions --}}
<div class="card" style="padding:12px 18px;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <span style="font-size:11px;font-weight:600;color:#6b7280">Bulk:</span>
    <button type="button" @click="setAll('promote')" style="font-size:10px;font-weight:600;padding:4px 10px;border-radius:6px;background:#ecfdf5;color:#059669;border:1px solid #bbf7d0;cursor:pointer">All Promote</button>
    <button type="button" @click="setAll('repeat')" style="font-size:10px;font-weight:600;padding:4px 10px;border-radius:6px;background:#fffbeb;color:#d97706;border:1px solid #fde68a;cursor:pointer">All Repeat</button>
    <button type="button" @click="resetToRecommended()" style="font-size:10px;font-weight:600;padding:4px 10px;border-radius:6px;background:#f3f4f6;color:#6b7280;border:1px solid #e5e7eb;cursor:pointer">Reset to Recommended</button>
    <span style="font-size:10px;color:#9ca3af;margin-left:auto">Pass mark: {{ $passMark }}%</span>
</div>

<form method="POST" action="{{ route('admin.promotion.execute') }}">
    @csrf
    <input type="hidden" name="from_year_id" value="{{ $fromYear->id }}">
    <input type="hidden" name="to_year_id" value="{{ $toYear->id }}">

    {{-- Group by class --}}
    @php $grouped = collect($preview)->groupBy(fn($p) => $p['current_class']->id); @endphp

    @foreach($grouped as $classId => $students)
    @php $class = $students->first()['current_class']; @endphp
    <div class="card" style="padding:0;overflow:hidden;margin-bottom:16px">
        <div style="padding:12px 18px;background:#f9fafb;border-bottom:1px solid rgba(0,0,0,.06);display:flex;align-items:center;justify-content:space-between">
            <div style="display:flex;align-items:center;gap:8px">
                <span style="font-size:10px;font-weight:700;padding:3px 8px;border-radius:6px;background:var(--primary-soft);color:var(--primary)">{{ $class->bandLabel() }}</span>
                <span style="font-size:13px;font-weight:700;color:#111827">{{ $class->name }}</span>
                <span style="font-size:10px;color:#9ca3af">{{ $students->count() }} students</span>
            </div>
            @php $nextClass = $students->first()['next_class']; @endphp
            <span style="font-size:10px;color:#6b7280">&rarr; {{ $nextClass ? $nextClass->name : 'Graduation' }}</span>
        </div>

        <table class="school-table" style="font-size:12px">
            <thead>
                <tr>
                    <th style="width:30%">Student</th>
                    <th style="width:12%">Average</th>
                    <th style="width:12%">Status</th>
                    <th style="width:20%">Action</th>
                    <th style="width:26%">Target Class</th>
                </tr>
            </thead>
            <tbody>
                @foreach($students as $p)
                @php $s = $p['student']; $rec = $p['recommendation']; @endphp
                <tr>
                    <td>
                        <span style="font-weight:600;color:#111827">{{ $s->full_name }}</span>
                        <br><span style="font-size:9px;color:#9ca3af">{{ $s->student_id_number ?? $s->index_number ?? '' }}</span>
                    </td>
                    <td>
                        @if($p['avg_score'] !== null)
                        <span style="font-weight:700;color:{{ $p['passed'] ? '#059669' : '#ef4444' }}">{{ $p['avg_score'] }}%</span>
                        @else
                        <span style="color:#d1d5db">N/A</span>
                        @endif
                    </td>
                    <td>
                        <span style="font-size:10px;font-weight:600;padding:2px 8px;border-radius:6px;{{ $p['passed'] ? 'background:#ecfdf5;color:#059669' : ($p['avg_score'] !== null ? 'background:#fef2f2;color:#ef4444' : 'background:#f3f4f6;color:#9ca3af') }}">
                            {{ $p['passed'] ? 'Pass' : ($p['avg_score'] !== null ? 'Fail' : 'No grades') }}
                        </span>
                    </td>
                    <td>
                        <select name="decisions[{{ $s->id }}][action]" class="form-input" style="width:100%;font-size:11px;padding:4px 8px"
                                x-model="decisions['{{ $s->id }}'].action" @change="updateCounts()">
                            <option value="promote" {{ $rec === 'promote' ? 'selected' : '' }}>Promote</option>
                            <option value="repeat" {{ $rec === 'repeat' ? 'selected' : '' }}>Repeat</option>
                            <option value="graduate" {{ $rec === 'graduate' ? 'selected' : '' }}>Graduate</option>
                        </select>
                    </td>
                    <td>
                        <select name="decisions[{{ $s->id }}][class_id]" class="form-input" style="width:100%;font-size:11px;padding:4px 8px"
                                x-model="decisions['{{ $s->id }}'].class_id"
                                x-show="decisions['{{ $s->id }}'].action === 'promote'">
                            @foreach($classes as $c)
                            <option value="{{ $c->id }}" {{ $p['next_class'] && $c->id === $p['next_class']->id ? 'selected' : '' }}>{{ $c->name }} ({{ $c->bandLabel() }})</option>
                            @endforeach
                        </select>
                        <span x-show="decisions['{{ $s->id }}'].action === 'repeat'" style="font-size:10px;color:#9ca3af">Same class</span>
                        <span x-show="decisions['{{ $s->id }}'].action === 'graduate'" style="font-size:10px;color:#3b82f6">Graduating</span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endforeach

    @if(count($preview) > 0)
    <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 0">
        <a href="{{ route('admin.promotion.index') }}" style="font-size:13px;color:#6b7280;text-decoration:none">&larr; Back</a>
        <button type="submit" class="btn-primary" style="padding:12px 32px;font-size:14px" onclick="return confirm('Execute promotion for {{ count($preview) }} students? This action cannot be easily undone.')">
            Execute Promotion
        </button>
    </div>
    @else
    <div class="card" style="padding:40px;text-align:center">
        <p style="font-size:14px;font-weight:600;color:#6b7280">No eligible students found</p>
        <p style="font-size:12px;color:#9ca3af;margin-top:4px">Check that students are assigned to classes in the selected academic year.</p>
    </div>
    @endif
</form>

</div>

<script>
function promotionForm() {
    const initial = {!! json_encode(collect($preview)->mapWithKeys(fn($p) => [
        $p['student']->id => [
            'action' => $p['recommendation'],
            'class_id' => $p['next_class']?->id ?? '',
            'rec' => $p['recommendation'],
            'rec_class_id' => $p['next_class']?->id ?? '',
        ]
    ])) !!};

    return {
        decisions: JSON.parse(JSON.stringify(initial)),
        counts: { promote: 0, repeat: 0, graduate: 0 },
        init() { this.updateCounts(); },
        updateCounts() {
            this.counts = { promote: 0, repeat: 0, graduate: 0 };
            for (const id in this.decisions) {
                const a = this.decisions[id].action;
                if (this.counts[a] !== undefined) this.counts[a]++;
            }
        },
        setAll(action) {
            for (const id in this.decisions) this.decisions[id].action = action;
            this.updateCounts();
        },
        resetToRecommended() {
            for (const id in this.decisions) {
                this.decisions[id].action = initial[id].rec;
                this.decisions[id].class_id = initial[id].rec_class_id;
            }
            this.updateCounts();
        }
    };
}
</script>
@endsection
