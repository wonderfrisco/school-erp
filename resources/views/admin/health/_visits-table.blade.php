@php
    $typeColors = [
        'illness'      => ['bg'=>'#eff6ff','text'=>'#1d4ed8','label'=>'Illness'],
        'injury'       => ['bg'=>'#fff7ed','text'=>'#c2410c','label'=>'Injury'],
        'mental_health'=> ['bg'=>'#f5f3ff','text'=>'#6d28d9','label'=>'Mental Health'],
        'routine'      => ['bg'=>'#ecfdf5','text'=>'#065f46','label'=>'Routine'],
        'other'        => ['bg'=>'#f9fafb','text'=>'#374151','label'=>'Other'],
    ];
    $avatarColors = ['#10b981','#3b82f6','#8b5cf6','#f97316','#ef4444','#06b6d4','#84cc16','#f59e0b'];
    $statusMap = [
        'referred'   => ['bg'=>'#fee2e2','color'=>'#b91c1c','dot'=>'#ef4444','label'=>'Referred'],
        'sick_bay'   => ['bg'=>'#ffedd5','color'=>'#c2410c','dot'=>'#f97316','label'=>'In Sick Bay'],
        'discharged' => ['bg'=>'#d1fae5','color'=>'#065f46','dot'=>'#10b981','label'=>'Discharged'],
        'outpatient' => ['bg'=>'#dbeafe','color'=>'#1e40af','dot'=>'#3b82f6','label'=>'Outpatient'],
    ];
@endphp

@if($visits->isEmpty())
<div class="py-20 text-center">
    <div class="w-16 h-16 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center mx-auto mb-4">
        <svg class="w-8 h-8 text-emerald-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round"
                d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
        </svg>
    </div>
    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">No visits found</p>
    <p class="text-xs text-gray-400 mt-1">Try adjusting the filters or log a new clinic visit</p>
    @can('manage_health')
    <button onclick="openVisitDrawer()"
            class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2 rounded-xl text-white shadow-sm"
            style="background:linear-gradient(135deg,#10b981,#059669)">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Log First Visit
    </button>
    @endcan
