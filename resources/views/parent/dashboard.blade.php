@extends('parent.layout')
@section('page_title','Dashboard')

@section('content')
@php
$colorMap = [
    'green'  => ['border-emerald-200 bg-emerald-50','text-emerald-700','text-emerald-600'],
    'blue'   => ['border-blue-200 bg-blue-50',      'text-blue-700',    'text-blue-600'],
    'violet' => ['border-violet-200 bg-violet-50',  'text-violet-700',  'text-violet-600'],
    'amber'  => ['border-amber-200 bg-amber-50',    'text-amber-700',   'text-amber-600'],
    'red'    => ['border-red-200 bg-red-50',        'text-red-700',     'text-red-600'],
    'gray'   => ['border-gray-200 bg-gray-50',      'text-gray-700',    'text-gray-600'],
];
$hasRejected = $rejectedDocs->count() > 0;
$cardColor   = $hasRejected ? 'red' : $statusColor;
[$borderBg,$titleClr,$bodyClr] = $colorMap[$cardColor] ?? $colorMap['gray'];
@endphp

<div class="space-y-5 max-w-5xl">

    {{-- ── KPI TILES ── --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Admission --}}
        <div class="bg-white rounded-2xl border border-slate-100 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">Status</p>
                <div class="w-8 h-8 rounded-xl {{ $statusColor === 'green' ? 'bg-emerald-100' : 'bg-amber-100' }} flex items-center justify-center">
                    <svg class="w-4 h-4 {{ $statusColor === 'green' ? 'text-emerald-600' : 'text-amber-600' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="text-base font-extrabold text-slate-900">{{ $statusLabel }}</p>
            <p class="text-xs text-slate-400 mt-0.5">Admission</p>
        </div>

        {{-- Documents --}}
        <div class="bg-white rounded-2xl border border-slate-100 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">Docs</p>
                <div class="w-8 h-8 rounded-xl bg-blue-100 flex items-center justify-center">
                    <svg class="w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900">{{ $approvedCount }}<span class="text-sm font-medium text-slate-400">/{{ $documentTypes->count() }}</span></p>
            <p class="text-xs text-slate-400 mt-0.5">Approved</p>
        </div>

        {{-- Attendance --}}
        <div class="bg-white rounded-2xl border border-slate-100 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">Attendance</p>
                <div class="w-8 h-8 rounded-xl bg-violet-100 flex items-center justify-center">
                    <svg class="w-4 h-4 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900">{{ $attendancePct !== null ? $attendancePct.'%' : '—' }}</p>
            <p class="text-xs text-slate-400 mt-0.5">{{ $activeTerm?->name ?? 'This term' }}</p>
        </div>

        {{-- Average score --}}
        <div class="bg-white rounded-2xl border border-slate-100 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">Avg Score</p>
                <div class="w-8 h-8 rounded-xl bg-amber-100 flex items-center justify-center">
                    <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900">{{ $avgScore !== null ? round($avgScore,1) : '—' }}</p>
            <p class="text-xs text-slate-400 mt-0.5">Current term</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- ── LEFT col ── --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- Admission progress --}}
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-50">
                    <h3 class="text-sm font-bold text-slate-900">Admission Progress</h3>
                </div>
                <div class="px-5 py-4 border {{ $borderBg }} rounded-xl mx-4 my-3">
                    @if($hasRejected)
                        <p class="text-sm font-bold {{ $titleClr }}">⚠ Document(s) Rejected — Action Required</p>
                        <p class="text-xs {{ $bodyClr }} mt-1">Please ask your ward to re-upload the corrected documents via the student portal.</p>
                        <div class="mt-2 space-y-1.5">
                            @foreach($rejectedDocs as $rdoc)
                            <div class="bg-white/70 rounded-lg px-3 py-2">
                                <p class="text-xs font-bold text-red-700">{{ $rdoc->documentType?->name }}</p>
                                @if($rdoc->rejection_note)<p class="text-xs text-red-600 mt-0.5">{{ $rdoc->rejection_note }}</p>@endif
                            </div>
                            @endforeach
                        </div>
                    @elseif($student->admission_status === 'admitted')
                        <p class="text-sm font-bold {{ $titleClr }}">✓ Admission Confirmed!</p>
                        <p class="text-xs {{ $bodyClr }} mt-1">Your ward has been officially admitted to {{ $school?->name }}.</p>
                    @elseif($allApproved)
                        <p class="text-sm font-bold {{ $titleClr }}">All Documents Approved — Finalising</p>
                    @elseif(in_array($student->admission_status, ['form_completed','documents_uploaded']))
                        <p class="text-sm font-bold {{ $titleClr }}">Application Under Review</p>
                        <p class="text-xs {{ $bodyClr }} mt-1">Your ward's documents are being reviewed by the admissions office.</p>
                    @else
                        <p class="text-sm font-bold {{ $titleClr }}">Admission Not Yet Submitted</p>
                    @endif
                </div>

                {{-- Steps --}}
                <div class="px-5 pb-5">
                    <div class="flex items-center">
                        @foreach([['Account',1],['Submitted',2],['Approved',3],['Admitted',4]] as $i=>[$lbl,$val])
                        @php
                            $done   = $step > $i+1;
                            $active = $step === $i+1;
                            $isRej  = $hasRejected && $i===1;
                            $cc = $isRej ? 'bg-red-500 text-white' : ($done ? 'bg-emerald-500 text-white' : ($active ? 'bg-amber-400 text-white' : 'bg-slate-100 text-slate-400'));
                            $lc = $done ? 'bg-emerald-400' : 'bg-slate-200';
                        @endphp
                        <div class="flex items-center {{ $i<3 ? 'flex-1' : '' }}">
                            <div class="flex flex-col items-center">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold {{ $cc }}">
                                    @if($isRej)✕@elseif($done)<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>@else{{ $i+1 }}@endif
                                </div>
                                <span class="text-[10px] mt-1 {{ $done?'text-emerald-600':($active?'text-amber-600':'text-slate-400') }} font-medium">{{ $lbl }}</span>
                            </div>
                            @if($i<3)<div class="flex-1 h-0.5 mx-2 mb-4 rounded {{ $lc }}"></div>@endif
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Recent results --}}
            @if($recentGrades->count())
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-50">
                    <h3 class="text-sm font-bold text-slate-900">Recent Results</h3>
                    <a href="{{ route('parent.results') }}" class="text-xs text-emerald-600 font-semibold hover:underline">View all →</a>
                </div>
                <div class="divide-y divide-slate-50">
                    @foreach($recentGrades as $g)
                    @php
                        $score = $g->total_score ?? 0;
                        $grade = $score>=80?'A+':($score>=75?'A':($score>=70?'B+':($score>=65?'B':($score>=60?'C':($score>=50?'D':'F')))));
                        $clr   = $score>=70?'text-emerald-600 bg-emerald-50':($score>=50?'text-amber-600 bg-amber-50':'text-red-600 bg-red-50');
                    @endphp
                    <div class="flex items-center gap-3 px-5 py-3">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-slate-900 truncate">{{ $g->subject?->name ?? '—' }}</p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold px-2 py-0.5 rounded-lg {{ $clr }}">{{ $grade }}</span>
                            <p class="text-xs text-slate-400 mt-0.5">{{ $score }}/100</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- ── RIGHT col ── --}}
        <div class="space-y-5">

            {{-- Upcoming events --}}
            @if($upcomingEvents->count())
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3.5 border-b border-slate-50">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Upcoming Events</h3>
                    <a href="{{ route('parent.events') }}" class="text-xs text-emerald-600 font-semibold hover:underline">All →</a>
                </div>
                <div class="divide-y divide-slate-50">
                    @foreach($upcomingEvents as $ev)
                    @php $d = today()->diffInDays($ev->event_date, false); @endphp
                    <div class="flex items-center gap-3 px-4 py-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 flex flex-col items-center justify-center flex-shrink-0">
                            <p class="text-sm font-extrabold text-emerald-600 leading-none">{{ $ev->event_date->format('d') }}</p>
                            <p class="text-[9px] text-emerald-500 font-bold uppercase">{{ $ev->event_date->format('M') }}</p>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-slate-900 truncate">{{ $ev->title }}</p>
                            <p class="text-[10px] text-slate-400">{{ $d === 0 ? 'Today' : ($d===1?'Tomorrow':"In {$d} days") }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Recent notifications --}}
            @if($notifications->count())
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3.5 border-b border-slate-50">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Notifications</h3>
                    <a href="{{ route('parent.notifications') }}" class="text-xs text-emerald-600 font-semibold hover:underline">All →</a>
                </div>
                <div class="divide-y divide-slate-50">
                    @foreach($notifications as $n)
                    <div class="px-4 py-3">
                        <p class="text-xs font-bold text-slate-900 truncate">{{ $n->title }}</p>
                        <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-2 leading-relaxed">{{ $n->content }}</p>
                        <p class="text-[10px] text-slate-300 mt-1">{{ $n->published_at->diffForHumans() }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Ward quick info --}}
            <div class="bg-gradient-to-br from-emerald-600 to-teal-500 rounded-2xl p-4 text-white">
                <p class="text-[10px] font-bold opacity-70 uppercase tracking-widest mb-2">Ward Info</p>
                @foreach([
                    ['Class',   $student->class?->name ?? '—'],
                    ['Program', $student->program?->name ?? '—'],
                    ['House',   $student->house?->name ?? 'Unassigned'],
                ] as [$l,$v])
                <div class="flex justify-between text-xs py-1 border-b border-white/10 last:border-0">
                    <span class="opacity-70">{{ $l }}</span>
                    <span class="font-semibold">{{ $v }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
