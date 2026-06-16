@extends('layouts.app')
@section('page_title','Grade Analytics')

@section('content')
@php
$gradeColors = [
    'A1'=>['hex'=>'#059669','badge'=>'text-emerald-700 bg-emerald-100 dark:bg-emerald-500/20 dark:text-emerald-300'],
    'B2'=>['hex'=>'#3b82f6','badge'=>'text-blue-700 bg-blue-100 dark:bg-blue-500/20 dark:text-blue-300'],
    'B3'=>['hex'=>'#60a5fa','badge'=>'text-blue-600 bg-blue-50 dark:bg-blue-500/15 dark:text-blue-300'],
    'C4'=>['hex'=>'#f59e0b','badge'=>'text-amber-700 bg-amber-100 dark:bg-amber-500/20 dark:text-amber-300'],
    'C5'=>['hex'=>'#fbbf24','badge'=>'text-amber-600 bg-amber-50 dark:bg-amber-500/15 dark:text-amber-300'],
    'C6'=>['hex'=>'#fde68a','badge'=>'text-yellow-700 bg-yellow-50 dark:bg-yellow-500/15 dark:text-yellow-300'],
    'D7'=>['hex'=>'#f97316','badge'=>'text-orange-700 bg-orange-100 dark:bg-orange-500/20 dark:text-orange-300'],
    'E8'=>['hex'=>'#fb923c','badge'=>'text-orange-600 bg-orange-50 dark:bg-orange-500/15 dark:text-orange-300'],
    'F9'=>['hex'=>'#ef4444','badge'=>'text-red-700 bg-red-100 dark:bg-red-500/20 dark:text-red-300'],
];
$total       = $gradeDist->sum();
$passGrades  = ['A1','B2','B3','C4','C5','C6'];
$passCount   = $gradeDist->filter(fn($c,$g) => in_array($g, $passGrades))->sum();
$failCount   = $gradeDist->filter(fn($c,$g) => !in_array($g, $passGrades))->sum();
$passRate    = $total > 0 ? round($passCount / $total * 100, 1) : 0;
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Grade Analytics</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                @if(!empty($scopeClassId)){{ $classes->first()?->name }} ·
                @elseif(!empty($scopeDeptId))Your department ·
                @endif
                {{ $selectedTerm ? $selectedTerm->name.' · '.$selectedYear?->name : 'All terms' }}
            </p>
        </div>
        <a href="{{ route('admin.grades.index') }}"
           class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-white/5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/10 transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back
        </a>
    </div>

    @include('admin.grades.partials.scope-notice')

    {{-- Filters --}}
    @php
        $analyticsTermsByYear = $terms->groupBy('academic_year_id')
            ->map(fn($g) => $g->map(fn($t) => ['id' => $t->id, 'name' => $t->name])->values())
            ->toArray();
    @endphp
    <div class="card">
        <form method="GET" class="flex flex-wrap gap-4 items-end">
            <div>
                <label class="form-label">Academic Year</label>
                <select name="year_id" id="analyticsYearSel" class="form-input"
                        onchange="this.form.submit()">
                    @foreach($years as $y)
                    <option value="{{ $y->id }}" {{ $yearId==$y->id?'selected':'' }}>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Term</label>
                <select name="term_id" id="analyticsTermSel" class="form-input" onchange="this.form.submit()">
                    <option value="">All terms</option>
                    @foreach($terms as $t)
                    <option value="{{ $t->id }}"
                            data-year="{{ $t->academic_year_id }}"
                            {{ $termId==$t->id?'selected':'' }}>
                        {{ $t->name }}
                    </option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    @php $termsByYear = $analyticsTermsByYear; $bandMap = []; @endphp
    @include('admin.grades.partials._filter-utils')
    <script>filterUtils.updateTerms('analyticsYearSel', 'analyticsTermSel');</script>

    {{-- ── KPI strip ── --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @php
        $kpis = [
            ['Total Grades', number_format($total), 'text-gray-900 dark:text-white', 'bg-gray-50 dark:bg-white/5', 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ['Pass Rate', $passRate.'%', $passRate>=50?'text-emerald-600 dark:text-emerald-400':'text-red-500', 'bg-emerald-50 dark:bg-emerald-500/10', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['Avg Score', $subjectAverages->isNotEmpty() ? round($subjectAverages->avg('average'),1).'%' : '—', 'text-blue-600 dark:text-blue-400', 'bg-blue-50 dark:bg-blue-500/10', 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6'],
            ['Top Score', $topStudents->isNotEmpty() ? round($topStudents->first()->average,1).'%' : '—', 'text-violet-600 dark:text-violet-400', 'bg-violet-50 dark:bg-violet-500/10', 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z'],
        ];
        @endphp
        @foreach($kpis as [$lbl, $val, $valCls, $bg, $icon])
        <div class="rounded-2xl {{ $bg }} border border-gray-100 dark:border-white/8 p-4 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-white/60 dark:bg-black/20 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 {{ $valCls }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
                </svg>
            </div>
            <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">{{ $lbl }}</p>
                <p class="text-2xl font-black {{ $valCls }} tabular-nums mt-0.5">{{ $val }}</p>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Row 1: Grade Distribution doughnut + Top Students ── --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Grade Distribution — bar + doughnut --}}
        <div class="card">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Grade Distribution</h3>
                <div class="flex gap-1 p-0.5 rounded-lg bg-gray-100 dark:bg-white/8 text-xs font-semibold">
                    <button onclick="switchGradeView('bar')" id="gradeBarBtn"
                            class="px-2.5 py-1 rounded-md transition-all bg-white dark:bg-white/15 text-gray-700 dark:text-gray-200 shadow-sm">Bars</button>
                    <button onclick="switchGradeView('donut')" id="gradeDonutBtn"
                            class="px-2.5 py-1 rounded-md transition-all text-gray-400">Donut</button>
                </div>
            </div>
            {{-- Bar view --}}
            <div id="gradeBarView" class="space-y-2">
                @foreach($gradeDist as $grade => $count)
                @php $pct = $total > 0 ? round($count/$total*100,1) : 0; @endphp
                <div class="flex items-center gap-3">
                    <span class="text-[11px] font-bold w-7 text-center px-1 py-0.5 rounded {{ $gradeColors[$grade]['badge'] ?? 'bg-gray-100 text-gray-600' }}">{{ $grade }}</span>
                    <div class="flex-1 h-4 bg-gray-100 dark:bg-white/5 rounded-full overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-700"
                             style="width:{{ $pct }}%; background:{{ $gradeColors[$grade]['hex'] ?? '#9ca3af' }}"></div>
                    </div>
                    <span class="text-xs text-gray-700 dark:text-gray-300 w-8 text-right font-bold tabular-nums">{{ $count }}</span>
                    <span class="text-xs text-gray-400 w-10 text-right tabular-nums">{{ $pct }}%</span>
                </div>
                @endforeach
            </div>
            {{-- Donut view --}}
            <div id="gradeDonutView" style="display:none" class="flex items-center justify-center gap-6 flex-wrap">
                <div style="position:relative;width:180px;height:180px;flex-shrink:0">
                    <canvas id="gradeDonutChart"></canvas>
                    <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center">
                        <div style="font-size:1.5rem;font-weight:900;color:{{ $passRate>=50?'#059669':'#ef4444' }}">{{ $passRate }}%</div>
                        <div style="font-size:.65rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em">Pass</div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-x-5 gap-y-1.5">
                    @foreach($gradeDist as $grade => $count)
                    @php $pct = $total > 0 ? round($count/$total*100,1) : 0; @endphp
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-sm flex-shrink-0" style="background:{{ $gradeColors[$grade]['hex'] ?? '#9ca3af' }}"></span>
                        <span class="text-xs text-gray-600 dark:text-gray-400">{{ $grade }}</span>
                        <span class="text-xs font-bold text-gray-800 dark:text-gray-200 ml-1">{{ $pct }}%</span>
                    </div>
                    @endforeach
                </div>
            </div>
            {{-- Pass/Fail summary --}}
            <div class="mt-4 pt-4 border-t border-gray-100 dark:border-white/5 flex items-center gap-4">
                <div class="flex-1 bg-gray-100 dark:bg-white/8 rounded-full h-2 overflow-hidden">
                    <div class="h-full bg-emerald-500 rounded-full" style="width:{{ $passRate }}%"></div>
                </div>
                <span class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold whitespace-nowrap">{{ $passCount }} passed</span>
                <span class="text-xs text-red-500 font-semibold whitespace-nowrap">{{ $failCount }} failed</span>
            </div>
        </div>

        {{-- Top 10 Students --}}
        <div class="card p-0 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-white/5 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Top 10 Students</h3>
                <span class="text-xs text-gray-400">by average score</span>
            </div>
            <div class="divide-y divide-gray-50 dark:divide-white/[0.03]">
                @forelse($topStudents as $i => $row)
                @php
                    $avg = round($row->average, 1);
                    $medal = match($i) { 0=>'🥇', 1=>'🥈', 2=>'🥉', default=>'' };
                @endphp
                <div class="flex items-center gap-3 px-5 py-2.5 hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                    <span class="text-sm font-black w-7 text-center {{ $i<3?'':'text-gray-400' }}">
                        {{ $medal ?: $i+1 }}
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $row->student?->full_name }}</p>
                        <p class="text-[11px] text-gray-400">{{ $row->student?->class?->name }}</p>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <span class="text-sm font-extrabold {{ $avg>=70?'text-emerald-600 dark:text-emerald-400':($avg>=50?'text-amber-600 dark:text-amber-400':'text-red-500') }}">{{ $avg }}%</span>
                        <p class="text-[10px] text-gray-400">{{ $row->subjects }} subjects</p>
                    </div>
                    <div class="w-16 ml-1">
                        <div class="h-1.5 bg-gray-100 dark:bg-white/8 rounded-full overflow-hidden">
                            <div class="h-full rounded-full {{ $avg>=70?'bg-emerald-500':($avg>=50?'bg-amber-400':'bg-red-400') }}"
                                 style="width:{{ $avg }}%"></div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="px-5 py-10 text-center text-sm text-gray-400">No data available</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ── Row 2: Subject bar chart ── --}}
    <div class="card">
        <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Subject Performance</h3>
            <div class="flex gap-1 p-0.5 rounded-lg bg-gray-100 dark:bg-white/8 text-xs font-semibold">
                <button onclick="switchSubjectView('chart')" id="subChartBtn"
                        class="px-2.5 py-1 rounded-md transition-all bg-white dark:bg-white/15 text-gray-700 dark:text-gray-200 shadow-sm">Chart</button>
                <button onclick="switchSubjectView('table')" id="subTableBtn"
                        class="px-2.5 py-1 rounded-md transition-all text-gray-400">Table</button>
            </div>
        </div>
        {{-- Chart view --}}
        <div id="subjectChartView" style="height:280px;position:relative">
            <canvas id="subjectBarChart"></canvas>
        </div>
        {{-- Table view --}}
        <div id="subjectTableView" style="display:none" class="overflow-x-auto -mx-5 -mb-5">
            <table class="w-full text-xs">
                <thead class="bg-gray-50 dark:bg-white/[0.02]">
                    <tr>
                        <th class="text-left px-5 py-2.5 font-semibold text-gray-500 uppercase tracking-wide">Subject</th>
                        <th class="text-center px-3 py-2.5 font-semibold text-gray-500 uppercase">Avg</th>
                        <th class="text-center px-3 py-2.5 font-semibold text-gray-500 uppercase">High</th>
                        <th class="text-center px-3 py-2.5 font-semibold text-gray-500 uppercase">Low</th>
                        <th class="text-center px-3 py-2.5 font-semibold text-gray-500 uppercase">Students</th>
                        <th class="px-5 py-2.5 text-left font-semibold text-gray-500 uppercase">Range</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.03]">
                    @foreach($subjectAverages as $row)
                    @php $avg = round($row->average,1); $range = $row->highest - $row->lowest; @endphp
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                        <td class="px-5 py-2.5 font-semibold text-gray-900 dark:text-white">{{ $row->subject?->name }}</td>
                        <td class="px-3 py-2.5 text-center font-bold {{ $avg>=70?'text-emerald-600':($avg>=50?'text-amber-600':'text-red-600') }}">{{ $avg }}%</td>
                        <td class="px-3 py-2.5 text-center text-emerald-600 dark:text-emerald-400 font-semibold">{{ $row->highest }}</td>
                        <td class="px-3 py-2.5 text-center text-red-500 font-semibold">{{ $row->lowest }}</td>
                        <td class="px-3 py-2.5 text-center text-gray-500">{{ $row->students }}</td>
                        <td class="px-5 py-2.5">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-1.5 bg-gray-100 dark:bg-white/8 rounded-full overflow-hidden">
                                    <div class="h-full {{ $avg>=70?'bg-emerald-500':($avg>=50?'bg-amber-400':'bg-red-400') }} rounded-full" style="width:{{ $avg }}%"></div>
                                </div>
                                <span class="text-[10px] text-gray-400">{{ $range }} spread</span>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- ── Row 3: Class ranking + Pass Rate by class ── --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Class Performance horizontal bar chart --}}
        <div class="card">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Class Performance Ranking</h3>
            <div style="height:260px;position:relative">
                <canvas id="classBarChart"></canvas>
            </div>
        </div>

        {{-- Grade Distribution — stacked by pass category --}}
        <div class="card">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Pass / Credit / Fail Breakdown</h3>
            @php
            $excellent  = collect(['A1'])->map(fn($g)=>$gradeDist[$g]??0)->sum();
            $credit     = collect(['B2','B3','C4','C5','C6'])->map(fn($g)=>$gradeDist[$g]??0)->sum();
            $below      = collect(['D7','E8'])->map(fn($g)=>$gradeDist[$g]??0)->sum();
            $fail       = $gradeDist['F9'] ?? 0;
            $tiers = [
                ['Excellent (A1)',      $excellent, '#059669', 'text-emerald-600 dark:text-emerald-400'],
                ['Credit (B2–C6)',      $credit,    '#3b82f6', 'text-blue-600 dark:text-blue-400'],
                ['Below Pass (D7–E8)', $below,     '#f97316', 'text-orange-600 dark:text-orange-400'],
                ['Fail (F9)',           $fail,      '#ef4444', 'text-red-600'],
            ];
            @endphp
            <div style="height:200px;position:relative;margin-bottom:1rem">
                <canvas id="tierChart"></canvas>
            </div>
            <div class="grid grid-cols-2 gap-x-6 gap-y-2 mt-2">
                @foreach($tiers as [$lbl,$cnt,$hex,$cls])
                @php $pct = $total>0 ? round($cnt/$total*100,1) : 0; @endphp
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-sm flex-shrink-0" style="background:{{ $hex }}"></span>
                    <div class="min-w-0">
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ $lbl }}</p>
                        <p class="text-sm font-bold {{ $cls }}">{{ $cnt }} <span class="text-[10px] text-gray-400 font-normal">({{ $pct }}%)</span></p>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
