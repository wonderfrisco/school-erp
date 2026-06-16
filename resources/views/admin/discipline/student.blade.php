@extends('layouts.app')
@section('page_title', 'Student Discipline History')
@section('breadcrumb')
<a href="{{ route('admin.discipline.index') }}" class="hover:text-red-600 transition-colors">Discipline</a>
<span class="mx-2 text-gray-300">/</span><span>{{ $student->full_name }}</span>
@endsection

@section('content')
@php
    $sevCfg = [
        'minor'            => ['label'=>'Minor',           'color'=>'#6b7280','bg'=>'rgba(107,114,128,0.1)'],
        'moderate'         => ['label'=>'Moderate',        'color'=>'#f59e0b','bg'=>'rgba(245,158,11,0.1)'],
        'serious'          => ['label'=>'Serious',         'color'=>'#f97316','bg'=>'rgba(249,115,22,0.1)'],
        'gross_misconduct' => ['label'=>'Gross Misconduct','color'=>'#ef4444','bg'=>'rgba(239,68,68,0.1)'],
    ];
    $staCfg = [
        'open'         => ['label'=>'Open',         'color'=>'#ef4444'],
        'under_review' => ['label'=>'Under Review', 'color'=>'#f59e0b'],
        'action_taken' => ['label'=>'Action Taken', 'color'=>'#3b82f6'],
        'closed'       => ['label'=>'Closed',       'color'=>'#059669'],
    ];
@endphp

<div class="space-y-5">

{{-- Student header card --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1.5" style="background:{{ $isRepeatOffender ? 'linear-gradient(to right,#dc2626,#7f1d1d)' : 'linear-gradient(to right,#ef4444,#f97316)' }}"></div>
    <div class="flex flex-wrap items-center gap-5 p-5">
        {{-- Avatar --}}
        <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-2xl font-extrabold flex-shrink-0 text-white shadow-sm"
             style="background:{{ $isRepeatOffender ? 'linear-gradient(135deg,#dc2626,#7f1d1d)' : 'linear-gradient(135deg,#ef4444,#f97316)' }}">
            {{ mb_strtoupper(mb_substr($student->full_name, 0, 1)) }}
        </div>
        {{-- Info --}}
        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $student->full_name }}</h1>
                @if($isRepeatOffender)
                <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-0.5 rounded-full text-white"
                      style="background:#dc2626">
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    Repeat Offender
                </span>
                @endif
            </div>
            <p class="text-sm text-gray-500 mt-0.5">
                {{ $student->index_number }}
                @if($student->class) &bull; {{ $student->class->name }} @endif
            </p>
        </div>
        {{-- Strike counters --}}
        <div class="flex items-center gap-4">
            <div class="text-center">
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $records->count() }}</p>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Total</p>
            </div>
            <div class="w-px h-10 bg-gray-200 dark:bg-gray-700"></div>
            <div class="text-center">
                <p class="text-2xl font-extrabold {{ $openCount > 0 ? 'text-red-600' : 'text-gray-900 dark:text-white' }}">{{ $openCount }}</p>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Open</p>
            </div>
            <div class="w-px h-10 bg-gray-200 dark:bg-gray-700"></div>
            <div class="text-center">
                <p class="text-2xl font-extrabold {{ $pendingSanctions > 0 ? 'text-amber-600' : 'text-gray-900 dark:text-white' }}">{{ $pendingSanctions }}</p>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Pending</p>
            </div>
            <div class="w-px h-10 bg-gray-200 dark:bg-gray-700"></div>
            <div class="text-center">
                <p class="text-2xl font-extrabold text-emerald-600">{{ $rewards->count() }}</p>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Awards</p>
            </div>
        </div>
    </div>
</div>

