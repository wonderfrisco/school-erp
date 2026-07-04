@extends('layouts.app')
@section('page_title', 'Student Health — ' . $student->full_name)
@section('breadcrumb')
<a href="{{ route('admin.health.index') }}" class="hover:text-emerald-600">Health</a>
<span class="mx-2">/</span>
<span>{{ $student->full_name }}</span>
@endsection

@section('content')
@php $hr = $student->healthRecord; @endphp
<div class="space-y-5 max-w-4xl">

{{-- Student header --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5">
    <div class="flex items-start gap-4">
        <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-xl font-bold text-white flex-shrink-0"
             style="background:linear-gradient(135deg,#10b981,#059669)">
            {{ strtoupper(substr($student->full_name, 0, 1)) }}
        </div>
        <div class="flex-1 min-w-0">
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $student->full_name }}</h1>
            <div class="flex flex-wrap items-center gap-3 mt-1 text-sm text-gray-500">
                <span>{{ $student->index_number }}</span>
                @if($student->class) <span>&middot; {{ $student->class->name }}</span> @endif
                @if($hr?->blood_group)
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300">
                    {{ $hr->blood_group }}
                </span>
                @endif
            </div>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            <a href="{{ route('admin.health.health-card', $student) }}" target="_blank"
               class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-xl border border-gray-200 dark:border-gray-600 text-gray-500 dark:text-gray-400 hover:border-emerald-400 hover:text-emerald-600 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                Health Card PDF
            </a>
            @can('manage_health')
            <button onclick="openRecordDrawer()" class="inline-flex items-center gap-1.5 text-sm font-semibold px-3 py-1.5 rounded-xl text-white" style="background:linear-gradient(135deg,#10b981,#059669)">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                Edit Record
            </button>
            @endcan
            <a href="{{ route('admin.health.records') }}" class="text-xs text-gray-400 hover:text-gray-600">← Records</a>
        </div>
    </div>

    {{-- Condition alert --}}
    @if($hr?->hasConditions())
    <div class="mt-4 flex items-start gap-2.5 text-sm text-red-700 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl px-4 py-3">
        <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        <div>
            <p class="font-semibold">Medical Alert</p>
            <p class="mt-0.5 text-xs">{{ $hr->conditionAlert() }}</p>
        </div>
    </div>
    @endif
</div>

{{-- Quick stats --}}
<div class="grid grid-cols-3 gap-3">
    <div class="card p-3 text-center">
        <p class="text-xl font-extrabold text-blue-600">{{ $visitCount }}</p>
        <p class="text-[10px] text-gray-400">Total Visits</p>
    </div>
    <div class="card p-3 text-center">
        <p class="text-xl font-extrabold text-orange-500">{{ $admissionCount }}</p>
        <p class="text-[10px] text-gray-400">Sick Bay Admissions</p>
    </div>
    <div class="card p-3 text-center">
        <p class="text-xl font-extrabold text-red-500">{{ $referralCount }}</p>
        <p class="text-[10px] text-gray-400">Hospital Referrals</p>
    </div>
</div>

