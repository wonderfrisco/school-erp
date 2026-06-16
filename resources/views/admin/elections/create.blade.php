@extends('layouts.app')
@section('page_title','New Election')
@section('content')

@php
    $oldPositions = old('positions');
    $initPositions = $oldPositions
        ? collect($oldPositions)->map(fn($p) => ['name' => $p['name'] ?? '', 'description' => $p['description'] ?? ''])->values()->all()
        : [['name' => '', 'description' => '']];
@endphp

{{-- Breadcrumb --}}
<nav class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-5">
    <a href="{{ route('admin.elections.index') }}" class="hover:text-primary-600">Elections</a>
    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
    <span class="text-gray-900 dark:text-white font-medium">New Election</span>
</nav>

<div x-data="electionForm()" class="grid grid-cols-1 lg:grid-cols-3 gap-6">

{{-- ── Left: Main Form (2/3) ────────────────────────────────────────── --}}
<div class="lg:col-span-2 space-y-5">

    {{-- Header --}}
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
        </div>
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Create Election</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Saved as <span class="font-medium text-amber-600 dark:text-amber-400">Draft</span> — activate it when ready</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.elections.store') }}" class="space-y-5" id="election-form">
        @csrf

        {{-- Validation errors --}}
        @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 dark:bg-red-900/20 dark:border-red-800 p-4">
            <p class="text-sm font-medium text-red-700 dark:text-red-400 mb-1">Please fix the following:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $e)
                <li class="text-sm text-red-600 dark:text-red-400">{{ $e }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- ── Section 1: Basic Info ── --}}
        <div class="card space-y-4">
            <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Basic Information</h2>

            <div>
                <label class="form-label">Election Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" x-model="name" required maxlength="255"
                       class="form-input" placeholder="e.g. Student Representative Council 2025"
                       value="{{ old('name') }}">
                <p class="text-xs text-gray-400 mt-1" x-text="name.length + ' / 255 characters'"></p>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="form-label mb-0">Description</label>
                    <span class="text-xs" :class="descLen > 900 ? 'text-red-500' : 'text-gray-400'" x-text="descLen + ' / 1000'"></span>
                </div>
                <textarea name="description" x-model="description" rows="3" maxlength="1000"
                          class="form-input resize-none"
                          placeholder="Briefly describe the purpose and process of this election…">{{ old('description') }}</textarea>
            </div>
        </div>

        {{-- ── Section 2: Who Can Vote ── --}}
        <div class="card space-y-4">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Eligible Voters</h2>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400 -mt-2">Select exactly one group — only they will see this election and cast votes.</p>

            <div class="grid grid-cols-2 gap-3">
                @php
                $voterOpts = [
                    ['val'=>'student','label'=>'Students',            'borderSel'=>'border-violet-500',  'bgSel'=>'bg-violet-50',   'iconbg'=>'bg-violet-100',   'iconclr'=>'text-violet-600',   'checkbg'=>'bg-violet-500',   'icon'=>'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                    ['val'=>'parent', 'label'=>'Parents / Guardians', 'borderSel'=>'border-emerald-500', 'bgSel'=>'bg-emerald-50',  'iconbg'=>'bg-emerald-100',  'iconclr'=>'text-emerald-600',  'checkbg'=>'bg-emerald-500',  'icon'=>'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                    ['val'=>'staff',  'label'=>'Staff',               'borderSel'=>'border-blue-500',    'bgSel'=>'bg-blue-50',     'iconbg'=>'bg-blue-100',     'iconclr'=>'text-blue-600',     'checkbg'=>'bg-blue-500',     'icon'=>'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                    ['val'=>'alumni', 'label'=>'Alumni',              'borderSel'=>'border-amber-500',   'bgSel'=>'bg-amber-50',    'iconbg'=>'bg-amber-100',    'iconclr'=>'text-amber-600',    'checkbg'=>'bg-amber-500',    'icon'=>'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z'],
                ];
                @endphp
                @foreach($voterOpts as $opt)
                <label class="cursor-pointer">
                    <input type="radio" name="eligible_voters" value="{{ $opt['val'] }}"
                           x-model="audience" class="peer hidden" required>
                    <div class="relative flex items-center gap-3 px-3 py-3 rounded-xl border-2 transition-all duration-150"
                         :class="audience === '{{ $opt['val'] }}'
                             ? '{{ $opt['borderSel'] }} {{ $opt['bgSel'] }} shadow-sm'
                             : audience
                                 ? 'border-gray-200 opacity-40'
                                 : 'border-gray-200 hover:border-gray-300'">

                        {{-- Icon --}}
                        <div class="w-9 h-9 rounded-lg {{ $opt['iconbg'] }} flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 {{ $opt['iconclr'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $opt['icon'] }}"/>
                            </svg>
                        </div>

                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-200 flex-1 leading-snug">{{ $opt['label'] }}</span>

                        {{-- Checkmark badge --}}
                        <div class="w-5 h-5 rounded-full {{ $opt['checkbg'] }} flex items-center justify-center flex-shrink-0"
                             style="transition:opacity .15s,transform .15s"
                             :style="audience === '{{ $opt['val'] }}' ? 'opacity:1;transform:scale(1)' : 'opacity:0;transform:scale(.7)'">
                            <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                    </div>
                </label>
                @endforeach
            </div>
        </div>

        {{-- ── Section 3: Positions ── --}}
        <div class="card space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                    </svg>
                    <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Positions</h2>
                </div>
                <button type="button" @click="addPosition()"
                        class="inline-flex items-center gap-1.5 text-xs font-medium text-primary-600 hover:text-primary-700 dark:text-primary-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add Position
                </button>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400 -mt-2">Add positions now (e.g. President, Secretary). You can add candidates after creation.</p>

            <div class="space-y-3">
                <template x-for="(pos, i) in positions" :key="i">
                    <div class="flex gap-2 items-start p-3 bg-gray-50 dark:bg-gray-700/40 rounded-xl border border-gray-200 dark:border-white/10">
                        <div class="w-6 h-6 rounded-full bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-xs font-bold text-primary-600 dark:text-primary-400" x-text="i + 1"></span>
                        </div>
                        <div class="flex-1 space-y-2">
                            <input type="text" :name="'positions[' + i + '][name]'" x-model="pos.name"
                                   placeholder="Position title (e.g. President)"
                                   class="form-input text-sm" maxlength="255">
                            <input type="text" :name="'positions[' + i + '][description]'" x-model="pos.description"
                                   placeholder="Optional brief description"
                                   class="form-input text-sm">
                        </div>
                        <button type="button" @click="removePosition(i)"
                                x-show="positions.length > 1"
                                class="mt-0.5 p-1 rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </button>
                    </div>
                </template>
            </div>

            <button type="button" @click="addPosition()"
                    class="w-full flex items-center justify-center gap-2 py-2.5 rounded-xl border-2 border-dashed border-gray-300 dark:border-white/20 text-sm text-gray-500 hover:border-primary-400 hover:text-primary-600 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add another position
            </button>
        </div>

        {{-- ── Section 4: Timeline ── --}}
        <div class="card space-y-4">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Timeline</h2>
            </div>

            {{-- Voting Period --}}
            <div>
                <p class="text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-green-500 inline-block"></span>
                    Voting Period <span class="text-red-500">*</span>
                </p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="form-label text-xs">Voting Opens</label>
                        <input type="datetime-local" name="scheduled_start_at" x-model="scheduled_start_at" required
                               value="{{ old('scheduled_start_at') }}" class="form-input text-sm">
                    </div>
                    <div>
                        <label class="form-label text-xs">Voting Closes</label>
                        <input type="datetime-local" name="scheduled_end_at" x-model="scheduled_end_at" required
                               value="{{ old('scheduled_end_at') }}" class="form-input text-sm">
                        <p class="text-xs text-gray-400 mt-1" x-show="scheduled_end_at && scheduled_start_at && scheduled_end_at <= scheduled_start_at"
                           x-cloak>
                            <span class="text-red-500">⚠ End must be after start</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Actions ── --}}
        <div class="flex items-center gap-3 justify-end">
            <a href="{{ route('admin.elections.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                </svg>
                Save as Draft
            </button>
        </div>

    </form>
