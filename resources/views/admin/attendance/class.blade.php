@extends('layouts.app')
@section('page_title', 'Class Attendance Summary')

@section('breadcrumb')
    <a href="{{ route('admin.attendance.index') }}" class="hover:text-primary-600">Attendance</a>
    <span class="mx-2">/</span>
    <span>{{ $class->name }}</span>
@endsection

@section('content')
@php
    // Build per-student record map and a JSON payload for the drill-down panel
    $studentData = [];
    foreach ($students as $student) {
        $r = $records[$student->id] ?? collect();
        $studentData[$student->id] = [
            'name'    => $student->full_name,
            'index'   => $student->index_number ?? '',
            'records' => $r->sortByDesc('date')->map(fn($a) => [
                'date'   => $a->date?->format('D, d M Y'),
                'status' => $a->status,
                'notes'  => $a->notes ?? '',
            ])->values()->all(),
        ];
    }
@endphp
<div class="space-y-6" x-data="{
    panel: false,
    student: null,
    open(id) {
        this.student = students[id] ?? null;
        this.panel = !!this.student;
    }
}" x-init="students = @js($studentData)">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $class->name }} — Attendance Summary</h1>
            <p class="text-sm text-gray-500 mt-1">{{ $term->name }} &bull; {{ $totalDays }} school days</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.attendance.export') }}?class_id={{ $class->id }}&term_id={{ $term->id }}"
               class="btn-secondary text-xs">CSV Export</a>
            <a href="{{ route('admin.attendance.summary-pdf') }}?class_id={{ $class->id }}&term_id={{ $term->id }}"
               class="btn-primary text-xs">Export PDF</a>
            <a href="{{ route('admin.attendance.index') }}" class="btn-secondary text-xs">← Back</a>
        </div>
    </div>

    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Index No.</th>
                    <th class="text-center">Present</th>
                    <th class="text-center">Absent</th>
                    <th class="text-center">Late</th>
                    <th class="text-center">Excused</th>
                    <th class="text-center">Attendance %</th>
                    <th class="text-center w-20">Details</th>
                </tr>
            </thead>
            <tbody>
                @foreach($students as $student)
                @php
                    $r       = $records[$student->id] ?? collect();
                    $present = $r->where('status','present')->count();
                    $absent  = $r->where('status','absent')->count();
                    $late    = $r->where('status','late')->count();
                    $excused = $r->where('status','excused')->count();
                    $pct     = $totalDays > 0 ? round(($present/$totalDays)*100) : 0;
                    $atRisk  = $pct < 75 && $totalDays > 0;
                @endphp
                <tr class="{{ $atRisk ? 'bg-red-50/40 dark:bg-red-900/10' : '' }}">
                    <td>
                        <div class="flex items-center gap-2">
                            @if($atRisk)
                            <span title="Below 75% attendance" class="w-2 h-2 rounded-full bg-red-400 flex-shrink-0"></span>
                            @endif
                            <span class="font-medium">{{ $student->full_name }}</span>
                        </div>
                    </td>
                    <td class="font-mono text-xs">{{ $student->index_number }}</td>
                    <td class="text-center text-green-600 font-semibold">{{ $present }}</td>
                    <td class="text-center text-red-600 font-semibold">{{ $absent }}</td>
                    <td class="text-center text-yellow-600 font-semibold">{{ $late }}</td>
                    <td class="text-center text-blue-600 font-semibold">{{ $excused }}</td>
                    <td class="text-center">
                        <div class="flex items-center justify-center gap-2">
                            <div class="w-16 bg-gray-200 dark:bg-gray-700 rounded-full h-1.5">
                                <div class="{{ $pct >= 75 ? 'bg-green-500' : 'bg-red-500' }} h-1.5 rounded-full" style="width:{{ min(100,$pct) }}%"></div>
                            </div>
                            <span class="text-xs font-medium {{ $pct >= 75 ? 'text-green-600' : 'text-red-600' }}">{{ $pct }}%</span>
                        </div>
                    </td>
                    <td class="text-center">
                        <button @click="open({{ $student->id }})"
                                class="text-xs text-primary-600 dark:text-primary-400 hover:underline font-medium">
                            View →
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($students->count() > 0)
    <p class="text-xs text-gray-400">
        <span class="inline-block w-2 h-2 rounded-full bg-red-400 mr-1"></span>
        Students below 75% attendance are highlighted.
    </p>
    @endif

    {{-- Drill-down slide-over panel --}}
    <div x-show="panel" x-cloak
         class="fixed inset-0 z-50 flex"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        {{-- Backdrop --}}
        <div class="absolute inset-0 bg-black/40" @click="panel = false"></div>

        {{-- Panel --}}
        <div class="absolute right-0 top-0 bottom-0 w-full max-w-md bg-white dark:bg-gray-900 shadow-2xl flex flex-col"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="translate-x-full">

            {{-- Header --}}
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-white/10">
                <div>
                    <p class="font-bold text-gray-900 dark:text-white" x-text="student?.name"></p>
                    <p class="text-xs text-gray-400 font-mono mt-0.5" x-text="student?.index"></p>
                </div>
                <button @click="panel = false" class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-white/10">
                    <svg class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Records --}}
            <div class="flex-1 overflow-y-auto divide-y divide-gray-50 dark:divide-white/5">
                <template x-if="student && student.records.length === 0">
                    <div class="px-5 py-10 text-center text-sm text-gray-400">No records for this term.</div>
                </template>
                <template x-for="rec in student?.records ?? []" :key="rec.date">
                    <div class="flex items-center gap-4 px-5 py-3">
                        <span class="text-sm text-gray-600 dark:text-gray-400 w-36 flex-shrink-0" x-text="rec.date"></span>
                        <span class="flex-1 text-xs text-gray-400 italic" x-text="rec.notes"></span>
                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-full capitalize"
                              :class="{
                                  'bg-green-100 text-green-700': rec.status === 'present',
                                  'bg-red-100 text-red-700':    rec.status === 'absent',
                                  'bg-yellow-100 text-yellow-700': rec.status === 'late',
                                  'bg-blue-100 text-blue-700':  rec.status === 'excused',
                              }"
                              x-text="rec.status">
                        </span>
                    </div>
                </template>
            </div>
        </div>
    </div>

</div>
@endsection
