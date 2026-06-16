@extends('layouts.app')
@section('page_title', 'Events')

@section('content')
@php
$typeConfig = [
    'academic'       => ['label'=>'Academic',      'dot'=>'bg-blue-500',   'badge'=>'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400',   'strip'=>'bg-blue-500'],
    'sports'         => ['label'=>'Sports',        'dot'=>'bg-orange-500', 'badge'=>'bg-orange-100 text-orange-700 dark:bg-orange-500/15 dark:text-orange-400','strip'=>'bg-orange-500'],
    'cultural'       => ['label'=>'Cultural',      'dot'=>'bg-violet-500', 'badge'=>'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-400','strip'=>'bg-violet-500'],
    'public_holiday' => ['label'=>'Public Holiday','dot'=>'bg-red-500',    'badge'=>'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400',         'strip'=>'bg-red-500'],
    'other'          => ['label'=>'Other',         'dot'=>'bg-gray-400',   'badge'=>'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400',          'strip'=>'bg-gray-400'],
];
$monthNames = ['','January','February','March','April','May','June','July','August','September','October','November','December'];
@endphp

<div class="space-y-6" x-data="{
    activeEvent: null,
    modalOpen: false,
    open(e){ this.activeEvent = e; this.modalOpen = true; }
}">

{{-- ── HEADER ── --}}
<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">School Events</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Manage and track all school events</p>
    </div>
    @can('manage_events')
    <a href="{{ route('admin.events.create') }}" class="btn-primary flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        New Event
    </a>
    @endcan
</div>

@if(session('success'))
<div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-emerald-700 dark:text-emerald-400 px-4 py-3 rounded-xl text-sm flex items-center gap-2">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    {{ session('success') }}
</div>
@endif

