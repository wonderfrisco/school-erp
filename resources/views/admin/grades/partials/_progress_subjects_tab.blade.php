{{-- Entry Progress: Subject Progress tab --}}
@include('admin.grades.partials.scope-notice')

<div class="card">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <input type="hidden" name="tab" value="subjects">
        @if(!($scopeDeptId ?? false))
        <div class="flex-1 min-w-40">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-input w-full" onchange="this.form.submit()">
                <option value="">All Departments</option>
                @foreach($departments ?? [] as $d)
                <option value="{{ $d->id }}" {{ ($deptId ?? null) == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        @else
        <input type="hidden" name="department_id" value="{{ $scopeDeptId }}">
        @endif
        <div class="flex-1 min-w-40">
            <label class="form-label">Term</label>
            <select name="term_id" class="form-input w-full" onchange="this.form.submit()">
                <option value="">Select term</option>
                @foreach($terms ?? [] as $t)
                <option value="{{ $t->id }}" {{ ($termId ?? null) == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-40">
            <label class="form-label">Year</label>
            <select name="year_id" class="form-input w-full" onchange="this.form.submit()">
                <option value="">Select year</option>
                @foreach($years ?? [] as $y)
                <option value="{{ $y->id }}" {{ ($yearId ?? null) == $y->id ? 'selected' : '' }}>{{ $y->name }}</option>
                @endforeach
            </select>
        </div>
        <div><button type="submit" class="btn-primary text-sm">View</button></div>
    </form>
</div>

@if(isset($subjectStats) && $subjectStats->isNotEmpty())
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-white/5 flex items-center justify-between">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white">
            {{ $department->name ?? '' }} &mdash; {{ $selectedTerm->name ?? '' }}
        </h2>
        <span class="text-xs text-gray-400">{{ $subjectStats->count() }} subjects</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase">Subject</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase">Students</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase">Average</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase">Pass Rate</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase">High / Low</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase">Trend</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @foreach($subjectStats as $ss)
                @php
                    $avg    = $ss['avg'];
                    $pr     = $ss['pass_rate'];
                    $pm     = $passMark ?? 50;
                    $avgCls = $avg === null ? 'text-gray-400' : ($avg >= $pm ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-red-500 font-bold');
                    $prCls  = $pr  === null ? 'text-gray-400' : ($pr  >= 50 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500');
                @endphp
                <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $ss['subject']->name }}</td>
                    <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-400">{{ $ss['total'] ?: '—' }}</td>
                    <td class="px-4 py-3 text-center {{ $avgCls }}">{{ $avg !== null ? $avg.'%' : '—' }}</td>
                    <td class="px-4 py-3 text-center {{ $prCls }}">{{ $pr !== null ? $pr.'%' : '—' }}</td>
                    <td class="px-4 py-3 text-center text-gray-500 dark:text-gray-400">{{ $ss['highest'] ?? '—' }} / {{ $ss['lowest'] ?? '—' }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($ss['trend'] === 'up')    <span class="text-emerald-500 font-bold">&uarr;</span>
                        @elseif($ss['trend'] === 'down') <span class="text-red-500 font-bold">&darr;</span>
                        @elseif($ss['trend'] === 'stable') <span class="text-gray-400">&harr;</span>
                        @else <span class="text-gray-300">—</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@else
<div class="card text-center py-14">
    <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
    </svg>
    <p class="text-sm text-gray-400">Select a department and term to view subject performance.</p>
</div>
@endif
