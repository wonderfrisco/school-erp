@extends('parent.layout')
@section('page_title','School Events')

@section('content')
@php
$typeConfig = [
    'academic'       => ['label'=>'Academic',      'dot'=>'bg-blue-500',   'badge'=>'bg-blue-100 text-blue-700',   'strip'=>'bg-blue-500'],
    'sports'         => ['label'=>'Sports',        'dot'=>'bg-orange-500', 'badge'=>'bg-orange-100 text-orange-700','strip'=>'bg-orange-500'],
    'cultural'       => ['label'=>'Cultural',      'dot'=>'bg-violet-500', 'badge'=>'bg-violet-100 text-violet-700','strip'=>'bg-violet-500'],
    'public_holiday' => ['label'=>'Holiday',       'dot'=>'bg-red-500',    'badge'=>'bg-red-100 text-red-700',     'strip'=>'bg-red-500'],
    'other'          => ['label'=>'Other',         'dot'=>'bg-gray-400',   'badge'=>'bg-gray-100 dark:bg-slate-700/50 text-gray-600 dark:text-slate-400',   'strip'=>'bg-gray-400'],
];
$monthNames = ['','January','February','March','April','May','June','July','August','September','October','November','December'];
$prevMonth  = \Carbon\Carbon::create($calYear,$calMonth,1)->subMonth();
$nextMonth  = \Carbon\Carbon::create($calYear,$calMonth,1)->addMonth();
@endphp

