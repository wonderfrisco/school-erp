@extends('layouts.app')
@section('page_title', 'Letter Analytics')

@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span><span>Analytics</span>
@endsection

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Letter Analytics</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Correspondence trends, SLA compliance, and staff performance.</p>
        </div>
        <div class="flex gap-2">
            @foreach([3,6,12] as $m)
            <a href="{{ request()->fullUrlWithQuery(['months'=>$m]) }}"
               class="px-3 py-1.5 text-xs rounded-full font-medium transition-colors
               {{ $months==$m ? 'bg-primary-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 hover:bg-gray-200' }}">
                {{ $m }}M
            </a>
            @endforeach
            <a href="{{ route('admin.letters.index') }}" class="btn-secondary text-sm">← Letters</a>
        </div>
    </div>

    {{-- Summary stat cards --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        @php $summaryCards = [
            ['label'=>'Total Letters',   'value'=>$summary->total,       'color'=>'blue'],
            ['label'=>'Open',            'value'=>$summary->open,        'color'=>'amber'],
            ['label'=>'Resolved',        'value'=>$summary->resolved,    'color'=>'green'],
            ['label'=>'SLA Overdue',     'value'=>$summary->overdue,     'color'=>'red'],
            ['label'=>'Urgent Open',     'value'=>$summary->urgent_open, 'color'=>'red'],
        ]; @endphp
        @foreach($summaryCards as $c)
        <div class="card p-4 text-center">
            <div class="text-3xl font-extrabold text-{{ $c['color'] }}-600 dark:text-{{ $c['color'] }}-400">{{ $c['value'] }}</div>
            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $c['label'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Monthly volume chart + by-type pie --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 card">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold text-gray-800 dark:text-gray-200">Monthly Volume</h2>
                <span class="text-xs text-gray-400">Last {{ $months }} months</span>
            </div>
            <canvas id="monthlyChart" height="220"></canvas>
        </div>
        <div class="card">
            <h2 class="text-base font-semibold text-gray-800 dark:text-gray-200 mb-4">By Category</h2>
            <canvas id="categoryChart" height="220"></canvas>
        </div>
    </div>

    {{-- SLA compliance + Priority breakdown --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

        <div class="card">
            <h2 class="text-base font-semibold text-gray-800 dark:text-gray-200 mb-4">SLA Compliance by Priority</h2>
            @if($slaCompliance->count())
            <div class="space-y-3">
                @foreach($slaCompliance as $row)
                @php $rate = $row->total > 0 ? round(($row->on_time / $row->total) * 100) : 0; @endphp
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="font-medium capitalize text-gray-700 dark:text-gray-300">{{ $row->priority }}</span>
                        <span class="text-gray-500">{{ $rate }}% on time ({{ $row->on_time }}/{{ $row->total }})</span>
                    </div>
                    <div class="h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                        <div class="h-full rounded-full {{ $rate >= 80 ? 'bg-green-500' : ($rate >= 50 ? 'bg-amber-500' : 'bg-red-500') }}"
                             style="width:{{ $rate }}%"></div>
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <p class="text-sm text-gray-400 italic">No SLA data yet.</p>
            @endif
        </div>

        <div class="card">
            <h2 class="text-base font-semibold text-gray-800 dark:text-gray-200 mb-4">Avg Response Time (days)</h2>
            @if($responseTime->count())
            <div class="space-y-3">
                @foreach($responseTime->sortBy(fn($r)=>['urgent'=>0,'high'=>1,'normal'=>2,'low'=>3][$r->priority]) as $row)
                @php
                    $avg = round($row->avg_days, 1);
                    $badgeColor = match($row->priority) { 'urgent'=>'red','high'=>'amber','normal'=>'blue',default=>'gray' };
                @endphp
                <div class="flex items-center justify-between p-2.5 rounded-lg bg-gray-50 dark:bg-gray-700/50">
                    <span class="px-2 py-0.5 rounded-full text-xs font-medium capitalize bg-{{ $badgeColor }}-100 text-{{ $badgeColor }}-700 dark:bg-{{ $badgeColor }}-900/30 dark:text-{{ $badgeColor }}-300">{{ $row->priority }}</span>
                    <div class="text-right">
                        <div class="text-lg font-bold text-gray-900 dark:text-white">{{ $avg }}d</div>
                        <div class="text-xs text-gray-400">min {{ round($row->min_days,1) }}d / max {{ round($row->max_days,1) }}d · {{ $row->count }} letters</div>
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <p class="text-sm text-gray-400 italic">No resolved letters yet.</p>
            @endif
        </div>
    </div>

    {{-- By sender type --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="card">
            <h2 class="text-base font-semibold text-gray-800 dark:text-gray-200 mb-4">By Sender Type</h2>
            <div class="space-y-2">
                @php $total = $bySenderType->sum('count'); @endphp
                @foreach($bySenderType as $row)
                @php $pct = $total > 0 ? round(($row->count/$total)*100) : 0; @endphp
                <div class="flex items-center gap-3">
                    <span class="text-xs text-gray-500 w-28 capitalize shrink-0">{{ str_replace('_',' ',$row->sender_type) }}</span>
                    <div class="flex-1 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                        <div class="h-full bg-primary-500 rounded-full" style="width:{{ $pct }}%"></div>
                    </div>
                    <span class="text-xs font-medium text-gray-700 dark:text-gray-300 w-10 text-right">{{ $row->count }}</span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Staff leaderboard --}}
        <div class="card">
            <h2 class="text-base font-semibold text-gray-800 dark:text-gray-200 mb-4">Staff Leaderboard (letters resolved)</h2>
            @if($leaderboard->count())
            <div class="space-y-2">
                @foreach($leaderboard as $i => $row)
                <div class="flex items-center gap-3 p-2 rounded-lg {{ $i===0 ? 'bg-amber-50 dark:bg-amber-900/20' : 'bg-gray-50 dark:bg-gray-700/30' }}">
                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold
                        {{ $i===0 ? 'bg-amber-400 text-white' : ($i===1 ? 'bg-gray-300 dark:bg-gray-600 text-gray-700 dark:text-gray-300' : 'bg-gray-200 dark:bg-gray-700 text-gray-500') }}">
                        {{ $i+1 }}
                    </span>
                    <div class="w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center text-primary-700 dark:text-primary-300 text-xs font-bold">
                        {{ strtoupper(substr($row->respondedBy?->name ?? '?',0,1)) }}
                    </div>
                    <span class="flex-1 text-sm font-medium text-gray-800 dark:text-gray-200">{{ $row->respondedBy?->name ?? 'Unknown' }}</span>
                    <span class="text-sm font-bold text-gray-700 dark:text-gray-300">{{ $row->closed }}</span>
                </div>
                @endforeach
            </div>
            @else
            <p class="text-sm text-gray-400 italic">No resolved letters yet.</p>
            @endif
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const isDark = document.documentElement.classList.contains('dark');
    const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
    const textColor = isDark ? '#9ca3af' : '#6b7280';

    // ── Monthly Volume Chart ────────────────────────────────────────────────
    @php
        $monthlyData = $monthly->groupBy('month')->sortKeys();
        $months_labels = $monthlyData->keys()->values();
        $incomingData  = [];
        $outgoingData  = [];
        $internalData  = [];
        foreach ($monthlyData as $m => $rows) {
            $incomingData[] = $rows->where('letter_type','incoming')->sum('count');
            $outgoingData[] = $rows->where('letter_type','outgoing')->sum('count');
            $internalData[] = $rows->where('letter_type','internal')->sum('count');
        }
    @endphp

    new Chart(document.getElementById('monthlyChart'), {
        type: 'bar',
        data: {
            labels: @json($months_labels),
            datasets: [
                { label: 'Incoming', data: @json($incomingData), backgroundColor: '#3b82f6', borderRadius: 4 },
                { label: 'Outgoing', data: @json($outgoingData), backgroundColor: '#10b981', borderRadius: 4 },
                { label: 'Internal', data: @json($internalData), backgroundColor: '#8b5cf6', borderRadius: 4 },
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { labels: { color: textColor, boxWidth: 12 } } },
            scales: {
                x: { stacked: true, grid: { color: gridColor }, ticks: { color: textColor } },
                y: { stacked: true, grid: { color: gridColor }, ticks: { color: textColor, precision: 0 }, beginAtZero: true }
            }
        }
    });

    // ── Category Doughnut ───────────────────────────────────────────────────
    @php
        $catLabels = $byCategory->pluck('letter_category')->map(fn($c)=>\App\Models\Letter::categories()[$c] ?? $c)->values();
        $catValues = $byCategory->pluck('count')->values();
    @endphp
    new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: {
            labels: @json($catLabels),
            datasets: [{
                data: @json($catValues),
                backgroundColor: ['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#ec4899','#6366f1','#84cc16'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            cutout: '65%',
            plugins: {
                legend: { position: 'bottom', labels: { color: textColor, boxWidth: 10, padding: 10 } }
            }
        }
    });
});
</script>
@endpush
