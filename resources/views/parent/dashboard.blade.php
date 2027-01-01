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
    'gray'   => ['border-gray-200 dark:border-slate-700/60 bg-gray-50',      'text-gray-700 dark:text-slate-300',    'text-gray-600 dark:text-slate-400'],
];
$hasRejected = $rejectedDocs->count() > 0;
$cardColor   = $hasRejected ? 'red' : $statusColor;
[$borderBg,$titleClr,$bodyClr] = $colorMap[$cardColor] ?? $colorMap['gray'];
@endphp

<div class="space-y-5 max-w-5xl">

    {{-- ── KPI TILES ── --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(160px, 1fr));gap:16px">
        {{-- Admission --}}
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 p-4 shadow-sm">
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
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 p-4 shadow-sm">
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
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 p-4 shadow-sm">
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
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">Avg Score</p>
                <div class="w-8 h-8 rounded-xl bg-amber-100 flex items-center justify-center">
                    <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900">{{ $avgScore !== null ? round($avgScore,1) : '—' }}</p>
            <p class="text-xs text-slate-400 mt-0.5">Current term</p>
        </div>

        {{-- Fee Balance --}}
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">Fee Balance</p>
                <div class="w-8 h-8 rounded-xl {{ $feeBalance > 0 ? 'bg-red-100' : 'bg-emerald-100' }} flex items-center justify-center">
                    <svg class="w-4 h-4 {{ $feeBalance > 0 ? 'text-red-600' : 'text-emerald-600' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold {{ $feeBalance > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $currency }} {{ number_format($feeBalance, 2) }}</p>
            <p class="text-xs text-slate-400 mt-0.5">{{ $feeBalance > 0 ? 'Outstanding' : 'Fully paid' }}</p>
        </div>

        {{-- PTA dues --}}
        @php $ptaOwedTile = (float) $ptaDues->sum(fn ($d) => $d->amount - $d->paid_amount); @endphp
        <a href="{{ route('parent.fees') }}#pta-dues" class="block bg-white dark:bg-slate-800/60 rounded-2xl border {{ $ptaOwedTile > 0 ? 'border-amber-200' : 'border-slate-100' }} p-4 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">PTA Dues</p>
                <div class="w-8 h-8 rounded-xl {{ $ptaOwedTile > 0 ? 'bg-amber-100' : 'bg-emerald-100' }} flex items-center justify-center">
                    <svg class="w-4 h-4 {{ $ptaOwedTile > 0 ? 'text-amber-600' : 'text-emerald-600' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold {{ $ptaOwedTile > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ $currency }} {{ number_format($ptaOwedTile, 2) }}</p>
            <p class="text-xs text-slate-400 mt-0.5">{{ $ptaOwedTile > 0 ? ($ptaCanPay ? 'Owed · Pay online' : 'Owed to the PTA') : 'All paid' }}</p>
        </a>

        {{-- Discipline --}}
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">Discipline</p>
                <div class="w-8 h-8 rounded-xl {{ $disciplineCount > 0 ? 'bg-orange-100' : 'bg-emerald-100' }} flex items-center justify-center">
                    <svg class="w-4 h-4 {{ $disciplineCount > 0 ? 'text-orange-600' : 'text-emerald-600' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900">{{ $disciplineCount }}</p>
            <p class="text-xs text-slate-400 mt-0.5">{{ $disciplineCount === 0 ? 'Clean record' : 'Record(s)' }}</p>
        </div>
    </div>

    @include('partials.pta-dues', ['ptaAudience' => 'parent', 'ptaFlash' => true])

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- ── LEFT col ── --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- Admission progress --}}
            <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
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

            {{-- Attendance & Fee Summary --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                {{-- Attendance Breakdown --}}
                <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-50">
                        <h3 class="text-sm font-bold text-slate-900">Attendance Breakdown</h3>
                    </div>
                    <div class="px-5 py-4">
                        @if($totalDays > 0)
                        <div style="display:flex;gap:8px;margin-bottom:12px">
                            @foreach([['Present', $presentDays, '#059669'], ['Absent', $absentDays, '#ef4444'], ['Late', $lateDays, '#f59e0b']] as [$label, $count, $color])
                            <div style="flex:1;text-align:center;padding:10px;border-radius:10px;background:#f9fafb">
                                <p style="font-size:20px;font-weight:900;color:{{ $color }}">{{ $count }}</p>
                                <p style="font-size:9px;font-weight:600;color:#9ca3af">{{ $label }}</p>
                            </div>
                            @endforeach
                        </div>
                        <div style="height:8px;background:#f3f4f6;border-radius:20px;overflow:hidden;display:flex">
                            @if($presentDays > 0)<div style="height:100%;background:#059669;width:{{ round($presentDays/$totalDays*100) }}%"></div>@endif
                            @if($lateDays > 0)<div style="height:100%;background:#f59e0b;width:{{ round($lateDays/$totalDays*100) }}%"></div>@endif
                            @if($absentDays > 0)<div style="height:100%;background:#ef4444;width:{{ round($absentDays/$totalDays*100) }}%"></div>@endif
                        </div>
                        <p style="font-size:10px;color:#9ca3af;margin-top:6px;text-align:center">{{ $totalDays }} school days recorded</p>
                        @else
                        <p style="font-size:12px;color:#9ca3af;text-align:center;padding:20px 0">No attendance data yet</p>
                        @endif
                    </div>
                </div>

                {{-- Fee Progress --}}
                <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-50">
                        <h3 class="text-sm font-bold text-slate-900">Fee Payment</h3>
                    </div>
                    <div class="px-5 py-4">
                        @if($totalFees > 0)
                        @php $paidPct = min(100, round($totalPaid / $totalFees * 100)); @endphp
                        <div style="text-align:center;margin-bottom:12px">
                            <p style="font-size:28px;font-weight:900;color:{{ $feeBalance > 0 ? '#ef4444' : '#059669' }}">{{ $paidPct }}%</p>
                            <p style="font-size:10px;color:#9ca3af">Payment progress</p>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:10px;color:#6b7280;margin-bottom:4px">
                            <span>{{ $currency }} {{ number_format($totalPaid, 2) }} paid</span>
                            <span>{{ $currency }} {{ number_format($totalFees, 2) }} total</span>
                        </div>
                        <div style="height:8px;background:#f3f4f6;border-radius:20px;overflow:hidden">
                            <div style="height:100%;border-radius:20px;background:{{ $feeBalance > 0 ? '#f59e0b' : '#059669' }};width:{{ $paidPct }}%;transition:width .5s"></div>
                        </div>
                        @if($feeBalance > 0)
                        <p style="font-size:11px;color:#ef4444;font-weight:600;margin-top:8px;text-align:center">{{ $currency }} {{ number_format($feeBalance, 2) }} outstanding</p>
                        @else
                        <p style="font-size:11px;color:#059669;font-weight:600;margin-top:8px;text-align:center">All fees paid</p>
                        @endif
                        @else
                        <p style="font-size:12px;color:#9ca3af;text-align:center;padding:20px 0">No fee schedule for this term</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Recent results --}}
            @if($recentGrades->count())
            <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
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
            <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3.5 border-b border-slate-50">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Upcoming Events</h3>
                    <a href="{{ route('parent.events') }}" class="text-xs text-emerald-600 font-semibold hover:underline">All →</a>
                </div>
                <div class="divide-y divide-slate-50">
                    @foreach($upcomingEvents as $ev)
                    @php $d = today()->diffInDays($ev->event_date, false); @endphp
                    <div class="flex items-center gap-3 px-4 py-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 flex flex-col items-center justify-center flex-shrink-0">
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
            <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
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

            {{-- Recent Discipline --}}
            @if($recentDiscipline->isNotEmpty())
            <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-4 py-3.5 border-b border-slate-50">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Recent Discipline</h3>
                </div>
                <div class="divide-y divide-slate-50">
                    @foreach($recentDiscipline as $dr)
                    <div class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded {{ $dr->severity === 'minor' ? 'bg-amber-50 text-amber-600' : ($dr->severity === 'moderate' ? 'bg-orange-50 text-orange-600' : 'bg-red-50 text-red-600') }}">{{ ucfirst($dr->severity) }}</span>
                            <span class="text-xs font-semibold text-slate-900 truncate">{{ $dr->offense?->name ?? 'Offense' }}</span>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-1">{{ $dr->incident_date?->format('d M Y') }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Quick Links --}}
            <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-4 py-3.5 border-b border-slate-50">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Quick Links</h3>
                </div>
                <div class="p-3 grid grid-cols-2 gap-2">
                    @foreach([
                        ['Results', route('parent.results'), '#3b82f6', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                        ['Attendance', route('parent.attendance'), '#8b5cf6', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                        ['Documents', route('parent.documents'), '#059669', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                        ['Health', route('parent.health'), '#ef4444', 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
                    ] as [$label, $url, $color, $path])
                    <a href="{{ $url }}" class="flex items-center gap-2 px-3 py-2.5 rounded-xl hover:bg-slate-50 transition-colors text-decoration-none" style="text-decoration:none">
                        <svg style="width:14px;height:14px;color:{{ $color }};flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                        <span class="text-xs font-semibold text-slate-700">{{ $label }}</span>
                    </a>
                    @endforeach
                </div>
            </div>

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
