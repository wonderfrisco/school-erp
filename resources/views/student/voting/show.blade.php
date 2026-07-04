@extends('student.layout')
@section('page_title', 'Cast Your Vote')

@push('styles')
<style>
.v-card {
    transition: transform .22s cubic-bezier(.4,0,.2,1),
                box-shadow .22s cubic-bezier(.4,0,.2,1),
                opacity .2s ease;
    will-change: transform;
}
.v-grid:not(.voted) .v-card:hover {
    transform: translateY(-5px) scale(1.03);
    box-shadow: 0 18px 40px rgba(0,0,0,.16);
    cursor: pointer;
}
.v-card.v-selected {
    box-shadow: inset 0 0 0 3px #22c55e, 0 4px 18px rgba(0,0,0,.18);
}
.v-card.v-dimmed {
    opacity: .35;
    transform: scale(.96);
    pointer-events: none;
}
@keyframes btn-shake {
    0%,100%{transform:translateX(0)}
    20%{transform:translateX(-10px)}
    40%{transform:translateX(10px)}
    60%{transform:translateX(-6px)}
    80%{transform:translateX(6px)}
}
@keyframes btn-glow {
    0%,100%{box-shadow:0 4px 24px rgba(16,185,129,.3),0 2px 8px rgba(0,0,0,.1)}
    50%{box-shadow:0 8px 40px rgba(16,185,129,.6),0 2px 8px rgba(0,0,0,.1)}
}
.btn-vote-shake{animation:btn-shake .45s cubic-bezier(.36,.07,.19,.97) both}
.btn-vote-ready{animation:btn-glow 2.4s ease-in-out infinite}
</style>
@endpush

