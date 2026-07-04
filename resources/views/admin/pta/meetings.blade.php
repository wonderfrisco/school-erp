@extends('layouts.app')
@section('page_title', 'PTA Meetings')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Meetings</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showAdd: false }">

<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">PTA Meetings</h1>
            <p class="text-xs text-gray-400 mt-0.5">Schedule, manage, and record minutes</p>
        </div>
    </div>
    <button @click="showAdd = true" class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary)">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        Schedule Meeting
    </button>
</div>

{{-- Meetings list --}}
<div class="card p-0 overflow-hidden">
    @forelse($meetings as $m)
    <a href="{{ route('admin.pta.meetings.show', $m) }}" class="block px-5 py-4 border-b border-gray-50 dark:border-gray-700/50 hover:bg-gray-50/50 transition-colors group">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex flex-col items-center justify-center flex-shrink-0 {{ $m->meeting_date->isFuture() ? '' : 'bg-gray-100 dark:bg-gray-700' }}" @if($m->meeting_date->isFuture()) style="background:var(--primary);color:white" @else style="color:#6b7280" @endif>
                <span class="text-sm font-black leading-none">{{ $m->meeting_date->format('d') }}</span>
                <span class="text-[8px] font-semibold uppercase">{{ $m->meeting_date->format('M') }}</span>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $m->title }}</p>
                    <span class="text-[8px] font-bold px-1.5 py-0.5 rounded-full uppercase tracking-wider {{ $m->status === 'completed' ? 'bg-emerald-50 text-emerald-600' : ($m->status === 'scheduled' ? 'bg-blue-50 text-blue-600' : ($m->status === 'cancelled' ? 'bg-gray-100 text-gray-400' : 'bg-amber-50 text-amber-600')) }}">{{ $m->status }}</span>
                    <span class="text-[8px] font-bold px-1.5 py-0.5 rounded-full bg-gray-100 text-gray-500 uppercase">{{ $m->type }}</span>
                </div>
                <p class="text-[10px] text-gray-400 mt-0.5">{{ $m->meeting_date->format('l, d F Y') }} &middot; {{ $m->timeRange() }} &middot; {{ $m->venue ?? 'TBA' }}</p>
            </div>
            <div class="text-right hidden sm:block">
                <p class="text-xs font-bold" style="color:var(--primary)">{{ $m->attended_count ?? 0 }} attended</p>
                <p class="text-[9px] text-gray-400">{{ $m->resolutions_count ?? $m->resolutions()->count() }} resolutions</p>
            </div>
            <svg class="w-4 h-4 text-gray-300 group-hover:text-gray-500 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </div>
    </a>
    @empty
    <div class="py-16 text-center">
        <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background:var(--primary-soft)">
            <svg class="w-8 h-8" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <p class="text-sm font-bold text-gray-900 dark:text-white">No meetings yet</p>
        <p class="text-xs text-gray-400 mt-1">Schedule your first PTA meeting.</p>
    </div>
    @endforelse
    @if($meetings->hasPages())<div class="p-3 border-t border-gray-100 dark:border-gray-700">{{ $meetings->links() }}</div>@endif
</div>

{{-- Schedule Meeting Modal --}}
<div x-show="showAdd" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showAdd = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))"><h3 class="text-sm font-bold text-white">Schedule Meeting</h3></div>
        <form method="POST" action="{{ route('admin.pta.meetings.store') }}" class="p-6 space-y-4">
            @csrf
            <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Title <span class="text-red-500">*</span></label><input type="text" name="title" required class="form-input w-full text-sm mt-1" placeholder="e.g. Term 1 General Meeting"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Type</label><select name="type" class="form-input w-full text-sm mt-1">@foreach(\App\Models\PtaMeeting::TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Venue</label><input type="text" name="venue" class="form-input w-full text-sm mt-1" placeholder="Assembly Hall"></div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Date <span class="text-red-500">*</span></label><input type="date" name="meeting_date" required class="form-input w-full text-sm mt-1"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Start</label><input type="time" name="start_time" required class="form-input w-full text-sm mt-1" value="14:00"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">End</label><input type="time" name="end_time" class="form-input w-full text-sm mt-1" value="16:00"></div>
            </div>
            <div class="flex gap-2"><button type="submit" class="flex-1 btn-primary py-2.5">Schedule</button><button type="button" @click="showAdd = false" class="px-4 py-2.5 text-sm text-gray-500 bg-gray-100 rounded-xl">Cancel</button></div>
        </form>
    </div>
</div>

</div>
@endsection
