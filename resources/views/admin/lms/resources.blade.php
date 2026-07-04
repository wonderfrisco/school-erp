@extends('layouts.app')
@section('page_title', 'Resource Library')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><span>Resources</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showUpload: false }">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div style="display:flex;align-items:center;gap:14px">
        <div style="width:48px;height:48px;border-radius:16px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg, var(--primary), #1d4ed8)">
            <svg style="width:24px;height:24px;color:#fff" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
        </div>
        <div>
            <h1 style="font-size:20px;font-weight:800;color:#111827">Resource Library</h1>
            <p style="font-size:12px;color:#9ca3af">{{ $resources->total() }} resources · {{ $totalSize >= 1048576 ? round($totalSize / 1048576, 1) . ' MB' : round($totalSize / 1024) . ' KB' }} total</p>
        </div>
    </div>
    <button @click="showUpload = true" class="btn-primary" style="font-size:12px;gap:6px">+ Upload</button>
</div>

{{-- Filters --}}
<div class="card" style="padding:12px">
    <form method="GET" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <input type="text" name="search" value="{{ request('search') }}" class="form-input" style="font-size:12px;padding:8px 12px;flex:1;min-width:180px;width:auto" placeholder="Search resources..." onchange="this.form.submit()">
        <select name="category" class="form-input" style="font-size:12px;padding:8px 12px;width:auto;min-width:120px" onchange="this.form.submit()">
            <option value="">All Categories</option>
            @foreach($categories as $c)<option value="{{ $c }}" {{ request('category') === $c ? 'selected' : '' }}>{{ $c }}</option>@endforeach
        </select>
        <select name="subject_id" class="form-input" style="font-size:12px;padding:8px 12px;width:auto;min-width:120px" onchange="this.form.submit()">
            <option value="">All Subjects</option>
            @foreach($subjects as $s)<option value="{{ $s->id }}" {{ request('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach
        </select>
    </form>
</div>

{{-- Resources --}}
<div class="card" style="padding:0;overflow:hidden">
    @forelse($resources as $r)
    <div style="display:flex;align-items:center;gap:12px;padding:14px 20px;border-bottom:1px solid #f9fafb;transition:background .15s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
        <div style="width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;background:#eff6ff;color:#3b82f6">
            <svg style="width:18px;height:18px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
        </div>
        <div style="flex:1;min-width:0">
            <p style="font-size:13px;font-weight:600;color:#111827">{{ $r->title }}</p>
            <p style="font-size:10px;color:#9ca3af">{{ $r->category ?? 'Uncategorized' }} · {{ $r->subject?->name ?? 'General' }} · {{ $r->sizeFormatted() }} · v{{ $r->version }}</p>
        </div>
        <span style="font-size:10px;color:#9ca3af">{{ $r->download_count }} downloads</span>
        <a href="{{ asset('storage/' . $r->file_path) }}" target="_blank" style="font-size:10px;font-weight:600;padding:4px 10px;border-radius:6px;background:var(--primary-soft);color:var(--primary);text-decoration:none">Download</a>
        <form method="POST" action="{{ route('admin.lms.resources.destroy', $r) }}" style="display:inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')
            <button style="color:#d1d5db;background:none;border:none;cursor:pointer" onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='#d1d5db'">
                <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
        </form>
    </div>
    @empty
    <div style="padding:50px;text-align:center;font-size:12px;color:#9ca3af">No resources yet. Upload your first file.</div>
    @endforelse
    @if($resources->hasPages())<div style="padding:12px 20px;border-top:1px solid #f3f4f6">{{ $resources->withQueryString()->links() }}</div>@endif
</div>

{{-- Upload Modal --}}
<div x-show="showUpload" x-cloak style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px">
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(4px)" @click="showUpload = false"></div>
    <div style="position:relative;background:#fff;border-radius:16px;box-shadow:0 25px 50px rgba(0,0,0,.25);max-width:450px;width:100%;z-index:10;overflow:hidden" @click.stop>
        <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)"><h3 style="font-size:14px;font-weight:700;color:#fff">Upload Resource</h3></div>
        <form method="POST" action="{{ route('admin.lms.resources.store') }}" enctype="multipart/form-data" style="padding:24px;display:flex;flex-direction:column;gap:14px">
            @csrf
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Title <span style="color:#ef4444">*</span></label>
                <input type="text" name="title" required class="form-input" style="width:100%;margin-top:4px" placeholder="Resource title">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Category</label>
                    <input type="text" name="category" class="form-input" style="width:100%;margin-top:4px" placeholder="e.g. Textbooks, Worksheets">
                </div>
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Subject</label>
                    <select name="subject_id" class="form-input" style="width:100%;margin-top:4px">
                        <option value="">General</option>
                        @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">File <span style="color:#ef4444">*</span></label>
                <input type="file" name="file" required class="form-input" style="width:100%;margin-top:4px">
                <p style="font-size:9px;color:#9ca3af;margin-top:4px">Max 50MB</p>
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Description</label>
                <textarea name="description" rows="2" class="form-input" style="width:100%;margin-top:4px" placeholder="Optional description..."></textarea>
            </div>
            <div style="display:flex;gap:8px">
                <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Upload</button>
                <button type="button" @click="showUpload = false" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;border:none;cursor:pointer">Cancel</button>
            </div>
        </form>
    </div>
</div>

</div>
@endsection
