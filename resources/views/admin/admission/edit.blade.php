@extends('layouts.app')
@section('page_title', 'Edit — ' . $student->full_name)

@section('breadcrumb')
    <a href="{{ route('admin.admission.index') }}" class="hover:text-emerald-600">Students</a>
    <span class="mx-2 text-gray-400">/</span>
    <a href="{{ route('admin.admission.show', $student) }}" class="hover:text-emerald-600">{{ $student->full_name }}</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Edit</span>
@endsection

@push('styles')
<style>
.edit-card { background:#fff; border-radius:12px; border:1px solid rgba(0,0,0,.07); overflow:hidden; }
.dark .edit-card { background:#1e293b; border-color:rgba(255,255,255,.07); }

.edit-card-header { display:flex; align-items:center; gap:12px; padding:1rem 1.25rem; border-bottom:1px solid rgba(0,0,0,.06); }
.dark .edit-card-header { border-bottom-color:rgba(255,255,255,.06); }
.edit-card-body { padding:1.25rem; }

.sec-icon { width:36px; height:36px; border-radius:9px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.sec-icon svg { width:18px; height:18px; }

.field-label { display:block; font-size:12px; font-weight:600; color:#6b7280; letter-spacing:.02em; margin-bottom:5px; }
.dark .field-label { color:rgba(255,255,255,.42); }
.field-required { color:#ef4444; margin-left:2px; }

.icon-input { position:relative; }
.icon-input .field-icon { position:absolute; left:10px; top:50%; transform:translateY(-50%); width:15px; height:15px; color:#9ca3af; pointer-events:none; z-index:1; }
.icon-input .form-input { padding-left:34px; }

/* Subject checkbox cards */
.subj-card {
    display:flex; align-items:center; gap:10px;
    padding:8px 12px; border-radius:8px; border:1px solid;
    cursor:pointer; transition:all .12s; user-select:none;
}
.subj-card.selected { background:rgba(5,150,105,.06); border-color:rgba(5,150,105,.4); }
.subj-card:not(.selected) { background:#f9fafb; border-color:#e5e7eb; }
.subj-card:not(.selected):hover { border-color:#d1d5db; background:#f3f4f6; }
.dark .subj-card.selected { background:rgba(5,150,105,.12); border-color:rgba(5,150,105,.35); }
.dark .subj-card:not(.selected) { background:rgba(255,255,255,.03); border-color:rgba(255,255,255,.08); }
.dark .subj-card:not(.selected):hover { background:rgba(255,255,255,.06); }

/* Status radio cards */
.status-radio-card {
    display:flex; align-items:flex-start; gap:8px;
    padding:10px 12px; border-radius:10px;
    border:1.5px solid var(--sc-border, rgba(0,0,0,.12));
    background:transparent;
    transition:all .15s;
}
.status-radio-card:hover { background:var(--sc-bg); }
.status-radio-card:has(input:checked) {
    background:var(--sc-bg);
    border-color:var(--sc-dot);
    color:var(--sc-text);
    box-shadow:0 0 0 2px color-mix(in srgb,var(--sc-dot) 25%,transparent);
}
.dark .status-radio-card { border-color:rgba(255,255,255,.1); }
.dark .status-radio-card:has(input:checked) { border-color:var(--sc-dot); }

.save-bar {
    position:sticky; bottom:1rem; z-index:30;
    background:rgba(255,255,255,.93); backdrop-filter:blur(12px);
    border:1px solid rgba(0,0,0,.08); border-radius:12px;
    padding:12px 16px;
    display:flex; align-items:center; justify-content:space-between; gap:12px;
    box-shadow:0 4px 24px rgba(0,0,0,.09);
}
.dark .save-bar {
    background:rgba(15,23,42,.93);
    border-color:rgba(255,255,255,.07);
    box-shadow:0 4px 24px rgba(0,0,0,.45);
}

/* Section jump nav */
.jump-nav {
    position:sticky; top:0.75rem; z-index:20;
    background:rgba(255,255,255,.9); backdrop-filter:blur(10px);
    border:1px solid rgba(0,0,0,.07); border-radius:12px;
    padding:8px; display:flex; flex-wrap:wrap; gap:6px;
    box-shadow:0 2px 12px rgba(0,0,0,.05);
}
.dark .jump-nav { background:rgba(30,41,59,.9); border-color:rgba(255,255,255,.07); }
.jump-pill {
    font-size:12px; font-weight:600; padding:6px 12px; border-radius:9999px;
    color:#6b7280; background:#f3f4f6; text-decoration:none; transition:all .15s;
}
.dark .jump-pill { color:rgba(255,255,255,.5); background:rgba(255,255,255,.06); }
.jump-pill:hover { background:rgba(5,150,105,.1); color:#059669; }
.dark .jump-pill:hover { background:rgba(5,150,105,.18); color:#34d399; }

/* Photo upload control on the hero avatar */
.photo-edit-btn {
    position:absolute; bottom:-6px; right:-6px; width:28px; height:28px; border-radius:9999px;
    background:#fff; border:1px solid rgba(0,0,0,.1); box-shadow:0 2px 6px rgba(0,0,0,.12);
    display:flex; align-items:center; justify-content:center; color:#6b7280; cursor:pointer; transition:all .15s;
}
.photo-edit-btn:hover { color:#059669; border-color:rgba(5,150,105,.4); }
.dark .photo-edit-btn { background:#334155; border-color:rgba(255,255,255,.1); color:rgba(255,255,255,.6); }
.photo-remove-btn {
    position:absolute; top:-6px; right:-6px; width:20px; height:20px; border-radius:9999px;
    background:#ef4444; color:#fff; display:flex; align-items:center; justify-content:center;
    box-shadow:0 2px 6px rgba(0,0,0,.15); cursor:pointer; transition:background .15s;
}
.photo-remove-btn:hover { background:#dc2626; }
</style>
@endpush

@section('content')
<script>
function editStudentData() {
    return {
        programId:      @json($student->program_id),
        classId:        @json($student->class_id),
        classes:        @json($classes),
        subjects:       @json($classSubjects),
        selectedIds:    @json($studentSubjectIds),
        admissionStatus: @json(old('admission_status', $student->admission_status)),
        genderId:       @json((int) old('gender_id', $student->gender_id)),
        houseId:        @json($student->house_id),
        houses:         @json($houses),
        loadingClasses:  false,
        loadingSubjects: false,
        classesError:    false,
        subjectsError:   false,
        electiveError:   null,
        photoPreviewUrl: @json($student->passport_photo_url),
        removePhoto:     false,
        dirty: false,

        init() {
            const guard = (e) => {
                if (this.dirty) { e.preventDefault(); e.returnValue = ''; }
            };
            window.addEventListener('beforeunload', guard);
            this.$el.addEventListener('submit', () => { window.removeEventListener('beforeunload', guard); });
        },

        get filteredHouses() {
            const g = this.genderId === 1 ? 'male' : (this.genderId === 2 ? 'female' : null);
            return this.houses.filter(h => !g || h.gender === 'mixed' || h.gender === g);
        },

        onGenderChange(e) {
            this.genderId = e.target.value ? parseInt(e.target.value) : null;
            if (this.houseId && !this.filteredHouses.some(h => h.id === this.houseId)) {
                this.houseId = null;
            }
        },

        async onProgramChange(e) {
            this.programId   = e.target.value ? parseInt(e.target.value) : null;
            this.classId     = null;
            this.subjects    = [];
            this.selectedIds = [];
            this.classesError = false;
            this.loadingClasses = true;
            try {
                let url = this.programId ? '/ajax/classes?program_id=' + this.programId : '/ajax/classes';
                const res = await fetch(url);
                if (!res.ok) throw new Error('Request failed');
                this.classes = await res.json();
            } catch (err) {
                this.classesError = true;
                this.classes = [];
            } finally { this.loadingClasses = false; }
        },

        retryClasses() {
            this.onProgramChange({ target: { value: this.programId ?? '' } });
        },

        async onClassChange() {
            this.subjects      = [];
            this.selectedIds   = [];
            this.subjectsError = false;
            if (!this.classId) return;
            this.loadingSubjects = true;
            try {
                const res = await fetch('/ajax/class-subjects?class_id=' + this.classId);
                if (!res.ok) throw new Error('Request failed');
                const data = await res.json();
                this.subjects = data;
                this.selectedIds = data
                    .filter(s => s.subject_type === 'core' || s.subject_type === 'elective_mandatory')
                    .map(s => s.id);
            } catch (err) {
                this.subjectsError = true;
            } finally { this.loadingSubjects = false; }
        },

        retrySubjects() { this.onClassChange(); },

        isSelected(id) { return this.selectedIds.includes(id); },

        selectElective(groupName, id) {
            if (this.selectedIds.includes(id)) return;
            const groupIds = this.subjects
                .filter(s => s.subject_type === 'elective_group' && (s.elective_group || 'General') === groupName)
                .map(s => s.id);
            this.selectedIds = this.selectedIds.filter(i => !groupIds.includes(i));
            this.selectedIds.push(id);
            this.dirty = true;
            this.electiveError = null;
        },

        validateElectives(e) {
            this.electiveError = null;
            if (!this.classId || !this.hasElectives) return true;
            for (const [groupName, subjects] of Object.entries(this.electiveGroups)) {
                const groupIds = subjects.map(s => s.id);
                const hasSelection = groupIds.some(id => this.selectedIds.includes(id));
                if (!hasSelection) {
                    e.preventDefault();
                    this.electiveError = 'Please select one elective subject from the "' + groupName + '" group before saving.';
                    this.$nextTick(() => {
                        document.getElementById('section-subjects')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    });
                    return false;
                }
            }
            return true;
        },

        groupHasSelection(groupName) {
            return this.subjects
                .filter(s => s.subject_type === 'elective_group' && (s.elective_group || 'General') === groupName)
                .some(s => this.selectedIds.includes(s.id));
        },

        get coreSubjects()      { return this.subjects.filter(s => s.subject_type === 'core'); },
        get mandatorySubjects() { return this.subjects.filter(s => s.subject_type === 'elective_mandatory'); },
        get electiveGroups() {
            const g = {};
            this.subjects.filter(s => s.subject_type === 'elective_group').forEach(s => {
                const k = s.elective_group || 'General';
                if (!g[k]) g[k] = [];
                g[k].push(s);
            });
            return g;
        },
        get hasElectives() {
            return this.subjects.some(s => s.subject_type === 'elective_group');
        },

        onPhotoChange(e) {
            const file = e.target.files[0];
            if (!file) return;
            this.removePhoto = false;
            this.photoPreviewUrl = URL.createObjectURL(file);
            this.dirty = true;
        },

        clearPhoto() {
            this.photoPreviewUrl = null;
            this.removePhoto = true;
            this.$refs.photoInput.value = '';
            this.dirty = true;
        },

        jumpTo(id) {
            document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };
}
</script>
@php
    $isMale    = strtolower($student->gender ?? '') === 'male';
    $bandGrad  = $isMale ? 'from-blue-500 to-sky-400' : 'from-pink-500 to-rose-400';
    $avatarCls = $isMale
        ? 'bg-blue-100 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300'
        : 'bg-pink-100 text-pink-600 dark:bg-pink-500/15 dark:text-pink-300';
    $ringCls   = $isMale
        ? 'ring-blue-100 dark:ring-blue-500/20'
        : 'ring-pink-100 dark:ring-pink-500/20';
@endphp

{{-- ══════════════════════════════════════════════════════════
     Alpine.js state lives on the <form> so all cards share it
══════════════════════════════════════════════════════════ --}}
<form method="POST" action="{{ route('admin.admission.update', $student) }}" id="editForm"
      enctype="multipart/form-data"
      class="w-full max-w-4xl md:max-w-5xl xl:max-w-6xl space-y-5"
      @input="dirty = true"
      @change="dirty = true"
      @submit="validateElectives($event) && (dirty = false)"
      x-data="editStudentData()">
    @csrf @method('PUT')

    {{-- ══════════════════════════════════════════════════════════
         HERO IDENTITY CARD
    ══════════════════════════════════════════════════════════ --}}
    <div class="edit-card">
        <div class="h-1.5 bg-gradient-to-r {{ $bandGrad }}"></div>
        <div class="flex flex-col sm:flex-row sm:items-center gap-5 p-5">

            <div class="relative flex-shrink-0 w-20 h-24">
                <template x-if="photoPreviewUrl">
                    <img :src="photoPreviewUrl"
                         class="w-20 h-24 rounded-xl object-cover object-top shadow ring-4 {{ $ringCls }}"
                         alt="{{ $student->full_name }}">
                </template>
                <template x-if="!photoPreviewUrl">
                    <div class="w-20 h-24 rounded-xl flex items-center justify-center text-3xl font-extrabold shadow {{ $avatarCls }}">
                        {{ strtoupper(substr($student->full_name, 0, 1)) }}
                    </div>
                </template>

                <input type="file" name="passport_photo" x-ref="photoInput" accept="image/png,image/jpeg"
                       class="hidden" @change="onPhotoChange($event)">
                <input type="hidden" name="remove_photo" :value="removePhoto ? '1' : '0'">

                <button type="button" @click="$refs.photoInput.click()" class="photo-edit-btn" title="Change photo">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </button>
                <button type="button" x-show="photoPreviewUrl" x-cloak @click="clearPhoto()"
                        class="photo-remove-btn" title="Remove photo">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                    <x-status-badge :status="$student->admission_status" />
                    @if($student->is_protocol ?? false)
                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-400">Protocol</span>
                    @endif
                </div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white tracking-tight">{{ $student->full_name }}</h1>
                <div class="flex flex-wrap gap-x-4 gap-y-1 mt-1.5 text-xs text-gray-500">
                    @if($student->index_number)  <span class="font-mono font-semibold">{{ $student->index_number }}</span> @endif
                    @if($student->student_id_number) <span class="font-mono">ID: {{ $student->student_id_number }}</span> @endif
                    @if($student->exam_year)     <span>{{ $student->exam_year }} Batch</span> @endif
                    @if($student->class)         <span>{{ $student->class->name }}</span> @endif
                </div>
            </div>

            <div class="flex-shrink-0 hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                        bg-amber-50 text-amber-700 border border-amber-200
                        dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/20">
                <svg style="width:13px;height:13px;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5
                             m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                Editing Profile
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════
         SECTION JUMP NAV
    ══════════════════════════════════════════════════════════ --}}
    <div class="jump-nav">
        <a href="#section-personal" @click.prevent="jumpTo('section-personal')" class="jump-pill">Personal</a>
        <a href="#section-background" @click.prevent="jumpTo('section-background')" class="jump-pill">Background</a>
        <a href="#section-academic" @click.prevent="jumpTo('section-academic')" class="jump-pill">Academic</a>
        <a href="#section-subjects" x-show="classId" @click.prevent="jumpTo('section-subjects')" class="jump-pill">Subjects</a>
        <a href="#section-status" @click.prevent="jumpTo('section-status')" class="jump-pill">Status</a>
    </div>

    {{-- Server-side validation errors --}}
    @if($errors->any())
    <div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-4 flex gap-3">
        <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <ul class="text-sm text-red-700 dark:text-red-400 space-y-0.5 list-disc list-inside">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
    @endif

    {{-- Client-side elective validation --}}
    <div x-show="electiveError" x-cloak x-transition
         class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-4 flex gap-3">
        <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="text-sm text-red-700 dark:text-red-400" x-text="electiveError"></p>
    </div>

    {{-- ══════════════════════════════════════════════════════════
         SECTION 1 — PERSONAL DETAILS
    ══════════════════════════════════════════════════════════ --}}
    <div class="edit-card" id="section-personal">
        <div class="edit-card-header">
            <div class="sec-icon" style="background:rgba(59,130,246,.1);">
                <svg style="color:#3b82f6;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm font-bold text-gray-800 dark:text-white">Personal Details</p>
                <p class="text-xs text-gray-400">Name, gender, date of birth &amp; contacts</p>
            </div>
        </div>
        <div class="edit-card-body space-y-4">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-field label="Full Name" name="full_name" required icon="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">
                    <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $student->full_name) }}"
                           class="form-input uppercase @error('full_name') border-red-400 ring-1 ring-red-300 @enderror"
                           required placeholder="e.g. KWAME ASANTE MENSAH">
                </x-field>

                <x-field label="Gender" name="gender_id" required icon="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z">
                    <select id="gender_id" name="gender_id" class="form-input @error('gender_id') border-red-400 ring-1 ring-red-300 @enderror" required
                            @change="onGenderChange($event)">
                        <option value="1" {{ old('gender_id', $student->gender_id) == 1 ? 'selected' : '' }}>Male</option>
                        <option value="2" {{ old('gender_id', $student->gender_id) == 2 ? 'selected' : '' }}>Female</option>
                    </select>
                </x-field>
            </div>

            <div class="border-t border-gray-100 dark:border-gray-700/50"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-field label="Phone Contact" name="contact" required
                    icon="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z">
                    <input type="tel" id="contact" name="contact" data-phone value="{{ old('contact', $student->contact) }}"
                           class="form-input @error('contact') border-red-400 ring-1 ring-red-300 @enderror"
                           placeholder="e.g. 0244000000" required>
                </x-field>

                <x-field label="Date of Birth" name="date_of_birth" required
                    icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                    <input type="date" id="date_of_birth" name="date_of_birth"
                           value="{{ old('date_of_birth', $student->date_of_birth?->format('Y-m-d')) }}"
                           class="form-input @error('date_of_birth') border-red-400 ring-1 ring-red-300 @enderror" required>
                </x-field>
            </div>

        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════
         SECTION 1B — BACKGROUND & ORIGIN
    ══════════════════════════════════════════════════════════ --}}
    <div class="edit-card" id="section-background">
        <div class="edit-card-header">
            <div class="sec-icon" style="background:rgba(14,165,233,.1);">
                <svg style="color:#0ea5e9;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945
                             M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064
                             M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm font-bold text-gray-800 dark:text-white">Background &amp; Origin</p>
                <p class="text-xs text-gray-400">Nationality, religion, hometown &amp; previous school</p>
            </div>
        </div>
        <div class="edit-card-body space-y-4">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <x-field label="Nationality" name="nationality" required
                    icon="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9">
                    <input type="text" id="nationality" name="nationality"
                           value="{{ old('nationality', $student->nationality) }}"
                           class="form-input @error('nationality') border-red-400 ring-1 ring-red-300 @enderror"
                           placeholder="e.g. Ghanaian" required>
                </x-field>

                <x-field label="Religion" name="religion" required
                    icon="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z">
                    <select id="religion" name="religion" class="form-input @error('religion') border-red-400 ring-1 ring-red-300 @enderror" required>
                        <option value="">— Select Religion —</option>
                        @foreach(['Christian','Muslim','Traditional','Other'] as $rel)
                        <option value="{{ $rel }}" {{ old('religion', $student->religion) === $rel ? 'selected' : '' }}>{{ $rel }}</option>
                        @endforeach
                        @if($student->religion && !in_array($student->religion, ['Christian','Muslim','Traditional','Other']))
                        <option value="{{ $student->religion }}" selected>{{ $student->religion }}</option>
                        @endif
                    </select>
                </x-field>

                <x-field label="Hometown" name="hometown" required
                    icon="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z">
                    <input type="text" id="hometown" name="hometown"
                           value="{{ old('hometown', $student->hometown) }}"
                           class="form-input @error('hometown') border-red-400 ring-1 ring-red-300 @enderror"
                           placeholder="e.g. Kumasi" required>
                </x-field>

                <x-field label="Ghana Card Number" name="ghana_card_number"
                    icon="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4z">
                    <input type="text" id="ghana_card_number" name="ghana_card_number"
                           value="{{ old('ghana_card_number', $student->ghana_card_number) }}"
                           class="form-input font-mono @error('ghana_card_number') border-red-400 ring-1 ring-red-300 @enderror"
                           placeholder="GHA-XXXXXXXXX-X (optional)">
                </x-field>
            </div>

            <x-field label="Previous / Basic School" name="basic_school" required
                icon="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z">
                <input type="text" id="basic_school" name="basic_school"
                       value="{{ old('basic_school', $student->basic_school) }}"
                       class="form-input @error('basic_school') border-red-400 ring-1 ring-red-300 @enderror"
                       placeholder="e.g. Accra Academy JHS" required>
            </x-field>

        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════
         SECTION 2 — ACADEMIC PLACEMENT (dynamic: program → class)
    ══════════════════════════════════════════════════════════ --}}
    <div class="edit-card" id="section-academic">
        <div class="edit-card-header">
            <div class="sec-icon" style="background:rgba(5,150,105,.1);">
                <svg style="color:#059669;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055
                             a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm font-bold text-gray-800 dark:text-white">Academic Placement</p>
                <p class="text-xs text-gray-400">Program → Class → House &amp; boarding type</p>
            </div>
        </div>
        <div class="edit-card-body space-y-4">

            {{-- Row 1: Program + Class (cascading) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                {{-- Program --}}
                <x-field label="Program" name="program_id" required
                    icon="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z">
                    <select id="program_id" name="program_id" class="form-input @error('program_id') border-red-400 ring-1 ring-red-300 @enderror" required
                            @change="onProgramChange($event)">
                        <option value="">— Select Program —</option>
                        @foreach($programs as $prog)
                        <option value="{{ $prog->id }}"
                                {{ old('program_id', $student->program_id) == $prog->id ? 'selected' : '' }}>
                            {{ $prog->name }}
                        </option>
                        @endforeach
                    </select>
                    <svg x-show="loadingClasses"
                         class="absolute right-8 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 animate-spin"
                         fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                    </svg>
                </x-field>

                {{-- Class — driven by Alpine classes array --}}
                <x-field label="Class" name="class_id" required
                    icon="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10">
                    <select id="class_id" name="class_id" class="form-input @error('class_id') border-red-400 ring-1 ring-red-300 @enderror" required
                            @change="classId = $event.target.value ? parseInt($event.target.value) : null; onClassChange()"
                            :disabled="loadingClasses">
                        <option value="">— Select Class —</option>
                        <template x-for="cls in classes" :key="cls.id">
                            <option :value="cls.id"
                                    :selected="cls.id === classId"
                                    x-text="cls.name"></option>
                        </template>
                    </select>
                    <svg x-show="loadingSubjects"
                         class="absolute right-8 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 animate-spin"
                         fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                    </svg>
                </x-field>
            </div>
            <p class="text-xs text-gray-400 -mt-2" x-show="!programId && !classesError">
                Select a program to filter available classes.
            </p>
            <p class="text-xs text-red-500 -mt-2 flex items-center gap-1.5" x-show="classesError" x-cloak>
                Couldn't load classes.
                <button type="button" @click="retryClasses()" class="underline font-semibold hover:text-red-600">Retry</button>
            </p>

            {{-- Row 2: House (filtered by gender) + Boarding — admin-level placement, not for headmaster/assistant tier --}}
            @can('manage_houses')
            <div class="border-t border-gray-100 dark:border-gray-700/50"></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-field label="House" name="house_id" required
                    icon="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                    <select id="house_id" name="house_id" class="form-input @error('house_id') border-red-400 ring-1 ring-red-300 @enderror" required
                            @change="houseId = $event.target.value ? parseInt($event.target.value) : null">
                        <option value="">— Select House —</option>
                        <template x-for="h in filteredHouses" :key="h.id">
                            <option :value="h.id" :selected="h.id === houseId" x-text="h.name"></option>
                        </template>
                    </select>
                </x-field>

                <x-field label="Day / Boarding" name="status" required
                    icon="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                    <select id="status" name="status" class="form-input @error('status') border-red-400 ring-1 ring-red-300 @enderror" required>
                        <option value="">— Select Type —</option>
                        <option value="Day"      {{ old('status', $student->status) === 'Day'      ? 'selected' : '' }}>Day</option>
                        <option value="Boarding" {{ old('status', $student->status) === 'Boarding' ? 'selected' : '' }}>Boarding</option>
                    </select>
                </x-field>
            </div>
            @endcan

        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════
         SECTION 3 — SUBJECTS (driven by selected class)
    ══════════════════════════════════════════════════════════ --}}
    <div class="edit-card" id="section-subjects" x-show="classId" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0">

        <div class="edit-card-header">
            <div class="sec-icon" style="background:rgba(139,92,246,.1);">
                <svg style="color:#7c3aed;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13
                             C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5
                             16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18
                             c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <div class="flex-1">
                <p class="text-sm font-bold text-gray-800 dark:text-white">Subjects</p>
                <p class="text-xs text-gray-400">
                    Core &amp; mandatory are fixed &middot; select one elective per group
                </p>
            </div>
            {{-- Loading / error state --}}
            <div x-show="loadingSubjects" class="flex items-center gap-1.5 text-xs text-gray-400">
                <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                </svg>
                Loading…
            </div>
            <div x-show="subjectsError" x-cloak class="flex items-center gap-1.5 text-xs text-red-500">
                Couldn't load subjects.
                <button type="button" @click="retrySubjects()" class="underline font-semibold hover:text-red-600">Retry</button>
            </div>
        </div>

        <div class="edit-card-body space-y-5">

            {{-- Hidden inputs — core + mandatory always included; elective selections --}}
            <template x-for="id in selectedIds" :key="id">
                <input type="hidden" name="subject_ids[]" :value="id">
            </template>

            {{-- Empty state --}}
            <div x-show="!loadingSubjects && !subjectsError && subjects.length === 0"
                 class="text-center py-8 text-gray-400">
                <svg class="w-10 h-10 mx-auto mb-2 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13
                             C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5
                             16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18
                             c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <p class="text-sm">No subjects configured for this class yet.</p>
                <p class="text-xs mt-0.5">Configure subjects in Academic Settings first.</p>
            </div>

            {{-- ── CORE SUBJECTS (locked — always included) ── --}}
            <div x-show="coreSubjects.length > 0">
                <div class="flex items-center gap-2 mb-2.5">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold
                                 bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">Core</span>
                    <span class="text-xs text-gray-400" x-text="coreSubjects.length + ' subjects'"></span>
                    <span class="text-xs text-gray-400 ml-auto flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        Required — cannot be changed
                    </span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <template x-for="s in coreSubjects" :key="s.id">
                        <div class="subj-card selected" style="cursor:default;">
                            <svg class="w-4 h-4 flex-shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span class="text-sm font-medium text-gray-800 dark:text-gray-200 flex-1" x-text="s.name"></span>
                            <span class="text-xs font-mono text-gray-400 flex-shrink-0" x-show="s.code" x-text="s.code"></span>
                        </div>
                    </template>
                </div>
            </div>

            {{-- ── MANDATORY ELECTIVES (locked — always included) ── --}}
            <div x-show="mandatorySubjects.length > 0">
                <div class="flex items-center gap-2 mb-2.5">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold
                                 bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">
                        Elective — Mandatory
                    </span>
                    <span class="text-xs text-gray-400" x-text="mandatorySubjects.length + ' subjects'"></span>
                    <span class="text-xs text-gray-400 ml-auto flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        Required — cannot be changed
                    </span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <template x-for="s in mandatorySubjects" :key="s.id">
                        <div class="subj-card selected" style="cursor:default;">
                            <svg class="w-4 h-4 flex-shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span class="text-sm font-medium text-gray-800 dark:text-gray-200 flex-1" x-text="s.name"></span>
                            <span class="text-xs font-mono text-gray-400 flex-shrink-0" x-show="s.code" x-text="s.code"></span>
                        </div>
                    </template>
                </div>
            </div>

            {{-- ── ELECTIVE GROUPS (one per group, radio-style, required) ── --}}
            <div x-show="hasElectives">
                <template x-for="[groupName, groupSubjects] in Object.entries(electiveGroups)" :key="groupName">
                    <div class="mb-4">
                        <div class="flex items-center gap-2 mb-2.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold
                                         bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-400"
                                  x-text="'Elective — ' + groupName"></span>
                            <span class="text-xs text-gray-400" x-text="groupSubjects.length + ' options'"></span>
                            <span class="ml-auto flex items-center gap-1.5">
                                <span x-show="groupHasSelection(groupName)"
                                      class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-1">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Selected
                                </span>
                                <span x-show="!groupHasSelection(groupName)"
                                      class="text-xs font-semibold text-red-500 flex items-center gap-1">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    Required — choose one
                                </span>
                            </span>
                        </div>
                        {{-- Highlight border when nothing selected --}}
                        <div :class="!groupHasSelection(groupName) ? 'rounded-xl ring-1 ring-red-300 dark:ring-red-500/40 p-1 -m-1' : ''">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <template x-for="s in groupSubjects" :key="s.id">
                                    <label :class="isSelected(s.id) ? 'subj-card selected' : 'subj-card'"
                                           @click.prevent="selectElective(groupName, s.id)"
                                           style="cursor:pointer;">
                                        {{-- Radio dot --}}
                                        <span class="w-4 h-4 rounded-full border-2 flex-shrink-0 flex items-center justify-center transition-colors"
                                              :class="isSelected(s.id)
                                                  ? 'border-emerald-500 bg-emerald-500'
                                                  : 'border-gray-300 dark:border-gray-600'">
                                            <span x-show="isSelected(s.id)"
                                                  class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                        </span>
                                        <span class="text-sm font-medium text-gray-800 dark:text-gray-200 flex-1" x-text="s.name"></span>
                                        <span class="text-xs font-mono text-gray-400 flex-shrink-0"
                                              x-show="s.code" x-text="s.code"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════
         SECTION 4 — ADMISSION STATUS
    ══════════════════════════════════════════════════════════ --}}
    <div class="edit-card" id="section-status">
        <div class="edit-card-header">
            <div class="sec-icon" style="background:rgba(245,158,11,.1);">
                <svg style="color:#d97706;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm font-bold text-gray-800 dark:text-white">Admission Status</p>
                <p class="text-xs text-gray-400">Current pipeline stage for this student</p>
            </div>
        </div>

        <div class="edit-card-body">
            @if($student->admission_status !== 'admitted')

            <p class="field-label mb-3">Set Status</p>
            @php
                // Single source of truth for label/color: App\Enums\AdmissionStatus.
                // This picker only offers the forward-moving, non-terminal pipeline stages.
                $pickableStatuses = [
                    \App\Enums\AdmissionStatus::Imported,
                    \App\Enums\AdmissionStatus::FormPending,
                    \App\Enums\AdmissionStatus::FormCompleted,
                    \App\Enums\AdmissionStatus::DocumentsUploaded,
                    \App\Enums\AdmissionStatus::Admitted,
                ];
                $statusDescriptions = [
                    'imported'           => 'Student record created',
                    'form_pending'       => 'Awaiting form submission',
                    'form_completed'     => 'Application form completed',
                    'documents_uploaded' => 'Documents pending review',
                    'admitted'           => 'Mark as fully admitted',
                ];
                // Generic Tailwind-color-name → hex swatch, reusable for any status/color-driven UI.
                $swatch = [
                    'gray'    => ['border' => 'rgba(100,116,139,.3)', 'bg' => 'rgba(100,116,139,.06)', 'text' => '#475569', 'dot' => '#64748b'],
                    'amber'   => ['border' => 'rgba(245,158,11,.4)',  'bg' => 'rgba(245,158,11,.07)',  'text' => '#92400e', 'dot' => '#f59e0b'],
                    'blue'    => ['border' => 'rgba(59,130,246,.4)',  'bg' => 'rgba(59,130,246,.07)',  'text' => '#1d4ed8', 'dot' => '#3b82f6'],
                    'violet'  => ['border' => 'rgba(124,58,237,.4)',  'bg' => 'rgba(124,58,237,.07)',  'text' => '#5b21b6', 'dot' => '#7c3aed'],
                    'emerald' => ['border' => 'rgba(5,150,105,.4)',   'bg' => 'rgba(5,150,105,.07)',   'text' => '#065f46', 'dot' => '#059669'],
                    'teal'    => ['border' => 'rgba(13,148,136,.4)',  'bg' => 'rgba(13,148,136,.07)',  'text' => '#115e59', 'dot' => '#0d9488'],
                    'orange'  => ['border' => 'rgba(234,88,12,.4)',   'bg' => 'rgba(234,88,12,.07)',   'text' => '#9a3412', 'dot' => '#ea580c'],
                    'sky'     => ['border' => 'rgba(14,165,233,.4)',  'bg' => 'rgba(14,165,233,.07)',  'text' => '#075985', 'dot' => '#0ea5e9'],
                ];
            @endphp
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
                @foreach($pickableStatuses as $enumCase)
                @php
                    $val     = $enumCase->value;
                    $c       = $swatch[$enumCase->color()];
                    $checked = old('admission_status', $student->admission_status) === $val;
                    $label   = $val === 'admitted' ? 'Admit Now' : $enumCase->label();
                @endphp
                <label class="status-radio-card cursor-pointer select-none"
                       style="--sc-border:{{ $c['border'] }};--sc-bg:{{ $c['bg'] }};--sc-text:{{ $c['text'] }};--sc-dot:{{ $c['dot'] }}">
                    <input type="radio" name="admission_status" value="{{ $val }}"
                           class="sr-only" {{ $checked ? 'checked' : '' }}
                           x-model="admissionStatus">
                    <span class="w-2.5 h-2.5 rounded-full flex-shrink-0 mt-0.5" style="background:{{ $c['dot'] }}"></span>
                    <span class="flex-1 min-w-0">
                        <span class="block text-xs font-bold leading-tight">{{ $label }}</span>
                        <span class="block text-[11px] opacity-70 mt-0.5 leading-tight">{{ $statusDescriptions[$val] }}</span>
                    </span>
                </label>
                @endforeach
            </div>
            <p class="text-xs text-gray-400 mt-2">Setting to "Admit Now" triggers the full admission process.</p>

            @else

            <input type="hidden" name="admission_status" value="admitted">
            <div class="flex items-center gap-4 p-4 rounded-xl
                        bg-emerald-50 border border-emerald-200
                        dark:bg-emerald-500/10 dark:border-emerald-500/20">
                <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-500/20
                            flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-300">Fully Admitted</p>
                    <p class="text-xs text-emerald-600 dark:text-emerald-400 mt-0.5">
                        Admission status is locked and cannot be changed.
                        @if($student->admitted_at) Admitted on {{ $student->admitted_at->format('d M Y') }}. @endif
                    </p>
                </div>
            </div>

            @endif
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════
         STICKY SAVE BAR
    ══════════════════════════════════════════════════════════ --}}
    <div class="save-bar">
        <div class="hidden sm:flex items-center gap-3 text-xs text-gray-400">
            <span>Editing&nbsp;<span class="font-semibold text-gray-600 dark:text-gray-300">{{ $student->full_name }}</span></span>
            <template x-if="selectedIds.length > 0">
                <span x-text="selectedIds.length + ' subject(s)'" class="text-gray-400"></span>
            </template>
            <span x-show="dirty" x-cloak
                  class="inline-flex items-center gap-1 text-amber-600 dark:text-amber-400 font-semibold">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                Unsaved changes
            </span>
        </div>
        <div class="flex items-center gap-3 ml-auto">
            <a href="{{ route('admin.admission.show', $student) }}"
               @click.prevent="if (!dirty || confirm('You have unsaved changes. Leave anyway?')) window.location.href = $el.href"
               class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                Save Changes
            </button>
        </div>
    </div>

</form>
@include('partials.phone-check')
@endsection
