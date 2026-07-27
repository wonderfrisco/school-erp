@extends('student.layout')
@section('page_title', 'My Dashboard')

@section('content')
    @php $isPendingBoarder = $student->status === 'Boarding' && $student->is_full; @endphp
    <div class="space-y-6">

        {{-- Welcome banner --}}
        <div class="bg-gradient-to-r from-green-600 to-emerald-700 rounded-2xl p-6 text-white">
            <p class="text-green-100 text-sm">Welcome back</p>
            <h2 class="text-2xl font-bold mt-1">{{ $student->full_name }}</h2>
            <div class="flex flex-wrap gap-3 mt-3 text-sm">
                <span class="bg-white/20 px-3 py-1 rounded-full">{{ $student->index_number }}</span>
                <span class="bg-white/20 px-3 py-1 rounded-full">{{ $student->class?->name }}</span>
                @if($student->stream)
                <span class="bg-white/20 px-3 py-1 rounded-full">{{ $student->stream->name }}</span>
                @endif
                <span class="inline-flex items-center gap-1.5 bg-white/20 px-3 py-1 rounded-full">
                    {{ $student->status }}
                    @if($isPendingBoarder)
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-amber-400 text-white">(Pending)</span>
                    @endif
                </span>
            </div>
        </div>

        {{-- ── BOARDING FACILITY FULL NOTICE ── --}}
        @if($isPendingBoarder)
        <div class="border-2 border-gray-800 dark:border-gray-300 bg-white dark:bg-gray-900 rounded-2xl overflow-hidden">
            <div class="px-5 py-4 text-center">
                <p class="text-sm font-bold uppercase underline tracking-wide text-gray-900 dark:text-white">Very Important Notice</p>
            </div>
            <div class="h-1.5 bg-gray-900 dark:bg-gray-200"></div>
            <div class="px-5 py-4 space-y-3">
                <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed">
                    We wish to inform you that the <strong>BOARDING FACILITY</strong> is currently <strong>full</strong>.
                    Consequently, you are required to <strong>commute from home</strong> until you are officially notified to report to the boarding house.
                </p>
                <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed">
                    We sincerely regret any inconvenience this may cause and appreciate your patience and understanding.
                </p>
            </div>
        </div>
        @endif

        {{-- ── ADMISSION PROGRESS CARD ── --}}
        @if(!in_array($student->admission_status, ['admitted']))
        @php
            $status      = $student->admission_status;
            $hasRejected = isset($rejectedDocs) && $rejectedDocs->count() > 0;
            $allApproved = $allDocsApproved ?? false;
            $submitted   = in_array($status, ['form_completed', 'documents_uploaded']);

            if ($hasRejected) {
                $cardColor  = 'border-red-200 bg-red-50 dark:border-red-500/20 dark:bg-red-500/5';
                $iconColor  = 'text-red-500';
                $titleColor = 'text-red-800 dark:text-red-300';
                $bodyColor  = 'text-red-700 dark:text-red-400';
                $step = 2;
            } elseif ($allApproved) {
                $cardColor  = 'border-emerald-200 bg-emerald-50 dark:border-emerald-500/20 dark:bg-emerald-500/5';
                $iconColor  = 'text-emerald-500';
                $titleColor = 'text-emerald-800 dark:text-emerald-300';
                $bodyColor  = 'text-emerald-700 dark:text-emerald-400';
                $step = 3;
            } elseif ($submitted) {
                $cardColor  = 'border-blue-200 bg-blue-50 dark:border-blue-500/20 dark:bg-blue-500/5';
                $iconColor  = 'text-blue-500';
                $titleColor = 'text-blue-800 dark:text-blue-300';
                $bodyColor  = 'text-blue-700 dark:text-blue-400';
                $step = 2;
            } else {
                $cardColor  = 'border-amber-200 bg-amber-50 dark:border-amber-500/20 dark:bg-amber-500/5';
                $iconColor  = 'text-amber-500';
                $titleColor = 'text-amber-800 dark:text-amber-300';
                $bodyColor  = 'text-amber-700 dark:text-amber-400';
                $step = 1;
            }
        @endphp

        <div class="border {{ $cardColor }} rounded-2xl overflow-hidden">
            <div class="px-5 py-4 flex items-start justify-between gap-3">
                <div class="flex items-start gap-3 flex-1">
                    <div class="flex-shrink-0 mt-0.5">
                        @if($hasRejected)
                        <svg class="w-5 h-5 {{ $iconColor }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
                        @elseif($allApproved)
                        <svg class="w-5 h-5 {{ $iconColor }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        @elseif($submitted)
                        <svg class="w-5 h-5 {{ $iconColor }}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/></svg>
                        @else
                        <svg class="w-5 h-5 {{ $iconColor }}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        @endif
                    </div>
                    <div class="flex-1">
                        @if($hasRejected)
                        <p class="text-sm font-bold {{ $titleColor }}">Document(s) Rejected — Action Required</p>
                        <p class="text-sm {{ $bodyColor }} mt-1">The admissions office has rejected {{ $rejectedDocs->count() === 1 ? 'one of your documents' : $rejectedDocs->count().' of your documents' }}. Please review and re-upload the corrected file(s).</p>
                        <div class="mt-3 space-y-2">
                            @foreach($rejectedDocs as $rdoc)
                            <div class="bg-white/60 dark:bg-black/10 rounded-xl px-3 py-2.5 flex items-start gap-2">
                                <svg class="w-3.5 h-3.5 text-red-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                <div>
                                    <p class="text-xs font-bold text-red-700 dark:text-red-400">{{ $rdoc->documentType?->name ?? 'Document' }}</p>
                                    @if($rdoc->rejection_note)<p class="text-xs text-red-600 dark:text-red-400 mt-0.5">Reason: {{ $rdoc->rejection_note }}</p>@endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @elseif($allApproved)
                        <p class="text-sm font-bold {{ $titleColor }}">All Documents Approved!</p>
                        <p class="text-sm {{ $bodyColor }} mt-1">All {{ $approvedCount }} required document(s) have been reviewed and approved. Your admission is being finalised.</p>
                        @elseif($submitted)
                        <p class="text-sm font-bold {{ $titleColor }}">Form Submitted — Awaiting Document Review</p>
                        <p class="text-sm {{ $bodyColor }} mt-1">Your admission form and documents have been submitted. The admissions office is reviewing them — you'll be notified once a decision is made.</p>
                        @else
                        <p class="text-sm font-bold {{ $titleColor }}">Complete &amp; Submit Your Admission Form</p>
                        <p class="text-sm {{ $bodyColor }} mt-1">Please fill in your personal details and upload all required documents to submit your admission application.</p>
                        @endif
                    </div>
                </div>
                @if($hasRejected)
                <a href="{{ route('student.documents') }}" class="flex-shrink-0 text-xs font-bold text-white bg-red-500 hover:bg-red-600 px-3 py-1.5 rounded-xl transition-colors whitespace-nowrap">Re-upload →</a>
                @elseif(!$submitted)
                <a href="{{ route('student.admission-form') }}" class="flex-shrink-0 text-xs font-bold text-white bg-amber-500 hover:bg-amber-600 px-3 py-1.5 rounded-xl transition-colors whitespace-nowrap">Start Form →</a>
                @endif
            </div>

            {{-- Progress stepper --}}
            <div class="px-5 pb-5">
                <div class="flex items-center gap-0">
                    @foreach([['Account Created',1],['Form Submitted',2],['Docs Approved',3],['Admitted',4]] as $i => [$stepLabel,$stepVal])
                    @php
                        $done       = $step > $i + 1;
                        $active     = $step === $i + 1;
                        $isRejected = $hasRejected && $i === 1;
                        $circleCls  = $isRejected
                            ? 'bg-red-500 text-white ring-2 ring-red-200 dark:ring-red-500/30'
                            : ($done ? 'bg-emerald-500 text-white' : ($active ? 'bg-amber-400 text-white ring-2 ring-amber-100 dark:ring-amber-500/20' : 'bg-white dark:bg-slate-800 text-gray-400 dark:text-slate-500 border-2 border-gray-200 dark:border-white/10'));
                        $lineCls    = $done ? 'bg-emerald-400' : 'bg-gray-200 dark:bg-white/10';
                    @endphp
                    <div class="flex items-center {{ $i < 3 ? 'flex-1' : '' }}">
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-all {{ $circleCls }}">
                                @if($isRejected)<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                @elseif($done)<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                @else{{ $i + 1 }}@endif
                            </div>
                            <span class="text-[10px] font-medium mt-1.5 whitespace-nowrap {{ $isRejected ? 'text-red-600 dark:text-red-400' : ($done ? 'text-emerald-600 dark:text-emerald-400' : ($active ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400 dark:text-slate-600')) }}">
                                {{ $stepLabel }}
                            </span>
                        </div>
                        @if($i < 3)<div class="flex-1 h-0.5 mx-2 mb-5 rounded {{ $lineCls }} transition-all"></div>@endif
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        @else
        {{-- Admitted banner — visible for 30 days after admission --}}
        @if($student->admitted_at && $student->admitted_at->diffInDays(now()) <= 30)
        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-500/30 rounded-2xl p-5 flex items-center gap-4">
            <div class="w-12 h-12 bg-green-100 dark:bg-green-800/40 rounded-full flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            </div>
            <div>
                <p class="font-semibold text-green-800 dark:text-green-300">You are fully admitted!</p>
                <p class="text-sm text-green-700 dark:text-green-400">Welcome to {{ current_school()?->name }}. Your admission is confirmed.</p>
            </div>
        </div>
        @endif
        @endif

        {{-- Stats row --}}
        @php
            $presentCount    = $attendanceSummary->get('present', 0);
            $totalAttendance = $attendanceSummary->sum();
            $attendancePct   = $totalAttendance > 0 ? round(($presentCount / $totalAttendance) * 100) : 0;
        @endphp
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-800/60 rounded-xl border border-gray-200 dark:border-slate-700/60 p-4 text-center">
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $recentGrades->count() }}</p>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Subjects This Term</p>
            </div>
            <div class="bg-white dark:bg-slate-800/60 rounded-xl border border-gray-200 dark:border-slate-700/60 p-4 text-center">
                <p class="text-2xl font-bold {{ $attendancePct >= 75 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">{{ $attendancePct }}%</p>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Attendance</p>
            </div>
            <div class="bg-white dark:bg-slate-800/60 rounded-xl border border-gray-200 dark:border-slate-700/60 p-4 text-center">
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $uploadedDocs->count() }}/{{ $documentTypes->count() }}</p>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Documents</p>
            </div>
            <div class="bg-white dark:bg-slate-800/60 rounded-xl border border-gray-200 dark:border-slate-700/60 p-4 text-center">
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $openElections->count() }}</p>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Open Elections</p>
            </div>
        </div>

        {{-- ── Planner widget ── --}}
        @if($upcomingTasks->count() || $overdueCount > 0)
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Upcoming Tasks</h3>
                <a href="{{ route('student.planner') }}" class="text-xs text-emerald-600 dark:text-emerald-400 font-medium hover:underline">View Planner →</a>
            </div>
            @if($overdueCount > 0)
            <div class="px-5 py-2.5 bg-red-50 dark:bg-red-900/20 border-b border-red-100 dark:border-red-500/20 text-xs text-red-700 dark:text-red-400 font-medium">
                {{ $overdueCount }} overdue {{ Str::plural('task', $overdueCount) }} — check your planner!
            </div>
            @endif
            <div class="divide-y divide-gray-50 dark:divide-slate-700/50">
                @foreach($upcomingTasks as $task)
                <div class="px-5 py-3 flex items-center gap-3">
                    <form method="POST" action="{{ route('student.planner.tasks.toggle', $task) }}" class="flex-shrink-0">
                        @csrf @method('PATCH')
                        <button type="submit" class="w-4 h-4 rounded-full border-2 border-gray-300 dark:border-slate-600 hover:border-emerald-400 transition-colors flex-shrink-0"></button>
                    </form>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm text-gray-700 dark:text-slate-300 truncate">{{ $task->title }}</p>
                        @if($task->due_date)
                        <p class="text-xs {{ $task->isOverdue() ? 'text-red-500 dark:text-red-400' : 'text-gray-400 dark:text-slate-500' }}">
                            {{ $task->isOverdue() ? 'Overdue: ' : '' }}{{ $task->due_date->format('d M') }}{{ $task->subject ? ' · '.$task->subject->name : '' }}
                        </p>
                        @endif
                    </div>
                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full flex-shrink-0 {{ $task->priorityBadge() }}">
                        {{ ucfirst($task->priority) }}
                    </span>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Recent Grades --}}
            <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">My Grades @if($activeTerm) — {{ $activeTerm->name }}@endif</h3>
                </div>
                @if($recentGrades->count())
                <div class="divide-y divide-gray-50 dark:divide-slate-700/50">
                    @foreach($recentGrades->take(6) as $grade)
                    <div class="px-5 py-3 flex items-center justify-between">
                        <span class="text-sm text-gray-700 dark:text-slate-300">{{ $grade->subject?->name }}</span>
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $grade->total_score }}/100</span>
                            <span class="text-xs px-2 py-0.5 rounded-full font-bold
                                {{ in_array($grade->grade, ['A1','B2','B3']) ? 'bg-green-100 dark:bg-green-900/40 text-green-800 dark:text-green-300' : (in_array($grade->grade, ['C4','C5','C6']) ? 'bg-blue-100 dark:bg-blue-900/40 text-blue-800 dark:text-blue-300' : (in_array($grade->grade, ['D7','E8']) ? 'bg-yellow-100 dark:bg-yellow-900/40 text-yellow-800 dark:text-yellow-300' : 'bg-red-100 dark:bg-red-900/40 text-red-800 dark:text-red-300')) }}">
                                {{ $grade->grade }}
                            </span>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="p-6 text-center text-gray-400 dark:text-slate-500 text-sm">No grades recorded yet for this term.</div>
                @endif
            </div>

            {{-- Announcements + Elections --}}
            <div class="space-y-4">
                {{-- Open Elections --}}
                @if($openElections->count())
                <div class="bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-500/30 rounded-2xl p-4">
                    <h3 class="text-sm font-semibold text-purple-800 dark:text-purple-300 mb-2">🗳 Open Elections</h3>
                    @foreach($openElections as $vote)
                    <a href="{{ route('student.voting.show', $vote) }}"
                       class="flex items-center justify-between p-2 bg-white dark:bg-slate-800 rounded-lg mt-2 hover:shadow-sm transition-shadow">
                        <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $vote->name }}</span>
                        <span class="text-xs text-purple-600 dark:text-purple-400 font-medium">Vote Now →</span>
                    </a>
                    @endforeach
                </div>
                @endif

                {{-- Announcements --}}
                <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700/60">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Announcements</h3>
                    </div>
                    @if($announcements->count())
                    <div class="divide-y divide-gray-50 dark:divide-slate-700/50">
                        @foreach($announcements as $ann)
                        <div class="px-5 py-3">
                            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $ann->title }}</p>
                            <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">{{ $ann->published_at?->format('d/m/Y') }}</p>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="p-6 text-center text-gray-400 dark:text-slate-500 text-sm">No announcements at this time.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