// ── Data from PHP ─────────────────────────────────────────────────────────────
@php
    $js_gradeLabels  = $gradeDist->keys()->values();
    $js_gradeCounts  = $gradeDist->values()->values();
    $js_gradeHex     = collect($gradeColors)->pluck('hex')->values();
    $js_subjectNames = $subjectAverages->map(fn($r) => $r->subject?->name ?? '?')->values();
    $js_subjectAvgs  = $subjectAverages->map(fn($r) => round($r->average, 1))->values();
    $js_subjectHigh  = $subjectAverages->pluck('highest')->values();
    $js_subjectLow   = $subjectAverages->pluck('lowest')->values();
    $js_classNames   = $classAverages->map(fn($r) => $r->class?->name ?? '?')->values();
    $js_classAvgs    = $classAverages->map(fn($r) => round($r->average, 1))->values();
    $js_tierData     = [$excellent, $credit, $below, $fail];
@endphp
const gradeLabels  = @json($js_gradeLabels);
const gradeCounts  = @json($js_gradeCounts);
const gradeHex     = @json($js_gradeHex);
const subjectNames = @json($js_subjectNames);
const subjectAvgs  = @json($js_subjectAvgs);
const subjectHigh  = @json($js_subjectHigh);
const subjectLow   = @json($js_subjectLow);
const classNames   = @json($js_classNames);
const classAvgs    = @json($js_classAvgs);
const tierData     = @json($js_tierData);
const tierLabels   = ['Excellent (A1)', 'Credit (B2–C6)', 'Below Pass (D7–E8)', 'Fail (F9)'];
const tierColors   = ['#059669','#3b82f6','#f97316','#ef4444'];

