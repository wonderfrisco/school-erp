@extends('layouts.app')
@section('page_title', 'Report Cards')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Report Cards</span>
@endsection

@section('content')

@php
    // $ctTemplates and $hmTemplates passed from ReportCardController (DB → config fallback)

    $yearId         = $reportCards->first()?->academic_year_id ?? $activeTerm?->academic_year_id ?? $activeYear?->id;
    $total          = $reportCards->count();
    $pdfCount       = $reportCards->whereNotNull('file_path')->count();
    $remarksCount   = $reportCards->filter(fn($r) => $r->class_teacher_remark || $r->headmaster_remark)->count();
    $publishedCount = $reportCards->whereNotNull('published_at')->count();
    $pdfPct         = $total ? (int) round($pdfCount / $total * 100) : 0;
    $remarksPct     = $total ? (int) round($remarksCount / $total * 100) : 0;
    $publishedPct   = $total ? (int) round($publishedCount / $total * 100) : 0;
    $rcIds          = $reportCards->pluck('id')->toJson();
    $allGenerated   = $pdfCount === $total && $total > 0;
    $allPublished   = $publishedCount === $total && $total > 0;
@endphp

<div x-data="{
    openRemark: null,
    selected: [],
    showBulkRemarks: false,
    previewUrl: null,
    previewName: '',
    search: '',
    allIds: {{ $rcIds }},
    get allSelected() { return this.selected.length > 0 && this.selected.length === this.allIds.length; },
    get someSelected() { return this.selected.length > 0 && !this.allSelected; },
    toggleAll() { this.allSelected ? this.selected = [] : this.selected = [...this.allIds]; },
    toggle(id) {
        const i = this.selected.indexOf(id);
        i === -1 ? this.selected.push(id) : this.selected.splice(i, 1);
    },
    isSelected(id) { return this.selected.includes(id); },
    openPreview(url, name) { this.previewUrl = url; this.previewName = name; },
    closePreview() { this.previewUrl = null; this.previewName = ''; }
}" class="space-y-5">

{{-- ── Flash ── --}}
@if(session('success'))
<div x-data="{v:true}" x-show="v" x-init="setTimeout(()=>v=false,5000)"
     class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400 flex items-center gap-2.5">
    <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
    {{ session('success') }}
</div>
@endif
@if($errors->any())
<div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-400">
    {{ $errors->first() }}
</div>
@endif

{{-- ── Header ── --}}
<div>
    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Report Cards</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Generate, add remarks, and publish student terminal reports.</p>
</div>

{{-- ── Filters ── --}}
<div class="card p-4">
    <form method="GET" class="flex flex-wrap items-end gap-3">

        {{-- Academic Year --}}
        <div class="flex-1 min-w-[160px]">
            <label class="form-label">Academic Year</label>
            <select name="year_id" class="form-input w-full" onchange="this.form.submit()">
                <option value="">All years</option>
                @foreach($years as $yr)
                <option value="{{ $yr->id }}" {{ $selectedYearId == $yr->id ? 'selected' : '' }}>
                    {{ $yr->name }}{{ $yr->is_active ? ' ✓' : '' }}
                </option>
                @endforeach
            </select>
        </div>

        {{-- Term (filtered to selected year) --}}
        <div class="flex-1 min-w-[160px]">
            <label class="form-label">Term</label>
            <select name="term_id" class="form-input w-full" onchange="this.form.submit()">
                <option value="">Select term…</option>
                @foreach($terms as $term)
                <option value="{{ $term->id }}" {{ $selectedTermId == $term->id ? 'selected' : '' }}>
                    {{ $term->name }}
                </option>
                @endforeach
            </select>
        </div>

        {{-- Class grouped by band --}}
        <div class="flex-1 min-w-[180px]">
            <label class="form-label">Class</label>
            <select name="class_id" class="form-input w-full" onchange="this.form.submit()">
                <option value="">Select class…</option>
                @foreach($bands as $band)
                <optgroup label="{{ $band['label'] }}">
                    @foreach($classesByBand[$band['key']] ?? [] as $cls)
                    <option value="{{ $cls->id }}" {{ $selectedClassId == $cls->id ? 'selected' : '' }}>
                        {{ $cls->name }}
                    </option>
                    @endforeach
                </optgroup>
                @endforeach
            </select>
        </div>

        <a href="{{ route('admin.reports.index') }}"
           class="btn-secondary text-sm self-end mb-px">Clear</a>
    </form>
</div>

@if($selectedClassId && $selectedTermId)