</div>

{{-- ── Right: Live Summary Panel (1/3) ────────────────────────────────── --}}
<div class="space-y-4">
    <div class="card sticky top-6 space-y-4">
        <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
            Preview
        </h3>

        {{-- Election name --}}
        <div>
            <p class="text-xs text-gray-400 mb-1">Election Name</p>
            <p class="text-sm font-semibold text-gray-900 dark:text-white"
               x-text="name || '—'"></p>
        </div>

        {{-- Description --}}
        <div x-show="description">
            <p class="text-xs text-gray-400 mb-1">Description</p>
            <p class="text-sm text-gray-600 dark:text-gray-300 line-clamp-3" x-text="description"></p>
        </div>

        <hr class="border-gray-200 dark:border-white/10">

        {{-- Audience --}}
        <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <div>
                <p class="text-xs text-gray-400">Eligible Voters</p>
                <p class="text-sm font-medium text-gray-800 dark:text-gray-200" x-text="audienceLabel"></p>
            </div>
        </div>

        {{-- Positions --}}
        <div>
            <p class="text-xs text-gray-400 mb-2">Positions
                <span class="ml-1 text-xs font-semibold text-primary-600 dark:text-primary-400"
                      x-text="'(' + validPositions.length + ')'"></span>
            </p>
            <template x-if="validPositions.length === 0">
                <p class="text-xs text-gray-400 italic">No positions added yet</p>
            </template>
            <ul class="space-y-1">
                <template x-for="(p, i) in validPositions" :key="i">
                    <li class="flex items-center gap-2 text-sm">
                        <span class="w-5 h-5 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-600 dark:text-primary-400 text-xs flex items-center justify-center font-bold flex-shrink-0" x-text="i+1"></span>
                        <span class="text-gray-700 dark:text-gray-300 font-medium" x-text="p.name"></span>
                    </li>
                </template>
            </ul>
        </div>

        <hr class="border-gray-200 dark:border-white/10">

        {{-- Dates --}}
        <div class="space-y-2">
            <template x-if="scheduled_start_at">
                <div class="flex items-start gap-2">
                    <span class="w-2 h-2 rounded-full bg-green-500 mt-1.5 flex-shrink-0"></span>
                    <div>
                        <p class="text-xs text-gray-400">Voting Period</p>
                        <p class="text-xs text-gray-600 dark:text-gray-300" x-text="scheduled_start_at + (scheduled_end_at ? ' → ' + scheduled_end_at : '')"></p>
                    </div>
                </div>
            </template>
            <template x-if="!scheduled_start_at">
                <p class="text-xs text-gray-400 italic">No dates set yet</p>
            </template>
        </div>

        {{-- Settings badges --}}
        <div class="flex flex-wrap gap-2">
            <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                Draft
            </span>
        </div>

        {{-- Completeness checklist --}}
        <div class="border-t border-gray-200 dark:border-white/10 pt-3 space-y-1.5">
            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Checklist</p>
            <div class="flex items-center gap-2 text-xs" :class="name.trim() ? 'text-green-600 dark:text-green-400' : 'text-gray-400'">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path x-show="name.trim()" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    <path x-show="!name.trim()" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01"/>
                </svg>
                Election name
            </div>
            <div class="flex items-center gap-2 text-xs" :class="validPositions.length > 0 ? 'text-green-600 dark:text-green-400' : 'text-gray-400'">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path x-show="validPositions.length > 0" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    <path x-show="validPositions.length === 0" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01"/>
                </svg>
                At least one position
            </div>
            <div class="flex items-center gap-2 text-xs" :class="scheduled_start_at && scheduled_end_at ? 'text-green-600 dark:text-green-400' : 'text-gray-400'">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path x-show="scheduled_start_at && scheduled_end_at" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    <path x-show="!(scheduled_start_at && scheduled_end_at)" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01"/>
                </svg>
                Voting dates set
            </div>
        </div>
    </div>
</div>

</div>

<script>
function electionForm() {
    return {
        name:               @json(old('name', '')),
        description:        @json(old('description', '')),
        audience:           @json(old('eligible_voters', 'student')),
        positions:          @json($initPositions),
        scheduled_start_at: @json(old('scheduled_start_at', '')),
        scheduled_end_at:   @json(old('scheduled_end_at', '')),
        get audienceLabel() {
            const m = { student: 'Students', parent: 'Parents / Guardians', staff: 'Staff', alumni: 'Alumni' };
            return m[this.audience] || this.audience;
        },
        get validPositions() {
            return this.positions.filter(p => p.name.trim());
        },
        addPosition() {
            this.positions.push({ name: '', description: '' });
        },
        removePosition(i) {
            this.positions.splice(i, 1);
        },
        get descLen() {
            return this.description.length;
        }
    };
}
</script>
@endsection
