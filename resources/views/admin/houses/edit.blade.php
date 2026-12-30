@extends('layouts.app')
@section('page_title', 'Edit House')

@section('breadcrumb')
    <a href="{{ route('admin.houses.index') }}" class="hover:text-emerald-600">Houses</a>
    <span class="mx-2 text-gray-400">/</span>
    <a href="{{ route('admin.houses.show', $house) }}" class="hover:text-emerald-600">{{ $house->name }}</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Edit</span>
@endsection

@section('content')
@php
    $school       = current_school();
    $schoolGender = $school->school_gender ?? 'mixed';

    $genderOptions = match($schoolGender) {
        'male'   => ['male'   => 'Male'],
        'female' => ['female' => 'Female'],
        default  => ['male' => 'Male', 'female' => 'Female', 'mixed' => 'Mixed'],
    };

    // Senior house staff may only set genders they oversee; always keep the
    // house's current gender available so the form never loses its value.
    if (!empty($allowedGenders)) {
        $genderOptions = array_intersect_key($genderOptions, array_flip(array_unique([...$allowedGenders, $house->gender])));
    }

    $currentHex    = old('color_id') ? ($colors->firstWhere('id', old('color_id'))?->hex_code ?? '#6366f1') : ($house->color?->hex_code ?? '#6366f1');
    $currentColorId = (string) old('color_id', $house->color_id ?? '');
    if (old('custom_color_hex')) { $currentColorId = 'custom'; $currentHex = old('custom_color_hex'); }
    $enrolled      = (int) ($house->current_count ?? 0);
    $pct           = $house->capacity > 0 ? (int) round(($enrolled / $house->capacity) * 100) : 0;
    $available     = max(0, $house->capacity - $enrolled);
@endphp

