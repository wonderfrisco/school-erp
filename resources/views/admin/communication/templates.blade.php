@extends('layouts.app')
@section('page_title', 'SMS Templates')
@section('breadcrumb')<a href="{{ route('admin.communication.index') }}" style="color:var(--primary)">Communication</a><span class="mx-2">/</span><span>SMS Templates</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showAdd: false, editId: null }">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">SMS Templates</h1>
        <p style="font-size:12px;color:#9ca3af">{{ $templates->count() }} templates &middot; Reusable messages with placeholders</p>
    </div>
    <button @click="showAdd = true" class="btn-primary" style="font-size:12px;padding:8px 16px;gap:6px">
        <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        New Template
    </button>
</div>

{{-- Placeholders Reference --}}
<div class="card" style="padding:14px 18px">
    <p style="font-size:11px;font-weight:700;color:#111827;margin-bottom:8px">Available Placeholders</p>
    <div style="display:flex;flex-wrap:wrap;gap:6px">
        @foreach($placeholders as $ph => $desc)
        <span title="{{ $desc }}" style="font-size:10px;font-weight:600;padding:3px 8px;border-radius:6px;background:#eff6ff;color:#3b82f6;cursor:help;font-family:monospace">{{ $ph }}</span>
        @endforeach
    </div>
</div>

{{-- Templates by Category --}}
@foreach($categories as $catKey => $catLabel)
@php $catTemplates = $templates->where('category', $catKey); @endphp
@if($catTemplates->isNotEmpty())
<div>
    <h2 style="font-size:13px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px">{{ $catLabel }}</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(340px, 1fr));gap:12px">
        @foreach($catTemplates as $t)
        <div class="card" style="padding:16px;position:relative" x-data="{ editing: false }">
            <div x-show="!editing">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                    <div style="display:flex;align-items:center;gap:6px">
                        <span style="font-size:13px;font-weight:700;color:#111827">{{ $t->name }}</span>
                        @if(!$t->is_active)<span style="font-size:8px;font-weight:600;padding:2px 6px;border-radius:10px;background:#f3f4f6;color:#9ca3af">Inactive</span>@endif
                    </div>
                    <div style="display:flex;gap:4px">
                        <button @click="editing = true" style="padding:4px;border:none;background:none;cursor:pointer;color:#9ca3af" onmouseover="this.style.color='#3b82f6'" onmouseout="this.style.color='#9ca3af'">
                            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        <form method="POST" action="{{ route('admin.communication.sms-templates.destroy', $t) }}" style="display:inline">@csrf @method('DELETE')
                            <button type="submit" style="padding:4px;border:none;background:none;cursor:pointer;color:#d1d5db" onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='#d1d5db'" onclick="return confirm('Delete this template?')">
                                <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
                <div style="padding:10px 14px;background:#f9fafb;border-radius:8px;font-size:12px;color:#374151;line-height:1.6;white-space:pre-wrap">{{ $t->body }}</div>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-top:8px">
                    <div style="display:flex;gap:4px;flex-wrap:wrap">
                        @foreach($t->placeholders ?? [] as $ph)
                        <span style="font-size:9px;font-weight:600;padding:1px 5px;border-radius:4px;background:#ecfdf5;color:#059669;font-family:monospace">{!! '{' . e($ph) . '}' !!}</span>
                        @endforeach
                    </div>
                    <span style="font-size:9px;color:#9ca3af">Used {{ $t->usage_count }}x</span>
                </div>
            </div>

            {{-- Inline Edit --}}
            <form x-show="editing" x-cloak method="POST" action="{{ route('admin.communication.sms-templates.update', $t) }}" style="display:flex;flex-direction:column;gap:10px">
                @csrf @method('PUT')
                <input type="text" name="name" value="{{ $t->name }}" class="form-input" style="width:100%;font-size:12px" required>
                <select name="category" class="form-input" style="width:100%;font-size:12px">
                    @foreach($categories as $k => $v)<option value="{{ $k }}" {{ $t->category === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
                </select>
                <textarea name="body" rows="3" class="form-input" style="width:100%;font-size:12px;font-family:monospace" required>{{ $t->body }}</textarea>
                <label style="display:flex;align-items:center;gap:6px;font-size:11px;color:#6b7280">
                    <input type="checkbox" name="is_active" value="1" {{ $t->is_active ? 'checked' : '' }}> Active
                </label>
                <div style="display:flex;gap:6px">
                    <button type="submit" class="btn-primary" style="font-size:11px;padding:5px 12px">Save</button>
                    <button type="button" @click="editing = false" style="font-size:11px;padding:5px 12px;background:#f3f4f6;color:#6b7280;border:none;border-radius:8px;cursor:pointer">Cancel</button>
                </div>
            </form>
        </div>
        @endforeach
    </div>
</div>
@endif
@endforeach

@if($templates->isEmpty())
<div class="card" style="padding:60px;text-align:center">
    <svg style="width:40px;height:40px;color:#e5e7eb;margin:0 auto 12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
    <p style="font-size:14px;font-weight:600;color:#6b7280">No templates yet</p>
    <p style="font-size:12px;color:#9ca3af;margin-top:4px">Create reusable SMS templates with placeholders for quick messaging.</p>
</div>
@endif

{{-- Add Template Modal --}}
<div x-show="showAdd" x-cloak style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px">
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(4px)" @click="showAdd = false"></div>
    <div style="position:relative;background:#fff;border-radius:16px;box-shadow:0 25px 50px -12px rgba(0,0,0,.25);max-width:520px;width:100%;z-index:10;overflow:hidden" @click.stop>
        <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)"><h3 style="font-size:14px;font-weight:700;color:#fff">New SMS Template</h3></div>
        <form method="POST" action="{{ route('admin.communication.sms-templates.store') }}" style="padding:24px;display:flex;flex-direction:column;gap:14px">
            @csrf
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Template Name <span style="color:#ef4444">*</span></label>
                <input type="text" name="name" required class="form-input" style="width:100%;margin-top:4px" placeholder="e.g. Fee Reminder">
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Category</label>
                <select name="category" class="form-input" style="width:100%;margin-top:4px">
                    @foreach($categories as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Message Body <span style="color:#ef4444">*</span></label>
                <textarea name="body" rows="4" required class="form-input" style="width:100%;margin-top:4px;font-family:monospace;font-size:12px" placeholder="Dear {parent_name}, this is a reminder that {student_name}'s fee of {amount} is due..."></textarea>
                <p style="font-size:9px;color:#9ca3af;margin-top:4px">Use placeholders like {student_name}, {amount}, etc. Max 500 characters.</p>
            </div>
            <div style="padding:10px 14px;background:#f0fdf4;border-radius:8px;border:1px solid #bbf7d0">
                <p style="font-size:10px;font-weight:600;color:#166534;margin-bottom:4px">Example Templates</p>
                <p style="font-size:10px;color:#15803d;line-height:1.8;font-family:monospace">
                    Dear {parent_name}, {student_name}'s school fee balance of {amount} is overdue. Kindly make payment. - {school}<br>
                    {student_name} was absent from school on {date}. Please contact the office. - {school}<br>
                    Results for {term} {year} are ready. Visit the school to collect. - {school}
                </p>
            </div>
            <div style="display:flex;gap:8px;padding-top:4px">
                <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Create Template</button>
                <button type="button" @click="showAdd = false" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;border:none;cursor:pointer">Cancel</button>
            </div>
        </form>
    </div>
</div>

</div>
@endsection
