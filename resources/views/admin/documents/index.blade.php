@extends('layouts.app')
@section('page_title', 'Documents')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Documents</span>
@endsection

@push('styles')
<style>
.doc-kpi-amber   { border-left: 3px solid #f59e0b; }
.doc-kpi-emerald { border-left: 3px solid var(--primary, #10b981); }
.doc-kpi-red     { border-left: 3px solid #ef4444; }
.doc-kpi-slate   { border-left: 3px solid #64748b; }
.sbadge-pending  { background:#fef3c7; color:#92400e; }
.sbadge-approved { background:#d1fae5; color:#065f46; }
.sbadge-rejected { background:#fee2e2; color:#991b1b; }
.dark .sbadge-pending  { background:rgba(245,158,11,.15);  color:#fbbf24; }
.dark .sbadge-approved { background:rgba(16,185,129,.15);  color:#34d399; }
.dark .sbadge-rejected { background:rgba(239,68,68,.15);   color:#f87171; }
.doc-tr:hover td { background:rgba(5,150,105,.025); }
.dark .doc-tr:hover td { background:rgba(5,150,105,.05); }
/* Preview panel */
#previewPanel { transition: transform .25s cubic-bezier(.4,0,.2,1); }
</style>
@endpush

@section('content')
@php
    $pendingCount  = $counts['pending']  ?? 0;
    $approvedCount = $counts['approved'] ?? 0;
    $rejectedCount = $counts['rejected'] ?? 0;
    $totalCount    = $counts->sum();
    $perPage       = (int) request('per_page', 25);
    $canManage     = auth()->user()?->can('manage_documents');
@endphp

<div class="space-y-5" x-data="docPage()">

    {{-- ── HEADER ── --}}
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Student Documents</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Review and approve uploaded admission documents.</p>
        </div>
        @if($pendingCount > 0)
        @can('manage_documents')
        <form method="POST" action="{{ route('admin.documents.bulk-approve') }}" id="approve-all-form" class="w-full sm:w-auto">
            @csrf
            @foreach($documents->where('status','pending') as $pd)
            <input type="hidden" name="document_ids[]" value="{{ $pd->id }}">
            @endforeach
            <button type="button"
                    onclick="_showModal({title:'Approve Pending',text:'Approve {{ $pendingCount }} pending document(s) on this page?',confirmText:'Approve All'}).then(ok=>{if(ok)document.getElementById('approve-all-form').submit()})"
                    class="btn-success text-sm w-full sm:w-auto whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Approve All Pending ({{ $pendingCount }})
            </button>
        </form>
        @endcan
        @endif
    </div>

    <div id="docRefresh" class="space-y-5">

    {{-- ── KPI STRIP ── --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <button type="button" onclick="docsFilter({status:'pending',page:1})"
           class="card doc-kpi-amber flex items-center justify-between gap-3 hover:shadow-md transition-shadow text-left w-full {{ request('status') === 'pending' ? 'ring-2 ring-amber-400' : '' }}"
           style="padding:1rem 1.25rem;">
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Pending</p>
                <p class="text-3xl font-extrabold text-amber-600 dark:text-amber-400 mt-0.5 leading-none">{{ number_format($pendingCount) }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-500/15 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </button>
        <button type="button" onclick="docsFilter({status:'approved',page:1})"
           class="card doc-kpi-emerald flex items-center justify-between gap-3 hover:shadow-md transition-shadow text-left w-full {{ request('status') === 'approved' ? 'ring-2 ring-emerald-400' : '' }}"
           style="padding:1rem 1.25rem;">
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Approved</p>
                <p class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-0.5 leading-none">{{ number_format($approvedCount) }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-500/15 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </button>
        <button type="button" onclick="docsFilter({status:'rejected',page:1})"
           class="card doc-kpi-red flex items-center justify-between gap-3 hover:shadow-md transition-shadow text-left w-full {{ request('status') === 'rejected' ? 'ring-2 ring-red-400' : '' }}"
           style="padding:1rem 1.25rem;">
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Rejected</p>
                <p class="text-3xl font-extrabold text-red-600 dark:text-red-400 mt-0.5 leading-none">{{ number_format($rejectedCount) }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-500/15 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </button>
        <button type="button" onclick="docsFilter({status:'',reupload:'',page:1})"
           class="card doc-kpi-slate flex items-center justify-between gap-3 hover:shadow-md transition-shadow text-left w-full {{ !request('status') && !request('reupload') ? 'ring-2 ring-slate-400' : '' }}"
           style="padding:1rem 1.25rem;">
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Total</p>
                <p class="text-3xl font-extrabold text-gray-700 dark:text-gray-200 mt-0.5 leading-none">{{ number_format($totalCount) }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-500/15 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-slate-600 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
        </button>
    </div>

    {{-- ── QUICK FILTERS ── --}}
    <div class="flex flex-wrap gap-2">
        @php
        $quickFilters = [
            ['label'=>'All',         'js'=>"docsFilter({status:'',reupload:'',page:1})",        'active'=>!request('status') && !request('reupload')],
            ['label'=>'Pending',     'js'=>"docsFilter({status:'pending',reupload:'',page:1})",  'active'=>request('status')==='pending'],
            ['label'=>'Approved',    'js'=>"docsFilter({status:'approved',reupload:'',page:1})", 'active'=>request('status')==='approved'],
            ['label'=>'Rejected',    'js'=>"docsFilter({status:'rejected',reupload:'',page:1})", 'active'=>request('status')==='rejected'],
            ['label'=>'Re-uploaded', 'js'=>"docsFilter({status:'',reupload:'1',page:1})",        'active'=>request('reupload')==='1'],
        ];
        @endphp
        @foreach($quickFilters as $qf)
        <button type="button" onclick="{{ $qf['js'] }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors
                       {{ $qf['active']
                           ? 'bg-emerald-600 text-white border-emerald-600'
                           : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-emerald-400 hover:text-emerald-600' }}">
            {{ $qf['label'] }}
        </button>
        @endforeach
        @if(request()->hasAny(['search','status','document_type_id','uploaded_from','uploaded_to','reupload']))
        <button type="button" onclick="docsFilter({status:'',search:'',document_type_id:'',uploaded_from:'',uploaded_to:'',reupload:'',page:1})"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-semibold text-red-500 border border-red-200 dark:border-red-700 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            Clear
        </button>
        @endif
    </div>

    {{-- ── FILTERS ── --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
        <form id="filterForm" onsubmit="event.preventDefault(); docsFilterFromForm()" class="grid grid-cols-2 sm:grid-cols-3 lg:flex lg:flex-wrap gap-2.5 lg:items-end">
            <div class="col-span-2 sm:col-span-3 lg:flex-1 lg:min-w-44">
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Search</label>
                <div class="relative">
                    <input type="text" id="docSearch" name="search" value="{{ request('search') }}"
                           placeholder="Student name or index…"
                           class="form-input w-full text-sm pr-8" autocomplete="off"
                           oninput="docsDebounce()">
                    <span id="searchSpinner" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2">
                        <svg class="w-4 h-4 text-gray-400 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                    </span>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Status</label>
                <select name="status" class="form-input text-sm" onchange="docsFilterFromForm()">
                    <option value="">All Statuses</option>
                    @foreach(['pending','approved','rejected'] as $s)
                    <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Document Type</label>
                <select name="document_type_id" class="form-input text-sm" onchange="docsFilterFromForm()">
                    <option value="">All Types</option>
                    @foreach($docTypes as $type)
                    <option value="{{ $type->id }}" {{ request('document_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Uploaded From</label>
                <input type="date" name="uploaded_from" value="{{ request('uploaded_from') }}" class="form-input text-sm" onchange="docsFilterFromForm()">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Uploaded To</label>
                <input type="date" name="uploaded_to" value="{{ request('uploaded_to') }}" class="form-input text-sm" onchange="docsFilterFromForm()">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Per page</label>
                <select name="per_page" class="form-input text-sm" onchange="docsFilterFromForm()">
                    @foreach([25, 50, 100] as $n)
                    <option value="{{ $n }}" {{ $perPage === $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 sm:col-span-1 flex gap-2 items-end">
                <button type="submit" class="btn-primary text-sm flex-1 sm:flex-none">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/></svg>
                    Filter
                </button>
                <button type="button" class="btn-secondary text-sm px-3" title="Clear filters"
                        onclick="docsFilter({status:'',search:'',document_type_id:'',uploaded_from:'',uploaded_to:'',reupload:'',page:1})">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </form>
    </div>

    {{-- ── FLOATING BULK BAR ── --}}
    <div x-show="selected.length > 0" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 translate-y-4"
         class="fixed bottom-4 left-3 right-3 sm:left-1/2 sm:right-auto sm:-translate-x-1/2 sm:w-auto z-40
                flex items-center gap-3 justify-between sm:justify-start
                bg-gray-900 dark:bg-gray-700 text-white rounded-2xl shadow-2xl px-5 py-3">
        <span class="text-sm font-semibold whitespace-nowrap"><span x-text="selected.length"></span> selected</span>
        <div class="w-px h-5 bg-white/20"></div>
        @can('manage_documents')
        <form method="POST" action="{{ route('admin.documents.bulk-approve') }}" id="bulk-approve-form">
            @csrf
            <template x-for="id in selected" :key="id">
                <input type="hidden" name="document_ids[]" :value="id">
            </template>
            <button type="button"
                    @click="_showModal({title:'Bulk Approve',text:`Approve ${selected.length} selected document(s)?`,confirmText:'Approve'}).then(ok=>{if(ok)document.getElementById('bulk-approve-form').submit()})"
                    class="flex items-center gap-1.5 bg-emerald-500 hover:bg-emerald-400 text-white text-sm font-semibold px-3 py-1.5 rounded-lg transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                Approve
            </button>
        </form>
        <button type="button" @click="openBulkReject()"
                class="flex items-center gap-1.5 bg-red-500 hover:bg-red-400 text-white text-sm font-semibold px-3 py-1.5 rounded-lg transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
            Reject
        </button>
        @endcan
        <button @click="selected=[]" class="text-white/50 hover:text-white transition-colors ml-1 flex-shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    {{-- ── KEYBOARD SHORTCUTS HINT ── --}}
    <div class="hidden lg:flex items-center gap-4 text-[11px] text-gray-400 dark:text-gray-500 px-1">
        <span class="font-semibold text-gray-500 dark:text-gray-400">Keyboard shortcuts:</span>
        @foreach([['J / ↓','Next row'],['K / ↑','Prev row'],['P / Enter','Preview'],['A','Approve'],['R','Reject']] as [$key,$desc])
        <span class="flex items-center gap-1">
            <kbd class="px-1.5 py-0.5 rounded border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 font-mono text-[10px] text-gray-500 dark:text-gray-400">{{ $key }}</kbd>
            {{ $desc }}
        </span>
        @endforeach
    </div>

    {{-- ── DOCUMENTS TABLE ── --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[480px]">
            <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/80 dark:bg-gray-700/50">
                    <th class="w-10 px-3 py-3 text-left">
                        <input type="checkbox"
                               @change="toggleAll($event)"
                               :checked="selected.length === {{ $documents->count() }} && {{ $documents->count() }} > 0"
                               class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Student</th>
                    <th class="hidden sm:table-cell px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Document Type</th>
                    <th class="hidden md:table-cell px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">File</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status / Timeline</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $doc)
                @php $rowIndex = $loop->index; @endphp
                @php
                    $ext    = strtolower(pathinfo($doc->original_filename ?? $doc->file_name ?? '', PATHINFO_EXTENSION));
                    $isPdf  = $ext === 'pdf' || str_contains($doc->mime_type ?? '', 'pdf');
                    $isImg  = in_array($ext, ['jpg','jpeg','png','gif','webp']);
                    $isFemale = strtolower($doc->student?->gender ?? '') === 'female';
                    $serveUrl   = route('admin.documents.serve', $doc);
                    $approveUrl = $doc->status !== 'approved' ? route('admin.documents.approve', $doc) : '';
                    $rejectUrl  = $doc->status !== 'rejected' ? route('admin.documents.reject', $doc) : '';
                    $isReupload = ($doc->upload_count ?? 1) > 1;
                    $previewData = json_encode([
                        'id'            => $doc->id,
                        'student'       => $doc->student?->full_name,
                        'index'         => $doc->student?->index_number,
                        'type'          => $doc->documentType?->name ?? 'Other',
                        'status'        => $doc->status,
                        'isPdf'         => $isPdf,
                        'isImg'         => $isImg,
                        'serveUrl'      => $serveUrl,
                        'approveUrl'    => $approveUrl,
                        'rejectUrl'     => $rejectUrl,
                        'uploadedAt'    => $doc->uploaded_at?->format('d M Y, H:i'),
                        'reviewedAt'    => $doc->reviewed_at?->format('d M Y, H:i'),
                        'reviewedBy'    => $doc->reviewedBy?->name,
                        'rejectionNote' => $doc->rejection_note ?? '',
                    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}';
                @endphp
                <tr class="doc-tr border-b border-gray-100 dark:border-gray-700/60 transition-colors"
                    :class="focusedRow === {{ $rowIndex }} ? 'ring-2 ring-inset ring-emerald-400 dark:ring-emerald-600' : ''"
                    data-row="{{ $rowIndex }}"
                    @mouseenter="focusedRow = {{ $rowIndex }}">

                    {{-- Checkbox --}}
                    <td class="px-3 py-3">
                        <input type="checkbox"
                               data-id="{{ $doc->id }}"
                               :checked="isSelected({{ $doc->id }})"
                               @change="toggle({{ $doc->id }})"
                               class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                    </td>

                    {{-- Student --}}
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-extrabold flex-shrink-0
                                        {{ $isFemale ? 'bg-pink-100 text-pink-700 dark:bg-pink-500/15 dark:text-pink-300' : 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' }}">
                                {{ strtoupper(substr($doc->student?->full_name ?? '?', 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="font-semibold text-gray-900 dark:text-white text-xs leading-tight truncate max-w-[180px]">
                                    <a href="{{ route('admin.admission.show', $doc->student) }}" class="hover:text-emerald-600 transition-colors">{{ $doc->student?->full_name }}</a>
                                </p>
                                <p class="text-[11px] font-mono text-gray-400 mt-0.5">{{ $doc->student?->index_number }}</p>
                                <p class="sm:hidden text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate max-w-[160px]">
                                    {{ $doc->documentType?->name ?? 'Other' }}
                                    @if($doc->documentType?->is_mandatory)<span class="text-red-400">*</span>@endif
                                </p>
                                @if($isReupload)
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-orange-100 text-orange-700 dark:bg-orange-500/15 dark:text-orange-300 mt-0.5">
                                    <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    Re-uploaded
                                </span>
                                @endif
                            </div>
                        </div>
                    </td>

                    {{-- Document Type --}}
                    <td class="hidden sm:table-cell px-4 py-3">
                        <span class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-md bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-gray-300">
                            <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            {{ $doc->documentType?->name ?? 'Other' }}
                            @if($doc->documentType?->is_mandatory)<span class="text-red-400 font-bold" title="Mandatory">*</span>@endif
                        </span>
                    </td>

                    {{-- File -- opens preview --}}
                    <td class="hidden md:table-cell px-4 py-3">
                        <button type="button"
                                data-doc="{{ $previewData }}"
                                onclick="docPreviewOpen(this)"
                                class="inline-flex items-center gap-2 text-xs font-medium text-emerald-600 hover:text-emerald-700 group">
                            @if($isPdf)
                            <span class="flex-shrink-0 w-6 h-6 rounded bg-red-100 text-red-600 dark:bg-red-500/15 dark:text-red-400 flex items-center justify-center text-[9px] font-bold">PDF</span>
                            @elseif($isImg)
                            <span class="flex-shrink-0 w-6 h-6 rounded bg-sky-100 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400 flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </span>
                            @else
                            <span class="flex-shrink-0 w-6 h-6 rounded bg-gray-100 text-gray-500 dark:bg-white/5 flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                            </span>
                            @endif
                            <span class="max-w-[130px] truncate group-hover:underline">{{ $doc->original_filename ?? $doc->file_name ?? 'View File' }}</span>
                        </button>
                    </td>

                    {{-- Status + Timeline --}}
                    <td class="px-4 py-3">
                        {{-- Status badge --}}
                        @php
                            $dotCls = match($doc->status) { 'pending'=>'bg-amber-500', 'approved'=>'bg-emerald-500', 'rejected'=>'bg-red-500', default=>'bg-gray-400' };
                        @endphp
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full sbadge-{{ $doc->status }}">
                            <span class="w-1.5 h-1.5 rounded-full flex-shrink-0 {{ $dotCls }}"></span>
                            {{ ucfirst($doc->status) }}
                        </span>

                        {{-- Mini timeline --}}
                        <div class="flex items-center gap-0 mt-2">
                            {{-- Step 1: Uploaded --}}
                            <div class="flex flex-col items-center">
                                <div class="w-4 h-4 rounded-full bg-emerald-500 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-2.5 h-2.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <p class="text-[9px] text-gray-400 mt-0.5 whitespace-nowrap">{{ $doc->uploaded_at?->format('d M') }}</p>
                            </div>
                            {{-- Connector --}}
                            <div class="h-px w-5 {{ $doc->status !== 'pending' ? 'bg-emerald-400' : 'bg-gray-200 dark:bg-gray-600' }} mb-3 flex-shrink-0"></div>
                            {{-- Step 2: Decision --}}
                            <div class="flex flex-col items-center">
                                @if($doc->status === 'approved')
                                    <div class="w-4 h-4 rounded-full bg-emerald-500 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-2.5 h-2.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </div>
                                    <p class="text-[9px] text-emerald-500 mt-0.5 whitespace-nowrap font-semibold">{{ $doc->reviewed_at?->format('d M') }}</p>
                                @elseif($doc->status === 'rejected')
                                    <div class="w-4 h-4 rounded-full bg-red-500 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-2.5 h-2.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </div>
                                    <p class="text-[9px] text-red-400 mt-0.5 whitespace-nowrap font-semibold">{{ $doc->reviewed_at?->format('d M') }}</p>
                                @else
                                    <div class="w-4 h-4 rounded-full border-2 border-dashed border-gray-300 dark:border-gray-600 flex-shrink-0"></div>
                                    <p class="text-[9px] text-gray-300 dark:text-gray-600 mt-0.5 whitespace-nowrap">Pending</p>
                                @endif
                            </div>
                        </div>

                        @if($doc->rejection_note)
                        <p class="text-[10px] text-red-400 italic mt-1 max-w-[160px] truncate" title="{{ $doc->rejection_note }}">{{ $doc->rejection_note }}</p>
                        @endif
                        @if($doc->reviewedBy)
                        <p class="text-[10px] text-gray-400 mt-1">
                            {{ $doc->status === 'approved' ? '✓' : '✗' }} {{ $doc->reviewedBy->name }}
                        </p>
                        @endif
                    </td>

                    {{-- Actions --}}
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-center gap-1">
                            {{-- Preview --}}
                            <button type="button"
                                    title="Preview"
                                    data-doc="{{ $previewData }}"
                                    onclick="docPreviewOpen(this)"
                                    class="w-8 h-8 flex items-center justify-center rounded-lg transition-colors text-blue-600 bg-blue-50 border border-blue-200 hover:bg-blue-100 dark:text-blue-400 dark:bg-blue-500/10 dark:border-blue-500/20 dark:hover:bg-blue-500/20">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                            @can('manage_documents')
                            {{-- Approve --}}
                            @if($doc->status !== 'approved')
                            <form method="POST" action="{{ route('admin.documents.approve', $doc) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="button" title="Approve"
                                        onclick="swalConfirmSubmit(this.closest('form'), 'Approve document?', 'This will mark the document as approved.', 'Approve', '#059669')"
                                        class="w-8 h-8 flex items-center justify-center rounded-lg transition-colors text-emerald-600 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 dark:text-emerald-400 dark:bg-emerald-500/10 dark:border-emerald-500/20 dark:hover:bg-emerald-500/20">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                </button>
                            </form>
                            @endif
                            {{-- Reject --}}
                            @if($doc->status !== 'rejected')
                            <button type="button" title="Reject"
                                    @click="$dispatch('open-reject-modal', {url: '{{ route('admin.documents.reject', $doc) }}'})"
                                    class="w-8 h-8 flex items-center justify-center rounded-lg transition-colors text-red-500 bg-red-50 border border-red-200 hover:bg-red-100 dark:text-red-400 dark:bg-red-500/10 dark:border-red-500/20 dark:hover:bg-red-500/20">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                            @endif
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-12 sm:py-16">
                        <svg class="w-12 h-12 mx-auto mb-3 text-gray-200 dark:text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <p class="text-sm font-medium text-gray-400 dark:text-gray-500">No documents found</p>
                        <a href="{{ route('admin.documents.index') }}" class="text-xs text-emerald-600 hover:underline mt-1 inline-block">Clear all filters</a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        </div>

        @if($documents->hasPages())
        <div class="px-4 sm:px-5 py-3 sm:py-4 border-t border-gray-100 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-3">
            <p class="text-xs text-gray-500 dark:text-gray-400 order-2 sm:order-1">
                Showing <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $documents->firstItem() }}–{{ $documents->lastItem() }}</span>
                of <span class="font-semibold text-gray-700 dark:text-gray-300">{{ number_format($documents->total()) }}</span>
            </p>
            <div class="order-1 sm:order-2 overflow-x-auto">{{ $documents->withQueryString()->links() }}</div>
        </div>
        @endif
    </div>

    </div>{{-- /#docRefresh --}}
</div>

{{-- ══════════════════════════════════════════════════════════
     PREVIEW SLIDE-OVER PANEL (pure JS — no Alpine)
══════════════════════════════════════════════════════════ --}}
<div id="docSlideover" style="display:none" class="fixed inset-0 z-50 flex">
    {{-- Backdrop --}}
    <div class="flex-1 bg-black/40 backdrop-blur-sm" onclick="docPreviewClose()"></div>

    {{-- Panel --}}
    <div class="w-full max-w-2xl bg-white dark:bg-gray-900 shadow-2xl flex flex-col h-full overflow-hidden transition-transform duration-300"
         onclick="event.stopPropagation()">

        {{-- Header --}}
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-white/8 flex-shrink-0">
            <div>
                <p id="pvType" class="text-sm font-bold text-gray-900 dark:text-white"></p>
                <p class="text-xs text-gray-400 mt-0.5">
                    <span id="pvStudent"></span>
                    <span class="mx-1 opacity-40">·</span>
                    <span id="pvIndex" class="font-mono"></span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a id="pvOpenLink" href="#" target="_blank"
                   class="text-xs font-medium text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-white/10 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    Open
                </a>
                <button onclick="docPreviewClose()" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/8 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Timeline --}}
        <div class="px-5 py-3 border-b border-gray-100 dark:border-white/6 flex-shrink-0 bg-gray-50 dark:bg-white/2">
            <div class="flex items-center gap-2">
                <div class="flex items-center gap-1.5">
                    <div class="w-5 h-5 rounded-full bg-emerald-500 flex items-center justify-center flex-shrink-0">
                        <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Uploaded</p>
                        <p id="pvUploadedAt" class="text-[11px] text-gray-600 dark:text-gray-300"></p>
                    </div>
                </div>
                <div id="pvConnector" class="flex-1 h-px mx-2 bg-gray-200 dark:bg-gray-700"></div>
                <div class="flex items-center gap-1.5">
                    <div id="pvDecisionIcon" class="w-5 h-5 rounded-full flex items-center justify-center flex-shrink-0"></div>
                    <div>
                        <p id="pvStatusLabel" class="text-[10px] font-bold uppercase tracking-wider text-gray-400"></p>
                        <p id="pvReviewedAt" class="text-[11px] text-gray-500 dark:text-gray-400"></p>
                        <p id="pvReviewedBy" class="text-[11px] text-gray-400" style="display:none"></p>
                    </div>
                </div>
            </div>
            <div id="pvRejectionNote" style="display:none" class="mt-2 text-xs text-red-500 dark:text-red-400 bg-red-50 dark:bg-red-900/20 rounded-lg px-3 py-2 italic"></div>
        </div>

        {{-- Document viewer --}}
        <div id="pvViewer" class="flex-1 overflow-hidden bg-gray-100 dark:bg-gray-800 relative"></div>

        {{-- Action footer --}}
        @can('manage_documents')
        <div id="pvFooter" class="flex items-center gap-3 px-5 py-4 border-t border-gray-100 dark:border-white/8 flex-shrink-0 bg-white dark:bg-gray-900">
            <button id="pvApproveBtn" type="button" onclick="pvApprove()" style="display:none"
                    class="flex-1 flex items-center justify-center gap-2 py-2.5 rounded-xl text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                Approve
            </button>
            <button id="pvRejectBtn" type="button" onclick="pvReject()" style="display:none"
                    class="flex-1 flex items-center justify-center gap-2 py-2.5 rounded-xl text-sm font-semibold border border-red-200 dark:border-red-700 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                Reject
            </button>
        </div>
        @endcan
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════
     REJECT MODAL
══════════════════════════════════════════════════════════ --}}
<div x-data="{ show: false, formUrl: '', note: '' }"
     x-cloak
     @open-reject-modal.window="formUrl=$event.detail.url; note=''; show=true; $nextTick(()=>$el.querySelector('textarea')?.focus())"
     x-show="show"
     class="fixed inset-0 z-[60] flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="show=false"></div>
    <div class="relative bg-white dark:bg-slate-900 rounded-2xl shadow-2xl w-full max-w-md z-10 overflow-hidden" @click.stop>
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-red-100 dark:bg-red-500/15 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Reject Document</h3>
            </div>
            <button @click="show=false" class="w-7 h-7 flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form :action="formUrl" method="POST" class="p-5 space-y-4">
            @csrf @method('PATCH')
            <div>
                <p class="text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wide mb-2">Quick Reason <span class="text-gray-300 font-normal normal-case">(click to fill)</span></p>
                <div class="flex flex-wrap gap-1.5 mb-3">
                    @foreach(['Blurry / unclear'=>'Document is blurry or unclear. Please re-upload a clearer copy.','Wrong document'=>'Wrong document uploaded. Please upload the correct document type.','Expired'=>'Document appears to be expired. Please upload a valid document.','Info mismatch'=>'Document information does not match your registration details.','Incomplete / cut off'=>'Document is incomplete or partially cut off. Please upload the full document.','Poor quality'=>'Poor image quality. Please scan or photograph under good lighting.'] as $chip => $reason)
                    <button type="button" @click="note = '{{ $reason }}'"
                            class="text-xs px-2.5 py-1 rounded-full border transition-colors border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-400 hover:border-red-300 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 dark:hover:text-red-400">
                        {{ $chip }}
                    </button>
                    @endforeach
                </div>
                <textarea name="rejection_note" x-model="note" rows="3" required
                    class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white resize-none focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-transparent"
                    placeholder="Or type a custom reason…"></textarea>
                <div class="flex items-center justify-between mt-1.5">
                    <p class="text-xs text-gray-400">Student will see this message.</p>
                    <p class="text-xs" :class="note.length < 5 ? 'text-red-400' : 'text-gray-400'"><span x-text="note.length"></span>/500</p>
                </div>
            </div>
            <div class="flex gap-3">
                <button type="button" @click="show=false" class="flex-1 py-2.5 rounded-xl text-sm font-medium transition-colors border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5">Cancel</button>
                <button type="submit" :disabled="note.length < 5" :class="note.length < 5 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-red-700'"
                        class="flex-1 py-2.5 bg-red-600 text-white rounded-xl text-sm font-semibold transition-colors flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    Reject Document
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════
     BULK REJECT MODAL
══════════════════════════════════════════════════════════ --}}
<div x-data="{ show: false, note: '' }"
     x-cloak
     @open-bulk-reject.window="note=''; show=true; $nextTick(()=>$el.querySelector('textarea')?.focus())"
     x-show="show"
     class="fixed inset-0 z-[60] flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="show=false"></div>
    <div class="relative bg-white dark:bg-slate-900 rounded-2xl shadow-2xl w-full max-w-md z-10 overflow-hidden" @click.stop>
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-red-100 dark:bg-red-500/15 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Bulk Reject Documents</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Same reason will be applied to all selected documents.</p>
                </div>
            </div>
            <button @click="show=false" class="w-7 h-7 flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.documents.bulk-reject') }}" id="bulk-reject-form" class="p-5 space-y-4">
            @csrf
            <div id="bulk-reject-ids"></div>
            <div>
                <p class="text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wide mb-2">Quick Reason</p>
                <div class="flex flex-wrap gap-1.5 mb-3">
                    @foreach(['Blurry / unclear'=>'Document is blurry or unclear. Please re-upload a clearer copy.','Wrong document'=>'Wrong document uploaded. Please upload the correct document type.','Expired'=>'Document appears to be expired. Please upload a valid document.','Info mismatch'=>'Document information does not match your registration details.','Incomplete / cut off'=>'Document is incomplete or partially cut off. Please upload the full document.'] as $chip => $reason)
                    <button type="button" @click="note = '{{ $reason }}'"
                            class="text-xs px-2.5 py-1 rounded-full border transition-colors border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-400 hover:border-red-300 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 dark:hover:text-red-400">
                        {{ $chip }}
                    </button>
                    @endforeach
                </div>
                <textarea name="rejection_note" x-model="note" rows="3" required
                    class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white resize-none focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-transparent"
                    placeholder="Reason for rejection…"></textarea>
                <p class="text-xs text-gray-400 mt-1.5">Students will see this message in their portal.</p>
            </div>
            <div class="flex gap-3">
                <button type="button" @click="show=false" class="flex-1 py-2.5 rounded-xl text-sm font-medium border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">Cancel</button>
                <button type="submit" :disabled="note.length < 5" :class="note.length < 5 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-red-700'"
                        class="flex-1 py-2.5 bg-red-600 text-white rounded-xl text-sm font-semibold transition-colors flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    Reject Selected
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>

// ── Alpine component ──────────────────────────────────────────────────────
function docPage() {
    return {
        selected: [],
        focusedRow: -1,

        init() {
            document.addEventListener('keydown', (e) => this.handleKey(e));
            document.addEventListener('docs-refreshed', () => { this.selected = []; this.focusedRow = -1; });
        },

        toggleAll(e) {
            const ids = Array.from(document.querySelectorAll('tr[data-row] input[type=checkbox][data-id]')).map(i => +i.dataset.id);
            this.selected = e.target.checked ? ids : [];
        },
        isSelected(id) { return this.selected.includes(id); },
        toggle(id) { const i = this.selected.indexOf(id); i === -1 ? this.selected.push(id) : this.selected.splice(i, 1); },


        openBulkReject() {
            const c = document.getElementById('bulk-reject-ids');
            c.innerHTML = '';
            this.selected.forEach(id => {
                const inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'document_ids[]'; inp.value = id;
                c.appendChild(inp);
            });
            this.$dispatch('open-bulk-reject');
        },

        handleKey(e) {
            if (['INPUT','SELECT','TEXTAREA'].includes(document.activeElement?.tagName)) return;
            const panel = document.getElementById('docSlideover');
            if (panel && panel.style.display !== 'none') { if (e.key === 'Escape') docPreviewClose(); return; }
            const rows = document.querySelectorAll('tr[data-row]');
            if (!rows.length) return;
            if (e.key==='j'||e.key==='ArrowDown') { e.preventDefault(); this.focusedRow=Math.min(this.focusedRow+1,rows.length-1); rows[this.focusedRow]?.scrollIntoView({block:'nearest'}); }
            else if (e.key==='k'||e.key==='ArrowUp') { e.preventDefault(); this.focusedRow=Math.max(this.focusedRow-1,0); rows[this.focusedRow]?.scrollIntoView({block:'nearest'}); }
            else if ((e.key==='p'||e.key==='Enter')&&this.focusedRow>=0) { e.preventDefault(); rows[this.focusedRow]?.querySelector('[data-doc]')?.click(); }
            else if (e.key==='a'&&this.focusedRow>=0) { e.preventDefault(); rows[this.focusedRow]?.querySelector('[title="Approve"]')?.click(); }
            else if (e.key==='r'&&this.focusedRow>=0) { e.preventDefault(); rows[this.focusedRow]?.querySelector('[title="Reject"]')?.click(); }
        },
    };
}

// ── AJAX filter engine ────────────────────────────────────────────────────
let _docsTimer = null;

function docsFilterFromForm() {
    const form = document.getElementById('filterForm');
    if (!form) return;
    const data = { page: 1 };
    new FormData(form).forEach((v, k) => { data[k] = v; });
    docsFilter(data);
}

function docsDebounce() {
    clearTimeout(_docsTimer);
    const spinner = document.getElementById('searchSpinner');
    if (spinner) spinner.classList.remove('hidden');
    _docsTimer = setTimeout(docsFilterFromForm, 420);
}

async function docsFilter(overrides = {}) {
    const params = new URLSearchParams(window.location.search);
    Object.entries(overrides).forEach(([k, v]) => {
        if (v === '' || v === null || v === undefined) params.delete(k);
        else params.set(k, v);
    });
    if (!('page' in overrides)) params.delete('page');

    const url = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
    history.pushState(null, '', url);

    const wrap = document.getElementById('docRefresh');
    if (wrap) wrap.style.opacity = '0.5';

    try {
        const res  = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const text = await res.text();
        const parsed = new DOMParser().parseFromString(text, 'text/html');
        const newContent = parsed.getElementById('docRefresh');
        if (wrap && newContent) {
            wrap.innerHTML = newContent.innerHTML;
            wrap.style.opacity = '1';
            Alpine.initTree(wrap);
            syncFilterForm(params);
            interceptPaginationLinks();
        }
    } catch (e) {
        console.error('Filter fetch failed', e);
        if (wrap) wrap.style.opacity = '1';
    }

    const spinner = document.getElementById('searchSpinner');
    if (spinner) spinner.classList.add('hidden');
    document.dispatchEvent(new CustomEvent('docs-refreshed'));
}

function syncFilterForm(params) {
    const form = document.getElementById('filterForm');
    if (!form) return;
    ['search','status','document_type_id','uploaded_from','uploaded_to','per_page'].forEach(k => {
        const el = form.elements[k];
        if (el) el.value = params.get(k) ?? '';
    });
}

function interceptPaginationLinks() {
    document.querySelectorAll('#docRefresh nav a[href]').forEach(a => {
        a.addEventListener('click', function(e) {
            e.preventDefault();
            const pageParam = new URL(this.href).searchParams.get('page') || 1;
            docsFilter({ page: pageParam });
        });
    });
}

document.addEventListener('DOMContentLoaded', interceptPaginationLinks);

// ── Preview panel (pure JS) ───────────────────────────────────────────────
let _pvApproveUrl = '';
let _pvRejectUrl  = '';

function docPreviewOpen(el) {
    let d;
    try {
        d = JSON.parse(el.dataset.doc);
    } catch(e) {
        _alertModal('Preview Error', 'Could not parse document data: ' + e.message);
        return;
    }

    // Header
    document.getElementById('pvType').textContent    = d.type    || '';
    document.getElementById('pvStudent').textContent = d.student || '';
    document.getElementById('pvIndex').textContent   = d.index   || '';
    document.getElementById('pvOpenLink').href       = d.serveUrl || '#';

    // Timeline
    document.getElementById('pvUploadedAt').textContent = d.uploadedAt || '—';
    const connector = document.getElementById('pvConnector');
    const icon      = document.getElementById('pvDecisionIcon');
    const label     = document.getElementById('pvStatusLabel');
    const reviewedAt = document.getElementById('pvReviewedAt');
    const reviewedBy = document.getElementById('pvReviewedBy');

    if (d.status === 'approved') {
        connector.className = 'flex-1 h-px mx-2 bg-emerald-400';
        icon.className      = 'w-5 h-5 rounded-full bg-emerald-500 flex items-center justify-center flex-shrink-0';
        icon.innerHTML      = '<svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
        label.className     = 'text-[10px] font-bold uppercase tracking-wider text-emerald-500';
        label.textContent   = 'Approved';
    } else if (d.status === 'rejected') {
        connector.className = 'flex-1 h-px mx-2 bg-red-300';
        icon.className      = 'w-5 h-5 rounded-full bg-red-500 flex items-center justify-center flex-shrink-0';
        icon.innerHTML      = '<svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';
        label.className     = 'text-[10px] font-bold uppercase tracking-wider text-red-400';
        label.textContent   = 'Rejected';
    } else {
        connector.className = 'flex-1 h-px mx-2 bg-gray-200 dark:bg-gray-700';
        icon.className      = 'w-5 h-5 rounded-full border-2 border-dashed border-gray-300 dark:border-gray-600 flex-shrink-0';
        icon.innerHTML      = '';
        label.className     = 'text-[10px] font-bold uppercase tracking-wider text-gray-400';
        label.textContent   = 'Pending Review';
    }
    reviewedAt.textContent   = d.reviewedAt || '';
    reviewedBy.textContent   = d.reviewedBy ? 'by ' + d.reviewedBy : '';
    reviewedBy.style.display = d.reviewedBy ? '' : 'none';

    // Rejection note
    const note = document.getElementById('pvRejectionNote');
    note.textContent   = d.rejectionNote || '';
    note.style.display = d.rejectionNote ? '' : 'none';

    // Viewer
    const viewer = document.getElementById('pvViewer');
    if (d.isImg) {
        viewer.innerHTML = `<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;padding:1rem;background:#f3f4f6;"><img src="${d.serveUrl}" style="max-width:100%;max-height:100%;object-fit:contain;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,.15);" alt="Document"></div>`;
    } else if (d.isPdf) {
        viewer.innerHTML = `<embed src="${d.serveUrl}" type="application/pdf" style="width:100%;height:100%;border:none;display:block;">`;
    } else {
        viewer.innerHTML = `<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;gap:12px;color:#9ca3af;"><svg style="width:48px;height:48px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg><p style="font-size:14px;">Preview not available for this file type.</p><a href="${d.serveUrl}" target="_blank" style="color:#059669;font-size:13px;">Open in new tab</a></div>`;
    }

    // Actions
    const approveBtn = document.getElementById('pvApproveBtn');
    const rejectBtn  = document.getElementById('pvRejectBtn');
    _pvApproveUrl = d.approveUrl || '';
    _pvRejectUrl  = d.rejectUrl  || '';
    if (approveBtn) approveBtn.style.display = d.approveUrl ? '' : 'none';
    if (rejectBtn)  rejectBtn.style.display  = d.rejectUrl  ? '' : 'none';

    // Show panel
    document.getElementById('docSlideover').style.display = 'flex';
}

function docPreviewClose() {
    document.getElementById('docSlideover').style.display = 'none';
    // Clear viewer to stop PDF rendering
    const viewer = document.getElementById('pvViewer');
    if (viewer) viewer.innerHTML = '';
}

async function pvApprove() {
    if (!_pvApproveUrl) return;
    const btn = document.getElementById('pvApproveBtn');
    if (btn) { btn.disabled = true; btn.textContent = 'Approving…'; }
    try {
        const res = await fetch(_pvApproveUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-HTTP-Method-Override': 'PATCH',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: new URLSearchParams({ _method: 'PATCH' }),
        });
        if (res.ok || res.status === 302) {
            docPreviewClose();
            docsFilterFromForm();
            _toast('Document approved.', 'success');
        } else {
            _alertModal('Error', 'Could not approve. Please try again.');
        }
    } catch(e) {
        _alertModal('Error', 'Connection error.');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Approve'; }
    }
}

function pvReject() {
    docPreviewClose();
    window.dispatchEvent(new CustomEvent('open-reject-modal', { detail: { url: _pvRejectUrl } }));
}

// ── Helpers ───────────────────────────────────────────────────────────────
function swalConfirmSubmit(form, title, text, confirmText, confirmColor) {
    const danger = confirmColor && (confirmColor === '#ef4444' || confirmColor === '#dc2626');
    _showModal({ title, text, confirmText: confirmText ?? 'Confirm', danger })
        .then(ok => { if (ok) form.submit(); });
}
</script>
@endpush
@endsection
