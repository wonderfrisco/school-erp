@extends('layouts.app')
@section('page_title', 'Declare Results')

@section('breadcrumb')
    <a href="{{ route('admin.elections.index') }}" class="hover:text-primary-600">Elections</a>
    <span class="mx-2">/</span>
    <span>Declare Results</span>
@endsection

@push('styles')
<style>
.pos-tab {
    transition: transform 0.2s cubic-bezier(0.34,1.3,0.64,1),
                box-shadow 0.2s ease,
                border-color 0.15s ease;
}
.pos-tab:hover:not([data-active="true"]) {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px -3px rgba(0,0,0,0.08);
}
</style>
@endpush

@section('content')
@php
    $_posColors = ['#10b981','#0ea5e9','#6366f1','#f59e0b','#ec4899','#94a3b8'];
    $_colorMap  = [];
    foreach (($positions ?? collect()) as $_ci => $_cp) {
        $_colorMap[$_cp->id] = $_posColors[$_ci % count($_posColors)];
    }
    $declaredCount = isset($positions) ? $positions->whereNotNull('declared_at')->count() : 0;
    $totalPositions = isset($positions) ? $positions->count() : 0;
    $declarePct = $totalPositions > 0 ? (int) round($declaredCount / $totalPositions * 100) : 0;
@endphp

