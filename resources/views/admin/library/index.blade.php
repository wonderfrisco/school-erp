@extends('layouts.app')
@section('page_title', 'Library')

@section('content')
@php
    $currency = current_school()?->currency() ?? 'GHS';
    $deltaBadge = function (?float $pct) {
        if ($pct === null) return ['label' => '', 'class' => ''];
        $up = $pct >= 0;
        return [
            'label' => ($up ? '+' : '') . $pct . '%',
            'class' => $up ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500 dark:text-red-400',
            'arrow' => $up ? 'M5 10l7-7m0 0l7 7m-7-7v18' : 'M19 14l-7 7m0 0l-7-7m7 7V3',
        ];
    };
@endphp
<div class="space-y-5">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Library Management</h1>
            <p class="text-xs text-gray-400 mt-0.5">Overview of catalogue, borrowings, and fines</p>
        </div>
        <div class="flex items-center gap-2">
            @can('issue_books')
            <a href="{{ route('admin.library.desk') }}" class="btn-primary text-sm">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h1v12H4zM8 6h1v12H8zm4 0h2v12h-2zm5 0h1v12h-1zm3 0h1v12h-1z"/></svg>
                Lending desk
            </a>
            <a href="{{ route('admin.library.issue') }}" class="btn-secondary text-sm">Issue Book</a>
            <a href="{{ route('admin.library.return-form') }}" class="btn-secondary text-sm">Return Book</a>
            @endcan
            <a href="{{ route('admin.library.clearance') }}" class="btn-secondary text-sm">Clearance</a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid gap-3" style="grid-template-columns:repeat(auto-fill, minmax(150px, 1fr))">
        @php
            $kpis = [
                ['label' => 'Total Books', 'value' => $totalBooks, 'color' => 'var(--primary)', 'bg' => 'rgba(16,185,129,0.1)', 'path' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                ['label' => 'Borrowed', 'value' => $activeBorrowings, 'color' => '#8b5cf6', 'bg' => 'rgba(139,92,246,0.1)', 'path' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
                ['label' => 'Overdue', 'value' => $overdue, 'color' => '#ef4444', 'bg' => 'rgba(239,68,68,0.1)', 'path' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'delta' => $trends['overdue']],
                ['label' => 'Issued Today', 'value' => $issuedToday, 'color' => '#f59e0b', 'bg' => 'rgba(245,158,11,0.1)', 'path' => 'M12 4v16m8-8H4', 'delta' => $trends['issued_today']],
                ['label' => 'Returned Today', 'value' => $returnedToday, 'color' => '#059669', 'bg' => 'rgba(5,150,105,0.1)', 'path' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['label' => 'This Month', 'value' => $issuedThisMonth, 'color' => '#06b6d4', 'bg' => 'rgba(6,182,212,0.1)', 'path' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'delta' => $trends['issued_month']],
                ['label' => 'Unpaid Fines', 'value' => $currency . ' ' . number_format($unpaidFines, 0), 'color' => '#ef4444', 'bg' => 'rgba(239,68,68,0.1)', 'path' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1'],
            ];
        @endphp
        @foreach($kpis as $kpi)
        @php $badge = isset($kpi['delta']) ? $deltaBadge($kpi['delta']) : null; @endphp
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3 {{ ($kpi['label'] === 'Overdue' && $overdue > 0) ? 'ring-1 ring-red-200 dark:ring-red-900/40' : '' }}"
             style="border-top:3px solid {{ $kpi['color'] }}">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5" style="background:{{ $kpi['bg'] }}">
                <svg class="w-4.5 h-4.5" style="color:{{ $kpi['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $kpi['path'] }}"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-2xl font-black leading-none truncate" style="color:{{ $kpi['color'] }}">{{ $kpi['value'] }}</p>
                <p class="text-[10px] font-semibold text-gray-400 mt-1">{{ $kpi['label'] }}</p>
                @if($badge && $badge['label'])
                <p class="text-[10px] font-bold mt-1 flex items-center gap-0.5 {{ $badge['class'] }}">
                    <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $badge['arrow'] }}"/></svg>
                    {{ $badge['label'] }}
                </p>
                @endif
            </div>
        </div>
        @endforeach
    </div>

    {{-- Charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Borrowing Trend (6 months)</h3>
            <div style="height:220px"><canvas id="monthlyTrendChart"></canvas></div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">By Category</h3>
            <div style="height:220px">
                @if($categoryBreakdown->isNotEmpty())
                <canvas id="categoryChart"></canvas>
                @else
                <p class="text-xs text-gray-400 text-center py-16">No catalogue data yet.</p>
                @endif
            </div>
        </div>
        <div class="lg:col-span-3 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Last 7 Days — Issued vs Returned</h3>
            <div style="height:180px"><canvas id="last7Chart"></canvas></div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">

    {{-- Left Column --}}
    <div class="lg:col-span-2 flex flex-col gap-4">

        {{-- Overdue Books --}}
        @if($overdueBooks->isNotEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Overdue Books ({{ $overdue }})</h3>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.library.clearance.print', ['type' => 'owing']) }}" target="_blank" class="text-[11px] font-semibold text-red-500 hover:text-red-600">Print recall list →</a>
                    <a href="{{ route('admin.library.overdue') }}" class="text-[11px] font-semibold text-primary-600 hover:underline">View all →</a>
                </div>
            </div>
            @foreach($overdueBooks as $ob)
            <div class="flex items-center gap-3 px-5 py-2.5 border-b border-gray-50 dark:border-white/[0.03] last:border-0">
                <div class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-900/20 flex items-center justify-center flex-shrink-0">
                    <svg class="w-3.5 h-3.5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-semibold text-gray-900 dark:text-white truncate">{{ $ob->book?->title ?? 'Unknown' }}</p>
                    <p class="text-[10px] text-gray-400">{{ $ob->student?->full_name ?? '—' }}</p>
                </div>
                <div class="text-right flex-shrink-0">
                    <p class="text-[11px] font-bold text-red-500">{{ $ob->due_date->diffInDays(today(), true) }}d overdue</p>
                    <p class="text-[9px] text-gray-400">Due {{ $ob->due_date?->format('d M') }}</p>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        {{-- Recent Activity --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Recent Activity</h3>
                <a href="{{ route('admin.library.books') }}" class="text-[11px] font-semibold text-primary-600 hover:underline">Browse Catalogue →</a>
            </div>
            @forelse($recentActivity as $ra)
            <div class="flex items-center gap-3 px-5 py-2.5 border-b border-gray-50 dark:border-white/[0.03] last:border-0">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 {{ $ra->returned_date ? 'bg-emerald-50 dark:bg-emerald-900/20' : 'bg-blue-50 dark:bg-blue-900/20' }}">
                    @if($ra->returned_date)
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>
                    @else
                    <svg class="w-3.5 h-3.5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4"/></svg>
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-semibold text-gray-900 dark:text-white truncate">{{ $ra->book?->title ?? 'Unknown' }}</p>
                    <p class="text-[10px] text-gray-400">{{ $ra->student?->full_name ?? $ra->staff?->full_name ?? '—' }} · {{ $ra->returned_date ? 'Returned' : 'Borrowed' }}</p>
                </div>
                <span class="text-[9px] text-gray-400 flex-shrink-0">{{ $ra->created_at?->diffForHumans() }}</span>
            </div>
            @empty
            <div class="py-8 text-center text-xs text-gray-400">No recent activity</div>
            @endforelse
        </div>
    </div>

    {{-- Right Column --}}
    <div class="flex flex-col gap-4">

        {{-- Quick Actions --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <h3 class="text-xs font-bold text-gray-900 dark:text-white mb-2.5">Quick Actions</h3>
            <div class="flex flex-col gap-1">
                <a href="{{ route('admin.library.books') }}" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                    <svg class="w-3.5 h-3.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    Manage Books
                </a>
                <a href="{{ route('admin.library.issue') }}" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                    <svg class="w-3.5 h-3.5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    Issue / Return
                </a>
                <a href="{{ route('admin.library.reservations') }}" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                    <svg class="w-3.5 h-3.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 01-2-2V5a1 1 0 011-1h16a1 1 0 011 1v1a2 2 0 01-2 2M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8"/></svg>
                    Reservations
                </a>
                <a href="{{ route('admin.library.export.excel') }}" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Export Catalogue
                </a>
            </div>
        </div>

        {{-- Library Health --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <h3 class="text-xs font-bold text-gray-900 dark:text-white mb-2.5">Library Health</h3>
            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] text-gray-500 dark:text-gray-400">Avg. Loan Duration</span>
                    <span class="text-xs font-bold text-gray-900 dark:text-white">{{ number_format($avgLoanDays, 1) }} days</span>
                </div>
                @php $totalActive = max(1, ($borrowerMix['student'] ?? 0) + ($borrowerMix['staff'] ?? 0)); @endphp
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-[11px] text-gray-500 dark:text-gray-400">Students vs Staff</span>
                        <span class="text-[10px] text-gray-400">{{ $borrowerMix['student'] ?? 0 }} / {{ $borrowerMix['staff'] ?? 0 }}</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden flex">
                        <div class="h-full bg-indigo-500" style="width:{{ round((($borrowerMix['student'] ?? 0) / $totalActive) * 100) }}%"></div>
                        <div class="h-full bg-amber-400" style="width:{{ round((($borrowerMix['staff'] ?? 0) / $totalActive) * 100) }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Reservations --}}
        @if($reservationsCount > 0)
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <div class="flex items-center justify-between mb-2.5">
                <h3 class="text-xs font-bold text-gray-900 dark:text-white">Reservations ({{ $reservationsCount }})</h3>
                <a href="{{ route('admin.library.reservations') }}" class="text-[10px] font-semibold text-primary-600 hover:underline">View all →</a>
            </div>
            @foreach($pendingReservations as $pr)
            <div class="flex items-center gap-2 py-1.5 {{ !$loop->last ? 'border-b border-gray-50 dark:border-white/[0.03]' : '' }}">
                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full flex-shrink-0 {{ $pr->status === 'ready' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' }}">{{ ucfirst($pr->status) }}</span>
                <div class="flex-1 min-w-0">
                    <p class="text-[11px] font-medium text-gray-800 dark:text-gray-200 truncate">{{ $pr->book?->title }}</p>
                    <p class="text-[9px] text-gray-400">{{ $pr->student?->full_name }}</p>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        {{-- Popular Books --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <h3 class="text-xs font-bold text-gray-900 dark:text-white mb-2.5">Most Borrowed</h3>
            @forelse($popularBooks as $pb)
            <div class="flex items-center gap-2 py-1.5 {{ !$loop->last ? 'border-b border-gray-50 dark:border-white/[0.03]' : '' }}">
                <span class="w-5 h-5 rounded-md flex items-center justify-center text-[9px] font-black flex-shrink-0" style="background:var(--primary-soft);color:var(--primary)">{{ $loop->iteration }}</span>
                <div class="flex-1 min-w-0">
                    <p class="text-[11px] font-semibold text-gray-900 dark:text-white truncate">{{ $pb->title }}</p>
                    <p class="text-[9px] text-gray-400">{{ $pb->author ?? '' }}</p>
                </div>
                <span class="text-[10px] font-bold flex-shrink-0" style="color:var(--primary)">{{ $pb->borrowings_count }}×</span>
            </div>
            @empty
            <p class="text-[11px] text-gray-400 text-center py-3">No borrowing data</p>
            @endforelse
        </div>

        {{-- Low Stock --}}
        @if($lowStock->isNotEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <h3 class="text-xs font-bold text-gray-900 dark:text-white mb-2.5">Low Stock</h3>
            @foreach($lowStock as $ls)
            <div class="flex items-center justify-between py-1 {{ !$loop->last ? 'border-b border-gray-50 dark:border-white/[0.03]' : '' }}">
                <p class="text-[11px] font-medium text-gray-700 dark:text-gray-300 truncate flex-1 mr-2">{{ $ls->title }}</p>
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded {{ $ls->quantity <= 1 ? 'bg-red-50 text-red-500 dark:bg-red-900/20 dark:text-red-400' : 'bg-amber-50 text-amber-600 dark:bg-amber-900/20 dark:text-amber-400' }}">{{ $ls->quantity }} left</span>
            </div>
            @endforeach
        </div>
        @endif
    </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var pc = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#10b981';
    var isDark = document.documentElement.classList.contains('dark');
    var gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.04)';
    var tickColor = isDark ? '#9ca3af' : '#6b7280';
    var chartOpts = {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 }, color: tickColor, padding: 12 } } },
    };

    new Chart(document.getElementById('monthlyTrendChart'), {
        type: 'bar',
        data: {
            labels: @json($monthlyStats->keys()->map(fn($m) => \Carbon\Carbon::parse($m . '-01')->format('M'))),
            datasets: [{ label: 'Borrowings', data: @json($monthlyStats->values()), backgroundColor: pc, borderRadius: 6, barThickness: 22 }],
        },
        options: { ...chartOpts, plugins: { legend: { display: false } }, scales: {
            y: { beginAtZero: true, ticks: { precision: 0, color: tickColor }, grid: { color: gridColor } },
            x: { ticks: { color: tickColor }, grid: { display: false } },
        } },
    });

    var catEl = document.getElementById('categoryChart');
    if (catEl) {
        var catColors = ['#059669', '#3b82f6', '#8b5cf6', '#f59e0b', '#ef4444', '#06b6d4', '#f97316', '#ec4899'];
        new Chart(catEl, {
            type: 'doughnut',
            data: {
                labels: @json($categoryBreakdown->pluck('cat')),
                datasets: [{ data: @json($categoryBreakdown->pluck('count')), backgroundColor: catColors, borderWidth: 0, hoverOffset: 6 }],
            },
            options: { ...chartOpts, cutout: '65%' },
        });
    }

    new Chart(document.getElementById('last7Chart'), {
        type: 'bar',
        data: {
            labels: @json($last7->pluck('label')),
            datasets: [
                { label: 'Issued', data: @json($last7->pluck('issued')), backgroundColor: '#3b82f6', borderRadius: 6, barThickness: 16 },
                { label: 'Returned', data: @json($last7->pluck('returned')), backgroundColor: '#059669', borderRadius: 6, barThickness: 16 },
            ],
        },
        options: { ...chartOpts, scales: {
            y: { beginAtZero: true, ticks: { precision: 0, color: tickColor }, grid: { color: gridColor } },
            x: { ticks: { color: tickColor }, grid: { display: false } },
        } },
    });
});
</script>
@endpush
@endsection
