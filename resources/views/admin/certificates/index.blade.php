@extends('layouts.app')
@section('page_title','Certificates & Transcripts')

@section('content')

@php
    $certTotal       = $stats['certs'];
    $transTotal      = $stats['trans'];
    $pendingCount    = $stats['pending'];
    $downloadedCount = $stats['downloaded'];
    $generatedCount  = $stats['generated'] ?? ($certTotal + $transTotal - $pendingCount);
    $approvedCount   = $stats['approved'] ?? 0;
    $revokedTotal    = $revokedCertCount + $revokedTransCount;

    $statusMap = [
        'pending'    => ['dot' => 'bg-amber-400',   'cls' => 'text-amber-700 bg-amber-50 dark:bg-amber-500/15 dark:text-amber-300',   'label' => 'Pending'],
        'approved'   => ['dot' => 'bg-blue-400',    'cls' => 'text-blue-700 bg-blue-50 dark:bg-blue-500/15 dark:text-blue-300',       'label' => 'Approved'],
        'generated'  => ['dot' => 'bg-emerald-400', 'cls' => 'text-emerald-700 bg-emerald-50 dark:bg-emerald-500/15 dark:text-emerald-300', 'label' => 'Generated'],
        'downloaded' => ['dot' => 'bg-violet-400',  'cls' => 'text-violet-700 bg-violet-50 dark:bg-violet-500/15 dark:text-violet-300', 'label' => 'Downloaded'],
    ];
@endphp

<div class="space-y-5" x-data="{
    tab: '{{ request('tab','transcripts') }}',
    search: '',
    selected: [],
    showBulkRevoke: false,
    bulkRevokeReason: '',
    previewUrl: null,
    previewName: '',
    openPreview(url, name) { this.previewUrl = url; this.previewName = name; },
    closePreview()        { this.previewUrl = null; this.previewName = ''; },
    toggle(id) {
        const i = this.selected.indexOf(id);
        i === -1 ? this.selected.push(id) : this.selected.splice(i, 1);
    },
    isSelected(id)   { return this.selected.includes(id); },
    toggleAll(ids)   { this.selected = this.selected.length === ids.length ? [] : [...ids]; },
    allSelected(ids) { return ids.length > 0 && this.selected.length === ids.length; },
    someSelected()   { return this.selected.length > 0; },
    clearSelection() { this.selected = []; },
}">

{{-- ── Floating Bulk Action Bar ── --}}
<div x-show="someSelected()" x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-4"
     x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100 translate-y-0"
     x-transition:leave-end="opacity-0 translate-y-4"
     class="fixed bottom-6 left-1/2 -translate-x-1/2 z-40">
    <div class="flex items-center gap-2 bg-gray-900 dark:bg-gray-800 text-white rounded-2xl shadow-2xl px-4 py-3 border border-white/10">
        {{-- Count badge --}}
        <div class="flex items-center gap-2 pr-3 border-r border-white/15">
            <div class="w-6 h-6 rounded-lg bg-white/15 flex items-center justify-center">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <span class="text-sm font-bold tabular-nums" x-text="selected.length + ' selected'"></span>
        </div>

        {{-- Bulk Regenerate --}}
        <form method="POST" action="{{ route('admin.certificates.bulk.regenerate') }}" class="inline" id="bulkRegenForm">
            @csrf
            <template x-for="id in selected" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
            <button type="submit"
                    @click.prevent="if(confirm('Regenerate ' + selected.length + ' document(s)? Existing PDFs will be replaced.')) $el.closest('form').submit()"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Regenerate
            </button>
        </form>

        {{-- Bulk Download ZIP --}}
        <form method="POST" action="{{ route('admin.certificates.bulk.download') }}" class="inline">
            @csrf
            <template x-for="id in selected" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
            <button type="submit"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                Download ZIP
            </button>
        </form>

        {{-- Bulk Revoke --}}
        <button @click="showBulkRevoke = true; bulkRevokeReason = ''"
                class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-xl bg-red-500/20 hover:bg-red-500/30 text-red-300 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
            Revoke
        </button>

        {{-- Clear selection --}}
        <button @click="clearSelection()"
                class="w-7 h-7 flex items-center justify-center rounded-lg text-gray-400 hover:text-white hover:bg-white/10 transition-colors ml-1">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
</div>

