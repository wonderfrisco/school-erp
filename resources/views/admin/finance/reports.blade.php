@extends('layouts.app')
@section('page_title', 'Finance Reports')
@section('breadcrumb')
    <a href="{{ route('admin.finance.index') }}" class="hover:text-primary-600">Finance</a>
    <span class="mx-2">/</span><span>Reports</span>
@endsection
@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
                 style="background:linear-gradient(135deg,#7c3aed,#4f46e5)">
                <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Finance Reports</h1>
                <p class="text-sm text-gray-400 mt-0.5">
                    @if($selectedTerm)
                        {{ $selectedTerm->name }} &mdash; {{ $selectedTerm->academicYear?->name }}
                    @elseif($selectedYear ?? false)
                        All Terms &mdash; {{ $selectedYear->name }}
                    @else
                        Select a term to view analytics
                    @endif
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            @if($selectedTerm || $termId === 'all')
            <div class="flex gap-2">
                <div class="text-center rounded-xl px-3 py-2" style="background:rgba(5,150,105,0.08);border:1px solid rgba(5,150,105,0.15)">
                    <p class="text-sm font-bold" style="color:#059669">{{ school_currency() }} {{ number_format($totalIncome, 2) }}</p>
                    <p class="text-[10px] text-gray-400">Income</p>
                </div>
                <div class="text-center rounded-xl px-3 py-2" style="background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.15)">
                    <p class="text-sm font-bold text-red-500">{{ school_currency() }} {{ number_format($totalExpense, 2) }}</p>
                    <p class="text-[10px] text-gray-400">Expenses</p>
                </div>
                @php $net = $totalIncome - $totalExpense; @endphp
                <div class="text-center rounded-xl px-3 py-2"
                     style="background:{{ $net >= 0 ? 'rgba(5,150,105,0.08)' : 'rgba(239,68,68,0.08)' }};border:1px solid {{ $net >= 0 ? 'rgba(5,150,105,0.15)' : 'rgba(239,68,68,0.15)' }}">
                    <p class="text-sm font-bold {{ $net >= 0 ? 'text-emerald-600' : 'text-red-500' }}">{{ school_currency() }} {{ number_format(abs($net), 2) }}</p>
                    <p class="text-[10px] text-gray-400">{{ $net >= 0 ? 'Surplus' : 'Deficit' }}</p>
                </div>
            </div>
            @endif
            <a href="{{ route('admin.finance.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                      bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                      text-gray-500 dark:text-gray-400 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Finance
            </a>
        </div>
    </div>

    {{-- Year / Term filter --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="h-1" style="background:linear-gradient(to right,#7c3aed,#4f46e5)"></div>
        <form method="GET" class="p-5"
              x-data="{
                  yearId: '{{ $yearId }}',
                  termId: '{{ $termId ?? 'all' }}',
                  allTerms: {{ $termsJson }},
                  get filteredTerms() {
                      if (!this.yearId) return this.allTerms;
                      return this.allTerms.filter(t => String(t.year_id) === String(this.yearId));
                  },
                  onYearChange() {
                      this.termId = 'all';
                      this.$nextTick(() => this.$refs.form.submit());
                  }
              }" x-ref="form">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Academic Year</label>
                    <select name="year_id" class="form-input w-full text-sm" x-model="yearId" @change="onYearChange()">
                        @foreach($academicYears as $y)
                        <option value="{{ $y->id }}">{{ $y->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Term</label>
                    <select name="term_id" class="form-input w-full text-sm" x-model="termId" @change="$refs.form.submit()">
                        <option value="all">All Terms</option>
                        <template x-for="t in filteredTerms" :key="t.id">
                            <option :value="t.id" x-text="t.name" :selected="String(t.id) === String(termId)"></option>
                        </template>
                    </select>
                </div>
            </div>
        </form>
    </div>

    @if(($selectedTerm || $termId === 'all') && ($incomeByCategory->isNotEmpty() || $expenseByCategory->isNotEmpty()))

    {{-- Monthly collection chart --}}
    @if($monthlyCollection->isNotEmpty())
    <div class="card">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">Monthly Collection</h2>
            <span class="text-xs text-gray-400">{{ $selectedTerm?->name ?? 'All Terms' }}</span>
        </div>
        <canvas id="monthlyChart" height="80"></canvas>
    </div>
    @endif

    {{-- Doughnut charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="card">
            <div class="flex items-center gap-2 mb-4">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Income by Category</h2>
                <span class="ml-auto text-xs font-semibold text-emerald-600">
                    {{ school_currency() }} {{ number_format($totalIncome, 2) }}
                </span>
            </div>
            @if($incomeByCategory->isNotEmpty())
            <div class="flex flex-col sm:flex-row gap-4 items-center">
                <div class="w-40 flex-shrink-0">
                    <canvas id="incomeChart" height="160" width="160"></canvas>
                </div>
                <div class="flex-1 min-w-0 space-y-1.5 w-full">
                    @foreach($incomeByCategory as $row)
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-gray-600 dark:text-gray-400 truncate">{{ $row->category?->name ?? 'Uncategorised' }}</span>
                        <span class="font-semibold text-gray-900 dark:text-white ml-2 flex-shrink-0">{{ school_currency() }} {{ number_format($row->total, 2) }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @else
            <p class="text-sm text-gray-400 text-center py-4">No income recorded for this term.</p>
            @endif
        </div>

        <div class="card">
            <div class="flex items-center gap-2 mb-4">
                <span class="w-2 h-2 rounded-full bg-red-500"></span>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Expenses by Category</h2>
                <span class="ml-auto text-xs font-semibold text-red-500">
                    {{ school_currency() }} {{ number_format($totalExpense, 2) }}
                </span>
            </div>
            @if($expenseByCategory->isNotEmpty())
            <div class="flex flex-col sm:flex-row gap-4 items-center">
                <div class="w-40 flex-shrink-0">
                    <canvas id="expenseChart" height="160" width="160"></canvas>
                </div>
                <div class="flex-1 min-w-0 space-y-1.5 w-full">
                    @foreach($expenseByCategory as $row)
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-gray-600 dark:text-gray-400 truncate">{{ $row->category?->name ?? 'Uncategorised' }}</span>
                        <span class="font-semibold text-gray-900 dark:text-white ml-2 flex-shrink-0">{{ school_currency() }} {{ number_format($row->total, 2) }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @else
            <p class="text-sm text-gray-400 text-center py-4">No expenses recorded for this term.</p>
            @endif
        </div>
    </div>

    {{-- Top payers + Daily trend --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Top paying students --}}
        @if($topPayers->isNotEmpty())
        <div class="card p-0 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/5">
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Top Paying Students</h2>
                <p class="text-xs text-gray-400 mt-0.5">Highest payment amounts this term</p>
            </div>
            <table class="school-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student</th>
                        <th class="hidden sm:table-cell">Class</th>
                        <th class="text-right">Paid ({{ school_currency() }})</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($topPayers as $i => $row)
                    <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                        <td class="w-8 text-gray-400 text-xs font-bold">{{ $i + 1 }}</td>
                        <td>
                            <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $row['student']->full_name }}</p>
                            <p class="text-[10px] text-gray-400 font-mono">{{ $row['student']->index_number }}</p>
                        </td>
                        <td class="text-xs text-gray-400 hidden sm:table-cell">{{ $row['student']->class?->name ?? '—' }}</td>
                        <td class="text-right font-bold text-emerald-600 dark:text-emerald-400">
                            {{ number_format($row['paid'], 2) }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        {{-- Daily income trend --}}
        @if($dailyIncome->isNotEmpty())
        <div class="card">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Daily Income Trend</h2>
            <canvas id="dailyChart" height="200"></canvas>
        </div>
        @endif

    </div>

    @elseif($selectedTerm || $termId === 'all')
    <div class="card text-center py-14 text-gray-400">
        <svg class="w-10 h-10 mx-auto mb-3 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
        <p class="text-sm">No finance data recorded for {{ $selectedTerm?->name ?? 'this period' }}.</p>
        <a href="{{ route('admin.finance.index') }}" class="text-xs text-primary-600 hover:underline mt-1 inline-block">Record a payment &rarr;</a>
    </div>
    @else
    <div class="card text-center py-14 text-gray-400">
        <svg class="w-10 h-10 mx-auto mb-3 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
        <p class="text-sm">Select a term to view reports.</p>
    </div>
    @endif

</div>
@endsection

@push('scripts')
@if(($selectedTerm || $termId === 'all') && ($incomeByCategory->isNotEmpty() || $expenseByCategory->isNotEmpty()))
<script>
const incomeColors  = ['{{ school_primary_color() }}','#3b82f6','#8b5cf6','#f59e0b','#ef4444','#06b6d4','#ec4899'];
const expenseColors = ['#ef4444','#f97316','#eab308','#84cc16','#22c55e','#06b6d4','#a78bfa'];

@if($incomeByCategory->isNotEmpty())
new Chart(document.getElementById('incomeChart'), {
    type: 'doughnut',
    data: {
        labels: @json($incomeByCategory->map(fn($r) => $r->category?->name ?? 'Uncategorised')),
        datasets: [{
            data: @json($incomeByCategory->pluck('total')),
            backgroundColor: incomeColors,
            borderWidth: 2,
            borderColor: document.documentElement.classList.contains('dark') ? '#1f2937' : '#ffffff'
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, cutout: '65%' }
});
@endif

@if($expenseByCategory->isNotEmpty())
new Chart(document.getElementById('expenseChart'), {
    type: 'doughnut',
    data: {
        labels: @json($expenseByCategory->map(fn($r) => $r->category?->name ?? 'Uncategorised')),
        datasets: [{
            data: @json($expenseByCategory->pluck('total')),
            backgroundColor: expenseColors,
            borderWidth: 2,
            borderColor: document.documentElement.classList.contains('dark') ? '#1f2937' : '#ffffff'
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, cutout: '65%' }
});
@endif

@if($monthlyCollection->isNotEmpty())
new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
        labels: @json($monthlyCollection->pluck('month')->map(fn($m) => \Carbon\Carbon::createFromFormat('Y-m', $m)->format('M Y'))),
        datasets: [{
            label: 'Collection ({{ school_currency() }})',
            data: @json($monthlyCollection->pluck('total')),
            backgroundColor: '#7c3aed',
            borderRadius: 6,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { callback: v => '{{ school_currency() }} ' + v.toLocaleString() } } }
    }
});
@endif

@if($dailyIncome->isNotEmpty())
new Chart(document.getElementById('dailyChart'), {
    type: 'line',
    data: {
        labels: @json($dailyIncome->pluck('payment_date')->map(fn($d) => \Carbon\Carbon::parse($d)->format('d M'))),
        datasets: [{
            label: 'Daily Income',
            data: @json($dailyIncome->pluck('total')),
            borderColor: '{{ school_primary_color() }}',
            backgroundColor: 'rgba(16,185,129,0.08)',
            borderWidth: 2,
            pointRadius: 3,
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
@endif
</script>
@endif
@endpush
