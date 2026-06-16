@extends('layouts.app')
@section('page_title', 'Candidates — ' . $vote->name)

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">
<style>
.cand-crop-btn { display:inline-flex; align-items:center; gap:4px; padding:6px 10px; border-radius:8px; border:1px solid #e5e7eb; background:#fff; cursor:pointer; color:#374151; font-size:11.5px; font-weight:500; line-height:1; transition:all .15s; }
.cand-crop-btn:hover { border-color:#059669; color:#059669; background:#ecfdf5; }
.dark .cand-crop-btn { background:#334155; border-color:rgba(255,255,255,.12); color:rgba(255,255,255,.7); }
.dark .cand-crop-btn:hover { border-color:#34d399; color:#34d399; background:rgba(52,211,153,.1); }

/* ── Candidate card hover effects ── */
.cand-card {
    position: relative;
    overflow: hidden;
    transition:
        transform  0.3s cubic-bezier(0.34, 1.3, 0.64, 1),
        box-shadow 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.cand-card::before {
    content: '';
    position: absolute;
    top: 0; left: -80%;
    width: 55%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.07), transparent);
    transform: skewX(-15deg);
    pointer-events: none;
    z-index: 0;
}
.cand-card:hover { transform: translateY(-4px); }
.cand-card:hover::before { animation: cand-shine 0.65s ease-out forwards; }
@keyframes cand-shine { to { left: 140%; } }
.cand-card:hover { box-shadow: 0 20px 40px -10px rgba(0,0,0,0.12), 0 8px 16px -4px rgba(0,0,0,0.06); }
.cand-card.is-winner:hover { box-shadow: 0 20px 40px -10px rgba(245,158,11,0.25), 0 8px 16px -4px rgba(245,158,11,0.12); }

/* Rank ring pulse on winner */
.winner-ring { animation: winner-pulse 2.5s ease-in-out infinite; }
@keyframes winner-pulse {
    0%, 100% { box-shadow: 0 0 0 0 rgba(245,158,11,0.4); }
    50%       { box-shadow: 0 0 0 6px rgba(245,158,11,0); }
}

/* Vote bar */
.vote-bar-track { height: 5px; border-radius: 9999px; background: #f1f5f9; overflow: hidden; }
.vote-bar-fill  { height: 100%; border-radius: 9999px; transition: width 0.8s cubic-bezier(0.4,0,0.2,1); }
</style>
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
<script>
function candidatePhotoUpload() {
    let _cropper     = null;
    let _blobUrl     = null;
    let _previewUrl  = null;
    let _croppedFile = null;
    return {
        photoPreview:  null,
        dragging:      false,
        cropModalOpen: false,
        cropError:     '',

        init() {
            const form = this.$el.closest('form');
            if (!form || form._photoHooked) return;
            form._photoHooked = true;
            form.addEventListener('submit', async (e) => {
                if (!_croppedFile) return;
                e.preventDefault();
                const fd  = new FormData(form);
                fd.set('photo', _croppedFile, 'photo.jpg');
                const btn  = form.querySelector('button[type="submit"]');
                const orig = btn ? btn.innerHTML : null;
                if (btn) { btn.disabled = true; btn.innerHTML = 'Saving…'; }
                try {
                    const res = await fetch(form.action, {
                        method: 'POST', body: fd, credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json, text/html' },
                    });
                    if (res.status === 422) {
                        const data = await res.json().catch(() => ({}));
                        const errs = data.errors ? Object.values(data.errors).flat() : [data.message || 'Validation failed'];
                        alert('Please fix:\n\n• ' + errs.join('\n• '));
                        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
                        return;
                    }
                    if (res.redirected || res.ok) { window.location.href = res.url || form.action; return; }
                    throw new Error('HTTP ' + res.status);
                } catch (err) {
                    console.error(err);
                    alert('Save failed: ' + (err.message || err));
                    if (btn) { btn.disabled = false; btn.innerHTML = orig; }
                }
            });
        },

        clearCrop()    { _croppedFile = null; },
        previewPhoto(e) {
            const file = e.target.files[0];
            if (!file) return;
            this.openCropModal(file);
        },
        handleDrop(e) {
            this.dragging = false;
            const file = e.dataTransfer.files[0];
            if (!file || !file.type.startsWith('image/')) return;
            this.openCropModal(file);
        },
        openCropModal(file) {
            const img = this.$refs.cropImageEl;
            if (!img) return;
            if (_cropper) { _cropper.destroy(); _cropper = null; }
            if (_blobUrl) { URL.revokeObjectURL(_blobUrl); _blobUrl = null; }
            this.cropError = '';
            if (typeof Cropper !== 'function') {
                this.cropError = 'Cropper.js failed to load. Refresh the page.';
                this.cropModalOpen = true;
                return;
            }
            _blobUrl = URL.createObjectURL(file);
            img.src  = _blobUrl;
            const show = () => {
                try {
                    _cropper = new Cropper(img, {
                        aspectRatio: 1, viewMode: 1, dragMode: 'move', autoCropArea: 0.85,
                        guides: true, center: true, highlight: true,
                        cropBoxMovable: true, cropBoxResizable: true, toggleDragModeOnDblclick: false,
                    });
                } catch (err) {
                    this.cropError = err.message || String(err);
                    console.error('[Crop] init failed:', err);
                }
                this.cropModalOpen = true;
            };
            if (typeof img.decode === 'function') {
                img.decode().then(show).catch(err => {
                    this.cropError = 'Could not decode image: ' + (err.message || String(err));
                    this.cropModalOpen = true;
                });
            } else {
                img.onload = () => { img.onload = null; show(); };
                if (img.complete && img.naturalWidth > 0) { img.onload = null; show(); }
            }
        },
        closeCropModal() {
            if (_cropper) { _cropper.destroy(); _cropper = null; }
            if (_blobUrl) { URL.revokeObjectURL(_blobUrl); _blobUrl = null; }
            this.cropModalOpen = false;
            this.cropError = '';
            if (!this.photoPreview) this.$refs.photoInput.value = '';
        },
        rotateCrop(deg) { if (_cropper) _cropper.rotate(deg); },
        zoomCrop(ratio) { if (_cropper) _cropper.zoom(ratio); },
        resetCrop()     { if (_cropper) _cropper.reset(); },
        applyCrop() {
            if (!_cropper) return;
            const canvas = _cropper.getCroppedCanvas({ width: 400, height: 400, imageSmoothingQuality: 'high' });
            if (!canvas) { this.cropError = 'Could not generate cropped canvas.'; return; }
            canvas.toBlob(blob => {
                if (!blob) { this.cropError = 'Could not extract image data. Try a different file.'; return; }
                _croppedFile = new File([blob], 'photo.jpg', { type: 'image/jpeg' });
                if (_previewUrl) URL.revokeObjectURL(_previewUrl);
                _previewUrl = URL.createObjectURL(blob);
                this.photoPreview = _previewUrl;
                this.closeCropModal();
            }, 'image/jpeg', 0.92);
        },
    };
}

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
        query: '', studentId: '', open: false, highlighted: -1, excluded: excluded,
        get suggestions() {
            if (!this.query) return [];
            const q = this.query.toLowerCase();
            return (window._candidateStudents || [])
                .filter(s => !this.excluded.includes(s.id) && s.search.includes(q))
                .slice(0, 8);
        },
        onInput()  { this.studentId = ''; this.highlighted = -1; this.open = this.query.length > 0; },
        select(s)  {
            this.studentId = s.id;
            this.query = s.name + (s.index ? ' (' + s.index + ')' : '') + (s.cls ? ' — ' + s.cls : '');
            this.open = false; this.highlighted = -1;
        },
        clear() {
            this.studentId = ''; this.query = ''; this.open = false; this.highlighted = -1;
            this.$nextTick(() => this.$el.querySelector('input[type=text]')?.focus());
        },
        dropdownClose() { this.open = false; if (!this.studentId) this.query = ''; },
        moveDown() {
            const max = this.suggestions.length - 1;
            if (!this.open && this.query) { this.open = true; return; }
            this.highlighted = this.highlighted < max ? this.highlighted + 1 : 0;
        },
        moveUp()  { const max = this.suggestions.length - 1; this.highlighted = this.highlighted > 0 ? this.highlighted - 1 : max; },
        confirmHighlighted() { if (this.highlighted >= 0 && this.suggestions[this.highlighted]) this.select(this.suggestions[this.highlighted]); },
    };
}
</script>
@endpush

@section('breadcrumb')
    <a href="{{ route('admin.elections.index') }}" class="hover:text-primary-600">Elections</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.elections.show', $vote) }}" class="hover:text-primary-600">{{ $vote->name }}</a>
    <span class="mx-2">/</span>
    <span>Candidates</span>
@endsection

@section('content')
<div class="space-y-6">

    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400">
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
    <div class="rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 px-4 py-3 flex items-start gap-3 text-sm text-amber-800 dark:text-amber-300">
        <svg class="w-5 h-5 flex-shrink-0 mt-0.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
        </svg>
        <span>{{ $errors->first('student_id') }}</span>
    </div>
    @endif

    @include('admin.elections.partials._election-nav')

    @php
        /* Position color palette — assigned in order */
        $_posColors = ['#10b981','#0ea5e9','#6366f1','#f59e0b','#ec4899','#94a3b8'];
        $_posColorMap = [];
        foreach ($positions as $_i => $_p) {
            $_posColorMap[$_p->id] = $_posColors[$_i % count($_posColors)];
        }

        /* Rank candidates within each position by vote count (descending) */
        $_candidateRanks = [];
        $_posVoteTotals  = [];
        foreach ($positions as $_p) {
            $_sorted = $_p->candidates->sortByDesc('results_count')->values();
            $_posVoteTotals[$_p->id] = (int) $_sorted->sum('results_count');
            foreach ($_sorted as $_rank => $_c) {
                $_candidateRanks[$_c->id] = $_rank + 1;
            }
        }
        $_totalVotes = array_sum($_posVoteTotals);
    @endphp

    {{-- ── Position filter tabs ── --}}
    @if($positions->isNotEmpty())
    <div class="flex flex-wrap gap-2 items-center">
        @php $allActive = $filterPositionId === 0; $totalCands = $positions->sum('candidates_count'); @endphp

        {{-- All tab --}}
        <a href="{{ route('admin.elections.candidates.index', $vote) }}"
           class="inline-flex items-center gap-2 text-xs font-bold px-3.5 py-2 rounded-xl border transition-all duration-200"
           style="{{ $allActive
               ? 'background:#1e293b;color:#fff;border-color:transparent;box-shadow:0 3px 10px rgba(30,41,59,0.25)'
               : 'background:#f8fafc;color:#64748b;border-color:#e2e8f0' }}">
            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                      d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
            </svg>
            All
            <span class="text-[10px] font-black px-1.5 py-0.5 rounded-lg"
                  style="{{ $allActive ? 'background:rgba(255,255,255,0.15);color:#fff' : 'background:#e2e8f0;color:#475569' }}">
                {{ $totalCands }}
            </span>
        </a>

        {{-- Per-position tabs --}}
        @foreach($positions as $pos)
        @php
            $posActive = $filterPositionId === $pos->id;
            $posColor  = $_posColorMap[$pos->id];
        @endphp
        <a href="{{ route('admin.elections.candidates.index', [$vote, 'position_id' => $pos->id]) }}"
           class="inline-flex items-center gap-2 text-xs font-bold px-3.5 py-2 rounded-xl border transition-all duration-200"
           style="{{ $posActive
               ? 'background:' . $posColor . ';color:#fff;border-color:transparent;box-shadow:0 3px 12px ' . $posColor . '55'
               : 'background:' . $posColor . '0f;color:' . $posColor . ';border-color:' . $posColor . '30' }}">
            <span class="w-2 h-2 rounded-full flex-shrink-0"
                  style="background:{{ $posActive ? 'rgba(255,255,255,0.7)' : $posColor }}"></span>
            {{ $pos->name }}
            <span class="text-[10px] font-black px-1.5 py-0.5 rounded-lg"
                  style="{{ $posActive
                      ? 'background:rgba(255,255,255,0.2);color:#fff'
                      : 'background:' . $posColor . '22;color:' . $posColor }}">
                {{ $pos->candidates_count }}
            </span>
        </a>
        @endforeach
    </div>
    @endif

    {{-- ── Add candidate ── --}}
    @can('manage_elections')
    @if($vote->is_open)
    <div class="flex items-start gap-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 px-4 py-3">
        <svg class="w-4.5 h-4.5 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
        </svg>
        <p class="text-sm text-amber-700 dark:text-amber-300">
            This election is currently open. Candidates cannot be added, edited, or removed while voting is in progress.
        </p>
    </div>
    @elseif(!$vote->published_at && $positions->isNotEmpty())
    <div x-data="{ open: {{ $errors->has('student_id') ? 'true' : 'false' }}, search: '', positionId: '{{ old('position_form_id', $filterPositionId ?: '') }}', photoName: '' }"
         class="rounded-2xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 overflow-hidden shadow-sm">

        {{-- ── Panel header ── --}}
        <button @click="open = !open" type="button"
                class="w-full flex items-center justify-between px-5 py-4 hover:bg-gray-50 dark:hover:bg-white/[0.03] transition-colors">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                </div>
                <div class="text-left">
                    <p class="text-sm font-semibold text-gray-800 dark:text-white">Add Candidate</p>
                    <p class="text-xs text-gray-400">Nominate a student for a position in this election</p>
                </div>
            </div>
            <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        {{-- ── Expandable form ── --}}
        <div x-show="open" x-collapse x-cloak>
            <div class="border-t border-gray-100 dark:border-white/5 px-5 py-5 space-y-5">

                {{-- Position selector --}}
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                        Position <span class="text-red-500 normal-case font-normal tracking-normal">*</span>
                    </label>
                    <div class="relative">
                        <select x-model="positionId"
                                class="w-full sm:w-72 appearance-none form-input pr-9 text-sm font-medium" required>
                            <option value="">Select a position…</option>
                            @foreach($positions as $pos)
                            <option value="{{ $pos->id }}" {{ $filterPositionId === $pos->id ? 'selected' : '' }}>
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

                {{-- Position-specific forms --}}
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input type="text" x-model="query"
                                       @input="onInput()"
                                       @focus="if(query.length > 0) open = true"
                                       @keydown.escape.prevent="dropdownClose()"
                                       @keydown.arrow-down.prevent="moveDown()"
                                       @keydown.arrow-up.prevent="moveUp()"
                                       @keydown.enter.prevent="confirmHighlighted()"
                                       placeholder="Type name or index number…"
                                       autocomplete="off"
                                       class="form-input w-full text-sm transition-colors"
                                       :class="studentId ? 'border-emerald-400 dark:border-emerald-500 pr-9' : ''"
                                       style="padding-left:2.25rem">
                                <button x-show="studentId" x-cloak type="button" @click="clear()"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded-full text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors"
                                        title="Clear selection">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                            <input type="hidden" name="student_id" :value="studentId">
                            {{-- Suggestions dropdown --}}
                            <div x-show="open" x-cloak class="relative z-50">
                                <div class="absolute top-0 left-0 right-0 bg-white dark:bg-slate-800 border border-gray-200 dark:border-white/10 rounded-xl shadow-xl overflow-hidden">
                                    <div x-show="suggestions.length === 0"
                                         class="px-4 py-3 text-sm text-gray-400 text-center italic">
                                        No matching students
                                    </div>
                                    <div class="max-h-52 overflow-y-auto">
                                        <template x-for="(s, i) in suggestions" :key="s.id">
                                            <button type="button" @click="select(s)"
                                                    class="w-full text-left px-3 py-2.5 transition-colors flex items-center gap-2.5 border-b border-gray-50 dark:border-white/[0.04] last:border-0"
                                                    :class="highlighted === i ? 'bg-primary-50 dark:bg-primary-500/10' : 'hover:bg-gray-50 dark:hover:bg-white/[0.04]'">
                                                <div class="w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center flex-shrink-0 text-xs font-bold text-primary-600 dark:text-primary-300"
                                                     x-text="s.name.charAt(0).toUpperCase()"></div>
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="s.name"></p>
                                                    <p class="text-xs text-gray-400 truncate">
                                                        <span x-show="s.index" x-text="s.index + (s.cls ? ' · ' : '')"></span><span x-show="s.cls" x-text="s.cls"></span>
                                                    </p>
                                                </div>
                                                <svg class="w-4 h-4 text-primary-400 flex-shrink-0 opacity-0 transition-opacity"
                                                     :class="highlighted === i ? 'opacity-100' : ''"
                                                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <p class="text-[11px] transition-colors" :class="studentId ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400'">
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

                        {{-- Photo upload with crop --}}
                        <div x-data="candidatePhotoUpload()" class="space-y-1.5">
                            <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                                Candidate Photo <span class="font-normal normal-case text-gray-400 tracking-normal">(optional)</span>
                            </label>

                            {{-- Upload / drag zone --}}
                            <div @click="$refs.photoInput.click()"
                                 @dragover.prevent="dragging = true"
                                 @dragleave.prevent="dragging = false"
                                 @drop.prevent="handleDrop($event)"
                                 class="flex items-center gap-4 w-full px-4 py-3 rounded-xl border-2 border-dashed cursor-pointer transition-all"
                                 :class="dragging ? 'border-primary-400 bg-primary-50 dark:bg-primary-500/10'
                                     : photoPreview ? 'border-primary-400 bg-primary-50 dark:bg-primary-500/10'
                                     : 'border-gray-200 dark:border-white/10 hover:border-primary-300 bg-gray-50 dark:bg-white/[0.02]'">
                                <template x-if="photoPreview">
                                    <img :src="photoPreview" class="w-12 h-12 rounded-lg object-cover shadow-sm flex-shrink-0">
                                </template>
                                <template x-if="!photoPreview">
                                    <div class="w-12 h-12 rounded-lg bg-gray-200 dark:bg-white/10 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                  d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                    </div>
                                </template>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium"
                                       :class="photoPreview ? 'text-primary-700 dark:text-primary-300' : 'text-gray-500 dark:text-gray-400'">
                                        <span x-show="!photoPreview">Click or drag to upload &amp; crop</span>
                                        <span x-show="photoPreview" x-cloak>Photo ready — click to change</span>
                                    </p>
                                    <p class="text-xs text-gray-400 mt-0.5">JPG or PNG · cropped to 1:1 square</p>
                                </div>
                                <svg x-show="photoPreview" x-cloak class="w-4 h-4 text-primary-500 flex-shrink-0"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>

                            <input type="file" x-ref="photoInput" accept="image/*" class="hidden" @change="previewPhoto($event)">

                            <button x-show="photoPreview" x-cloak type="button"
                                    @click="photoPreview = null; clearCrop(); $refs.photoInput.value = ''"
                                    class="text-[11px] text-red-500 hover:text-red-700 transition-colors flex items-center gap-1 mt-1">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                Remove photo
                            </button>

                            {{-- ── Crop Modal (visibility:hidden keeps img measurable for Cropper.js) ── --}}
                            <div @keydown.escape.window="closeCropModal()"
                                 style="position:fixed;inset:0;z-index:9999;opacity:0;visibility:hidden;pointer-events:none;transition:opacity .15s,visibility .15s"
                                 :style="cropModalOpen ? {opacity:'1',visibility:'visible',pointerEvents:'auto'} : {opacity:'0',visibility:'hidden',pointerEvents:'none'}">
                                <div style="position:absolute;inset:0;background:rgba(0,0,0,0.75)" @click="closeCropModal()"></div>
                                <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:16px;pointer-events:none">
                                <div style="border-radius:20px;width:100%;max-width:520px;max-height:90vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 32px 96px rgba(0,0,0,0.5);pointer-events:auto"
                                     class="bg-white dark:bg-slate-800" @click.stop>

                                    {{-- Header --}}
                                    <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #f3f4f6;flex-shrink:0" class="dark:border-white/8">
                                        <div style="display:flex;align-items:center;gap:10px">
                                            <div style="width:36px;height:36px;border-radius:10px;background:#ecfdf5;display:flex;align-items:center;justify-content:center;flex-shrink:0" class="dark:bg-emerald-500/20">
                                                <svg style="width:18px;height:18px" fill="none" viewBox="0 0 24 24" stroke="#059669" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <p style="font-size:14px;font-weight:700;color:#111827;line-height:1.3" class="dark:text-white">Crop Candidate Photo</p>
                                                <p style="font-size:11px;color:#9ca3af;margin-top:1px">Drag to reposition · scroll to zoom · 1:1 ratio</p>
                                            </div>
                                        </div>
                                        <button type="button" @click="closeCropModal()"
                                                style="width:30px;height:30px;border-radius:8px;border:none;background:#f1f5f9;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:20px;line-height:1;flex-shrink:0"
                                                class="dark:bg-white/10 dark:text-gray-400">&times;</button>
                                    </div>

                                    {{-- Error banner --}}
                                    <div x-show="cropError"
                                         style="padding:8px 16px;background:#fef2f2;color:#dc2626;font-size:11px;border-bottom:1px solid #fecaca;flex-shrink:0"
                                         x-text="'⚠ ' + cropError"></div>

                                    {{-- Crop workspace --}}
                                    <div style="background:#0f172a;padding:0;overflow:hidden;flex-shrink:0">
                                        <div style="height:320px;width:100%;position:relative;overflow:hidden">
                                            <img x-ref="cropImageEl" style="display:block;max-width:100%" alt="">
                                        </div>
                                    </div>

                                    {{-- Toolbar --}}
                                    <div style="padding:10px 16px;display:flex;align-items:center;justify-content:center;gap:5px;border-top:1px solid #f3f4f6;background:#f8fafc;flex-shrink:0" class="dark:bg-slate-900/40 dark:border-white/6">
                                        <button type="button" @click="rotateCrop(-90)" class="cand-crop-btn">
                                            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9"/></svg>
                                            ↺&nbsp;90°
                                        </button>
                                        <button type="button" @click="rotateCrop(90)" class="cand-crop-btn">
                                            ↻&nbsp;90°
                                            <svg style="width:14px;height:14px;transform:scaleX(-1)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9"/></svg>
                                        </button>
                                        <span style="width:1px;height:22px;background:#e5e7eb;display:inline-block;margin:0 3px" class="dark:bg-white/10"></span>
                                        <button type="button" @click="zoomCrop(-0.15)" class="cand-crop-btn" title="Zoom out">
                                            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM13 10H7"/></svg>
                                        </button>
                                        <button type="button" @click="zoomCrop(0.15)" class="cand-crop-btn" title="Zoom in">
                                            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                                        </button>
                                        <span style="width:1px;height:22px;background:#e5e7eb;display:inline-block;margin:0 3px" class="dark:bg-white/10"></span>
                                        <button type="button" @click="resetCrop()" class="cand-crop-btn">
                                            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                            Reset
                                        </button>
                                    </div>

                                    {{-- Actions --}}
                                    <div style="padding:14px 20px;display:flex;align-items:center;justify-content:flex-end;gap:10px;border-top:1px solid #e5e7eb;flex-shrink:0" class="dark:border-white/8">
                                        <button type="button" @click="closeCropModal()" class="btn-secondary">Cancel</button>
                                        <button type="button" @click="applyCrop()" class="btn-primary inline-flex items-center gap-2">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            Crop &amp; Save
                                        </button>
                                    </div>
                                </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Manifesto --}}
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                            Manifesto / Statement <span class="font-normal normal-case text-gray-400 tracking-normal">(optional)</span>
                        </label>
                        <textarea name="manifesto" rows="3" maxlength="1000"
                                  class="form-input w-full text-sm resize-none"
                                  placeholder="Candidate's campaign statement or manifesto…"></textarea>
                    </div>

                    {{-- Q&A --}}
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                            Q&amp;A <span class="font-normal normal-case text-gray-400 tracking-normal">(optional — up to 3 pairs)</span>
                        </label>
                        @foreach([0,1,2] as $qi)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <input type="text" name="manifesto_qa[{{ $qi }}][question]"
                                   class="form-input text-sm"
                                   placeholder="Question {{ $qi + 1 }}…" maxlength="200">
                            <input type="text" name="manifesto_qa[{{ $qi }}][answer]"
                                   class="form-input text-sm"
                                   placeholder="Answer {{ $qi + 1 }}…" maxlength="500">
                        </div>
                        @endforeach
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center justify-end gap-3 pt-1 border-t border-gray-100 dark:border-white/5">
                        <button type="button" @click="open = false; search = ''; photoName = ''"
                                class="btn-secondary text-sm">
                            Cancel
                        </button>
                        <button type="submit" class="btn-primary text-sm flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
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
    @endcan

    {{-- ── CSV Bulk Import ── --}}
    @can('manage_elections')
    @if(!$vote->is_open && !$vote->published_at && $positions->isNotEmpty())
    <div x-data="{ open: {{ $errors->has('csv') ? 'true' : 'false' }} }"
         class="rounded-2xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 overflow-hidden shadow-sm">

        <button @click="open = !open" type="button"
                class="w-full flex items-center justify-between px-5 py-4 hover:bg-gray-50 dark:hover:bg-white/[0.03] transition-colors">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-500/10 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-sky-600 dark:text-sky-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                </div>
                <div class="text-left">
                    <p class="text-sm font-semibold text-gray-800 dark:text-white">Bulk Import via CSV</p>
                    <p class="text-xs text-gray-400">Upload a CSV to add multiple candidates at once</p>
                </div>
            </div>
            <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        <div x-show="open" x-collapse x-cloak>
            <div class="border-t border-gray-100 dark:border-white/5 px-5 py-5">
                <form method="POST"
                      action="{{ route('admin.elections.candidates.import', $vote) }}"
                      enctype="multipart/form-data"
                      class="space-y-4">
                    @csrf
                    @if($errors->has('csv'))
                    <div class="rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-3 py-2 text-xs text-red-700 dark:text-red-400">
                        {{ $errors->first('csv') }}
                    </div>
                    @endif

                    <div class="rounded-xl bg-sky-50 dark:bg-sky-900/20 border border-sky-200 dark:border-sky-800/50 px-4 py-3 text-xs text-sky-700 dark:text-sky-400 space-y-1">
                        <p class="font-semibold">CSV format:</p>
                        <p><code class="font-mono">student_id, position_id, manifesto (optional)</code></p>
                        <p class="text-sky-600 dark:text-sky-500">Header row is skipped automatically. Duplicates and not-found students are skipped with a warning.</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                            CSV File <span class="text-red-500 normal-case font-normal tracking-normal">*</span>
                        </label>
                        <input type="file" name="csv" accept=".csv,text/csv"
                               class="form-input w-full text-sm" required>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-1 border-t border-gray-100 dark:border-white/5">
                        <button type="button" @click="open = false" class="btn-secondary text-sm">Cancel</button>
                        <button type="submit" class="btn-primary text-sm flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                            </svg>
                            Import Candidates
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
    @endcan

    {{-- ── Stats strip ── --}}
    @php
        $displayed = $positions->flatMap(function ($pos) use ($filterPositionId) {
            return $filterPositionId && $filterPositionId !== $pos->id
                ? collect()
                : $pos->candidates->map(fn($c) => ['position' => $pos, 'candidate' => $c]);
        });
    @endphp
    @if($displayed->isNotEmpty())
    <div class="flex flex-wrap gap-4 text-sm text-gray-500 dark:text-gray-400 px-1">
        <span>
            <strong class="text-gray-800 dark:text-white">{{ $displayed->count() }}</strong>
            {{ Str::plural('candidate', $displayed->count()) }}
        </span>
        @if($_totalVotes > 0)
        <span class="text-emerald-600 dark:text-emerald-400 font-medium">
            ✓ {{ number_format($_totalVotes) }} total {{ Str::plural('vote', $_totalVotes) }} cast
        </span>
        @endif
        @if($vote->published_at)
        <span class="inline-flex items-center gap-1 text-indigo-600 dark:text-indigo-400 font-medium">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            Results published
        </span>
        @endif
    </div>
    @endif

    {{-- ── Candidate cards ── --}}
    @if($displayed->isNotEmpty())
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        @foreach($displayed as $item)
        @php
            $candidate = $item['candidate'];
            $pos       = $item['position'];
            $posColor  = $_posColorMap[$pos->id] ?? '#94a3b8';
            $rank      = $_candidateRanks[$candidate->id] ?? 99;
            $posTotal  = $_posVoteTotals[$pos->id] ?? 0;
            $votes     = (int)($candidate->results_count ?? 0);
            $sharePct  = $posTotal > 0 ? round($votes / $posTotal * 100) : 0;
            $isWinner  = $vote->published_at && $rank === 1 && $votes > 0;

            $rankStyle = match(true) {
                $rank === 1 => 'background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#fff',
                $rank === 2 => 'background:linear-gradient(135deg,#94a3b8,#cbd5e1);color:#fff',
                $rank === 3 => 'background:linear-gradient(135deg,#b45309,#d97706);color:#fff',
                default     => 'background:' . $posColor . ';color:#fff;opacity:0.8',
            };
            $ringStyle = match(true) {
                $isWinner  => 'background:linear-gradient(135deg,#f59e0b,#fbbf24)',
                $rank === 2 && $votes > 0 => 'background:linear-gradient(135deg,#94a3b8,#cbd5e1)',
                $rank === 3 && $votes > 0 => 'background:linear-gradient(135deg,#b45309,#d97706)',
                default    => 'background:#e5e7eb',
            };
            $barStyle = match(true) {
                $isWinner  => 'background:linear-gradient(to right,#f59e0b,#fbbf24)',
                $rank === 2 && $votes > 0 => 'background:linear-gradient(to right,#94a3b8,#cbd5e1)',
                default    => 'background:linear-gradient(to right,' . $posColor . ',' . $posColor . 'aa)',
            };
            $initials  = collect(explode(' ', $candidate->student?->full_name ?? '?'))
                ->map(fn($w) => strtoupper(substr($w, 0, 1)))->filter()->take(2)->implode('');
        @endphp

        <div x-data="{ editing: false }"
             class="cand-card {{ $isWinner ? 'is-winner' : '' }} bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden shadow-sm">

            {{-- Colored position header --}}
            <div class="flex items-center justify-between px-4 py-2.5 relative z-10"
                 style="background:{{ $posColor }}14; border-bottom: 2px solid {{ $posColor }}30">
                <div class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full flex-shrink-0" style="background:{{ $posColor }}"></span>
                    <span class="text-[10px] font-bold uppercase tracking-widest truncate"
                          style="color:{{ $posColor }}">{{ $pos->name }}</span>
                </div>
                @if($votes > 0)
                <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full flex-shrink-0"
                      style="{{ $isWinner ? 'background:#fef3c7;color:#d97706' : 'background:#f0fdf4;color:#15803d' }}">
                    {{ $votes }} {{ Str::plural('vote', $votes) }}
                </span>
                @endif
            </div>

            {{-- Winner ribbon --}}
            @if($isWinner)
            <div class="flex items-center justify-center gap-1 py-1 text-[10px] font-bold tracking-widest uppercase"
                 style="background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#fff">
                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                Winner
            </div>
            @endif

            {{-- Photo + rank badge --}}
            <div class="pt-5 pb-3 px-4 text-center relative z-10">
                <div class="relative inline-block mb-3">
                    {{-- Ring --}}
                    <div class="rounded-full p-0.5 {{ $isWinner ? 'winner-ring' : '' }}"
                         style="{{ $ringStyle }}">
                        @if($candidate->photo)
                        <img src="{{ asset('storage/' . $candidate->photo) }}"
                             class="w-18 h-18 rounded-full object-cover block"
                             style="width:72px;height:72px;border:2px solid #fff" alt="">
                        @else
                        <div class="rounded-full flex items-center justify-center font-bold text-xl"
                             style="width:72px;height:72px;border:2px solid #fff;background:{{ $posColor }}22;color:{{ $posColor }}">
                            {{ $initials }}
                        </div>
                        @endif
                    </div>
                    {{-- Rank badge --}}
                    <span class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-black shadow-md"
                          style="{{ $rankStyle }}">
                        {{ $rank }}
                    </span>
                </div>

                <p class="font-bold text-gray-900 dark:text-white text-sm leading-tight">
                    {{ $candidate->student?->full_name ?? 'Unknown' }}
                </p>
                @if($candidate->student?->class?->name)
                <p class="text-xs text-gray-400 mt-0.5">{{ $candidate->student->class->name }}</p>
                @endif

                {{-- Vote share bar --}}
                @if($posTotal > 0)
                <div class="mt-3 space-y-1">
                    <div class="vote-bar-track">
                        <div class="vote-bar-fill" style="{{ $barStyle }};width:{{ $sharePct }}%"></div>
                    </div>
                    <p class="text-[10px] font-semibold" style="color:{{ $posColor }}">
                        {{ $sharePct }}% of votes
                    </p>
                </div>
                @endif

                @if($candidate->manifesto)
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2.5 line-clamp-2 text-left leading-relaxed">
                    {{ $candidate->manifesto }}
                </p>
                @endif
            </div>

            {{-- Edit form --}}
            <div x-show="editing" x-cloak x-collapse
                 class="px-4 pb-4 border-t border-gray-100 dark:border-white/5 pt-3 space-y-2.5 relative z-10">
                <form method="POST"
                      action="{{ route('admin.elections.candidates.update', $candidate) }}"
                      enctype="multipart/form-data"
                      class="space-y-2.5">
                    @csrf @method('PUT')
                    <div>
                        <label class="form-label" style="font-size:10px;">Manifesto</label>
                        <textarea name="manifesto" rows="3" maxlength="1000"
                                  class="form-input w-full text-xs resize-none">{{ $candidate->manifesto }}</textarea>
                    </div>
                    <div>
                        <label class="form-label" style="font-size:10px;">Q&amp;A</label>
                        @php $qa = $candidate->manifesto_qa ?? []; @endphp
                        @foreach([0,1,2] as $qi)
                        @php $pair = $qa[$qi] ?? []; @endphp
                        <div class="grid grid-cols-2 gap-1 mb-1">
                            <input type="text" name="manifesto_qa[{{ $qi }}][question]"
                                   value="{{ $pair['question'] ?? '' }}"
                                   class="form-input text-xs" placeholder="Q{{ $qi+1 }}…" maxlength="200">
                            <input type="text" name="manifesto_qa[{{ $qi }}][answer]"
                                   value="{{ $pair['answer'] ?? '' }}"
                                   class="form-input text-xs" placeholder="A{{ $qi+1 }}…" maxlength="500">
                        </div>
                        @endforeach
                    </div>
                    <div>
                        <label class="form-label" style="font-size:10px;">Photo</label>
                        <input type="file" name="photo" accept="image/*" class="form-input w-full text-xs">
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="editing = false" class="btn-secondary text-xs flex-1">Cancel</button>
                        <button type="submit" class="btn-primary text-xs flex-1">Save</button>
                    </div>
                </form>
            </div>

            {{-- Actions --}}
            @can('manage_elections')
            @if(!$vote->is_open && !$vote->published_at)
            <div class="px-3 py-2 border-t border-gray-100 dark:border-white/5 flex items-center justify-end gap-1 relative z-10">
                <button @click="editing = !editing"
                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg transition-colors"
                        :class="editing
                            ? 'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10'
                            : 'text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 hover:bg-gray-100 dark:hover:bg-white/10'"
                        :title="editing ? 'Cancel edit' : 'Edit candidate'">
                    <svg x-show="!editing" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <svg x-show="editing" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
                @if($candidate->results_count === 0)
                <form method="POST" action="{{ route('admin.elections.candidates.destroy', $candidate) }}">
                    @csrf @method('DELETE')
                    <button type="button"
                            data-name="{{ $candidate->student?->full_name }}"
                            onclick="swalSubmit(this, 'Remove Candidate', 'Remove ' + this.dataset.name + ' from this election?', 'Yes, Remove')"
                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                                   text-red-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors"
                            title="Remove candidate">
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
            @endif
            @endcan

        </div>
        @endforeach
    </div>
    @elseif($positions->isEmpty())
    <div class="rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 text-center py-14">
        <p class="text-sm text-gray-400 mb-3">No positions yet.</p>
        <a href="{{ route('admin.elections.positions.index', $vote) }}" class="btn-primary text-sm">
            Add Positions First
        </a>
    </div>
    @else
    <div class="rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 text-center py-14">
        <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>
        <p class="text-sm text-gray-400">No candidates yet for this {{ $filterPositionId ? 'position' : 'election' }}.</p>
    </div>
    @endif

</div>
@endsection