{{-- ── Pipeline Progress Card ── --}}
<div class="relative overflow-hidden rounded-2xl bg-white dark:bg-white/[0.03] border border-gray-200 dark:border-white/[0.06] shadow-sm p-6">
    {{-- Decorative gradient strips --}}
    <div class="pointer-events-none absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-blue-400 via-violet-400 to-emerald-400 rounded-t-2xl opacity-70"></div>
    <div class="pointer-events-none absolute -top-10 right-10 w-40 h-40 rounded-full bg-blue-100 dark:bg-blue-500/10 blur-3xl opacity-60"></div>
    <div class="pointer-events-none absolute -bottom-8 left-10 w-36 h-36 rounded-full bg-emerald-100 dark:bg-emerald-500/10 blur-3xl opacity-60"></div>

    <p class="text-[10px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-5">Workflow Progress</p>

    <div class="grid grid-cols-3 gap-3 relative">
        {{-- Connector line 1 --}}
        <div class="pointer-events-none absolute top-[22px] left-[36%] w-[28%] h-px">
            <div class="h-full bg-gradient-to-r from-blue-500/40 to-violet-500/40"></div>
            <div class="absolute right-0 top-1/2 -translate-y-1/2 w-0 h-0 border-t-[3px] border-t-transparent border-b-[3px] border-b-transparent border-l-[5px] border-l-violet-500/40"></div>
        </div>
        {{-- Connector line 2 --}}
        <div class="pointer-events-none absolute top-[22px] left-[64%] w-[28%] h-px">
            <div class="h-full bg-gradient-to-r from-violet-500/40 to-emerald-500/40"></div>
            <div class="absolute right-0 top-1/2 -translate-y-1/2 w-0 h-0 border-t-[3px] border-t-transparent border-b-[3px] border-b-transparent border-l-[5px] border-l-emerald-500/40"></div>
        </div>

        {{-- Stage 1: PDFs --}}
        <div class="text-center">
            <div class="w-11 h-11 rounded-xl mx-auto mb-3 flex items-center justify-center border transition-all
                        {{ $pdfPct === 100 ? 'bg-blue-500/25 border-blue-500/50' : ($pdfPct > 0 ? 'bg-blue-500/15 border-blue-500/30' : 'bg-gray-100 dark:bg-slate-700/50 border-gray-200 dark:border-slate-600/40') }}">
                <svg class="w-5 h-5 {{ $pdfPct > 0 ? 'text-blue-400' : 'text-gray-400 dark:text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
            </div>
            <p class="text-[10px] font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wider">PDFs Generated</p>
            <p class="text-3xl font-black text-gray-900 dark:text-white mt-1 leading-none">{{ $pdfCount }}<span class="text-sm font-normal text-gray-400 dark:text-slate-500 ml-0.5">/ {{ $total }}</span></p>
            <div class="mt-2.5 h-1.5 bg-gray-100 dark:bg-slate-700 rounded-full overflow-hidden mx-4">
                <div class="h-full rounded-full transition-all duration-1000 {{ $pdfPct === 100 ? 'bg-blue-500' : 'bg-blue-500/70' }}" style="width: {{ $pdfPct }}%"></div>
            </div>
            <p class="text-[11px] font-bold mt-1.5 {{ $pdfPct > 0 ? 'text-blue-400' : 'text-gray-400 dark:text-slate-600' }}">{{ $pdfPct }}%</p>
        </div>

        {{-- Stage 2: Remarks --}}
        <div class="text-center">
            <div class="w-11 h-11 rounded-xl mx-auto mb-3 flex items-center justify-center border transition-all
                        {{ $remarksPct === 100 ? 'bg-violet-500/25 border-violet-500/50' : ($remarksPct > 0 ? 'bg-violet-500/15 border-violet-500/30' : 'bg-gray-100 dark:bg-slate-700/50 border-gray-200 dark:border-slate-600/40') }}">
                <svg class="w-5 h-5 {{ $remarksPct > 0 ? 'text-violet-400' : 'text-gray-400 dark:text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
            <p class="text-[10px] font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wider">Remarks Added</p>
            <p class="text-3xl font-black text-gray-900 dark:text-white mt-1 leading-none">{{ $remarksCount }}<span class="text-sm font-normal text-gray-400 dark:text-slate-500 ml-0.5">/ {{ $total }}</span></p>
            <div class="mt-2.5 h-1.5 bg-gray-100 dark:bg-slate-700 rounded-full overflow-hidden mx-4">
                <div class="h-full rounded-full transition-all duration-1000 {{ $remarksPct === 100 ? 'bg-violet-500' : 'bg-violet-500/70' }}" style="width: {{ $remarksPct }}%"></div>
            </div>
            <p class="text-[11px] font-bold mt-1.5 {{ $remarksPct > 0 ? 'text-violet-400' : 'text-gray-400 dark:text-slate-600' }}">{{ $remarksPct }}%</p>
        </div>

        {{-- Stage 3: Published --}}
        <div class="text-center">
            <div class="w-11 h-11 rounded-xl mx-auto mb-3 flex items-center justify-center border transition-all
                        {{ $publishedPct === 100 ? 'bg-emerald-500/25 border-emerald-500/50' : ($publishedPct > 0 ? 'bg-emerald-500/15 border-emerald-500/30' : 'bg-gray-100 dark:bg-slate-700/50 border-gray-200 dark:border-slate-600/40') }}">
                <svg class="w-5 h-5 {{ $publishedPct > 0 ? 'text-emerald-400' : 'text-gray-400 dark:text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
            </div>
            <p class="text-[10px] font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wider">Published</p>
            <p class="text-3xl font-black text-gray-900 dark:text-white mt-1 leading-none">{{ $publishedCount }}<span class="text-sm font-normal text-gray-400 dark:text-slate-500 ml-0.5">/ {{ $total }}</span></p>
            <div class="mt-2.5 h-1.5 bg-gray-100 dark:bg-slate-700 rounded-full overflow-hidden mx-4">
                <div class="h-full rounded-full transition-all duration-1000 {{ $publishedPct === 100 ? 'bg-emerald-500' : 'bg-emerald-500/70' }}" style="width: {{ $publishedPct }}%"></div>
            </div>
            <p class="text-[11px] font-bold mt-1.5 {{ $publishedPct > 0 ? 'text-emerald-400' : 'text-gray-400 dark:text-slate-600' }}">{{ $publishedPct }}%</p>
        </div>
    </div>
