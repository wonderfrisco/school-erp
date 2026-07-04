@php
    $statCards = [
        ['label'=>'Visits Today',  'value'=>$stats['today'],    'color'=>'#3b82f6','bg'=>'#eff6ff','sub'=>'recorded today',        'path'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        ['label'=>'In Sick Bay',   'value'=>$stats['admitted'], 'color'=>'#f97316','bg'=>'#fff7ed','sub'=>'currently admitted',     'path'=>'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
        ['label'=>'This Month',    'value'=>$stats['month'],   'color'=>'#10b981','bg'=>'#ecfdf5','sub'=>'visits this month',       'path'=>'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['label'=>'Referred',      'value'=>$stats['referred'],'color'=>'#ef4444','bg'=>'#fef2f2','sub'=>'hospital referrals',      'path'=>'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
    ];
@endphp
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    @foreach($statCards as $sc)
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="h-1" style="background:{{ $sc['color'] }}"></div>
        <div class="p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:{{ $sc['bg'] }}">
                <svg class="w-5 h-5" style="color:{{ $sc['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $sc['path'] }}"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-2xl font-extrabold text-gray-900 dark:text-white leading-none">{{ $sc['value'] }}</p>
                <p class="text-xs font-semibold text-gray-600 dark:text-gray-300 mt-0.5 truncate">{{ $sc['label'] }}</p>
                <p class="text-[10px] text-gray-400 mt-0.5 truncate">{{ $sc['sub'] }}</p>
            </div>
        </div>
    </div>
    @endforeach
</div>
