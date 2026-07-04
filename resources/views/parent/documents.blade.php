@extends('parent.layout')
@section('page_title', 'Documents')

@section('content')
<div class="space-y-5 max-w-3xl">

    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">Documents</h1>
        <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Status of your ward's required admission documents</p>
    </div>

    @php
        $total    = $documentTypes->count();
        $approved = $uploadedDocs->filter(fn($d) => $d->status === 'approved')->count();
        $rejected = $uploadedDocs->filter(fn($d) => $d->status === 'rejected')->count();
        $pending  = $uploadedDocs->filter(fn($d) => in_array($d->status,['pending','uploaded']))->count();
        $missing  = $total - $uploadedDocs->count();
    @endphp

    {{-- Summary tiles --}}
    <div class="grid grid-cols-4 gap-3">
        @foreach([
            ['Total',    $total,    'bg-gray-100 dark:bg-slate-700/50 text-gray-700 dark:text-slate-300'],
            ['Approved', $approved, 'bg-emerald-100 text-emerald-700'],
            ['Pending',  $pending,  'bg-amber-100 text-amber-700'],
            ['Rejected', $rejected, 'bg-red-100 text-red-700'],
        ] as [$lbl,$val,$cls])
        <div class="{{ $cls }} rounded-2xl px-4 py-4 text-center">
            <p class="text-2xl font-extrabold">{{ $val }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">{{ $lbl }}</p>
        </div>
        @endforeach
    </div>

    {{-- Progress bar --}}
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-100 dark:border-slate-700/60 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <p class="text-xs font-semibold text-gray-500 dark:text-slate-400">Approval Progress</p>
            <p class="text-xs font-bold text-gray-700 dark:text-slate-300">{{ $total > 0 ? round($approved/$total*100) : 0 }}%</p>
        </div>
        <div class="w-full h-2 bg-gray-100 dark:bg-slate-700/50 rounded-full overflow-hidden">
            <div class="h-full bg-emerald-500 rounded-full transition-all" style="width:{{ $total > 0 ? round($approved/$total*100) : 0 }}%"></div>
        </div>
        <p class="text-xs text-gray-400 dark:text-slate-500 mt-1.5">{{ $approved }} of {{ $total }} documents approved</p>
    </div>

    {{-- Document list --}}
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-100 dark:border-slate-700/60 overflow-hidden shadow-sm">
        <div class="px-5 py-3.5 border-b border-gray-50">
            <h3 class="text-xs font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Required Documents</h3>
        </div>
        <div class="divide-y divide-gray-50 dark:divide-slate-700/50">
            @foreach($documentTypes as $dt)
            @php
                $doc = $uploadedDocs->get($dt->id);
                $st  = $doc?->status ?? 'missing';
                [$stClass,$stLabel] = match($st) {
                    'approved' => ['bg-emerald-100 text-emerald-700', 'Approved'],
                    'pending'  => ['bg-amber-100 text-amber-700',     'Pending Review'],
                    'uploaded' => ['bg-blue-100 text-blue-700',       'Under Review'],
                    'rejected' => ['bg-red-100 text-red-700',         'Rejected'],
                    default    => ['bg-gray-100 dark:bg-slate-700/50 text-gray-500 dark:text-slate-400',       'Not Uploaded'],
                };
            @endphp
            <div class="flex items-start gap-4 px-5 py-4">
                {{-- Icon --}}
                <div class="w-10 h-10 rounded-xl flex-shrink-0 flex items-center justify-center
                    {{ $st === 'approved' ? 'bg-emerald-50' : ($st === 'rejected' ? 'bg-red-50' : 'bg-gray-50') }}">
                    @if($st === 'approved')
                        <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @elseif($st === 'rejected')
                        <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @elseif($st === 'missing')
                        <svg class="w-5 h-5 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    @else
                        <svg class="w-5 h-5 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @endif
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $dt->name }}</p>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $stClass }} flex-shrink-0">{{ $stLabel }}</span>
                    </div>
                    @if($dt->description)
                    <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">{{ $dt->description }}</p>
                    @endif
                    @if($st === 'rejected' && $doc?->rejection_note)
                    <div class="mt-2 px-3 py-2 bg-red-50 dark:bg-red-900/20 border border-red-100 rounded-xl">
                        <p class="text-xs font-bold text-red-600">Rejection Reason:</p>
                        <p class="text-xs text-red-500 mt-0.5">{{ $doc->rejection_note }}</p>
                        <p class="text-xs text-red-400 mt-1">Please ask your ward to log in to the student portal and re-upload this document.</p>
                    </div>
                    @endif
                    @if($doc?->reviewed_at)
                    <p class="text-[10px] text-gray-300 mt-1">Reviewed {{ $doc->reviewed_at->diffForHumans() }}</p>
                    @elseif($doc?->created_at)
                    <p class="text-[10px] text-gray-300 mt-1">Uploaded {{ $doc->created_at->diffForHumans() }}</p>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>

</div>
@endsection