@section('content')
@php $pendingPositions = $positions->filter(fn($p) => !$myVotes->contains($p->id) && $p->candidates->isNotEmpty()); @endphp
<div class="space-y-6" x-data="{
    votes: {},
    submitting: false,
    shaking: false,
    get filled()    { return Object.keys(this.votes).length; },
    get remaining() { return Math.max(0, {{ $pendingPositions->count() }} - this.filled); },
    get allFilled() { return this.filled >= {{ $pendingPositions->count() }}; },
    triggerShake()  {
        if (this.shaking) return;
        this.shaking = true;
        setTimeout(() => { this.shaking = false; }, 460);
    }
}">

    {{-- Sticky progress bar --}}
    @if($pendingPositions->count() > 0)
    <div class="sticky top-0 -mx-4 md:-mx-6 px-4 md:px-6 py-2 bg-white/95 backdrop-blur-sm border-b border-gray-100 dark:border-slate-700/60 z-10">
        <div class="flex items-center gap-3">
            <div class="flex-1 h-1.5 bg-gray-100 dark:bg-slate-700/50 rounded-full overflow-hidden">
                <div class="h-full rounded-full transition-all duration-500 ease-out"
                     :class="allFilled ? 'bg-emerald-500' : 'bg-emerald-400'"
                     :style="'width:' + Math.round(filled / {{ $pendingPositions->count() }} * 100) + '%'">
                </div>
            </div>
            <span class="text-xs font-semibold flex-shrink-0 tabular-nums"
                  :class="allFilled ? 'text-emerald-600' : 'text-gray-400 dark:text-slate-500'"
                  x-text="allFilled ? 'All selected ✓' : filled + ' / {{ $pendingPositions->count() }} selected'">
            </span>
        </div>
    </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
        <div>
            <a href="{{ route('student.voting.index') }}" class="text-sm text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:text-slate-400 flex items-center gap-1.5 mb-3">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Back to Elections
            </a>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $vote->name }}</h1>
            @if($vote->description)
            <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">{{ $vote->description }}</p>
            @endif
            <p class="text-xs text-gray-400 dark:text-slate-500 mt-1.5">
                Closes {{ $vote->scheduled_end_at->format('d M Y, H:i') }}
            </p>
        </div>

        {{-- Countdown --}}
        <div class="flex-shrink-0 sm:text-right"
             x-data="{
                 end: {{ $vote->scheduled_end_at->timestamp }},
                 days: 0, hours: 0, mins: 0, secs: 0, expired: false,
                 init() { this.tick(); setInterval(() => this.tick(), 1000); },
                 tick() {
                     const d = this.end - Math.floor(Date.now() / 1000);
                     if (d <= 0) { this.expired = true; return; }
                     this.days  = Math.floor(d / 86400);
                     this.hours = Math.floor((d % 86400) / 3600);
                     this.mins  = Math.floor((d % 3600) / 60);
                     this.secs  = d % 60;
                 },
                 pad(n) { return String(n).padStart(2,'0'); }
             }">
            <template x-if="!expired">
                <div class="flex items-end gap-1.5 font-mono tabular-nums">
                    <template x-if="days > 0">
                        <div class="flex flex-col items-center">
                            <span class="bg-gray-100 dark:bg-slate-700/50 rounded-lg sm:rounded-xl px-2 sm:px-3 py-1.5 sm:py-2 text-lg sm:text-2xl font-extrabold text-gray-800 leading-none"
                                  x-text="pad(days)"></span>
                            <span class="text-[9px] sm:text-[10px] text-gray-400 dark:text-slate-500 mt-1 font-sans font-semibold uppercase tracking-wider">days</span>
                        </div>
                    </template>
                    <div class="flex flex-col items-center">
                        <span class="bg-gray-100 dark:bg-slate-700/50 rounded-lg sm:rounded-xl px-2 sm:px-3 py-1.5 sm:py-2 text-lg sm:text-2xl font-extrabold text-gray-800 leading-none"
                              x-text="pad(hours)"></span>
                        <span class="text-[9px] sm:text-[10px] text-gray-400 dark:text-slate-500 mt-1 font-sans font-semibold uppercase tracking-wider">hrs</span>
                    </div>
                    <div class="flex flex-col items-center">
                        <span class="bg-gray-100 dark:bg-slate-700/50 rounded-lg sm:rounded-xl px-2 sm:px-3 py-1.5 sm:py-2 text-lg sm:text-2xl font-extrabold text-gray-800 leading-none"
                              x-text="pad(mins)"></span>
                        <span class="text-[9px] sm:text-[10px] text-gray-400 dark:text-slate-500 mt-1 font-sans font-semibold uppercase tracking-wider">min</span>
                    </div>
                    <div class="flex flex-col items-center">
                        <span class="bg-amber-50 rounded-lg sm:rounded-xl px-2 sm:px-3 py-1.5 sm:py-2 text-lg sm:text-2xl font-extrabold text-amber-500 leading-none"
                              x-text="pad(secs)"></span>
                        <span class="text-[9px] sm:text-[10px] text-amber-400 mt-1 font-sans font-semibold uppercase tracking-wider">sec</span>
                    </div>
                </div>
            </template>
            <template x-if="expired">
                <span class="text-sm font-bold text-red-500">Voting has ended</span>
            </template>
        </div>
    </div>

    <form method="POST" action="{{ route('student.voting.cast', $vote) }}"
          @submit.prevent="submitting = true; $el.submit()">
        @csrf
        <div class="space-y-6">

            @foreach($positions as $position)
            @php $alreadyVoted = $myVotes->contains($position->id); @endphp
            <div class="position-section bg-white dark:bg-slate-800/60 rounded-2xl border {{ $alreadyVoted ? 'border-emerald-200' : 'border-gray-200 dark:border-slate-700/60' }} p-5">

                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ $position->name }}</h2>
                        @if($position->description)
                        <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">{{ $position->description }}</p>
                        @endif
                    </div>
                    @if($alreadyVoted)
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-100 px-2.5 py-1 rounded-full flex-shrink-0">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        Voted
                    </span>
                    @endif
                </div>

                @if($alreadyVoted)
                <p class="text-sm text-gray-400 dark:text-slate-500 italic">You have already cast your vote for this position.</p>
                @elseif($position->candidates->isEmpty())
                <p class="text-sm text-gray-400 dark:text-slate-500 italic">No candidates available for this position.</p>
                @else
                <div class="v-grid grid gap-3"
                     style="grid-template-columns:repeat(auto-fit,minmax(100px,1fr))"
                     :class="votes[{{ $position->id }}] ? 'voted' : ''">
                    @foreach($position->candidates as $candidate)
                    <div class="cursor-pointer"
                         @click="
                             votes[{{ $position->id }}] = '{{ $candidate->id }}';
                             setTimeout(() => {
                                 const all = [...document.querySelectorAll('.position-section')];
                                 const cur = $el.closest('.position-section');
                                 const next = all[all.indexOf(cur) + 1] ?? document.getElementById('submit-section');
                                 if (!next) return;
                                 const scroller = document.querySelector('main');
                                 if (!scroller) return;
                                 const offset = next.getBoundingClientRect().top - scroller.getBoundingClientRect().top + scroller.scrollTop - 12;
                                 scroller.scrollTo({ top: offset, behavior: 'smooth' });
                             }, 300)
                         ">
                        <input type="radio"
                               name="votes[{{ $position->id }}]"
                               value="{{ $candidate->id }}"
                               class="sr-only"
                               tabindex="-1"
                               x-model="votes[{{ $position->id }}]">
                        <div class="v-card relative rounded-2xl overflow-hidden bg-white shadow-sm"
                             :class="{
                                 'v-selected': votes[{{ $position->id }}] == '{{ $candidate->id }}',
                                 'v-dimmed':   votes[{{ $position->id }}] && votes[{{ $position->id }}] != '{{ $candidate->id }}'
                             }">
                            {{-- Photo --}}
                            @if($candidate->photo)
                            <div style="aspect-ratio:1/1;overflow:hidden">
                                <img src="{{ asset('storage/' . $candidate->photo) }}"
                                     class="w-full h-full object-cover object-top"
                                     alt="{{ $candidate->student?->full_name }}">
                            </div>
                            @else
                            <div class="w-full flex items-center justify-center bg-gradient-to-br from-emerald-700 to-emerald-900"
                                 style="aspect-ratio:1/1">
                                <span class="text-white font-extrabold select-none" style="font-size:3.5rem;line-height:1">
                                    {{ strtoupper(substr($candidate->student?->full_name ?? '?', 0, 1)) }}
                                </span>
                            </div>
                            @endif

                            {{-- Checkmark badge --}}
                            <div x-show="votes[{{ $position->id }}] == '{{ $candidate->id }}'"
                                 x-cloak
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 scale-0"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 style="position:absolute;top:10px;right:10px;transform-origin:center">
                                <div style="width:32px;height:32px;background:#22c55e;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 14px rgba(0,0,0,.28)">
                                    <svg style="display:block;width:18px;height:18px" fill="none" viewBox="0 0 24 24" stroke="#fff" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>
                            </div>

                            {{-- Name --}}
                            <div class="px-3 py-2.5 text-center bg-white">
                                <p class="text-[11px] font-extrabold uppercase tracking-wide leading-tight transition-colors duration-150"
                                   :class="votes[{{ $position->id }}] == '{{ $candidate->id }}'
                                       ? 'text-emerald-600'
                                       : 'text-gray-800'">
                                    {{ $candidate->student?->full_name ?? 'Unknown' }}
                                </p>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
            @endforeach
        </div>

        @if($pendingPositions->count() > 0)
        <div id="submit-section" class="mt-6 flex flex-col items-center gap-2">

            {{-- Submit button --}}
            <button type="button"
                    :disabled="submitting"
                    @click="
                        if (!allFilled) { triggerShake(); return; }
                        $dispatch('confirm-action', {
                            title: 'Submit Your Vote',
                            message: 'Once submitted, votes cannot be changed. Are you sure?',
                            confirmText: 'Yes, Submit',
                            callback: () => { submitting = true; $el.closest('form').submit(); }
                        })
                    "
                    :class="[
                        submitting ? 'bg-emerald-700 text-white cursor-wait opacity-80' :
                        allFilled  ? 'bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer btn-vote-ready' :
                                     'bg-slate-100 text-slate-400 cursor-not-allowed',
                        shaking ? 'btn-vote-shake' : ''
                    ]"
                    class="px-8 py-2.5 rounded-xl font-semibold text-sm flex items-center justify-center gap-2 min-w-[190px] overflow-clip transition-all duration-300 select-none">

                <span x-text="
                    submitting      ? 'Submitting…'       :
                    allFilled       ? 'Submit My Vote'    :
                    remaining === 1 ? '1 position left'   :
                                      remaining + ' positions left'
                "></span>

                {{-- Lock icon: not all filled --}}
                <svg x-show="!allFilled && !submitting"
                     class="w-5 h-5 flex-shrink-0"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>

                {{-- Spinner: submitting --}}
                <svg x-show="submitting" x-cloak
                     class="w-5 h-5 flex-shrink-0 animate-spin"
                     fill="none" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"/>
                    <path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>

                {{-- Check-circle icon: ready --}}
                <svg x-show="allFilled && !submitting" x-cloak
                     class="w-5 h-5 flex-shrink-0"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </button>

            @if(!$vote->is_anonymous)
            <p class="text-xs text-amber-600 text-center">Your vote is recorded. Votes cannot be changed after submission.</p>
            @else
            <p class="text-xs text-blue-500 text-center">This election is anonymous — your identity is not linked to your vote.</p>
            @endif

        </div>
        @elseif($positions->isNotEmpty())
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-6 text-center mt-6">
            <svg class="w-10 h-10 mx-auto mb-2 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-base font-bold text-emerald-700">You have voted in all positions!</p>
            <a href="{{ route('student.voting.voted', $vote) }}"
               class="inline-block mt-3 text-sm text-emerald-600 font-medium hover:underline">
                View your voting receipt →
            </a>
        </div>
        @endif
    </form>