</div>

{{-- ── Action Bar ── --}}
<div class="flex flex-wrap items-center gap-2">

    {{-- Generate All --}}
    <form method="POST" action="{{ route('admin.reports.generate-bulk') }}">
        @csrf
        <input type="hidden" name="class_id"         value="{{ $selectedClassId }}">
        <input type="hidden" name="term_id"          value="{{ $selectedTermId }}">
        <input type="hidden" name="academic_year_id" value="{{ $yearId }}">
        <button type="submit" class="btn-secondary text-sm">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            {{ $pdfCount > 0 ? 'Regenerate All PDFs' : 'Generate All PDFs' }}
        </button>
    </form>

    @can('publish_report_cards')
    @if(!$allPublished)
        @if($allGenerated)
        <form method="POST" action="{{ route('admin.reports.publish') }}">
            @csrf
            <input type="hidden" name="class_id"         value="{{ $selectedClassId }}">
            <input type="hidden" name="term_id"          value="{{ $selectedTermId }}">
            <input type="hidden" name="academic_year_id" value="{{ $yearId }}">
            <button type="submit" class="btn-success text-sm"
                    @click.prevent="$dispatch('confirm-action',{
                        title: 'Publish All Report Cards',
                        message: 'This will make all report cards visible to students and parents. Continue?',
                        confirmText: 'Yes, Publish All',
                        callback: () => $el.closest('form').submit()
                    })">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                Publish All to Students
            </button>
        </form>
        @else
        <button type="button" disabled
                title="{{ $total - $pdfCount }} PDF(s) not yet generated — generate all PDFs first"
                class="btn-success text-sm opacity-50 cursor-not-allowed">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            Publish All to Students
            <span class="text-[10px] bg-amber-200 text-amber-800 dark:bg-amber-800/40 dark:text-amber-300 px-1.5 py-0.5 rounded-full font-bold">{{ $total - $pdfCount }} pending</span>
        </button>
        @endif
    @else
    <span class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-3 py-2 rounded-lg">
        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        All published
    </span>
    <form method="POST" action="{{ route('admin.reports.unpublish-selected') }}">
        @csrf
        @foreach($reportCards as $rc)<input type="hidden" name="report_card_ids[]" value="{{ $rc->id }}">@endforeach
        <button type="submit" class="btn-secondary text-sm text-red-600 dark:text-red-400"
                @click.prevent="$dispatch('confirm-action',{
                    title: 'Unpublish All Report Cards',
                    message: 'This will hide all report cards from students and parents.',
                    confirmText: 'Yes, Unpublish All',
                    callback: () => $el.closest('form').submit()
                })">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
            Unpublish All
        </button>
    </form>
    @endif
    @endcan

    {{-- Default Remarks toggle --}}
    <button @click="showBulkRemarks = !showBulkRemarks"
            :class="showBulkRemarks ? 'ring-2 ring-violet-500/30 bg-violet-50 dark:bg-violet-900/20 text-violet-700 dark:text-violet-400 border-violet-200 dark:border-violet-800' : ''"
            class="btn-secondary text-sm ml-auto">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
        Default Remarks
        <svg :class="showBulkRemarks ? 'rotate-180' : ''" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
    </button>
