{{--
    Shared election section navigation.
    Props: $vote (Vote model with positions_count loaded)
--}}
@php
    use Illuminate\Support\Facades\Route;
    $cur = Route::currentRouteName();

    $statusMeta = match($vote->statusLabel()) {
        'Open'              => ['strip'=>'#10b981','pill'=>'bg-emerald-500','text'=>'text-white','label'=>'Open','dot'=>true],
        'Results Published' => ['strip'=>'#8b5cf6','pill'=>'bg-violet-600','text'=>'text-white','label'=>'Published','dot'=>false],
        'Upcoming'          => ['strip'=>'#f59e0b','pill'=>'bg-amber-400','text'=>'text-white','label'=>'Upcoming','dot'=>false],
        'Closed'            => ['strip'=>'#ef4444','pill'=>'bg-red-500','text'=>'text-white','label'=>'Closed','dot'=>false],
        default             => ['strip'=>'#94a3b8','pill'=>'bg-gray-400','text'=>'text-white','label'=>$vote->statusLabel(),'dot'=>false],
    };

    $audienceColor = match($vote->eligible_voters ?? '') {
        'student' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300',
        'parent'  => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
        'staff'   => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
        'alumni'  => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
        default   => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300',
    };

    $tabs = [
        [
            'route' => 'admin.elections.show',
            'label' => 'Overview',
            'icon'  => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'route'  => 'admin.elections.positions.index',
            'label'  => 'Positions',
            'icon'   => 'M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
            'badge'  => $vote->positions_count ?? null,
        ],
        [
            'route' => 'admin.elections.candidates.index',
            'label' => 'Candidates',
            'icon'  => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        ],
        [
            'route'  => 'admin.elections.results',
            'label'  => 'Results',
            'icon'   => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
            'locked' => !$vote->published_at,
        ],
    ];
@endphp

