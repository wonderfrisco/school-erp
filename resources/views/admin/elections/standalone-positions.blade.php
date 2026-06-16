@extends('layouts.app')
@section('page_title', 'Positions')

@section('breadcrumb')
    <a href="{{ route('admin.elections.index') }}" class="hover:text-primary-600">Elections</a>
    <span class="mx-2">/</span>
    <span>Positions</span>
@endsection

@push('styles')
<style>
.pos-card { transition: box-shadow .2s, transform .2s; }
.pos-card:hover { box-shadow: 0 8px 32px rgba(0,0,0,.10); transform: translateY(-1px); }
.dark .pos-card:hover { box-shadow: 0 8px 32px rgba(0,0,0,.35); }
.bar-fill { transition: width .7s cubic-bezier(.4,0,.2,1); }
.shimmer-btn { position:relative; overflow:hidden; }
.shimmer-btn::before {
    content:''; position:absolute; top:0; left:-80%; width:50%; height:100%;
    background:linear-gradient(to right,transparent,rgba(255,255,255,.18),transparent);
    transform:skewX(-15deg);
    animation: shimmer 2.4s infinite;
}
@keyframes shimmer { to { left:140%; } }
</style>
@endpush

@section('content')
@php
    use App\Models\Vote;
    $_posColors = ['#10b981','#0ea5e9','#6366f1','#f59e0b','#ec4899','#94a3b8'];

    $statusMeta = [];
    if ($selectedVote) {
        $statusMeta = match($selectedVote->statusLabel()) {
            'Open'              => ['strip'=>'#10b981','pill'=>'bg-emerald-500','text'=>'text-white','label'=>'Open','dot'=>true,  'hex'=>'#10b981'],
            'Results Published' => ['strip'=>'#8b5cf6','pill'=>'bg-violet-600','text'=>'text-white','label'=>'Published','dot'=>false,'hex'=>'#8b5cf6'],
            'Upcoming'          => ['strip'=>'#f59e0b','pill'=>'bg-amber-400','text'=>'text-white','label'=>'Upcoming','dot'=>false,'hex'=>'#f59e0b'],
            'Closed'            => ['strip'=>'#ef4444','pill'=>'bg-red-500','text'=>'text-white','label'=>'Closed','dot'=>false,  'hex'=>'#ef4444'],
            default             => ['strip'=>'#94a3b8','pill'=>'bg-gray-400','text'=>'text-white','label'=>$selectedVote->statusLabel(),'dot'=>false,'hex'=>'#94a3b8'],
        };
    }

    $totalPositions = $positions->count();
    $totalDeclared  = $positions->filter(fn($p) => $p->declared_at)->count();
    $totalVotesAll  = $positions->sum('results_count');
    $totalCands     = $positions->sum('candidates_count');
@endphp

<div class="space-y-5">

{{-- ── Page header ── --}}
<div class="flex items-start justify-between gap-4 flex-wrap">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#6366f1,#8b5cf6)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Positions</h1>
            <p class="text-sm text-gray-400 mt-0.5">Manage roles and declare winners for each election</p>
        </div>
    </div>
    <a href="{{ route('admin.elections.index') }}"
       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl
              bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300
              hover:bg-gray-200 dark:hover:bg-white/15 transition-colors border border-gray-200 dark:border-white/10">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
        All Elections
    </a>
</div>

{{-- ── Flash messages ── --}}
@if(session('success'))
<div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400 flex items-center gap-2">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    {{ session('success') }}
</div>
@endif
@if($errors->has('delete') || $errors->any())
<div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-400 flex items-center gap-2">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    {{ $errors->first() }}
</div>
@endif

