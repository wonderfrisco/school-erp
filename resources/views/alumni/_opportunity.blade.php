{{-- One opportunity card; used on the alumni and student portals. --}}
<div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/60 p-5" x-data="{ more: false }">
    <p class="text-[10px] font-bold text-emerald-600 uppercase tracking-wide">{{ $o->typeLabel() }}</p>
    <p class="text-sm font-bold text-slate-900 mt-0.5">{{ $o->title }}</p>
    <p class="text-xs text-slate-500">{{ $o->organisation }}@if($o->location) · {{ $o->location }}@endif
        @if($o->deadline) · <span class="font-semibold {{ $o->deadline->diffInDays(today(), true) <= 7 ? 'text-red-600' : '' }}">apply by {{ $o->deadline->format('d M Y') }}</span>@endif</p>
    <p class="text-sm text-slate-600 mt-2 whitespace-pre-line" :class="more ? '' : 'line-clamp-3'">{{ $o->description }}</p>
    <div x-show="more" x-cloak class="mt-2 space-y-1">
        @if($o->how_to_apply)<p class="text-xs font-semibold text-slate-700">How to apply</p><p class="text-sm text-slate-600 whitespace-pre-line">{{ $o->how_to_apply }}</p>@endif
    </div>
    <div class="flex items-center justify-between gap-3 mt-3">
        <p class="text-[11px] text-slate-400">Shared by {{ $o->posterLabel() }}</p>
        <div class="flex gap-3 items-center">
            <button type="button" @click="more = !more" class="text-xs font-semibold text-slate-500" x-text="more ? 'Less' : 'More'"></button>
            @if($o->apply_url)<a href="{{ $o->apply_url }}" target="_blank" rel="noopener noreferrer nofollow" class="text-xs font-semibold text-emerald-600 hover:underline">Apply →</a>@endif
        </div>
    </div>
</div>