{{-- Tabs --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm"
     x-data="{ tab: 'record' }">

    <nav class="flex items-center gap-1 px-4 pt-3 pb-0 border-b border-gray-100 dark:border-gray-700 overflow-x-auto">
        @php
            $stabs = [
                ['key'=>'record',       'label'=>'Health Record', 'path'=>'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                ['key'=>'visits',       'label'=>'Visits ('.$visits->total().')', 'path'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                ['key'=>'vaccinations', 'label'=>'Vaccinations ('.$vaccinations->count().')', 'path'=>'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z'],
                ['key'=>'incidents',    'label'=>'Incidents ('.$incidents->count().')', 'path'=>'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
            ];
        @endphp
        @foreach($stabs as $st)
        <button @click="tab='{{ $st['key'] }}'"
                :class="tab==='{{ $st['key'] }}' ? 'border-emerald-500 text-emerald-600 dark:text-emerald-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                class="flex items-center gap-1.5 px-3 py-2.5 text-sm font-semibold rounded-t-lg border-b-2 -mb-px transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $st['path'] }}"/></svg>
            {{ $st['label'] }}
        </button>
        @endforeach
    </nav>

    {{-- Health Record tab --}}
    <div x-show="tab==='record'" class="p-5">
        @if(!$hr)
        <div class="py-10 text-center">
            <p class="text-sm text-gray-500">No health record on file for this student.</p>
            @can('manage_health')
            <button onclick="openRecordDrawer()" class="mt-3 text-sm text-emerald-600 hover:text-emerald-700 font-medium">+ Create Health Record</button>
            @endcan
        </div>
        @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            {{-- Basic vitals --}}
            <div class="space-y-3">
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400">Vitals &amp; Identification</h4>
                @foreach([
                    ['Blood Group', $hr->blood_group],
                    ['Height', $hr->height_cm ? $hr->height_cm . ' cm' : null],
                    ['Weight', $hr->weight_kg ? $hr->weight_kg . ' kg' : null],
                    ['BMI', $hr->bmi() ? $hr->bmi() . ' kg/m²' : null],
                    ['Last Physical Exam', $hr->last_physical_exam?->format('d M Y')],
                ] as [$label, $val])
                @if($val)
                <div class="flex items-baseline justify-between py-2 border-b border-gray-50 dark:border-gray-700">
                    <span class="text-xs text-gray-400">{{ $label }}</span>
                    <span class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $val }}</span>
                </div>
                @endif
                @endforeach
            </div>

            {{-- Medical details --}}
            <div class="space-y-3">
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400">Medical Details</h4>
                @foreach([
                    ['Known Conditions', $hr->known_conditions],
                    ['Allergies', $hr->allergies],
                    ['Current Medications', $hr->current_medications],
                    ['Disabilities', $hr->disabilities],
                    ['Vision Notes', $hr->vision_notes],
                    ['Hearing Notes', $hr->hearing_notes],
                ] as [$label, $val])
                @if($val)
                <div class="py-2 border-b border-gray-50 dark:border-gray-700">
                    <span class="text-xs text-gray-400">{{ $label }}</span>
                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100 mt-0.5">{{ $val }}</p>
                </div>
                @endif
                @endforeach
            </div>

            {{-- Emergency / Doctor --}}
            @if($hr->family_doctor_name || $hr->family_doctor_phone || $hr->emergency_notes || $student->primaryGuardian)
            <div class="md:col-span-2 space-y-3">
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400">Emergency &amp; Doctor</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @if($student->primaryGuardian)
                    <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 p-3">
                        <p class="text-xs text-gray-400 mb-1">Primary Guardian</p>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $student->primaryGuardian->full_name }}</p>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $student->primaryGuardian->phone }}</p>
                    </div>
                    @endif
                    @if($hr->family_doctor_name || $hr->family_doctor_phone)
                    <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 p-3">
                        <p class="text-xs text-gray-400 mb-1">Family Doctor</p>
                        @if($hr->family_doctor_name)<p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $hr->family_doctor_name }}</p>@endif
                        @if($hr->family_doctor_phone)<p class="text-xs text-gray-400 mt-0.5">{{ $hr->family_doctor_phone }}</p>@endif
                    </div>
                    @endif
                    @if($hr->emergency_notes)
                    <div class="md:col-span-2 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-3">
                        <p class="text-xs text-amber-700 dark:text-amber-400 font-semibold mb-1">Emergency Notes</p>
                        <p class="text-sm text-amber-800 dark:text-amber-300">{{ $hr->emergency_notes }}</p>
                    </div>
                    @endif
                </div>
            </div>
            @endif
        </div>
        @endif
    </div>

    {{-- Visit History tab --}}
    <div x-show="tab==='visits'" x-cloak class="p-5">
        @can('manage_health')
        <div class="flex justify-end mb-4">
            <button onclick="openVisitFormStudent({{ $student->id }})"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold px-3 py-1.5 rounded-xl text-white"
                    style="background:linear-gradient(135deg,#10b981,#059669)">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Log Visit
            </button>
        </div>
        @endcan
        @if($visits->isEmpty())
        <p class="text-center text-sm text-gray-400 py-8">No clinic visits on record for this student.</p>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-gray-800">
                        <th class="tbl-th">Date</th>
                        <th class="tbl-th">Type</th>
                        <th class="tbl-th">Complaint</th>
                        <th class="tbl-th">Diagnosis</th>
                        <th class="tbl-th">Medication</th>
                        <th class="tbl-th">Status</th>
                        <th class="tbl-th text-right">PDF</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
                    @foreach($visits as $v)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                        <td class="tbl-td whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $v->visit_date->format('d M Y') }}</div>
                            @if($v->visit_time)<div class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($v->visit_time)->format('H:i') }}</div>@endif
                        </td>
                        <td class="tbl-td">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                  style="background:{{ $v->visitTypeColor() }}1a; color:{{ $v->visitTypeColor() }}">{{ $v->visitTypeLabel() }}</span>
                        </td>
                        <td class="tbl-td max-w-[140px]"><p class="text-sm truncate" title="{{ $v->complaint }}">{{ $v->complaint }}</p></td>
                        <td class="tbl-td max-w-[120px] text-gray-500"><p class="text-sm truncate">{{ $v->diagnosis ?? '—' }}</p></td>
                        <td class="tbl-td max-w-[120px] text-gray-500"><p class="text-sm truncate">{{ $v->medication ?? '—' }}</p></td>
                        <td class="tbl-td">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $v->statusBadgeClass() }}">{{ $v->statusLabel() }}</span>
                        </td>
                        <td class="tbl-td text-right">
                            <div class="flex items-center gap-2 justify-end">
                                @if($v->dispensedMedications->isNotEmpty())
                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-blue-50 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400" title="{{ $v->dispensedMedications->map(fn($dm) => $dm->medication?->name . ' x' . $dm->quantity_dispensed)->implode(', ') }}">
                                    {{ $v->dispensedMedications->count() }} meds
                                </span>
                                @endif
                                <a href="{{ route('admin.health.sick-note', $v) }}" target="_blank"
                                   class="text-xs text-emerald-600 hover:text-emerald-700 font-medium">Note</a>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($visits->hasPages())
        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800">{{ $visits->links() }}</div>
        @endif
        @endif
    </div>

    {{-- Vaccinations tab --}}
    <div x-show="tab==='vaccinations'" x-cloak class="p-5">
        @can('manage_health')
        <div class="flex justify-end mb-4">
            <button onclick="document.getElementById('vacc-form-area').classList.toggle('hidden')"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold px-3 py-1.5 rounded-xl text-white"
                    style="background:linear-gradient(135deg,#10b981,#059669)">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add Vaccination
            </button>
        </div>
        <div id="vacc-form-area" class="hidden mb-5 rounded-xl border border-gray-200 dark:border-gray-700 p-4 bg-gray-50 dark:bg-gray-700/30">
            <form method="POST" action="{{ route('admin.health.vaccination.store', $student) }}" class="grid grid-cols-2 gap-3">
                @csrf
                <div class="col-span-2 md:col-span-1"><label class="form-label">Vaccine Name <span class="text-red-500">*</span></label><input type="text" name="vaccine_name" required class="form-input w-full" placeholder="e.g. Hepatitis B, Yellow Fever"></div>
                <div><label class="form-label">Date Given <span class="text-red-500">*</span></label><input type="date" name="date_given" required class="form-input w-full"></div>
                <div><label class="form-label">Next Due Date</label><input type="date" name="next_due_date" class="form-input w-full"></div>
                <div><label class="form-label">Given By</label><input type="text" name="given_by" class="form-input w-full" placeholder="Nurse / clinic name"></div>
                <div><label class="form-label">Batch Number</label><input type="text" name="batch_number" class="form-input w-full"></div>
                <div class="col-span-2"><label class="form-label">Notes</label><input type="text" name="notes" class="form-input w-full"></div>
                <div class="col-span-2 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('vacc-form-area').classList.add('hidden')" class="px-3 py-1.5 text-sm text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50">Cancel</button>
                    <button type="submit" class="px-4 py-1.5 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg">Save</button>
                </div>
            </form>
        </div>
        @endcan

        @if($vaccinations->isEmpty())
        <p class="text-center text-sm text-gray-400 py-8">No vaccination records on file.</p>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-gray-800">
                        <th class="tbl-th">Vaccine</th>
                        <th class="tbl-th">Date Given</th>
                        <th class="tbl-th">Next Due</th>
                        <th class="tbl-th">Given By</th>
                        <th class="tbl-th">Batch</th>
                        @can('manage_health')<th class="tbl-th text-right">Actions</th>@endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
                    @foreach($vaccinations as $vacc)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                        <td class="tbl-td font-medium text-gray-900 dark:text-gray-100">{{ $vacc->vaccine_name }}</td>
                        <td class="tbl-td whitespace-nowrap">{{ $vacc->date_given->format('d M Y') }}</td>
                        <td class="tbl-td whitespace-nowrap">
                            @if($vacc->next_due_date)
                            <span class="{{ $vacc->isOverdue() ? 'text-red-600 font-semibold' : 'text-gray-600 dark:text-gray-400' }}">
                                {{ $vacc->next_due_date->format('d M Y') }}
                                @if($vacc->isOverdue()) <span class="text-xs">(overdue)</span>@endif
                            </span>
                            @else — @endif
                        </td>
                        <td class="tbl-td text-gray-500">{{ $vacc->given_by ?? '—' }}</td>
                        <td class="tbl-td text-gray-500 text-xs">{{ $vacc->batch_number ?? '—' }}</td>
                        @can('manage_health')
                        <td class="tbl-td text-right">
                            <form method="POST" action="{{ route('admin.health.vaccination.destroy', $vacc) }}">
                                @csrf @method('DELETE')
                                <button type="submit" onclick="return confirm('Delete this vaccination record?')"
                                        class="text-xs text-red-500 hover:text-red-700">Delete</button>
                            </form>
                        </td>
                        @endcan
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    {{-- Incidents tab --}}
    <div x-show="tab==='incidents'" x-cloak class="p-5">
        @if($incidents->isEmpty())
        <p class="text-center text-sm text-gray-400 py-8">No incidents reported for this student.</p>
        @else
        <div class="space-y-3">
            @foreach($incidents as $inc)
            @php $sc = $inc->severityColor(); $stc = $inc->statusColor(); @endphp
            <a href="{{ route('admin.health.incidents.show', $inc) }}" class="block rounded-xl border border-gray-100 dark:border-gray-700 p-4 hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                <div class="flex items-center justify-between mb-1">
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-{{ $sc }}-50 text-{{ $sc }}-700 dark:bg-{{ $sc }}-900/20 dark:text-{{ $sc }}-400">{{ $inc->severityLabel() }}</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-{{ $stc }}-50 text-{{ $stc }}-700 dark:bg-{{ $stc }}-900/20 dark:text-{{ $stc }}-400">{{ $inc->statusLabel() }}</span>
                        <span class="text-xs text-gray-400">{{ $inc->incidentTypeLabel() }}</span>
                    </div>
                    <span class="text-[10px] text-gray-400">{{ $inc->incident_datetime->format('d M Y, H:i') }}</span>
                </div>
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ Str::limit($inc->description, 120) }}</p>
                <p class="text-[10px] text-gray-400 mt-1">{{ $inc->location }}</p>
            </a>
            @endforeach
        </div>
        @endif
    </div>

