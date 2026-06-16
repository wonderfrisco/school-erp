{{--
    Year card partial.
    Inherited scope: $year (AcademicYear with ->terms loaded), $gradeCounts (Collection keyed by term_id)
--}}
<div x-data="{ editYear: false }"
     class="card overflow-visible border-l-4 {{ $year->is_active ? 'border-l-emerald-500' : 'border-l-gray-300 dark:border-l-gray-600' }}">

    {{-- ── Year header ── --}}
    <div class="flex items-center justify-between mb-5">
        <div class="flex items-center gap-3 min-w-0">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white truncate">{{ $year->name }}</h2>
            @if($year->is_active)
                <span class="badge-green flex-shrink-0">Active</span>
            @else
                <span class="flex-shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">Inactive</span>
            @endif
        </div>
        <div class="flex items-center gap-3 flex-shrink-0">
            <p class="text-sm text-gray-500 dark:text-gray-400 hidden sm:block">
                {{ $year->start_date->format('d M Y') }} — {{ $year->end_date->format('d M Y') }}
            </p>
            {{-- Year 3-dot menu --}}
            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button @click="open = !open"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                    </svg>
                </button>
                <div x-show="open" x-cloak @click="open = false"
                     class="absolute right-0 top-9 z-30 min-w-[160px] bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl py-1">
                    <button @click="editYear = !editYear; open = false"
                            class="w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50 flex items-center gap-2.5 transition-colors">
                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Edit Year
                    </button>
                    @if(!$year->is_active)
                    <form id="activate-year-{{ $year->id }}" method="POST" action="{{ route('admin.academic.years.activate', $year) }}">
                        @csrf @method('PATCH')
                        <button type="button"
                                onclick="_showModal({title:'Activate {{ addslashes($year->name) }}?',html:'This will <strong>deactivate the current active year</strong> and all its terms. Any ongoing grade entry will shift to this year\'s active term.',confirmText:'Yes, activate'}).then(ok=>{if(ok)document.getElementById('activate-year-{{ $year->id }}').submit()})"
                                class="w-full text-left px-4 py-2 text-sm text-emerald-600 dark:text-emerald-400 hover:bg-gray-50 dark:hover:bg-gray-700/50 flex items-center gap-2.5 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Set Active
                        </button>
                    </form>
                    @endif
                    <div class="my-1 border-t border-gray-100 dark:border-gray-700"></div>
                    <form method="POST" action="{{ route('admin.academic.years.destroy', $year) }}">
                        @csrf @method('DELETE')
                        <button type="button"
                                onclick="swalSubmit(this,'Delete Year','Delete {{ addslashes($year->name) }}? This cannot be undone.','Yes, Delete',true)"
                                class="w-full text-left px-4 py-2 text-sm text-red-500 hover:bg-red-50 dark:hover:bg-red-900/10 flex items-center gap-2.5 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            Delete Year
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Edit year inline panel ── --}}
    <div x-show="editYear" x-collapse x-cloak
         class="mb-5 p-4 rounded-xl bg-gray-50 dark:bg-gray-700/30 border border-gray-200 dark:border-gray-600">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400 mb-3">Edit Academic Year</p>
        <form method="POST" action="{{ route('admin.academic.years.update', $year) }}" class="space-y-3">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="form-label">Year Name</label>
                    <input type="text" name="name" value="{{ $year->name }}" class="form-input w-full" required
                           placeholder="e.g. 2025/2026">
                </div>
                <div>
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" value="{{ $year->start_date->format('Y-m-d') }}"
                           class="form-input w-full" required>
                </div>
                <div>
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" value="{{ $year->end_date->format('Y-m-d') }}"
                           class="form-input w-full" required>
                </div>
            </div>
            <div class="flex gap-2 justify-end">
                <button type="button" @click="editYear = false" class="btn-secondary text-sm">Cancel</button>
                <button type="submit" class="btn-primary text-sm">Save Changes</button>
            </div>
        </form>
    </div>

    {{-- ── Term slots (always 3) ── --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        @foreach(['Term 1', 'Term 2', 'Term 3'] as $termSlot)
        @php
            $term       = $year->terms->firstWhere('name', $termSlot);
            $gradeCount = $term ? (int) ($gradeCounts->get($term->id, 0)) : 0;
            $weeks      = $term ? (int) $term->start_date->diffInWeeks($term->end_date) : 0;
        @endphp

        @if($term)
        {{-- Filled term card --}}
        <div x-data="{ editTerm: false }"
             class="border rounded-xl p-3.5 transition-colors
                    {{ $term->is_active
                        ? 'border-emerald-200 dark:border-emerald-500/30 bg-emerald-50/30 dark:bg-emerald-500/5'
                        : 'border-gray-200 dark:border-gray-700' }}">

            <div class="flex items-start justify-between mb-2">
                <div class="min-w-0 flex-1">
                    <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $term->name }}</span>
                    @if($term->is_active)
                        <span class="ml-1.5 badge-green" style="font-size:9px; padding:1px 6px;">Active</span>
                    @endif
                </div>
                {{-- Term 3-dot menu --}}
                <div class="relative flex-shrink-0 ml-1" x-data="{ menuOpen: false }" @click.outside="menuOpen = false">
                    <button @click="menuOpen = !menuOpen"
                            class="p-1 rounded text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-black/5 dark:hover:bg-white/10 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                        </svg>
                    </button>
                    <div x-show="menuOpen" x-cloak @click="menuOpen = false"
                         class="absolute right-0 top-7 z-30 min-w-[148px] bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl py-1">
                        <button @click="editTerm = !editTerm; menuOpen = false"
                                class="w-full text-left px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50 flex items-center gap-2 transition-colors">
                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Edit Dates
                        </button>
                        @if(!$term->is_active)
                        <form id="activate-term-{{ $term->id }}" method="POST" action="{{ route('admin.academic.terms.activate', $term) }}">
                            @csrf @method('PATCH')
                            <button type="button"
                                    onclick="_showModal({title:'Activate {{ addslashes($term->name) }}?',html:'This will set <strong>{{ addslashes($term->name) }}</strong> as the active term. Teachers will see this term as the current one for grade entry.',confirmText:'Yes, activate'}).then(ok=>{if(ok)document.getElementById('activate-term-{{ $term->id }}').submit()})"
                                    class="w-full text-left px-3 py-2 text-sm text-emerald-600 dark:text-emerald-400 hover:bg-gray-50 dark:hover:bg-gray-700/50 flex items-center gap-2 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Set Active
                            </button>
                        </form>
                        @endif
                        <div class="my-1 border-t border-gray-100 dark:border-gray-700"></div>
                        <form method="POST" action="{{ route('admin.academic.terms.destroy', $term) }}">
                            @csrf @method('DELETE')
                            <button type="button"
                                    onclick="swalSubmit(this,'Delete Term','Delete {{ addslashes($term->name) }}? This cannot be undone.','Yes, Delete',true)"
                                    class="w-full text-left px-3 py-2 text-sm text-red-500 hover:bg-red-50 dark:hover:bg-red-900/10 flex items-center gap-2 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Dates & duration --}}
            <p class="text-xs text-gray-500 dark:text-gray-400">
                {{ $term->start_date->format('d M') }} — {{ $term->end_date->format('d M Y') }}
                <span class="text-gray-400 dark:text-gray-500">({{ $weeks }}w</span>
                @php $schoolDays = $term->total_school_days; @endphp
                @if($schoolDays > 0)
                <span class="text-gray-400 dark:text-gray-500"> · {{ $schoolDays }} school days</span>
                @endif
                <span class="text-gray-400 dark:text-gray-500">)</span>
            </p>
            @if($term->reopening_date)
            <p class="text-[11px] text-blue-500 dark:text-blue-400 mt-0.5">
                Next term opens {{ $term->reopening_date->format('d M Y') }}
            </p>
            @endif

            {{-- Grade stats --}}
            <div class="mt-2.5 pt-2.5 border-t border-gray-100 dark:border-gray-700/60 flex items-center gap-1.5">
                <div class="w-1.5 h-1.5 rounded-full flex-shrink-0 {{ $gradeCount > 0 ? 'bg-emerald-400' : 'bg-gray-300 dark:bg-gray-600' }}"></div>
                <span class="text-[11px] text-gray-500 dark:text-gray-400">
                    {{ $gradeCount > 0 ? number_format($gradeCount).' grade'.($gradeCount === 1 ? '' : 's').' entered' : 'No grades yet' }}
                </span>
            </div>

            {{-- Edit term inline form --}}
            <div x-show="editTerm" x-collapse x-cloak class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-700">
                <form method="POST" action="{{ route('admin.academic.terms.update', $term) }}" class="space-y-2.5">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="form-label" style="font-size:10px;">Start Date</label>
                            <input type="date" name="start_date" value="{{ $term->start_date->format('Y-m-d') }}"
                                   class="form-input w-full text-xs" required>
                        </div>
                        <div>
                            <label class="form-label" style="font-size:10px;">End Date</label>
                            <input type="date" name="end_date" value="{{ $term->end_date->format('Y-m-d') }}"
                                   class="form-input w-full text-xs" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label" style="font-size:10px;">Reopening Date <span class="text-gray-400">(optional)</span></label>
                        <input type="date" name="reopening_date" value="{{ $term->reopening_date?->format('Y-m-d') }}"
                               class="form-input w-full text-xs">
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="editTerm = false" class="btn-secondary text-xs flex-1">Cancel</button>
                        <button type="submit" class="btn-primary text-xs flex-1">Save</button>
                    </div>
                </form>
            </div>
        </div>

        @else
        {{-- Empty term slot --}}
        <div x-data="{ addOpen: false }">
            <button x-show="!addOpen" @click="addOpen = true"
                    class="w-full min-h-[130px] border-2 border-dashed border-gray-200 dark:border-gray-700 rounded-xl
                           flex flex-col items-center justify-center gap-2 text-gray-400 dark:text-gray-500
                           hover:border-primary-300 dark:hover:border-primary-600/50
                           hover:text-primary-500 dark:hover:text-primary-400 transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span class="text-sm font-medium">Add {{ $termSlot }}</span>
            </button>
            <div x-show="addOpen" x-cloak x-collapse
                 class="border border-gray-200 dark:border-gray-700 rounded-xl p-3.5 space-y-2.5">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $termSlot }}</p>
                <form method="POST" action="{{ route('admin.academic.terms.store', $year) }}" class="space-y-2.5">
                    @csrf
                    <input type="hidden" name="name" value="{{ $termSlot }}">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="form-label" style="font-size:10px;">Start Date</label>
                            <input type="date" name="start_date" class="form-input w-full text-xs" required>
                        </div>
                        <div>
                            <label class="form-label" style="font-size:10px;">End Date</label>
                            <input type="date" name="end_date" class="form-input w-full text-xs" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label" style="font-size:10px;">Reopening Date <span class="text-gray-400">(optional)</span></label>
                        <input type="date" name="reopening_date" class="form-input w-full text-xs">
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="addOpen = false" class="btn-secondary text-xs flex-1">Cancel</button>
                        <button type="submit" class="btn-primary text-xs flex-1">Add {{ $termSlot }}</button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        @endforeach
    </div>
</div>
