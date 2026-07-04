@extends('layouts.app')
@section('page_title', 'Library Analytics')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Analytics</span>
@endsection

@section('content')
<div class="space-y-5">

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
                 style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2H7a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Reading Analytics</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">How the catalogue is actually being used</p>
            </div>
        </div>
        <a href="{{ route('admin.library.index') }}" class="btn-secondary text-sm">← Dashboard</a>
    </div>

    {{-- Date Range Filter --}}
    <form method="GET" action="{{ route('admin.library.analytics') }}"
          class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-4">
        <div class="flex flex-wrap gap-3 items-end">
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">From</label>
                <input type="date" name="from" value="{{ $dateFrom }}" class="form-input text-sm">
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">To</label>
                <input type="date" name="to" value="{{ $dateTo }}" class="form-input text-sm">
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Trend Window</label>
                <select name="months" class="form-input text-sm">
                    @foreach([3 => '3 months', 6 => '6 months', 12 => '12 months', 24 => '24 months'] as $val => $label)
                    <option value="{{ $val }}" {{ $months == $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary text-sm">Apply</button>
            @if($dateFrom || $dateTo)
            <a href="{{ route('admin.library.analytics') }}" class="btn-secondary text-sm">Clear</a>
            @endif
        </div>
        @if($dateFrom || $dateTo)
        <p class="text-[11px] text-amber-600 dark:text-amber-400 mt-2 font-semibold">
            Filtering: {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('d M Y') : '—' }}
            → {{ $dateTo ? \Carbon\Carbon::parse($dateTo)->format('d M Y') : '—' }}
        </p>
        @endif
    </form>

    {{-- KPI Cards — dashboard style with border-top accent --}}
    @php
        $kpis = [
            ['label' => 'Total Borrowings',    'value' => number_format($totalBorrowings), 'color' => 'var(--primary)',  'bg' => 'color-mix(in srgb, var(--primary) 12%, white)',
             'path' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
            ['label' => 'Avg Borrow Duration', 'value' => round($avgBorrowDuration ?? 0, 1) . 'd', 'color' => '#8b5cf6', 'bg' => 'rgba(139,92,246,0.12)',
             'path' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['label' => 'On-time Return Rate', 'value' => $returnRate . '%', 'color' => '#059669', 'bg' => 'rgba(5,150,105,0.12)',
             'path' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['label' => 'Currently Overdue',   'value' => number_format($overdueRate), 'color' => '#ef4444', 'bg' => 'rgba(239,68,68,0.12)',
             'path' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
            ['label' => 'Never Borrowed',      'value' => number_format($neverBorrowed), 'color' => '#d97706', 'bg' => 'rgba(217,119,6,0.12)',
             'path' => 'M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['label' => 'Categories',          'value' => number_format($byCategory->count()), 'color' => '#06b6d4', 'bg' => 'rgba(6,182,212,0.12)',
             'path' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
        ];
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach($kpis as $kpi)
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3"
             style="border-top:3px solid {{ $kpi['color'] }}">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5"
                 style="background:{{ $kpi['bg'] }}">
                <svg class="w-4 h-4" style="color:{{ $kpi['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $kpi['path'] }}"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-2xl font-black leading-none truncate" style="color:{{ $kpi['color'] }}">{{ $kpi['value'] }}</p>
                <p class="text-[10px] font-semibold text-gray-400 mt-1 leading-tight">{{ $kpi['label'] }}</p>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Row 2: Trend (area line) + Category (doughnut) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Borrowing Trend</h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">
                        @if($dateFrom || $dateTo){{ $dateFrom ?? '—' }} → {{ $dateTo ?? '—' }}
                        @else Last {{ $months }} months @endif
                    </p>
                </div>
                <div class="w-8 h-8 rounded-xl flex items-center justify-center" style="background:color-mix(in srgb, var(--primary) 10%, white)">
                    <svg class="w-4 h-4" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/>
                    </svg>
                </div>
            </div>
            <div style="height:220px"><canvas id="trendChart"></canvas></div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">By Category</h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">Books per category</p>
                </div>
                <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-purple-50 dark:bg-purple-900/20">
                    <svg class="w-4 h-4 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
                    </svg>
                </div>
            </div>
            @if($byCategory->isNotEmpty())
            <div style="height:160px"><canvas id="categoryChart"></canvas></div>
            <div class="mt-3 space-y-1.5 max-h-28 overflow-y-auto">
                @php $catColors = ['#059669','#3b82f6','#8b5cf6','#f59e0b','#ef4444','#06b6d4','#f97316','#ec4899','#14b8a6','#a78bfa']; @endphp
                @foreach($byCategory as $i => $cat)
                <div class="flex items-center justify-between text-xs">
                    <span class="flex items-center gap-1.5 text-gray-500 dark:text-gray-400 truncate">
                        <span class="w-2 h-2 rounded-full flex-shrink-0" style="background:{{ $catColors[$i % count($catColors)] }}"></span>
                        {{ $cat->cat_name }}
                    </span>
                    <span class="font-bold text-gray-900 dark:text-white flex-shrink-0 ml-2">{{ $cat->book_count }}</span>
                </div>
                @endforeach
            </div>
            @else
            <p class="text-xs text-gray-400 text-center py-16">No category data yet.</p>
            @endif
        </div>
    </div>

    {{-- Row 3: Most Borrowed (horizontal bar) + Return Performance (doughnut) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Most Borrowed Titles</h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">Top 8 by borrow count</p>
                </div>
                <div class="w-8 h-8 rounded-xl flex items-center justify-center" style="background:color-mix(in srgb, var(--primary) 10%, white)">
                    <svg class="w-4 h-4" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                </div>
            </div>
            @if($mostBorrowed->where('borrowings_count', '>', 0)->isNotEmpty())
            <div style="height:260px"><canvas id="mostBorrowedChart"></canvas></div>
            @else
            <div class="flex flex-col items-center justify-center py-16 text-gray-400">
                <svg class="w-10 h-10 mb-2 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/></svg>
                <p class="text-xs">No borrowing data yet.</p>
            </div>
            @endif
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Return Performance</h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">On-time · Late · Still out</p>
                </div>
                <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-emerald-50 dark:bg-emerald-900/20">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            @if($totalBorrowings > 0)
            <div style="height:190px"><canvas id="returnPerfChart"></canvas></div>
            <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl p-2.5 bg-emerald-50 dark:bg-emerald-900/20">
                    <p class="text-lg font-black text-emerald-600 dark:text-emerald-400">{{ number_format($returnedOnTime) }}</p>
                    <p class="text-[10px] font-semibold text-emerald-600/70 dark:text-emerald-400/70 mt-0.5">On-time</p>
                </div>
                <div class="rounded-xl p-2.5 bg-amber-50 dark:bg-amber-900/20">
                    <p class="text-lg font-black text-amber-600 dark:text-amber-400">{{ number_format($returnedLate) }}</p>
                    <p class="text-[10px] font-semibold text-amber-600/70 dark:text-amber-400/70 mt-0.5">Late</p>
                </div>
                <div class="rounded-xl p-2.5 bg-blue-50 dark:bg-blue-900/20">
                    <p class="text-lg font-black text-blue-600 dark:text-blue-400">{{ number_format($stillActive) }}</p>
                    <p class="text-[10px] font-semibold text-blue-600/70 dark:text-blue-400/70 mt-0.5">Still out</p>
                </div>
            </div>
            @else
            <div class="flex flex-col items-center justify-center py-16 text-gray-400">
                <p class="text-xs">No return data yet.</p>
            </div>
            @endif
        </div>
    </div>

    {{-- Row 4: Top Readers (horizontal bar) + Peak Days (vertical bar) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Top Readers</h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">Students who borrow the most</p>
                </div>
                <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-blue-50 dark:bg-blue-900/20">
                    <svg class="w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            @if($topReaders->isNotEmpty())
            <div style="height:250px"><canvas id="topReadersChart"></canvas></div>
            @else
            <div class="flex flex-col items-center justify-center py-16 text-gray-400">
                <p class="text-xs">No borrowing data yet.</p>
            </div>
            @endif
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Peak Borrow Days</h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">Borrowings by day of week</p>
                </div>
                <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-amber-50 dark:bg-amber-900/20">
                    <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
            @if($byWeekday->sum() > 0)
            <div style="height:230px"><canvas id="weekdayChart"></canvas></div>
            @else
            <div class="flex flex-col items-center justify-center py-16 text-gray-400">
                <p class="text-xs">No data in this period.</p>
            </div>
            @endif
        </div>
    </div>

    {{-- Least Borrowed --}}
    @if($leastBorrowed->isNotEmpty())
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] flex items-center gap-3">
            <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-amber-50 dark:bg-amber-900/20">
                <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/>
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Least Borrowed</h3>
                <p class="text-[11px] text-gray-400 mt-0.5">Candidates for promotion or weeding</p>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5">
            @foreach($leastBorrowed as $i => $b)
            <div class="flex items-center gap-3 px-4 py-2.5 border-b border-gray-50 dark:border-white/[0.04]">
                <span class="w-6 h-6 rounded-lg flex items-center justify-center text-[10px] font-black flex-shrink-0 bg-amber-50 dark:bg-amber-900/20 text-amber-600">{{ $i + 1 }}</span>
                <span class="flex-1 text-xs font-semibold text-gray-900 dark:text-white truncate">{{ $b->title }}</span>
                <span class="text-[11px] font-bold flex-shrink-0 text-amber-600 dark:text-amber-400">{{ $b->borrowings_count }}×</span>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const isDark     = document.documentElement.classList.contains('dark');
    const gridColor  = isDark ? 'rgba(255,255,255,0.07)' : 'rgba(0,0,0,0.06)';
    const labelColor = isDark ? '#94a3b8' : '#9ca3af';
    const cardBg     = isDark ? '#1e293b' : '#ffffff';
    const primary    = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#10b981';
    const catColors  = ['#059669','#3b82f6','#8b5cf6','#f59e0b','#ef4444','#06b6d4','#f97316','#ec4899','#14b8a6','#a78bfa'];

    Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = labelColor;

    // ── 1. Borrowing Trend — filled area line ─────────────────────────
    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: Object.keys(@json($monthlyTrend)),
            datasets: [{
                label: 'Borrowings',
                data: Object.values(@json($monthlyTrend)),
                borderColor: primary,
                backgroundColor: primary + '22',
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointBackgroundColor: primary,
                pointBorderColor: cardBg,
                pointBorderWidth: 2,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: { grid: { color: gridColor }, border: { display: false }, ticks: { precision: 0 }, beginAtZero: true },
            },
        }
    });

    // ── 2. Category — doughnut ────────────────────────────────────────
    const catEl = document.getElementById('categoryChart');
    if (catEl) {
        new Chart(catEl, {
            type: 'doughnut',
            data: {
                labels: @json($byCategory->pluck('cat_name')),
                datasets: [{
                    data: @json($byCategory->pluck('book_count')),
                    backgroundColor: catColors,
                    borderWidth: 2,
                    borderColor: cardBg,
                    hoverOffset: 6,
                }],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                cutout: '68%',
                plugins: { legend: { display: false } },
            },
        });
    }

    // ── 3. Most Borrowed — horizontal bar ────────────────────────────
    const mbEl = document.getElementById('mostBorrowedChart');
    if (mbEl) {
        const mbBooks  = @json($mostBorrowed->take(8)->where('borrowings_count', '>', 0)->values());
        const mbLabels = mbBooks.map(b => b.title.length > 30 ? b.title.substring(0, 28) + '…' : b.title);
        const mbData   = mbBooks.map(b => b.borrowings_count);
        new Chart(mbEl, {
            type: 'bar',
            data: {
                labels: mbLabels,
                datasets: [{
                    label: 'Borrowings',
                    data: mbData,
                    backgroundColor: catColors.slice(0, mbData.length).map(c => c + 'cc'),
                    borderColor:     catColors.slice(0, mbData.length),
                    borderWidth: 1.5,
                    borderRadius: 6,
                    borderSkipped: false,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { color: gridColor }, border: { display: false }, ticks: { precision: 0 }, beginAtZero: true },
                    y: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 10 } } },
                },
            }
        });
    }

    // ── 4. Return Performance — doughnut with legend ──────────────────
    const rpEl = document.getElementById('returnPerfChart');
    if (rpEl) {
        new Chart(rpEl, {
            type: 'doughnut',
            data: {
                labels: ['On-time', 'Late return', 'Still out'],
                datasets: [{
                    data: [{{ $returnedOnTime }}, {{ $returnedLate }}, {{ $stillActive }}],
                    backgroundColor: ['#05966988', '#f59e0b88', '#3b82f688'],
                    borderColor:     ['#059669',   '#f59e0b',   '#3b82f6'],
                    borderWidth: 2,
                    hoverOffset: 6,
                }],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, padding: 14, color: labelColor, font: { size: 10 } },
                    },
                },
            },
        });
    }

    // ── 5. Top Readers — horizontal bar ──────────────────────────────
    const trEl = document.getElementById('topReadersChart');
    if (trEl) {
        const readers  = @json($topReaders->values());
        const trLabels = readers.map(r => r.student ? r.student.full_name : 'Unknown');
        const trData   = readers.map(r => r.borrow_count);
        new Chart(trEl, {
            type: 'bar',
            data: {
                labels: trLabels,
                datasets: [{
                    label: 'Books borrowed',
                    data: trData,
                    backgroundColor: primary + 'bb',
                    borderColor: primary,
                    borderWidth: 1.5,
                    borderRadius: 6,
                    borderSkipped: false,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { color: gridColor }, border: { display: false }, ticks: { precision: 0 }, beginAtZero: true },
                    y: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 10 } } },
                },
            }
        });
    }

    // ── 6. Peak Borrow Days — vertical bar (busiest day highlighted) ─
    const wdEl = document.getElementById('weekdayChart');
    if (wdEl) {
        const wdData   = @json($byWeekday);
        const wdValues = Object.values(wdData);
        const wdMax    = Math.max(...wdValues, 1);
        new Chart(wdEl, {
            type: 'bar',
            data: {
                labels: Object.keys(wdData),
                datasets: [{
                    label: 'Borrowings',
                    data: wdValues,
                    backgroundColor: wdValues.map(v => v === wdMax ? '#f59e0b' : '#f59e0b44'),
                    borderColor:     wdValues.map(v => v === wdMax ? '#d97706' : '#f59e0b88'),
                    borderWidth: 1.5,
                    borderRadius: 8,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: { grid: { color: gridColor }, border: { display: false }, ticks: { precision: 0 }, beginAtZero: true },
                },
            }
        });
    }
});
</script>
@endsection