</div>

{{-- ── Log Visit Form (quick inline, student pre-set) ── --}}
<div id="student-visit-form-wrap" class="hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5">
    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Log Clinic Visit — {{ $student->full_name }}</h3>
    <form method="POST" action="{{ route('admin.health.visit.store', $student) }}" enctype="multipart/form-data" class="grid grid-cols-2 gap-4">
        @csrf
        <div><label class="form-label">Visit Date <span class="text-red-500">*</span></label><input type="date" name="visit_date" value="{{ today()->toDateString() }}" required class="form-input w-full"></div>
        <div><label class="form-label">Visit Time</label><input type="time" name="visit_time" class="form-input w-full"></div>
        <div class="col-span-2">
            <label class="form-label">Visit Type <span class="text-red-500">*</span></label>
            <select name="visit_type" required class="form-select w-full">
                @foreach(['illness'=>'Illness','injury'=>'Injury','mental_health'=>'Mental Health','routine'=>'Routine Check','other'=>'Other'] as $v=>$l)
                <option value="{{ $v }}">{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-span-2"><label class="form-label">Complaint <span class="text-red-500">*</span></label><textarea name="complaint" rows="2" required class="form-input w-full resize-none"></textarea></div>
        <div><label class="form-label">Diagnosis</label><textarea name="diagnosis" rows="2" class="form-input w-full resize-none"></textarea></div>
        <div><label class="form-label">Treatment Given</label><textarea name="treatment_given" rows="2" class="form-input w-full resize-none"></textarea></div>
        <div><label class="form-label">Medication</label><input type="text" name="medication" class="form-input w-full"></div>
        <div>
            <label class="form-label">Attended By</label>
            <select name="attending_staff_id" class="form-select w-full">
                <option value="">Select staff...</option>
                @foreach($staffList as $staff)
                <option value="{{ $staff->id }}">{{ $staff->full_name }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="form-label">Follow-up Date</label><input type="date" name="follow_up_date" class="form-input w-full"></div>
        <div><label class="form-label">Attachment</label><input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="form-input w-full text-sm"></div>
        <div class="col-span-2 flex items-center gap-6">
            <label class="flex items-center gap-2 cursor-pointer"><input type="hidden" name="admitted_to_sick_bay" value="0"><input type="checkbox" name="admitted_to_sick_bay" value="1" class="h-4 w-4 rounded border-gray-300 text-emerald-500"><span class="text-sm text-gray-700 dark:text-gray-300">Admit to Sick Bay</span></label>
            <label class="flex items-center gap-2 cursor-pointer"><input type="hidden" name="referred_to_hospital" value="0"><input type="checkbox" name="referred_to_hospital" value="1" class="h-4 w-4 rounded border-gray-300 text-red-500"><span class="text-sm text-gray-700 dark:text-gray-300">Referred to Hospital</span></label>
        </div>
        <div class="col-span-2 flex justify-end gap-2">
            <button type="button" onclick="document.getElementById('student-visit-form-wrap').classList.add('hidden')" class="px-3 py-1.5 text-sm text-gray-600 border border-gray-300 rounded-xl hover:bg-gray-50">Cancel</button>
            <button type="submit" class="px-5 py-2 text-sm font-semibold text-white rounded-xl" style="background:linear-gradient(135deg,#10b981,#059669)">Save Visit</button>
        </div>
    </form>
</div>

{{-- ── Edit Health Record Drawer ── --}}
<div id="health-record-drawer" class="fixed inset-0 z-50 flex justify-end"
     x-data="{ open: false, init(){ window.addEventListener('open-health-record-drawer', ()=>{ this.open=true; }); } }"
     x-show="open" x-cloak
     @keydown.escape.window="open=false">
    <div class="absolute inset-0 bg-black/40" x-show="open" x-transition.opacity @click="open=false"></div>
    <div class="relative w-full max-w-lg bg-white dark:bg-gray-900 h-full shadow-2xl flex flex-col"
         x-show="open"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200"  x-transition:leave-start="translate-x-0"  x-transition:leave-end="translate-x-full">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex-shrink-0">
            <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">Edit Health Record</h2>
            <button @click="open=false" class="text-gray-400 hover:text-gray-600"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="flex-1 overflow-y-auto px-6 py-5">
            <form id="health-record-form" method="POST" action="{{ route('admin.health.record.store', $student) }}">
                @csrf
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">Vitals</h4>
                <div class="grid grid-cols-3 gap-3 mb-4">
                    <div>
                        <label class="form-label">Blood Group</label>
                        <select name="blood_group" class="form-select w-full">
                            <option value="">Unknown</option>
                            @foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg)
                            <option value="{{ $bg }}" {{ $hr?->blood_group === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="form-label">Height (cm)</label><input type="number" name="height_cm" step="0.1" min="0" max="300" value="{{ $hr?->height_cm }}" class="form-input w-full" placeholder="e.g. 165.5"></div>
                    <div><label class="form-label">Weight (kg)</label><input type="number" name="weight_kg" step="0.1" min="0" max="300" value="{{ $hr?->weight_kg }}" class="form-input w-full" placeholder="e.g. 55.0"></div>
                </div>
                <div class="mb-4"><label class="form-label">Last Physical Exam</label><input type="date" name="last_physical_exam" value="{{ $hr?->last_physical_exam?->toDateString() }}" class="form-input w-full"></div>

                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3 mt-5">Medical Details</h4>
                <div class="space-y-3 mb-4">
                    @foreach([
                        ['known_conditions','Known Conditions','Chronic illnesses, long-term conditions…'],
                        ['allergies','Allergies','Food, drug, environmental allergies…'],
                        ['current_medications','Current Medications','Ongoing prescriptions…'],
                        ['disabilities','Disabilities / Special Needs','Physical or learning disabilities…'],
                        ['vision_notes','Vision Notes','Wears glasses, colour blind, etc.'],
                        ['hearing_notes','Hearing Notes','Hearing aid, partial hearing loss, etc.'],
                    ] as [$name, $label, $ph])
                    <div>
                        <label class="form-label">{{ $label }}</label>
                        <textarea name="{{ $name }}" rows="2" class="form-input w-full resize-none text-sm" placeholder="{{ $ph }}">{{ $hr?->$name }}</textarea>
                    </div>
                    @endforeach
                </div>

                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3 mt-5">Emergency &amp; Doctor</h4>
                <div class="space-y-3">
                    <div><label class="form-label">Family Doctor Name</label><input type="text" name="family_doctor_name" value="{{ $hr?->family_doctor_name }}" class="form-input w-full" placeholder="Dr. Mensah"></div>
                    <div><label class="form-label">Family Doctor Phone</label><input type="text" name="family_doctor_phone" value="{{ $hr?->family_doctor_phone }}" class="form-input w-full" placeholder="+233…"></div>
                    <div><label class="form-label">Emergency Notes</label><textarea name="emergency_notes" rows="2" class="form-input w-full resize-none text-sm" placeholder="Any critical notes for emergencies…">{{ $hr?->emergency_notes }}</textarea></div>
                </div>
            </form>
        </div>
        <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex gap-3 justify-end flex-shrink-0">
            <button type="button" @click="open=false" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
            <button type="submit" form="health-record-form" class="px-5 py-2 text-sm font-semibold text-white rounded-xl" style="background:linear-gradient(135deg,#10b981,#059669)">Save Record</button>
        </div>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
function openRecordDrawer() {
    window.dispatchEvent(new CustomEvent('open-health-record-drawer'));
}
function openVisitFormStudent(studentId) {
    document.getElementById('student-visit-form-wrap').classList.remove('hidden');
    document.getElementById('student-visit-form-wrap').scrollIntoView({ behavior: 'smooth' });
}
</script>
@endpush