<div x-data="editHouse()" class="max-w-5xl space-y-6">

    {{-- ── Page header ─────────────────────────────────────────────── --}}
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center font-bold text-white text-lg shadow-sm shrink-0"
             :style="'background-color:' + selectedHex">
            <span x-text="houseName ? houseName.trim().charAt(0).toUpperCase() : '?'"></span>
        </div>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Edit House</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5" x-text="houseName || 'Unnamed House'"></p>
        </div>
    </div>

    {{-- ── Validation errors ────────────────────────────────────────── --}}
    @if($errors->any())
    <div class="bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 text-red-700 dark:text-red-400 px-4 py-3 rounded-2xl text-sm space-y-0.5">
        @foreach($errors->all() as $e)<p>· {{ $e }}</p>@endforeach
    </div>
    @endif

    {{-- ── Two-column layout ───────────────────────────────────────── --}}
    <form method="POST" action="{{ route('admin.houses.update', $house) }}">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- ── LEFT: form fields (2/3 width) ────────────────────── --}}
            <div class="lg:col-span-2 space-y-5">

                {{-- Basic details card --}}
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-6 space-y-5">
                    <h2 class="text-sm font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wide flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        House Details
                    </h2>

                    {{-- House name --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                            House Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" required
                               x-model="houseName"
                               value="{{ old('name', $house->name) }}"
                               placeholder="e.g. Asante House"
                               class="w-full px-4 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-700 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-400 transition-all">
                    </div>

                    {{-- Gender --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                            Gender <span class="text-red-500">*</span>
                            @if($schoolGender !== 'mixed')
                            <span class="text-gray-400 font-normal">({{ ucfirst($schoolGender) }}-only)</span>
                            @endif
                        </label>
                        <div class="flex gap-2">
                            @foreach($genderOptions as $val => $label)
                            <label class="flex-1 cursor-pointer">
                                <input type="radio" name="gender" value="{{ $val }}"
                                       {{ old('gender', $house->gender) === $val ? 'checked' : '' }}
                                       class="sr-only peer">
                                <span class="flex items-center justify-center py-2.5 text-xs font-semibold rounded-xl border transition-all
                                    peer-checked:bg-emerald-50 dark:peer-checked:bg-emerald-500/15 peer-checked:border-emerald-400 dark:peer-checked:border-emerald-500 peer-checked:text-emerald-700 dark:peer-checked:text-emerald-400
                                    border-gray-200 dark:border-white/10 text-gray-500 dark:text-gray-400 hover:border-gray-300 dark:hover:border-white/20">
                                    {{ $label }}
                                </span>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Capacity + House Number --}}
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                Capacity <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="capacity" required min="1"
                                   x-model.number="capacity"
                                   value="{{ old('capacity', $house->capacity) }}"
                                   class="w-full px-4 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400 transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">House Number</label>
                            <input type="number" name="house_number" min="1"
                                   value="{{ old('house_number', $house->house_number) }}"
                                   placeholder="Optional"
                                   class="w-full px-4 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-700 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-400 transition-all">
                        </div>
                    </div>
                </div>

                {{-- Colour picker card --}}
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-6 space-y-4">
                    <h2 class="text-sm font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wide flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                        </svg>
                        House Colour
                    </h2>

                    <input type="hidden" name="color_id" :value="selectedColorId === 'custom' ? '' : selectedColorId">
                    <input type="hidden" name="custom_color_hex" :value="selectedColorId === 'custom' ? customHex : ''">

                    <div class="flex flex-wrap gap-3">
                        {{-- No colour option --}}
                        <button type="button"
                                @click="selectedColorId = ''; selectedHex = '#6366f1'"
                                :class="selectedColorId === '' ? 'ring-2 ring-offset-2 ring-gray-400 dark:ring-offset-slate-800' : 'hover:scale-110'"
                                class="w-9 h-9 rounded-full border-2 border-dashed border-gray-300 dark:border-white/20 bg-gray-100 dark:bg-white/5 flex items-center justify-center transition-all"
                                title="No colour">
                            <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>

                        @foreach($colors as $color)
                        <button type="button"
                                @click="selectedColorId = '{{ $color->id }}'; selectedHex = '{{ $color->hex_code }}'"
                                :class="selectedColorId !== '{{ $color->id }}' ? 'hover:scale-110' : ''"
                                :style="{ backgroundColor: '{{ $color->hex_code }}', outline: selectedColorId === '{{ $color->id }}' ? '2px solid {{ $color->hex_code }}' : 'none', outlineOffset: '2px' }"
                                class="w-9 h-9 rounded-full border-2 border-white dark:border-slate-700 shadow-sm transition-all"
                                title="{{ $color->name }}">
                        </button>
                        @endforeach
                        @include('admin.houses._custom-colour')
                    </div>

                    <div x-show="selectedColorId === 'custom'" x-cloak>
                        <input type="text" name="custom_color_name" x-model="customName" maxlength="30"
                               placeholder="Name this colour (e.g. Gold, Wine)"
                               class="w-full px-4 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-700 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    </div>

                    <p class="text-xs text-gray-400 dark:text-gray-500">
                        Selected: <span class="font-medium text-gray-600 dark:text-gray-300" x-text="getColorName()"></span>
                    </p>
                </div>

                {{-- House Master card --}}
                @if($masterOptions->isNotEmpty())
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-6 space-y-3">
                    <h2 class="text-sm font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wide flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        House Master
                    </h2>
                    <p class="text-xs text-gray-400 dark:text-gray-500">Designate a lead staff member responsible for this house.</p>
                    @include('admin.partials.staff-picker', ['name' => 'house_master_id', 'options' => $masterOptions, 'value' => old('house_master_id', $house->house_master_id ?? ''), 'placeholder' => 'Search staff by name, staff no. or department…'])
                    @if($house->houseMaster)
                    <p class="text-xs text-gray-400 dark:text-gray-500">
                        Current: <span class="font-semibold text-gray-600 dark:text-gray-300">{{ $house->houseMaster->full_name }}</span>
                    </p>
                    @endif
                </div>
                @endif

                {{-- Status card --}}
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-6">
                    <h2 class="text-sm font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wide flex items-center gap-2 mb-4">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Status
                    </h2>
                    <label class="flex items-start gap-4 cursor-pointer group">
                        <div class="relative mt-0.5 shrink-0">
                            <input type="checkbox" name="is_closed" value="1"
                                   x-model="isClosed"
                                   {{ old('is_closed', $house->is_closed) ? 'checked' : '' }}
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 dark:bg-white/10 peer-checked:bg-red-500 rounded-full transition-colors duration-200"></div>
                            <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow transition-transform duration-200 peer-checked:translate-x-5"></div>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-gray-800 dark:text-gray-200"
                               x-text="isClosed ? 'House is Closed' : 'House is Open'"></p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Closed houses are excluded from automatic student assignment.
                            </p>
                        </div>
                    </label>
                </div>

                {{-- Form actions --}}
                <div class="flex items-center justify-between gap-3 pt-1">
                    <a href="{{ route('admin.houses.show', $house) }}"
                       class="btn-secondary inline-flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        Cancel
                    </a>
                    <button type="submit" class="btn-primary inline-flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        Save Changes
                    </button>
                </div>
            </div>

            {{-- ── RIGHT: live preview + stats (1/3 width) ───────────── --}}
            <div class="space-y-4">

                {{-- Live preview card --}}
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
                    <div class="h-1.5 w-full transition-all duration-300" :style="'background-color:' + selectedHex"></div>
                    <div class="p-5 space-y-4">
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wide">Live Preview</p>

                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center font-bold text-white text-lg shadow-sm transition-all duration-300"
                                 :style="'background-color:' + selectedHex">
                                <span x-text="houseName ? houseName.trim().charAt(0).toUpperCase() : '?'"></span>
                            </div>
                            <div>
                                <p class="font-bold text-gray-900 dark:text-white" x-text="houseName || 'House Name'"></p>
                                <div class="flex items-center gap-1 mt-0.5">
                                    <span x-show="isClosed" class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>Closed
                                    </span>
                                    <span x-show="!isClosed" class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Open
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="text-gray-500 dark:text-gray-400">
                                    <span class="font-bold text-gray-700 dark:text-gray-200">{{ $enrolled }}</span>
                                    / <span x-text="capacity || '—'"></span> students
                                </span>
                                <span class="font-bold text-gray-600 dark:text-gray-300" x-text="previewPct() + '%'"></span>
                            </div>
                            <div class="w-full h-2 bg-gray-100 dark:bg-white/8 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500"
                                     :style="'width:' + Math.min(100, previewPct()) + '%;background-color:' + barColor()"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Current stats card --}}
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-5 space-y-3">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wide">Current Stats</p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach([
                            ['label' => 'Enrolled',  'value' => $enrolled,             'color' => 'text-emerald-600 dark:text-emerald-400'],
                            ['label' => 'Available', 'value' => $available,             'color' => 'text-sky-600 dark:text-sky-400'],
                            ['label' => 'Fill %',    'value' => $pct.'%',              'color' => $pct >= 90 ? 'text-red-500' : 'text-amber-500'],
                        ] as $s)
                        <div class="text-center bg-gray-50 dark:bg-white/5 rounded-xl py-3">
                            <p class="text-lg font-bold {{ $s['color'] }} leading-tight">{{ $s['value'] }}</p>
                            <p class="text-[10px] text-gray-400 mt-0.5">{{ $s['label'] }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Colour label --}}
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm px-5 py-4 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg shadow-sm transition-all duration-300 shrink-0"
                         :style="'background-color:' + selectedHex"></div>
                    <div>
                        <p class="text-xs font-semibold text-gray-700 dark:text-gray-200" x-text="getColorName() || 'No colour'"></p>
                        <p class="text-[10px] text-gray-400 font-mono" x-text="selectedColorId ? selectedHex : '—'"></p>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