<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden mb-6">

    {{-- Colored status accent strip --}}
    <div class="h-1" style="background: linear-gradient(to right, {{ $statusMeta['strip'] }}, {{ $statusMeta['strip'] }}88)"></div>

    {{-- Election header --}}
    <div class="px-5 pt-4 pb-3 border-b border-gray-100 dark:border-white/5">
        <div class="flex items-start justify-between gap-4 flex-wrap">

            {{-- Left: back + name + meta --}}
            <div class="flex items-start gap-3 min-w-0">
                {{-- Back link --}}
                <a href="{{ route('admin.elections.index') }}"
                   class="flex items-center gap-1 text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300
                          bg-gray-50 dark:bg-white/5 hover:bg-gray-100 dark:hover:bg-white/10
                          border border-gray-200 dark:border-white/10 px-2 py-1.5 rounded-lg
                          transition-colors whitespace-nowrap flex-shrink-0 mt-0.5"
                   title="All Elections">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span class="hidden sm:inline">All Elections</span>
                </a>

                {{-- Name + meta --}}
                <div class="min-w-0">
                    <h1 class="text-lg font-extrabold text-gray-900 dark:text-white leading-tight truncate">
                        {{ $vote->name }}
                    </h1>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                        {{-- Status pill --}}
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $statusMeta['pill'] }} {{ $statusMeta['text'] }}">
                            @if($statusMeta['dot'])
                            <span class="w-1.5 h-1.5 rounded-full bg-white/80 animate-pulse"></span>
                            @endif
                            {{ $statusMeta['label'] }}
                        </span>

                        {{-- Audience chip --}}
                        <span class="inline-flex items-center text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $audienceColor }}">
                            {{ $vote->audienceLabel() }}
                        </span>

                        {{-- Date range chip --}}
                        @if($vote->scheduled_start_at && $vote->scheduled_end_at)
                        <span class="inline-flex items-center gap-1 text-[11px] text-gray-400 dark:text-gray-500 bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 px-2 py-0.5 rounded-full">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            {{ $vote->scheduled_start_at->format('d M') }} &rarr; {{ $vote->scheduled_end_at->format('d M Y') }}
                        </span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Right: action controls --}}
            @can('manage_elections')
            <div class="flex items-center gap-2 flex-shrink-0">
                @if($vote->published_at)
                    {{-- Published state — info badge --}}
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold
                                 text-violet-700 dark:text-violet-300
                                 bg-violet-50 dark:bg-violet-500/10
                                 border border-violet-200 dark:border-violet-500/30
                                 px-3 py-1.5 rounded-xl">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        Results Published
                    </span>

                @else
                    {{-- Edit button (icon only) --}}
                    @if(!$vote->is_open)
                    <a href="{{ route('admin.elections.edit', $vote) }}"
                       class="w-8 h-8 flex items-center justify-center rounded-lg
                              text-gray-400 hover:text-gray-600 dark:hover:text-gray-300
                              bg-gray-50 dark:bg-white/5 hover:bg-gray-100 dark:hover:bg-white/10
                              border border-gray-200 dark:border-white/10 transition-colors"
                       title="Edit Election">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </a>
                    @endif

                    {{-- Open / Close toggle --}}
                    <form method="POST" action="{{ route('admin.elections.toggle', $vote) }}">
                        @csrf @method('PATCH')
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-xl transition-colors
                                       {{ $vote->is_open
                                           ? 'bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-500/30 hover:bg-red-100 dark:hover:bg-red-500/20'
                                           : 'bg-emerald-500 hover:bg-emerald-600 text-white border border-emerald-600 shadow-sm shadow-emerald-200 dark:shadow-none' }}">
                            @if($vote->is_open)
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 0H12m0 0V8m0 4v4"/>
                            </svg>
                            Close Voting
                            @else
                            <span class="w-2 h-2 rounded-full bg-white/80"></span>
                            Open Voting
                            @endif
                        </button>
                    </form>

                    {{-- Publish results (closed but not published) --}}
                    @if(!$vote->is_open && $vote->closed_at)
                    <form method="POST" action="{{ route('admin.elections.publish', $vote) }}">
                        @csrf @method('PATCH')
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-xl
                                       bg-violet-600 hover:bg-violet-700 text-white border border-violet-700
                                       shadow-sm shadow-violet-200 dark:shadow-none transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Publish Results
                        </button>
                    </form>
                    @endif
                @endif
            </div>
            @endcan
        </div>
    </div>

    {{-- Tab navigation --}}
    <nav class="flex overflow-x-auto scrollbar-none">
        @foreach($tabs as $tab)
        @php $active = $cur === $tab['route']; $locked = isset($tab['locked']) && $tab['locked']; @endphp
        <a href="{{ $locked ? '#' : route($tab['route'], $vote) }}"
           class="group relative flex items-center gap-2 px-5 py-3 text-sm font-medium whitespace-nowrap
                  transition-colors border-b-2
                  {{ $active
                      ? 'border-primary-500 text-primary-600 dark:text-primary-400'
                      : ($locked
                          ? 'border-transparent text-gray-300 dark:text-gray-600 cursor-not-allowed'
                          : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600') }}">

            {{-- Active tab background tint --}}
            @if($active)
            <span class="absolute inset-0 bg-primary-50/60 dark:bg-primary-500/5 pointer-events-none"></span>
            @endif

            <svg class="relative w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $tab['icon'] }}"/>
            </svg>

            <span class="relative">{{ $tab['label'] }}</span>

            @if(!empty($tab['badge']))
            <span class="relative text-[10px] px-1.5 py-0.5 rounded-full font-bold
                         {{ $active
                             ? 'bg-primary-500 text-white'
                             : 'bg-gray-100 dark:bg-white/10 text-gray-500 dark:text-gray-400' }}">
                {{ $tab['badge'] }}
            </span>
            @endif

            @if($locked)
            <svg class="relative w-3 h-3 text-gray-300 dark:text-gray-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            @endif
        </a>
        @endforeach
    </nav>

</div>
