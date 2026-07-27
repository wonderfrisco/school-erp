@extends('layouts.app')
@section('page_title', 'EMIS Export')

@section('breadcrumb')
    <a href="{{ route('admin.finance.index') }}" class="hover:text-emerald-600">Finance</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">EMIS Export</span>
@endsection

@section('content')
<div class="space-y-6 max-w-3xl">

{{-- Header --}}
<div>
    <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">EMIS Data Export</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
        Generate the standard Ministry of Education (GES) data submission file in Excel format.
        The export includes school profile, enrollment breakdown, staff list, and attendance summary.
    </p>
</div>

{{-- School profile summary --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-6">
    <p class="text-xs font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-4">School Profile</p>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-3 text-sm">
        @foreach([
            ['School Name',  $school->name],
            ['EMIS Code',    $school->emis_code ?: 'Not set'],
            ['GES Region',   $school->ges_region ?: 'Not set'],
            ['GES District', $school->ges_district ?: 'Not set'],
            ['GES Circuit',  $school->ges_circuit ?: 'Not set'],
            ['Address',      $school->address ?: '—'],
        ] as [$label, $value])
        <div class="flex gap-3">
            <span class="text-gray-400 dark:text-slate-500 w-28 flex-shrink-0">{{ $label }}</span>
            <span class="font-medium text-gray-900 dark:text-white">{{ $value }}</span>
        </div>
        @endforeach
    </div>
    @if(!$school->emis_code || !$school->ges_region || !$school->ges_district)
    <div class="mt-4 flex items-start gap-2 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 px-4 py-3">
        <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="text-xs text-amber-700 dark:text-amber-300">
            Some school profile fields are missing. Complete them in
            <a href="{{ route('admin.settings') }}" class="underline font-semibold">School Settings</a>
            before submitting to the Ministry.
        </p>
    </div>
    @endif
</div>

{{-- Enrollment snapshot --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    @php
        $male   = $enrollment->get(1, 0);
        $female = $enrollment->get(2, 0);
        $total  = $male + $female;
    @endphp
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 px-5 py-4">
        <p class="text-xs font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-1">
            {{ $selectedYear ? $selectedYear->name : 'Total' }} Students
        </p>
        <p class="text-2xl font-bold text-gray-900 dark:text-white tabular-nums">{{ number_format($total) }}</p>
        <p class="text-xs text-gray-400 dark:text-slate-500 mt-1">
            {{ $male }} male &middot; {{ $female }} female
        </p>
    </div>
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 px-5 py-4">
        <p class="text-xs font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-1">Active Staff</p>
        <p class="text-2xl font-bold text-gray-900 dark:text-white tabular-nums">{{ number_format($staffCount) }}</p>
    </div>
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 px-5 py-4">
        <p class="text-xs font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-1">Academic Year</p>
        <p class="text-lg font-bold text-gray-900 dark:text-white">{{ $selectedYear?->name ?? 'All years' }}</p>
    </div>
</div>

{{-- Export form --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-6">
    <p class="text-xs font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-4">Generate Export</p>

    <form method="POST" action="{{ route('admin.finance.emis.export') }}" class="space-y-4">
    @csrf
        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">
                Academic Year
            </label>
            <select name="year_id" onchange="this.form.submit()"
                    class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 min-w-[220px]">
                <option value="">All Years</option>
                @foreach($academicYears as $yr)
                <option value="{{ $yr->id }}" {{ ($selectedYear?->id == $yr->id) ? 'selected' : '' }}>
                    {{ $yr->name }}
                </option>
                @endforeach
            </select>
            <p class="text-xs text-gray-400 dark:text-slate-500 mt-1">Enrollment is filtered by this year; staff and attendance are school-wide.</p>
        </div>

        {{-- Excel sheets that will be included --}}
        <div class="rounded-xl bg-gray-50 dark:bg-slate-800/50 border border-gray-100 dark:border-slate-700/40 px-4 py-3.5 space-y-1.5">
            <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 mb-2">Sheets included in the export:</p>
            @foreach([
                ['School Profile',     'School name, EMIS code, region, district, circuit, contacts, totals'],
                ['Enrollment',         'Student count by class, programme, and gender'],
                ['Staff',              'All active staff with role, department, and contact'],
                ['Attendance Summary', 'Monthly attendance rates (present / absent / late / excused)'],
            ] as [$sheet, $desc])
            <div class="flex items-start gap-2.5">
                <svg class="w-3.5 h-3.5 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <div>
                    <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $sheet }}</span>
                    <span class="text-xs text-gray-400 dark:text-slate-500 ml-1.5">— {{ $desc }}</span>
                </div>
            </div>
            @endforeach
        </div>

        <div class="flex gap-3">
            <button type="submit" formaction="{{ route('admin.finance.emis.export') }}"
                    class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Download Excel
            </button>
        </div>
    </form>
</div>

</div>
@endsection