{{-- ── MAIN GRID: LIST + CALENDAR ── --}}
<div class="grid grid-cols-1 xl:grid-cols-5 gap-6">

    {{-- ── EVENTS LIST (left 3 cols) ── --}}
    <div class="xl:col-span-3 space-y-5">

        {{-- Upcoming --}}
        <div>
            <h2 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-3">
                Upcoming Events <span class="text-gray-300 dark:text-gray-600 font-normal">({{ $upcoming->count() }})</span>
            </h2>

            @forelse($upcoming as $event)
            @php
                $cfg      = $typeConfig[$event->event_type] ?? $typeConfig['other'];
                $daysLeft = today()->diffInDays($event->event_date, false);
                $isToday  = $daysLeft === 0;
                $isTomorrow = $daysLeft === 1;
                $isSoon   = $daysLeft <= 7;
            @endphp
            <div class="bg-white dark:bg-slate-900 border rounded-2xl overflow-hidden mb-3
                {{ $isToday ? 'border-emerald-300 dark:border-emerald-500/40 ring-1 ring-emerald-100 dark:ring-emerald-500/10' : 'border-gray-100 dark:border-white/5' }}
                hover:shadow-md transition-all cursor-pointer"
                 @click="open({
                    title:   '{{ addslashes($event->title) }}',
                    date:    '{{ $event->event_date->format('l, d F Y') }}',
                    time:    '{{ $event->event_time ? \Carbon\Carbon::createFromFormat('H:i:s',$event->event_time)->format('g:i A') : '' }}',
                    type:    '{{ $cfg['label'] }}',
                    audience:'{{ ucfirst($event->audience) }}',
                    venue:   '{{ addslashes($event->venue ?? '') }}',
                    desc:    '{{ addslashes(Str::limit($event->description ?? '',200)) }}',
                    days:    {{ $daysLeft }}
                 })">
                <div class="flex items-stretch">
                    {{-- Date strip --}}
                    <div class="w-16 flex-shrink-0 {{ $cfg['strip'] }} flex flex-col items-center justify-center py-4 text-white">
                        <span class="text-2xl font-extrabold leading-none">{{ $event->event_date->format('d') }}</span>
                        <span class="text-[10px] font-bold uppercase tracking-wide opacity-80 mt-0.5">{{ $event->event_date->format('M') }}</span>
                        <span class="text-[9px] opacity-70">{{ $event->event_date->format('Y') }}</span>
                    </div>

                    {{-- Content --}}
                    <div class="flex-1 px-4 py-3 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-gray-900 dark:text-white leading-tight">{{ $event->title }}</p>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $cfg['badge'] }}">{{ $cfg['label'] }}</span>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-white/5 text-gray-500 dark:text-gray-400 capitalize">{{ $event->audience }}</span>
                                    @if($event->venue)
                                    <span class="text-[10px] text-gray-400 flex items-center gap-0.5">
                                        <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                                        {{ $event->venue }}
                                    </span>
                                    @endif
                                    @if($event->event_time)
                                    <span class="text-[10px] text-gray-400 flex items-center gap-0.5">
                                        <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        {{ \Carbon\Carbon::createFromFormat('H:i:s',$event->event_time)->format('g:i A') }}
                                    </span>
                                    @endif
                                </div>
                                @if($event->description)
                                <p class="text-xs text-gray-400 mt-1.5 line-clamp-1">{{ $event->description }}</p>
                                @endif
                            </div>

                            {{-- Countdown --}}
                            <div class="flex-shrink-0 text-right">
                                @if($isToday)
                                <span class="text-[11px] font-extrabold text-white bg-emerald-500 px-2.5 py-1 rounded-lg block">TODAY</span>
                                @elseif($isTomorrow)
                                <span class="text-[11px] font-bold text-amber-700 dark:text-amber-400 bg-amber-100 dark:bg-amber-500/15 px-2.5 py-1 rounded-lg block">Tomorrow</span>
                                @elseif($isSoon)
                                <div>
                                    <p class="text-xl font-extrabold text-emerald-600 dark:text-emerald-400 leading-none">{{ $daysLeft }}</p>
                                    <p class="text-[10px] text-gray-400 font-medium">days left</p>
                                </div>
                                @else
                                <div>
                                    <p class="text-xl font-extrabold text-gray-300 dark:text-gray-600 leading-none">{{ $daysLeft }}</p>
                                    <p class="text-[10px] text-gray-300 dark:text-gray-600 font-medium">days</p>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Actions --}}
                    @can('manage_events')
                    <div class="flex flex-col gap-1 justify-center px-3 border-l border-gray-50 dark:border-white/5 flex-shrink-0" @click.stop>
                        <a href="{{ route('admin.events.edit', $event) }}"
                           class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-emerald-50 dark:hover:bg-emerald-500/10 text-gray-400 hover:text-emerald-600 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </a>
                        <form method="POST" action="{{ route('admin.events.destroy', $event) }}">
                            @csrf @method('DELETE')
                            <button type="button"
                                    onclick="swalSubmit(this, 'Delete Event', 'Delete &quot;{{ addslashes($event->title) }}&quot;? This cannot be undone.', 'Delete')"
                                    class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-red-50 dark:hover:bg-red-500/10 text-gray-400 hover:text-red-500 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                    @endcan
                </div>
            </div>
            @empty
            <div class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-white/5 rounded-2xl px-6 py-12 text-center">
                <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <p class="text-sm font-semibold text-gray-400">No upcoming events</p>
                @can('manage_events')
                <a href="{{ route('admin.events.create') }}" class="text-xs text-emerald-600 dark:text-emerald-400 hover:underline mt-1 inline-block">Create one →</a>
                @endcan
            </div>
            @endforelse
        </div>

        {{-- Past --}}
        @if($past->count())
        <div>
            <h2 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-3">Past Events</h2>
            <div class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-white/5 rounded-2xl overflow-hidden divide-y divide-gray-50 dark:divide-white/3">
                @foreach($past as $event)
                @php $cfg = $typeConfig[$event->event_type] ?? $typeConfig['other']; @endphp
                <div class="flex items-center gap-3 px-4 py-3 opacity-55 hover:opacity-80 transition-opacity">
                    <div class="w-1.5 h-1.5 rounded-full {{ $cfg['dot'] }} flex-shrink-0"></div>
                    <span class="text-xs font-mono text-gray-400 w-20 flex-shrink-0">{{ $event->event_date->format('d M Y') }}</span>
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-400 flex-1 truncate">{{ $event->title }}</span>
                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $cfg['badge'] }} flex-shrink-0">{{ $cfg['label'] }}</span>
                    @can('manage_events')
                    <form method="POST" action="{{ route('admin.events.destroy', $event) }}" class="flex-shrink-0">
                        @csrf @method('DELETE')
                        <button type="button"
                                onclick="swalSubmit(this, 'Delete Event', 'Delete &quot;{{ addslashes($event->title) }}&quot;? This cannot be undone.', 'Delete')"
                                class="text-gray-300 hover:text-red-500 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </form>
                    @endcan
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    {{-- ── CALENDAR (right 2 cols) ── --}}
    <div class="xl:col-span-2 space-y-4">

        {{-- Calendar card --}}
        <div class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-white/5 rounded-2xl overflow-hidden">

            {{-- Month nav --}}
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-50 dark:border-white/5">
                <a href="{{ route('admin.events.index', ['month'=>$prevMonth->month,'year'=>$prevMonth->year]) }}"
                   class="w-8 h-8 flex items-center justify-center rounded-xl hover:bg-gray-100 dark:hover:bg-white/5 text-gray-400 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </a>
                <div class="text-center">
                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $monthNames[$calMonth] }}</p>
                    <p class="text-xs text-gray-400">{{ $calYear }}</p>
                </div>
                <a href="{{ route('admin.events.index', ['month'=>$nextMonth->month,'year'=>$nextMonth->year]) }}"
                   class="w-8 h-8 flex items-center justify-center rounded-xl hover:bg-gray-100 dark:hover:bg-white/5 text-gray-400 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            {{-- Day headers --}}
            <div class="grid grid-cols-7 bg-gray-50 dark:bg-white/2">
                @foreach(['S','M','T','W','T','F','S'] as $d)
                <div class="text-center py-2 text-[10px] font-bold text-gray-400 dark:text-gray-600 uppercase">{{ $d }}</div>
                @endforeach
            </div>

            {{-- Grid --}}
            <div class="grid grid-cols-7 gap-px bg-gray-100 dark:bg-white/5 p-px">
                @for($i = 0; $i < $startWeekday; $i++)
                <div class="bg-white dark:bg-slate-900 h-10"></div>
                @endfor

                @for($day = 1; $day <= $daysInMonth; $day++)
                @php
                    $dayEvents    = $calEvents->get($day, collect());
                    $isToday      = today()->year === $calYear && today()->month === $calMonth && today()->day === $day;
                    $hasEvents    = $dayEvents->count() > 0;
                    $dotColors    = $dayEvents->map(fn($e) => $typeConfig[$e->event_type]['dot'] ?? 'bg-gray-400')->unique()->take(3);
                @endphp
                <div class="bg-white dark:bg-slate-900 h-10 flex flex-col items-center justify-center relative
                    {{ $isToday ? 'bg-emerald-500! text-white' : '' }}
                    {{ $hasEvents && !$isToday ? 'cursor-pointer hover:bg-emerald-50 dark:hover:bg-white/3' : '' }} transition-colors"
                     @if($hasEvents && !$isToday)
                     @click="open({
                        title:    '{{ $dayEvents->count() > 1 ? $dayEvents->count().' Events' : addslashes($dayEvents->first()->title) }}',
                        date:     '{{ sprintf('%d %s %d', $day, $monthNames[$calMonth], $calYear) }}',
                        time:     '',
                        type:     '{{ $dayEvents->count() > 1 ? 'Multiple' : ($typeConfig[$dayEvents->first()->event_type]['label'] ?? '') }}',
                        audience: '',
                        venue:    '{{ addslashes($dayEvents->first()->venue ?? '') }}',
                        desc:     '{{ $dayEvents->count() > 1 ? addslashes($dayEvents->pluck('title')->join(', ')) : addslashes(Str::limit($dayEvents->first()->description ?? '',120)) }}',
                        days:     0
                     })"
                     @endif>
                    @if($isToday)
                    <div class="w-7 h-7 bg-emerald-500 rounded-full flex items-center justify-center">
                        <span class="text-xs font-bold text-white">{{ $day }}</span>
                    </div>
                    @else
                    <span class="text-xs {{ $hasEvents ? 'font-bold text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-600' }}">{{ $day }}</span>
                    @endif
                    @if($hasEvents)
                    <div class="flex gap-0.5 mt-0.5 absolute bottom-1">
                        @foreach($dotColors as $dc)
                        <div class="w-1 h-1 rounded-full {{ $isToday ? 'bg-white/70' : $dc }}"></div>
                        @endforeach
                    </div>
                    @endif
                </div>
                @endfor
            </div>

            {{-- Legend --}}
            <div class="px-4 py-3 border-t border-gray-50 dark:border-white/5 flex flex-wrap gap-x-3 gap-y-1.5">
                @foreach($typeConfig as $cfg)
                <div class="flex items-center gap-1">
                    <div class="w-2 h-2 rounded-full {{ $cfg['dot'] }}"></div>
                    <span class="text-[10px] text-gray-400 font-medium">{{ $cfg['label'] }}</span>
                </div>
                @endforeach
            </div>

            @if($calYear !== now()->year || $calMonth !== now()->month)
            <div class="px-4 pb-3">
                <a href="{{ route('admin.events.index') }}"
                   class="block text-center text-xs font-semibold text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30 py-1.5 rounded-xl hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors">
                    Back to Today
                </a>
            </div>
            @endif
        </div>

        {{-- This month events list --}}
        @if($calEvents->count())
        <div class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-white/5 rounded-2xl overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-50 dark:border-white/5">
                <p class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest">
                    {{ $monthNames[$calMonth] }} {{ $calYear }}
                </p>
            </div>
            <div class="divide-y divide-gray-50 dark:divide-white/3">
                @foreach($calEvents->sortKeys() as $day => $dayEvs)
                @foreach($dayEvs as $ev)
                @php $cfg = $typeConfig[$ev->event_type] ?? $typeConfig['other']; @endphp
                <div class="flex items-center gap-3 px-4 py-2.5">
                    <div class="w-8 h-8 rounded-xl {{ $cfg['strip'] }} flex items-center justify-center flex-shrink-0">
                        <span class="text-xs font-bold text-white">{{ $day }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-gray-900 dark:text-white truncate">{{ $ev->title }}</p>
                        @if($ev->venue)<p class="text-[10px] text-gray-400 truncate">{{ $ev->venue }}</p>@endif
                    </div>
                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full {{ $cfg['badge'] }} flex-shrink-0">{{ $cfg['label'] }}</span>
                </div>
                @endforeach
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>

{{-- ── EVENT DETAIL MODAL ── --}}
<div x-show="modalOpen" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
     @keydown.escape.window="modalOpen=false">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl w-full max-w-md" @click.stop>
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/8 flex items-center justify-between">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white" x-text="activeEvent?.title"></h3>
            <button @click="modalOpen=false" class="w-7 h-7 flex items-center justify-center rounded-full hover:bg-gray-100 dark:hover:bg-white/5 text-gray-400">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="p-5 space-y-3">
            <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span x-text="activeEvent?.date"></span>
            </div>
            <template x-if="activeEvent?.time">
            <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span x-text="activeEvent?.time"></span>
            </div>
            </template>
            <template x-if="activeEvent?.venue">
            <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                <span x-text="activeEvent?.venue"></span>
            </div>
            </template>
            <template x-if="activeEvent?.audience">
            <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span x-text="'Audience: ' + activeEvent?.audience"></span>
            </div>
            </template>
            <template x-if="activeEvent?.desc">
            <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed pt-2 border-t border-gray-50 dark:border-white/5" x-text="activeEvent?.desc"></p>
            </template>
            <template x-if="activeEvent?.days > 0">
            <div class="bg-emerald-50 dark:bg-emerald-500/10 rounded-xl px-4 py-3 text-center">
                <span class="text-lg font-extrabold text-emerald-600 dark:text-emerald-400" x-text="activeEvent.days === 1 ? 'Tomorrow' : activeEvent.days + ' days away'"></span>
            </div>
            </template>
        </div>
    </div>
</div>

</div>
@endsection