</div>

{{-- Confirmation modal --}}
<div x-data="{
        open: false,
        title: '',
        message: '',
        confirmText: 'Confirm',
        callback: null,
        init() {
            window.addEventListener('confirm-action', e => {
                this.title       = e.detail.title       ?? 'Are you sure?';
                this.message     = e.detail.message     ?? '';
                this.confirmText = e.detail.confirmText ?? 'Confirm';
                this.callback    = e.detail.callback    ?? null;
                this.open        = true;
            });
        }
     }"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     @keydown.escape.window="open = false">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="open = false"></div>

    {{-- Dialog --}}
    <div class="relative bg-white dark:bg-slate-800/60 rounded-2xl shadow-2xl w-full max-w-sm p-6"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95">

        <h3 class="text-base font-bold text-gray-900 dark:text-white mb-2" x-text="title"></h3>
        <p class="text-sm text-gray-500 dark:text-slate-400 mb-6" x-text="message"></p>

        <div class="flex gap-3 justify-end">
            <button @click="open = false"
                    class="px-4 py-2 rounded-xl text-sm font-semibold text-gray-600 dark:text-slate-400 bg-gray-100 dark:bg-slate-700/50 hover:bg-gray-200 transition-colors">
                Cancel
            </button>
            <button @click="open = false; callback && callback()"
                    class="px-4 py-2 rounded-xl text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 transition-colors"
                    x-text="confirmText">
            </button>
        </div>
    </div>
</div>
@endsection

