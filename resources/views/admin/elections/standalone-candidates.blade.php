@extends('layouts.app')
@section('page_title', 'Candidates')

@push('styles')
<style>
/* ── Candidate card hover effects ── */
.cand-card {
    position: relative; overflow: hidden;
    transition: transform 0.3s cubic-bezier(0.34,1.3,0.64,1), box-shadow 0.3s cubic-bezier(0.4,0,0.2,1);
}
.cand-card::before {
    content:''; position:absolute; top:0; left:-80%; width:55%; height:100%;
    background:linear-gradient(90deg,transparent,rgba(255,255,255,0.07),transparent);
    transform:skewX(-15deg); pointer-events:none; z-index:0;
}
.cand-card:hover { transform:translateY(-4px); }
.cand-card:hover::before { animation:cand-shine 0.65s ease-out forwards; }
@keyframes cand-shine { to { left:140%; } }
.cand-card:hover { box-shadow:0 20px 40px -10px rgba(0,0,0,0.12),0 8px 16px -4px rgba(0,0,0,0.06); }
.winner-ring { animation:winner-pulse 2.5s ease-in-out infinite; }
@keyframes winner-pulse {
    0%,100% { box-shadow:0 0 0 0 rgba(245,158,11,0.4); }
    50%      { box-shadow:0 0 0 6px rgba(245,158,11,0); }
}
.vote-bar-fill { height:100%; border-radius:9999px; transition:width 0.8s cubic-bezier(0.4,0,0.2,1); }
</style>
@endpush

@push('scripts')
<script>
@php
$_studentsJson = $admittedStudents->map(fn($s) => [
    'id'     => $s->id,
    'name'   => $s->full_name,
    'index'  => $s->index_number ?? '',
    'cls'    => $s->class?->name ?? '',
    'search' => strtolower($s->full_name . ' ' . ($s->index_number ?? '')),
])->values();
@endphp
window._candidateStudents = @json($_studentsJson);

function studentPicker(excluded) {
    return {
        query:'', studentId:'', open:false, highlighted:-1, excluded:excluded,
        get suggestions() {
            if (!this.query) return [];
            const q = this.query.toLowerCase();
            return (window._candidateStudents||[])
                .filter(s => !this.excluded.includes(s.id) && s.search.includes(q))
                .slice(0,8);
        },
        onInput()  { this.studentId=''; this.highlighted=-1; this.open=this.query.length>0; },
        select(s)  {
            this.studentId=s.id;
            this.query=s.name+(s.index?' ('+s.index+')':'')+( s.cls?' — '+s.cls:'');
            this.open=false; this.highlighted=-1;
        },
        clear() {
            this.studentId=''; this.query=''; this.open=false; this.highlighted=-1;
            this.$nextTick(()=>this.$el.querySelector('input[type=text]')?.focus());
        },
        dropdownClose() { this.open=false; if(!this.studentId) this.query=''; },
        moveDown() {
            const max=this.suggestions.length-1;
            if(!this.open&&this.query){this.open=true;return;}
            this.highlighted=this.highlighted<max?this.highlighted+1:0;
        },
        moveUp() { const max=this.suggestions.length-1; this.highlighted=this.highlighted>0?this.highlighted-1:max; },
        confirmHighlighted() { if(this.highlighted>=0&&this.suggestions[this.highlighted]) this.select(this.suggestions[this.highlighted]); },
    };
}
</script>
@endpush

@section('breadcrumb')
    <a href="{{ route('admin.elections.index') }}" class="hover:text-primary-600">Elections</a>
    <span class="mx-2">/</span>
    <span>Candidates</span>
@endsection