</div>

{{-- ── Default Remarks Panel ── --}}
<div x-show="showBulkRemarks" x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 -translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100 translate-y-0"
     x-transition:leave-end="opacity-0 -translate-y-2">
    <div class="card border-violet-200 dark:border-violet-800/50 bg-gradient-to-br from-violet-50/60 to-white dark:from-violet-900/10 dark:to-transparent">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-8 h-8 rounded-lg bg-violet-100 dark:bg-violet-900/40 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-violet-600 dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">Set Default Remarks for All Students</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Apply a standard remark to the whole class — choose whether to preserve existing ones.</p>
            </div>
        </div>
        {{-- Suggestions from each student's own results --}}
        <form method="POST" action="{{ route('admin.reports.bulk-suggest-remarks') }}"
              class="mb-5 p-3 rounded-xl border border-violet-200 dark:border-violet-800/50 bg-white/70 dark:bg-white/[.02] flex flex-wrap items-center gap-3">
            @csrf
            <input type="hidden" name="class_id"         value="{{ $selectedClassId }}">
            <input type="hidden" name="term_id"          value="{{ $selectedTermId }}">
            <input type="hidden" name="academic_year_id" value="{{ $yearId }}">
            <div class="flex-1 min-w-[14rem]">
                <p class="text-xs font-semibold text-gray-800 dark:text-gray-200">Suggest remarks from each student's results</p>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">Uses their average, change since last term, weak subjects and attendance. Only fills empty remarks — read them through afterwards.</p>
            </div>
            <select name="fill" class="form-input text-xs w-auto">
                <option value="both">Class teacher + headmaster</option>
                <option value="class_teacher">Class teacher only</option>
                <option value="headmaster">Headmaster only</option>
            </select>
            <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-violet-600 hover:bg-violet-700 text-white rounded-lg">Fill empty remarks</button>
        </form>

        <div x-data="{ bct: '', bhm: '' }">
        <form method="POST" action="{{ route('admin.reports.bulk-remarks') }}">
            @csrf @method('PATCH')
            <input type="hidden" name="class_id"         value="{{ $selectedClassId }}">
            <input type="hidden" name="term_id"          value="{{ $selectedTermId }}">
            <input type="hidden" name="academic_year_id" value="{{ $yearId }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                <div class="space-y-1.5">
                    <label class="form-label text-xs">Class Teacher Default Remark</label>
                    <select @change="if($event.target.value){ bct = $event.target.value; $event.target.selectedIndex = 0 }"
                            class="form-input w-full text-xs text-gray-500 dark:text-gray-400">
                        <option value="">— Select a template or type below —</option>
                        @foreach($ctTemplates as $tpl)
                        <option value="{{ $tpl }}">{{ $tpl }}</option>
                        @endforeach
                    </select>
                    <textarea name="class_teacher_remark" x-model="bct" rows="3" maxlength="500"
                              class="form-input w-full text-sm resize-none"
                              placeholder="Type a custom remark…"></textarea>
                </div>
                <div class="space-y-1.5">
                    <label class="form-label text-xs">Headmaster's Default Remark</label>
                    <select @change="if($event.target.value){ bhm = $event.target.value; $event.target.selectedIndex = 0 }"
                            class="form-input w-full text-xs text-gray-500 dark:text-gray-400">
                        <option value="">— Select a template or type below —</option>
                        @foreach($hmTemplates as $tpl)
                        <option value="{{ $tpl }}">{{ $tpl }}</option>
                        @endforeach
                    </select>
                    <textarea name="headmaster_remark" x-model="bhm" rows="3" maxlength="500"
                              class="form-input w-full text-sm resize-none"
                              placeholder="Type a custom remark…"></textarea>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <div class="flex items-center gap-4 text-sm">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="apply_mode" value="empty_only" checked class="accent-violet-600">
                        <span class="text-gray-700 dark:text-gray-300 font-medium text-xs">Apply to students without remarks only</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="apply_mode" value="all" class="accent-violet-600">
                        <span class="text-gray-700 dark:text-gray-300 font-medium text-xs">Overwrite everyone</span>
                    </label>
                </div>
                <button type="submit"
                        class="ml-auto inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold bg-violet-600 hover:bg-violet-700 text-white rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Apply Remarks
                </button>
            </div>
        </form>
        </div>
    </div>
</div>

{{-- ── Students Table ── --}}
@if($reportCards->count())
<div class="card overflow-hidden p-0">

    {{-- Live search bar --}}
    <div class="px-5 py-3 border-b border-gray-100 dark:border-white/5 flex items-center gap-4 flex-wrap">
        <div class="relative flex-1 min-w-52 max-w-sm">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none transition-colors z-10"
                 :class="search ? 'text-emerald-500' : 'text-gray-400'"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text"
                   x-model="search"
                   placeholder="Search by name or index number…"
                   class="form-input h-9 text-sm w-full transition-all"
                   style="padding-left: 2.25rem; padding-right: 2.25rem;"
                   :class="search ? 'border-emerald-400 dark:border-emerald-500/50 ring-1 ring-emerald-400/30' : ''"
                   autocomplete="off"
                   spellcheck="false">
            <button x-show="search" @click="search = ''" x-cloak
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors p-0.5 rounded-full hover:bg-gray-100 dark:hover:bg-white/10">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Result count --}}
        @php $totalRc = $reportCards->count(); @endphp
        <div class="text-sm text-gray-500 dark:text-gray-400">
            <template x-if="search.trim()">
                <span>
                    <span class="font-semibold text-gray-800 dark:text-gray-200"
                          x-text="$root.querySelectorAll('.rc-row:not([style*=\'none\'])').length"></span>
                    of {{ $totalRc }} students
                </span>
            </template>
            <template x-if="!search.trim()">
                <span><span class="font-semibold text-gray-800 dark:text-gray-200">{{ $totalRc }}</span> students</span>
            </template>
        </div>
    </div>

    {{-- No results state --}}
    <div x-show="search && document.querySelectorAll('.rc-row:not([style*=\'none\'])').length === 0"
         x-cloak class="px-6 py-10 text-center">
        <svg class="w-10 h-10 text-gray-300 dark:text-gray-600 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">No students match <span class="text-gray-700 dark:text-gray-200" x-text='"&quot;" + search + "&quot;"'></span></p>
        <button @click="search = ''" class="mt-2 text-xs text-emerald-600 hover:underline">Clear search</button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="w-10 pl-4 py-3 text-left">
                        <input type="checkbox"
                               :checked="allSelected"
                               :indeterminate.prop="someSelected"
                               @change="toggleAll()"
                               class="w-4 h-4 rounded border-gray-300 dark:border-gray-600 accent-emerald-600 cursor-pointer">
                    </th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Student</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">PDF Date</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Remarks Preview</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Published</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider pr-5">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @foreach($reportCards as $i => $rc)
                @php
                    $hasPdf      = !!$rc->file_path;
                    $hasRemarks  = $rc->class_teacher_remark || $rc->headmaster_remark;
                    $isPublished = !!$rc->published_at;
                    if ($isPublished) {
                        [$dotBg, $dotLabel, $labelCls] = ['bg-emerald-500', 'Published',   'text-emerald-700 bg-emerald-50 dark:bg-emerald-900/20 dark:text-emerald-400'];
                    } elseif ($hasPdf && $hasRemarks) {
                        [$dotBg, $dotLabel, $labelCls] = ['bg-blue-500',   'Ready',        'text-blue-700 bg-blue-50 dark:bg-blue-900/20 dark:text-blue-400'];
                    } elseif ($hasPdf) {
                        [$dotBg, $dotLabel, $labelCls] = ['bg-amber-500',  'No Remarks',   'text-amber-700 bg-amber-50 dark:bg-amber-900/20 dark:text-amber-400'];
                    } else {
                        [$dotBg, $dotLabel, $labelCls] = ['bg-red-400',    'Pending PDF',  'text-red-700 bg-red-50 dark:bg-red-900/20 dark:text-red-400'];
                    }
                @endphp
                <tr class="rc-row transition-colors duration-100"
                    data-name="{{ strtolower($rc->student?->full_name ?? '') }}"
                    data-idx="{{ $rc->student?->index_number ?? '' }}"
                    x-show="!search.trim() || $el.dataset.name.includes(search.toLowerCase().trim()) || $el.dataset.idx.includes(search.toLowerCase().trim())"
                    :class="isSelected({{ $rc->id }})
                        ? 'bg-primary-50/50 dark:bg-primary-500/5'
                        : 'hover:bg-gray-50/60 dark:hover:bg-white/[0.02]'">
                    <td class="w-10 pl-4 py-3.5">
                        <input type="checkbox"
                               :checked="isSelected({{ $rc->id }})"
                               @change="toggle({{ $rc->id }})"
                               class="w-4 h-4 rounded border-gray-300 dark:border-gray-600 accent-emerald-600 cursor-pointer">
                    </td>
                    <td class="px-4 py-3.5">
                        <p class="font-semibold text-gray-900 dark:text-white">{{ $rc->student?->full_name }}</p>
                        <p class="text-[11px] text-gray-400 font-mono mt-0.5">{{ $rc->student?->index_number }}</p>
                    </td>
                    <td class="px-4 py-3.5 text-center">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $labelCls }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $dotBg }} flex-shrink-0 {{ $isPublished ? 'animate-pulse' : '' }}"></span>
                            {{ $dotLabel }}
                        </span>
                    </td>
                    <td class="px-4 py-3.5 text-center">
                        @if($rc->file_path)
                        <span class="text-xs font-semibold text-blue-600 dark:text-blue-400">{{ $rc->generated_at?->format('d M Y') }}</span>
                        @else
                        <span class="text-xs text-gray-300 dark:text-gray-600">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 hidden lg:table-cell max-w-[260px]">
                        @if($rc->class_teacher_remark || $rc->headmaster_remark)
                        <div class="space-y-0.5">
                            @if($rc->class_teacher_remark)
                            <p class="text-xs text-gray-600 dark:text-gray-400 truncate leading-snug">
                                <span class="text-[10px] font-bold text-violet-500 uppercase tracking-wide mr-1">CT</span>{{ $rc->class_teacher_remark }}
                            </p>
                            @endif
                            @if($rc->headmaster_remark)
                            <p class="text-xs text-gray-600 dark:text-gray-400 truncate leading-snug">
                                <span class="text-[10px] font-bold text-violet-500 uppercase tracking-wide mr-1">HM</span>{{ $rc->headmaster_remark }}
                            </p>
                            @endif
                        </div>
                        @else
                        <span class="text-[11px] italic text-gray-300 dark:text-gray-600">No remarks yet</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-center">
                        @if($isPublished)
                        <div class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            {{ $rc->published_at?->format('d M Y') }}
                        </div>
                        @else
                        <div class="inline-flex items-center gap-1 text-[11px] text-gray-400">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            Hidden
                        </div>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-right pr-4">
                        <div class="flex items-center justify-end gap-0.5">

                            {{-- Preview --}}
                            @if($hasPdf)
                            <button @click="openPreview('{{ route('admin.reports.preview', $rc) }}', '{{ addslashes($rc->student?->full_name ?? '') }}')"
                               class="inline-flex items-center gap-1 text-xs font-medium px-2 py-1.5 rounded-lg text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/[0.08] transition-colors"
                               title="Preview PDF">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                Preview
                            </button>
                            @endif

                            {{-- Remarks --}}
                            <button @click="openRemark = openRemark === {{ $i }} ? null : {{ $i }}"
                                    :class="openRemark === {{ $i }}
                                        ? 'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300'
                                        : 'text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-white/[0.08]'"
                                    class="inline-flex items-center gap-1 text-xs font-medium px-2 py-1.5 rounded-lg transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                Remarks
                            </button>

                            {{-- Generate / Regenerate --}}
                            <form method="POST" action="{{ route('admin.reports.generate', $rc->student) }}" class="inline">
                                @csrf
                                <input type="hidden" name="term_id"          value="{{ $selectedTermId }}">
                                <input type="hidden" name="academic_year_id" value="{{ $rc->academic_year_id ?? $yearId }}">
                                <button type="submit"
                                        class="inline-flex items-center gap-1 text-xs font-medium px-2 py-1.5 rounded-lg text-primary-600 dark:text-primary-400 hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    {{ $hasPdf ? 'Regen' : 'Generate' }}
                                </button>
                            </form>

                            {{-- Download --}}
                            @if($hasPdf)
                            <a href="{{ route('admin.reports.download', $rc) }}"
                               class="inline-flex items-center gap-1 text-xs font-medium px-2 py-1.5 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-white/[0.08] transition-colors"
                               title="Download PDF">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                                DL
                            </a>
                            @endif

                            @can('publish_report_cards')
                            {{-- Publish single --}}
                            @if(!$isPublished && $hasPdf)
                            <form method="POST" action="{{ route('admin.reports.publish-selected') }}" class="inline">
                                @csrf
                                <input type="hidden" name="report_card_ids[]" value="{{ $rc->id }}">
                                <button type="submit"
                                        class="inline-flex items-center gap-1 text-xs font-medium px-2 py-1.5 rounded-lg text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 11l3-3m0 0l3 3m-3-3v8m0-13a9 9 0 110 18 9 9 0 010-18z"/></svg>
                                    Publish
                                </button>
                            </form>
                            @elseif($isPublished)
                            {{-- Unpublish single --}}
                            <form method="POST" action="{{ route('admin.reports.unpublish-selected') }}" class="inline">
                                @csrf
                                <input type="hidden" name="report_card_ids[]" value="{{ $rc->id }}">
                                <button type="submit"
                                        class="inline-flex items-center gap-1 text-xs font-medium px-2 py-1.5 rounded-lg text-red-500 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                    Hide
                                </button>
                            </form>
                            @endif
                            @endcan

                        </div>
                    </td>
                </tr>

                {{-- Inline remarks row --}}
                <tr x-show="openRemark === {{ $i }}" x-cloak
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    class="bg-violet-50/50 dark:bg-violet-900/10 border-t border-violet-100 dark:border-violet-900/30">
                    <td colspan="7" class="px-6 py-4">
                        <div class="flex items-center gap-2 mb-4">
                            <div class="w-6 h-6 rounded-md bg-violet-100 dark:bg-violet-900/40 flex items-center justify-center">
                                <svg class="w-3.5 h-3.5 text-violet-600 dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </div>
                            <p class="text-xs font-semibold text-violet-700 dark:text-violet-400">Edit Remarks — {{ $rc->student?->full_name }}</p>
                        </div>
                        <div x-data="{
                            ct: {{ json_encode($rc->class_teacher_remark ?? '') }},
                            hm: {{ json_encode($rc->headmaster_remark ?? '') }},
                            suggesting: false, hint: '',
                            async suggest() {
                                this.suggesting = true; this.hint = '';
                                try {
                                    const r = await fetch('{{ route('admin.reports.suggest-remarks', $rc) }}', { headers: { 'Accept': 'application/json' } });
                                    const d = await r.json();
                                    if (!d.class_teacher_remark) { this.hint = 'No scores yet for this term, so there is nothing to base a suggestion on.'; return; }
                                    this.ct = d.class_teacher_remark; this.hm = d.headmaster_remark;
                                    this.hint = 'Suggested from an average of ' + d.average + (d.trend !== null ? ' (' + (d.trend >= 0 ? '+' : '') + d.trend + ' since last term)' : '') + '. Edit before saving.';
                                } catch (e) { this.hint = 'Could not load a suggestion. Try again.'; }
                                finally { this.suggesting = false; }
                            }
                        }">
                        <div class="flex items-center gap-3 mb-3">
                            <button type="button" @click="suggest()" :disabled="!!suggesting"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-violet-200 dark:border-violet-800 text-violet-700 dark:text-violet-300 hover:bg-violet-100 dark:hover:bg-violet-900/30 disabled:opacity-50">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                                <span x-text="suggesting ? 'Thinking…' : 'Suggest from results'"></span>
                            </button>
                            <span class="text-xs text-gray-500 dark:text-gray-400" x-text="hint"></span>
                        </div>
                        <form method="POST" action="{{ route('admin.reports.remarks', $rc) }}"
                              class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @csrf @method('PATCH')
                            {{-- Class Teacher Remark --}}
                            <div class="space-y-1.5">
                                <label class="form-label text-xs flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $rc->class_teacher_remark ? 'bg-violet-500' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    Class Teacher Remark
                                </label>
                                <select @change="if($event.target.value){ ct = $event.target.value; $event.target.selectedIndex = 0 }"
                                        class="form-input w-full text-xs text-gray-500 dark:text-gray-400">
                                    <option value="">— Select a template or type below —</option>
                                    @foreach($ctTemplates as $tpl)
                                    <option value="{{ $tpl }}">{{ $tpl }}</option>
                                    @endforeach
                                </select>
                                <textarea name="class_teacher_remark" x-model="ct" rows="3" maxlength="500"
                                          class="form-input w-full text-sm resize-none"
                                          placeholder="Type a custom remark…"></textarea>
                            </div>
                            {{-- Headmaster Remark --}}
                            <div class="space-y-1.5">
                                <label class="form-label text-xs flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $rc->headmaster_remark ? 'bg-violet-500' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    Headmaster's Remark
                                </label>
                                <select @change="if($event.target.value){ hm = $event.target.value; $event.target.selectedIndex = 0 }"
                                        class="form-input w-full text-xs text-gray-500 dark:text-gray-400">
                                    <option value="">— Select a template or type below —</option>
                                    @foreach($hmTemplates as $tpl)
                                    <option value="{{ $tpl }}">{{ $tpl }}</option>
                                    @endforeach
                                </select>
                                <textarea name="headmaster_remark" x-model="hm" rows="3" maxlength="500"
                                          class="form-input w-full text-sm resize-none"
                                          placeholder="Type a custom remark…"></textarea>
                            </div>
                            <div class="sm:col-span-2 flex items-center justify-end gap-2">
                                <button type="button" @click="openRemark = null" class="btn-secondary text-xs py-1.5">Cancel</button>
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-violet-600 hover:bg-violet-700 text-white rounded-lg transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    Save Remarks
                                </button>
                            </div>
                        </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@else