<div class="max-w-5xl space-y-5" x-data="{ activeEvent:null, modalOpen:false, open(e){this.activeEvent=e;this.modalOpen=true;} }">

    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">School Events</h1>
        <p class="text-sm text-slate-400 mt-0.5">Upcoming activities and school calendar</p>
    </div>

    {{-- Next event banner --}}
    @if($upcoming->count())
    @php $next=$upcoming->first(); $dl=today()->diffInDays($next->event_date,false); @endphp
    <div class="bg-gradient-to-br from-emerald-600 to-teal-500 rounded-2xl p-5 text-white flex items-center justify-between gap-4">
        <div class="min-w-0">
            <p class="text-[10px] font-bold opacity-70 uppercase tracking-widest mb-0.5">Next Event</p>
            <p class="text-base font-extrabold truncate">{{ $next->title }}</p>
            <p class="text-xs opacity-75 mt-0.5">{{ $next->event_date->format('l, d F Y') }}</p>
        </div>
        <div class="text-right flex-shrink-0">
            @if($dl===0)<p class="text-2xl font-extrabold">TODAY</p>
            @else<p class="text-4xl font-extrabold leading-none">{{ $dl }}</p><p class="text-xs opacity-70">{{ $dl===1?'day':'days' }} away</p>@endif
        </div>
    </div>
    @endif

    <div class="flex flex-col lg:flex-row gap-5">

        {{-- Events list --}}
        <div class="flex-1 min-w-0 space-y-3">
            @forelse($upcoming as $ev)
            @php $cfg=$typeConfig[$ev->event_type]??$typeConfig['other']; $dl=today()->diffInDays($ev->event_date,false); @endphp
            <div class="bg-white dark:bg-slate-800/60 border border-slate-100 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-all cursor-pointer"
                 @click="open({title:'{{ addslashes($ev->title) }}',date:'{{ $ev->event_date->format('d F Y') }}',time:'{{ $ev->event_time?\Carbon\Carbon::createFromFormat('H:i:s',$ev->event_time)->format('g:i A'):'' }}',type:'{{ $cfg['label'] }}',venue:'{{ addslashes($ev->venue??'') }}',desc:'{{ addslashes($ev->description??'') }}',days:{{ $dl }}})">
                <div class="flex items-stretch">
                    <div class="w-14 flex-shrink-0 {{ $cfg['strip'] }} flex flex-col items-center justify-center py-3 text-white">
                        <span class="text-xl font-extrabold leading-none">{{ $ev->event_date->format('d') }}</span>
                        <span class="text-[10px] font-bold uppercase opacity-80">{{ $ev->event_date->format('M') }}</span>
                    </div>
                    <div class="flex-1 px-4 py-3 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-bold text-slate-900">{{ $ev->title }}</p>
                                <div class="flex flex-wrap gap-1.5 mt-1">
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $cfg['badge'] }}">{{ $cfg['label'] }}</span>
                                    @if($ev->venue)<span class="text-[10px] text-slate-400">📍 {{ $ev->venue }}</span>@endif
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                @if($dl===0)<span class="text-[11px] font-extrabold text-white bg-emerald-500 px-2 py-1 rounded-lg">TODAY</span>
                                @elseif($dl===1)<span class="text-[11px] font-bold text-amber-700 bg-amber-100 px-2 py-1 rounded-lg">Tomorrow</span>
                                @elseif($dl<=7)<div><p class="text-lg font-extrabold text-emerald-600">{{ $dl }}</p><p class="text-[10px] text-slate-400">days left</p></div>
                                @else<div><p class="text-lg font-extrabold text-slate-300">{{ $dl }}</p><p class="text-[10px] text-slate-300">days</p></div>@endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="bg-white dark:bg-slate-800/60 border border-slate-100 rounded-2xl px-6 py-12 text-center shadow-sm">
                <p class="text-sm font-semibold text-slate-400">No upcoming events</p>
            </div>
            @endforelse

            {{-- Past --}}
            @if($past->count())
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest mt-4">Past Events</h3>
            <div class="bg-white dark:bg-slate-800/60 border border-slate-100 rounded-2xl overflow-hidden shadow-sm divide-y divide-slate-50">
                @foreach($past as $ev)
                @php $cfg=$typeConfig[$ev->event_type]??$typeConfig['other']; @endphp
                <div class="flex items-center gap-3 px-4 py-3 opacity-60">
                    <div class="w-1.5 h-1.5 rounded-full {{ $cfg['dot'] }}"></div>
                    <span class="text-xs font-mono text-slate-400 w-20">{{ $ev->event_date->format('d M Y') }}</span>
                    <span class="text-sm font-medium text-slate-600 flex-1 truncate">{{ $ev->title }}</span>
                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $cfg['badge'] }}">{{ $cfg['label'] }}</span>
                </div>
                @endforeach
            </div>
            @endif
        </div>

        {{-- Calendar --}}
        <div class="w-full lg:w-64 flex-shrink-0">
            <div class="bg-white dark:bg-slate-800/60 border border-slate-100 rounded-2xl overflow-hidden shadow-sm sticky top-4">
                <div class="flex items-center justify-between px-4 py-3.5 border-b border-slate-50">
                    <a href="{{ route('parent.events',['month'=>$prevMonth->month,'year'=>$prevMonth->year]) }}"
                       class="w-7 h-7 flex items-center justify-center rounded-xl hover:bg-slate-100 text-slate-400 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </a>
                    <div class="text-center">
                        <p class="text-sm font-bold text-slate-900">{{ $monthNames[$calMonth] }}</p>
                        <p class="text-xs text-slate-400">{{ $calYear }}</p>
                    </div>
                    <a href="{{ route('parent.events',['month'=>$nextMonth->month,'year'=>$nextMonth->year]) }}"
                       class="w-7 h-7 flex items-center justify-center rounded-xl hover:bg-slate-100 text-slate-400 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
                <div class="grid grid-cols-7 bg-slate-50">
                    @foreach(['S','M','T','W','T','F','S'] as $d)
                    <div class="text-center py-2 text-[10px] font-bold text-slate-400 uppercase">{{ $d }}</div>
                    @endforeach
                </div>
                <div class="grid grid-cols-7 gap-px bg-slate-100 p-px">
                    @for($i=0;$i<$startWeekday;$i++)<div class="bg-white h-9"></div>@endfor
                    @for($day=1;$day<=$daysInMonth;$day++)
                    @php
                        $dayEvs  = $calEvents->get($day, collect());
                        $isToday = today()->year===$calYear && today()->month===$calMonth && today()->day===$day;
                        $hasDots = $dayEvs->count()>0;
                        $dots    = $dayEvs->map(fn($e)=>$typeConfig[$e->event_type]['dot']??'bg-gray-400')->unique()->take(3);
                    @endphp
                    <div class="bg-white h-9 flex flex-col items-center justify-center relative {{ $hasDots&&!$isToday?'cursor-pointer hover:bg-emerald-50':'' }}"
                         @if($hasDots) @click="open({title:'{{ $dayEvs->count()>1?$dayEvs->count().' Events':addslashes($dayEvs->first()->title) }}',date:'{{ $day }} {{ $monthNames[$calMonth] }} {{ $calYear }}',time:'',type:'',venue:'',desc:'{{ $dayEvs->count()>1?addslashes($dayEvs->pluck('title')->join(', ')):'' }}',days:0})" @endif>
                        @if($isToday)
                        <div class="w-7 h-7 bg-emerald-500 rounded-full flex items-center justify-center">
                            <span class="text-[11px] font-bold text-white">{{ $day }}</span>
                        </div>
                        @else
                        <span class="text-[11px] {{ $hasDots?'font-bold text-slate-900':'text-slate-400' }}">{{ $day }}</span>
                        @endif
                        @if($hasDots)
                        <div class="flex gap-0.5 absolute bottom-0.5">
                            @foreach($dots as $dc)<div class="w-1 h-1 rounded-full {{ $isToday?'bg-white/70':$dc }}"></div>@endforeach
                        </div>
                        @endif
                    </div>
                    @endfor
                </div>
                <div class="px-4 py-2.5 border-t border-slate-50 flex flex-wrap gap-x-3 gap-y-1">
                    @foreach($typeConfig as $cfg)
                    <div class="flex items-center gap-1">
                        <div class="w-1.5 h-1.5 rounded-full {{ $cfg['dot'] }}"></div>
                        <span class="text-[10px] text-slate-400 font-medium">{{ $cfg['label'] }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Modal --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm" @keydown.escape.window="modalOpen=false">
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl shadow-2xl w-full max-w-sm" @click.stop>
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900" x-text="activeEvent?.title"></h3>
                <button @click="modalOpen=false" class="w-7 h-7 flex items-center justify-center rounded-full hover:bg-slate-100 text-slate-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-5 space-y-3">
                <div class="flex items-center gap-2 text-sm text-slate-600">
                    <svg class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span x-text="activeEvent?.date"></span>
                </div>
                <template x-if="activeEvent?.venue">
                <div class="flex items-center gap-2 text-sm text-slate-600">
                    <svg class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                    <span x-text="activeEvent?.venue"></span>
                </div>
                </template>
                <template x-if="activeEvent?.desc">
                <p class="text-sm text-slate-500 leading-relaxed pt-2 border-t border-slate-50" x-text="activeEvent?.desc"></p>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
