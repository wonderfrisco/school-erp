@extends('layouts.app')
@section('page_title', 'Sick Bay')
@section('breadcrumb')<a href="{{ route('admin.health.index') }}" class="hover:text-emerald-600">Health</a><span class="mx-2">/</span><span>Sick Bay</span>@endsection

@section('content')
<div class="space-y-5">

{{-- Header --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#10b981,#059669)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Health &amp; Clinic</h1>
            <p class="text-sm text-gray-400 mt-0.5">Clinic visits, sick bay &amp; student medical records</p>
        </div>
    </div>
    @can('manage_health')
    <a href="{{ route('admin.health.index') }}"
       class="inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2 rounded-xl text-white shadow-sm"
       style="background:linear-gradient(135deg,#10b981,#059669)">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Log Visit
    </a>
    @endcan
</div>

@if(session('success'))
<div class="rounded-xl bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 px-4 py-3 text-sm text-green-700 dark:text-green-300">{{ session('success') }}</div>
@endif

{{-- Stats --}}
@php
    $statCards = [
        ['label'=>'Visits Today',  'value'=>$stats['today'],    'color'=>'#3b82f6','bg'=>'#eff6ff','sub'=>'clinic visits recorded today',   'path'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        ['label'=>'In Sick Bay',   'value'=>$stats['admitted'], 'color'=>'#f97316','bg'=>'#fff7ed','sub'=>'students currently admitted',     'path'=>'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
        ['label'=>'This Month',    'value'=>$stats['month'],   'color'=>'#10b981','bg'=>'#ecfdf5','sub'=>'total visits this month',         'path'=>'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['label'=>'Referred',      'value'=>$stats['referred'],'color'=>'#ef4444','bg'=>'#fef2f2','sub'=>'hospital referrals this month',   'path'=>'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
    ];
@endphp
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    @foreach($statCards as $sc)
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-4 flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:{{ $sc['bg'] }}">
            <svg class="w-5 h-5" style="color:{{ $sc['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $sc['path'] }}"/></svg>
        </div>
        <div class="min-w-0">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white leading-none">{{ $sc['value'] }}</p>
            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mt-0.5">{{ $sc['label'] }}</p>
            <p class="text-[10px] text-gray-400 mt-0.5 truncate">{{ $sc['sub'] }}</p>
        </div>
    </div>
    @endforeach
</div>

{{-- Tabs --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
    <nav class="flex items-center gap-1 px-4 pt-3 pb-0 border-b border-gray-100 dark:border-gray-700">
        @php
            $tabs = [
                ['route'=>'admin.health.index',    'label'=>'Overview', 'path'=>'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                ['route'=>'admin.health.sick-bay', 'label'=>'Sick Bay', 'path'=>'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z', 'badge'=>$stats['admitted']],
                ['route'=>'admin.health.analytics','label'=>'Analytics','path'=>'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
            ];
        @endphp
        @foreach($tabs as $tab)
        @php $active = request()->routeIs($tab['route']); @endphp
        <a href="{{ route($tab['route']) }}"
           class="flex items-center gap-1.5 px-3 py-2.5 text-sm font-semibold rounded-t-lg border-b-2 -mb-px transition-colors
                  {{ $active ? 'border-emerald-500 text-emerald-600 dark:text-emerald-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['path'] }}"/></svg>
            {{ $tab['label'] }}
            @if(!empty($tab['badge']) && $tab['badge'] > 0)
            <span class="ml-1 min-w-[18px] h-[18px] rounded-full bg-orange-500 text-white text-[10px] font-bold flex items-center justify-center px-1">{{ $tab['badge'] }}</span>
            @endif
        </a>
        @endforeach
    </nav>

    <div class="p-5 space-y-5">

        {{-- Currently admitted --}}
        @if($admitted->isEmpty())
        <div class="py-10 text-center">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Sick bay is clear</p>
            <p class="text-xs text-gray-400 mt-1">No students are currently admitted</p>
        </div>
        @else
        <div>
            <h3 class="text-sm font-bold text-orange-700 dark:text-orange-400 uppercase tracking-wide mb-3 flex items-center gap-2">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-orange-500"></span>
                </span>
                Currently Admitted ({{ $admitted->count() }})
            </h3>
            <div class="space-y-3">
                @foreach($admitted as $v)
                <div class="rounded-xl border border-orange-200 dark:border-orange-800 bg-orange-50 dark:bg-orange-900/10 p-4">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-full bg-orange-200 dark:bg-orange-800 text-orange-700 dark:text-orange-300 flex items-center justify-center text-sm font-bold flex-shrink-0">
                            {{ strtoupper(substr($v->student?->full_name ?? '?', 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <a href="{{ route('admin.health.show', $v->student) }}" class="font-semibold text-gray-900 dark:text-gray-100 hover:text-emerald-600 dark:hover:text-emerald-400">{{ $v->student?->full_name }}</a>
                                    <span class="text-xs text-gray-400 ml-2">{{ $v->student?->class?->name }}</span>
                                </div>
                                <span class="text-xs text-orange-600 dark:text-orange-400 font-medium flex-shrink-0 bg-orange-100 dark:bg-orange-900/30 px-2 py-0.5 rounded-full">
                                    {{ $v->admittedSince() }}
                                </span>
                            </div>

                            {{-- Condition alert --}}
                            @if($v->student?->healthRecord?->hasConditions())
                            <div class="mt-2 flex items-start gap-1.5 text-xs text-red-700 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg px-2.5 py-1.5">
                                <svg class="w-3.5 h-3.5 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>{{ $v->student->healthRecord->conditionAlert() }}</span>
                            </div>
                            @endif

                            <div class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-xs text-gray-600 dark:text-gray-400">
                                <div><span class="font-medium">Complaint:</span> {{ $v->complaint }}</div>
                                @if($v->diagnosis)<div><span class="font-medium">Diagnosis:</span> {{ $v->diagnosis }}</div>@endif
                                @if($v->medication)<div><span class="font-medium">Medication:</span> {{ $v->medication }}</div>@endif
                                @if($v->attended_by_name)<div><span class="font-medium">Attended by:</span> {{ $v->attended_by_name }}</div>@endif
                                <div><span class="font-medium">Admitted:</span> {{ $v->visit_date->format('d M Y') }}</div>
                            </div>

                            @can('manage_health')
                            <div class="mt-3 flex items-center gap-2">
                                <button type="button" onclick="openDischargeModal({{ $v->id }})"
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg text-white bg-emerald-600 hover:bg-emerald-700 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                    Discharge
                                </button>
                                <a href="{{ route('admin.health.sick-note', $v) }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    Sick Note
                                </a>
                            </div>
                            @endcan
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Today's outpatient visits --}}
        @if($todayVisits->isNotEmpty())
        <div>
            <h3 class="text-sm font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-3">Today's Clinic Visits ({{ $todayVisits->count() }})</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <th class="tbl-th">Student</th>
                            <th class="tbl-th">Type</th>
                            <th class="tbl-th">Complaint</th>
                            <th class="tbl-th">Treatment</th>
                            <th class="tbl-th">Status</th>
                            <th class="tbl-th text-right">Sick Note</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
                        @foreach($todayVisits as $v)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="tbl-td">
                                <a href="{{ route('admin.health.show', $v->student) }}" class="font-medium text-gray-900 dark:text-gray-100 hover:text-emerald-600">{{ $v->student?->full_name }}</a>
                                <div class="text-xs text-gray-400">{{ $v->student?->class?->name }}</div>
                            </td>
                            <td class="tbl-td">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                      style="background:{{ $v->visitTypeColor() }}1a; color:{{ $v->visitTypeColor() }}">
                                    {{ $v->visitTypeLabel() }}
                                </span>
                            </td>
                            <td class="tbl-td text-sm text-gray-700 dark:text-gray-300 max-w-[160px]"><p class="truncate">{{ $v->complaint }}</p></td>
                            <td class="tbl-td text-sm text-gray-500 max-w-[140px]"><p class="truncate">{{ $v->treatment_given ?? '—' }}</p></td>
                            <td class="tbl-td">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $v->statusBadgeClass() }}">{{ $v->statusLabel() }}</span>
                            </td>
                            <td class="tbl-td text-right">
                                <a href="{{ route('admin.health.sick-note', $v) }}" target="_blank"
                                   class="text-xs text-emerald-600 hover:text-emerald-700 font-medium">PDF</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>

{{-- Discharge modal --}}
<div id="discharge-modal" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4" style="display:none!important">
    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-sm p-6">
        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Discharge Student</h3>
        <form id="discharge-form" method="POST">
            @csrf @method('PATCH')
            <div class="mb-3"><label class="form-label">Discharge Notes</label><textarea name="discharge_notes" rows="3" class="form-input w-full resize-none" placeholder="Condition on discharge, follow-up instructions…"></textarea></div>
            <div class="mb-4">
                <label class="form-label">Outcome</label>
                <select name="discharge_outcome" class="form-select w-full">
                    <option value="recovered">Recovered — sent back to class</option>
                    <option value="collected_by_parent">Collected by parent/guardian</option>
                    <option value="referred">Referred to hospital</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="flex gap-3 justify-end">
                <button type="button" onclick="closeDischargeModal()" class="px-4 py-2 text-sm font-medium text-gray-700 border border-gray-300 rounded-xl hover:bg-gray-50">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl">Confirm Discharge</button>
            </div>
        </form>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
function openDischargeModal(visitId) {
    document.getElementById('discharge-form').action = '/admin/health/visits/' + visitId + '/discharge';
    document.getElementById('discharge-modal').style.setProperty('display','flex','important');
}
function closeDischargeModal() { document.getElementById('discharge-modal').style.setProperty('display','none','important'); }
</script>
@endpush
