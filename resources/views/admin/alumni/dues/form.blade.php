@extends('layouts.app')
@section('page_title', $due->exists ? 'Edit Dues' : 'New Dues')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.dues.index') }}" class="hover:text-primary-600">Dues</a>
    <span class="mx-2">/</span><span>{{ $due->exists ? 'Edit' : 'New' }}</span>
@endsection

@include('admin.alumni._styles')

@php
    $cur = school_currency();
    $hasPayments = $hasPayments ?? false;
    $years = collect($yearCounts)->keys()->sort()->values();
    $init = [
        'title'  => old('title', $due->title ?? ''),
        'amount' => old('amount', $due->amount !== null ? (float) $due->amount : ''),
        'from'   => old('from_year', $due->from_year ?? ''),
        'to'     => old('to_year', $due->to_year ?? ''),
        'date'   => old('due_date', $due->due_date?->format('Y-m-d') ?? ''),
        'desc'   => old('description', $due->description ?? ''),
        'active' => (bool) old('is_active', $due->is_active),
        'period' => old('period_year', $due->period_year),
    ];
@endphp

@push('styles')
<style>
.ax-form-wrap{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:16px;align-items:start}
@media (max-width:1100px){.ax-form-wrap{grid-template-columns:minmax(0,1fr)}}
.ax-f{display:block;font-size:12px;font-weight:600;color:var(--ax-sub);margin-bottom:5px}
.ax-f small{font-weight:500;color:var(--ax-faint)}
.ax-fi{width:100%;height:40px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:0 12px;font-size:13.5px;outline:none;font-family:inherit}
textarea.ax-fi{height:auto;padding:10px 12px;resize:vertical;line-height:1.45}
.ax-fi:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-fi[readonly]{opacity:.7;cursor:not-allowed}
.ax-err{font-size:11.5px;color:var(--ax-red);margin-top:4px}
.ax-hint{font-size:11.5px;color:var(--ax-faint);margin-top:5px}
.ax-g3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.ax-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
@media (max-width:640px){.ax-g3,.ax-g2{grid-template-columns:minmax(0,1fr)}}
.ax-amt{position:relative}
.ax-amt span{position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:12px;font-weight:700;color:var(--ax-faint)}
.ax-amt input{padding-left:48px;font-weight:700}
.ax-sec{padding:18px;border-top:1px solid var(--ax-border-soft)}
.ax-sec:first-child{border-top:0}
.ax-sec-t{font-size:13px;font-weight:700;margin-bottom:12px}
.ax-scope{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px}
.ax-scope button{font-size:12px;font-weight:600;padding:6px 11px;border-radius:99px;border:1px solid var(--ax-border);background:var(--ax-surface);color:var(--ax-sub);cursor:pointer;font-family:inherit}
.ax-scope button.on{background:var(--ax-text);border-color:var(--ax-text);color:var(--ax-surface)}
.ax-switch{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:12px;background:var(--ax-surface-2);cursor:pointer}
.ax-switch input{position:absolute;opacity:0;pointer-events:none}
.ax-switch .k{width:38px;height:22px;border-radius:99px;background:var(--ax-surface-3);position:relative;transition:background .15s;flex-shrink:0;border:1px solid var(--ax-border)}
.ax-switch .k::after{content:"";position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.2);transition:transform .15s}
.ax-switch.on .k{background:var(--ax-accent);border-color:transparent}
.ax-switch.on .k::after{transform:translateX(16px)}
.ax-switch b{font-size:13px;display:block}
.ax-switch span{font-size:12px;color:var(--ax-muted)}
.ax-prev{position:sticky;top:76px}
.ax-big{font-size:28px;font-weight:800;letter-spacing:-.02em;font-variant-numeric:tabular-nums;line-height:1.1}
.ax-kv{display:flex;justify-content:space-between;gap:10px;font-size:12.5px;padding:8px 0}
.ax-kv+.ax-kv{border-top:1px solid var(--ax-border-soft)}
.ax-kv span:first-child{color:var(--ax-muted)}
.ax-kv span:last-child{font-weight:600;text-align:right;font-variant-numeric:tabular-nums}
.ax-portal{margin-top:14px;border-radius:14px;border:1px dashed var(--ax-border);padding:14px;background:var(--ax-surface-2)}
.ax-portal-l{font-size:10.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--ax-faint);margin-bottom:8px}
.ax-portal-c{background:var(--ax-surface);border:1px solid var(--ax-border);border-radius:12px;padding:12px 14px}
.ax-actions{display:flex;justify-content:space-between;gap:10px;padding:14px 18px;border-top:1px solid var(--ax-border);background:var(--ax-surface-2);border-radius:0 0 16px 16px}
.ax-warn{font-size:12px;padding:9px 12px;border-radius:10px;background:var(--ax-amber-soft);color:var(--ax-amber);margin-top:8px}
</style>
@endpush

