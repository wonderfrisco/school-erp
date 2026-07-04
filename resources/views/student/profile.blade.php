@extends('student.layout')
@section('page_title', 'My Profile')

@section('content')
@php
    $isAdmitted = $student->admission_status === 'admitted';
    $isMale     = strtolower($student->gender ?? '') === 'male';
    $school     = $student->school ?? current_school();
    $autoHouse  = ($school?->auto_assign_houses ?? true);

    $statusMap = [
        'imported'           => ['Pending',           'bg-gray-100 dark:bg-slate-700/50 text-gray-600 dark:text-slate-400'],
        'form_pending'       => ['Form Pending',       'bg-amber-100 text-amber-700'],
        'form_completed'     => ['Form Submitted',     'bg-blue-100 text-blue-700'],
        'documents_uploaded' => ['Under Review',       'bg-violet-100 text-violet-700'],
        'admitted'           => ['Admitted',           'bg-emerald-100 text-emerald-700'],
    ];
    [$statusLabel, $statusCls] = $statusMap[$student->admission_status] ?? ['Unknown', 'bg-gray-100 dark:bg-slate-700/50 text-gray-600 dark:text-slate-400'];

    $g1 = $student->guardians?->where('priority','primary')->first() ?? $student->guardians?->first();
    $g2 = $student->guardians?->where('priority','secondary')->first();
@endphp

