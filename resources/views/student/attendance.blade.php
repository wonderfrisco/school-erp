@extends('student.layout')
@section('page_title', 'My Attendance')

@section('content')
<div class="space-y-6">

    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">My Attendance</h1>
        <form method="GET">
            <select name="term_id" class="text-sm border border-gray-200 dark:border-slate-700/60 rounded-lg px-3 py-1.5" onchange="this.form.submit()">
                @foreach($terms as $t)
                <option value="{{ $t->id }}" {{ $selectedTerm?->id == $t->id ? 'selected' : '' }}>
                    {{ $t->name }} — {{ $t->academicYear?->name }}
                </option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- Summary ring stats --}}
    @if($summary)
    @php
        $present  = $summary['present']  ?? 0;
        $absent   = $summary['absent']   ?? 0;
        $late     = $summary['late']     ?? 0;
        $excused  = $summary['excused']  ?? 0;
        $total    = $present + $absent + $late + $excused;
        $pct      = $total > 0 ? round(($present / $total) * 100) : 0;
        $pctColor = $pct >= 75 ? 'text-green-600' : ($pct >= 50 ? 'text-yellow-600' : 'text-red-600');
        $borderColor = $pct >= 75 ? 'border-green-400' : ($pct >= 50 ? 'border-yellow-400' : 'border-red-400');
    @endphp
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4 text-center col-span-2 md:col-span-1">
            <div class="relative w-24 h-24 mx-auto mb-2">
                <svg class="w-24 h-24 -rotate-90" viewBox="0 0 36 36">
                    <circle cx="18" cy="18" r="15.9" fill="none" stroke="#e5e7eb" stroke-width="3"/>
                    <circle cx="18" cy="18" r="15.9" fill="none"
                        stroke="{{ $pct >= 75 ? '#10b981' : ($pct >= 50 ? '#f59e0b' : '#ef4444') }}"
                        stroke-width="3"
                        stroke-dasharray="{{ $pct }} {{ 100 - $pct }}"
                        stroke-linecap="round"/>
                </svg>
                <div class="absolute inset-0 flex items-center justify-center">
                    <span class="text-xl font-bold {{ $pctColor }}">{{ $pct }}%</span>
                </div>
            </div>
            <p class="text-xs text-gray-500 dark:text-slate-400">Attendance Rate</p>
            @if($pct < 75)
            <p class="text-xs text-red-500 mt-1 font-medium">⚠ Below 75% threshold</p>
            @endif
        </div>

        @foreach([
            ['Present',  $present,  'green'],
            ['Absent',   $absent,   'red'],
            ['Late',     $late,     'yellow'],
            ['Excused',  $excused,  'blue'],
        ] as [$label, $count, $color])
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4 text-center">
            <p class="text-2xl font-bold text-{{ $color }}-600">{{ $count }}</p>
            <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">{{ $label }}</p>
            @if($total > 0)
            <p class="text-xs text-gray-400 dark:text-slate-500">{{ round(($count/$total)*100) }}%</p>
            @endif
        </div>
        @endforeach
    </div>

    {{-- Daily log --}}
    @if($records->count())
    @php
        $logRecords = $records->sortByDesc('date')->map(fn($r) => [
            'date'   => $r->date?->format('D, d M Y'),
            'status' => $r->status,
            'notes'  => $r->notes ?? '',
        ])->values()->all();
    @endphp
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden"
         x-data="{ filter: '', records: @js($logRecords),
             get filtered() { return this.records.filter(r =>
                 (!this.filter || r.status === this.filter)
             ); }
         }">
        <div class="px-4 py-3 bg-gray-50 dark:bg-slate-800/30 border-b border-gray-200 dark:border-slate-700/60 flex items-center justify-between gap-3">
            <h2 class="text-sm font-semibold text-gray-700 dark:text-slate-300">Daily Record</h2>
            <div class="flex gap-1.5">
                @foreach([''=>'All','present'=>'Present','absent'=>'Absent','late'=>'Late','excused'=>'Excused'] as $val => $lbl)
                <button @click="filter = '{{ $val }}'"
                        :class="filter === '{{ $val }}' ? 'bg-gray-800 text-white' : 'bg-white text-gray-500 dark:text-slate-400 border border-gray-200 dark:border-slate-700/60'"
                        class="text-xs px-2.5 py-1 rounded-full font-medium transition-colors">{{ $lbl }}</button>
                @endforeach
            </div>
        </div>
        <div class="divide-y divide-gray-100 dark:divide-slate-700/50 max-h-96 overflow-y-auto">
            <template x-if="filtered.length === 0">
                <div class="px-4 py-6 text-center text-sm text-gray-400 dark:text-slate-500">No records match the filter.</div>
            </template>
            <template x-for="rec in filtered" :key="rec.date">
                <div class="flex items-center justify-between px-4 py-3">
                    <div class="flex items-center gap-3">
                        <div class="w-2 h-2 rounded-full flex-shrink-0"
                             :class="{ 'bg-green-500': rec.status==='present', 'bg-red-500': rec.status==='absent', 'bg-yellow-500': rec.status==='late', 'bg-blue-500': rec.status==='excused' }"></div>
                        <span class="text-sm text-gray-700 dark:text-slate-300" x-text="rec.date"></span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs text-gray-400 dark:text-slate-500 italic" x-show="rec.notes" x-text="rec.notes"></span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium capitalize"
                              :class="{
                                  'bg-green-100 text-green-800 dark:text-green-300':  rec.status==='present',
                                  'bg-red-100 text-red-800':      rec.status==='absent',
                                  'bg-yellow-100 text-yellow-800':rec.status==='late',
                                  'bg-blue-100 text-blue-800':    rec.status==='excused',
                              }"
                              x-text="rec.status"></span>
                    </div>
                </div>
            </template>
        </div>
        <div class="px-4 py-2 border-t border-gray-100 dark:border-slate-700/60 text-xs text-gray-400 dark:text-slate-500" x-text="`Showing ${filtered.length} of ${records.length} records`"></div>
    </div>
    @endif

    @else
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-10 text-center text-gray-400 dark:text-slate-500">
        <p class="text-sm">No attendance records for this term.</p>
    </div>
    @endif
</div>
@endsection
