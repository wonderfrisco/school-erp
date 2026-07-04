@extends('parent.layout')
@section('page_title', 'My Ward')

@section('content')
@php
    $autoHouse = ($school?->house_assignment_mode ?? 'automatic') === 'automatic';
    $isMale    = strtolower($student->gender?->name ?? $student->gender ?? '') === 'male';
    $g1 = $student->guardians?->where('priority','primary')->first() ?? $student->guardians?->first();
    $g2 = $student->guardians?->where('priority','secondary')->first();
@endphp

<div class="space-y-5 max-w-3xl">

    {{-- ── HERO ── --}}
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-100 dark:border-slate-700/60 overflow-hidden shadow-sm">
        <div class="h-20 bg-gradient-to-br from-emerald-600 to-teal-500"></div>
        <div class="px-5 pb-5">
            <div class="-mt-10 mb-3 flex items-end justify-between">
                <div>
                    @if($student->passport_photo && file_exists(storage_path('app/public/'.$student->passport_photo)))
                    <img src="{{ asset('storage/'.$student->passport_photo) }}"
                         class="w-20 h-20 rounded-2xl object-cover object-top border-4 border-white shadow-md">
                    @else
                    <div class="w-20 h-20 rounded-2xl border-4 border-white shadow-md {{ $isMale ? 'bg-blue-100 text-blue-600' : 'bg-pink-100 text-pink-600' }} flex items-center justify-center text-2xl font-bold">
                        {{ strtoupper(substr($student->full_name,0,1)) }}
                    </div>
                    @endif
                </div>
                @if($student->admission_status === 'admitted')
                <span class="text-xs font-bold bg-emerald-100 text-emerald-700 px-3 py-1 rounded-full">✓ Admitted</span>
                @endif
            </div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $student->full_name }}</h1>
            <div class="flex flex-wrap gap-2 mt-2">
                <span class="text-xs font-bold font-mono bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 px-2.5 py-1 rounded-lg">{{ $student->index_number }}</span>
                @if($student->student_id_number)
                <span class="text-xs font-mono bg-gray-100 dark:bg-slate-700/50 text-gray-500 dark:text-slate-400 px-2.5 py-1 rounded-lg font-semibold">{{ $student->student_id_number }}</span>
                @endif
                <span class="text-xs px-2.5 py-1 rounded-full font-semibold {{ $isMale ? 'bg-blue-50 dark:bg-blue-900/20 text-blue-600' : 'bg-pink-50 text-pink-600' }}">
                    {{ ucfirst($student->gender) }}
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-4">
                @foreach([
                    ['Class',    $student->class?->name ?? '—',              'text-blue-600 bg-blue-50'],
                    ['Program',  $student->program?->name ?? '—',              'text-amber-600 bg-amber-50'],
                    ['Boarding', ucfirst($student->status ?? 'Day'),          'text-violet-600 bg-violet-50'],
                    ['House',    ($autoHouse ? $student->house?->name : null) ?? ($autoHouse ? 'Unassigned' : 'N/A'), 'text-emerald-600 bg-emerald-50'],
                ] as [$lbl,$val,$cls])
                <div class="{{ $cls }} rounded-2xl px-4 py-3">
                    <p class="text-[11px] font-semibold opacity-60 uppercase tracking-wide">{{ $lbl }}</p>
                    <p class="text-sm font-bold mt-0.5 truncate">{{ $val }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ── PERSONAL INFO ── --}}
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-100 dark:border-slate-700/60 overflow-hidden shadow-sm">
        <div class="px-5 py-3.5 border-b border-gray-50">
            <h2 class="text-xs font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Personal Information</h2>
        </div>
        <div class="divide-y divide-gray-50 dark:divide-slate-700/50">
            @foreach([
                ['Date of Birth',  $student->date_of_birth?->format('d F Y') ?? '—'],
                ['Nationality',    $student->nationality ?? '—'],
                ['Religion',       $student->religion ?? '—'],
                ['Hometown',       $student->hometown ?? '—'],
                ['Contact',        $student->contact ?? '—'],
                ['Email',          $student->email ?? '—'],
                ['Region',         $student->region ?? '—'],
                ['Basic School',   $student->basic_school ?? '—'],
                ['Aggregate',      $student->aggregate ?? '—'],
                ['Academic Year',  $student->academicYear?->name ?? '—'],
            ] as [$lbl,$val])
            <div class="flex items-center justify-between px-5 py-2.5 gap-4">
                <span class="text-xs font-medium text-gray-400 dark:text-slate-500 w-28 flex-shrink-0">{{ $lbl }}</span>
                <span class="text-sm font-medium text-gray-900 dark:text-white text-right">{{ $val ?: '—' }}</span>
            </div>
            @endforeach
        </div>
    </div>

    {{-- ── SUBJECTS ── --}}
    @if($student->subjects && $student->subjects->count())
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-100 dark:border-slate-700/60 overflow-hidden shadow-sm">
        <div class="px-5 py-3.5 border-b border-gray-50">
            <h2 class="text-xs font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Enrolled Subjects</h2>
        </div>
        <div class="p-4 space-y-4">
            @foreach([
                ['core','Core Subjects','bg-blue-100 text-blue-700','Core'],
                ['elective_mandatory','Mandatory Electives','bg-amber-100 text-amber-700','Mandatory'],
                ['elective_group','Group Electives (Chosen)','bg-violet-100 text-violet-700','Group'],
            ] as [$type,$label,$cls,$pill])
            @php $subs = $student->subjects->filter(fn($s) => $s->pivot->subject_type === $type); @endphp
            @if($subs->count())
            <div>
                <p class="text-xs font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-2">{{ $label }}</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($subs as $sub)
                    <span class="text-xs font-semibold px-3 py-1 rounded-full {{ $cls }}">{{ $sub->name }}</span>
                    @endforeach
                </div>
            </div>
            @endif
            @endforeach
        </div>
    </div>
    @endif

    {{-- ── GUARDIANS ── --}}
    @php $guardians = array_filter([$g1, $g2]); @endphp
    @if(count($guardians))
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-100 dark:border-slate-700/60 overflow-hidden shadow-sm">
        <div class="px-5 py-3.5 border-b border-gray-50">
            <h2 class="text-xs font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Guardians on Record</h2>
        </div>
        <div class="divide-y divide-gray-50 dark:divide-slate-700/50">
            @foreach($guardians as $i => $g)
            <div class="px-5 py-4">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-9 h-9 rounded-xl {{ $i===0 ? 'bg-emerald-100 text-emerald-600' : 'bg-gray-100 dark:bg-slate-700/50 text-gray-500 dark:text-slate-400' }} flex items-center justify-center font-bold text-sm">
                        {{ strtoupper(substr($g->name,0,1)) }}
                    </div>
                    <div>
                        <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $g->name }}</p>
                        <p class="text-xs text-gray-400 dark:text-slate-500">{{ ucfirst($g->relationship ?? '—') }} · {{ $i===0 ? 'Primary' : 'Secondary' }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    @foreach([['Phone',$g->phone_number??'—'],['Email',$g->email??'—'],['Occupation',$g->occupation??'—'],['Hometown',$g->hometown??'—']] as [$l,$v])
                    <div class="bg-gray-50 dark:bg-slate-800/30 rounded-xl px-3 py-2">
                        <p class="text-[10px] text-gray-400 dark:text-slate-500 font-medium uppercase">{{ $l }}</p>
                        <p class="text-xs font-semibold text-gray-800 mt-0.5 truncate">{{ $v }}</p>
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
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-100 dark:border-slate-700/60 overflow-hidden shadow-sm">
        <div class="px-5 py-3.5 border-b border-gray-50">
            <h2 class="text-xs font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Health Summary</h2>
        </div>
        <div class="grid grid-cols-2 gap-3 p-4">
            @foreach([
                ['Blood Group', $h->blood_group??'—',              'bg-red-50 dark:bg-red-900/20 text-red-600'],
                ['Allergies',   $h->allergies?:'None',             'bg-amber-50 dark:bg-amber-900/20 text-amber-600'],
                ['Disabilities',$h->disabilities?:'None',          'bg-blue-50 dark:bg-blue-900/20 text-blue-600'],
                ['Medications', $h->medical_conditions?:'None',    'bg-violet-50 text-violet-600'],
            ] as [$lbl,$val,$cls])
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
