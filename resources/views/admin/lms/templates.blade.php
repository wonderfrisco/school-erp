@extends('layouts.app')
@section('page_title', 'Templates')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><span>Templates</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showAdd: false }">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div style="display:flex;align-items:center;gap:14px">
        <div style="width:48px;height:48px;border-radius:16px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg, var(--primary), #1d4ed8)">
            <svg style="width:24px;height:24px;color:#fff" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>
        </div>
        <div>
            <h1 style="font-size:20px;font-weight:800;color:#111827">Lesson Templates</h1>
            <p style="font-size:12px;color:#9ca3af">Reusable content templates for lessons, assignments, and quizzes</p>
        </div>
    </div>
    <button @click="showAdd = true" class="btn-primary" style="font-size:12px;gap:6px">+ New Template</button>
</div>

{{-- Templates --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(280px, 1fr));gap:12px">
    @forelse($templates as $t)
    <div class="card" style="padding:0;overflow:hidden">
        <div style="height:3px;background:{{ $t->type === 'assignment' ? '#059669' : ($t->type === 'quiz' ? '#8b5cf6' : 'var(--primary)') }}"></div>
        <div style="padding:16px">
            <div style="display:flex;align-items:start;justify-content:space-between;gap:8px;margin-bottom:8px">
                <div>
                    <p style="font-size:13px;font-weight:700;color:#111827">{{ $t->name }}</p>
                    <span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;text-transform:uppercase;{{ $t->type === 'assignment' ? 'background:#ecfdf5;color:#059669' : ($t->type === 'quiz' ? 'background:#faf5ff;color:#8b5cf6' : 'background:#eff6ff;color:#3b82f6') }}">{{ $t->type }}</span>
                </div>
                <form method="POST" action="{{ route('admin.lms.templates.destroy', $t) }}" style="display:inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')
                    <button style="color:#d1d5db;background:none;border:none;cursor:pointer" onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='#d1d5db'">
                        <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </form>
            </div>
            @if($t->content)
            <p style="font-size:11px;color:#6b7280;line-height:1.5;max-height:60px;overflow:hidden">{{ Str::limit(strip_tags($t->content), 120) }}</p>
            @endif
            <p style="font-size:9px;color:#9ca3af;margin-top:8px">By {{ $t->creator?->name ?? '—' }} · {{ $t->created_at->diffForHumans() }}</p>
        </div>
    </div>
    @empty
    <div class="card" style="padding:40px;text-align:center;grid-column:1/-1">
        <p style="font-size:12px;color:#9ca3af">No templates yet. Create your first to save time on future lessons.</p>
    </div>
    @endforelse
</div>

{{-- Add Template Modal --}}
<div x-show="showAdd" x-cloak style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px">
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(4px)" @click="showAdd = false"></div>
    <div style="position:relative;background:#fff;border-radius:16px;box-shadow:0 25px 50px rgba(0,0,0,.25);max-width:500px;width:100%;z-index:10;overflow:hidden" @click.stop>
        <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)"><h3 style="font-size:14px;font-weight:700;color:#fff">New Template</h3></div>
        <form method="POST" action="{{ route('admin.lms.templates.store') }}" style="padding:24px;display:flex;flex-direction:column;gap:14px">
            @csrf
            <div style="display:grid;grid-template-columns:2fr 1fr;gap:10px">
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Name <span style="color:#ef4444">*</span></label>
                    <input type="text" name="name" required class="form-input" style="width:100%;margin-top:4px" placeholder="e.g. Lab Report Template">
                </div>
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Type</label>
                    <select name="type" class="form-input" style="width:100%;margin-top:4px">
                        <option value="text">Lesson</option>
                        <option value="assignment">Assignment</option>
                        <option value="quiz">Quiz</option>
                    </select>
                </div>
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Content</label>
                <textarea name="content" rows="8" class="form-input" style="width:100%;margin-top:4px;font-family:monospace;font-size:12px" placeholder="Template content... HTML supported."></textarea>
            </div>
            <div style="display:flex;gap:8px">
                <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Save Template</button>
                <button type="button" @click="showAdd = false" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;border:none;cursor:pointer">Cancel</button>
            </div>
        </form>
    </div>
</div>

</div>
@endsection