{{-- ── Bulk Revoke Reason Modal ── --}}
<div x-show="showBulkRevoke" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     @keydown.escape.window="showBulkRevoke = false">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showBulkRevoke = false"></div>
    <div class="relative bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-md z-10 border border-gray-200 dark:border-white/10" @click.stop>
        <div class="flex items-center gap-3 px-6 py-5 border-b border-gray-100 dark:border-white/10">
            <div class="w-9 h-9 rounded-xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Bulk Revoke</h3>
                <p class="text-xs text-gray-500 mt-0.5" x-text="'Revoking ' + selected.length + ' document(s)'"></p>
            </div>
            <button @click="showBulkRevoke = false" class="ml-auto w-8 h-8 flex items-center justify-center rounded-xl text-gray-400 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="px-6 py-5">
            <div class="flex gap-3 p-3 bg-red-50 dark:bg-red-900/20 border border-red-100 dark:border-red-900/30 rounded-xl mb-4">
                <svg class="w-4 h-4 text-red-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <p class="text-xs text-red-700 dark:text-red-400">PDF files will be deleted. Database records are preserved for audit.</p>
            </div>
            <form method="POST" action="{{ route('admin.certificates.bulk.revoke') }}"
                  @submit.prevent="if(!bulkRevokeReason.trim()){ alert('Please enter a reason.'); return; } $el.submit()">
                @csrf
                <template x-for="id in selected" :key="id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <div class="mb-4">
                    <label class="form-label">Reason <span class="text-red-500">*</span></label>
                    <input type="text" name="reason" x-model="bulkRevokeReason"
                           placeholder="e.g. Issued in error, duplicate documents…"
                           class="form-input w-full" required>
                </div>
                <div class="flex gap-3">
                    <button type="button" @click="showBulkRevoke = false" class="btn-secondary flex-1">Cancel</button>
                    <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold bg-red-600 hover:bg-red-700 text-white rounded-xl transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                        Revoke All
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── Header ── --}}
<div class="flex items-center justify-between gap-4 flex-wrap">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Certificates &amp; Transcripts</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Generate and manage student leaving certificates and academic transcripts.</p>
    </div>
    <button @click="$dispatch('open-generate')"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        Generate Document
    </button>
</div>