<div class="card text-center py-16">
    <div class="w-16 h-16 rounded-2xl bg-gray-100 dark:bg-white/5 flex items-center justify-center mx-auto mb-4">
        <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
    </div>
    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">No active students found in this class</p>
    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Students must be marked active and assigned to this class to appear here.</p>
</div>
@endif

@else
{{-- No class/term selected --}}
<div class="card text-center py-16">
    <div class="w-16 h-16 rounded-2xl bg-gray-100 dark:bg-white/5 flex items-center justify-center mx-auto mb-4">
        <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
    </div>
    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">Select a class and term to manage report cards</p>
    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Report card rows are auto-created for all active students when you select a class.</p>
</div>
@endif

{{-- ── PDF Preview Panel ── --}}
<div x-show="previewUrl" x-cloak
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 flex"
     @keydown.escape.window="closePreview()">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="closePreview()"></div>

    {{-- Panel --}}
    <div x-show="previewUrl"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="translate-x-full"
         class="relative ml-auto w-full max-w-3xl h-full bg-white dark:bg-gray-900 shadow-2xl flex flex-col">

        {{-- Header --}}
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-200 dark:border-white/10 flex-shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="previewName + ' — Report Card'"></p>
                    <p class="text-xs text-gray-400">PDF Preview</p>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                <a :href="previewUrl" download
                   class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-lg bg-gray-100 dark:bg-white/[0.08] text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-white/[0.12] transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                    Download
                </a>
                <button @click="closePreview()"
                        class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/[0.08] transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Embed viewer --}}
        <div class="flex-1 overflow-hidden bg-gray-100 dark:bg-gray-800">
            <template x-if="previewUrl">
                <embed :src="previewUrl" type="application/pdf" style="width:100%;height:100%;border:none;display:block;">
            </template>
        </div>
    </div>