@section('content')
<div class="ax" x-data="axDueForm(@js($init), @js($yearCounts))">

<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.dues.index') }}">Dues</a></div>
        <h1 class="ax-title">{{ $due->exists ? 'Edit dues charge' : 'New dues charge' }}</h1>
        <div class="ax-head-sub">{{ $due->exists ? 'Changes apply straight away on the alumni portal.' : 'Charge a fixed amount to some or all year groups.' }}</div>
    </div>
</div>

<div class="ax-form-wrap">
    <form method="POST" action="{{ $due->exists ? route('admin.alumni.dues.update', $due) : route('admin.alumni.dues.store') }}" class="ax-card">
        @csrf
        @if($due->exists) @method('PUT') @endif

        <div class="ax-sec">
            <div class="ax-sec-t">The charge</div>
            <div style="display:flex;flex-direction:column;gap:12px">
                <div>
                    <label class="ax-f" for="d-title">Title</label>
                    <input id="d-title" type="text" name="title" x-model="f.title" required maxlength="120" class="ax-fi" placeholder="e.g. {{ now()->year }} annual dues">
                    @error('title')<p class="ax-err">{{ $message }}</p>@enderror
                </div>
                <div class="ax-g3">
                    <div>
                        <label class="ax-f" for="d-amt">Amount per person</label>
                        <div class="ax-amt"><span>{{ $cur }}</span><input id="d-amt" type="number" step="0.01" min="1" name="amount" x-model="f.amount" required class="ax-fi" @if($hasPayments) readonly @endif></div>
                        @error('amount')<p class="ax-err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="ax-f" for="d-period">Dues year</label>
                        <input id="d-period" type="number" name="period_year" x-model="f.period" required min="1950" max="2100" class="ax-fi">
                        @error('period_year')<p class="ax-err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="ax-f" for="d-date">Due date <small>(optional)</small></label>
                        <input id="d-date" type="date" name="due_date" x-model="f.date" class="ax-fi">
                    </div>
                </div>
                @if($hasPayments)<div class="ax-warn">Payments have been made, so the amount is locked. Create a new dues charge to charge a different amount.</div>@endif
            </div>
        </div>

        <div class="ax-sec">
            <div class="ax-sec-t">Which year groups pay?</div>
            <div class="ax-scope">
                <button type="button" :class="scope() === 'all' && 'on'" @click="f.from = ''; f.to = ''">All year groups</button>
                <button type="button" :class="scope() === 'one' && 'on'" @click="f.from = f.from || latest; f.to = f.from">One class</button>
                <button type="button" :class="scope() === 'range' && 'on'" @click="f.from = f.from || earliest; f.to = (f.to && f.to !== f.from) ? f.to : latest">A range</button>
            </div>
            <div class="ax-g2">
                <div>
                    <label class="ax-f" for="d-from">From class of <small>(blank = earliest)</small></label>
                    <input id="d-from" type="text" name="from_year" x-model="f.from" maxlength="4" pattern="\d{4}" inputmode="numeric" class="ax-fi" placeholder="{{ $years->first() ?? 'e.g. 2000' }}" list="d-years">
                </div>
                <div>
                    <label class="ax-f" for="d-to">To class of <small>(blank = latest)</small></label>
                    <input id="d-to" type="text" name="to_year" x-model="f.to" maxlength="4" pattern="\d{4}" inputmode="numeric" class="ax-fi" placeholder="{{ $years->last() ?? 'e.g. 2025' }}" list="d-years">
                </div>
                <datalist id="d-years">@foreach($years as $y)<option value="{{ $y }}">@endforeach</datalist>
            </div>
            @error('from_year')<p class="ax-err">{{ $message }}</p>@enderror
            @error('to_year')<p class="ax-err">{{ $message }}</p>@enderror
            <p class="ax-err" x-show="f.from && f.to && f.to < f.from" x-cloak>The last year cannot be before the first year.</p>
        </div>

        <div class="ax-sec">
            <div class="ax-sec-t">What alumni see</div>
            <div style="display:flex;flex-direction:column;gap:12px">
                <div>
                    <label class="ax-f" for="d-desc">Description <small>(shown on the alumni portal)</small></label>
                    <textarea id="d-desc" name="description" x-model="f.desc" rows="3" maxlength="2000" class="ax-fi" placeholder="What the dues pay for, e.g. the association's welfare fund and the homecoming."></textarea>
                </div>
                <label class="ax-switch" :class="f.active && 'on'">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="f.active">
                    <span class="k"></span>
                    <div><b x-text="f.active ? 'Open' : 'Closed'"></b><span x-text="f.active ? 'Alumni see it and can pay' : 'Hidden from alumni; no new payments'"></span></div>
                </label>
            </div>
        </div>

        <div class="ax-actions">
            <a href="{{ $due->exists ? route('admin.alumni.dues.show', $due) : route('admin.alumni.dues.index') }}" class="ax-tb">Cancel</a>
            <button class="ax-tb ax-tb-primary">{{ $due->exists ? 'Save changes' : 'Create' }}</button>
        </div>
    </form>

    {{-- ── Live preview ── --}}
    <div class="ax-card ax-prev">
        <div class="ax-card-h"><div><div class="ax-card-t">Preview</div><div class="ax-card-s">Worked out from active alumni on record</div></div></div>
        <div class="ax-card-b">
            <div style="font-size:12px;color:var(--ax-muted);font-weight:600">Expected if everyone pays</div>
            <div class="ax-big" x-text="money(members() * amt())"></div>
            <div style="margin-top:12px">
                <div class="ax-kv"><span>Who pays</span><span x-text="label()"></span></div>
                <div class="ax-kv"><span>Alumni charged</span><span x-text="members().toLocaleString()"></span></div>
                <div class="ax-kv"><span>Year groups</span><span x-text="groups()"></span></div>
                <div class="ax-kv"><span>Each pays</span><span x-text="money(amt())"></span></div>
            </div>
            <p class="ax-hint" x-show="members() === 0" x-cloak style="color:var(--ax-amber)">No active alumni fall in these year groups yet.</p>

            <div class="ax-portal">
                <div class="ax-portal-l">On the alumni portal</div>
                <div class="ax-portal-c">
                    <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start">
                        <div style="min-width:0">
                            <div style="font-weight:700;font-size:14px" x-text="f.title || 'Untitled dues'"></div>
                            <div style="font-size:12px;color:var(--ax-muted);margin-top:2px" x-text="f.date ? 'Due ' + new Date(f.date + 'T00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' }) : 'No due date'"></div>
                        </div>
                        <div style="font-weight:800;font-size:15px;white-space:nowrap" x-text="money(amt())"></div>
                    </div>
                    <p style="font-size:12.5px;color:var(--ax-sub);margin-top:8px;white-space:pre-line" x-show="f.desc" x-text="f.desc"></p>
                    <div style="margin-top:10px"><span class="ax-pill" :class="f.active ? 'p-active' : 'p-none'"><i></i><span x-text="f.active ? 'Pay now' : 'Closed'"></span></span></div>
                </div>
            </div>
        </div>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
function axDueForm(init, counts) {
    const years = Object.keys(counts).sort();
    return {
        f: { ...init, amount: init.amount === '' ? '' : String(init.amount), active: !!init.active },
        earliest: years[0] || String(new Date().getFullYear() - 1),
        latest: years[years.length - 1] || String(new Date().getFullYear() - 1),
        scope() { return !this.f.from && !this.f.to ? 'all' : (this.f.from && this.f.from === this.f.to ? 'one' : 'range'); },
        inRange(y) { return (!this.f.from || y >= this.f.from) && (!this.f.to || y <= this.f.to); },
        members() { return years.filter(y => this.inRange(y)).reduce((s, y) => s + counts[y], 0); },
        groups() { return years.filter(y => this.inRange(y)).length; },
        amt() { return Math.max(0, parseFloat(this.f.amount) || 0); },
        label() {
            const { from, to } = this.f;
            if (from && to) return from === to ? 'Class of ' + from : 'Classes ' + from + ' – ' + to;
            if (from) return 'Classes of ' + from + ' onwards';
            if (to) return 'Classes up to ' + to;
            return 'All year groups';
        },
        money(v) { return @js($cur) + ' ' + Number(v).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
    };
}
</script>
@endpush