const isDark = () => document.documentElement.classList.contains('dark');
const gridColor  = () => isDark() ? 'rgba(255,255,255,.06)' : 'rgba(0,0,0,.06)';
const labelColor = () => isDark() ? '#9ca3af' : '#6b7280';

// ── Grade Donut ───────────────────────────────────────────────────────────────
const donutCtx = document.getElementById('gradeDonutChart')?.getContext('2d');
if (donutCtx) {
    new Chart(donutCtx, {
        type: 'doughnut',
        data: {
            labels: gradeLabels,
            datasets: [{ data: gradeCounts, backgroundColor: Object.values(gradeHex), borderWidth: 2, borderColor: isDark() ? '#1f2937' : '#ffffff', hoverOffset: 6 }]
        },
        options: {
            cutout: '68%',
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.raw} (${((ctx.raw/@json($total))*100).toFixed(1)}%)` } } },
            animation: { duration: 600 }
        }
    });
}

// ── Subject Bar Chart ─────────────────────────────────────────────────────────
const subCtx = document.getElementById('subjectBarChart')?.getContext('2d');
if (subCtx) {
    const barColors = subjectAvgs.map(v => v >= 70 ? '#059669' : v >= 50 ? '#f59e0b' : '#ef4444');
    new Chart(subCtx, {
        type: 'bar',
        data: {
            labels: subjectNames,
            datasets: [
                { label: 'Average', data: subjectAvgs, backgroundColor: barColors, borderRadius: 6, borderSkipped: false },
                { label: 'Highest', data: subjectHigh, type: 'line', borderColor: '#10b981', backgroundColor: 'transparent', pointBackgroundColor: '#10b981', pointRadius: 4, tension: .3 },
                { label: 'Lowest',  data: subjectLow,  type: 'line', borderColor: '#f87171', backgroundColor: 'transparent', pointBackgroundColor: '#f87171', pointRadius: 4, tension: .3 },
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { labels: { font: { size: 11 }, color: labelColor(), boxWidth: 12 } } },
            scales: {
                x: { ticks: { color: labelColor(), font: { size: 10 }, maxRotation: 40 }, grid: { display: false } },
                y: { min: 0, max: 100, ticks: { color: labelColor(), font: { size: 10 }, stepSize: 20 }, grid: { color: gridColor() } }
            }
        }
    });
}

// ── Class Horizontal Bar ──────────────────────────────────────────────────────
const classCtx = document.getElementById('classBarChart')?.getContext('2d');
if (classCtx) {
    const clsColors = classAvgs.map(v => v >= 70 ? '#059669' : v >= 50 ? '#f59e0b' : '#ef4444');
    new Chart(classCtx, {
        type: 'bar',
        data: {
            labels: classNames,
            datasets: [{ label: 'Avg Score', data: classAvgs, backgroundColor: clsColors, borderRadius: 5, borderSkipped: false }]
        },
        options: {
            indexAxis: 'y',
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { min: 0, max: 100, ticks: { color: labelColor(), font: { size: 10 }, stepSize: 25 }, grid: { color: gridColor() } },
                y: { ticks: { color: labelColor(), font: { size: 10 } }, grid: { display: false } }
            }
        }
    });
}

// ── Tier Doughnut ─────────────────────────────────────────────────────────────
const tierCtx = document.getElementById('tierChart')?.getContext('2d');
if (tierCtx) {
    new Chart(tierCtx, {
        type: 'doughnut',
        data: {
            labels: tierLabels,
            datasets: [{ data: tierData, backgroundColor: tierColors, borderWidth: 2, borderColor: isDark() ? '#1f2937' : '#ffffff', hoverOffset: 5 }]
        },
        options: {
            cutout: '55%',
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.raw}` } } },
            animation: { duration: 600 }
        }
    });
}

