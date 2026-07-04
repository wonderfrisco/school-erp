@extends('layouts.app')
@section('page_title', 'Accession Register')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Accession Register</span>
@endsection

@section('content')
<div class="space-y-5" x-data="accessionRegisterPage()" x-init="init()">

    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Accession Register</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Official book register — {{ number_format($summary['titles']) }} title(s)</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.library.accession-register.export-excel') }}" class="inline-flex items-center gap-1.5 text-sm font-bold px-3.5 py-2 rounded-xl text-white shadow-sm transition-colors" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Excel
            </a>
            <a href="{{ route('admin.library.accession-register.export') }}" class="inline-flex items-center gap-1.5 text-sm font-bold px-3.5 py-2 rounded-xl text-white shadow-sm transition-colors" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                PDF
            </a>
        </div>
    </div>

    {{-- Summary cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @php
            $sumCards = [
                ['label' => 'Total Titles', 'value' => number_format($summary['titles']), 'color' => 'var(--primary)', 'bg' => 'color-mix(in srgb, var(--primary) 12%, white)',
                 'path' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
                ['label' => 'Total Copies', 'value' => number_format($summary['copies']), 'color' => '#3b82f6', 'bg' => 'rgba(59,130,246,0.1)',
                 'path' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
                ['label' => 'Total Acquisition Cost', 'value' => school_currency() . ' ' . number_format($summary['total_cost'], 0), 'color' => '#059669', 'bg' => 'rgba(5,150,105,0.1)',
                 'path' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['label' => 'Missing Acquisition Data', 'value' => number_format($summary['missing_acquisition']), 'color' => '#f59e0b', 'bg' => 'rgba(245,158,11,0.1)',
                 'path' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z'],
            ];
        @endphp
        @foreach($sumCards as $card)
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 text-center">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center mx-auto mb-2" style="background:{{ $card['bg'] }}">
                <svg class="w-4 h-4" style="color:{{ $card['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['path'] }}"/></svg>
            </div>
            <p class="text-lg font-black leading-none" style="color:{{ $card['color'] }}">{{ $card['value'] }}</p>
            <p class="text-[10px] font-semibold text-gray-400 mt-1">{{ $card['label'] }}</p>
        </div>
        @endforeach
    </div>

    @if($summary['duplicate_count'] > 0)
    <div class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-100 dark:border-red-900/40">
        <svg class="w-4 h-4 text-red-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
        <p class="text-xs font-semibold text-red-700 dark:text-red-400">{{ $summary['duplicate_count'] }} duplicate accession number(s) found — rows are flagged "DUP" below.</p>
    </div>
    @endif

    {{-- Search + category filter --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" x-model="search" @input.debounce.350ms="applyFilters()"
                   placeholder="Search by title, author, ISBN, accession number, or vendor…" class="form-input w-full text-sm" style="padding-left:2.25rem">
        </div>
        <div class="sm:w-48">
            <select x-model="category" @change="applyFilters()" class="form-input w-full text-sm">
                <option value="">All categories</option>
                @foreach($categories as $cat)<option value="{{ $cat }}">{{ $cat }}</option>@endforeach
            </select>
        </div>
    </div>

    <div id="accessionRegisterWrap">
        @include('admin.library._accession-register-table', ['books' => $books, 'sort' => $sort, 'direction' => $direction])
    </div>
</div>

<script>
function accessionRegisterPage() {
    return {
        search: @json(request('search', '')),
        category: @json(request('category', '')),
        init() {
            window.accessionRegisterPage = this;
            document.getElementById('accessionRegisterWrap').addEventListener('click', (e) => {
                if (!(e.target instanceof Element)) return;
                const a = e.target.closest('a[href]');
                if (!a || !a.href.includes('{{ route('admin.library.accession-register') }}')) return;
                e.preventDefault();
                this.fetchUrl(a.href);
            });
            window.addEventListener('popstate', () => this.fetchUrl(window.location.href, false));
        },
        applyFilters() {
            const u = new URL('{{ route('admin.library.accession-register') }}', window.location.origin);
            if (this.search) u.searchParams.set('search', this.search);
            if (this.category) u.searchParams.set('category', this.category);
            this.fetchUrl(u.toString());
        },
        fetchUrl(url, push = true) {
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => {
                    document.getElementById('accessionRegisterWrap').innerHTML = data.html;
                    if (push) history.pushState(null, '', url);
                })
                .catch(() => window._toast('Could not load the register.', 'error'));
        },
    };
}
</script>
@endsection