{{-- ── Workflow Pipeline ── --}}
<div class="card p-5">
    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-4">Workflow Progress</p>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @php
        $pipeline = [
            ['label'=>'Pending',    'count'=>$pendingCount,    'icon'=>'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'color'=>'text-amber-600 dark:text-amber-400',   'bg'=>'bg-amber-50 dark:bg-amber-500/10',   'bar'=>'bg-amber-400',   'status'=>'pending'],
            ['label'=>'Approved',   'count'=>$approvedCount,   'icon'=>'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z','color'=>'text-blue-600 dark:text-blue-400',     'bg'=>'bg-blue-50 dark:bg-blue-500/10',     'bar'=>'bg-blue-400',    'status'=>'approved'],
            ['label'=>'Generated',  'count'=>$generatedCount,  'icon'=>'M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z','color'=>'text-emerald-600 dark:text-emerald-400','bg'=>'bg-emerald-50 dark:bg-emerald-500/10','bar'=>'bg-emerald-400','status'=>'generated'],
            ['label'=>'Downloaded', 'count'=>$downloadedCount, 'icon'=>'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4','color'=>'text-violet-600 dark:text-violet-400','bg'=>'bg-violet-50 dark:bg-violet-500/10','bar'=>'bg-violet-400','status'=>'downloaded'],
        ];
        $total = max(1, $certTotal + $transTotal);
        @endphp
        @foreach($pipeline as $step)
        <a href="{{ route('admin.certificates.index', array_merge(request()->except('status','tab'), ['status' => $step['status']])) }}"
           class="group relative rounded-2xl p-4 border transition-all {{ request('status') === $step['status'] ? 'border-gray-300 dark:border-white/20 shadow-sm' : 'border-gray-100 dark:border-white/5 hover:border-gray-200 dark:hover:border-white/10' }} {{ $step['bg'] }}">
            <div class="flex items-start justify-between mb-3">
                <svg class="w-5 h-5 {{ $step['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $step['icon'] }}"/>
                </svg>
                @if(request('status') === $step['status'])
                <span class="w-2 h-2 rounded-full {{ $step['bar'] }}"></span>
                @endif
            </div>
            <p class="text-2xl font-black {{ $step['color'] }} tabular-nums">{{ $step['count'] }}</p>
            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mt-0.5">{{ $step['label'] }}</p>
            <div class="mt-3 h-1 rounded-full bg-white/50 dark:bg-black/20 overflow-hidden">
                <div class="h-full rounded-full {{ $step['bar'] }} transition-all duration-500"
                     style="width:{{ $total > 0 ? min(100, round($step['count']/$total*100)) : 0 }}%"></div>
            </div>
        </a>
        @endforeach
    </div>
</div>

{{-- ── Summary chips ── --}}
<div class="flex flex-wrap items-center gap-2">
    <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-full bg-gray-100 dark:bg-white/8 text-gray-600 dark:text-gray-300">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        {{ $certTotal }} Certificates
    </span>
    <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-full bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-300">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        {{ $transTotal }} Transcripts
    </span>
    @if($revokedTotal > 0)
    <a href="{{ route('admin.certificates.index', array_merge(request()->except('show_revoked','status'), ['show_revoked' => $showRevoked ? null : 1])) }}"
       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-full transition-colors {{ $showRevoked ? 'bg-red-100 dark:bg-red-500/20 text-red-700 dark:text-red-300' : 'bg-gray-100 dark:bg-white/8 text-gray-500 hover:bg-red-50 dark:hover:bg-red-500/10 hover:text-red-600 dark:hover:text-red-400' }}">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
        {{ $revokedTotal }} Revoked
    </a>
    @endif
    @if(request('status') || request('search'))
    <a href="{{ route('admin.certificates.index', $showRevoked ? ['show_revoked'=>1] : []) }}"
       class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 underline-offset-2 hover:underline">Clear filters</a>
    @endif
</div>

{{-- ── Main Card ── --}}
<div class="card overflow-hidden p-0">

    {{-- Tab bar + search + filter ── --}}
    <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-4 pb-0 border-b border-gray-100 dark:border-white/5">

        {{-- Tabs --}}
        <div class="flex gap-1">
            @foreach([
                ['key'=>'transcripts','label'=>'Transcripts','count'=>$transTotal,'icon'=>'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z','color'=>'border-violet-600 text-violet-600 dark:text-violet-400 dark:border-violet-400'],
                ['key'=>'certificates','label'=>'Certificates','count'=>$certTotal,'icon'=>'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z','color'=>'border-emerald-600 text-emerald-600 dark:text-emerald-400 dark:border-emerald-400'],
            ] as $t)
            <button @click="tab='{{ $t['key'] }}'"
                    :class="tab==='{{ $t['key'] }}'
                        ? '{{ $t['color'] }} border-b-2'
                        : 'text-gray-500 dark:text-gray-400 border-b-2 border-transparent hover:text-gray-700 dark:hover:text-gray-200'"
                    class="px-4 pb-3 pt-1 text-sm font-semibold transition-colors flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $t['icon'] }}"/>
                </svg>
                {{ $t['label'] }}
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full"
                      :class="tab==='{{ $t['key'] }}' ? 'bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300' : 'bg-gray-100 dark:bg-white/8 text-gray-500'">
                    {{ $t['count'] }}
                </span>
            </button>
            @endforeach
        </div>

        {{-- Search + status filter ── --}}
        <div class="flex items-center gap-2 pb-3 flex-wrap">
            {{-- Live search --}}
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 pointer-events-none transition-colors"
                     :class="search ? 'text-emerald-500' : 'text-gray-400'"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text"
                       x-model="search"
                       placeholder="Search student…"
                       class="form-input h-8 text-sm w-44"
                       style="padding-left:2rem;padding-right:1.5rem;"
                       :class="search ? 'border-emerald-400 dark:border-emerald-500/50' : ''"
                       autocomplete="off">
                <button x-show="search" @click="search=''" x-cloak
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Status filter --}}
            @if(!$showRevoked)
            <form method="GET" id="statusForm">
                @foreach(request()->except('status') as $k => $v)
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
                <select name="status" onchange="document.getElementById('statusForm').submit()" class="form-input h-8 text-xs py-0 pr-7">
                    <option value="">All statuses</option>
                    @foreach(['pending','approved','generated','downloaded'] as $st)
                    <option value="{{ $st }}" {{ request('status')===$st ? 'selected':'' }}>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </form>
            @endif
        </div>
    </div>

    {{-- ── SHARED TABLE MACRO ── --}}
    @php
    $renderTable = function($items, $type, $emptyIcon, $emptyMsg, $emptyHint) use ($statusMap) {
        return ['items' => $items, 'type' => $type, 'emptyIcon' => $emptyIcon, 'emptyMsg' => $emptyMsg, 'emptyHint' => $emptyHint];
    };
    $typeColor = ['certificate' => 'text-emerald-700 bg-emerald-50 dark:bg-emerald-500/10 dark:text-emerald-300', 'transcript' => 'text-violet-700 bg-violet-50 dark:bg-violet-500/10 dark:text-violet-300'];
    @endphp

    {{-- ── CERTIFICATES TABLE ── --}}
    @php $certIds = $certificates->pluck('id')->toArray(); @endphp
    <div x-show="tab==='certificates'">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="w-10 pl-4 py-3">
                        <input type="checkbox"
                               :checked="allSelected({{ json_encode($certIds) }})"
                               @change="toggleAll({{ json_encode($certIds) }})"
                               class="w-4 h-4 rounded accent-emerald-600 cursor-pointer border-gray-300 dark:border-gray-600">
                    </th>
                    <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Student</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden sm:table-cell">Year</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell">Generated</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Requested By</th>
                    <th class="px-5 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @forelse($certificates as $cert)
                @php
                    $isRevoked = $cert->trashed();
                    $s = $isRevoked
                        ? ['dot'=>'bg-red-400','cls'=>'text-red-700 bg-red-50 dark:bg-red-500/15 dark:text-red-300','label'=>'Revoked']
                        : ($statusMap[$cert->status] ?? ['dot'=>'bg-gray-400','cls'=>'text-gray-600 bg-gray-100','label'=>ucfirst($cert->status ?? '')]);
                    $name = $cert->student?->full_name ?? '?';
                    $idx  = $cert->student?->index_number ?? '';
                @endphp
                <tr class="cert-row transition-colors duration-100"
                    :class="isSelected({{ $cert->id }}) ? 'bg-emerald-50/50 dark:bg-emerald-500/5' : '{{ $isRevoked ? 'bg-red-50/40 dark:bg-red-500/5 opacity-75' : 'hover:bg-gray-50/60 dark:hover:bg-white/[0.02]' }}'"
                    data-name="{{ strtolower($name) }}"
                    data-idx="{{ $idx }}"
                    x-show="!search.trim() || $el.dataset.name.includes(search.toLowerCase().trim()) || $el.dataset.idx.includes(search.toLowerCase().trim())">
                    <td class="w-10 pl-4 py-3.5">
                        <input type="checkbox"
                               :checked="isSelected({{ $cert->id }})"
                               @change="toggle({{ $cert->id }})"
                               class="w-4 h-4 rounded accent-emerald-600 cursor-pointer border-gray-300 dark:border-gray-600">
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-sm font-bold flex-shrink-0">
                                {{ strtoupper(substr($name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white text-sm leading-tight">{{ $name }}</p>
                                <p class="text-[11px] text-gray-400 font-mono mt-0.5">{{ $idx }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3.5 hidden sm:table-cell">
                        <span class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ $cert->academicYear?->name ?? '—' }}</span>
                    </td>
                    <td class="px-4 py-3.5">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $s['cls'] }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $s['dot'] }} flex-shrink-0 {{ $cert->status === 'downloaded' ? 'animate-pulse' : '' }}"></span>
                            {{ $s['label'] }}
                        </span>
                    </td>
                    <td class="px-4 py-3.5 hidden md:table-cell">
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $cert->generated_at?->format('d M Y') ?? '—' }}</span>
                    </td>
                    <td class="px-4 py-3.5 hidden lg:table-cell">
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $cert->requestedBy?->name ?? '—' }}</span>
                    </td>
                    <td class="px-5 py-3.5 text-right">
                        <div class="flex items-center justify-end gap-0.5">
                            @if($isRevoked)
                            <form method="POST" action="{{ route('admin.certificates.restore', $cert->id) }}" class="inline">
                                @csrf
                                <button type="submit" title="Restore"
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    Restore
                                </button>
                            </form>
                            @else
                            @if($cert->file_path)
                            <button @click="openPreview('{{ route('admin.certificates.preview', $cert->id) }}', '{{ addslashes($name) }}')"
                                    title="Preview" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                            <a href="{{ route('admin.certificates.download', $cert) }}" title="Download"
                               class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                            </a>
                            @endif
                            <button @click="$dispatch('open-regenerate', { id: {{ $cert->id }}, name: '{{ addslashes($name) }}', downloaded: {{ $cert->status === 'downloaded' ? 'true' : 'false' }} })"
                                    title="Regenerate" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-500/10 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                            <button @click="$dispatch('open-revoke', { id: {{ $cert->id }}, name: '{{ addslashes($name) }}', downloaded: {{ $cert->status === 'downloaded' ? 'true' : 'false' }} })"
                                    title="Revoke" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-red-500 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                            </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-16 text-center">
                        <div class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-white/5 flex items-center justify-center mx-auto mb-4">
                            <svg class="w-7 h-7 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">No certificates yet</p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Click <strong>Generate Document</strong> to create a student leaving certificate.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        @if($certificates->hasPages())
        <div class="px-5 py-3 border-t border-gray-100 dark:border-white/5">{{ $certificates->links() }}</div>
        @endif
    </div>

    {{-- ── TRANSCRIPTS TABLE ── --}}
    @php $transIds = $transcripts->pluck('id')->toArray(); @endphp
    <div x-show="tab==='transcripts'" x-cloak>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="w-10 pl-4 py-3">
                        <input type="checkbox"
                               :checked="allSelected({{ json_encode($transIds) }})"
                               @change="toggleAll({{ json_encode($transIds) }})"
                               class="w-4 h-4 rounded accent-violet-600 cursor-pointer border-gray-300 dark:border-gray-600">
                    </th>
                    <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Student</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden sm:table-cell">Year</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell">Generated</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Requested By</th>
                    <th class="px-5 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @forelse($transcripts as $transcript)
                @php
                    $isRevoked = $transcript->trashed();
                    $s = $isRevoked
                        ? ['dot'=>'bg-red-400','cls'=>'text-red-700 bg-red-50 dark:bg-red-500/15 dark:text-red-300','label'=>'Revoked']
                        : ($statusMap[$transcript->status] ?? ['dot'=>'bg-gray-400','cls'=>'text-gray-600 bg-gray-100','label'=>ucfirst($transcript->status ?? '')]);
                    $name = $transcript->student?->full_name ?? '?';
                    $idx  = $transcript->student?->index_number ?? '';
                @endphp
                <tr class="trans-row transition-colors duration-100"
                    :class="isSelected({{ $transcript->id }}) ? 'bg-violet-50/50 dark:bg-violet-500/5' : '{{ $isRevoked ? 'bg-red-50/40 dark:bg-red-500/5 opacity-75' : 'hover:bg-gray-50/60 dark:hover:bg-white/[0.02]' }}'"
                    data-name="{{ strtolower($name) }}"
                    data-idx="{{ $idx }}"
                    x-show="!search.trim() || $el.dataset.name.includes(search.toLowerCase().trim()) || $el.dataset.idx.includes(search.toLowerCase().trim())">
                    <td class="w-10 pl-4 py-3.5">
                        <input type="checkbox"
                               :checked="isSelected({{ $transcript->id }})"
                               @change="toggle({{ $transcript->id }})"
                               class="w-4 h-4 rounded accent-violet-600 cursor-pointer border-gray-300 dark:border-gray-600">
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-violet-100 dark:bg-violet-900/30 text-violet-700 dark:text-violet-400 flex items-center justify-center text-sm font-bold flex-shrink-0">
                                {{ strtoupper(substr($name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white text-sm leading-tight">{{ $name }}</p>
                                <p class="text-[11px] text-gray-400 font-mono mt-0.5">{{ $idx }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3.5 hidden sm:table-cell">
                        <span class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ $transcript->academicYear?->name ?? '—' }}</span>
                    </td>
                    <td class="px-4 py-3.5">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $s['cls'] }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $s['dot'] }} flex-shrink-0 {{ $transcript->status === 'downloaded' ? 'animate-pulse' : '' }}"></span>
                            {{ $s['label'] }}
                        </span>
                    </td>
                    <td class="px-4 py-3.5 hidden md:table-cell">
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $transcript->generated_at?->format('d M Y') ?? '—' }}</span>
                    </td>
                    <td class="px-4 py-3.5 hidden lg:table-cell">
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $transcript->requestedBy?->name ?? '—' }}</span>
                    </td>
                    <td class="px-5 py-3.5 text-right">
                        <div class="flex items-center justify-end gap-0.5">
                            @if($isRevoked)
                            <form method="POST" action="{{ route('admin.certificates.restore', $transcript->id) }}" class="inline">
                                @csrf
                                <button type="submit" title="Restore"
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    Restore
                                </button>
                            </form>
                            @else
                            @if($transcript->file_path)
                            <button @click="openPreview('{{ route('admin.certificates.preview', $transcript->id) }}', '{{ addslashes($name) }}')"
                                    title="Preview" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                            <a href="{{ route('admin.certificates.download', $transcript) }}" title="Download"
                               class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-violet-600 dark:text-violet-400 hover:bg-violet-50 dark:hover:bg-violet-500/10 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                            </a>
                            @endif
                            <button @click="$dispatch('open-regenerate', { id: {{ $transcript->id }}, name: '{{ addslashes($name) }}', downloaded: {{ $transcript->status === 'downloaded' ? 'true' : 'false' }} })"
                                    title="Regenerate" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-500/10 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                            <button @click="$dispatch('open-revoke', { id: {{ $transcript->id }}, name: '{{ addslashes($name) }}', downloaded: {{ $transcript->status === 'downloaded' ? 'true' : 'false' }} })"
                                    title="Revoke" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-red-500 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                            </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-16 text-center">
                        <div class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-white/5 flex items-center justify-center mx-auto mb-4">
                            <svg class="w-7 h-7 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">No transcripts yet</p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Click <strong>Generate Document</strong> to create an academic transcript.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        @if($transcripts->hasPages())
        <div class="px-5 py-3 border-t border-gray-100 dark:border-white/5">{{ $transcripts->links() }}</div>
        @endif
    </div>

