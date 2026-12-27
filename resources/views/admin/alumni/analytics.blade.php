@extends('layouts.app')
@section('page_title','Alumni Analytics')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Analytics</span>
@endsection

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Alumni analytics</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">How reachable and engaged alumni are, where they are, and what the association has raised.</p>
    </div>

    {{-- Reach: each step as a share of everyone on record --}}
    <div class="card">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Reach</h2>
        <p class="text-xs text-gray-400 mb-3">Share of the {{ number_format($total) }} alumni on record</p>
        <div class="space-y-2">
            @foreach($funnel as [$label, $n])
            @php $pct = $total ? round($n / $total * 100) : 0; @endphp
            <div class="grid grid-cols-12 items-center gap-3 text-sm" title="{{ $label }}: {{ number_format($n) }} ({{ $pct }}%)">
                <span class="col-span-4 sm:col-span-3 text-gray-700 dark:text-gray-200 text-xs">{{ $label }}</span>
                <div class="col-span-5 sm:col-span-7 h-2.5 rounded-full bg-gray-100 dark:bg-white/10">
                    <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-400" style="width: {{ max($n ? 2 : 0, $pct) }}%"></div>
                </div>
                <span class="col-span-3 sm:col-span-2 text-right tabular-nums text-xs text-gray-600 dark:text-gray-300">{{ number_format($n) }} · {{ $pct }}%</span>
            </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        @foreach([['Approved mentors', $mentoring['mentors']], ['Active mentorships', $mentoring['active']], ['Mentoring requests', $mentoring['requests']], ['Live opportunities', $mentoring['opportunities']]] as [$label, $value])
        <div class="rounded-2xl bg-white dark:bg-white/5 border border-gray-100 dark:border-white/8 p-4">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">{{ $label }}</p>
            <p class="text-2xl font-black text-gray-900 dark:text-white tabular-nums leading-tight mt-1">{{ number_format($value) }}</p>
        </div>
        @endforeach
    </div>

    {{-- Year groups --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 dark:border-white/5">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">Year group engagement</h2>
            <p class="text-xs text-gray-400">@if($latestDue)Dues column: share paid in full for “{{ $latestDue->title }}”.@else No open dues charge yet.@endif</p>
        </div>
        <div class="overflow-x-auto max-h-[28rem]">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02] sticky top-0">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Year group</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Members</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Phone confirmed</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">On the portal</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Dues paid</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Given ({{ school_currency() }})</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @forelse($yearGroups as $y)
                    <tr>
                        <td class="px-5 py-2"><a href="{{ route('admin.alumni.year-groups.show', $y['year']) }}" class="font-medium text-gray-900 dark:text-white hover:text-primary-600">{{ $y['year'] }}</a></td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ number_format($y['members']) }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $y['verified'] }}%</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $y['accounts'] }}%</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $y['dues'] === null ? '—' : $y['dues'].'%' }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $y['given'] > 0 ? number_format($y['given'], 2) : '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-gray-400">No alumni yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-5">
        <div class="card">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Regions of Ghana</h2>
            @include('admin.alumni._bars', ['rows' => $regions, 'empty' => 'Alumni add their region on the portal profile.'])
        </div>
        <div class="card">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Living abroad</h2>
            @include('admin.alumni._bars', ['rows' => $abroad, 'empty' => 'Nobody has said they live abroad.'])
        </div>
        <div class="card">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Industries</h2>
            @include('admin.alumni._bars', ['rows' => $industries])
        </div>
        <div class="card">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Where they studied next</h2>
            @include('admin.alumni._bars', ['rows' => $institutions, 'empty' => 'Alumni add education on the portal profile.'])
        </div>
        <div class="card">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Dues collected, by year</h2>
            @include('admin.alumni._bars', ['rows' => $duesPerYear, 'format' => 'money', 'empty' => 'No dues collected yet.'])
        </div>
        <div class="card">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Donations received, by year</h2>
            @include('admin.alumni._bars', ['rows' => $giftsPerYear, 'format' => 'money', 'empty' => 'No donations yet.'])
        </div>
    </div>
</div>
@endsection