<div class="space-y-5 max-w-3xl">

    {{-- ── HERO CARD ── --}}
    <div class="bg-white dark:bg-slate-900 rounded-3xl overflow-hidden border border-gray-100 dark:border-slate-700/60 dark:border-white/5 shadow-sm">

        {{-- Colour band --}}
        <div class="h-24 bg-gradient-to-br from-emerald-600 to-teal-500 relative">
            <div class="absolute inset-0 opacity-10" style="background-image:radial-gradient(circle at 20% 50%, white 1px, transparent 1px);background-size:20px 20px;"></div>
        </div>

        <div class="px-6 pb-6">
            {{-- Avatar --}}
            <div class="-mt-12 mb-4 flex items-end justify-between">
                <div class="relative">
                    @if($student->passport_photo && file_exists(storage_path('app/public/'.$student->passport_photo)))
                        <img src="{{ asset('storage/'.$student->passport_photo) }}"
                             class="w-20 h-20 rounded-2xl object-cover object-top border-4 border-white dark:border-slate-900 shadow-md"
                             alt="{{ $student->full_name }}">
                    @else
                        <div class="w-20 h-20 rounded-2xl border-4 border-white dark:border-slate-900 shadow-md flex items-center justify-center text-2xl font-bold
                            {{ $isMale ? 'bg-blue-100 text-blue-600' : 'bg-pink-100 text-pink-600' }}">
                            {{ strtoupper(substr($student->full_name,0,1)) }}
                        </div>
                    @endif
                    @if($isAdmitted)
                    <div class="absolute -bottom-1 -right-1 w-6 h-6 bg-emerald-500 rounded-full border-2 border-white dark:border-slate-900 flex items-center justify-center">
                        <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    @endif
                </div>
                <a href="{{ route('student.personal-record') }}" target="_blank"
                   class="flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30 px-3 py-1.5 rounded-xl hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                    Download Record
                </a>
            </div>

            {{-- Name & badges --}}
            <h1 class="text-xl font-extrabold tracking-tight text-gray-900 dark:text-white">{{ $student->full_name }}</h1>

            <div class="flex flex-wrap items-center gap-2 mt-2">
                @if($student->student_id_number)
                <span class="text-xs font-bold font-mono bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 px-2.5 py-1 rounded-lg">
                    {{ $student->student_id_number }}
                </span>
                @endif
                <span class="text-xs font-mono font-semibold bg-gray-100 dark:bg-slate-700/50 dark:bg-white/5 text-gray-500 dark:text-slate-400 dark:text-gray-400 dark:text-slate-500 px-2.5 py-1 rounded-lg">
                    {{ $student->index_number }}
                </span>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $statusCls }}">{{ $statusLabel }}</span>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $isMale ? 'bg-blue-50 dark:bg-blue-900/20 text-blue-600' : 'bg-pink-50 text-pink-600' }}">
                    {{ ucfirst($student->gender ?? '—') }}
                </span>
            </div>

            {{-- Quick stats --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-5">
                @foreach([
                    ['Class',      $student->class?->name ?? '—',              'text-blue-600 bg-blue-50 dark:bg-blue-500/10'],
                    ['Programme',  $student->program?->name ?? '—',              'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10'],
                    ['Status',     ucfirst($student->status ?? 'Day'),          'text-violet-600 bg-violet-50 dark:bg-violet-500/10'],
                    ['House',      ($autoHouse ? $student->house?->name : null) ?? ($autoHouse ? 'Unassigned' : '—'), 'text-emerald-600 bg-emerald-50 dark:bg-emerald-500/10'],
                ] as [$label, $value, $cls])
                <div class="rounded-2xl {{ $cls }} px-4 py-3">
                    <p class="text-[11px] font-semibold opacity-60 uppercase tracking-wide">{{ $label }}</p>
                    <p class="text-sm font-bold mt-0.5 truncate">{{ $value }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ── PERSONAL INFO ── --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-700/60 dark:border-white/5 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-50 dark:border-white/5">
            <h2 class="text-xs font-bold text-gray-400 dark:text-slate-500 dark:text-gray-500 dark:text-slate-400 uppercase tracking-widest">Personal Information</h2>
        </div>
        <div class="divide-y divide-gray-50 dark:divide-white/3">
            @foreach([
                ['Date of Birth',  $student->date_of_birth?->format('d F Y') ?? '—'],
                ['Nationality',    $student->nationality ?? '—'],
                ['Religion',       $student->religion ?? '—'],
                ['Place of Birth', $student->place_of_birth ?? '—'],
                ['Home Town',      $student->hometown ?? '—'],
                ['Contact',        $student->contact ?? '—'],
                ['Email',          $student->email ?? '—'],
                ['Ghana Card',     $student->ghana_card_number ?? '—'],
                ['Region',         $student->region ?? '—'],
                ['District',       $student->district ?? '—'],
                ['Address',        $student->residential_address ?? '—'],
            ] as [$label, $value])
            <div class="flex items-center justify-between px-5 py-2.5 gap-4">
                <span class="text-xs font-medium text-gray-400 dark:text-slate-500 dark:text-gray-500 dark:text-slate-400 w-28 flex-shrink-0">{{ $label }}</span>
                <span class="text-sm font-medium text-gray-900 dark:text-white text-right">{{ $value ?: '—' }}</span>
            </div>
            @endforeach
        </div>
    </div>

    {{-- ── ACADEMIC INFO ── --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-700/60 dark:border-white/5 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-50 dark:border-white/5">
            <h2 class="text-xs font-bold text-gray-400 dark:text-slate-500 dark:text-gray-500 dark:text-slate-400 uppercase tracking-widest">Academic Details</h2>
        </div>
        <div class="divide-y divide-gray-50 dark:divide-white/3">
            @foreach([
                ['Index Number',   $student->index_number],
                ['Student ID',     $student->student_id_number ?? '—'],
                ['Programme',      $student->program?->name ?? '—'],
                ['Class',          $student->class?->name ?? '—'],
                ['Academic Year',  $student->academicYear?->name ?? '—'],
                ['Aggregate',      $student->aggregate ?? '—'],
                ['Raw Score',      $student->formatted_raw_score],
                ['Basic School',   $student->basic_school ?? '—'],
                ['Residential',    ucfirst($student->status ?? 'Day')],
                ['House',          ($autoHouse ? ($student->house?->name ?? 'Unassigned') : 'N/A')],
            ] as [$label, $value])
            <div class="flex items-center justify-between px-5 py-2.5 gap-4">
                <span class="text-xs font-medium text-gray-400 dark:text-slate-500 dark:text-gray-500 dark:text-slate-400 w-28 flex-shrink-0">{{ $label }}</span>
                <span class="text-sm font-medium text-gray-900 dark:text-white text-right">{{ $value ?: '—' }}</span>
            </div>
            @endforeach
        </div>
    </div>

    {{-- ── GUARDIANS ── --}}
    @if($g1 || $g2)
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-700/60 dark:border-white/5 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-50 dark:border-white/5">
            <h2 class="text-xs font-bold text-gray-400 dark:text-slate-500 dark:text-gray-500 dark:text-slate-400 uppercase tracking-widest">Guardians</h2>
        </div>
        <div class="divide-y divide-gray-50 dark:divide-white/3">
            @foreach(array_filter([$g1, $g2]) as $i => $g)
            <div class="px-5 py-4">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-9 h-9 rounded-xl {{ $i===0 ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-gray-100 dark:bg-slate-700/50 text-gray-500 dark:text-slate-400 dark:bg-white/5 dark:text-gray-400 dark:text-slate-500' }} flex items-center justify-center font-bold text-sm">
                        {{ strtoupper(substr($g->name,0,1)) }}
                    </div>
                    <div>
                        <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $g->name }}</p>
                        <p class="text-xs text-gray-400 dark:text-slate-500 capitalize">{{ ucfirst($g->relationship ?? '—') }} · {{ $i===0 ? 'Primary' : 'Secondary' }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    @foreach([
                        ['Phone',      $g->phone_number ?? '—'],
                        ['Occupation', $g->occupation ?? '—'],
                        ['Email',      $g->email ?? '—'],
                        ['Home Town',  $g->hometown ?? '—'],
                    ] as [$lbl, $val])
                    <div class="bg-gray-50 dark:bg-slate-800/30 dark:bg-white/2 rounded-xl px-3 py-2">
                        <p class="text-[10px] text-gray-400 dark:text-slate-500 font-medium uppercase tracking-wide">{{ $lbl }}</p>
                        <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 mt-0.5 truncate">{{ $val }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ── HEALTH ── --}}
    @if($student->healthRecord)
    @php $h = $student->healthRecord; @endphp
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-700/60 dark:border-white/5 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-50 dark:border-white/5">
            <h2 class="text-xs font-bold text-gray-400 dark:text-slate-500 dark:text-gray-500 dark:text-slate-400 uppercase tracking-widest">Health Summary</h2>
        </div>
        <div class="grid grid-cols-2 gap-3 p-4">
            @foreach([
                ['Blood Group',  $h->blood_group ?? '—',                   'bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400'],
                ['Allergies',    $h->allergies ?: 'None',                   'bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400'],
                ['Disabilities', $h->disabilities ?: 'None',               'bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400'],
                ['Medications',  $h->medical_conditions ?: 'None',         'bg-violet-50 dark:bg-violet-500/10 text-violet-600 dark:text-violet-400'],
            ] as [$lbl, $val, $cls])
            <div class="{{ $cls }} rounded-2xl px-4 py-3">
                <p class="text-[10px] font-semibold opacity-60 uppercase tracking-wide">{{ $lbl }}</p>
                <p class="text-sm font-bold mt-0.5">{{ $val }}</p>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>
@endsection