</div>

{{-- ── Floating Bulk Action Bar ── --}}
<div x-show="selected.length > 0" x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-4"
     x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100 translate-y-0"
     x-transition:leave-end="opacity-0 translate-y-4"
     class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 flex items-center gap-2 bg-gray-900 dark:bg-gray-800 text-white pl-4 pr-3 py-2.5 rounded-2xl shadow-2xl shadow-black/30 border border-white/10 backdrop-blur-md">

    <span class="flex items-center gap-2 text-sm font-semibold pr-3 border-r border-white/10">
        <span class="w-5 h-5 rounded-full bg-primary-500 text-white text-[10px] font-black flex items-center justify-center flex-shrink-0" x-text="selected.length"></span>
        <span class="text-gray-200">selected</span>
    </span>

    @can('publish_report_cards')
    <form method="POST" action="{{ route('admin.reports.publish-selected') }}">
        @csrf
        <template x-for="id in selected" :key="id">
            <input type="hidden" name="report_card_ids[]" :value="id">
        </template>
        <button type="submit"
                class="flex items-center gap-1.5 text-xs font-semibold text-emerald-400 hover:text-emerald-300 px-3 py-1.5 rounded-xl hover:bg-white/10 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            Publish
        </button>
    </form>

    <form method="POST" action="{{ route('admin.reports.unpublish-selected') }}">
        @csrf
        <template x-for="id in selected" :key="id">
            <input type="hidden" name="report_card_ids[]" :value="id">
        </template>
        <button type="submit"
                class="flex items-center gap-1.5 text-xs font-semibold text-red-400 hover:text-red-300 px-3 py-1.5 rounded-xl hover:bg-white/10 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
            Unpublish
        </button>
    </form>
    @endcan

    <div class="w-px h-4 bg-white/10 mx-1"></div>

    <button @click="selected = []"
            class="w-7 h-7 flex items-center justify-center rounded-xl text-gray-400 hover:text-white hover:bg-white/10 transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
</div>

</div>
@endsection