@section('content')
@php
    $_posColors  = ['#10b981','#0ea5e9','#6366f1','#f59e0b','#ec4899','#94a3b8'];
    $_colorMap   = [];
    $_rankMap    = [];
    $_totals     = [];

    if ($selectedVote && $positions->isNotEmpty()) {
        foreach ($positions as $_i => $_p) {
            $_colorMap[$_p->id] = $_posColors[$_i % count($_posColors)];
        }
        foreach ($positions as $_p) {
            $_sorted = $_p->candidates->sortByDesc('results_count')->values();
            $_totals[$_p->id] = (int) $_sorted->sum('results_count');
            foreach ($_sorted as $_rank => $_c) {
                $_rankMap[$_c->id] = $_rank + 1;
            }
        }
    }

    $statusMeta = [];
    if ($selectedVote) {
        $statusMeta = match($selectedVote->statusLabel()) {
            'Open'              => ['strip'=>'#10b981','pill'=>'bg-emerald-500','text'=>'text-white','label'=>'Open','dot'=>true],
            'Results Published' => ['strip'=>'#8b5cf6','pill'=>'bg-violet-600','text'=>'text-white','label'=>'Published','dot'=>false],
            'Upcoming'          => ['strip'=>'#f59e0b','pill'=>'bg-amber-400','text'=>'text-white','label'=>'Upcoming','dot'=>false],
            'Closed'            => ['strip'=>'#ef4444','pill'=>'bg-red-500','text'=>'text-white','label'=>'Closed','dot'=>false],
            default             => ['strip'=>'#94a3b8','pill'=>'bg-gray-400','text'=>'text-white','label'=>$selectedVote->statusLabel(),'dot'=>false],
        };
    }

    $totalCands  = $positions->sum('candidates_count');
    $totalVotes  = array_sum($_totals ?? []);
@endphp

<div class="space-y-5">

{{-- ── Page header ── --}}
<div class="flex items-start justify-between gap-4 flex-wrap">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#10b981,#0ea5e9)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Candidates</h1>
            <p class="text-sm text-gray-400 mt-0.5">Nominate and manage candidates across all election positions</p>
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
@if($errors->has('delete') || $errors->has('error') || session('error'))
<div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-400 flex items-center gap-2">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    {{ $errors->first('delete') ?: ($errors->first('error') ?: session('error')) }}
</div>
@endif
@if($errors->has('student_id'))
<div class="rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 px-4 py-3 flex items-center gap-2 text-sm text-amber-800 dark:text-amber-300">
    <svg class="w-4 h-4 flex-shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
    </svg>
    {{ $errors->first('student_id') }}
</div>
@endif

