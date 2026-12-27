@extends('layouts.app')
@section('page_title','Alumni Year Groups')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Year Groups</span>
@endsection

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Year Groups</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Every graduation year is a year group. Open one to set its leaders and WhatsApp group.</p>
    </div>

    <div class="card p-0 overflow-hidden">
        @if($years->isEmpty())
        <div class="py-16 text-center">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">No year groups yet</p>
            <p class="text-xs text-gray-400 mt-1">Year groups appear once alumni are added or a class graduates.</p>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                    <tr>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Year group</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Members</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Phone confirmed</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Portal accounts</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Leaders</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">WhatsApp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @foreach($years as $y)
                    @php $g = $groups->get($y->graduation_year); $pct = $y->members ? round($y->verified / $y->members * 100) : 0; @endphp
                    <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.alumni.year-groups.show', $y->graduation_year) }}" class="font-semibold text-gray-900 dark:text-white hover:text-primary-600">Class of {{ $y->graduation_year }}</a>
                            @if($g?->name)<p class="text-xs text-gray-400">{{ $g->name }}</p>@endif
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($y->members) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{ $pct }}%
                            <div class="h-1 mt-1 rounded-full bg-gray-100 dark:bg-white/10 overflow-hidden w-20 ml-auto"><div class="h-full bg-emerald-500" style="width: {{ $pct }}%"></div></div>
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($y->with_account) }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $leaders[$y->graduation_year] ?? 0 ?: '—' }}</td>
                        <td class="px-4 py-3">
                            @if($g?->whatsapp_link)<span class="text-xs font-semibold text-emerald-600">Set</span>@else<span class="text-xs text-gray-400">—</span>@endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endsection
