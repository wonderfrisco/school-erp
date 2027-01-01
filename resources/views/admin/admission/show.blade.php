@extends('layouts.app')
@section('page_title', $student->full_name)

@section('breadcrumb')
    <a href="{{ route('admin.admission.index') }}" class="hover:text-emerald-600">Admissions</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">{{ $student->full_name }}</span>
@endsection

@push('styles')
<style>
/* ── Banner ── */
.show-banner {
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    position: relative;
    height: 148px;
    overflow: hidden;
}
.show-banner.admitted    { background: linear-gradient(135deg, #064e3b 0%, #065f46 55%, #0c4a6e 100%); }
.show-banner.graduated   { background: linear-gradient(135deg, #0f4c4c 0%, #134e4a 55%, #164e63 100%); }
.show-banner.withdrawn   { background: linear-gradient(135deg, #431407 0%, #7c2d12 55%, #92400e 100%); }
.show-banner.transferred { background: linear-gradient(135deg, #0c2a6e 0%, #0e4490 55%, #0369a1 100%); }
.show-banner .dot-texture {
    position: absolute; inset: 0;
    background-image: radial-gradient(circle, rgba(255,255,255,0.18) 1px, transparent 1px);
    background-size: 28px 28px;
    pointer-events: none;
}

/* ── Glass buttons (on dark banner) ── */
.glass-btn {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 6px 14px; border-radius: 10px;
    font-size: 12px; font-weight: 600; white-space: nowrap;
    border: 1px solid rgba(255,255,255,0.2);
    background: rgba(255,255,255,0.10);
    color: #fff; transition: background 0.15s; cursor: pointer;
    text-decoration: none;
}
.glass-btn:hover { background: rgba(255,255,255,0.20); color: #fff; text-decoration: none; }
.glass-btn.gb-edit { background: rgba(255,255,255,0.88); color: #0f172a; border-color: transparent; }
.glass-btn.gb-edit:hover { background: #fff; color: #0f172a; }
.glass-btn.gb-admit { background: #10b981; border-color: #059669; }
.glass-btn.gb-admit:hover { background: #059669; }

/* ── Stats strip ── */
.stats-strip {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    border-top: 1px solid var(--strip-border, #f1f5f9);
}
@media (prefers-color-scheme: dark) { .stats-strip { --strip-border: rgba(255,255,255,0.05); } }
.dark .stats-strip { border-color: rgba(255,255,255,0.05); }
@media (max-width: 640px) { .stats-strip { grid-template-columns: repeat(2, 1fr); } }
.stat-tile {
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    padding: 14px 8px; gap: 4px; text-align: center;
}
.stat-tile + .stat-tile { border-left: 1px solid; }

/* ── Profile info rows ── */
.prow {
    display: flex; align-items: flex-start; gap: 10px;
    padding: 9px 0;
    border-bottom: 1px solid;
}
.prow:last-child { border-bottom: none; }
.prow-icon {
    width: 14px; height: 14px; flex-shrink: 0; margin-top: 2px;
    opacity: 0.3; pointer-events: none;
}
.prow-label { font-size: 11px; font-weight: 500; flex-shrink: 0; width: 108px; margin-top: 1px; }
.prow-val   { font-size: 13px; font-weight: 500; flex: 1; text-align: right; }

/* ── Mini section card ── */
.mini-card {
    border-radius: 16px; padding: 16px;
    border: 1px solid;
}
.mini-card-title {
    font-size: 10px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.08em; margin-bottom: 12px;
    display: flex; align-items: center; gap: 6px;
}
</style>
@endpush

@section('content')
@php
    $statusMap = [
        'imported'           => ['label'=>'Imported',       'color'=>'gray'],
        'form_pending'       => ['label'=>'Form Pending',   'color'=>'yellow'],
        'form_completed'     => ['label'=>'Form Submitted', 'color'=>'blue'],
        'documents_uploaded' => ['label'=>'Docs Uploaded',  'color'=>'violet'],
        'admitted'           => ['label'=>'Admitted',       'color'=>'emerald'],
        'graduated'          => ['label'=>'Graduated',      'color'=>'teal'],
        'withdrawn'          => ['label'=>'Withdrawn',      'color'=>'orange'],
        'transferred'        => ['label'=>'Transferred',    'color'=>'sky'],
    ];
    $st = $statusMap[$student->admission_status] ?? ['label'=>ucfirst($student->admission_status),'color'=>'gray'];
    $statusCls = match($st['color']) {
        'emerald' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400 ring-1 ring-emerald-200 dark:ring-emerald-500/30',
        'blue'    => 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400 ring-1 ring-blue-200',
        'violet'  => 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-400 ring-1 ring-violet-200',
        'yellow'  => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400 ring-1 ring-amber-200',
        'teal'    => 'bg-teal-100 text-teal-700 dark:bg-teal-500/15 dark:text-teal-400 ring-1 ring-teal-200',
        'orange'  => 'bg-orange-100 text-orange-700 dark:bg-orange-500/15 dark:text-orange-400 ring-1 ring-orange-200',
        'sky'     => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-400 ring-1 ring-sky-200',
        default   => 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400 ring-1 ring-gray-200',
    };
    $isTerminal = in_array($student->admission_status, \App\Enums\AdmissionStatus::terminal(), true);
    $isMale       = $student->gender_id == 1;
    $isPending    = $student->status === 'Boarding' && $student->is_full;
    $docsApproved = $uploadedDocs->where('status','approved')->count();
    $docsTotal    = $documentTypes->count();
    $docsComplete = $docsTotal > 0 && $docsApproved >= $docsTotal;
@endphp

<div x-data="{
    tab: 'profile',
    deactivateOpen: false,
    deactivateType: 'graduate',
    deactivateYear: {{ date('Y') }},
}" class="space-y-5">

{{-- ══════════════════ HERO CARD ══════════════════ --}}
<div class="card p-0 overflow-hidden">

    {{-- Dark banner --}}
    @php
        $bannerClass = match($student->admission_status) {
            'admitted'    => 'admitted',
            'graduated'   => 'graduated',
            'withdrawn'   => 'withdrawn',
            'transferred' => 'transferred',
            default       => '',
        };
    @endphp
    <div class="show-banner {{ $bannerClass }}">
        <div class="dot-texture"></div>

        {{-- Watermark index number --}}
        <div class="absolute bottom-2 left-6 font-mono text-white/[0.07] text-6xl font-black tracking-widest select-none pointer-events-none leading-none">
            {{ $student->index_number }}
        </div>

        {{-- Top-right action bar --}}
        <div class="absolute top-4 right-4 flex items-center gap-2 flex-wrap justify-end">
            @can('edit_students')
            <a href="{{ route('admin.admission.edit', $student) }}" class="glass-btn gb-edit">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                Edit Student
            </a>
            @endcan

            @if($student->admission_status === 'documents_uploaded')
            <form method="POST" action="{{ route('admin.admission.update-status', $student) }}" class="inline">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="admitted">
                <button type="submit" class="glass-btn gb-admit"
                        onclick="return confirm('Admit {{ addslashes($student->full_name) }}?')">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Admit Student
                </button>
            </form>
            @endif

            @if(!$isTerminal)
            @can('deactivate_students')
            <button type="button" @click="deactivateOpen=true" class="glass-btn" style="background:rgba(239,68,68,0.25);border-color:rgba(239,68,68,0.4);">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
                Deactivate
            </button>
            @endcan
            @endif

            <a href="{{ route('admin.admission.index') }}" class="glass-btn">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back
            </a>
        </div>
    </div>

    {{-- Avatar + Info row --}}
    <div class="relative z-10 px-5 sm:px-6 pb-5">
        <div class="flex flex-col sm:flex-row sm:items-end gap-4 -mt-14">

            {{-- Avatar --}}
            <div class="flex-shrink-0">
                @if($student->passport_photo && $student->passport_photo_url)
                    <img src="{{ $student->passport_photo_url }}"
                         class="w-24 h-28 sm:w-28 sm:h-32 rounded-2xl object-cover object-top shadow-2xl ring-4 ring-white dark:ring-slate-900"
                         alt="{{ $student->full_name }}">
                @else
                    <div class="w-24 h-28 sm:w-28 sm:h-32 rounded-2xl shadow-2xl ring-4 ring-white dark:ring-slate-900 flex items-center justify-center text-4xl font-extrabold
                        {{ $isMale
                            ? 'bg-gradient-to-br from-blue-400 to-blue-600 text-white'
                            : 'bg-gradient-to-br from-pink-400 to-rose-500 text-white' }}">
                        {{ strtoupper(substr($student->full_name, 0, 1)) }}
                    </div>
                @endif
            </div>

            {{-- Name + badges --}}
            <div class="flex-1 min-w-0 sm:pb-1 pt-2">
                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full {{ $statusCls }}">
                        {{ $st['label'] }}
                    </span>
                    @if($student->admission_status === 'admitted' && $student->admitted_at)
                    <span class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                        · Admitted {{ $student->admitted_at->format('d M Y') }}
                    </span>
                    @endif
                </div>

                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-gray-900 dark:text-white">
                    {{ $student->full_name }}
                </h1>

                <div class="flex flex-wrap items-center gap-1.5 mt-2">
                    <span class="font-mono text-xs font-semibold bg-gray-100 dark:bg-white/5 text-gray-500 dark:text-gray-400 px-2 py-0.5 rounded-md">
                        {{ $student->index_number }}
                    </span>
                    @if($student->student_id_number)
                    <span class="font-mono text-xs font-bold bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 px-2 py-0.5 rounded-md">
                        {{ $student->student_id_number }}
                    </span>
                    @endif
                    @if($student->enrollment_code)
                    <span class="font-mono text-xs font-bold bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-400 px-2 py-0.5 rounded-md">
                        {{ $student->enrollment_code }}
                    </span>
                    @endif
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-md
                        {{ $isMale ? 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400' : 'bg-pink-50 text-pink-600 dark:bg-pink-500/10 dark:text-pink-400' }}">
                        {{ ucfirst($student->gender) }}
                    </span>
                    @if($student->status)
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-gray-100 dark:bg-white/5 text-gray-500 dark:text-gray-400 px-2 py-0.5 rounded-md">
                        {{ $student->status }}
                        @if($isPending)
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-amber-400 text-white shadow-sm">(Pending)</span>
                        @endif
                    </span>
                    @endif
                </div>
            </div>

            {{-- Document links --}}
            @php $isAdmitted = $student->admission_status === \App\Models\Student::STATUS_ADMITTED; @endphp
            <div class="flex sm:flex-col gap-2 flex-shrink-0 sm:pb-1">
                @if($isAdmitted)
                <a href="{{ route('admin.admission.personal-record', $student) }}" target="_blank"
                   class="btn-secondary inline-flex items-center gap-1.5 text-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    Personal Record
                </a>
                @else
                <span title="Only available after admission"
                      class="btn-secondary inline-flex items-center gap-1.5 text-sm opacity-40 cursor-not-allowed select-none">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    Personal Record
                </span>
                @endif

                @if($isAdmitted)
                <a href="{{ route('admin.admission.letter.generate', $student) }}" target="_blank"
                   class="btn-secondary inline-flex items-center gap-1.5 text-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Admission Letter
                </a>
                @else
                <span title="Only available after admission"
                      class="btn-secondary inline-flex items-center gap-1.5 text-sm opacity-40 cursor-not-allowed select-none">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Admission Letter
                </span>
                @endif
            </div>
        </div>
    </div>

    {{-- Stats strip --}}
    @php
        $strips = [
            ['label'=>'Class',      'icon'=>'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
              'value'=>$student->class?->name ?? 'Unassigned', 'color'=>'blue'],
            ['label'=>'House',      'icon'=>'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
              'value'=>($student->house?->name ?? 'Unassigned').($isPending ? ' (Pending)' : ''), 'color'=>'violet'],
            ['label'=>'Programme',  'icon'=>'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
              'value'=>$student->program?->name ?? 'None', 'color'=>'amber'],
            ['label'=>'Documents',  'icon'=>'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
              'value'=>$docsApproved.'/'.$docsTotal.' approved', 'color'=>$docsComplete?'emerald':'gray'],
        ];
    @endphp
    <div class="stats-strip border-gray-100 dark:border-white/5">
        @foreach($strips as $i => $strip)
        @php
            $sc = match($strip['color']) {
                'emerald' => ['bg'=>'bg-emerald-50 dark:bg-emerald-500/8',   'text'=>'text-emerald-600 dark:text-emerald-400', 'icon'=>'text-emerald-400', 'border'=>'border-emerald-100 dark:border-emerald-500/15'],
                'blue'    => ['bg'=>'bg-blue-50 dark:bg-blue-500/8',         'text'=>'text-blue-600 dark:text-blue-400',       'icon'=>'text-blue-300 dark:text-blue-500',   'border'=>'border-blue-100 dark:border-blue-500/15'],
                'violet'  => ['bg'=>'bg-violet-50 dark:bg-violet-500/8',     'text'=>'text-violet-600 dark:text-violet-400',   'icon'=>'text-violet-300 dark:text-violet-500','border'=>'border-violet-100 dark:border-violet-500/15'],
                'amber'   => ['bg'=>'bg-amber-50 dark:bg-amber-500/8',       'text'=>'text-amber-600 dark:text-amber-400',     'icon'=>'text-amber-300 dark:text-amber-500', 'border'=>'border-amber-100 dark:border-amber-500/15'],
                default   => ['bg'=>'bg-gray-50 dark:bg-white/2',            'text'=>'text-gray-500 dark:text-gray-400',       'icon'=>'text-gray-300 dark:text-gray-600',   'border'=>'border-gray-100 dark:border-white/5'],
            };
        @endphp
        <div class="stat-tile {{ $sc['bg'] }} {{ $i > 0 ? $sc['border'] : '' }}">
            <svg class="w-5 h-5 {{ $sc['icon'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="{{ $strip['icon'] }}"/>
            </svg>
            <p class="text-xs font-bold {{ $sc['text'] }} leading-snug text-center px-1">{{ $strip['value'] }}</p>
            <p class="text-[10px] font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">{{ $strip['label'] }}</p>
        </div>
        @endforeach
    </div>
</div>

{{-- ══════════════════ DEPARTURE DETAILS ══════════════════ --}}
@if($isTerminal && $departureLog)
@php
    $dv   = $departureLog->new_values ?? [];
    $dBy  = $departureLog->user?->name ?? '—';
    $dAt  = $departureLog->created_at?->format('d M Y, H:i');

    [$depBg, $depBorder, $depText, $depIcon, $depTitle] = match($student->admission_status) {
        'graduated'   => ['bg-teal-50 dark:bg-teal-900/20',   'border-teal-200 dark:border-teal-800',   'text-teal-700 dark:text-teal-300',   'text-teal-500', 'Graduation Record'],
        'withdrawn'   => ['bg-orange-50 dark:bg-orange-900/20','border-orange-200 dark:border-orange-800','text-orange-700 dark:text-orange-300','text-orange-500','Withdrawal Record'],
        'transferred' => ['bg-sky-50 dark:bg-sky-900/20',      'border-sky-200 dark:border-sky-800',      'text-sky-700 dark:text-sky-300',      'text-sky-500',  'Transfer Record'],
        default       => ['bg-gray-50 dark:bg-white/2',        'border-gray-200 dark:border-white/10',    'text-gray-600 dark:text-gray-400',    'text-gray-400', 'Departure Record'],
    };
@endphp
<div class="card p-5 border {{ $depBorder }} {{ $depBg }}">
    <div class="flex items-start justify-between gap-4">
        <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-3">

            <div class="lg:col-span-3">
                <p class="text-xs font-bold uppercase tracking-wider {{ $depText }} mb-2">{{ $depTitle }}</p>
            </div>

            @if($student->admission_status === 'graduated')
                @if(!empty($dv['graduation_year']))
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Graduation Year</p>
                    <p class="text-sm font-bold text-gray-800 dark:text-gray-200 mt-0.5">{{ $dv['graduation_year'] }}</p>
                </div>
                @endif
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Alumni Record</p>
                    @if($alumniRecord)
                    <a href="{{ route('admin.alumni.directory.show', $alumniRecord) }}"
                       class="text-sm font-semibold text-teal-600 dark:text-teal-400 hover:underline mt-0.5 inline-flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                        View Alumni Profile
                    </a>
                    @else
                    <p class="text-sm text-gray-400 dark:text-gray-500 mt-0.5">Not created</p>
                    @endif
                </div>

            @elseif($student->admission_status === 'withdrawn')
                @if(!empty($dv['reason']))
                <div class="sm:col-span-2">
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Reason</p>
                    <p class="text-sm text-gray-800 dark:text-gray-200 mt-0.5">{{ $dv['reason'] }}</p>
                </div>
                @endif
                @if(!empty($dv['effective_date']))
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Effective Date</p>
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-200 mt-0.5">
                        {{ \Carbon\Carbon::parse($dv['effective_date'])->format('d M Y') }}
                    </p>
                </div>
                @endif

            @elseif($student->admission_status === 'transferred')
                @if(!empty($dv['destination_school']))
                <div class="sm:col-span-2">
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Transferred To</p>
                    <p class="text-sm font-bold text-gray-800 dark:text-gray-200 mt-0.5">{{ $dv['destination_school'] }}</p>
                </div>
                @endif
                @if(!empty($dv['certificate_number']))
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Certificate No.</p>
                    <p class="text-sm font-mono font-semibold text-gray-800 dark:text-gray-200 mt-0.5">{{ $dv['certificate_number'] }}</p>
                </div>
                @endif
                @if(!empty($dv['effective_date']))
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Effective Date</p>
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-200 mt-0.5">
                        {{ \Carbon\Carbon::parse($dv['effective_date'])->format('d M Y') }}
                    </p>
                </div>
                @endif
            @endif

            <div>
                <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Recorded By</p>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-0.5">{{ $dBy }} &middot; {{ $dAt }}</p>
            </div>
        </div>

        {{-- Transfer certificate download button --}}
        @if($student->admission_status === 'transferred')
        <a href="{{ route('admin.admission.transfer-certificate', $student) }}" target="_blank"
           class="flex-shrink-0 inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-lg
                  bg-sky-600 hover:bg-sky-700 text-white transition-colors shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
            </svg>
            Transfer Certificate
        </a>
        @endif
    </div>
</div>
@endif

{{-- ══════════════════ TABS ══════════════════ --}}
<div class="card p-0 overflow-hidden">

    {{-- Tab bar --}}
    <div class="flex border-b border-gray-100 dark:border-white/5 overflow-x-auto bg-gray-50/60 dark:bg-white/2">
        @foreach([
            ['id'=>'profile',   'label'=>'Profile',   'icon'=>'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', 'badge'=>null],
            ['id'=>'guardians', 'label'=>'Guardians', 'icon'=>'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z', 'badge'=>$student->guardians->count() ?: null],
            ['id'=>'documents', 'label'=>'Documents', 'icon'=>'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'badge'=>null],
            ['id'=>'health',    'label'=>'Health',    'icon'=>'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z', 'badge'=>null],
        ] as $t)
        <button @click="tab='{{ $t['id'] }}'"
                :class="tab==='{{ $t['id'] }}'
                    ? 'border-b-2 border-emerald-500 text-emerald-600 dark:text-emerald-400 bg-white dark:bg-white/3 font-semibold'
                    : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-white/60'"
                class="flex items-center gap-2 px-5 py-3.5 text-sm font-medium whitespace-nowrap transition-all">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $t['icon'] }}"/>
            </svg>
            {{ $t['label'] }}
            @if($t['id'] === 'documents')
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full
                {{ $docsComplete ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' : 'bg-gray-100 text-gray-500 dark:bg-white/8 dark:text-gray-400' }}">
                {{ $docsApproved }}/{{ $docsTotal }}
            </span>
            @elseif($t['badge'])
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-gray-100 text-gray-500 dark:bg-white/8 dark:text-gray-400">
                {{ $t['badge'] }}
            </span>
            @endif
        </button>
        @endforeach
    </div>

    {{-- ──────────────────────── PROFILE TAB ──────────────────────── --}}
    <div x-show="tab==='profile'" class="p-5 sm:p-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

            {{-- ── Personal Information ── --}}
            <div class="mini-card bg-gray-50 dark:bg-white/2 border-gray-100 dark:border-white/5">
                <p class="mini-card-title text-emerald-600 dark:text-emerald-400">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    Personal Information
                </p>
                <div class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach([
                        ['Student ID',      $student->student_id_number ?? null,             true,  'M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2'],
                        ['Enrollment Code', $student->enrollment_code ?? null,               false, 'M7 20l4-16m2 16l4-16M6 9h14M4 15h14'],
                        ['Full Name',       $student->full_name,                             false, 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                        ['Date of Birth',   $student->date_of_birth?->format('d M Y'),       false, 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                        ['Gender',          ucfirst($student->gender),                        false, 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
                        ['Nationality',     $student->nationality ?? null,                    false, 'M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9'],
                        ['Religion',        $student->religion ?? null,                       false, 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z'],
                        ['Ghana Card No.',  $student->ghana_card_number ?? null,              false, 'M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0'],
                        ['Contact',         $student->contact ?? null,                        false, 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z'],
                        ['Email',           $student->email ?? null,                          false, 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                        ['Home Town',       $student->hometown ?? null,                       false, 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z'],
                        ['Address',         $student->residential_address ?? null,            false, 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                        ['Place of Birth',  $student->place_of_birth ?? null,                 false, 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z'],
                    ] as [$label, $value, $highlight, $icon])
                    <div class="prow border-gray-100 dark:border-white/5">
                        <svg class="prow-icon {{ $highlight ? 'text-emerald-500' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
                        </svg>
                        <span class="prow-label text-gray-400 dark:text-gray-500">{{ $label }}</span>
                        <span class="prow-val {{ $highlight ? 'font-extrabold text-emerald-600 dark:text-emerald-400 font-mono tracking-wider' : 'text-gray-800 dark:text-gray-200' }}">
                            {{ $value ?? '—' }}
                        </span>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- ── Right column: stacked cards ── --}}
            <div class="space-y-4">

                {{-- Academic Details --}}
                <div class="mini-card bg-gray-50 dark:bg-white/2 border-gray-100 dark:border-white/5">
                    <p class="mini-card-title text-blue-600 dark:text-blue-400">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        Academic Details
                    </p>
                    <div class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach([
                            ['Index Number',  $student->index_number,              'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                            ['Class',         $student->class?->name ?? null,      'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                            ['Stream',        $student->stream?->name ?? null,     'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7'],
                            ['Programme',     $student->program?->name ?? null,    'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
                            ['Boarding/Day',  $student->status ? $student->status.($isPending ? ' (Pending)' : '') : null,            'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
                            ['House',         $student->house ? $student->house->name.($isPending ? ' (Pending)' : '') : null,      'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                            ['Aggregate',     $student->aggregate ?? null,         'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
                            ['Raw Score',     $student->formatted_raw_score === '—' ? null : $student->formatted_raw_score,         'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                            ['Basic School',  $student->basic_school ?? null,      'M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z'],
                            ['Region',        $student->region ?? null,            'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7'],
                            ['District',      $student->district ?? null,          'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z'],
                            ['Exam Year',     $student->exam_year ?? null,         'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                        ] as [$label, $value, $icon])
                        <div class="prow border-gray-100 dark:border-white/5">
                            <svg class="prow-icon text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
                            </svg>
                            <span class="prow-label text-gray-400 dark:text-gray-500">{{ $label }}</span>
                            <span class="prow-val text-gray-800 dark:text-gray-200">{{ $value ?? '—' }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Parent Portal --}}
                @if($student->guardians->isNotEmpty())
                @php $pg = $student->guardians->where('priority','primary')->first() ?? $student->guardians->first(); @endphp
                <div class="mini-card bg-gray-50 dark:bg-white/2 border-gray-100 dark:border-white/5">
                    <p class="mini-card-title text-gray-400 dark:text-gray-500">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        Parent Portal
                    </p>
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-800 dark:text-gray-200 truncate">{{ $pg?->name }}</p>
                            @if($pg?->user_id)
                            <p class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-1 mt-0.5">
                                <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Portal account active
                            </p>
                            @else
                            <p class="text-xs text-gray-400 mt-0.5">No portal account yet</p>
                            @endif
                        </div>
                        <a href="{{ config('app.url') }}/parent-portal/login" target="_blank"
                           class="flex-shrink-0 text-xs font-semibold text-emerald-600 border border-emerald-200 dark:border-emerald-500/30 px-3 py-1.5 rounded-xl hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors">
                            Parent Portal →
                        </a>
                    </div>
                </div>
                @endif

                {{-- Enrolled Subjects --}}
                @if(isset($student->subjects) && $student->subjects->count())
                @php
                    $coreS  = $student->subjects->where('pivot.subject_type','core');
                    $mandS  = $student->subjects->where('pivot.subject_type','elective_mandatory');
                    $groupS = $student->subjects->where('pivot.subject_type','elective_group');
                @endphp
                <div class="mini-card bg-gray-50 dark:bg-white/2 border-gray-100 dark:border-white/5">
                    <p class="mini-card-title text-gray-400 dark:text-gray-500">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        Enrolled Subjects
                    </p>
                    <div class="space-y-3">
                        @if($coreS->count())
                        <div>
                            <p class="text-[10px] font-bold text-blue-500 uppercase tracking-wide mb-1.5">Core</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($coreS as $sub)
                                <span class="text-xs bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-400 px-2.5 py-1 rounded-lg font-medium">{{ $sub->name }}</span>
                                @endforeach
                            </div>
                        </div>
                        @endif
                        @if($mandS->count())
                        <div>
                            <p class="text-[10px] font-bold text-amber-500 uppercase tracking-wide mb-1.5">Mandatory Electives</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($mandS as $sub)
                                <span class="text-xs bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400 px-2.5 py-1 rounded-lg font-medium">{{ $sub->name }}</span>
                                @endforeach
                            </div>
                        </div>
                        @endif
                        @if($groupS->count())
                        <div>
                            <p class="text-[10px] font-bold text-violet-500 uppercase tracking-wide mb-1.5">Group Electives</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($groupS as $sub)
                                <span class="text-xs bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-400 px-2.5 py-1 rounded-lg font-medium">{{ $sub->name }}</span>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- House Reassignment --}}
                @if($autoAssignHouses ?? true)
                @can('reassign_houses')
                <div class="mini-card bg-gray-50 dark:bg-white/2 border-gray-100 dark:border-white/5">
                    <p class="mini-card-title text-gray-400 dark:text-gray-500">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        Reassign House
                    </p>
                    <form method="POST" action="{{ route('admin.houses.reassign') }}" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <select name="house_id" class="flex-1 px-3 py-2 text-sm border border-gray-200 dark:border-white/10 rounded-xl bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            <option value="">Select house…</option>
                            @foreach(\App\Models\House::where('is_closed',false)->get() as $house)
                            <option value="{{ $house->id }}" {{ $student->house_id == $house->id ? 'selected' : '' }}>
                                {{ $house->name }} ({{ ucfirst($house->gender ?? '') }})
                            </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-secondary text-sm px-4">Reassign</button>
                    </form>
                </div>
                @endcan
                @endif

            </div>{{-- /right column --}}
        </div>
    </div>{{-- /profile tab --}}

    {{-- ──────────────────────── GUARDIANS TAB ──────────────────────── --}}
    <div x-show="tab==='guardians'" x-cloak class="p-5 sm:p-6">
        @if($student->guardians->count())
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($student->guardians->sortBy('priority') as $guardian)
            @php $isPrimary = $guardian->priority === 'primary'; @endphp
            <div class="rounded-2xl overflow-hidden border
                {{ $isPrimary ? 'border-emerald-200 dark:border-emerald-500/30' : 'border-gray-100 dark:border-white/5' }}">

                {{-- Card header --}}
                <div class="px-4 py-3.5 flex items-center justify-between
                    {{ $isPrimary ? 'bg-emerald-50 dark:bg-emerald-500/10' : 'bg-gray-50 dark:bg-white/2' }}">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-sm flex-shrink-0
                            {{ $isPrimary ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400' : 'bg-gray-200 dark:bg-white/10 text-gray-600 dark:text-gray-400' }}">
                            {{ strtoupper(substr($guardian->name, 0, 1)) }}
                        </div>
                        <div>
                            <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $guardian->name }}</p>
                            <p class="text-xs text-gray-400">{{ $isPrimary ? 'Primary Guardian' : 'Secondary Guardian' }}</p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full capitalize
                        {{ $isPrimary ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' : 'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400' }}">
                        {{ $guardian->relationship }}
                    </span>
                </div>

                {{-- Card body --}}
                <div class="px-4 py-4 space-y-2.5">
                    @foreach([
                        ['M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z', $guardian->phone_number],
                        ['M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', $guardian->email],
                        ['M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', $guardian->occupation],
                        ['M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z', $guardian->hometown ?? null],
                        ['M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', $guardian->address],
                    ] as [$icon, $val])
                    @if($val)
                    <div class="flex items-start gap-2.5">
                        <svg class="w-3.5 h-3.5 text-gray-300 dark:text-gray-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
                        </svg>
                        <span class="text-sm text-gray-700 dark:text-gray-300 break-all">{{ $val }}</span>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="text-center py-20">
            <div class="w-16 h-16 rounded-2xl bg-gray-100 dark:bg-white/5 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <p class="text-sm font-semibold text-gray-400">No guardian information submitted yet</p>
        </div>
        @endif
    </div>

    {{-- ──────────────────────── DOCUMENTS TAB ──────────────────────── --}}
    <div x-show="tab==='documents'" x-cloak class="p-5 sm:p-6">
        <div class="space-y-3" x-data="rejectModal()">
            @foreach($documentTypes as $docType)
            @php $doc = $uploadedDocs[$docType->id] ?? null; @endphp
            <div class="flex items-center gap-4 border rounded-2xl p-4 transition-colors
                {{ $doc?->status === 'approved' ? 'border-emerald-200 bg-emerald-50/50 dark:border-emerald-500/20 dark:bg-emerald-500/5'
                 : ($doc?->status === 'rejected' ? 'border-red-200 bg-red-50/50 dark:border-red-500/20 dark:bg-red-500/5'
                 : ($doc ? 'border-amber-200 bg-amber-50/30 dark:border-amber-500/20' : 'border-gray-100 dark:border-white/5')) }}">

                {{-- Status icon --}}
                <div class="flex-shrink-0">
                    @if($doc?->status === 'approved')
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center">
                            <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    @elseif($doc?->status === 'rejected')
                        <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-500/20 flex items-center justify-center">
                            <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </div>
                    @elseif($doc)
                        <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-500/20 flex items-center justify-center">
                            <svg class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-xl bg-gray-100 dark:bg-white/5 flex items-center justify-center">
                            <svg class="w-5 h-5 text-gray-300 dark:text-gray-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z"/></svg>
                        </div>
                    @endif
                </div>

                {{-- Info --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1.5">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $docType->name }}</p>
                        @if($docType->is_mandatory)
                        <span class="text-[10px] font-bold text-red-400">REQUIRED</span>
                        @endif
                    </div>
                    @if($doc)
                    <p class="text-xs text-gray-400 mt-0.5 truncate">
                        {{ $doc->original_filename ?? basename($doc->file_path ?? '') }} · {{ $doc->created_at?->format('d M Y') }}
                    </p>
                    @if($doc->status === 'rejected' && $doc->rejection_note)
                    <p class="text-xs text-red-500 font-medium mt-0.5">⚠ {{ $doc->rejection_note }}</p>
                    @endif
                    @else
                    <p class="text-xs text-gray-400 mt-0.5">Not uploaded</p>
                    @endif
                </div>

                {{-- Actions --}}
                <div class="flex items-center gap-2 flex-shrink-0">
                    @if($doc)
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full
                        {{ $doc->status==='approved' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400'
                        : ($doc->status==='rejected' ? 'bg-red-100 text-red-600 dark:bg-red-500/15 dark:text-red-400'
                        : 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400') }}">
                        {{ ucfirst($doc->status) }}
                    </span>
                    <a href="{{ route('admin.admission.document.serve', $doc) }}" target="_blank"
                       class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline px-2 py-1 rounded-lg hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors">
                        View
                    </a>
                    @if($doc->status === 'pending')
                    <form method="POST" action="{{ route('admin.documents.approve', $doc) }}" class="inline">
                        @csrf @method('PATCH')
                        <button type="submit" class="text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 rounded-lg transition-colors">
                            Approve
                        </button>
                    </form>
                    <button type="button"
                            @click="open=true; docId={{ $doc->id }}; docUrl='{{ route('admin.documents.reject', $doc) }}'"
                            class="text-xs font-semibold text-red-500 hover:text-red-700 px-2 py-1.5 rounded-lg hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                        Reject
                    </button>
                    @endif
                    @else
                    <span class="text-xs text-gray-300 dark:text-gray-600 px-2">Missing</span>
                    @endif
                </div>
            </div>
            @endforeach

            {{-- Reject modal --}}
            <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
                <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.stop>
                    <div class="px-5 py-4 border-b border-gray-100 dark:border-white/8 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">Reject Document</h3>
                        <button @click="open=false" class="w-7 h-7 flex items-center justify-center rounded-full hover:bg-gray-100 dark:hover:bg-white/5 text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <form :action="docUrl" method="POST" class="p-5 space-y-4">
                        @csrf @method('PATCH')
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Reason for Rejection <span class="text-red-500">*</span>
                            </label>
                            <select @change="if($event.target.value){note=$event.target.value;$event.target.value=''}"
                                class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-500 dark:text-gray-400 focus:outline-none focus:ring-2 focus:ring-red-400 mb-2">
                                <option value="">— Select a preset reason —</option>
                                <option value="Document is blurry or unclear. Please re-upload a clearer copy.">Image is blurry or unclear</option>
                                <option value="Wrong document uploaded. Please upload the correct document type.">Wrong document type uploaded</option>
                                <option value="Document appears to be expired. Please upload a valid document.">Document is expired</option>
                                <option value="Document information does not match your registration details.">Information mismatch with records</option>
                                <option value="Document is incomplete or partially cut off. Please upload the full document.">Document is incomplete or cut off</option>
                                <option value="Poor image quality. Please scan or photograph the document under good lighting.">Poor image quality</option>
                            </select>
                            <textarea name="rejection_note" x-model="note" rows="3" required
                                class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white resize-none focus:outline-none focus:ring-2 focus:ring-red-400"
                                placeholder="Select a preset above or type a custom reason…"></textarea>
                            <p class="text-xs text-gray-400 mt-1">Student will see this reason and can re-upload.</p>
                        </div>
                        <div class="flex gap-3">
                            <button type="button" @click="open=false" class="btn-secondary flex-1">Cancel</button>
                            <button type="submit" :disabled="note.length < 5" :class="note.length < 5 ? 'opacity-40 cursor-not-allowed' : ''"
                                class="flex-1 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-sm font-semibold transition-colors">
                                Reject Document
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ──────────────────────── HEALTH TAB ──────────────────────── --}}
    <div x-show="tab==='health'" x-cloak class="p-5 sm:p-6">
        @if($student->healthRecord)
        @php $h = $student->healthRecord; @endphp
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="mini-card bg-gray-50 dark:bg-white/2 border-gray-100 dark:border-white/5">
                <p class="mini-card-title text-red-500 dark:text-red-400">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                    Vitals
                </p>
                <div class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach([
                        ['Blood Group', $h->blood_group ?? null,                      'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
                        ['Height',      $h->height_cm ? $h->height_cm.' cm' : null,  'M7 16V4m0 0L3 8m4-4l4 4M17 8v12m0 0l4-4m-4 4l-4-4'],
                        ['Weight',      $h->weight_kg ? $h->weight_kg.' kg' : null,  'M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3'],
                        ['Vision',      $h->vision ?? null,                           'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z'],
                    ] as [$label, $value, $icon])
                    <div class="prow border-gray-100 dark:border-white/5">
                        <svg class="prow-icon text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
                        </svg>
                        <span class="prow-label text-gray-400 dark:text-gray-500">{{ $label }}</span>
                        <span class="prow-val text-gray-800 dark:text-gray-200">{{ $value ?? '—' }}</span>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="mini-card bg-gray-50 dark:bg-white/2 border-gray-100 dark:border-white/5">
                <p class="mini-card-title text-orange-500 dark:text-orange-400">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                    </svg>
                    Medical
                </p>
                <div class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach([
                        ['Allergies',         $h->allergies ?? null,                                   'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
                        ['Disabilities',      $h->disabilities ?? null,                               'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636'],
                        ['Medications',       $h->medical_conditions ?? $h->known_conditions ?? null, 'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z'],
                        ['Emergency Contact', $h->emergency_contact ?? null,                          'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z'],
                    ] as [$label, $value, $icon])
                    <div class="prow border-gray-100 dark:border-white/5">
                        <svg class="prow-icon text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
                        </svg>
                        <span class="prow-label text-gray-400 dark:text-gray-500">{{ $label }}</span>
                        <span class="prow-val text-gray-800 dark:text-gray-200">{{ $value ?? '—' }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @else
        <div class="text-center py-20">
            <div class="w-16 h-16 rounded-2xl bg-gray-100 dark:bg-white/5 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                </svg>
            </div>
            <p class="text-sm font-semibold text-gray-400">No health record submitted yet</p>
        </div>
        @endif
    </div>

</div>{{-- /tabs card --}}

{{-- ══════════════════ DEACTIVATE MODAL ══════════════════ --}}
@can('deactivate_students')
@if(!$isTerminal)
<div x-show="deactivateOpen" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     @keydown.escape.window="deactivateOpen=false">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="deactivateOpen=false"></div>

    {{-- Panel --}}
    <div class="relative z-10 w-full max-w-md bg-white dark:bg-slate-800 rounded-2xl shadow-2xl overflow-hidden"
         @click.stop>

        {{-- Header --}}
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-white/10">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Deactivate Student</h3>
                <p class="text-xs text-gray-400 mt-0.5">{{ $student->full_name }} · {{ $student->index_number }}</p>
            </div>
            <button @click="deactivateOpen=false"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.admission.deactivate', $student) }}">
            @csrf

            {{-- Type selector --}}
            <div class="px-5 pt-4 pb-2">
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-3">Action</p>
                <div class="grid grid-cols-3 gap-2">
                    @foreach([
                        ['graduate', 'Graduate', 'teal',   'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z'],
                        ['withdraw', 'Withdraw', 'orange', 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636'],
                        ['transfer', 'Transfer', 'sky',    'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
                    ] as [$val, $label, $color, $icon])
                    <label :class="deactivateType === '{{ $val }}'
                               ? 'ring-2 ring-{{ $color }}-500 bg-{{ $color }}-50 dark:bg-{{ $color }}-500/10 border-{{ $color }}-200 dark:border-{{ $color }}-500/30'
                               : 'border-gray-200 dark:border-white/10 hover:border-gray-300 dark:hover:border-white/20'"
                           class="flex flex-col items-center gap-1.5 p-3 rounded-xl border cursor-pointer transition-all">
                        <input type="radio" name="type" value="{{ $val }}" x-model="deactivateType" class="sr-only">
                        <svg class="w-5 h-5 text-{{ $color }}-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
                        </svg>
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $label }}</span>
                    </label>
                    @endforeach
                </div>
            </div>

            @if(!empty($libraryOwed))
            <div class="mx-5 mt-3 rounded-xl border px-3 py-2.5 text-xs {{ $libraryClearanceRequired ? 'border-red-200 bg-red-50 text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300' : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300' }}">
                <p class="font-semibold">Library: {{ $libraryOwed }}.</p>
                <p class="mt-0.5">
                    {{ $libraryClearanceRequired ? 'This student must be cleared by the library before they can leave.' : 'You can still continue; the library keeps the record.' }}
                    @can('view_library')<a href="{{ route('admin.library.student-history', $student) }}" class="underline font-semibold">See their library record</a>@endcan
                </p>
            </div>
            @endif

            {{-- Graduate fields --}}
            <div x-show="deactivateType === 'graduate'" class="px-5 pt-3 pb-2 space-y-3">
                <div>
                    <label class="form-label text-xs">Graduation Year</label>
                    <input type="number" name="graduation_year" x-model="deactivateYear"
                           min="1980" max="{{ date('Y') + 1 }}"
                           class="form-input w-full">
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    The student becomes an alumnus automatically: their login becomes an alumni portal login and they are texted a portal link.
                </p>
            </div>

            {{-- Withdraw fields --}}
            <div x-show="deactivateType === 'withdraw'" class="px-5 pt-3 pb-2 space-y-3">
                <div>
                    <label class="form-label text-xs">Reason <span class="text-gray-400">(optional)</span></label>
                    <textarea name="reason" rows="2" placeholder="e.g. Financial difficulty, relocation…"
                              class="form-input w-full resize-none"></textarea>
                </div>
                <div>
                    <label class="form-label text-xs">Effective Date <span class="text-gray-400">(optional)</span></label>
                    <input type="date" name="effective_date" class="form-input w-full">
                </div>
            </div>

            {{-- Transfer fields --}}
            <div x-show="deactivateType === 'transfer'" class="px-5 pt-3 pb-2 space-y-3">
                <div>
                    <label class="form-label text-xs">Destination School</label>
                    <input type="text" name="destination_school" placeholder="Name of the receiving school"
                           class="form-input w-full">
                </div>
                <div>
                    <label class="form-label text-xs">Transfer Certificate No. <span class="text-gray-400">(optional)</span></label>
                    <input type="text" name="certificate_number" placeholder="e.g. TC-2025-001"
                           class="form-input w-full">
                </div>
                <div>
                    <label class="form-label text-xs">Effective Date <span class="text-gray-400">(optional)</span></label>
                    <input type="date" name="effective_date" class="form-input w-full">
                </div>
            </div>

            {{-- Warning --}}
            <div class="mx-5 mt-2 px-3 py-2 rounded-lg bg-red-50 dark:bg-red-500/10 border border-red-100 dark:border-red-500/20">
                <p class="text-xs text-red-600 dark:text-red-400 font-medium">
                    This is permanent. The student will be deactivated and removed from active class/house rolls.
                </p>
            </div>

            {{-- Footer --}}
            <div class="flex items-center justify-end gap-3 px-5 py-4 border-t border-gray-100 dark:border-white/10 mt-4">
                <button type="button" @click="deactivateOpen=false"
                        class="btn-secondary text-sm">Cancel</button>
                <button type="submit" class="btn-danger text-sm">
                    Confirm
                    <span x-text="{'graduate':'Graduation','withdraw':'Withdrawal','transfer':'Transfer'}[deactivateType]"></span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endcan

</div>{{-- /x-data --}}

<script>
function rejectModal() {
    return { open: false, docId: null, docUrl: '', note: '' };
}
</script>
@endsection