{{-- ── Election selector card ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    @if($selectedVote && !empty($statusMeta))
    <div class="h-1" style="background:linear-gradient(to right,{{ $statusMeta['strip'] }},{{ $statusMeta['strip'] }}66)"></div>
    @else
    <div class="h-1" style="background:linear-gradient(to right,#10b981,#0ea5e9)"></div>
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
                <span class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1 rounded-full {{ $statusMeta['pill'] }} {{ $statusMeta['text'] }}">
                    @if($statusMeta['dot'])
                    <span class="w-1.5 h-1.5 rounded-full bg-white/80 animate-pulse"></span>
                    @endif
                    {{ $statusMeta['label'] }}
                </span>
                <span class="inline-flex items-center text-xs font-semibold px-2.5 py-1 rounded-full
                             bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-white/10">
                    {{ $selectedVote->audienceLabel() }}
                </span>
                @if($totalCands > 0)
                <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full
                             bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-500/20">
                    {{ $totalCands }} {{ Str::plural('Candidate', $totalCands) }}
                </span>
                @endif
                @if($totalVotes > 0)
                <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full
                             bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/20">
                    {{ number_format($totalVotes) }} Votes Cast
                </span>
                @endif
            </div>
            @endif
        </form>
    </div>
</div>

@if(!$selectedVote)
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 text-center py-20 shadow-sm">
    <div class="w-16 h-16 rounded-2xl mx-auto mb-4 flex items-center justify-center"
         style="background:linear-gradient(135deg,#10b98115,#0ea5e915)">
        <svg class="w-8 h-8" style="color:#10b981" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>
    </div>
    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-4">No elections available.</p>
    <a href="{{ route('admin.elections.create') }}"
       class="inline-flex items-center gap-2 text-sm font-bold px-5 py-2.5 rounded-xl text-white"
       style="background:linear-gradient(135deg,#10b981,#0ea5e9)">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
        </svg>
        Create Election
    </a>
</div>

@elseif($positions->isEmpty())
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 text-center py-16 shadow-sm">
    <div class="w-14 h-14 rounded-2xl mx-auto mb-4 flex items-center justify-center bg-amber-50 dark:bg-amber-500/10">
        <svg class="w-7 h-7 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
        </svg>
    </div>
    <p class="text-sm font-semibold text-gray-600 dark:text-gray-300 mb-1">No positions defined yet</p>
    <p class="text-xs text-gray-400 mb-5">Add positions before nominating candidates.</p>
    <a href="{{ route('admin.elections.positions') }}?election_id={{ $selectedVote->id }}"
       class="inline-flex items-center gap-2 text-sm font-bold px-5 py-2.5 rounded-xl text-white"
       style="background:linear-gradient(135deg,#6366f1,#8b5cf6)">
        Add Positions First
    </a>
</div>

@else

{{-- ── Position filter tabs ── --}}
<div class="flex flex-wrap gap-2 items-center">
    @php $allActive = $filterPositionId === 0; @endphp
    <a href="{{ route('admin.elections.candidates', ['election_id' => $selectedVote->id]) }}"
       class="inline-flex items-center gap-2 text-xs font-bold px-3.5 py-2 rounded-xl border transition-all duration-200"
       style="{{ $allActive
           ? 'background:#1e293b;color:#fff;border-color:transparent;box-shadow:0 3px 10px rgba(30,41,59,0.25)'
           : 'background:#f8fafc;color:#64748b;border-color:#e2e8f0' }}">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
        </svg>
        All
        <span class="text-[10px] font-black px-1.5 py-0.5 rounded-lg"
              style="{{ $allActive ? 'background:rgba(255,255,255,0.15);color:#fff' : 'background:#e2e8f0;color:#475569' }}">
            {{ $totalCands }}
        </span>
    </a>
    @foreach($positions as $pos)
    @php
        $posActive = $filterPositionId === $pos->id;
        $pc        = $_colorMap[$pos->id];
    @endphp
    <a href="{{ route('admin.elections.candidates', ['election_id' => $selectedVote->id, 'position_id' => $pos->id]) }}"
       class="inline-flex items-center gap-2 text-xs font-bold px-3.5 py-2 rounded-xl border transition-all duration-200"
       style="{{ $posActive
           ? 'background:'.$pc.';color:#fff;border-color:transparent;box-shadow:0 3px 12px '.$pc.'55'
           : 'background:'.$pc.'0f;color:'.$pc.';border-color:'.$pc.'30' }}">
        <span class="w-2 h-2 rounded-full flex-shrink-0"
              style="background:{{ $posActive ? 'rgba(255,255,255,0.7)' : $pc }}"></span>
        {{ $pos->name }}
        <span class="text-[10px] font-black px-1.5 py-0.5 rounded-lg"
              style="{{ $posActive
                  ? 'background:rgba(255,255,255,0.2);color:#fff'
                  : 'background:'.$pc.'22;color:'.$pc }}">
            {{ $pos->candidates_count }}
        </span>
    </a>
    @endforeach
</div>

{{-- ── Voting open warning ── --}}
@if($selectedVote->is_open)
<div class="flex items-start gap-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 px-4 py-3.5">
    <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
    </svg>
    <div>
        <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">Voting is currently open</p>
        <p class="text-xs text-amber-600 dark:text-amber-400 mt-0.5">Candidates cannot be added, edited, or removed while voting is in progress.</p>
    </div>
</div>