<div class="space-y-6" x-data="{
    positionId: {{ $positions->first()?->id ?? 'null' }},
    electionId: {{ $selectedVote?->id ?? 'null' }},
    storageKey: 'declare_position_' + ({{ $selectedVote?->id ?? 'null' }} ?? 'none'),
    confirmOpen: false,
    confirmPosition: '',
    confirmForm: null,
    declaring: false,
    init() {
        const saved = sessionStorage.getItem(this.storageKey);
        if (saved !== null) {
            const id = parseInt(saved);
            if (@js($positions->pluck('id'))?.includes(id)) {
                this.positionId = id;
            }
        }
        this.$watch('positionId', (id) => sessionStorage.setItem(this.storageKey, id));
    },
    openConfirm(posName, formId) {
        this.confirmPosition = posName;
        this.confirmForm     = document.getElementById(formId);
        this.confirmOpen     = true;
    },
    submitDeclare() {
        this.declaring = true;
        sessionStorage.setItem(this.storageKey, this.positionId);
        this.$nextTick(() => this.confirmForm?.submit());
    }
}">

    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400 flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if($errors->any())
    <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
        {{ $errors->first() }}
    </div>
    @endif

    @if(!$selectedVote && $elections->isEmpty())
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 text-center py-16 shadow-sm">
        <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
        </svg>
        <p class="text-sm text-gray-400">No elections available to declare results for.</p>
    </div>
    @else

    {{-- ── Election info banner ── --}}
    @if($selectedVote)
    @php
        $bannerStatus = $selectedVote->statusLabel();
        $bannerColor  = match($bannerStatus) {
            'Open'              => '#10b981',
            'Results Published' => '#8b5cf6',
            'Upcoming'          => '#f59e0b',
            'Closed'            => '#ef4444',
            default             => '#94a3b8',
        };
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="h-1" style="background:linear-gradient(to right,{{ $bannerColor }},{{ $bannerColor }}88)"></div>
        <div class="px-5 py-4">
            <div class="flex items-start justify-between gap-4 flex-wrap">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="text-[11px] font-black uppercase tracking-widest px-2.5 py-0.5 rounded-full text-white"
                              style="background:{{ $bannerColor }}">{{ $bannerStatus }}</span>
                        <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-white/10 px-2 py-0.5 rounded-full">
                            {{ $selectedVote->audienceLabel() }}
                        </span>
                    </div>
                    <h1 class="text-lg font-extrabold text-gray-900 dark:text-white leading-tight truncate">
                        {{ $selectedVote->name }}
                    </h1>
                    @if($totalPositions > 0)
                    <div class="flex items-center gap-3 mt-2">
                        <div class="flex-1 max-w-48 h-1.5 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-700"
                                 style="width:{{ $declarePct }}%;background:{{ $bannerColor }}"></div>
                        </div>
                        <span class="text-xs font-semibold"
                              style="color:{{ $bannerColor }}">
                            {{ $declaredCount }}/{{ $totalPositions }} declared
                        </span>
                    </div>
                    @endif
                </div>

                {{-- Election selector --}}
                @if($elections->count() > 1)
                <form method="GET" class="flex-shrink-0">
                    <div class="relative">
                        <select name="election_id"
                                class="appearance-none bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10
                                       text-sm font-medium text-gray-700 dark:text-gray-300
                                       pl-3 pr-8 py-2 rounded-xl focus:outline-none focus:border-gray-300
                                       transition-colors cursor-pointer"
                                onchange="this.form.submit()">
                            @foreach($elections as $e)
                            <option value="{{ $e->id }}" {{ $selectedVote->id == $e->id ? 'selected' : '' }}>
                                {{ Str::limit($e->name, 40) }} ({{ $e->statusLabel() }})
                            </option>
                            @endforeach
                        </select>
                        <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>
                </form>
                @endif
            </div>
        </div>
    </div>
    @else
    {{-- No election selected — plain selector --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5">
        <form method="GET">
            <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-2">Election</label>
            <select name="election_id" onchange="this.form.submit()"
                    class="w-full form-input text-sm font-medium">
                <option value="">Select an election…</option>
                @foreach($elections as $e)
                <option value="{{ $e->id }}">{{ $e->name }} ({{ $e->statusLabel() }})</option>
                @endforeach
            </select>
        </form>
    </div>
    @endif

    @if($selectedVote?->is_open)
    <div class="flex items-start gap-3 rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 px-4 py-3.5 shadow-sm">
        <div class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-500/20 flex items-center justify-center flex-shrink-0">
            <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
        </div>
        <div>
            <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">Voting is still in progress</p>
            <p class="text-xs text-amber-600 dark:text-amber-400 mt-0.5">Close the election before declaring results for any position.</p>
        </div>
    </div>
    @endif

    @if($selectedVote && $positions->isNotEmpty())

    {{-- ── Position tabs ── --}}
    <div class="flex flex-wrap gap-2">
        @foreach($positions as $pos)
        @php
            $pc       = $_colorMap[$pos->id];
            $declared = (bool) $pos->declared_at;
        @endphp
        <button type="button"
                class="pos-tab inline-flex items-center gap-2 text-xs font-bold px-3.5 py-2 rounded-xl border transition-all duration-150"
                :data-active="positionId === {{ $pos->id }}"
                :style="positionId === {{ $pos->id }}
                    ? 'background:{{ $pc }};color:#fff;border-color:transparent;box-shadow:0 3px 12px {{ $pc }}55'
                    : '{{ $declared ? 'background:' . $pc . '0f;color:' . $pc . ';border-color:' . $pc . '30' : 'background:#f8fafc;color:#64748b;border-color:#e2e8f0' }}'"
                @click="positionId = {{ $pos->id }}">
            @if($declared)
            <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
            </svg>
            @else
            <span class="w-2 h-2 rounded-full flex-shrink-0"
                  :style="positionId === {{ $pos->id }} ? 'background:rgba(255,255,255,0.7)' : 'background:{{ $pc }}'"></span>
            @endif
            {{ $pos->name }}
        </button>
        @endforeach
    </div>

    {{-- ── Per-position panel ── --}}
    @foreach($positions as $position)
    @php
        $posColor   = $_colorMap[$position->id];
        $posTotal   = $position->candidates->sum('results_count');
        $sorted     = $position->candidates->sortByDesc('results_count')->values();
        $isTied     = $sorted->count() > 1
                      && $sorted->first()?->results_count === $sorted->get(1)?->results_count
                      && $sorted->first()?->results_count > 0;
        $canDeclare = !$isTied && !$selectedVote->is_open;
    @endphp

    <div x-show="positionId === {{ $position->id }}" x-cloak class="space-y-4">

        {{-- Position action bar --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden"
             style="border-left:4px solid {{ $posColor }}">
            <div class="px-5 py-4 flex items-center justify-between gap-4 flex-wrap">
                <div>
                    <div class="flex items-center gap-2 mb-0.5">
                        <span class="w-2.5 h-2.5 rounded-full" style="background:{{ $posColor }}"></span>
                        <h2 class="text-base font-extrabold text-gray-900 dark:text-white">{{ $position->name }}</h2>
                    </div>
                    @if($position->declared_at)
                    <p class="text-xs font-semibold pl-4" style="color:{{ $posColor }}">
                        Declared {{ $position->declared_at->format('d M Y, H:i') }}
                    </p>
                    @elseif($isTied)
                    <p class="text-xs text-amber-600 dark:text-amber-400 font-semibold pl-4">Tied — cannot declare until resolved</p>
                    @else
                    <p class="text-xs text-gray-400 pl-4">
                        {{ $posTotal > 0 ? number_format($posTotal) . ' votes cast · pending declaration' : 'No votes yet' }}
                    </p>
                    @endif
                </div>

                <div class="flex items-center gap-2 flex-shrink-0">
                    {{-- Hidden form --}}
                    <form id="declare-form-{{ $position->id }}"
                          method="POST"
                          action="{{ route('admin.elections.positions.declare', $position) }}"
                          class="hidden">@csrf</form>

                    {{-- Declare button --}}
                    @if(!$selectedVote->published_at)
                    <button type="button"
                            @if(!$canDeclare) disabled @endif
                            @click="openConfirm('{{ addslashes($position->name) }}', 'declare-form-{{ $position->id }}')"
                            class="inline-flex items-center gap-2 text-sm font-bold px-4 py-2.5 rounded-xl transition-colors
                                   {{ $canDeclare
                                       ? 'text-white shadow-sm'
                                       : 'bg-gray-100 dark:bg-gray-700 text-gray-400 cursor-not-allowed' }}"
                            style="{{ $canDeclare ? 'background:' . $posColor . ';box-shadow:0 2px 8px ' . $posColor . '44' : '' }}">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                        </svg>
                        {{ $position->declared_at ? 'Re-declare' : 'Declare Winner' }}
                    </button>
                    @endif

                    {{-- Tie Re-run --}}
                    @if($isTied && !$position->rerunElection)
                    <form method="POST" action="{{ route('admin.elections.positions.rerun', $position) }}">
                        @csrf
                        <button type="button"
                                onclick="swalSubmit(this, 'Create Re-run', 'Create a re-run election for the tied candidates in &quot;{{ addslashes($position->name) }}&quot;?', 'Yes, Create Re-run', false)"
                                class="inline-flex items-center gap-2 text-sm font-bold px-4 py-2.5 rounded-xl text-white bg-amber-500 hover:bg-amber-600 transition-colors shadow-sm">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            Create Re-run
                        </button>
                    </form>
                    @elseif($isTied && $position->rerunElection)
                    <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold
                                 bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400
                                 border border-amber-200 dark:border-amber-700">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Re-run created
                    </span>
                    @endif

                    {{-- PDF export --}}
                    @if($position->declared_at)
                    <a href="{{ route('admin.elections.positions.results-pdf', $position) }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl
                              bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10
                              text-gray-600 dark:text-gray-300 hover:border-gray-300 transition-colors shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        PDF
                    </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Results table --}}
        @if(!$position->declared_at)
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-dashed border-gray-200 dark:border-gray-700 py-12 text-center shadow-sm">
            <div class="w-12 h-12 rounded-xl mx-auto mb-3 flex items-center justify-center"
                 style="background:{{ $posColor }}18">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="{{ $posColor }}">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                </svg>
            </div>
            <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">Results not yet declared</p>
            <p class="text-xs text-gray-400 mt-1">
                @if($isTied)
                    This position is tied — create a re-run to resolve it.
                @elseif($selectedVote->is_open)
                    Close the election first, then declare.
                @else
                    Click <span class="font-bold" style="color:{{ $posColor }}">Declare Winner</span> above to reveal the official result.
                @endif
            </p>
        </div>
        @else

        {{-- Declared results table --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">

            {{-- Table header --}}
            <div class="grid text-[10px] font-black text-gray-400 uppercase tracking-widest
                        bg-gray-50 dark:bg-white/[0.03] border-b border-gray-100 dark:border-white/5 px-5 py-3"
                 style="grid-template-columns:2.5rem 3.5rem 1fr 6rem 13rem 9rem">
                <div>#</div>
                <div></div>
                <div>Candidate</div>
                <div class="text-right">Votes</div>
                <div class="text-right pr-2">Share</div>
                <div class="text-center">Status</div>
            </div>

            @forelse($sorted as $rank => $candidate)
            @php
                $pct              = $posTotal > 0 ? round($candidate->results_count / $posTotal * 100, 1) : 0;
                $isDeclaredWinner = $position->declared_at && $position->winner_candidate_id === $candidate->id;
                $initials         = collect(explode(' ', $candidate->student?->full_name ?? '?'))
                    ->map(fn($w) => strtoupper(substr($w,0,1)))->filter()->take(2)->implode('');
                $medalStyle = match($rank) {
                    0 => 'background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#fff',
                    1 => 'background:linear-gradient(135deg,#94a3b8,#cbd5e1);color:#fff',
                    2 => 'background:linear-gradient(135deg,#b45309,#d97706);color:#fff',
                    default => 'background:#f1f5f9;color:#94a3b8',
                };
                $barStyle = $isDeclaredWinner
                    ? 'background:linear-gradient(to right,#f59e0b,#fbbf24)'
                    : 'background:linear-gradient(to right,' . $posColor . ',' . $posColor . 'aa)';
            @endphp
            <div class="grid items-center px-5 py-4 border-b border-gray-50 dark:border-white/[0.04] last:border-0 transition-colors
                        {{ $isDeclaredWinner ? 'bg-amber-50/50 dark:bg-amber-500/5' : 'hover:bg-gray-50/50 dark:hover:bg-white/[0.02]' }}"
                 style="grid-template-columns:2.5rem 3.5rem 1fr 6rem 13rem 9rem;{{ $isDeclaredWinner ? 'border-left:3px solid #f59e0b' : 'border-left:3px solid transparent' }}">

                {{-- Medal --}}
                <div class="w-7 h-7 rounded-full flex items-center justify-center text-[11px] font-black shadow-sm flex-shrink-0"
                     style="{{ $medalStyle }}">
                    {{ $rank + 1 }}
                </div>

                {{-- Photo --}}
                <div>
                    <div class="w-10 h-10 rounded-full overflow-hidden flex-shrink-0"
                         style="{{ $isDeclaredWinner ? 'padding:1.5px;background:linear-gradient(135deg,#f59e0b,#fbbf24)' : '' }}">
                        @if($candidate->photo)
                        <img src="{{ asset('storage/' . $candidate->photo) }}"
                             class="w-full h-full rounded-full object-cover object-top"
                             style="{{ $isDeclaredWinner ? 'border:1.5px solid #fff' : '' }}" alt="">
                        @else
                        <div class="w-full h-full rounded-full flex items-center justify-center text-xs font-bold"
                             style="{{ $isDeclaredWinner ? 'border:1.5px solid #fff;' : '' }}background:{{ $posColor }}22;color:{{ $posColor }}">
                            {{ $initials }}
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Name + class --}}
                <div class="min-w-0 pr-3">
                    <p class="text-sm font-bold truncate {{ $isDeclaredWinner ? 'text-amber-700 dark:text-amber-400' : 'text-gray-800 dark:text-gray-200' }}">
                        {{ $candidate->student?->full_name ?? 'Unknown' }}
                    </p>
                    @if($candidate->student?->class?->name)
                    <p class="text-[10px] text-gray-400 mt-0.5">{{ $candidate->student->class->name }}</p>
                    @endif
                </div>

                {{-- Votes --}}
                <div class="text-right text-sm font-black {{ $isDeclaredWinner ? 'text-amber-600 dark:text-amber-400' : 'text-gray-700 dark:text-gray-300' }}">
                    {{ number_format($candidate->results_count) }}
                </div>

                {{-- Bar + pct --}}
                <div class="flex items-center justify-end gap-2 pr-2">
                    <div class="flex-1 h-2 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-700"
                             style="width:{{ $pct }}%;{{ $barStyle }}"></div>
                    </div>
                    <span class="text-xs font-bold tabular-nums w-11 text-right {{ $isDeclaredWinner ? 'text-amber-600 dark:text-amber-400' : 'text-gray-500' }}">
                        {{ $pct }}%
                    </span>
                </div>

                {{-- Status badge --}}
                <div class="text-center">
                    @if($posTotal > 0)
                    @if($isDeclaredWinner)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-black text-white whitespace-nowrap"
                          style="background:linear-gradient(135deg,#f59e0b,#fbbf24)">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                        Winner
                    </span>
                    @elseif($isTied && $rank === 0)
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 whitespace-nowrap">
                        Tied
                    </span>
                    @elseif($rank === 1)
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sky-100 dark:bg-sky-900/30 text-sky-700 dark:text-sky-400 whitespace-nowrap">
                        1st Runner Up
                    </span>
                    @elseif($rank === 2)
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-violet-100 dark:bg-violet-900/30 text-violet-700 dark:text-violet-400 whitespace-nowrap">
                        2nd Runner Up
                    </span>
                    @else
                    @php
                        $n = $rank;
                        $suffix = match(true) {
                            $n % 100 >= 11 && $n % 100 <= 13 => 'th',
                            $n % 10 === 1 => 'st',
                            $n % 10 === 2 => 'nd',
                            $n % 10 === 3 => 'rd',
                            default       => 'th',
                        };
                    @endphp
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 whitespace-nowrap">
                        {{ $n }}{{ $suffix }} Runner Up
                    </span>
                    @endif
                    @endif
                </div>

            </div>
            @empty
            <div class="px-5 py-10 text-center text-sm text-gray-400 italic">No candidates for this position.</div>
            @endforelse
        </div>
        @endif

    </div>
    @endforeach

    {{-- ── Footer: Excel export ── --}}
    @can('manage_elections')
    @if($selectedVote && $positions->isNotEmpty())
    @php
        $declaredCount = $positions->whereNotNull('declared_at')->count();
        $allDeclared   = $declaredCount === $positions->count();
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-4 flex items-center justify-between gap-4 flex-wrap">
        <div>
            @if($selectedVote->published_at)
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="text-xs font-semibold text-violet-700 dark:text-violet-400">
                    Results locked · published {{ $selectedVote->published_at->format('d M Y') }}
                </span>
            </div>
            @elseif($allDeclared)
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">All {{ $positions->count() }} positions declared — full results ready</span>
            </div>
            @else
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
                <span class="text-xs font-semibold text-amber-700 dark:text-amber-400">
                    {{ $declaredCount }}/{{ $positions->count() }} positions declared · partial export
                </span>
            </div>
            @endif
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.elections.results-pdf', $selectedVote) }}"
               style="background:#1e3a5f;color:#fff;"
               onmouseover="this.style.background='#162c47'"
               onmouseout="this.style.background='#1e3a5f'"
               class="inline-flex items-center gap-2 text-xs font-bold px-4 py-2.5 rounded-xl transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Export PDF
            </a>
            <a href="{{ route('admin.elections.results.export', $selectedVote) }}"
               style="background:#15803d;color:#fff;"
               onmouseover="this.style.background='#166534'"
               onmouseout="this.style.background='#15803d'"
               class="inline-flex items-center gap-2 text-xs font-bold px-4 py-2.5 rounded-xl transition-colors shadow-sm">
                {{-- Excel-style spreadsheet icon --}}
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <polyline points="14 2 14 8 20 8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <line x1="8" y1="13" x2="16" y2="13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    <line x1="8" y1="17" x2="16" y2="17" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    <line x1="10" y1="9" x2="8" y2="9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                Export Excel
            </a>
        </div>
    </div>
    @endif
    @endcan

    @elseif($selectedVote)
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-dashed border-gray-200 dark:border-gray-700 py-14 text-center shadow-sm">
        <p class="text-sm text-gray-400">No positions defined for this election.</p>
        <a href="{{ route('admin.elections.positions.index', $selectedVote) }}" class="text-xs text-primary-600 hover:underline mt-1 inline-block">Add positions →</a>
    </div>
    @endif

    @endif

{{-- ── Declare confirmation modal ── --}}
<div x-show="confirmOpen" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     @keydown.escape.window="confirmOpen = false">
    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="confirmOpen = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm p-6"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95">

        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-900/30 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Declare Winner</h3>
                <p class="text-xs text-gray-400" x-text="confirmPosition"></p>
            </div>
        </div>

        <p class="text-sm text-gray-600 dark:text-gray-300 mb-6 leading-relaxed">
            This will officially declare the leading candidate as the winner for this position. This action can be reversed by re-declaring.
        </p>

        <div class="flex gap-3 justify-end">
            <button @click="confirmOpen = false" :disabled="declaring"
                    class="btn-secondary text-sm disabled:opacity-50">
                Cancel
            </button>
            <button @click="submitDeclare()" :disabled="declaring"
                    class="inline-flex items-center gap-2 text-sm font-bold px-4 py-2 rounded-xl text-white transition-colors disabled:opacity-70"
                    style="background:linear-gradient(135deg,#f59e0b,#fbbf24)">
                <svg x-show="declaring" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <svg x-show="!declaring" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
                <span x-text="declaring ? 'Declaring…' : 'Yes, Declare'"></span>
            </button>
        </div>
    </div>
</div>

</div>
@endsection
