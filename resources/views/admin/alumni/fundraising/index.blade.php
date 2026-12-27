@extends('layouts.app')
@section('page_title','Alumni Fundraising')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Fundraising</span>
@endsection

@section('content')
@php $cur = school_currency(); @endphp
<div class="space-y-5">
    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Fundraising</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Projects alumni can give to, and how much each year group has given.</p>
        </div>
        <a href="{{ route('admin.alumni.fundraising.create') }}" class="btn-primary">New project</a>
    </div>

    @unless($onlineEnabled)
    <a href="{{ route('admin.alumni.association.index') }}" class="block rounded-xl border border-amber-200 bg-amber-50 dark:bg-amber-500/10 dark:border-amber-500/25 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
        Online giving is off until the association's Paystack subaccount is set. Donations received by executives can still be recorded. →
    </a>
    @endunless

    @error('project')<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        @foreach([['Total raised', $cur.' '.number_format($totals['raised'], 2)], ['Donations', number_format($totals['donations'])], ['Donors', number_format($totals['donors'])], ['Average gift', $cur.' '.number_format($totals['average'], 2)]] as [$label, $value])
        <div class="rounded-2xl bg-white dark:bg-white/5 border border-gray-100 dark:border-white/8 p-4">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">{{ $label }}</p>
            <p class="text-2xl font-black text-gray-900 dark:text-white tabular-nums leading-tight mt-1">{{ $value }}</p>
        </div>
        @endforeach
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-3">
            @forelse($projects as $p)
            <a href="{{ route('admin.alumni.fundraising.show', $p) }}" class="card block hover:border-primary-300">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $p->title }}</p>
                        @if($p->summary)<p class="text-xs text-gray-500 mt-0.5 line-clamp-1">{{ $p->summary }}</p>@endif
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full flex-shrink-0
                        {{ $p->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($p->status === 'draft' ? 'bg-gray-100 text-gray-500' : 'bg-sky-50 text-sky-700') }}">{{ $p->statusLabel() }}</span>
                </div>
                <div class="h-2 rounded-full bg-gray-100 dark:bg-white/10 overflow-hidden mt-3"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $p->progress() }}%"></div></div>
                <p class="text-xs text-gray-500 mt-1.5 tabular-nums"><strong class="text-gray-900 dark:text-white">{{ $cur }} {{ number_format($p->raised(), 2) }}</strong> of {{ $cur }} {{ number_format($p->target_amount, 2) }} · {{ $p->progress() }}%</p>
            </a>
            @empty
            <div class="card py-16 text-center">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">No projects yet</p>
                <p class="text-xs text-gray-400 mt-1">Create one, e.g. "New ICT lab" or "Dormitory renovation".</p>
            </div>
            @endforelse
        </div>

        <div class="card">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">Giving by year group</h2>
            <p class="text-xs text-gray-400 mb-3">All projects, top {{ $byYear->count() }}</p>
            @php $max = max($byYear->max('total') ?? 0, 1); @endphp
            @forelse($byYear as $r)
            <div class="py-1.5">
                <div class="flex justify-between text-xs"><span class="font-semibold text-gray-700 dark:text-gray-200">Class of {{ $r->graduation_year }}</span><span class="tabular-nums text-gray-500">{{ $cur }} {{ number_format($r->total, 2) }}</span></div>
                <div class="h-1.5 rounded-full bg-gray-100 dark:bg-white/10 overflow-hidden mt-1"><div class="h-full bg-primary-500" style="width: {{ round($r->total / $max * 100) }}%"></div></div>
                <p class="text-[11px] text-gray-400 mt-0.5">{{ $r->donors }} {{ Str::plural('donor', $r->donors) }}</p>
            </div>
            @empty
            <p class="text-sm text-gray-400">No alumni donations yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
