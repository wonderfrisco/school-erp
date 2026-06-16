@extends('layouts.app')

@section('title', 'Awards & Achievements')

@section('content')
<div class="page-header">
    <div class="flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-amber-100 dark:bg-amber-500/20 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-amber-600 dark:text-amber-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">Awards &amp; Achievements</h1>
            <p class="page-subtitle">Recognise student excellence across all disciplines</p>
        </div>
    </div>
    @can('manage_awards')
    <button onclick="openAwardDrawer()" class="btn-primary flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Add Award
    </button>
    @endcan
</div>

{{-- Flash messages --}}
@if(session('success'))
<div class="alert alert-success mb-4">{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="alert alert-error mb-4">{{ session('error') }}</div>
@endif

{{-- Stat strip --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <div class="stat-icon bg-amber-50 text-amber-600 dark:bg-amber-500/20 dark:text-amber-300">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
            </svg>
        </div>
        <div>
            <div class="stat-label">Total Awards</div>
            <div class="stat-value">{{ number_format($stats['total']) }}</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon bg-blue-50 text-blue-600 dark:bg-blue-500/20 dark:text-blue-300">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
        </div>
        <div>
            <div class="stat-label">Academic</div>
            <div class="stat-value">{{ number_format($stats['academic']) }}</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon bg-emerald-50 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-300">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
        </div>
        <div>
            <div class="stat-label">Sports</div>
            <div class="stat-value">{{ number_format($stats['sports']) }}</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon bg-purple-50 text-purple-600 dark:bg-purple-500/20 dark:text-purple-300">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
        </div>
        <div>
            <div class="stat-label">Students Recognised</div>
            <div class="stat-value">{{ number_format($stats['students']) }}</div>
        </div>
    </div>
</div>

{{-- Filter bar --}}
<div class="card mb-4">
    <form method="GET" id="award-filter-form"
          x-data="{
            q: '{{ addslashes(request('search', '')) }}',
            sid: '{{ request('student_id', '') }}',
            open: false,
            students: {{ $studentsJson }},
            get filtered() {
                if (!this.q || this.q.length < 1) return [];
                const s = this.q.toLowerCase();
                return this.students.filter(st => st.name.toLowerCase().includes(s) || st.index.toLowerCase().includes(s)).slice(0, 10);
            },
            pick(st) { this.q = st.name; this.sid = st.id; this.open = false; this.$nextTick(() => window._awf()); },
            clear() { this.q = ''; this.sid = ''; this.$refs.searchInput.focus(); this.$nextTick(() => window._awf()); }
          }"
          @click.outside="open=false"
          class="flex flex-wrap gap-3 items-center p-4">

        <input type="hidden" name="student_id" :value="sid">

        {{-- Student search --}}
        <div class="relative flex-1 min-w-[200px]">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </div>
            <input type="text" name="search" x-model="q" x-ref="searchInput"
                   @focus="open=true"
                   @input="open=true; sid=''; clearTimeout(window._awfT); window._awfT=setTimeout(()=>window._awf(),400)"
                   placeholder="Search student by name or index…"
                   class="form-input w-full text-sm" style="padding-left:2.25rem;padding-right:2rem" autocomplete="off">
            <button type="button" x-show="q" @click="clear()"
                    class="absolute inset-y-0 right-0 pr-2 flex items-center text-gray-400 hover:text-gray-600">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
            <div x-show="open && filtered.length > 0" x-cloak
                 class="absolute left-0 top-full mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg z-50 py-1 max-h-56 overflow-y-auto">
                <template x-for="st in filtered" :key="st.id">
                    <button type="button" @click="pick(st)"
                            class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 flex justify-between items-center">
                        <span class="font-medium text-gray-900 dark:text-gray-100" x-text="st.name"></span>
                        <span class="text-xs text-gray-400" x-text="st.class || st.index"></span>
                    </button>
                </template>
            </div>
        </div>

        <select name="category" onchange="window._awf()"
                class="form-select text-sm flex-shrink-0 w-40">
            <option value="">All Categories</option>
            @foreach(['academic'=>'Academic','sports'=>'Sports','cultural'=>'Cultural','merit'=>'Merit','other'=>'Other'] as $v=>$l)
            <option value="{{ $v }}" {{ request('category')===$v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>

        <select name="level" onchange="window._awf()"
                class="form-select text-sm flex-shrink-0 w-40">
            <option value="">All Levels</option>
            @foreach(['school'=>'School','district'=>'District','regional'=>'Regional','national'=>'National','international'=>'International'] as $v=>$l)
            <option value="{{ $v }}" {{ request('level')===$v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>

        <select name="class_id" onchange="window._awf()"
                class="form-select text-sm flex-shrink-0 w-40">
            <option value="">All Classes</option>
            @foreach($classes as $cls)
            <option value="{{ $cls->id }}" {{ request('class_id')==$cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
            @endforeach
        </select>

        <select name="year" onchange="window._awf()"
                class="form-select text-sm flex-shrink-0 w-36">
            <option value="">All Years</option>
            @foreach($years as $yr)
            <option value="{{ $yr }}" {{ request('year')===$yr ? 'selected' : '' }}>{{ $yr }}</option>
            @endforeach
        </select>

        <button type="button" class="btn-primary text-sm flex items-center gap-1.5" onclick="window._awf()">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
            </svg>
            Filter
        </button>
        <button type="button" onclick="awfReset()" class="flex-shrink-0 text-xs text-gray-400 hover:text-gray-600 whitespace-nowrap">&#10005; Clear</button>
    </form>
</div>

{{-- Results table --}}
<div id="award-results">
    @include('admin.awards._table', ['awards' => $awards])
</div>

{{-- ── Add / Edit Drawer ── --}}
<div id="award-drawer"
     class="fixed inset-0 z-50 flex justify-end"
     x-data="{ open: false, init(){ window.addEventListener('open-award-drawer', ()=>{ this.open=true; }); } }"
     x-show="open" x-cloak
     @keydown.escape.window="open=false">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-black/40" x-show="open" x-transition.opacity @click="open=false"></div>

    {{-- Panel --}}
    <div class="relative w-full max-w-lg bg-white dark:bg-gray-900 h-full shadow-2xl flex flex-col"
         x-show="open"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="translate-x-full">

        {{-- Drawer header --}}
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex-shrink-0">
            <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100" id="award-drawer-title">Add Award</h2>
            <button @click="open=false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Drawer form --}}
        <div class="flex-1 overflow-y-auto px-6 py-5">
            <form id="award-form" method="POST" action="{{ route('admin.awards.store') }}">
                @csrf
                <span id="award-method-field"></span>

                {{-- Student picker (add mode only) --}}
                <div id="award-student-picker" class="mb-4"
                     x-data="{
                       q2: '',
                       sid2: '',
                       open2: false,
                       students: {{ $studentsJson }},
                       get filtered2() {
                         if (!this.q2 || this.q2.length < 1) return [];
                         const s = this.q2.toLowerCase();
                         return this.students.filter(st => st.name.toLowerCase().includes(s) || st.index.toLowerCase().includes(s)).slice(0, 10);
                       },
                       pick2(st) { this.q2 = st.name + ' (' + st.index + ')'; this.sid2 = st.id; this.open2 = false; },
                       init() {
                         window._awPick2 = (id, label) => { this.sid2 = id; this.q2 = label; };
                         window._awReset2 = () => { this.q2 = ''; this.sid2 = ''; };
                       }
                     }"
                     @click.outside="open2=false">
                    <label class="form-label">Student <span class="text-red-500">*</span></label>
                    <input type="hidden" name="student_id" :value="sid2" id="award-student-id">
                    <div class="relative">
                        <input type="text" x-model="q2" @focus="open2=true" @input="open2=true; sid2=''"
                               placeholder="Search student…" autocomplete="off"
                               class="form-input w-full text-sm">
                        <div x-show="open2 && filtered2.length > 0" x-cloak
                             class="absolute left-0 top-full mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg z-50 py-1 max-h-52 overflow-y-auto">
                            <template x-for="st in filtered2" :key="st.id">
                                <button type="button" @click="pick2(st)"
                                        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 flex justify-between items-center">
                                    <span class="font-medium text-gray-900 dark:text-gray-100" x-text="st.name"></span>
                                    <span class="text-xs text-gray-400" x-text="st.class || st.index"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <p id="aw-student-name-display" class="text-xs text-gray-500 mt-1" style="display:none"></p>
                </div>

                <div class="mb-4">
                    <label class="form-label">Award Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" id="aw-title" class="form-input w-full" placeholder="e.g. Best Overall Student" required maxlength="200">
                </div>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="form-label">Category <span class="text-red-500">*</span></label>
                        <select name="category" id="aw-category" class="form-select w-full" required>
                            @foreach(['academic'=>'Academic','sports'=>'Sports','cultural'=>'Cultural','merit'=>'Merit','other'=>'Other'] as $v=>$l)
                            <option value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Level <span class="text-red-500">*</span></label>
                        <select name="level" id="aw-level" class="form-select w-full" required>
                            @foreach(['school'=>'School','district'=>'District','regional'=>'Regional','national'=>'National','international'=>'International'] as $v=>$l)
                            <option value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="form-label">Date Awarded <span class="text-red-500">*</span></label>
                        <input type="date" name="awarded_at" id="aw-awarded-at" class="form-input w-full" required>
                    </div>
                    <div>
                        <label class="form-label">Academic Year</label>
                        <input type="text" name="academic_year" id="aw-year" class="form-input w-full"
                               placeholder="e.g. 2024/2025" maxlength="9">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Awarded By</label>
                    <input type="text" name="awarded_by" id="aw-by" class="form-input w-full"
                           placeholder="Teacher / Organisation name" maxlength="200">
                </div>

                <div class="mb-4">
                    <label class="form-label">Description / Notes</label>
                    <textarea name="description" id="aw-desc" rows="3" class="form-input w-full resize-none"
                              placeholder="Additional details about the award…" maxlength="1000"></textarea>
                </div>

                <div class="flex items-center gap-3 mb-1">
                    <input type="hidden" name="is_featured" value="0">
                    <input type="checkbox" name="is_featured" id="aw-featured" value="1"
                           class="h-4 w-4 rounded border-gray-300 text-amber-500 focus:ring-amber-500">
                    <label for="aw-featured" class="text-sm text-gray-700 dark:text-gray-300">
                        Feature this award <span class="text-xs text-gray-400">(highlights on student profile)</span>
                    </label>
                </div>
            </form>
        </div>

        {{-- Drawer footer --}}
        <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex gap-3 justify-end flex-shrink-0">
            <button type="button" @click="open=false"
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Cancel
            </button>
            <button type="submit" form="award-form"
                    class="px-5 py-2 text-sm font-semibold text-white bg-amber-500 hover:bg-amber-600 rounded-xl transition-colors">
                Save Award
            </button>
        </div>
    </div>
</div>

{{-- ── Confirm Delete Modal ── --}}
<div id="aw-confirm-modal"
     class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4"
     style="display:none!important">
    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-sm p-6">
        <div class="flex items-start gap-4 mb-5">
            <div id="aw-confirm-icon" class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0 bg-red-100 dark:bg-red-900/30">
                <svg class="w-5 h-5 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </div>
            <div>
                <h3 id="aw-confirm-title" class="text-base font-semibold text-gray-900 dark:text-gray-100">Delete Award</h3>
                <p id="aw-confirm-msg" class="text-sm text-gray-500 dark:text-gray-400 mt-1">Permanently delete this award? This cannot be undone.</p>
            </div>
        </div>
        <div class="flex gap-3 justify-end">
            <button id="aw-confirm-cancel" onclick="awConfirmCancel()"
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 transition-colors">
                Cancel
            </button>
            <button id="aw-confirm-ok"
                    class="px-4 py-2 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-xl transition-colors">
                Delete
            </button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
/* ── Drawer ── */
function openAwardDrawer(data) {
    const form   = document.getElementById('award-form');
    const title  = document.getElementById('award-drawer-title');
    const method = document.getElementById('award-method-field');
    const picker = document.getElementById('award-student-picker');

    if (data) {
        title.textContent = 'Edit Award';
        form.action = '/admin/awards/' + data.id;
        method.innerHTML = '<input type="hidden" name="_method" value="PUT">';
        picker.style.display = 'none';

        document.getElementById('aw-title').value     = data.title      ?? '';
        document.getElementById('aw-category').value  = data.category   ?? 'academic';
        document.getElementById('aw-level').value     = data.level      ?? 'school';
        document.getElementById('aw-awarded-at').value= data.awarded_at ?? '';
        document.getElementById('aw-year').value      = data.year       ?? '';
        document.getElementById('aw-by').value        = data.by         ?? '';
        document.getElementById('aw-desc').value      = data.desc       ?? '';
        document.getElementById('aw-featured').checked= !!data.featured;

        const nameDisplay = document.getElementById('aw-student-name-display');
        nameDisplay.textContent = 'Student: ' + (data.student ?? '');
        nameDisplay.style.display = 'block';
    } else {
        title.textContent = 'Add Award';
        form.action = '{{ route('admin.awards.store') }}';
        method.innerHTML = '';
        picker.style.display = '';
        form.reset();
        if (window._awReset2) window._awReset2();
        document.getElementById('aw-student-name-display').style.display = 'none';
    }

    window.dispatchEvent(new CustomEvent('open-award-drawer'));
}

/* ── Delete confirm ── */
let _awPendingForm = null;

window.awSingleDelete = function(form) {
    const modal  = document.getElementById('aw-confirm-modal');
    const okBtn  = document.getElementById('aw-confirm-ok');
    _awPendingForm = form;
    modal.style.setProperty('display', 'flex', 'important');
    okBtn.onclick = awConfirmOk;
    return false;
};

function awConfirmOk() {
    if (_awPendingForm) _awPendingForm.submit();
    awConfirmCancel();
}
function awConfirmCancel() {
    document.getElementById('aw-confirm-modal').style.setProperty('display', 'none', 'important');
    _awPendingForm = null;
}

/* ── Filter reset ── */
window.awfReset = function() {
    const form = document.getElementById('award-filter-form');
    if (!form) return;
    ['category', 'level', 'class_id', 'year'].forEach(name => {
        const el = form.querySelector('select[name="' + name + '"]');
        if (el) el.value = '';
    });
    const qi = form.querySelector('input[name="search"]');
    if (qi) qi.value = '';
    const si = form.querySelector('input[name="student_id"]');
    if (si) si.value = '';
    window._awf();
};

/* ── Live filter ── */
window._awf = function() {
    const form    = document.getElementById('award-filter-form');
    const results = document.getElementById('award-results');
    if (!form || !results) return;

    const params = new URLSearchParams(new FormData(form));
    for (const [k, v] of [...params.entries()]) { if (!v) params.delete(k); }

    const url = window.location.pathname + (params.toString() ? '?' + params.toString() : '');

    results.style.opacity = '0.5';
    results.style.pointerEvents = 'none';

    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' } })
        .then(r => r.text())
        .then(html => {
            const doc   = new DOMParser().parseFromString(html, 'text/html');
            const fresh = doc.getElementById('award-results');
            if (fresh) {
                results.innerHTML = fresh.innerHTML;
                if (window.Alpine) Alpine.initTree(results);
            }
            history.replaceState({}, '', url);
        })
        .finally(() => {
            results.style.opacity = '';
            results.style.pointerEvents = '';
        });
};
</script>
@endpush
