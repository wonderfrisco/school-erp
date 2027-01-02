{{-- Progress across terms — $progress from StudentProgressService::history(), $passMark --}}
@php $progress = $progress ?? []; $pm = $passMark ?? 50; @endphp
@if(count($progress) > 1)
@php $trend = \App\Services\StudentProgressService::trend($progress); @endphp
<div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4">
    <div class="flex items-center justify-between mb-3">
        <p class="text-sm font-semibold text-gray-800 dark:text-slate-200">Progress across terms</p>
        @if($trend !== null)
        <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $trend >= 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300' }}">
            {{ $trend >= 0 ? '+' : '' }}{{ number_format($trend, 1) }} since last term
        </span>
        @endif
    </div>
    <div class="space-y-2">
        @foreach($progress as $p)
        <div class="flex items-center gap-3 text-xs">
            <span class="w-28 shrink-0 {{ $p['current'] ? 'font-semibold text-gray-900 dark:text-white' : 'text-gray-500 dark:text-slate-400' }}">{{ $p['label'] }}</span>
            <div class="flex-1 h-2 rounded-full bg-gray-100 dark:bg-slate-700 overflow-hidden" role="img" aria-label="Average {{ $p['average'] }}">
                <div class="h-2 rounded-full {{ $p['average'] >= $pm ? 'bg-emerald-500' : 'bg-red-500' }}" style="width: {{ max(0, min(100, $p['average'])) }}%"></div>
            </div>
            <span class="w-10 text-right tabular-nums font-semibold text-gray-800 dark:text-slate-200">{{ number_format($p['average'], 1) }}</span>
            <span class="w-14 text-right tabular-nums text-gray-500 dark:text-slate-400">{{ $p['position'] ? $p['position'].'/'.$p['class_size'] : '—' }}</span>
        </div>
        @endforeach
    </div>
    <p class="text-[11px] text-gray-400 mt-2">Average score and class position each term.</p>
</div>
@endif