</div>
@else
<table class="w-full text-sm" style="table-layout:fixed">
    <colgroup>
        <col>{{-- Student: flex --}}
        <col style="width:110px">{{-- Type: fixed, hidden <lg --}}
        <col style="width:180px">{{-- Complaint: fixed --}}
        <col style="width:150px">{{-- Diagnosis: fixed, hidden <xl --}}
        <col style="width:110px">{{-- Date: fixed --}}
        <col style="width:110px">{{-- Status: fixed --}}
        <col style="width:52px"> {{-- Actions: fixed --}}
    </colgroup>
    <thead>
        <tr class="border-b border-gray-100 dark:border-gray-700/80 bg-gray-50/70 dark:bg-gray-800/40">
            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-gray-400">Student</th>
            <th class="px-3 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-gray-400" style="display:none" id="col-type">Type</th>
            <th class="px-3 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-gray-400">Complaint</th>
            <th class="px-3 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-gray-400" style="display:none" id="col-diag">Diagnosis</th>
            <th class="px-3 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-gray-400">Date</th>
            <th class="px-3 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-gray-400">Status</th>
            <th class="px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider text-gray-400"></th>
        </tr>
    </thead>
    <tbody>
        @foreach($visits as $v)
        @php
            $tc   = $typeColors[$v->visit_type ?? 'other'] ?? $typeColors['other'];
            $hash = crc32($v->student?->full_name ?? '?');
            $aClr = $avatarColors[abs($hash) % count($avatarColors)];
            $sKey = $v->referred_to_hospital ? 'referred' : ($v->is_admitted ? 'sick_bay' : ($v->discharge_date ? 'discharged' : 'outpatient'));
            $sc   = $statusMap[$sKey];
        @endphp
        <tr class="border-b border-gray-50 dark:border-gray-700/50 hover:bg-emerald-50/30 dark:hover:bg-gray-700/20 transition-colors group">

            {{-- Student (always visible) --}}
            <td class="px-4 py-3.5 min-w-0">
                <a href="{{ route('admin.health.show', $v->student) }}" class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 text-white text-xs font-bold shadow-sm"
                         style="background:{{ $aClr }}">
                        {{ strtoupper(substr($v->student?->full_name ?? '?', 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="font-semibold text-gray-900 dark:text-gray-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors truncate leading-tight">
                            {{ $v->student?->full_name ?? 'Unknown' }}
                        </p>
                        <p class="text-xs text-gray-400 mt-0.5 truncate">{{ $v->student?->class?->name }}</p>
                        {{-- Type badge shown inline on small screens (when Type col is hidden) --}}
                        <span class="type-inline-badge mt-1 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold"
                              style="background:{{ $tc['bg'] }}; color:{{ $tc['text'] }}">{{ $tc['label'] }}</span>
                    </div>
                </a>
            </td>

            {{-- Type (hidden on small, shown via JS on lg+) --}}
            <td class="px-3 py-3.5 col-type" style="display:none">
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold"
                      style="background:{{ $tc['bg'] }}; color:{{ $tc['text'] }}">
                    {{ $tc['label'] }}
                </span>
            </td>

            {{-- Complaint (always visible) --}}
            <td class="px-3 py-3.5" style="max-width:180px">
                <p class="text-sm text-gray-700 dark:text-gray-300 truncate" title="{{ $v->complaint }}">{{ $v->complaint }}</p>
                @if($v->diagnosis)
                <p class="diag-inline text-xs text-gray-400 truncate mt-0.5" title="{{ $v->diagnosis }}">{{ $v->diagnosis }}</p>
                @endif
            </td>

            {{-- Diagnosis (hidden on small, shown via JS on xl+) --}}
            <td class="px-3 py-3.5 col-diag" style="display:none; max-width:150px">
                @if($v->diagnosis)
                <p class="text-sm text-gray-500 dark:text-gray-400 truncate" title="{{ $v->diagnosis }}">{{ $v->diagnosis }}</p>
                @else
                <span class="text-gray-300 dark:text-gray-600">—</span>
                @endif
            </td>

            {{-- Date (always visible) --}}
            <td class="px-3 py-3.5 whitespace-nowrap">
                <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $v->visit_date->format('d M Y') }}</p>
                @if($v->visit_time)
                <p class="text-xs text-gray-400 mt-0.5">{{ \Carbon\Carbon::parse($v->visit_time)->format('H:i') }}</p>
                @endif
            </td>

            {{-- Status (always visible) --}}
            <td class="px-3 py-3.5 whitespace-nowrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold"
                      style="background:{{ $sc['bg'] }}; color:{{ $sc['color'] }}">
                    <span class="w-1.5 h-1.5 rounded-full flex-shrink-0" style="background:{{ $sc['dot'] }}"></span>
                    {{ $sc['label'] }}
                </span>
                @if($v->referred_to_hospital && $v->hospital_name)
                <p class="text-[10px] text-gray-400 mt-0.5 truncate" style="max-width:100px">{{ $v->hospital_name }}</p>
                @endif
            </td>

            {{-- Actions --}}
            <td class="px-4 py-3.5 text-right">
                @include('admin.health._visit-actions', ['v' => $v])
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

@if($visits->hasPages())
<div class="px-4 py-3 border-t border-gray-100 dark:border-gray-700">{{ $visits->links() }}</div>
@endif
@endif

<style>
/* Progressive column reveal via real CSS media queries — no Tailwind JIT dependency */
@media (min-width: 1024px) {
    .col-type, #col-type { display: table-cell !important; }
    .type-inline-badge { display: none !important; }
}
@media (min-width: 1280px) {
    .col-diag, #col-diag { display: table-cell !important; }
    .diag-inline { display: none !important; }
}
</style>
