{{--
    Subject card partial.
    Props: $sd    (subject data array: subject, classes, enrolled, entered, pending, pct, teachers_done, teachers_pending)
           $labels (role-aware labels array: done, pending)
--}}
@php
    $spColor = $sd['pct'] >= 100 ? 'emerald' : ($sd['pct'] >= 50 ? 'amber' : 'red');
    $borderL = $sd['pct'] === 100 ? 'border-l-emerald-400'
             : ($sd['pct'] === 0   ? 'border-l-red-400'
             : 'border-l-amber-400');

    // Separate maps so we can tell done (entered > 0) from pending (entered = 0) per class
    $teachersDoneByClass    = collect($sd['teachers_done']    ?? [])->keyBy(fn($e) => $e['class']->id);
    $teachersPendingByClass = collect($sd['teachers_pending'] ?? [])->keyBy(fn($e) => $e['class']->id);
@endphp
<div x-data="{ open: {{ ($autoOpen ?? false) ? 'true' : 'false' }} }"
     @expand-all.window="open = true"
     @collapse-all.window="open = false"
     class="card overflow-hidden p-0 border-l-[3px] {{ $borderL }}">

    {{-- ── Subject header (click to expand) ── --}}
    <button @click="open = !open"
            class="w-full flex flex-wrap items-center gap-4 px-6 py-4 text-left transition-colors"
            :class="open
                ? 'bg-gray-50 dark:bg-white/[0.03] border-b border-gray-100 dark:border-white/5'
                : 'hover:bg-gray-50/60 dark:hover:bg-white/[0.02]'">
        <div class="flex items-center gap-3 flex-1 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-primary-100 dark:bg-primary-500/20
                        flex items-center justify-center text-xs font-bold
                        text-primary-700 dark:text-primary-300 flex-shrink-0">
                {{ $sd['subject']->code ?? strtoupper(substr($sd['subject']->name, 0, 2)) }}
            </div>
            <div class="min-w-0">
                <p class="font-bold text-gray-900 dark:text-white text-sm leading-tight">{{ $sd['subject']->name }}</p>
                @if($sd['subject']->department)
                <p class="text-[10px] text-gray-400 mt-0.5">{{ $sd['subject']->department->name }}</p>
                @endif
            </div>
        </div>
        <div class="flex items-center gap-4 flex-shrink-0">
            <div class="text-right hidden sm:block">
                <p class="text-xs font-semibold text-{{ $spColor }}-600 dark:text-{{ $spColor }}-400">
                    {{ $sd['entered'] }} / {{ $sd['enrolled'] }} grades recorded
                </p>
                <p class="text-[10px] text-gray-400 mt-0.5">{{ $sd['pending'] }} still pending</p>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-28 h-2.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                    <div class="h-full rounded-full bg-{{ $spColor }}-500" style="width:{{ $sd['pct'] }}%"></div>
                </div>
                <span class="text-sm font-extrabold text-{{ $spColor }}-600 dark:text-{{ $spColor }}-400 w-10 text-right">
                    {{ $sd['pct'] }}%
                </span>
            </div>
        </div>
        <svg :class="open ? 'rotate-90' : ''"
             class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform duration-150 ml-auto"
             fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
    </button>

    {{-- ── Body: unified class + teacher table ── --}}
    <div x-show="open" x-collapse>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50/60 dark:bg-white/[0.02]">
                        <th class="px-5 py-2.5 text-left text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Class</th>
                        <th class="px-4 py-2.5 text-center text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Students</th>
                        <th class="px-4 py-2.5 text-center text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Entered</th>
                        <th class="px-4 py-2.5 text-center text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Pending</th>
                        <th class="px-4 py-2.5 text-left text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Progress</th>
                        <th class="px-4 py-2.5 text-center text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-2.5 text-left text-[10px] font-semibold text-gray-400 uppercase tracking-wider border-l border-gray-100 dark:border-white/5">Teacher</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @forelse($sd['classes'] as $cr)
                    @php
                        $crColor = $cr['status'] === 'complete' ? 'emerald' : ($cr['status'] === 'partial' ? 'amber' : 'red');
                        $teDone  = isset($teachersDoneByClass[$cr['class']->id]);
                        $te      = $teachersDoneByClass[$cr['class']->id]
                                ?? $teachersPendingByClass[$cr['class']->id]
                                ?? null;
                    @endphp
                    <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">

                        {{-- Class name --}}
                        <td class="px-5 py-3 font-medium text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $cr['class']->name }}</td>

                        {{-- Students --}}
                        <td class="px-4 py-3 text-center text-gray-500 dark:text-gray-400">{{ $cr['enrolled'] }}</td>

                        {{-- Entered --}}
                        <td class="px-4 py-3 text-center font-semibold text-emerald-600 dark:text-emerald-400">{{ $cr['entered'] }}</td>

                        {{-- Pending --}}
                        <td class="px-4 py-3 text-center font-semibold {{ $cr['pending'] > 0 ? 'text-red-500' : 'text-gray-300 dark:text-gray-600' }}">
                            {{ $cr['pending'] }}
                        </td>

                        {{-- Progress bar --}}
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-1.5">
                                <div class="w-16 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden flex-shrink-0">
                                    <div class="h-full rounded-full bg-{{ $crColor }}-500" style="width:{{ $cr['pct'] }}%"></div>
                                </div>
                                <span class="text-[10px] font-bold text-{{ $crColor }}-600 dark:text-{{ $crColor }}-400">{{ $cr['pct'] }}%</span>
                            </div>
                        </td>

                        {{-- Status pill --}}
                        <td class="px-4 py-3 text-center">
                            @if($cr['status'] === 'complete')
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">Done</span>
                            @elseif($cr['status'] === 'partial')
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">Partial</span>
                            @else
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">None</span>
                            @endif
                        </td>

                        {{-- Teacher (aligned in same row) --}}
                        <td class="px-5 py-3 border-l border-gray-100 dark:border-white/5">
                            @if($te)
                            <div class="flex items-center gap-2 min-w-0">
                                {{-- Avatar --}}
                                <div class="w-6 h-6 rounded-full flex items-center justify-center text-[9px] font-bold flex-shrink-0
                                            {{ $teDone
                                                ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400'
                                                : 'bg-red-100 dark:bg-red-500/20 text-red-600 dark:text-red-400' }}">
                                    {{ $te['staff'] ? ($te['staff']->initials ?? substr($te['staff']->full_name, 0, 1)) : '?' }}
                                </div>
                                {{-- Name --}}
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 truncate leading-tight">
                                        {{ $te['staff']?->full_name ?? 'No teacher assigned' }}
                                    </p>
                                    @if($teDone && $te['last_entry'])
                                    <p class="text-[9px] text-emerald-500 dark:text-emerald-400 mt-0.5">
                                        {{ \Carbon\Carbon::parse($te['last_entry'])->diffForHumans() }}
                                    </p>
                                    @elseif(!$teDone)
                                    <p class="text-[9px] text-red-500 mt-0.5">{{ $te['enrolled'] }} pending</p>
                                    @endif
                                </div>
                                {{-- Remind button --}}
                                @if(!$teDone && !empty($te['staff']?->phone_number))
                                @can('send_sms')
                                <form method="POST" action="{{ route('admin.grades.subject-entry-status.remind') }}" class="flex-shrink-0">
                                    @csrf
                                    <input type="hidden" name="staff_ids[]" value="{{ $te['staff']->id }}">
                                    <input type="hidden" name="term_id"     value="{{ $termId ?? '' }}">
                                    <input type="hidden" name="year_id"     value="{{ $yearId ?? '' }}">
                                    <input type="hidden"
                                           name="pending_combos[{{ $te['staff']->id }}][]"
                                           value="{{ $te['subject']->name . ' · ' . $te['class']->name }}">
                                    <button type="submit"
                                            class="text-[9px] font-bold text-primary-600 dark:text-primary-400 hover:underline leading-none"
                                            title="Send SMS reminder to {{ $te['staff']->full_name }}">
                                        Remind
                                    </button>
                                </form>
                                @endcan
                                @endif
                            </div>
                            @else
                            {{-- No teacher assigned --}}
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-full bg-gray-100 dark:bg-white/10 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                </div>
                                <span class="text-[10px] text-gray-400 italic">Not assigned</span>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-5 text-center text-xs text-gray-400">No classes assigned</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div> {{-- end x-show body --}}
</div>
