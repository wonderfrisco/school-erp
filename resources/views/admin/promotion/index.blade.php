@extends('layouts.app')
@section('page_title', 'Student Promotion')
@section('breadcrumb')<span>Student Promotion</span>@endsection

@section('content')
<div class="space-y-5">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">Student Promotion & Rollover</h1>
        <p style="font-size:12px;color:#9ca3af">Promote, repeat, or graduate students at the end of the academic year</p>
    </div>
</div>

{{-- Step 1: Select Years --}}
<div class="card" style="padding:24px">
    <h2 style="font-size:14px;font-weight:700;color:#111827;margin-bottom:16px;display:flex;align-items:center;gap:8px">
        <span style="width:24px;height:24px;border-radius:50%;background:var(--primary-soft);color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:900">1</span>
        Select Academic Years
    </h2>
    <form method="POST" action="{{ route('admin.promotion.preview') }}" style="display:flex;flex-wrap:wrap;align-items:end;gap:16px">
        @csrf
        <div style="flex:1;min-width:200px">
            <label style="font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;display:block;margin-bottom:4px">From (Current Year)</label>
            <select name="from_year_id" class="form-input" style="width:100%" required>
                <option value="">Select year...</option>
                @foreach($years as $y)
                <option value="{{ $y->id }}" {{ $currentYear && $y->id === $currentYear->id ? 'selected' : '' }}>{{ $y->name }}{{ $y->is_active ? ' (Active)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div style="flex:1;min-width:200px">
            <label style="font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;display:block;margin-bottom:4px">To (Next Year)</label>
            <select name="to_year_id" class="form-input" style="width:100%" required>
                <option value="">Select year...</option>
                @foreach($years as $y)
                <option value="{{ $y->id }}">{{ $y->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary" style="padding:10px 24px;font-size:13px">
            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            Preview Promotions
        </button>
    </form>
</div>

{{-- Class Summary --}}
@if($classSummary->isNotEmpty())
<div class="card" style="padding:24px">
    <h2 style="font-size:14px;font-weight:700;color:#111827;margin-bottom:16px">Current Enrollment by Class</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(140px, 1fr));gap:10px">
        @foreach($classSummary as $c)
        <div style="padding:14px;background:#f9fafb;border-radius:10px;text-align:center;border:1px solid rgba(0,0,0,.04)">
            <p style="font-size:20px;font-weight:900;color:var(--primary)">{{ $c->students_count }}</p>
            <p style="font-size:11px;font-weight:600;color:#374151">{{ $c->name }}</p>
            <p style="font-size:9px;color:#9ca3af">{{ $c->bandLabel() }}</p>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- Info --}}
<div style="padding:16px 20px;background:#eff6ff;border-radius:12px;border:1px solid #bfdbfe">
    <div style="display:flex;align-items:start;gap:10px">
        <svg style="width:18px;height:18px;color:#3b82f6;flex-shrink:0;margin-top:1px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <div>
            <p style="font-size:12px;font-weight:600;color:#1d4ed8;margin-bottom:4px">How Promotion Works</p>
            <ul style="font-size:11px;color:#3b82f6;line-height:1.8;margin:0;padding-left:16px">
                <li><strong>Promote</strong> — Student moves to the next class in the new academic year</li>
                <li><strong>Repeat</strong> — Student stays in the same class for the new academic year</li>
                <li><strong>Graduate</strong> — Student is marked as graduated (final year students)</li>
                <li>Pass mark: <strong>{{ current_school()?->passMark() ?? 50 }}%</strong> — students below this are recommended for repeat</li>
                <li>You can override any recommendation before executing</li>
            </ul>
        </div>
    </div>
</div>

</div>
@endsection
