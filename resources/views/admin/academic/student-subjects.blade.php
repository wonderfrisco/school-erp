@extends('layouts.app')
@section('page_title', 'Student subjects · ' . $class->name)

@section('breadcrumb')
    <a href="{{ route('admin.academic.classes') }}" class="hover:text-emerald-600">Classes</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.academic.classes.show', $class) }}" class="hover:text-emerald-600">{{ $class->name }}</a>
    <span class="mx-2">/</span>
    <span class="text-gray-700 dark:text-gray-300">Student subjects</span>
@endsection

@section('content')
<style>
    .ss-grid th, .ss-grid td { border-bottom: 1px solid rgba(0,0,0,.06); }
    .dark .ss-grid th, .dark .ss-grid td { border-color: rgba(255,255,255,.06); }
    .ss-grid .sticky-col { position: sticky; left: 0; z-index: 2; }
    .ss-grid thead th { position: sticky; top: 0; z-index: 3; }
    .ss-grid thead th.sticky-col { z-index: 4; }
    .ss-grid td.changed { background: rgba(245, 158, 11, .14) !important; }
    .ss-grid .group-start { border-left: 2px solid rgba(99, 102, 241, .35); }
</style>

<div class="space-y-5"
     x-data="studentSubjects(@js([
        'subjects'    => $subjects,
        'students'    => $students,
        'assignments' => $assignments,
        'graded'      => $graded,
        'focus'       => $focus,
        'saveUrl'     => route('admin.academic.classes.student-subjects.save', $class),
     ]))"
     @beforeunload.window="if (dirtyCount) { $event.preventDefault(); $event.returnValue = ''; }">

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Student subjects · {{ $class->name }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                Tick the subjects each student takes. Core and required subjects are for everyone;
                a student takes one subject from each choice group. Grade sheets list only the students ticked here.
            </p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('admin.academic.classes.show', $class) }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-slate-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/10">
                ← Back to class
            </a>
        </div>
    </div>

    @if($subjects->isEmpty())
        <div class="card text-sm text-gray-600 dark:text-gray-300">
            {{ $class->name }} has no subjects yet. Add them on the Classes page (the class's subject list) first.
        </div>
    @elseif($students->isEmpty())
        <div class="card text-sm text-gray-600 dark:text-gray-300">There are no active students in {{ $class->name }}.</div>
    @else

    {{-- Tools --}}
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card !p-4 space-y-2">
            <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">Fill required subjects</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">Gives every student all core and required subjects they are missing. Adds only; removes nothing.</p>
            <p class="text-xs font-medium" :class="missingRequired ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'"
               x-text="missingRequired ? missingRequired + ' missing' : 'Nothing missing'"></p>
            <form method="POST" action="{{ route('admin.academic.classes.student-subjects.fill', $class) }}"
                  @submit="if (dirtyCount && !confirm('You have unsaved ticks. Filling reloads the page and drops them. Continue?')) $event.preventDefault()">
                @csrf
                <button type="submit" class="btn-primary text-xs" :disabled="!missingRequired" :class="!missingRequired && 'opacity-50 cursor-not-allowed'">Fill required subjects</button>
            </form>
        </div>

        <div class="card !p-4 space-y-2">
            <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">Selected students</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">Tick students on the left, pick a subject, then assign or remove it for all of them.</p>
            <div class="flex flex-wrap items-center gap-2">
                <select x-model.number="bulkSubject" class="form-select text-xs rounded-lg border-gray-200 dark:border-white/10 dark:bg-slate-800 dark:text-gray-200 py-1.5 min-w-[11rem]">
                    <option value="">Choose subject…</option>
                    <template x-for="s in optional" :key="s.id">
                        <option :value="s.id" x-text="s.name + (s.group ? ' (group ' + s.group + ')' : '')"></option>
                    </template>
                </select>
                <button type="button" @click="bulk(true)" :disabled="!bulkSubject || !selectedCount"
                        class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-emerald-600 text-white disabled:opacity-40">Assign</button>
                <button type="button" @click="bulk(false)" :disabled="!bulkSubject || !selectedCount"
                        class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-red-200 text-red-600 dark:border-red-500/30 dark:text-red-400 disabled:opacity-40">Remove</button>
            </div>
            <p class="text-xs text-gray-400" x-text="selectedCount + ' of ' + students.length + ' students selected'"></p>
        </div>

        <div class="card !p-4 space-y-2">
            <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">Excel</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">Download the sheet (current subjects already marked 1), edit it, and upload it back.</p>
            <a href="{{ route('admin.academic.classes.student-subjects.template', $class) }}" class="inline-block text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">Download sheet</a>
            <form method="POST" action="{{ route('admin.academic.classes.student-subjects.import', $class) }}" enctype="multipart/form-data" class="space-y-1.5"
                  @submit="if (dirtyCount && !confirm('You have unsaved ticks. Uploading reloads the page and drops them. Continue?')) $event.preventDefault()">
                @csrf
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="block w-full text-xs text-gray-600 dark:text-gray-300 file:mr-2 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-xs file:bg-gray-100 dark:file:bg-white/10">
                <label class="flex items-center gap-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                    <input type="checkbox" name="confirm_graded" value="1" class="rounded"> Also remove subjects that have grades
                </label>
                <button type="submit" class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-200">Upload</button>
            </form>
        </div>
    </div>

    {{-- Grid --}}
    <div class="card !p-0 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b border-gray-100 dark:border-white/5">
            <div class="flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400">
                <input type="search" x-model="search" placeholder="Search name or index…"
                       class="text-xs rounded-lg border-gray-200 dark:border-white/10 dark:bg-slate-800 dark:text-gray-200 py-1.5 w-52">
                <label class="flex items-center gap-1.5"><input type="checkbox" x-model="onlyIncomplete" class="rounded"> Only students missing a subject</label>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs" :class="dirtyCount ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-gray-400'"
                      x-text="dirtyCount ? dirtyCount + ' unsaved change' + (dirtyCount === 1 ? '' : 's') : 'All changes saved'"></span>
                <button type="button" @click="reset()" x-show="dirtyCount" class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-300">Undo</button>
                <button type="button" @click="save(false)" :disabled="!dirtyCount || saving" class="btn-primary text-xs disabled:opacity-50">
                    <span x-text="saving ? 'Saving…' : 'Save changes'"></span>
                </button>
            </div>
        </div>

        <div x-show="notice" x-cloak class="px-4 py-2 text-xs border-b"
             :class="noticeBad ? 'bg-red-50 text-red-700 border-red-100 dark:bg-red-500/10 dark:text-red-300 dark:border-red-500/20' : 'bg-emerald-50 text-emerald-700 border-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/20'"
             x-text="notice"></div>

        <div class="overflow-auto max-h-[70vh]">
            <table class="ss-grid w-full text-sm border-separate border-spacing-0">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-800 text-[11px] uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="sticky-col bg-gray-50 dark:bg-slate-800 text-left px-3 py-2 min-w-[15rem]">
                            <label class="flex items-center gap-2 normal-case tracking-normal text-xs font-semibold text-gray-600 dark:text-gray-300">
                                <input type="checkbox" class="rounded" :checked="allVisibleSelected" @change="selectVisible($event.target.checked)">
                                Student
                            </label>
                        </th>
                        <template x-for="(s, i) in subjects" :key="s.id">
                            <th class="bg-gray-50 dark:bg-slate-800 px-2 py-2 text-center align-bottom min-w-[6.5rem]"
                                :class="{ 'group-start': s.group && (i === 0 || subjects[i-1].group !== s.group), 'ring-2 ring-inset ring-emerald-400': focus === s.id }">
                                <div class="normal-case tracking-normal text-xs font-semibold text-gray-700 dark:text-gray-200 leading-tight" x-text="s.name" :title="s.name"></div>
                                <div class="mt-1 text-[10px] font-medium normal-case tracking-normal"
                                     :class="s.group ? 'text-indigo-500' : (s.type === 'core' ? 'text-gray-400' : 'text-sky-500')"
                                     x-text="s.group ? 'Choice ' + s.group : (s.type === 'core' ? 'Core' : 'Required')"></div>
                                <div class="mt-1 flex justify-center gap-1 normal-case tracking-normal" x-show="!locked(s)">
                                    <button type="button" @click="column(s, true)" class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300" :title="'Everyone shown takes ' + s.name">All</button>
                                    <button type="button" @click="column(s, false)" class="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300" :title="'Nobody shown takes ' + s.name">None</button>
                                </div>
                            </th>
                        </template>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="st in visible" :key="st.id">
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="sticky-col bg-white dark:bg-slate-900 px-3 py-1.5">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" class="rounded" :checked="selected[st.id]" @change="selected[st.id] = $event.target.checked">
                                    <span class="min-w-0">
                                        <span class="block text-sm text-gray-800 dark:text-gray-100 truncate" x-text="st.name"></span>
                                        <span class="block text-[11px] text-gray-400" x-text="st.index"></span>
                                    </span>
                                    <span x-show="missingFor(st.id).length" class="ml-auto text-amber-500 text-xs" :title="'Missing: ' + missingFor(st.id).join(', ')">⚠</span>
                                </label>
                            </td>
                            <template x-for="(s, i) in subjects" :key="s.id">
                                <td class="text-center px-2 py-1.5"
                                    :class="{ 'changed': isDirty(st.id, s.id), 'group-start': s.group && (i === 0 || subjects[i-1].group !== s.group) }">
                                    <input type="checkbox" class="rounded w-4 h-4"
                                           :class="locked(s) && has(st.id, s.id) ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'"
                                           :checked="has(st.id, s.id)"
                                           :disabled="locked(s) && has(st.id, s.id)"
                                           :title="gradedFor(st.id, s.id) ? 'Has grades in this subject' : (locked(s) ? 'Core/required: everyone takes it' : '')"
                                           @change="toggle(st.id, s, $event.target.checked); $event.target.checked = has(st.id, s.id)">
                                    <span x-show="gradedFor(st.id, s.id)" class="block text-[9px] text-gray-400 leading-none mt-0.5">graded</span>
                                </td>
                            </template>
                        </tr>
                    </template>
                    <tr x-show="!visible.length"><td :colspan="subjects.length + 1" class="px-4 py-6 text-center text-xs text-gray-400">No students match.</td></tr>
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50 dark:bg-slate-800 text-xs font-semibold text-gray-600 dark:text-gray-300">
                        <td class="sticky-col bg-gray-50 dark:bg-slate-800 px-3 py-2">Students taking it</td>
                        <template x-for="(s, i) in subjects" :key="s.id">
                            <td class="text-center px-2 py-2" :class="{ 'group-start': s.group && (i === 0 || subjects[i-1].group !== s.group) }">
                                <span x-text="countFor(s.id)"></span><span class="text-gray-400 font-normal" x-text="' / ' + students.length"></span>
                            </td>
                        </template>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    @endif
</div>

<script>
function studentSubjects(cfg) {
    const toSets = (a) => {
        const out = {};
        for (const st of cfg.students) out[st.id] = new Set((a && a[st.id]) || []);
        return out;
    };
    return {
        subjects: cfg.subjects,
        students: cfg.students,
        graded: cfg.graded || {},
        focus: cfg.focus,
        saved: toSets(cfg.assignments),
        current: toSets(cfg.assignments),
        selected: {},
        bulkSubject: '',
        search: '',
        onlyIncomplete: false,
        saving: false,
        notice: '',
        noticeBad: false,
        tick: 0, // bumped on every change so Alpine re-reads the Sets

        get optional() { return this.subjects.filter(s => !this.locked(s)); },
        get groups() { return [...new Set(this.subjects.filter(s => s.group).map(s => s.group))]; },

        locked(s) { return !s.group && (s.type === 'core' || s.type === 'elective_mandatory'); },
        has(st, sb) { this.tick; return this.current[st].has(sb); },
        isDirty(st, sb) { this.tick; return this.current[st].has(sb) !== this.saved[st].has(sb); },
        gradedFor(st, sb) { return (this.graded[st] || []).includes(sb); },

        missingFor(st) {
            this.tick;
            const out = [];
            for (const s of this.subjects) if (this.locked(s) && !this.current[st].has(s.id)) out.push(s.name);
            for (const g of this.groups) {
                if (!this.subjects.some(s => s.group === g && this.current[st].has(s.id))) out.push('a group ' + g + ' choice');
            }
            return out;
        },
        get missingRequired() {
            this.tick;
            let n = 0;
            for (const st of this.students) for (const s of this.subjects) if (this.locked(s) && !this.saved[st.id].has(s.id)) n++;
            return n;
        },
        get dirtyCount() {
            this.tick;
            let n = 0;
            for (const st of this.students) for (const s of this.subjects) if (this.current[st.id].has(s.id) !== this.saved[st.id].has(s.id)) n++;
            return n;
        },
        get visible() {
            this.tick;
            const q = this.search.trim().toLowerCase();
            return this.students.filter(st =>
                (!q || st.name.toLowerCase().includes(q) || String(st.index || '').toLowerCase().includes(q))
                && (!this.onlyIncomplete || this.missingFor(st.id).length));
        },
        get selectedCount() { return this.students.filter(st => this.selected[st.id]).length; },
        get allVisibleSelected() { return this.visible.length > 0 && this.visible.every(st => this.selected[st.id]); },
        selectVisible(on) { for (const st of this.visible) this.selected[st.id] = on; },
        countFor(sb) { this.tick; return this.students.filter(st => this.current[st.id].has(sb)).length; },

        toggle(st, s, on) {
            if (this.locked(s) && !on) return;           // core/required can't be removed
            const set = this.current[st];
            if (on) {
                if (s.group) for (const o of this.subjects) if (o.group === s.group && o.id !== s.id) set.delete(o.id);
                set.add(s.id);
            } else {
                set.delete(s.id);
            }
            this.tick++;
        },
        column(s, on) { for (const st of this.visible) this.toggle(st.id, s, on); },
        bulk(on) {
            const s = this.subjects.find(x => x.id === Number(this.bulkSubject));
            if (!s) return;
            for (const st of this.students) if (this.selected[st.id]) this.toggle(st.id, s, on);
        },
        reset() { this.current = toSets(Object.fromEntries(this.students.map(st => [st.id, [...this.saved[st.id]]]))); this.tick++; },

        changes() {
            const out = [];
            for (const st of this.students) for (const s of this.subjects) {
                const now = this.current[st.id].has(s.id);
                if (now !== this.saved[st.id].has(s.id)) out.push({ student_id: st.id, subject_id: s.id, on: now });
            }
            return out;
        },

        async save(confirmGraded) {
            const changes = this.changes();
            if (!changes.length) return;
            this.saving = true; this.notice = '';
            try {
                const res = await fetch(cfg.saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json', 'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({ changes, confirm_graded: !!confirmGraded }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.status === 409 && data.needs_confirm) {
                    this.saving = false;
                    if (confirm(data.message + '\n\nRemove them anyway?')) return this.save(true);
                    this.notice = 'Nothing saved. Untick fewer graded subjects, or confirm to remove them.'; this.noticeBad = true;
                    return;
                }
                if (!res.ok) throw new Error(data.message || ('Save failed (' + res.status + ')'));
                this.saved = toSets(data.assignments);
                this.current = toSets(data.assignments);
                this.tick++;
                this.notice = data.message; this.noticeBad = false;
            } catch (e) {
                this.notice = e.message || 'Save failed. Check your connection and try again.'; this.noticeBad = true;
            } finally {
                this.saving = false;
            }
        },
    };
}
</script>
@endsection
