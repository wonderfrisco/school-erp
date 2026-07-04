@extends('student.layout')
@section('page_title', 'Events')

@section('content')
@php
$typeConfig = [
    'academic'       => ['label'=>'Academic',      'dot'=>'bg-blue-500',   'badge'=>'bg-blue-100 text-blue-700',   'strip'=>'bg-blue-500'],
    'sports'         => ['label'=>'Sports',        'dot'=>'bg-orange-500', 'badge'=>'bg-orange-100 text-orange-700','strip'=>'bg-orange-500'],
    'cultural'       => ['label'=>'Cultural',      'dot'=>'bg-violet-500', 'badge'=>'bg-violet-100 text-violet-700','strip'=>'bg-violet-500'],
    'public_holiday' => ['label'=>'Public Holiday','dot'=>'bg-red-500',    'badge'=>'bg-red-100 text-red-700',     'strip'=>'bg-red-500'],
    'other'          => ['label'=>'Other',         'dot'=>'bg-gray-400',   'badge'=>'bg-gray-100 dark:bg-slate-700/50 text-gray-600 dark:text-slate-400',   'strip'=>'bg-gray-400'],
];
$monthNames = ['','January','February','March','April','May','June','July','August','September','October','November','December'];
@endphp

<div x-data="{
    activeEvent: null,
    modalOpen: false,
    open(e){ this.activeEvent = e; this.modalOpen = true; }
}">

    {{-- ── HEADER ── --}}
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">School Events</h1>
        <p class="text-sm text-gray-500 dark:text-slate-400 dark:text-gray-400 dark:text-slate-500 mt-0.5">All upcoming events and activities</p>
    </div>

    {{-- ── NEXT EVENT COUNTDOWN BANNER ── --}}
    @if($upcoming->count())
    @php $next = $upcoming->first(); $dLeft = today()->diffInDays($next->event_date, false); @endphp
    <div class="bg-gradient-to-br from-emerald-600 to-teal-500 rounded-2xl p-5 mb-5 text-white flex items-center justify-between gap-4">
        <div class="min-w-0">
            <p class="text-[11px] font-bold uppercase tracking-widest opacity-70 mb-0.5">Next Event</p>
            <p class="text-base font-extrabold leading-tight">{{ $next->title }}</p>
            <p class="text-xs opacity-75 mt-1">{{ $next->event_date->format('l, d F Y') }}</p>
        </div>
        <div class="text-right flex-shrink-0">
            @if($dLeft === 0)
            <p class="text-2xl font-extrabold">TODAY</p>
            @else
            <p class="text-4xl font-extrabold leading-none">{{ $dLeft }}</p>
            <p class="text-xs opacity-70 mt-0.5">{{ $dLeft === 1 ? 'day' : 'days' }} away</p>
            @endif
        </div>
    </div>
    @endif

    {{-- ── TWO-COLUMN LAYOUT ── --}}
    <div class="flex flex-col lg:flex-row gap-5">

        {{-- ── LEFT: Events list ── --}}
        <div class="flex-1 min-w-0 space-y-4">

            @if($upcoming->count())
            <h2 class="text-xs font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Upcoming</h2>

            @foreach($upcoming as $event)
            @php
                $cfg      = $typeConfig[$event->event_type] ?? $typeConfig['other'];
                $daysLeft = today()->diffInDays($event->event_date, false);
                $isToday  = $daysLeft === 0;
                $isTomorrow = $daysLeft === 1;
                $isSoon   = $daysLeft <= 7 && !$isToday && !$isTomorrow;
            @endphp
            <div class="bg-white dark:bg-slate-900 border rounded-2xl overflow-hidden cursor-pointer
                {{ $isToday ? 'border-emerald-300 dark:border-emerald-500/40 ring-1 ring-emerald-50' : 'border-gray-100 dark:border-slate-700/60 dark:border-white/5' }}
                hover:shadow-md transition-all"
                 @click="open({
                    title:   '{{ addslashes($event->title) }}',
                    date:    '{{ $event->event_date->format('l, d F Y') }}',
                    time:    '{{ $event->event_time ? \Carbon\Carbon::createFromFormat('H:i:s',$event->event_time)->format('g:i A') : '' }}',
                    type:    '{{ $cfg['label'] }}',
                    venue:   '{{ addslashes($event->venue ?? '') }}',
                    desc:    '{{ addslashes($event->description ?? '') }}',
                    days:    {{ $daysLeft }}
                 })">
                <div class="flex items-stretch">
                    <div class="w-14 flex-shrink-0 {{ $cfg['strip'] }} flex flex-col items-center justify-center py-3 text-white">
                        <span class="text-xl font-extrabold leading-none">{{ $event->event_date->format('d') }}</span>
                        <span class="text-[10px] font-bold uppercase tracking-wide opacity-80 mt-0.5">{{ $event->event_date->format('M') }}</span>
                    </div>
                    <div class="flex-1 px-4 py-3 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $event->title }}</p>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $cfg['badge'] }}">{{ $cfg['label'] }}</span>
                                    @if($event->venue)
                                    <span class="text-[10px] text-gray-400 dark:text-slate-500">📍 {{ $event->venue }}</span>
                                    @endif
                                    @if($event->event_time)
                                    <span class="text-[10px] text-gray-400 dark:text-slate-500">🕐 {{ \Carbon\Carbon::createFromFormat('H:i:s',$event->event_time)->format('g:i A') }}</span>
                                    @endif
                                </div>
                                @if($event->description)
                                <p class="text-xs text-gray-400 dark:text-slate-500 mt-1 line-clamp-1">{{ $event->description }}</p>
                                @endif
                            </div>
                            <div class="flex-shrink-0 text-right">
                                @if($isToday)
                                <span class="text-[11px] font-extrabold text-white bg-emerald-500 px-2 py-1 rounded-lg">TODAY</span>
                                @elseif($isTomorrow)
                                <span class="text-[11px] font-bold text-amber-700 bg-amber-100 px-2 py-1 rounded-lg">Tomorrow</span>
                                @elseif($isSoon)
                                <div>
                                    <p class="text-lg font-extrabold text-emerald-600 leading-none">{{ $daysLeft }}</p>
                                    <p class="text-[10px] text-gray-400 dark:text-slate-500">days left</p>
                                </div>
                                @else
                                <div>
                                    <p class="text-lg font-extrabold text-gray-300 leading-none">{{ $daysLeft }}</p>
                                    <p class="text-[10px] text-gray-300">days</p>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
            @else
            <div class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-700/60 dark:border-white/5 rounded-2xl px-5 py-12 text-center">
                <svg class="w-10 h-10 text-gray-200 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <p class="text-sm font-semibold text-gray-400 dark:text-slate-500">No upcoming events</p>
            </div>
            @endif

            {{-- Past --}}
            @if($past->count())
            <div>
                <h2 class="text-xs font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3">Past Events</h2>
                <div class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-700/60 dark:border-white/5 rounded-2xl overflow-hidden divide-y divide-gray-50 dark:divide-white/3">
                    @foreach($past as $event)
                    @php $cfg = $typeConfig[$event->event_type] ?? $typeConfig['other']; @endphp
                    <div class="flex items-center gap-3 px-4 py-3 opacity-60">
                        <div class="w-1.5 h-1.5 rounded-full {{ $cfg['dot'] }} flex-shrink-0"></div>
                        <span class="text-xs text-gray-400 dark:text-slate-500 w-20 flex-shrink-0 font-mono">{{ $event->event_date->format('d M Y') }}</span>
                        <span class="text-sm font-medium text-gray-600 dark:text-slate-400 dark:text-gray-400 dark:text-slate-500 flex-1 truncate">{{ $event->title }}</span>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $cfg['badge'] }} flex-shrink-0">{{ $cfg['label'] }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- ── RIGHT: Calendar (fixed width) ── --}}
        <div class="w-full lg:w-72 flex-shrink-0">
            <div class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-700/60 dark:border-white/5 rounded-2xl overflow-hidden sticky top-4">

                {{-- Month nav --}}
                <div class="flex items-center justify-between px-4 py-4 border-b border-gray-50 dark:border-white/5">
                    <a href="{{ route('student.events', ['month'=>$prevMonth->month,'year'=>$prevMonth->year]) }}"
                       class="w-7 h-7 flex items-center justify-center rounded-xl hover:bg-gray-100 dark:hover:bg-slate-700/60 dark:bg-slate-700/50 text-gray-400 dark:text-slate-500 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </a>
                    <div class="text-center">
                        <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $monthNames[$calMonth] }}</p>
                        <p class="text-xs text-gray-400 dark:text-slate-500">{{ $calYear }}</p>
                    </div>
                    <a href="{{ route('student.events', ['month'=>$nextMonth->month,'year'=>$nextMonth->year]) }}"
                       class="w-7 h-7 flex items-center justify-center rounded-xl hover:bg-gray-100 dark:hover:bg-slate-700/60 dark:bg-slate-700/50 text-gray-400 dark:text-slate-500 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>

                {{-- Day names --}}
                <div class="grid grid-cols-7 bg-gray-50 dark:bg-slate-800/30 dark:bg-white/2">
                    @foreach(['S','M','T','W','T','F','S'] as $dn)
                    <div class="text-center py-2 text-[10px] font-bold text-gray-400 dark:text-slate-500 uppercase">{{ $dn }}</div>
                    @endforeach
                </div>

                {{-- Calendar grid --}}
                <div class="grid grid-cols-7 gap-px bg-gray-100 dark:bg-slate-700/50 dark:bg-white/5 p-px">
                    @for($i = 0; $i < $startWeekday; $i++)
                    <div class="bg-white dark:bg-slate-900 h-9"></div>
                    @endfor

                    @for($day = 1; $day <= $daysInMonth; $day++)
                    @php
                        $dayEvents  = $calEvents->get($day, collect());
                        $isToday    = today()->year === $calYear && today()->month === $calMonth && today()->day === $day;
                        $hasEvents  = $dayEvents->count() > 0;
                        $dotColors  = $dayEvents->map(fn($e) => $typeConfig[$e->event_type]['dot'] ?? 'bg-gray-400')->unique()->take(3);
                    @endphp
                    <div class="bg-white dark:bg-slate-900 h-9 flex flex-col items-center justify-center relative
                        {{ $hasEvents && !$isToday ? 'cursor-pointer hover:bg-emerald-50 dark:hover:bg-white/3' : '' }}"
                         @if($hasEvents)
                         @click="open({
                            title: '{{ $dayEvents->count() > 1 ? $dayEvents->count().' Events' : addslashes($dayEvents->first()->title) }}',
                            date:  '{{ $day }} {{ $monthNames[$calMonth] }} {{ $calYear }}',
                            time:  '',
                            type:  '{{ $dayEvents->count() > 1 ? 'Multiple' : ($typeConfig[$dayEvents->first()->event_type]['label'] ?? '') }}',
                            venue: '{{ addslashes($dayEvents->first()->venue ?? '') }}',
                            desc:  '{{ $dayEvents->count() > 1 ? addslashes($dayEvents->pluck('title')->join(', ')) : addslashes($dayEvents->first()->description ?? '') }}',
                            days:  0
                         })"
                         @endif>
                        @if($isToday)
                        <div class="w-7 h-7 bg-emerald-500 rounded-full flex items-center justify-center">
                            <span class="text-[11px] font-bold text-white">{{ $day }}</span>
                        </div>
                        @else
                        <span class="text-[11px] {{ $hasEvents ? 'font-bold text-gray-900 dark:text-white' : 'text-gray-400 dark:text-slate-500 dark:text-gray-600' }}">{{ $day }}</span>
                        @endif
                        @if($hasEvents)
                        <div class="flex gap-0.5 absolute bottom-0.5">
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
                        <span class="text-[10px] text-gray-400 dark:text-slate-500 font-medium">{{ $cfg['label'] }}</span>
                    </div>
                    @endforeach
                </div>

                @if($calYear !== now()->year || $calMonth !== now()->month)
                <div class="px-4 pb-3">
                    <a href="{{ route('student.events') }}"
                       class="block text-center text-xs font-semibold text-emerald-600 border border-emerald-200 py-1.5 rounded-xl hover:bg-emerald-50 transition-colors">
                        Back to Today
                    </a>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── MODAL ── --}}
    <div x-show="modalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
         @keydown.escape.window="modalOpen=false">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl w-full max-w-sm" @click.stop>
            <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700/60 dark:border-white/8 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white" x-text="activeEvent?.title"></h3>
                <button @click="modalOpen=false" class="w-7 h-7 flex items-center justify-center rounded-full hover:bg-gray-100 dark:bg-slate-700/50 dark:hover:bg-white/5 text-gray-400 dark:text-slate-500">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-5 space-y-3">
                <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-slate-400 dark:text-gray-400 dark:text-slate-500">
                    <svg class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span x-text="activeEvent?.date"></span>
                </div>
                <template x-if="activeEvent?.time">
                <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-slate-400 dark:text-gray-400 dark:text-slate-500">
                    <svg class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span x-text="activeEvent?.time"></span>
                </div>
                </template>
                <template x-if="activeEvent?.venue">
                <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-slate-400 dark:text-gray-400 dark:text-slate-500">
                    <svg class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                    <span x-text="activeEvent?.venue"></span>
                </div>
                </template>
                <template x-if="activeEvent?.type">
                <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-slate-400 dark:text-gray-400 dark:text-slate-500">
                    <svg class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-5 5a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                    <span x-text="activeEvent?.type"></span>
                </div>
                </template>
                <template x-if="activeEvent?.desc">
                <p class="text-sm text-gray-500 dark:text-slate-400 dark:text-gray-400 dark:text-slate-500 leading-relaxed pt-3 border-t border-gray-50 dark:border-white/5" x-text="activeEvent?.desc"></p>
                </template>
                <template x-if="activeEvent?.days > 0">
                <div class="bg-emerald-50 dark:bg-emerald-500/10 rounded-xl px-4 py-3 text-center">
                    <span class="text-lg font-extrabold text-emerald-600 dark:text-emerald-400"
                          x-text="activeEvent.days === 1 ? 'Tomorrow' : activeEvent.days + ' days away'"></span>
                </div>
                </template>
            </div>
        </div>
    </div>

</div>
@endsection