{{-- ── Election selector card ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    @if($selectedVote && !empty($statusMeta))
    <div class="h-1" style="background:linear-gradient(to right,{{ $statusMeta['strip'] }},{{ $statusMeta['strip'] }}66)"></div>
    @else
    <div class="h-1 bg-gradient-to-r from-indigo-500 to-violet-500"></div>
    @endif

    <div class="p-5">
        <form method="GET" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-56 space-y-1">
                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Election</label>
                <select name="election_id" class="form-input w-full" onchange="this.form.submit()">
                    @forelse($elections as $e)
                    <option value="{{ $e->id }}" {{ $selectedVote?->id == $e->id ? 'selected' : '' }}>
                        {{ $e->name }} ({{ $e->statusLabel() }})
                    </option>
                    @empty
                    <option value="">No elections yet</option>
                    @endforelse
                </select>
            </div>

            @if($selectedVote && !empty($statusMeta))
            <div class="flex flex-wrap items-center gap-2 pb-1">
                {{-- Status pill --}}
                <span class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1 rounded-full {{ $statusMeta['pill'] }} {{ $statusMeta['text'] }}">
                    @if($statusMeta['dot'])
                    <span class="w-1.5 h-1.5 rounded-full bg-white/80 animate-pulse"></span>
                    @endif
                    {{ $statusMeta['label'] }}
                </span>

                {{-- Audience --}}
                <span class="inline-flex items-center text-xs font-semibold px-2.5 py-1 rounded-full
                             bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-white/10">
                    {{ $selectedVote->audienceLabel() }}
                </span>

                @if($totalPositions > 0)
                {{-- Stats chips --}}
                <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full
                             bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-500/20">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    {{ $totalPositions }} {{ Str::plural('Position', $totalPositions) }}
                </span>
                <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full
                             bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-500/20">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    {{ $totalCands }} {{ Str::plural('Candidate', $totalCands) }}
                </span>
                @if($totalVotesAll > 0)
                <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full
                             bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/20">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    {{ number_format($totalVotesAll) }} Votes
                </span>
                @endif
                @if($totalDeclared > 0)
                <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full"
                      style="background:{{ $statusMeta['strip'] }}15;color:{{ $statusMeta['strip'] }};border:1px solid {{ $statusMeta['strip'] }}30">
                    {{ $totalDeclared }}/{{ $totalPositions }} Declared
                </span>
                @endif
                @endif
            </div>
            @endif
        </form>
    </div>
</div>

@if(!$selectedVote)
{{-- ── No election selected ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 text-center py-20 shadow-sm">
    <div class="w-16 h-16 rounded-2xl bg-gray-100 dark:bg-white/5 mx-auto mb-4 flex items-center justify-center">
        <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
        </svg>
    </div>
    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-1">No elections available</p>
    <p class="text-xs text-gray-400 mb-5">Create an election first before managing positions.</p>
    <a href="{{ route('admin.elections.create') }}"
       class="inline-flex items-center gap-2 text-sm font-bold px-5 py-2.5 rounded-xl text-white transition-colors shimmer-btn"
       style="background:linear-gradient(135deg,#6366f1,#8b5cf6)">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
        </svg>
        Create Election
    </a>
</div>

@else

{{-- ── Stats strip ── --}}
@if($totalPositions > 0)
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
    @php
        $statCards = [
            ['val' => $totalPositions,           'label' => Str::plural('Position', $totalPositions),           'color' => '#6366f1', 'icon' => 'M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
            ['val' => $totalCands,                'label' => Str::plural('Candidate', $totalCands),               'color' => '#0ea5e9', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
            ['val' => number_format($totalVotesAll),'label' => Str::plural('Vote', $totalVotesAll),               'color' => '#10b981', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['val' => $totalDeclared . '/' . $totalPositions, 'label' => 'Declared',                              'color' => $totalDeclared === $totalPositions ? '#10b981' : '#f59e0b', 'icon' => 'M5 13l4 4L19 7'],
        ];
    @endphp
    @foreach($statCards as $sc)
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-4 flex items-center gap-3"
         style="border-top:3px solid {{ $sc['color'] }}">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
             style="background:{{ $sc['color'] }}18">
            <svg class="w-4 h-4" style="color:{{ $sc['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $sc['icon'] }}"/>
            </svg>
        </div>
        <div>
            <p class="text-xl font-extrabold text-gray-900 dark:text-white leading-none">{{ $sc['val'] }}</p>
            <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide mt-0.5">{{ $sc['label'] }}</p>
        </div>
    </div>
    @endforeach
</div>
@endif

{{-- ── Add Position form ── --}}
@can('manage_elections')
@if(!$selectedVote->is_open && !$selectedVote->published_at)
<div x-data="{ open: false }"
     class="rounded-2xl border-2 border-dashed overflow-hidden transition-colors"
     :class="open ? 'border-indigo-300 dark:border-indigo-700' : 'border-gray-200 dark:border-white/10'">
    <button @click="open = !open" type="button"
            class="w-full flex items-center gap-3 px-6 py-3.5 text-sm font-semibold transition-colors"
            :class="open
                ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50/60 dark:bg-indigo-500/5'
                : 'text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-gray-50 dark:hover:bg-white/[0.02]'">
        <span class="w-6 h-6 rounded-md flex items-center justify-center flex-shrink-0 transition-all duration-200"
              :class="open ? 'rotate-45' : ''"
              :style="open ? 'background:#6366f1' : 'background:#6366f115'">
            <svg class="w-3.5 h-3.5 transition-colors" :style="open ? 'color:#fff' : 'color:#6366f1'"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
        </span>
        <span x-text="open ? 'Cancel' : 'Add New Position'"></span>
    </button>
    <div x-show="open" x-collapse x-cloak>
        <div class="px-6 pb-5 pt-4 border-t border-gray-100 dark:border-white/5">
            <form method="POST" action="{{ route('admin.elections.positions.store', $selectedVote) }}"
                  class="flex flex-col sm:flex-row gap-3 items-end">
                @csrf
                <div class="flex-1 space-y-1">
                    <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                        Position Title <span class="text-red-500 normal-case font-normal tracking-normal">*</span>
                    </label>
                    <input type="text" name="name" required placeholder="e.g. President, Secretary General"
                           class="form-input w-full" maxlength="255">
                </div>
                <div class="flex-1 space-y-1">
                    <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                        Description <span class="font-normal normal-case text-gray-400 tracking-normal">(optional)</span>
                    </label>
                    <input type="text" name="description" placeholder="Brief role description"
                           class="form-input w-full" maxlength="500">
                </div>
                <button type="submit"
                        class="inline-flex items-center gap-2 text-sm font-bold px-5 py-2.5 rounded-xl text-white flex-shrink-0 shimmer-btn"
                        style="background:linear-gradient(135deg,#6366f1,#8b5cf6)">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add Position
                </button>
            </form>
        </div>
    </div>
</div>
@endif
@endcan

{{-- ══════════════════════════════════════════════════════
     POSITION CARDS
══════════════════════════════════════════════════════ --}}
@forelse($positions as $i => $position)
@php
    $pc        = $_posColors[$i % count($_posColors)];
    $sorted    = $position->candidates->sortByDesc('results_count')->values();
    $posTotal  = $position->results_count;
    $top       = $sorted->first();
    $second    = $sorted->get(1);
    $isTied    = $sorted->count() > 1
                 && $top?->results_count > 0
                 && $top?->results_count === $second?->results_count;
    $isDeclared = (bool) $position->declared_at;
    $hasVotes   = $posTotal > 0;
    $hasRerun   = Vote::where('rerun_of_position_id', $position->id)->exists();

    $canDeclare = $hasVotes && !$isDeclared && !$selectedVote->is_open && !$selectedVote->published_at && !$isTied;
    $canRerun   = $isTied && !$selectedVote->published_at && !$hasRerun;
    $canDelete  = $posTotal === 0 && !$selectedVote->is_open && !$selectedVote->published_at;
@endphp

<div x-data="{ editing: false }"
     class="pos-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden"
     style="border-left:4px solid {{ $pc }}">

    {{-- Gradient accent strip --}}
    <div class="h-1" style="background:linear-gradient(to right,{{ $pc }},{{ $pc }}55)"></div>

    {{-- ── Card header ── --}}
    <div class="px-6 pt-5 pb-4">
        <div class="flex items-start gap-4">

            {{-- Number bubble --}}
            <div class="w-11 h-11 rounded-xl flex items-center justify-center text-white text-lg font-extrabold flex-shrink-0 shadow-sm"
                 style="background:{{ $pc }}">
                {{ $i + 1 }}
            </div>

            {{-- Title + badges (view mode) --}}
            <div class="flex-1 min-w-0" x-show="!editing">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white leading-tight">
                        {{ $position->name }}
                    </h3>

                    @if($isDeclared)
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full
                                 bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400 uppercase tracking-wide">
                        <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Declared
                    </span>
                    @elseif($isTied)
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full
                                 bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400 uppercase tracking-wide">
                        ⚡ Tied
                    </span>
                    @elseif($hasVotes && !$selectedVote->is_open && !$isDeclared)
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full
                                 bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-400 uppercase tracking-wide">
                        ◉ Pending Declaration
                    </span>
                    @elseif(!$hasVotes && $selectedVote->is_open)
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full
                                 bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400 uppercase tracking-wide">
                        ○ Voting Open
                    </span>
                    @elseif(!$hasVotes)
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full
                                 bg-gray-100 text-gray-400 dark:bg-white/5 dark:text-gray-500 uppercase tracking-wide">
                        No Votes Yet
                    </span>
                    @endif

                    @if($hasRerun)
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full
                                 bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-400 uppercase tracking-wide">
                        ↩ Re-run
                    </span>
                    @endif
                </div>
                @if($position->description)
                <p class="text-sm text-gray-400 dark:text-gray-500 leading-snug">{{ $position->description }}</p>
                @endif
            </div>

            {{-- Inline edit form --}}
            <div class="flex-1 min-w-0" x-show="editing" x-cloak>
                <form method="POST" action="{{ route('admin.elections.positions.update', $position) }}"
                      class="flex flex-col sm:flex-row gap-2">
                    @csrf @method('PUT')
                    <input type="text" name="name" value="{{ $position->name }}"
                           class="form-input text-sm flex-1" required maxlength="255" placeholder="Position title">
                    <input type="text" name="description" value="{{ $position->description }}"
                           class="form-input text-sm flex-1" maxlength="500" placeholder="Description (optional)">
                    <div class="flex gap-2 flex-shrink-0">
                        <button type="submit" class="btn-primary text-xs">Save</button>
                        <button type="button" @click="editing = false" class="btn-secondary text-xs">Cancel</button>
                    </div>
                </form>
            </div>

            {{-- Stats (top-right) --}}
            <div class="flex items-center gap-5 flex-shrink-0 text-right" x-show="!editing">
                <div>
                    <p class="text-2xl font-extrabold text-gray-800 dark:text-white leading-none">
                        {{ $position->candidates_count }}
                    </p>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide mt-0.5">
                        {{ Str::plural('Cand.', $position->candidates_count) }}
                    </p>
                </div>
                @if($hasVotes)
                <div>
                    <p class="text-2xl font-extrabold leading-none" style="color:{{ $pc }}">
                        {{ number_format($posTotal) }}
                    </p>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide mt-0.5">
                        {{ Str::plural('Vote', $posTotal) }}
                    </p>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── Winner highlight ── --}}
    @if($hasVotes && $top && !$isTied)
    @php $winPct = $posTotal > 0 ? round(($top->results_count / $posTotal) * 100, 1) : 0; @endphp
    <div class="mx-6 mb-4 rounded-xl border overflow-hidden"
         style="border-color:{{ $pc }}30;background:linear-gradient(to right,{{ $pc }}08,{{ $pc }}04)">
        <div class="p-4 flex items-center gap-4">
            {{-- Photo --}}
            @if($top->photo)
            <img src="{{ asset('storage/' . $top->photo) }}"
                 class="w-14 h-14 rounded-full object-cover flex-shrink-0"
                 style="ring:2px solid {{ $pc }}" alt="">
            @else
            <div class="w-14 h-14 rounded-full flex-shrink-0 flex items-center justify-center
                        text-2xl font-extrabold text-white shadow"
                 style="background:{{ $pc }}">
                {{ strtoupper(substr($top->student?->full_name ?? '?', 0, 1)) }}
            </div>
            @endif

            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-0.5">
                    <span class="text-base">🏆</span>
                    <p class="text-sm font-bold text-gray-800 dark:text-white truncate">
                        {{ $top->student?->full_name ?? 'Unknown' }}
                    </p>
                    @if($isDeclared)
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded text-white"
                          style="background:{{ $pc }}">Winner</span>
                    @else
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded"
                          style="background:{{ $pc }}18;color:{{ $pc }}">Leading</span>
                    @endif
                </div>
                <p class="text-xs text-gray-400 mb-2">{{ $top->student?->class?->name }}</p>
                <div class="w-full rounded-full h-1.5" style="background:{{ $pc }}25">
                    <div class="h-1.5 rounded-full bar-fill" style="width:{{ $winPct }}%;background:{{ $pc }}"></div>
                </div>
            </div>

            <div class="text-right flex-shrink-0">
                <p class="text-2xl font-extrabold" style="color:{{ $pc }}">{{ $winPct }}%</p>
                <p class="text-xs text-gray-400">{{ number_format($top->results_count) }} {{ Str::plural('vote', $top->results_count) }}</p>
            </div>
        </div>

        @if($isDeclared)
        <a href="{{ route('admin.elections.candidates.voters', $top) }}"
           class="flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold
                  border-t transition-colors"
           style="border-color:{{ $pc }}25;background:{{ $pc }}0a;color:{{ $pc }}"
           onmouseover="this.style.background='{{ $pc }}18'"
           onmouseout="this.style.background='{{ $pc }}0a'">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            View {{ number_format($top->results_count) }} {{ Str::plural('Voter', $top->results_count) }} who voted for this candidate
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
        @endif
    </div>
    @endif

    {{-- ── Vote bars (runners-up) ── --}}
    @if($hasVotes)
    <div class="px-6 pb-4 space-y-2">
        @php
            $barCandidates = $isTied ? $sorted->take(5) : $sorted->skip(1)->take(4);
            $barColors     = ['#0ea5e9','#8b5cf6','#f43f5e','#f59e0b','#14b8a6'];
        @endphp
        @foreach($barCandidates as $bIdx => $cand)
        @php
            $realRank = $isTied ? ($bIdx + 1) : ($bIdx + 2);
            $bPct     = $posTotal > 0 ? round(($cand->results_count / $posTotal) * 100, 1) : 0;
            $bc       = $isTied && $bIdx < 2 ? '#f59e0b' : ($barColors[$bIdx % count($barColors)]);
        @endphp
        <div class="flex items-center gap-3 group">
            <span class="text-[10px] font-bold text-gray-400 w-4 text-center flex-shrink-0">#{{ $realRank }}</span>

            @if($cand->photo)
            <img src="{{ asset('storage/' . $cand->photo) }}"
                 class="w-6 h-6 rounded-full object-cover flex-shrink-0" alt="">
            @else
            <div class="w-6 h-6 rounded-full flex-shrink-0 flex items-center justify-center text-[9px] font-bold text-white"
                 style="background:{{ $bc }}">
                {{ strtoupper(substr($cand->student?->full_name ?? '?', 0, 1)) }}
            </div>
            @endif

            @if($isDeclared)
            <a href="{{ route('admin.elections.candidates.voters', $cand) }}"
               class="text-xs font-medium text-gray-600 dark:text-gray-300 w-32 truncate flex-shrink-0 hover:underline"
               style="color:{{ $bc }}">
                {{ $cand->student?->full_name ?? 'Unknown' }}
            </a>
            @else
            <span class="text-xs font-medium text-gray-600 dark:text-gray-300 w-32 truncate flex-shrink-0">
                {{ $cand->student?->full_name ?? 'Unknown' }}
            </span>
            @endif

            <div class="flex-1 bg-gray-100 dark:bg-white/5 rounded-full h-2 overflow-hidden">
                <div class="h-2 rounded-full bar-fill" style="width:{{ max($bPct, 0.5) }}%;background:{{ $bc }}"></div>
            </div>

            <span class="text-xs text-gray-500 dark:text-gray-400 w-24 text-right flex-shrink-0">
                {{ number_format($cand->results_count) }}
                <span class="text-gray-400">({{ $bPct }}%)</span>
            </span>
        </div>
        @endforeach

        @php $shown = $isTied ? 5 : 5; @endphp
        @if($sorted->count() > $shown)
        <p class="text-[11px] text-gray-400 pl-6 italic">
            + {{ $sorted->count() - $shown }} more candidates not shown
        </p>
        @endif
    </div>

    @elseif($position->candidates->isEmpty())
    {{-- No candidates --}}
    <div class="mx-6 mb-5 rounded-xl border-2 border-dashed border-gray-200 dark:border-white/10 py-6 text-center">
        <p class="text-xs text-gray-400 mb-2">No candidates yet for this position.</p>
        <a href="{{ route('admin.elections.candidates.index', [$selectedVote, 'position_id' => $position->id]) }}"
           class="inline-flex items-center gap-1 text-xs font-semibold hover:underline"
           style="color:{{ $pc }}">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Add Candidates
        </a>
    </div>

    @else
    {{-- Has candidates, no votes — chips --}}
    <div class="px-6 pb-5">
        <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide mb-2">
            {{ $position->candidates_count }} {{ Str::plural('Candidate', $position->candidates_count) }}
        </p>
        <div class="flex flex-wrap gap-2">
            @foreach($position->candidates->take(8) as $cand)
            <span class="inline-flex items-center gap-1.5 text-xs px-3 py-1.5 rounded-full
                         bg-gray-50 dark:bg-white/5 text-gray-600 dark:text-gray-400
                         border border-gray-200 dark:border-white/10">
                @if($cand->photo)
                <img src="{{ asset('storage/' . $cand->photo) }}" class="w-4 h-4 rounded-full object-cover">
                @else
                <span class="w-4 h-4 rounded-full flex items-center justify-center text-[8px] font-bold text-white flex-shrink-0"
                      style="background:{{ $pc }}">
                    {{ strtoupper(substr($cand->student?->full_name ?? '?', 0, 1)) }}
                </span>
                @endif
                {{ $cand->student?->full_name ?? 'Unknown' }}
            </span>
            @endforeach
            @if($position->candidates_count > 8)
            <span class="inline-flex items-center text-xs px-3 py-1.5 rounded-full
                         bg-gray-100 dark:bg-white/10 text-gray-400 dark:text-gray-500 border border-gray-200 dark:border-white/10">
                +{{ $position->candidates_count - 8 }} more
            </span>
            @endif
        </div>
    </div>
    @endif

    {{-- ── Footer action bar ── --}}
    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-3
                border-t border-gray-100 dark:border-white/[0.06]
                bg-gray-50/60 dark:bg-white/[0.01]">

        {{-- Left: nav links --}}
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.elections.candidates.index', [$selectedVote, 'position_id' => $position->id]) }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 dark:text-gray-400
                      transition-colors hover:underline"
               style="--c:{{ $pc }}"
               onmouseover="this.style.color='{{ $pc }}'"
               onmouseout="this.style.color=''">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                Manage Candidates
            </a>

            @if($hasVotes)
            <a href="{{ route('admin.elections.positions.results-pdf', $position) }}" target="_blank"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-400 hover:text-red-600 dark:hover:text-red-400 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                Export PDF
            </a>
            @endif
        </div>

        {{-- Right: action buttons --}}
        @can('manage_elections')
        <div class="flex items-center gap-2">

            {{-- Declare Winner --}}
            @if($canDeclare)
            <form method="POST" action="{{ route('admin.elections.positions.declare', $position) }}">
                @csrf
                <button type="button"
                        data-name="{{ $position->name }}"
                        onclick="swalSubmit(this,'Declare Winner','Declare the winner for &quot;'+this.dataset.name+'&quot;? This cannot be undone after results are published.','Yes, Declare')"
                        class="inline-flex items-center gap-1.5 text-xs font-bold px-3.5 py-2 rounded-lg text-white transition-colors shadow-sm"
                        style="background:#10b981"
                        onmouseover="this.style.background='#059669'"
                        onmouseout="this.style.background='#10b981'">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    Declare Winner
                </button>
            </form>
            @elseif($isDeclared)
            <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
                Declared {{ $position->declared_at->format('d M Y') }}
            </span>
            @endif

            {{-- Re-run --}}
            @if($canRerun)
            <form method="POST" action="{{ route('admin.elections.positions.rerun', $position) }}">
                @csrf
                <button type="button"
                        data-name="{{ $position->name }}"
                        onclick="swalSubmit(this,'Schedule Re-run','Create a re-run election for &quot;'+this.dataset.name+'&quot;? Only tied candidates will be included.','Yes, Create Re-run')"
                        class="inline-flex items-center gap-1.5 text-xs font-bold px-3.5 py-2 rounded-lg text-white transition-colors shadow-sm"
                        style="background:#f59e0b"
                        onmouseover="this.style.background='#d97706'"
                        onmouseout="this.style.background='#f59e0b'">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Schedule Re-run
                </button>
            </form>
            @endif

            @if(!$selectedVote->is_open && !$selectedVote->published_at)
            <div class="w-px h-5 bg-gray-200 dark:bg-white/10"></div>

            {{-- Edit --}}
            <button @click="editing = !editing"
                    class="w-8 h-8 rounded-lg flex items-center justify-center transition-colors"
                    :class="editing
                        ? 'bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400'
                        : 'text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                    title="Edit position">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </button>

            {{-- Delete --}}
            @if($canDelete)
            <form method="POST" action="{{ route('admin.elections.positions.destroy', $position) }}">
                @csrf @method('DELETE')
                <button type="button"
                        data-name="{{ $position->name }}"
                        onclick="swalSubmit(this,'Remove Position','Remove &quot;'+this.dataset.name+'&quot; and all its candidates? This cannot be undone.','Yes, Remove')"
                        class="w-8 h-8 rounded-lg flex items-center justify-center
                               text-gray-400 hover:text-red-600 dark:hover:text-red-400
                               hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors"
                        title="Delete position">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            </form>
            @else
            <span class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                         text-gray-300 dark:text-gray-700 cursor-not-allowed"
                  title="{{ $posTotal > 0 ? 'Cannot delete — position has votes' : 'Cannot delete while election is active' }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </span>
            @endif
            @endif

        </div>
        @endcan
    </div>

</div>
@empty

{{-- ── Empty state ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm py-20 text-center">
    <div class="w-20 h-20 rounded-3xl mx-auto mb-5 flex items-center justify-center"
         style="background:linear-gradient(135deg,#6366f115,#8b5cf615)">
        <svg class="w-9 h-9" style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
        </svg>
    </div>
    <h3 class="text-base font-bold text-gray-700 dark:text-gray-300 mb-1">No positions yet</h3>
    <p class="text-sm text-gray-400 mb-1">Add your first position for <strong class="text-gray-600 dark:text-gray-300">{{ $selectedVote->name }}</strong>.</p>
    <p class="text-xs text-gray-400">e.g. President, Secretary General, Treasurer.</p>
</div>

@endforelse

@endif {{-- end selectedVote guard --}}

</div>
@endsection
