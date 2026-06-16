{{-- Entry Progress: Department Progress tab --}}
@include('admin.grades.partials.scope-notice')

<div class="card">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <input type="hidden" name="tab" value="departments">
        @if(!($scopeDeptId ?? false))
        <div class="flex-1 min-w-40">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-input w-full" onchange="this.form.submit()">
                <option value="">Select department</option>
                @foreach($departments ?? [] as $d)
                <option value="{{ $d->id }}" {{ ($deptId ?? null) == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        @else
        <input type="hidden" name="department_id" value="{{ $scopeDeptId }}">
        @endif
        <div class="flex-1 min-w-40">
            <label class="form-label">Academic Year</label>
            <select name="year_id" class="form-input w-full" onchange="this.form.submit()">
                <option value="">Select year</option>
                @foreach($years ?? [] as $y)
                <option value="{{ $y->id }}" {{ ($yearId ?? null) == $y->id ? 'selected' : '' }}>{{ $y->name }}</option>
                @endforeach
            </select>
        </div>
    </form>
</div>

@if(isset($overallStats) && $overallStats)
<div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
    @foreach([
        ['Avg Score',  ($overallStats['avg']       !== null ? $overallStats['avg'].'%'       : '—'), 'text-indigo-600 dark:text-indigo-400'],
        ['Pass Rate',  ($overallStats['pass_rate']  !== null ? $overallStats['pass_rate'].'%' : '—'), 'text-emerald-600 dark:text-emerald-400'],
        ['Entries',    number_format($overallStats['entries'] ?? 0), ''],
        ['Subjects',   $overallStats['subjects'] ?? 0, ''],
        ['Classes',    $overallStats['classes']  ?? 0, ''],
    ] as [$lbl, $val, $cls])
    <div class="card text-center py-4">
        <p class="text-2xl font-bold {{ $cls ?: 'text-gray-900 dark:text-white' }}">{{ $val }}</p>
        <p class="text-[10px] font-semibold text-gray-400 uppercase mt-0.5">{{ $lbl }}</p>
    </div>
    @endforeach
</div>
@endif

@if(isset($department) && $department && (isset($overallStats) || (isset($subjectRanking) && $subjectRanking?->isNotEmpty())))
{{-- Department context bar --}}
<div class="flex items-center gap-3 px-4 py-2.5 rounded-xl bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/20">
    <svg class="w-4 h-4 text-primary-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
    </svg>
    <span class="text-sm font-semibold text-primary-700 dark:text-primary-400">{{ $department->name }}</span>
    @if(isset($selectedYear))
    <span class="text-xs text-gray-500 dark:text-gray-400">— {{ $selectedYear->name }}</span>
    @endif
</div>
@endif

@if(isset($subjectRanking) && $subjectRanking && $subjectRanking->isNotEmpty())
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-white/5">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Subject Ranking &mdash; {{ $department->name ?? '' }}</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase w-8">#</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase">Subject</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase">Average</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase">Pass Rate</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase">Students</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @foreach($subjectRanking as $i => $sr)
                @php $aC = ($sr->average ?? 0) >= ($passMark ?? 50) ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-red-500 font-bold'; @endphp
                <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                    <td class="px-4 py-3 text-gray-400 text-xs">{{ $i + 1 }}</td>
                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $sr->subject->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-center {{ $aC }}">{{ $sr->average ?? '—' }}%</td>
                    <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-400">{{ $sr->pass_rate !== null ? round($sr->pass_rate, 1).'%' : '—' }}</td>
                    <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-400">{{ $sr->students ?? 0 }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@if(isset($classRanking) && $classRanking && $classRanking->isNotEmpty())
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-white/5">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Class Ranking &mdash; {{ $department->name ?? '' }}</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase w-8">#</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase">Class</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase">Average</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase">Pass Rate</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase">Students</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @foreach($classRanking as $i => $cr)
                @php $aC = ($cr->average ?? 0) >= ($passMark ?? 50) ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-red-500 font-bold'; @endphp
                <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                    <td class="px-4 py-3 text-gray-400 text-xs">{{ $i + 1 }}</td>
                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $cr->class?->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-center {{ $aC }}">{{ $cr->average ?? '—' }}%</td>
                    <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-400">{{ $cr->pass_rate !== null ? round($cr->pass_rate, 1).'%' : '—' }}</td>
                    <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-400">{{ $cr->students ?? 0 }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@if(!isset($department) || !$department)
<div class="card text-center py-14">
    <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
              d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
    </svg>
    <p class="text-sm text-gray-400">Select a department and academic year to view analytics.</p>
</div>
@endif