// ── Toggle helpers ────────────────────────────────────────────────────────────
function switchGradeView(v) {
    document.getElementById('gradeBarView').style.display   = v==='bar'   ? '' : 'none';
    document.getElementById('gradeDonutView').style.display = v==='donut' ? 'flex' : 'none';
    document.getElementById('gradeBarBtn').className   = v==='bar'   ? 'px-2.5 py-1 rounded-md bg-white dark:bg-white/15 text-gray-700 dark:text-gray-200 shadow-sm' : 'px-2.5 py-1 rounded-md text-gray-400';
    document.getElementById('gradeDonutBtn').className = v==='donut' ? 'px-2.5 py-1 rounded-md bg-white dark:bg-white/15 text-gray-700 dark:text-gray-200 shadow-sm' : 'px-2.5 py-1 rounded-md text-gray-400';
}
function switchSubjectView(v) {
    document.getElementById('subjectChartView').style.display = v==='chart' ? '' : 'none';
    document.getElementById('subjectTableView').style.display = v==='table' ? '' : 'none';
    document.getElementById('subChartBtn').className  = v==='chart' ? 'px-2.5 py-1 rounded-md bg-white dark:bg-white/15 text-gray-700 dark:text-gray-200 shadow-sm' : 'px-2.5 py-1 rounded-md text-gray-400';
    document.getElementById('subTableBtn').className  = v==='table' ? 'px-2.5 py-1 rounded-md bg-white dark:bg-white/15 text-gray-700 dark:text-gray-200 shadow-sm' : 'px-2.5 py-1 rounded-md text-gray-400';
}
</script>
@endpush

@endsection
