@extends('parent.layout')
@section('page_title','Health Records')

@section('content')
<div class="space-y-5 max-w-3xl">

    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Health Records</h1>
        <p class="text-sm text-slate-400 mt-0.5">{{ $student->full_name }}'s medical information</p>
    </div>

    @if($health)

    {{-- Blood Group Banner --}}
    <div class="bg-gradient-to-br from-red-500 to-rose-600 rounded-2xl p-5 text-white flex items-center gap-5">
        <div class="w-16 h-16 rounded-2xl bg-white/20 flex items-center justify-center flex-shrink-0">
            <span class="text-2xl font-extrabold">{{ $health->blood_group ?? '?' }}</span>
        </div>
        <div>
            <p class="text-xs font-bold opacity-70 uppercase tracking-widest mb-0.5">Blood Group</p>
            <p class="text-3xl font-extrabold">{{ $health->blood_group ?? 'Not recorded' }}</p>
            <p class="text-xs opacity-70 mt-1">Always carry this information in case of emergency</p>
        </div>
    </div>

    {{-- Health summary tiles --}}
    <div class="grid grid-cols-2 gap-4">
        @foreach([
            ['Known Conditions',   $health->known_conditions ?? null,    'bg-amber-50 dark:bg-amber-900/20 border-amber-100',  'text-amber-700',  'text-amber-900'],
            ['Allergies',          $health->allergies ?? null,           'bg-red-50 dark:bg-red-900/20 border-red-100',      'text-red-700',    'text-red-900'],
            ['Current Medications',$health->current_medications ?? null, 'bg-blue-50 dark:bg-blue-900/20 border-blue-100',    'text-blue-700',   'text-blue-900'],
            ['Disabilities',      $health->disabilities ?? null,        'bg-violet-50 border-violet-100','text-violet-700', 'text-violet-900'],
        ] as [$label, $value, $bg, $labelClr, $valClr])
        <div class="{{ $bg }} border rounded-2xl p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider {{ $labelClr }} mb-2">{{ $label }}</p>
            <p class="text-sm {{ $valClr }} font-medium leading-relaxed">{{ $value ?: 'None recorded' }}</p>
        </div>
        @endforeach
    </div>

    {{-- Family Doctor / Emergency --}}
    @if($health->family_doctor_name || $health->family_doctor_phone || $health->emergency_notes)
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 p-5 shadow-sm">
        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Emergency & Doctor</h3>
        @if($health->family_doctor_name || $health->family_doctor_phone)
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold flex-shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
            </div>
            <div>
                <p class="text-sm font-bold text-slate-900">{{ $health->family_doctor_name ?? 'Doctor not specified' }}</p>
                @if($health->family_doctor_phone)
                <p class="text-xs text-emerald-600 font-semibold">{{ $health->family_doctor_phone }}</p>
                @endif
            </div>
        </div>
        @endif
        @if($health->emergency_notes)
        <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-100 rounded-xl p-3">
            <p class="text-[10px] font-bold text-amber-600 uppercase mb-1">Emergency Notes</p>
            <p class="text-xs text-amber-800">{{ $health->emergency_notes }}</p>
        </div>
        @endif
    </div>
    @endif

    @else
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 px-6 py-14 text-center shadow-sm">
        <div class="w-14 h-14 rounded-2xl bg-red-50 dark:bg-red-900/20 flex items-center justify-center mx-auto mb-4">
            <svg class="w-7 h-7 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
        </div>
        <p class="text-sm font-semibold text-slate-500">No health records on file</p>
        <p class="text-xs text-slate-400 mt-1">Health information will appear here once recorded by the school</p>
    </div>
    @endif

    {{-- Visit History --}}
    @if($sickBayVisits->count())
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-50">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Clinic Visit History</h3>
        </div>
        <div class="divide-y divide-slate-50">
            @foreach($sickBayVisits as $visit)
            <div class="px-5 py-4">
                <div class="flex items-start justify-between gap-3 mb-2">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0" style="background:{{ $visit->visitTypeColor() }}15">
                            <svg class="w-4 h-4" style="color:{{ $visit->visitTypeColor() }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-900">{{ $visit->visit_date->format('d F Y') }}</p>
                            <p class="text-[10px] text-slate-400">{{ $visit->visitTypeLabel() }}</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $visit->statusBadgeClass() }}">{{ $visit->statusLabel() }}</span>
                </div>
                <div class="ml-10 space-y-1.5">
                    <div class="bg-slate-50 rounded-xl px-3 py-2">
                        <p class="text-[10px] font-bold text-slate-400 uppercase mb-0.5">Complaint</p>
                        <p class="text-xs text-slate-700">{{ $visit->complaint }}</p>
                    </div>
                    @if($visit->diagnosis)
                    <div class="bg-blue-50 dark:bg-blue-900/20 rounded-xl px-3 py-2">
                        <p class="text-[10px] font-bold text-blue-600 uppercase mb-0.5">Diagnosis</p>
                        <p class="text-xs text-slate-700">{{ $visit->diagnosis }}</p>
                    </div>
                    @endif
                    @if($visit->treatment_given)
                    <div class="bg-emerald-50 dark:bg-emerald-900/20 rounded-xl px-3 py-2">
                        <p class="text-[10px] font-bold text-emerald-600 uppercase mb-0.5">Treatment</p>
                        <p class="text-xs text-slate-700">{{ $visit->treatment_given }}</p>
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Vaccinations --}}
    @if(isset($vaccinations) && $vaccinations->count())
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-50">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Vaccination Records</h3>
        </div>
        <div class="divide-y divide-slate-50">
            @foreach($vaccinations as $vac)
            <div class="px-5 py-3 flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-900">{{ $vac->vaccine_name }}</p>
                    <p class="text-xs text-slate-400">Given: {{ $vac->date_given->format('d M Y') }}
                        @if($vac->next_due_date)
                        &middot; Next due: <span class="{{ $vac->isOverdue() ? 'text-red-500 font-semibold' : '' }}">{{ $vac->next_due_date->format('d M Y') }}{{ $vac->isOverdue() ? ' (OVERDUE)' : '' }}</span>
                        @endif
                    </p>
                </div>
                @if($vac->isOverdue())
                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700">Overdue</span>
                @else
                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Up to date</span>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Incidents --}}
    @if(isset($incidents) && $incidents->count())
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-50">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Incident Reports</h3>
        </div>
        <div class="divide-y divide-slate-50">
            @foreach($incidents as $inc)
            <div class="px-5 py-3">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-sm font-semibold text-slate-900">{{ $inc->incidentTypeLabel() }}</span>
                    <div class="flex items-center gap-1.5">
                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-{{ $inc->severityColor() }}-100 text-{{ $inc->severityColor() }}-700">{{ $inc->severityLabel() }}</span>
                        <span class="text-[10px] text-slate-400">{{ $inc->incident_datetime->format('d M Y') }}</span>
                    </div>
                </div>
                <p class="text-xs text-slate-600">{{ Str::limit($inc->description, 150) }}</p>
                <p class="text-[10px] text-slate-400 mt-1">Location: {{ $inc->location }}</p>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>
@endsection
