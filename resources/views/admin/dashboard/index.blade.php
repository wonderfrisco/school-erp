@extends('layouts.app')
@section('page_title', 'Dashboard')

@push('styles')
<style>
/* KPI card left-border accent colours */
.kpi-blue   { border-left: 3px solid #3b82f6; }
.kpi-green  { border-left: 3px solid var(--primary, #10b981); }
.kpi-cyan   { border-left: 3px solid #06b6d4; }
.kpi-amber  { border-left: 3px solid #f59e0b; }

/* KPI icon circles */
.kpi-icon { width:44px;height:44px;border-radius:50%;background:rgba(0,0,0,.06);display:flex;align-items:center;justify-content:center;flex-shrink:0; }
.dark .kpi-icon { background:rgba(255,255,255,.08); }

/* Section card "” same look as .card but no padding (we handle it ourselves) */
.dash-card { background:#fff;border-radius:12px;border:1px solid rgba(0,0,0,.07);box-shadow:0 1px 3px rgba(0,0,0,.04); }
.dark .dash-card { background:#1e293b;border-color:rgba(255,255,255,.07); }

.dash-divider { border-top:1px solid rgba(0,0,0,.06); }
.dark .dash-divider { border-color:rgba(255,255,255,.06); }

.dash-row-hover:hover { background:rgba(0,0,0,.02); }
.dark .dash-row-hover:hover { background:rgba(255,255,255,.03); }

/* Chart canvas wrapper */
.chart-wrap { position:relative; }
</style>
@endpush

@section('content')
@php
    $hour      = now()->hour;
    $greeting  = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $firstName = explode(' ', auth()->user()->name)[0];

    $maleCount   = $genderBreakdown['male']   ?? 0;
    $femaleCount = $genderBreakdown['female'] ?? 0;

    $pipelineAll = [
        ['label' => 'Imported',        'value' => $pipeline['imported'] ?? 0,           'color' => '#94a3b8'],
        ['label' => 'Form Pending',    'value' => $pipeline['form_pending'] ?? 0,       'color' => '#f59e0b'],
        ['label' => 'Form Submitted',  'value' => $pipeline['form_completed'] ?? 0,     'color' => '#3b82f6'],
        ['label' => 'Docs Uploaded',   'value' => $pipeline['documents_uploaded'] ?? 0, 'color' => '#8b5cf6'],
        ['label' => 'Admitted',        'value' => $pipeline['admitted'] ?? 0,            'color' => school_primary_color()],
    ];
    // Only chart/legend stages that actually have students in them — a 5-colour
    // legend where 3 stages are 0 reads as more granular than the data really is.
    $pipelineVisible = array_values(array_filter($pipelineAll, fn($p) => $p['value'] > 0));
    $pipelineLabels = array_column($pipelineVisible, 'label');
    $pipelineData   = array_column($pipelineVisible, 'value');
    $pipelineColors = array_column($pipelineVisible, 'color');
    $monthlyLabels  = $monthlyIncome->pluck('label')->toArray();
    $monthlyTotals  = $monthlyIncome->pluck('total')->toArray();
    $classLabels    = $enrollmentByClass->map(fn($r) => $r->class?->name ?? 'Unknown')->toArray();
    $classCounts    = $enrollmentByClass->pluck('count')->toArray();
    $programLabels  = $enrollmentByProgram->map(fn($r) => $r->program?->name ?? 'Unknown')->toArray();
    $programCounts  = $enrollmentByProgram->pluck('count')->toArray();
@endphp

<div class="space-y-4">

    {{-- â”€â”€ Header â”€â”€ --}}

    {{-- â”€â”€ KPI Cards â”€â”€ --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">

        @php
        $kpis = [
            ['label'=>'Total Students',    'value'=>number_format($totalStudents),             'accent'=>'kpi-blue',  'iconColor'=>'#3b82f6',
             'icon'=>'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
             'trend'=> $studentsNew30 > 0 ? '+'.number_format($studentsNew30).' this month' : null, 'trendTone'=>'up'],
            ['label'=>'Pending Admissions','value'=>number_format($pendingAdmissions),         'accent'=>'kpi-green', 'iconColor'=> school_primary_color(),
             'icon'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
             'trend'=> $pendingAdmissionsNew7 > 0 ? '+'.number_format($pendingAdmissionsNew7).' this week' : null, 'trendTone'=>'neutral'],
            ['label'=>'Active Staff',       'value'=>number_format($totalStaff),               'accent'=>'kpi-cyan',  'iconColor'=>'#06b6d4',
             'icon'=>'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
             'trend'=> $staffNew30 > 0 ? '+'.number_format($staffNew30).' this month' : null, 'trendTone'=>'up'],
            ['label'=>'Term Revenue',       'value'=>school_currency().'  '.number_format($termIncome, 0),     'accent'=>'kpi-amber', 'iconColor'=>'#f59e0b',
             'icon'=>'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
             'trend'=> $termIncomeChangePct !== null ? ($termIncomeChangePct >= 0 ? '+' : '').$termIncomeChangePct.'% vs last term' : null,
             'trendTone'=> $termIncomeChangePct !== null ? ($termIncomeChangePct >= 0 ? 'up' : 'down') : 'neutral'],
        ];
        $trendToneClass = ['up'=>'text-emerald-600 dark:text-emerald-400','down'=>'text-red-500','neutral'=>'text-gray-400'];
        @endphp

        @foreach($kpis as $kpi)
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid {{ $kpi['iconColor'] }}">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5" style="background:{{ $kpi['iconColor'] }}1f">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="{{ $kpi['iconColor'] }}" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $kpi['icon'] }}"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-2xl font-black text-gray-900 dark:text-white leading-none truncate">{{ $kpi['value'] }}</p>
                <p class="text-[10px] text-gray-400 mt-1">{{ $kpi['label'] }}</p>
                @if($kpi['trend'])
                <p class="text-[11px] font-semibold mt-1.5 {{ $trendToneClass[$kpi['trendTone']] }}">{{ $kpi['trend'] }}</p>
                @endif
            </div>
        </div>
        @endforeach

    </div>

    {{-- â”€â”€ Row 2: Enrollment by Program + Pipeline Donut â”€â”€ --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- Enrollment by Program Bar Chart --}}
        <div class="dash-card lg:col-span-2 overflow-hidden">
            <div class="p-5">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <p class="text-sm font-bold text-gray-900 dark:text-white">Enrollment by Program</p>
                        <p class="text-xs text-gray-400 mt-0.5">Admitted students per programme</p>
                    </div>
                    <a href="{{ route('admin.admission.index', ['status' => 'admitted']) }}" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">View all →</a>
                </div>
                <div class="chart-wrap" style="height:200px;">
                    <canvas id="programChart"></canvas>
                </div>
            </div>
            <div class="bg-gray-50 dark:bg-white/[0.03] border-t border-gray-100 dark:border-white/[0.06] px-5 py-4 grid grid-cols-3 gap-2 text-center">
                <div>
                    <p class="text-[11px] text-gray-400 font-medium">Total Admitted</p>
                    <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">{{ number_format($admittedStudents) }}</p>
                </div>
                <div style="border-left:1px solid rgba(0,0,0,.06);" class="dark:border-white/6">
                    <p class="text-[11px] text-gray-400 font-medium">Programmes</p>
                    <p class="text-sm font-bold text-indigo-600 dark:text-indigo-400 mt-0.5">{{ count($programLabels) }}</p>
                </div>
                <div style="border-left:1px solid rgba(0,0,0,.06);" class="dark:border-white/6">
                    <p class="text-[11px] text-gray-400 font-medium">Avg / Programme</p>
                    <p class="text-sm font-bold text-gray-700 dark:text-gray-300 mt-0.5">
                        {{ count($programLabels) > 0 ? number_format($admittedStudents / count($programLabels), 1) : 0 }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Pipeline Donut --}}
        <div class="dash-card p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <p class="text-sm font-bold text-gray-900 dark:text-white">Admission Pipeline</p>
                    <p class="text-xs text-gray-400 mt-0.5">Status breakdown</p>
                </div>
                <a href="{{ route('admin.admission.index') }}" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">View →</a>
            </div>
            <div class="relative chart-wrap flex items-center justify-center" style="height:150px;">
                <canvas id="pipelineChart"></canvas>
                <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none;">
                    <span class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format(array_sum($pipelineData)) }}</span>
                    <span class="text-[10px] text-gray-400 uppercase tracking-wide">Total</span>
                </div>
            </div>
            <div class="mt-4 space-y-2">
                @foreach($pipelineLabels as $i => $pl)
                <div class="flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full flex-shrink-0" style="background:{{ $pipelineColors[$i] }}"></span>
                        <span class="text-gray-500 dark:text-gray-400">{{ $pl }}</span>
                    </div>
                    <span class="font-bold text-gray-900 dark:text-white">{{ number_format($pipelineData[$i]) }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- â”€â”€ Grade Entry Progress + Fee Defaulters â”€â”€ --}}
    @if($activeTerm)
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

        {{-- Grade Entry Progress --}}
        @php $gpColor = $gradeProgress['pct'] >= 80 ? 'emerald' : ($gradeProgress['pct'] >= 40 ? 'amber' : 'red'); @endphp
        <a href="{{ route('admin.grades.subject-entry-status') }}" class="dash-card p-5 block hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <p class="text-sm font-bold text-gray-900 dark:text-white">Grade Entry Progress</p>
                    <p class="text-xs text-gray-400 mt-0.5">{{ $activeTerm->name }} · {{ $activeTerm->academicYear?->name }}</p>
                </div>
                <span class="text-2xl font-extrabold text-{{ $gpColor }}-600 dark:text-{{ $gpColor }}-400">
                    {{ $gradeProgress['pct'] }}%
                </span>
            </div>
            <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-2 mb-3">
                <div class="h-2 rounded-full bg-{{ $gpColor }}-500 transition-all" style="width:{{ $gradeProgress['pct'] }}%"></div>
            </div>
            <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400">
                <span><span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($gradeProgress['entered']) }}</span> grades entered</span>
                <span><span class="font-semibold {{ $gradeProgress['pending'] > 0 ? 'text-red-500' : 'text-gray-400' }}">{{ number_format($gradeProgress['pending']) }}</span> still pending</span>
            </div>
        </a>

        {{-- Fee Defaulters --}}
        <a href="{{ route('admin.finance.student-ledger') }}?term_id={{ $activeTerm->id }}" class="dash-card p-5 block hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <p class="text-sm font-bold text-gray-900 dark:text-white">Fee Defaulters</p>
                    <p class="text-xs text-gray-400 mt-0.5">Students with outstanding fees · {{ $activeTerm->name }}</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-red-50 dark:bg-red-500/10 flex items-center justify-center">
                    <svg class="w-6 h-6 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-extrabold {{ $feeDefaulters > 0 ? 'text-red-500' : 'text-emerald-600 dark:text-emerald-400' }}">
                {{ number_format($feeDefaulters) }}
            </p>
            <p class="text-xs text-gray-400 mt-1">
                {{ $feeDefaulters > 0 ? 'students have not paid in full' : 'all students have paid in full' }}
            </p>
        </a>

    </div>
    @endif

    {{-- â”€â”€ Row 3: Admission Fee Revenue + Pending Actions â”€â”€ --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

        {{-- Admission Fee Revenue --}}
        <div class="dash-card p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <p class="text-sm font-bold text-gray-900 dark:text-white">Admission Fee Revenue</p>
                    <p class="text-xs text-gray-400 mt-0.5">Paystack collections this cycle</p>
                </div>
                <a href="{{ route('admin.admission.index') }}" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">View →</a>
            </div>

            {{-- Collected amount --}}
            <div class="flex items-end justify-between mb-3">
                <div>
                    <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format($admissionFeeRevenue, 2) }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">
                        @if($admissionFeeTarget > 0)
                            of {{ school_currency() }} {{ number_format($admissionFeeTarget, 2) }} target
                        @else
                            collected so far
                        @endif
                    </p>
                </div>
                <span class="text-lg font-extrabold {{ $admissionFeePercent >= 80 ? 'text-emerald-600 dark:text-emerald-400' : ($admissionFeePercent >= 50 ? 'text-amber-500' : 'text-gray-400') }}">
                    {{ $admissionFeePercent }}%
                </span>
            </div>

            {{-- Progress bar --}}
            @if($admissionFeeTarget > 0)
            <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-2 mb-4">
                <div class="h-2 rounded-full transition-all {{ $admissionFeePercent >= 80 ? 'bg-emerald-500' : ($admissionFeePercent >= 50 ? 'bg-amber-400' : 'bg-blue-400') }}"
                     style="width: {{ $admissionFeePercent }}%"></div>
            </div>
            @endif

            {{-- Stats row --}}
            <div class="grid grid-cols-3 gap-3 pt-3 border-t border-gray-100 dark:border-white/6">
                <div>
                    <p class="text-[11px] text-gray-400">Paid</p>
                    <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">{{ number_format($recentPayments->count()) }}</p>
                </div>
                <div class="border-l border-gray-100 dark:border-white/6 pl-3">
                    <p class="text-[11px] text-gray-400">Pending</p>
                    <p class="text-sm font-bold text-amber-500 mt-0.5">{{ number_format($admissionFeePending) }}</p>
                </div>
                <div class="border-l border-gray-100 dark:border-white/6 pl-3">
                    <p class="text-[11px] text-gray-400">Fee ({{ school_currency() }})</p>
                    <p class="text-sm font-bold text-gray-700 dark:text-gray-300 mt-0.5">{{ number_format($admissionFeeTarget > 0 ? $school->admission_fee : 0, 2) }}</p>
                </div>
            </div>
        </div>

        {{-- Today's Pending Actions --}}
        <div class="dash-card p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <p class="text-sm font-bold text-gray-900 dark:text-white">Pending Actions</p>
                    <p class="text-xs text-gray-400 mt-0.5">Items needing your attention today</p>
                </div>
                @php $totalActions = $actionDocsPending + $actionRejectedStuck + $actionNoClass + $actionPaidNoForm + $actionNoGuardian + $actionGuardianNoSms; @endphp
                @if($totalActions > 0)
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-red-100 dark:bg-red-500/20 text-red-600 dark:text-red-400 text-xs font-bold">
                    {{ $totalActions }}
                </span>
                @else
                <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    All clear
                </span>
                @endif
            </div>

            <div class="space-y-2.5">
                @php
                $actions = [
                    [
                        'count'  => $actionDocsPending,
                        'label'  => 'Documents awaiting review',
                        'sub'    => 'Uploaded and pending approval',
                        'color'  => 'amber',
                        'icon'   => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                        'href'   => route('admin.documents.index', ['status' => 'pending']),
                    ],
                    [
                        'count'  => $actionRejectedStuck,
                        'label'  => 'Students stuck on rejection',
                        'sub'    => 'Rejected docs not re-uploaded in 3+ days',
                        'color'  => 'red',
                        'icon'   => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z',
                        'href'   => route('admin.documents.index', ['status' => 'rejected']),
                    ],
                    [
                        'count'  => $actionNoClass,
                        'label'  => 'Admitted with no class assigned',
                        'sub'    => 'Need a class before term starts',
                        'color'  => 'violet',
                        'icon'   => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
                        'href'   => route('admin.admission.index', ['status' => 'admitted']),
                    ],
                    [
                        'count'  => $actionPaidNoForm,
                        'label'  => 'Paid but form not submitted',
                        'sub'    => 'Paid 7+ days ago, form still pending',
                        'color'  => 'blue',
                        'icon'   => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
                        'href'   => route('admin.admission.index', ['status' => 'form_pending']),
                    ],
                    [
                        'count'  => $actionNoGuardian,
                        'label'  => 'Students with no guardian',
                        'sub'    => 'No first guardian on record: no parent account',
                        'color'  => 'red',
                        'icon'   => 'M13 7a4 4 0 11-8 0 4 4 0 018 0zM9 14a6 6 0 00-6 6v1h12v-1a6 6 0 00-6-6zM21 12h-6',
                        'href'   => route('admin.admission.index', ['status' => 'admitted', 'guardian' => 'none']),
                    ],
                    [
                        'count'  => $actionGuardianNoSms,
                        'label'  => "Guardian phone can't get SMS",
                        'sub'    => 'Missing or unreadable number: no SMS, no sign-in code',
                        'color'  => 'amber',
                        'icon'   => 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z',
                        'href'   => auth()->user()->can('send_sms')
                            ? route('admin.communication.sms.numbers-to-fix')
                            : route('admin.admission.index', ['status' => 'admitted', 'guardian' => 'no_sms']),
                    ],
                ];
                @endphp

                @foreach($actions as $action)
                @php
                    $c = $action['color'];
                    $bgMap  = ['amber'=>'bg-amber-50 dark:bg-amber-500/10','red'=>'bg-red-50 dark:bg-red-500/10','violet'=>'bg-violet-50 dark:bg-violet-500/10','blue'=>'bg-blue-50 dark:bg-blue-500/10'];
                    $txtMap = ['amber'=>'text-amber-600 dark:text-amber-400','red'=>'text-red-600 dark:text-red-400','violet'=>'text-violet-600 dark:text-violet-400','blue'=>'text-blue-600 dark:text-blue-400'];
                    $badgeMap = ['amber'=>'bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300','red'=>'bg-red-100 dark:bg-red-500/20 text-red-700 dark:text-red-300','violet'=>'bg-violet-100 dark:bg-violet-500/20 text-violet-700 dark:text-violet-300','blue'=>'bg-blue-100 dark:bg-blue-500/20 text-blue-700 dark:text-blue-300'];
                @endphp
                <a href="{{ $action['href'] }}"
                   class="flex items-center gap-3 p-2.5 rounded-xl {{ $bgMap[$c] }} hover:opacity-80 transition-opacity group">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 {{ $bgMap[$c] }}">
                        <svg class="w-4 h-4 {{ $txtMap[$c] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $action['icon'] }}"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 truncate">{{ $action['label'] }}</p>
                        <p class="text-[10px] text-gray-400 truncate">{{ $action['sub'] }}</p>
                    </div>
                    <span class="text-sm font-extrabold px-2 py-0.5 rounded-full flex-shrink-0 {{ $action['count'] > 0 ? $badgeMap[$c] : 'text-gray-300 dark:text-gray-600' }}">
                        {{ $action['count'] }}
                    </span>
                </a>
                @endforeach
            </div>
        </div>

    </div>

    {{-- â”€â”€ Row 4: Enrollment by Class + Gender + Today â”€â”€ --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- Enrollment bar chart --}}
        <div class="dash-card lg:col-span-2 p-5">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <p class="text-sm font-bold text-gray-900 dark:text-white">Enrollment by Class</p>
                    <p class="text-xs text-gray-400 mt-0.5">Active students per class</p>
                </div>
            </div>
            <div class="chart-wrap" style="height:200px;">
                <canvas id="enrollmentChart"></canvas>
            </div>
        </div>

        {{-- Gender + Today --}}
        <div class="space-y-4">

            {{-- Gender donut --}}
            <div class="dash-card p-5">
                <p class="text-sm font-bold text-gray-900 dark:text-white mb-3">Gender Split</p>
                <div class="flex items-center gap-4">
                    <div class="chart-wrap flex-shrink-0" style="width:80px;height:80px;">
                        <canvas id="genderChart"></canvas>
                    </div>
                    <div class="space-y-2 flex-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="flex items-center gap-1.5 text-gray-500 dark:text-gray-400">
                                <span class="w-2 h-2 rounded-full bg-blue-500 flex-shrink-0"></span>Male
                            </span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ number_format($maleCount) }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="flex items-center gap-1.5 text-gray-500 dark:text-gray-400">
                                <span class="w-2 h-2 rounded-full flex-shrink-0" style="background:#ec4899"></span>Female
                            </span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ number_format($femaleCount) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Today --}}
            <div class="dash-card p-5">
                <p class="text-sm font-bold text-gray-900 dark:text-white mb-3">Today</p>
                @php
                $todayItems = [
                    ['label'=>'Present',        'val'=>$presentToday,            'style'=>'color:' . school_primary_color()],
                    ['label'=>'Absent',          'val'=>$absentToday,             'style'=>'color:#ef4444'],
                    ['label'=>'Overdue Books',   'val'=>$overdueBooks,            'style'=>'color:#f59e0b'],
                    ['label'=>'Pending Letters', 'val'=>$pendingLetters->count(), 'style'=>'color:#8b5cf6'],
                ];
                @endphp
                <div class="space-y-2.5">
                    @foreach($todayItems as $ti)
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $ti['label'] }}</span>
                        <span class="text-sm font-bold" style="{{ $ti['style'] }}">{{ $ti['val'] }}</span>
                    </div>
                    @endforeach
                </div>
                @if($pendingDocsCount > 0)
                <div class="dash-divider mt-3 pt-3">
                    <a href="{{ route('admin.documents.index') }}" class="flex items-center justify-between group">
                        <span class="text-xs font-semibold" style="color:#ef4444">{{ $pendingDocsCount }} doc{{ $pendingDocsCount!==1?'s':'' }} pending</span>
                        <svg class="w-3.5 h-3.5" style="color:#ef4444" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- â”€â”€ Row 4: Houses + Docs + Students â”€â”€ --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- Houses --}}
        <div class="dash-card p-5">
            <div class="flex items-center justify-between mb-4">
                <p class="text-sm font-bold text-gray-900 dark:text-white">Houses</p>
                <a href="{{ route('admin.houses.index') }}" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">Manage →</a>
            </div>
            @php $maxH = max(1, $houses->max('students_count') ?: 1); @endphp
            @forelse($houses->take(6) as $house)
            <div class="mb-3 last:mb-0">
                <div class="flex justify-between text-xs mb-1">
                    <span class="text-gray-700 dark:text-gray-300 truncate max-w-[140px]">{{ $house->name }}</span>
                    <span class="font-bold text-gray-900 dark:text-white ml-2 flex-shrink-0">{{ number_format($house->students_count) }}</span>
                </div>
                <div style="height:6px;background:rgba(0,0,0,.06);border-radius:9999px;overflow:hidden;">
                    <div style="height:100%;border-radius:9999px;width:{{ round(($house->students_count/$maxH)*100) }}%;background:{{ $house->color ?? '#059669' }};"></div>
                </div>
            </div>
            @empty
            <p class="text-xs text-gray-400 py-6 text-center">No houses configured</p>
            @endforelse
        </div>

        {{-- Documents for Review --}}
        <div class="dash-card overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 dash-divider" style="border-top:none;border-bottom:1px solid rgba(0,0,0,.06);">
                <div class="flex items-center gap-2">
                    <p class="text-sm font-bold text-gray-900 dark:text-white">Documents</p>
                    @if($pendingDocsCount > 0)
                    <span style="background:#ef4444;color:#fff;font-size:10px;font-weight:700;padding:1px 7px;border-radius:999px;">{{ $pendingDocsCount }}</span>
                    @endif
                </div>
                <a href="{{ route('admin.documents.index') }}" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">All →</a>
            </div>
            @forelse($docsForReview->take(5) as $doc)
            <div class="dash-row-hover flex items-center gap-3 px-5 py-2.5 dash-divider" style="border-bottom:1px solid rgba(0,0,0,.04);">
                <div style="width:32px;height:32px;border-radius:8px;background:rgba(245,158,11,.12);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#f59e0b" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-semibold text-gray-900 dark:text-white truncate">{{ $doc->student?->full_name ?? '"”' }}</p>
                    <p class="text-[11px] text-gray-400 truncate">{{ $doc->documentType?->name }} · {{ $doc->created_at?->diffForHumans() }}</p>
                </div>
                <a href="{{ route('admin.documents.index') }}" class="text-[11px] font-bold text-amber-600 dark:text-amber-400 hover:underline flex-shrink-0">Review</a>
            </div>
            @empty
            <div class="px-5 py-8 flex items-center gap-3">
                <div style="width:32px;height:32px;border-radius:50%;background:rgba(16,185,129,.12);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#10b981" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <p class="text-xs text-gray-400">All clear "” no pending documents</p>
            </div>
            @endforelse
        </div>

        {{-- Recent Students --}}
        <div class="dash-card overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4" style="border-bottom:1px solid rgba(0,0,0,.06);">
                <p class="text-sm font-bold text-gray-900 dark:text-white">Recent Students</p>
                <a href="{{ route('admin.admission.index') }}" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">All →</a>
            </div>
            @forelse($recentStudents as $s)
            @php
                $isFemale = strtolower($s->gender ?? '') === 'female';
                $statusColors = [
                    'admitted'           => '#10b981',
                    'documents_uploaded' => '#8b5cf6',
                    'form_completed'     => '#3b82f6',
                    'form_pending'       => '#f59e0b',
                    'imported'           => '#94a3b8',
                ];
                $statusLabels = [
                    'admitted'=>'Admitted','documents_uploaded'=>'Docs Up',
                    'form_completed'=>'Form Done','form_pending'=>'Pending','imported'=>'Imported',
                ];
                $sc = $statusColors[$s->admission_status] ?? '#94a3b8';
                $sl = $statusLabels[$s->admission_status] ?? ucfirst($s->admission_status);
            @endphp
            <a href="{{ route('admin.admission.show', $s) }}"
               class="dash-row-hover flex items-center gap-3 px-5 py-2.5"
               style="border-bottom:1px solid rgba(0,0,0,.04);">
                <div style="width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;background:{{ $isFemale ? 'rgba(236,72,153,.12)' : 'rgba(59,130,246,.12)' }};color:{{ $isFemale ? '#ec4899' : '#3b82f6' }}">
                    {{ strtoupper(substr($s->full_name, 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-semibold text-gray-900 dark:text-white truncate">{{ $s->full_name }}</p>
                    <p class="text-[11px] text-gray-400 truncate">{{ $s->index_number }}</p>
                </div>
                <span style="font-size:10px;font-weight:700;padding:2px 7px;border-radius:999px;flex-shrink:0;background:{{ $sc }}22;color:{{ $sc }}">{{ $sl }}</span>
            </a>
            @empty
            <div class="px-5 py-8 text-center"><p class="text-xs text-gray-400">No students yet</p></div>
            @endforelse
        </div>
    </div>

    {{-- â”€â”€ Row 5: Recent Payments + Events â”€â”€ --}}
    <div class="grid grid-cols-1 {{ $upcomingEvents->count() ? 'lg:grid-cols-2' : '' }} gap-4">

        {{-- Recent Payments --}}
        <div class="dash-card overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4" style="border-bottom:1px solid rgba(0,0,0,.06);">
                <p class="text-sm font-bold text-gray-900 dark:text-white">Admission Payments</p>
                <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">{{ school_currency() }} {{ number_format($admissionFeeRevenue, 0) }}</span>
            </div>
            @forelse($recentPayments as $pay)
            <div class="flex items-center gap-3 px-5 py-3" style="border-bottom:1px solid rgba(0,0,0,.04);">
                <div style="width:32px;height:32px;border-radius:50%;background:rgba(16,185,129,.12);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="#10b981" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-semibold text-gray-900 dark:text-white truncate">{{ $pay->student?->full_name ?? 'Unknown' }}</p>
                    <p class="text-[11px] text-gray-400">{{ $pay->paid_at?->format('d M Y, H:i') }}{{ $pay->channel ? ' · '.ucfirst(str_replace('_',' ',$pay->channel)) : '' }}</p>
                </div>
                <span class="text-sm font-bold flex-shrink-0" style="color:#10b981">{{ school_currency() }} {{ number_format($pay->amount, 0) }}</span>
            </div>
            @empty
            <div class="px-5 py-8 text-center"><p class="text-xs text-gray-400">No payments yet</p></div>
            @endforelse
        </div>

        {{-- Events --}}
        @if($upcomingEvents->count())
        <div class="dash-card overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4" style="border-bottom:1px solid rgba(0,0,0,.06);">
                <p class="text-sm font-bold text-gray-900 dark:text-white">Upcoming Events</p>
                <a href="{{ route('admin.events.index') }}" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">All →</a>
            </div>
            @php
            $typeColors=['academic'=>'#3b82f6','sports'=>'#f97316','cultural'=>'#8b5cf6','public_holiday'=>'#ef4444','other'=>'#6b7280'];
            @endphp
            @foreach($upcomingEvents as $ev)
            @php $dot = $typeColors[$ev->event_type] ?? '#6b7280'; $daysLeft = today()->diffInDays($ev->event_date, false); @endphp
            <div class="dash-row-hover flex items-center gap-4 px-5 py-3.5" style="border-bottom:1px solid rgba(0,0,0,.04);">
                <div style="width:42px;height:42px;border-radius:10px;background:{{ $dot }};display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff;flex-shrink:0;">
                    <span style="font-size:15px;font-weight:800;line-height:1;">{{ $ev->event_date->format('d') }}</span>
                    <span style="font-size:9px;text-transform:uppercase;opacity:.85;">{{ $ev->event_date->format('M') }}</span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $ev->title }}</p>
                    @if($ev->venue)<p class="text-[11px] text-gray-400 truncate">{{ $ev->venue }}</p>@endif
                </div>
                <div class="text-right flex-shrink-0">
                    @if($daysLeft === 0)
                        <span style="font-size:10px;font-weight:700;background:#10b981;color:#fff;padding:3px 8px;border-radius:6px;">TODAY</span>
                    @elseif($daysLeft === 1)
                        <span style="font-size:10px;font-weight:700;background:rgba(245,158,11,.15);color:#d97706;padding:3px 8px;border-radius:6px;">Tomorrow</span>
                    @else
                        <p class="text-lg font-extrabold {{ $daysLeft<=7 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400' }} leading-none">{{ $daysLeft }}</p>
                        <p class="text-[10px] text-gray-400">days</p>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @endif

    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
    const isDark      = document.documentElement.classList.contains('dark');
    const gridColor   = isDark ? 'rgba(255,255,255,0.07)' : 'rgba(0,0,0,0.06)';
    const labelColor  = isDark ? '#94a3b8' : '#9ca3af';
    const cardBg      = isDark ? '#1e293b' : '#ffffff';

    Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
    Chart.defaults.font.size   = 11;
    Chart.defaults.color       = labelColor;

    // â”€â”€ Enrollment by Program â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    new Chart(document.getElementById('programChart'), {
        type: 'bar',
        data: {
            labels: @json($programLabels).length ? @json($programLabels) : ['No data yet'],
            datasets: [{
                data: @json($programCounts).length ? @json($programCounts) : [0],
                backgroundColor: isDark ? 'rgba(99,102,241,.65)' : 'rgba(99,102,241,.7)',
                hoverBackgroundColor: '#6366f1',
                borderRadius: 5,
                borderSkipped: false,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' '+c.parsed.x+' students' } } },
            scales: {
                x: { grid: { color: gridColor }, border: { display: false }, ticks: { precision: 0, maxTicksLimit: 6 } },
                y: { grid: { display: false }, border: { display: false } }
            }
        }
    });

    // â”€â”€ Pipeline Doughnut â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    new Chart(document.getElementById('pipelineChart'), {
        type: 'doughnut',
        data: {
            labels: @json($pipelineLabels),
            datasets: [{ data: @json($pipelineData), backgroundColor: @json($pipelineColors), borderWidth: 2, borderColor: cardBg, hoverOffset: 4 }]
        },
        options: { responsive: true, maintainAspectRatio: false, cutout: '72%', plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' '+c.label+': '+c.parsed } } } }
    });

    // â”€â”€ Gender Doughnut â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    new Chart(document.getElementById('genderChart'), {
        type: 'doughnut',
        data: {
            labels: ['Male','Female'],
            datasets: [{ data: [{{ $maleCount }}, {{ $femaleCount }}], backgroundColor: ['#3b82f6','#ec4899'], borderWidth: 2, borderColor: cardBg, hoverOffset: 3 }]
        },
        options: { responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' '+c.label+': '+c.parsed } } } }
    });

    // â”€â”€ Enrollment by Class â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    new Chart(document.getElementById('enrollmentChart'), {
        type: 'bar',
        data: {
            labels: @json($classLabels).length ? @json($classLabels) : ['No data yet'],
            datasets: [{ data: @json($classCounts).length ? @json($classCounts) : [0], backgroundColor: isDark ? 'rgba(99,102,241,.65)' : 'rgba(99,102,241,.7)', hoverBackgroundColor: '#6366f1', borderRadius: 5, borderSkipped: false }]
        },
        options: {
            indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' '+c.parsed.x+' students' } } },
            scales: {
                x: { grid: { color: gridColor }, border: { display: false }, ticks: { maxTicksLimit: 5 } },
                y: { grid: { display: false }, border: { display: false } }
            }
        }
    });
})();
</script>
@endpush