{{-- ── Add candidate form ── --}}
@elseif(!$selectedVote->published_at)
<div x-data="{ open: {{ $errors->has('student_id') ? 'true' : 'false' }}, positionId: '{{ old('position_form_id', $filterPositionId ?: ($positions->first()?->id ?? '')) }}' }"
     class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">

    <button @click="open = !open" type="button"
            class="w-full flex items-center justify-between px-5 py-4 hover:bg-gray-50 dark:hover:bg-white/[0.03] transition-colors">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                 style="background:linear-gradient(135deg,#10b98120,#0ea5e920)">
                <svg class="w-4.5 h-4.5" style="color:#10b981" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
            </div>
            <div class="text-left">
                <p class="text-sm font-bold text-gray-800 dark:text-white">Add Candidate</p>
                <p class="text-xs text-gray-400">Nominate a student for a position</p>
            </div>
        </div>
        <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"
             fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div x-show="open" x-collapse x-cloak>
        <div class="border-t border-gray-100 dark:border-white/5 px-5 py-5 space-y-5">

            {{-- Position selector --}}
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                    Position <span class="text-red-500 normal-case font-normal tracking-normal">*</span>
                </label>
                <div class="relative">
                    <select x-model="positionId" class="w-full sm:w-72 form-input pr-9 text-sm font-medium appearance-none">
                        <option value="">Select a position…</option>
                        @foreach($positions as $pos)
                        <option value="{{ $pos->id }}" {{ ($filterPositionId === $pos->id || (!$filterPositionId && $loop->first)) ? 'selected' : '' }}>
                            {{ $pos->name }}
                        </option>
                        @endforeach
                    </select>
                    <svg class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>

            {{-- Per-position forms --}}
            @foreach($positions as $pos)
            @php $posExcluded = $excludedByPosition[$pos->id] ?? []; @endphp
            <form method="POST"
                  action="{{ route('admin.elections.candidates.store', $pos) }}"
                  enctype="multipart/form-data"
                  x-show="positionId == '{{ $pos->id }}'"
                  x-cloak
                  class="space-y-4">
                @csrf
                <input type="hidden" name="position_form_id" value="{{ $pos->id }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Student autocomplete --}}
                    @php $available = $admittedStudents->count() - count($posExcluded); @endphp
                    <div x-data="studentPicker({{ json_encode($posExcluded) }})"
                         @click.outside="dropdownClose()"
                         class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                            Student <span class="text-red-500 normal-case font-normal tracking-normal">*</span>
                        </label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" x-model="query"
                                   @input="onInput()"
                                   @focus="if(query.length>0) open=true"
                                   @keydown.escape.prevent="dropdownClose()"
                                   @keydown.arrow-down.prevent="moveDown()"
                                   @keydown.arrow-up.prevent="moveUp()"
                                   @keydown.enter.prevent="confirmHighlighted()"
                                   placeholder="Type name or index number…"
                                   autocomplete="off"
                                   class="form-input w-full text-sm"
                                   :class="studentId ? 'border-emerald-400 dark:border-emerald-500 pr-9' : ''"
                                   style="padding-left:2.25rem">
                            <button x-show="studentId" x-cloak type="button" @click="clear()"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded-full text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                        <input type="hidden" name="student_id" :value="studentId">
                        <div x-show="open" x-cloak class="relative z-50">
                            <div class="absolute top-0 left-0 right-0 bg-white dark:bg-slate-800 border border-gray-200 dark:border-white/10 rounded-xl shadow-xl overflow-hidden">
                                <div x-show="suggestions.length===0" class="px-4 py-3 text-sm text-gray-400 text-center italic">No matching students</div>
                                <div class="max-h-52 overflow-y-auto">
                                    <template x-for="(s,i) in suggestions" :key="s.id">
                                        <button type="button" @click="select(s)"
                                                class="w-full text-left px-3 py-2.5 transition-colors flex items-center gap-2.5 border-b border-gray-50 dark:border-white/[0.04] last:border-0"
                                                :class="highlighted===i?'bg-primary-50 dark:bg-primary-500/10':'hover:bg-gray-50 dark:hover:bg-white/[0.04]'">
                                            <div class="w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center flex-shrink-0 text-xs font-bold text-primary-600 dark:text-primary-300"
                                                 x-text="s.name.charAt(0).toUpperCase()"></div>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="s.name"></p>
                                                <p class="text-xs text-gray-400 truncate">
                                                    <span x-show="s.index" x-text="s.index+(s.cls?' · ':'')"></span><span x-show="s.cls" x-text="s.cls"></span>
                                                </p>
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <p class="text-[11px]" :class="studentId ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400'">
                            <span x-show="!studentId">
                                {{ $available }} student{{ $available !== 1 ? 's' : '' }} available
                                @if(count($posExcluded) > 0)
                                · <span class="text-amber-500">{{ count($posExcluded) }} already nominated</span>
                                @endif
                            </span>
                            <span x-show="studentId" x-cloak class="flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                Student selected
                            </span>
                        </p>
                    </div>

                    {{-- Photo upload --}}
                    <div class="space-y-1.5" x-data="{ photoName: '' }">
                        <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                            Photo <span class="font-normal normal-case text-gray-400 tracking-normal">(optional)</span>
                        </label>
                        <label class="flex items-center gap-3 w-full px-4 py-3 rounded-xl border-2 border-dashed cursor-pointer transition-all"
                               :class="photoName ? 'border-emerald-400 bg-emerald-50 dark:bg-emerald-500/10' : 'border-gray-200 dark:border-white/10 hover:border-emerald-300 bg-gray-50 dark:bg-white/[0.02]'">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0"
                                 :class="photoName ? 'bg-emerald-100 dark:bg-emerald-500/20' : 'bg-gray-200 dark:bg-white/10'">
                                <svg class="w-5 h-5" :class="photoName ? 'text-emerald-500' : 'text-gray-400'"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <span class="text-sm truncate min-w-0"
                                  :class="photoName ? 'text-emerald-700 dark:text-emerald-300' : 'text-gray-400'">
                                <span x-show="!photoName">Click to choose photo…</span>
                                <span x-show="photoName" x-cloak x-text="photoName"></span>
                            </span>
                            <input type="file" name="photo" accept="image/*" class="hidden"
                                   @change="photoName = $event.target.files[0]?.name || ''">
                        </label>
                    </div>
                </div>

                {{-- Manifesto --}}
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                        Manifesto <span class="font-normal normal-case text-gray-400 tracking-normal">(optional)</span>
                    </label>
                    <textarea name="manifesto" rows="2" maxlength="1000"
                              class="form-input w-full text-sm resize-none"
                              placeholder="Candidate's campaign statement or platform…"></textarea>
                </div>

                <div class="flex gap-2 justify-end pt-1">
                    <button type="button" @click="open=false" class="btn-secondary text-sm">Cancel</button>
                    <button type="submit"
                            class="inline-flex items-center gap-2 text-sm font-bold px-5 py-2 rounded-xl text-white"
                            style="background:linear-gradient(135deg,#10b981,#059669)">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add Candidate
                    </button>
                </div>
            </form>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- ══════════════════════════════════════════════════════
     CANDIDATE CARDS