</div>{{-- end main card --}}

{{-- ── PDF PREVIEW PANEL ── --}}
<div x-show="previewUrl" x-cloak
     x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 flex" @keydown.escape.window="closePreview()">

    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="closePreview()"></div>

    <div x-show="previewUrl"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
         class="relative ml-auto w-full max-w-3xl h-full bg-white dark:bg-gray-900 shadow-2xl flex flex-col">

        <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-200 dark:border-white/10 flex-shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="previewName + ' — Document'"></p>
                    <p class="text-xs text-gray-400">PDF Preview</p>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                <a :href="previewUrl.replace('/preview', '/download')"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                    Download
                </a>
                <button @click="closePreview()"
                        class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/[0.08] transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <div class="flex-1 overflow-hidden bg-gray-100 dark:bg-gray-800">
            <template x-if="previewUrl">
                <embed :src="previewUrl" type="application/pdf" style="width:100%;height:100%;border:none;display:block;">
            </template>
        </div>
    </div>
</div>

</div>{{-- end main x-data --}}

{{-- ══════════════════════════════════════════════════════════════ --}}
{{-- GENERATE DOCUMENT MODAL                                         --}}
{{-- ══════════════════════════════════════════════════════════════ --}}
<div x-data="{
        open: false,
        type: 'transcript',
        student: '',
        studentName: '',
        query: '',
        results: [],
        searching: false,
        showResults: false,
        searchStudents() {
            if (this.query.length < 2) { this.results = []; this.showResults = false; return; }
            this.searching = true;
            fetch('{{ route('admin.certificates.students.search') }}?q=' + encodeURIComponent(this.query), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => { this.results = data; this.showResults = data.length > 0; this.searching = false; })
            .catch(() => { this.searching = false; });
        },
        selectStudent(s) {
            this.student     = s.id;
            this.studentName = s.full_name;
            this.query       = s.full_name + ' — ' + s.index_number;
            this.showResults = false;
        },
        clearStudent() { this.student = ''; this.studentName = ''; this.query = ''; this.results = []; }
     }"
     @open-generate.window="open = true"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     @keydown.escape.window="open = false">

    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="open = false"></div>

    <div class="relative bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-md z-10 border border-gray-200 dark:border-white/10" @click.stop>

        <div class="flex items-center gap-3 px-6 py-5 border-b border-gray-100 dark:border-white/10">
            <div class="w-9 h-9 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Generate Document</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Create a certificate or transcript for a student</p>
            </div>
            <button @click="open = false"
                    class="ml-auto w-8 h-8 flex items-center justify-center rounded-xl text-gray-400 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST"
              :action="student ? '/admin/certificates/' + student + '/generate' : '#'"
              @submit.prevent="if(!student){ alert('Please select a student first.'); return; } $el.submit();"
              class="px-6 py-5 space-y-4">
            @csrf

            <div>
                <label class="form-label">Document Type</label>
                <div class="grid grid-cols-2 gap-2 mt-1">
                    @foreach([['transcript','Academic Transcript','M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z','border-violet-500 bg-violet-50 dark:bg-violet-900/20 text-violet-700 dark:text-violet-400'],['certificate','Leaving Certificate','M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z','border-emerald-500 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400']] as [$val,$lbl,$ico,$active])
                    <label class="relative cursor-pointer">
                        <input type="radio" name="type" value="{{ $val }}" x-model="type" class="sr-only">
                        <div :class="type === '{{ $val }}' ? '{{ $active }}' : 'border-gray-200 dark:border-white/10 text-gray-500 dark:text-gray-400 hover:border-gray-300'"
                             class="flex items-center gap-2 border-2 rounded-xl px-3 py-2.5 text-sm font-medium transition-all">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ico }}"/></svg>
                            {{ $lbl }}
                        </div>
                    </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="form-label">Student <span class="text-red-500">*</span></label>
                <div class="relative">
                    <input type="hidden" name="_student_id_placeholder" :value="student">
                    <div class="relative">
                        <input type="text" x-model="query"
                               @input.debounce.300ms="searchStudents()"
                               @focus="if(results.length) showResults = true"
                               @click.away="showResults = false"
                               placeholder="Type name or index number…"
                               class="form-input w-full pr-8" autocomplete="off" required>
                        <div class="absolute right-2.5 top-1/2 -translate-y-1/2">
                            <svg x-show="searching" class="w-4 h-4 text-gray-400 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                            <button x-show="student && !searching" type="button" @click="clearStudent()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                    <div x-show="showResults" x-cloak
                         class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-white/10 rounded-xl shadow-xl overflow-hidden max-h-48 overflow-y-auto">
                        <template x-for="s in results" :key="s.id">
                            <button type="button" @click="selectStudent(s)"
                                    class="w-full flex items-center gap-3 px-3 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-white/[0.05] transition-colors">
                                <div class="w-7 h-7 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-[11px] font-bold flex-shrink-0"
                                     x-text="s.full_name.charAt(0).toUpperCase()"></div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="s.full_name"></p>
                                    <p class="text-[11px] text-gray-400 font-mono" x-text="s.index_number + (s.class_name ? ' · ' + s.class_name : '')"></p>
                                </div>
                            </button>
                        </template>
                        <div x-show="results.length === 0 && !searching && query.length >= 2"
                             class="px-4 py-3 text-sm text-gray-400 text-center">No students found</div>
                    </div>
                </div>
                <p x-show="student" class="text-xs text-emerald-600 dark:text-emerald-400 mt-1 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    <span x-text="studentName + ' selected'"></span>
                </p>
            </div>

            <div>
                <label class="form-label">Academic Year <span class="text-red-500">*</span></label>
                <select name="academic_year_id" class="form-input w-full" required>
                    @foreach($years as $year)
                    <option value="{{ $year->id }}" {{ $year->is_active ? 'selected' : '' }}>
                        {{ $year->name }}{{ $year->is_active ? ' (Current)' : '' }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-3 pt-1">
                <button type="button" @click="open = false" class="btn-secondary flex-1">Cancel</button>
                <button type="submit"
                        :class="type === 'transcript' ? 'bg-violet-600 hover:bg-violet-700 focus:ring-violet-500' : 'bg-emerald-600 hover:bg-emerald-700'"
                        class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-white rounded-xl transition-colors shadow-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    Generate
                </button>
            </div>
        </form>
    </div>
</div>

{{-- REGENERATE MODAL --}}
<div x-data="{ open: false, id: null, name: '', downloaded: false, loading: false }"
     @open-regenerate.window="open = true; loading = false; id = $event.detail.id; name = $event.detail.name; downloaded = $event.detail.downloaded"
     x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"
     @keydown.escape.window="if(!loading) open = false">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="if(!loading) open = false"></div>
    <div class="relative bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-md z-10 border border-gray-200 dark:border-white/10" @click.stop>
        <div class="flex items-center gap-3 px-6 py-5 border-b border-gray-100 dark:border-white/10">
            <div class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Regenerate Document</h3>
                <p class="text-xs text-gray-500 mt-0.5" x-text="'For: ' + name"></p>
            </div>
            <button @click="if(!loading) open = false" class="ml-auto w-8 h-8 flex items-center justify-center rounded-xl text-gray-400 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="px-6 py-5">
            <div x-show="downloaded" class="mb-4 flex gap-3 p-3.5 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl">
                <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <div>
                    <p class="text-xs font-bold text-amber-800 dark:text-amber-400">This document was already downloaded</p>
                    <p class="text-xs text-amber-700 dark:text-amber-500 mt-0.5">A new version will replace the stored file. If submitted to a third party, the stored version will no longer match.</p>
                </div>
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-5">The existing PDF will be deleted and a new one generated using the latest student data. This cannot be undone.</p>
            <form method="POST" :action="'/admin/certificates/' + id + '/regenerate'" @submit="loading = true">
                @csrf
                <div class="flex gap-3">
                    <button type="button" @click="open = false" :disabled="loading" class="btn-secondary flex-1 disabled:opacity-50">Cancel</button>
                    <button type="submit" :disabled="loading"
                            class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold bg-amber-500 hover:bg-amber-600 disabled:bg-amber-400 text-white rounded-xl transition-colors">
                        <svg x-show="loading" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                        <svg x-show="!loading" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span x-text="loading ? 'Generating…' : 'Yes, Regenerate'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- REVOKE MODAL --}}
<div x-data="{ open: false, id: null, name: '', downloaded: false, reason: '' }"
     @open-revoke.window="open = true; id = $event.detail.id; name = $event.detail.name; downloaded = $event.detail.downloaded; reason = ''"
     x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"
     @keydown.escape.window="open = false">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="open = false"></div>
    <div class="relative bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-md z-10 border border-gray-200 dark:border-white/10" @click.stop>
        <div class="flex items-center gap-3 px-6 py-5 border-b border-gray-100 dark:border-white/10">
            <div class="w-9 h-9 rounded-xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Revoke Document</h3>
                <p class="text-xs text-gray-500 mt-0.5" x-text="'For: ' + name"></p>
            </div>
            <button @click="open = false" class="ml-auto w-8 h-8 flex items-center justify-center rounded-xl text-gray-400 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="px-6 py-5">
            <div x-show="downloaded" class="mb-4 flex gap-3 p-3.5 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl">
                <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <div>
                    <p class="text-xs font-bold text-red-800 dark:text-red-400">This document was already downloaded</p>
                    <p class="text-xs text-red-700 dark:text-red-500 mt-0.5">Revoking will mark QR verification as <strong>REVOKED</strong> but the physical copy already distributed cannot be recalled.</p>
                </div>
            </div>
            <div class="flex gap-3 p-3 bg-blue-50 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-900/30 rounded-xl mb-4">
                <svg class="w-4 h-4 text-blue-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="text-xs text-blue-700 dark:text-blue-400">The database record is <strong>preserved</strong> for audit purposes. Only the PDF file is deleted.</p>
            </div>
            <form method="POST" :action="'/admin/certificates/' + id"
                  @submit.prevent="if(!reason.trim()){ alert('Please enter a reason for revoking.'); return; } $el.submit();">
                @csrf @method('DELETE')
                <div class="mb-4">
                    <label class="form-label">Reason for Revoking <span class="text-red-500">*</span></label>
                    <input type="text" name="reason" x-model="reason"
                           placeholder="e.g. Issued in error, student name correction…"
                           class="form-input w-full" required>
                </div>
                <div class="flex gap-3">
                    <button type="button" @click="open = false" class="btn-secondary flex-1">Cancel</button>
                    <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold bg-red-600 hover:bg-red-700 text-white rounded-xl transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                        Revoke Document
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
