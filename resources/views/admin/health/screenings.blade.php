@extends('layouts.app')
@section('page_title', 'Health Screenings')
@section('breadcrumb')
<a href="{{ route('admin.health.index') }}" class="hover:text-emerald-600">Health</a>
<span class="mx-2">/</span><span>Screenings</span>
@endsection

@section('content')
<div class="space-y-5">

<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">Health Screenings</h1>
            <p class="text-sm text-gray-400 mt-0.5">Vision, hearing, BMI and general health checks</p>
        </div>
    </div>
    @can('manage_health')
    <button type="button" onclick="document.getElementById('screening-modal').classList.remove('hidden')"
            class="inline-flex items-center gap-2 text-sm font-semibold px-5 py-2.5 rounded-xl text-white shadow-sm" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed)">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        New Screening
    </button>
    @endcan
</div>

<div class="card p-0">

    {{-- Filters --}}
    <form method="GET" class="flex items-center gap-2 p-3 border-b border-gray-100 dark:border-gray-700 flex-wrap">
        <select name="screening_type" class="h-9 text-xs border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 bg-gray-50 dark:bg-gray-900/50" onchange="this.form.submit()">
            <option value="">All Types</option>
            @foreach(\App\Models\HealthScreening::TYPES as $k => $v)<option value="{{ $k }}" {{ request('screening_type') === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
        </select>
        <select name="status" class="h-9 text-xs border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 bg-gray-50 dark:bg-gray-900/50" onchange="this.form.submit()">
            <option value="">All Status</option>
            @foreach(\App\Models\HealthScreening::STATUSES as $k => $v)<option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
        </select>
        <select name="class_id" class="h-9 text-xs border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 bg-gray-50 dark:bg-gray-900/50" onchange="this.form.submit()">
            <option value="">All Classes</option>
            @foreach($classes as $c)<option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
        </select>
        @if(request()->hasAny(['screening_type','status','class_id']))
        <a href="{{ route('admin.health.screenings') }}" class="h-9 flex items-center px-2 text-gray-400 hover:text-red-500" title="Clear">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </a>
        @endif
    </form>

    @if($screenings->isEmpty())
    <div class="py-16 text-center text-gray-400">
        <svg class="w-12 h-12 mx-auto mb-3 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
        <p class="text-sm font-medium">No screenings yet</p>
        <p class="text-xs mt-1">Create your first health screening campaign above.</p>
    </div>
    @else
    <div class="p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($screenings as $scr)
        @php
            $statusColors = ['planned' => 'blue', 'in_progress' => 'amber', 'completed' => 'emerald'];
            $stc = $statusColors[$scr->status] ?? 'gray';
        @endphp
        <a href="{{ route('admin.health.screening.show', $scr) }}" class="block card p-4 hover:shadow-md transition-shadow border-l-4 border-{{ $stc }}-400">
            <div class="flex items-start justify-between mb-2">
                <div>
                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $scr->name }}</p>
                    <p class="text-[10px] text-gray-400 mt-0.5">{{ \App\Models\HealthScreening::TYPES[$scr->screening_type] ?? $scr->screening_type }}</p>
                </div>
                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-{{ $stc }}-50 text-{{ $stc }}-700 dark:bg-{{ $stc }}-900/20 dark:text-{{ $stc }}-400 uppercase">{{ \App\Models\HealthScreening::STATUSES[$scr->status] ?? $scr->status }}</span>
            </div>
            <div class="flex items-center gap-3 text-[11px] text-gray-400">
                <span>{{ $scr->screening_date->format('d M Y') }}</span>
                <span>{{ $scr->class_?->name ?? 'All Classes' }}</span>
                <span class="ml-auto font-bold text-gray-600 dark:text-gray-300">{{ $scr->results_count }} students</span>
            </div>
            @if($scr->results_count > 0)
            <div class="mt-2 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full" style="width:{{ $scr->completionRate() }}%"></div>
            </div>
            <p class="text-[10px] text-gray-400 mt-1">{{ $scr->completionRate() }}% complete · {{ $scr->passRate() }}% pass rate</p>
            @endif
        </a>
        @endforeach
    </div>
    @if($screenings->hasPages())
    <div class="p-3 border-t border-gray-100 dark:border-gray-700">{{ $screenings->links() }}</div>
    @endif
    @endif
</div>

{{-- New Screening Modal --}}
<div id="screening-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" onclick="this.parentElement.classList.add('hidden')"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-lg w-full z-10 overflow-hidden">
        <div class="px-6 py-4" style="background:linear-gradient(90deg,#8b5cf6,#7c3aed)">
            <h3 class="text-sm font-bold text-white">New Health Screening</h3>
        </div>
        <form method="POST" action="{{ route('admin.health.screenings.store') }}" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2"><label class="form-label">Campaign Name <span class="text-red-500">*</span></label><input type="text" name="name" required class="form-input w-full text-sm" placeholder="e.g. Term 1 Vision Test"></div>
                <div><label class="form-label">Type <span class="text-red-500">*</span></label><select name="screening_type" required class="form-input w-full text-sm">@foreach(\App\Models\HealthScreening::TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label class="form-label">Date <span class="text-red-500">*</span></label><input type="date" name="screening_date" required class="form-input w-full text-sm" value="{{ today()->format('Y-m-d') }}"></div>
                <div><label class="form-label">Class (optional)</label><select name="class_id" class="form-input w-full text-sm"><option value="">All Classes</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                <div><label class="form-label">Notes</label><textarea name="notes" rows="2" class="form-input w-full text-sm"></textarea></div>
            </div>
            <button type="submit" class="btn-primary w-full">Create Screening</button>
        </form>
    </div>
</div>

</div>
@endsection