══════════════════════════════════════════════════════ --}}
@php
    $displayed = $positions->flatMap(function ($pos) use ($filterPositionId) {
        if ($filterPositionId && $filterPositionId !== $pos->id) return collect();
        return $pos->candidates->map(fn($c) => ['position' => $pos, 'candidate' => $c]);
    });
@endphp

@if($displayed->isNotEmpty())
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
    @foreach($displayed as $item)
    @php
        $candidate = $item['candidate'];
        $pos       = $item['position'];
        $pc        = $_colorMap[$pos->id] ?? '#94a3b8';
        $posTotal  = $_totals[$pos->id] ?? 0;
        $rank      = $_rankMap[$candidate->id] ?? 99;
        $votes     = $candidate->results_count ?? 0;
        $pct       = $posTotal > 0 ? round(($votes / $posTotal) * 100, 1) : 0;
        $isWinner  = $pos->declared_at && $pos->winner_candidate_id === $candidate->id;

        $rankStyle = match(true) {
            $rank === 1 && $votes > 0 => 'background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#fff',
            $rank === 2 && $votes > 0 => 'background:linear-gradient(135deg,#94a3b8,#cbd5e1);color:#fff',
            $rank === 3 && $votes > 0 => 'background:linear-gradient(135deg,#b45309,#d97706);color:#fff',
            $votes > 0               => 'background:' . $pc . ';color:#fff;opacity:0.8',
            default                  => 'background:#f1f5f9;color:#94a3b8',
        };
    @endphp
    <div x-data="{ editing: false }"
         class="cand-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden {{ $isWinner ? 'is-winner' : '' }}"
         style="border-top:3px solid {{ $pc }}">

        {{-- Position label strip --}}
        <div class="px-3 py-2 flex items-center justify-between"
             style="background:{{ $pc }}0d">
            <span class="text-[10px] font-bold uppercase tracking-wide truncate"
                  style="color:{{ $pc }}">{{ $pos->name }}</span>
            @if($votes > 0)
            <span class="text-[10px] font-black px-2 py-0.5 rounded-full text-white flex-shrink-0"
                  style="background:{{ $pc }}">{{ number_format($votes) }}v</span>
            @endif
        </div>

        {{-- Main content --}}
        <div class="p-4 text-center relative z-10" x-show="!editing">

            {{-- Rank badge --}}
            <div class="absolute top-3 left-3">
                <span class="text-[10px] font-black w-7 h-7 rounded-full flex items-center justify-center shadow-sm"
                      style="{{ $rankStyle }}">#{{ $rank }}</span>
            </div>

            {{-- Winner badge --}}
            @if($isWinner)
            <div class="absolute top-3 right-3">
                <span class="text-[10px] font-black px-2 py-0.5 rounded-full text-white"
                      style="background:linear-gradient(135deg,#f59e0b,#fbbf24)">
                    ★ Winner
                </span>
            </div>
            @endif

            {{-- Photo --}}
            @if($candidate->photo)
            <img src="{{ asset('storage/' . $candidate->photo) }}"
                 class="w-20 h-20 rounded-full mx-auto object-cover mb-3 shadow-md {{ $isWinner ? 'winner-ring' : '' }}"
                 style="{{ $isWinner ? '' : 'ring:2px solid '.$pc.'40' }}" alt="">
            @else
            <div class="w-20 h-20 rounded-full mx-auto flex items-center justify-center
                        text-3xl font-extrabold text-white mb-3 shadow-md {{ $isWinner ? 'winner-ring' : '' }}"
                 style="background:{{ $pc }}">
                {{ strtoupper(substr($candidate->student?->full_name ?? '?', 0, 1)) }}
            </div>
            @endif

            <p class="font-bold text-gray-900 dark:text-white text-sm leading-tight">
                {{ $candidate->student?->full_name ?? 'Unknown' }}
            </p>
            <p class="text-xs text-gray-400 mt-0.5">{{ $candidate->student?->class?->name }}</p>

            @if($candidate->manifesto)
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2 line-clamp-2 text-left px-1">
                {{ $candidate->manifesto }}
            </p>
            @endif

            {{-- Vote bar --}}
            @if($votes > 0)
            <div class="mt-3 px-1">
                <div class="flex justify-between text-[10px] font-semibold mb-1">
                    <span style="color:{{ $pc }}">{{ $pct }}%</span>
                    <span class="text-gray-400">of {{ number_format($posTotal) }} votes</span>
                </div>
                <div class="h-1.5 rounded-full overflow-hidden" style="background:{{ $pc }}20">
                    <div class="vote-bar-fill" style="width:{{ max($pct, 1) }}%;background:{{ $pc }}"></div>
                </div>
            </div>
            @endif
        </div>

        {{-- Edit form --}}
        <div x-show="editing" x-cloak x-collapse
             class="px-4 pb-4 pt-3 border-t border-gray-100 dark:border-white/5 space-y-2.5 relative z-10">
            <form method="POST" action="{{ route('admin.elections.candidates.update', $candidate) }}"
                  enctype="multipart/form-data" class="space-y-2.5">
                @csrf @method('PUT')
                <div>
                    <label class="block text-[10px] font-semibold text-gray-500 uppercase tracking-wide mb-1">Manifesto</label>
                    <textarea name="manifesto" rows="3" maxlength="1000"
                              class="form-input w-full text-xs resize-none">{{ $candidate->manifesto }}</textarea>
                </div>
                <div>
                    <label class="block text-[10px] font-semibold text-gray-500 uppercase tracking-wide mb-1">Replace Photo</label>
                    <input type="file" name="photo" accept="image/*" class="form-input w-full text-xs">
                </div>
                <div class="flex gap-2">
                    <button type="button" @click="editing=false" class="btn-secondary text-xs flex-1">Cancel</button>
                    <button type="submit" class="btn-primary text-xs flex-1">Save</button>
                </div>
            </form>
        </div>

        {{-- Action footer --}}
        @if(!$selectedVote->is_open && !$selectedVote->published_at)
        <div class="px-3 py-2.5 border-t border-gray-100 dark:border-white/5 flex items-center justify-between gap-1"
             style="background:{{ $pc }}05">

            @if($votes > 0 && $pos->declared_at)
            <a href="{{ route('admin.elections.candidates.voters', $candidate) }}"
               class="text-[10px] font-semibold flex items-center gap-1 hover:underline"
               style="color:{{ $pc }}">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                View voters
            </a>
            @else
            <span></span>
            @endif

            <div class="flex items-center gap-1">
                <button @click="editing = !editing"
                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg transition-colors"
                        :class="editing
                            ? 'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10'
                            : 'text-gray-400 hover:bg-gray-100 dark:hover:bg-white/10'"
                        title="Edit">
                    <svg x-show="!editing" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <svg x-show="editing" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>

                @if($votes === 0)
                <form method="POST" action="{{ route('admin.elections.candidates.destroy', $candidate) }}">
                    @csrf @method('DELETE')
                    <button type="button"
                            data-name="{{ $candidate->student?->full_name }}"
                            onclick="swalSubmit(this,'Remove Candidate','Remove '+this.dataset.name+' from this election?','Yes, Remove')"
                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                                   text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors"
                            title="Remove">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </form>
                @else
                <span class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                             text-gray-300 dark:text-gray-600 cursor-not-allowed"
                      title="Has votes — cannot remove">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
                @endif
            </div>
        </div>
        @elseif($votes > 0 && $pos->declared_at)
        <div class="px-3 py-2.5 border-t border-gray-100 dark:border-white/5" style="background:{{ $pc }}05">
            <a href="{{ route('admin.elections.candidates.voters', $candidate) }}"
               class="text-[10px] font-semibold flex items-center gap-1 hover:underline"
               style="color:{{ $pc }}">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                View {{ number_format($votes) }} {{ Str::plural('voter', $votes) }}
            </a>
        </div>
        @endif

    </div>
    @endforeach
</div>

@else
{{-- ── Empty state ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm py-20 text-center">
    <div class="w-20 h-20 rounded-3xl mx-auto mb-5 flex items-center justify-center"
         style="background:linear-gradient(135deg,#10b98115,#0ea5e915)">
        <svg class="w-9 h-9" style="color:#10b981" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>
    </div>
    <h3 class="text-base font-bold text-gray-700 dark:text-gray-300 mb-1">No candidates yet</h3>
    <p class="text-sm text-gray-400">
        @if($filterPositionId)
            No candidates have been nominated for this position.
        @else
            No candidates have been nominated for <strong class="text-gray-600 dark:text-gray-300">{{ $selectedVote->name }}</strong>.
        @endif
    </p>
    @if(!$selectedVote->is_open && !$selectedVote->published_at)
    <p class="text-xs text-gray-400 mt-1">Use the "Add Candidate" form above to get started.</p>
    @endif
</div>
@endif

@endif {{-- end positions guard --}}
</div>
@endsection
