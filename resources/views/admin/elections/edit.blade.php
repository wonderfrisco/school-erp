@extends('layouts.app')
@section('page_title', 'Edit Election')

@section('breadcrumb')
    <a href="{{ route('admin.elections.index') }}" class="hover:text-primary-600">Elections</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.elections.show', $vote) }}" class="hover:text-primary-600">{{ $vote->name }}</a>
    <span class="mx-2">/</span>
    <span>Edit</span>
@endsection

@section('content')

<div x-data="electionEditForm()" class="grid grid-cols-1 lg:grid-cols-3 gap-6">

{{-- ── Left: Form (2/3) ── --}}
<div class="lg:col-span-2 space-y-5">

    <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Edit Election</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Changes take effect immediately.</p>
        </div>
    </div>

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

    <form method="POST" action="{{ route('admin.elections.update', $vote) }}" class="space-y-5">
        @csrf @method('PUT')

        {{-- Basic Info --}}
        <div class="card space-y-4">
            <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Basic Information</h2>
            <div>
                <label class="form-label">Election Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" x-model="name" required maxlength="255"
                       class="form-input" value="{{ old('name', $vote->name) }}">
                <p class="text-xs text-gray-400 mt-1" x-text="name.length + ' / 255 characters'"></p>
            </div>
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="form-label mb-0">Description</label>
                    <span class="text-xs" :class="descLen > 900 ? 'text-red-500' : 'text-gray-400'" x-text="descLen + ' / 1000'"></span>
                </div>
                <textarea name="description" x-model="description" rows="3" maxlength="1000"
                          class="form-input resize-none">{{ old('description', $vote->description) }}</textarea>
            </div>
        </div>

        {{-- Eligible Voters --}}
        <div class="card space-y-4">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Eligible Voters</h2>
            </div>
            @php
            $voterOpts = [
                ['val'=>'student','label'=>'Students',            'borderSel'=>'border-violet-500',  'bgSel'=>'bg-violet-50',   'iconbg'=>'bg-violet-100',   'iconclr'=>'text-violet-600',   'checkbg'=>'bg-violet-500',   'icon'=>'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                ['val'=>'parent', 'label'=>'Parents / Guardians', 'borderSel'=>'border-emerald-500', 'bgSel'=>'bg-emerald-50',  'iconbg'=>'bg-emerald-100',  'iconclr'=>'text-emerald-600',  'checkbg'=>'bg-emerald-500',  'icon'=>'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                ['val'=>'staff',  'label'=>'Staff',               'borderSel'=>'border-blue-500',    'bgSel'=>'bg-blue-50',     'iconbg'=>'bg-blue-100',     'iconclr'=>'text-blue-600',     'checkbg'=>'bg-blue-500',     'icon'=>'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                ['val'=>'alumni', 'label'=>'Alumni',              'borderSel'=>'border-amber-500',   'bgSel'=>'bg-amber-50',    'iconbg'=>'bg-amber-100',    'iconclr'=>'text-amber-600',    'checkbg'=>'bg-amber-500',    'icon'=>'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z'],
            ];
            @endphp
            <div class="grid grid-cols-2 gap-3">
                @foreach($voterOpts as $opt)
                <label class="cursor-pointer">
                    <input type="radio" name="eligible_voters" value="{{ $opt['val'] }}"
                           x-model="audience" class="peer hidden" required
                           {{ old('eligible_voters', $vote->eligible_voters) === $opt['val'] ? 'checked' : '' }}>
                    <div class="relative flex items-center gap-3 px-3 py-3 rounded-xl border-2 transition-all duration-150"
                         :class="audience === '{{ $opt['val'] }}'
                             ? '{{ $opt['borderSel'] }} {{ $opt['bgSel'] }} shadow-sm'
                             : audience
                                 ? 'border-gray-200 opacity-40'
                                 : 'border-gray-200 hover:border-gray-300'">

                        <div class="w-9 h-9 rounded-lg {{ $opt['iconbg'] }} flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 {{ $opt['iconclr'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $opt['icon'] }}"/>
                            </svg>
                        </div>

                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-200 flex-1 leading-snug">{{ $opt['label'] }}</span>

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

        {{-- Timeline --}}
        <div class="card space-y-4">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Timeline</h2>
            </div>

            <div>
                <p class="text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-green-500 inline-block"></span>
                    Voting Period <span class="text-red-500">*</span>
                </p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="form-label text-xs">Voting Opens</label>
                        <input type="datetime-local" name="scheduled_start_at" x-model="scheduled_start_at" required
                               value="{{ old('scheduled_start_at', $vote->scheduled_start_at->format('Y-m-d\TH:i')) }}"
                               class="form-input text-sm">
                    </div>
                    <div>
                        <label class="form-label text-xs">Voting Closes</label>
                        <input type="datetime-local" name="scheduled_end_at" x-model="scheduled_end_at" required
                               value="{{ old('scheduled_end_at', $vote->scheduled_end_at->format('Y-m-d\TH:i')) }}"
                               class="form-input text-sm">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3 justify-end">
            <a href="{{ route('admin.elections.show', $vote) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Save Changes</button>
        </div>
    </form>
</div>

{{-- ── Right: Summary Panel (1/3) ── --}}
<div class="space-y-4">
    <div class="card sticky top-6 space-y-4">
        <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Preview</h3>
        <div>
            <p class="text-xs text-gray-400 mb-1">Election Name</p>
            <p class="text-sm font-semibold text-gray-900 dark:text-white" x-text="name || '—'"></p>
        </div>
        <div x-show="description">
            <p class="text-xs text-gray-400 mb-1">Description</p>
            <p class="text-sm text-gray-600 dark:text-gray-300 line-clamp-3" x-text="description"></p>
        </div>
        <hr class="border-gray-200 dark:border-white/10">
        <div>
            <p class="text-xs text-gray-400">Eligible Voters</p>
            <p class="text-sm font-medium text-gray-800 dark:text-gray-200" x-text="audienceLabel"></p>
        </div>
        <hr class="border-gray-200 dark:border-white/10">
        <div class="space-y-2">
            <template x-if="scheduled_start_at">
                <div class="flex items-start gap-2">
                    <span class="w-2 h-2 rounded-full bg-green-500 mt-1.5 flex-shrink-0"></span>
                    <div>
                        <p class="text-xs text-gray-400">Voting Period</p>
                        <p class="text-xs text-gray-600 dark:text-gray-300"
                           x-text="scheduled_start_at + (scheduled_end_at ? ' → ' + scheduled_end_at : '')"></p>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

</div>

<script>
function electionEditForm() {
    return {
        name:               @json(old('name', $vote->name)),
        description:        @json(old('description', $vote->description ?? '')),
        audience:           @json(old('eligible_voters', $vote->eligible_voters)),
        scheduled_start_at: @json(old('scheduled_start_at', $vote->scheduled_start_at->format('Y-m-d\TH:i'))),
        scheduled_end_at:   @json(old('scheduled_end_at', $vote->scheduled_end_at->format('Y-m-d\TH:i'))),
        get audienceLabel() {
            const m = { student: 'Students', parent: 'Parents / Guardians', staff: 'Staff', alumni: 'Alumni' };
            return m[this.audience] || this.audience;
        },
        get descLen() { return this.description.length; },
    };
}
</script>
@endsection