@if(session('success'))
<div class="px-5 py-3 text-sm font-medium text-emerald-700 bg-emerald-50 dark:bg-emerald-900/20 rounded-2xl border border-emerald-100 dark:border-emerald-800">
    {{ session('success') }}
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- ── Incident timeline (2/3 width) ── --}}
    <div class="lg:col-span-2 space-y-3">
        <h2 class="text-xs font-bold text-gray-400 uppercase tracking-widest px-1">Incident History</h2>

        @forelse($records as $r)
        @php
            $sev = $sevCfg[$r->severity] ?? $sevCfg['minor'];
            $sta = $staCfg[$r->status ?? 'open'] ?? $staCfg['open'];
        @endphp
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden group">
            <div class="h-0.5" style="background:{{ $sev['color'] }}"></div>
            <div class="p-4">
                <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex text-[11px] font-bold px-2 py-0.5 rounded-full"
                              style="background:{{ $sev['bg'] }};color:{{ $sev['color'] }}">
                            {{ $sev['label'] }}
                        </span>
                        <span class="inline-flex text-[11px] font-bold px-2 py-0.5 rounded-full"
                              style="background:rgba({{ $sta['color'] === '#ef4444' ? '239,68,68' : ($sta['color'] === '#f59e0b' ? '245,158,11' : ($sta['color'] === '#3b82f6' ? '59,130,246' : '5,150,105')) }},0.1);color:{{ $sta['color'] }}">
                            {{ $sta['label'] }}
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-400">
                        {{ $r->incident_date?->format('d M Y') }}
                        @if($r->time_of_incident) &bull; {{ \Carbon\Carbon::parse($r->time_of_incident)->format('H:i') }} @endif
                    </p>
                </div>
                <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $r->offense?->name }}</p>
                @if($r->location)
                <p class="text-xs text-gray-400 mt-0.5">
                    <svg class="w-3 h-3 inline-block mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    {{ $r->location }}
                </p>
                @endif
                <p class="text-xs text-gray-600 dark:text-gray-400 mt-2 leading-relaxed">{{ $r->description }}</p>

                @if(($r->sanction_type ?? 'none') !== 'none')
                <div class="mt-3 flex flex-wrap items-center gap-2 pt-2.5" style="border-top:1px dashed rgba(0,0,0,0.08)">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Sanction:</span>
                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $r->sanctionLabel() }}</span>
                    @if($r->hasDatedSanction() && $r->sanction_start_date)
                    <span class="text-xs text-gray-400">
                        {{ $r->sanction_start_date->format('d M') }}
                        @if($r->sanction_end_date) – {{ $r->sanction_end_date->format('d M Y') }} @endif
                    </span>
                    @endif
                    @if($r->sanction_completed)
                    <span class="inline-flex items-center gap-0.5 text-[10px] font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-900/20 px-1.5 py-0.5 rounded">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        Completed
                    </span>
                    @endif
                </div>
                @endif

                @if($r->action_taken)
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2 italic">Action: {{ $r->action_taken }}</p>
                @endif

                <div class="flex items-center justify-between mt-3 pt-2.5" style="border-top:1px dashed rgba(0,0,0,0.08)">
                    <div class="flex items-center gap-1 text-[11px] text-gray-400">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        Reported by {{ $r->reportedBy?->name ?? 'Staff' }}
                    </div>
                    <div class="flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity">
                        @can('manage_discipline')
                        @if(in_array($r->sanction_type??'none', ['suspension','expulsion','deboardenisation']))
                        <a href="{{ route('admin.discipline.records.letter', $r) }}" target="_blank"
                           class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-purple-600 hover:bg-purple-50 transition-colors" title="Generate letter">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        </a>
                        @endif
                        <form method="POST" action="{{ route('admin.discipline.records.destroy', $r) }}"
                              onsubmit="return confirm('Delete this record?')" class="inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="Delete">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-12 text-center text-gray-400">
            <svg class="w-10 h-10 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm font-medium">No discipline records</p>
            <p class="text-xs mt-1">This student has a clean record</p>
        </div>
        @endforelse
    </div>

    {{-- ── Right sidebar (1/3 width) ── --}}
    <div class="space-y-5">

        {{-- Log quick incident --}}
        @can('manage_discipline')
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="h-1" style="background:linear-gradient(to right,#ef4444,#f97316)"></div>
            <div class="px-5 py-4">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-3">Log New Incident</h3>
                <form method="POST" action="{{ route('admin.discipline.records.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                    <div>
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Offense *</label>
                        <select name="discipline_offense_id" class="form-input w-full text-sm" required>
                            <option value="">Select…</option>
                            @foreach($offenses as $o)
                            <option value="{{ $o->id }}">{{ $o->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Severity *</label>
                            <select name="severity" class="form-input w-full text-sm" required>
                                @foreach(['minor'=>'Minor','moderate'=>'Moderate','serious'=>'Serious','gross_misconduct'=>'Gross'] as $v=>$l)
                                <option value="{{ $v }}">{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Date *</label>
                            <input type="date" name="incident_date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="form-input w-full text-sm" required>
                        </div>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Description *</label>
                        <textarea name="description" rows="2" class="form-input w-full text-sm" required minlength="10" placeholder="Describe the incident…"></textarea>
                    </div>
                    <button type="submit"
                            class="w-full py-2 rounded-xl text-xs font-bold text-white"
                            style="background:linear-gradient(135deg,#ef4444,#f97316)">
                        Log Incident
                    </button>
                </form>
            </div>
        </div>
        @endcan

        {{-- Commendations --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="h-1" style="background:linear-gradient(to right,#059669,#10b981)"></div>
            <div class="px-5 py-4">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-3">Commendations &amp; Awards</h3>
                @if($rewards->isEmpty())
                <p class="text-xs text-gray-400 py-3 text-center">No awards on record</p>
                @else
                <div class="space-y-3">
                    @foreach($rewards as $rw)
                    <div class="flex items-start gap-2.5">
                        <div class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5"
                             style="background:rgba(5,150,105,0.1)">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-800 dark:text-gray-200">{{ $rw->reward_type }}</p>
                            <p class="text-[11px] text-gray-400">{{ $rw->award_date?->format('d M Y') }}</p>
                            @if($rw->description)
                            <p class="text-[11px] text-gray-500 mt-0.5">{{ $rw->description }}</p>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif

                @can('manage_discipline')
                <div class="mt-4 pt-3" style="border-top:1px dashed rgba(0,0,0,0.08)">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Add Commendation</p>
                    <form method="POST" action="{{ route('admin.discipline.rewards.store') }}" class="space-y-2">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <input type="text" name="reward_type" class="form-input w-full text-sm" placeholder="Award/commendation type" required>
                        <input type="date" name="award_date" value="{{ today()->toDateString() }}" class="form-input w-full text-sm" required>
                        <textarea name="description" rows="2" class="form-input w-full text-sm" placeholder="Details (optional)"></textarea>
                        <button type="submit"
                                class="w-full py-2 rounded-xl text-xs font-bold text-white"
                                style="background:linear-gradient(135deg,#059669,#10b981)">
                            Record Award
                        </button>
                    </form>
                </div>
                @endcan
            </div>
        </div>

    </div>{{-- /right sidebar --}}
</div>

</div>
@endsection
