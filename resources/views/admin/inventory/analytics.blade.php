@extends('layouts.app')
@section('page_title', 'Inventory Analytics')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Analytics</span>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center gap-3 sm:gap-4">
        <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
            <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2H7a2 2 0 01-2-2z"/></svg>
        </div>
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Inventory Analytics</h1>
            <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Consumption trends and demand forecasting</p>
        </div>
    </div>

    {{-- KPI cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @php
            $kpis = [
                ['label' => 'Low Stock Items', 'value' => number_format($lowStockCount), 'color' => '#f59e0b', 'bg' => 'rgba(245,158,11,0.1)',
                 'path' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z'],
                ['label' => 'Expiring Within 30 Days', 'value' => number_format($expiringCount), 'color' => '#ef4444', 'bg' => 'rgba(239,68,68,0.1)',
                 'path' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['label' => 'Items Running Out Soon', 'value' => number_format($runningOut->count()), 'color' => 'var(--primary)', 'bg' => 'color-mix(in srgb, var(--primary) 12%, white)',
                 'path' => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6'],
                ['label' => 'Categories with Items', 'value' => number_format($byCategory->count()), 'color' => '#8b5cf6', 'bg' => 'rgba(139,92,246,0.1)',
                 'path' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
            ];
        @endphp
        @foreach($kpis as $kpi)
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 text-center">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center mx-auto mb-2" style="background:{{ $kpi['bg'] }}">
                <svg class="w-4 h-4" style="color:{{ $kpi['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $kpi['path'] }}"/></svg>
            </div>
            <p class="text-xl font-black leading-none" style="color:{{ $kpi['color'] }}">{{ $kpi['value'] }}</p>
            <p class="text-[10px] font-semibold text-gray-400 mt-1">{{ $kpi['label'] }}</p>
        </div>
        @endforeach
    </div>

    {{-- Smart forecast --}}
    @if($runningOut->isNotEmpty())
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06]">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Items Running Out Soon</h3>
            <p class="text-[11px] text-gray-400 mt-0.5">Based on average daily consumption over the last 90 days</p>
        </div>
        @foreach($runningOut as $item)
        <div class="flex items-center gap-3 px-5 py-2.5 border-b border-gray-50 dark:border-white/[0.04] last:border-0">
            <span class="flex-1 text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $item->name }}</span>
            <span class="text-xs text-gray-400">{{ $item->stock_remaining }} {{ $item->unit_of_measurement }} left</span>
            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full {{ $item->days_remaining <= 7 ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' }}">
                ~{{ $item->days_remaining }}d left
            </span>
        </div>
        @endforeach
    </div>
    @endif

    {{-- Charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Issuance Trend (6 months)</h3>
            <div style="height:220px"><canvas id="invTrendChart"></canvas></div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Items By Category</h3>
            <div style="height:220px">
                @if($byCategory->isNotEmpty())
                <canvas id="invCategoryChart"></canvas>
                @else
                <p class="text-xs text-gray-400 text-center py-16">No category data yet.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Most issued / top consumers --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06]">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Most Issued Items</h3>
            </div>
            @forelse($mostIssued as $i => $row)
            <div class="flex items-center gap-3 px-5 py-2.5 {{ !$loop->last ? 'border-b border-gray-50 dark:border-white/[0.04]' : '' }}">
                <span class="w-6 h-6 rounded-lg flex items-center justify-center text-[10px] font-black flex-shrink-0" style="background:color-mix(in srgb, var(--primary) 12%, white);color:var(--primary)">{{ $i + 1 }}</span>
                <span class="flex-1 text-xs font-semibold text-gray-900 dark:text-white truncate">{{ $row->item?->name ?? '—' }}</span>
                <span class="text-[11px] font-bold flex-shrink-0" style="color:var(--primary)">{{ $row->total_qty }}</span>
            </div>
            @empty
            <p class="text-center py-8 text-xs text-gray-400">No issuance data yet.</p>
            @endforelse
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06]">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Top Consumers</h3>
            </div>
            @forelse($topConsumers as $i => $row)
            <div class="flex items-center gap-3 px-5 py-2.5 {{ !$loop->last ? 'border-b border-gray-50 dark:border-white/[0.04]' : '' }}">
                <span class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-black flex-shrink-0 bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400">{{ $i + 1 }}</span>
                <span class="flex-1 text-xs font-semibold text-gray-900 dark:text-white truncate">{{ $row->recipient_name }}</span>
                <span class="text-[10px] text-gray-400 flex-shrink-0">{{ ucfirst($row->recipient_type) }}</span>
                <span class="text-[11px] font-bold text-blue-600 dark:text-blue-400 flex-shrink-0">{{ $row->total_qty }}</span>
            </div>
            @empty
            <p class="text-center py-8 text-xs text-gray-400">No issuance data yet.</p>
            @endforelse
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const isDark     = document.documentElement.classList.contains('dark');
    const gridColor  = isDark ? 'rgba(255,255,255,0.07)' : 'rgba(0,0,0,0.06)';
    const labelColor = isDark ? '#94a3b8' : '#9ca3af';
    const cardBg     = isDark ? '#1e293b' : '#ffffff';
    Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = labelColor;

    const trendData = @json($monthlyTrend);
    new Chart(document.getElementById('invTrendChart'), {
        type: 'line',
        data: {
            labels: Object.keys(trendData),
            datasets: [{ label: 'Items Issued', data: Object.values(trendData), borderColor: '{{ school_primary_color() }}', backgroundColor: '{{ school_primary_color() }}15', fill: true, tension: .4 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: { grid: { color: gridColor }, border: { display: false }, ticks: { precision: 0 } },
            },
        }
    });

    const catEl = document.getElementById('invCategoryChart');
    if (catEl) {
        const catColors = ['#059669', '#3b82f6', '#8b5cf6', '#f59e0b', '#ef4444', '#06b6d4', '#f97316', '#ec4899'];
        new Chart(catEl, {
            type: 'doughnut',
            data: {
                labels: @json($byCategory->pluck('category')),
                datasets: [{ data: @json($byCategory->pluck('item_count')), backgroundColor: catColors, borderWidth: 2, borderColor: cardBg, hoverOffset: 6 }],
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '65%', plugins: { legend: { display: false } } },
        });
    }
});
</script>
@endsection