<script>
function editHouse() {
    const colorMap = @json($colors->mapWithKeys(fn($c) => [$c->id => ['name' => $c->name, 'hex' => $c->hex_code]]));

    return {
        houseName:       {{ Js::from(old('name', $house->name)) }},
        selectedColorId: {{ Js::from($currentColorId) }},
        selectedHex:     {{ Js::from($currentHex) }},
        customHex:       {{ Js::from(old('custom_color_hex', '#0f766e')) }},
        customName:      {{ Js::from(old('custom_color_name', '')) }},
        capacity:        {{ (int) old('capacity', $house->capacity) }},
        isClosed:        {{ $house->is_closed ? 'true' : 'false' }},
        enrolledCount:   {{ $enrolled }},

        getColorName() {
            if (!this.selectedColorId) return 'No colour';
            if (this.selectedColorId === 'custom') return this.customName || ('Custom ' + this.customHex.toUpperCase());
            return colorMap[this.selectedColorId]?.name ?? '';
        },

        previewPct() {
            if (!this.capacity || this.capacity <= 0) return 0;
            return Math.round((this.enrolledCount / this.capacity) * 100);
        },

        barColor() {
            const p = this.previewPct();
            if (p >= 100) return '#ef4444';
            if (p >= 90)  return '#f97316';
            if (p >= 70)  return '#f59e0b';
            return '#10b981';
        },
    };
}
</script>
@endsection
