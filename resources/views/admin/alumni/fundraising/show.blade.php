@extends('layouts.app')
@section('page_title', $project->title)
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.fundraising.index') }}" class="hover:text-primary-600">Fundraising</a>
    <span class="mx-2">/</span><span>{{ $project->title }}</span>
@endsection

@section('content')
@php $cur = school_currency(); $pct = $project->target_amount > 0 ? min(100, floor($totals['raised'] / $project->target_amount * 100)) : 0; @endphp
<div class="space-y-5">
    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">{{ $project->title }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ $project->statusLabel() }}
                @if($project->starts_on || $project->ends_on) · {{ $project->starts_on?->format('d M Y') ?? '…' }} – {{ $project->ends_on?->format('d M Y') ?? 'open-ended' }}@endif</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.alumni.fundraising.donations.export', $project) }}" class="btn-secondary">Download CSV</a>
            <a href="{{ route('admin.alumni.fundraising.edit', $project) }}" class="btn-secondary">Edit</a>
            @if($totals['donations'] === 0)
            <form method="POST" action="{{ route('admin.alumni.fundraising.destroy', $project) }}" onsubmit="return confirm('Delete this project?')">@csrf @method('DELETE')
                <button class="btn-secondary text-red-600">Delete</button>
            </form>
            @endif
        </div>
    </div>

    @if($errors->any())
    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <div class="flex items-end justify-between gap-3 flex-wrap">
            <p class="text-2xl font-black text-gray-900 dark:text-white tabular-nums">{{ $cur }} {{ number_format($totals['raised'], 2) }}
                <span class="text-sm font-medium text-gray-400">of {{ $cur }} {{ number_format($project->target_amount, 2) }}</span></p>
            <p class="text-sm text-gray-500">{{ number_format($totals['donors']) }} {{ Str::plural('donor', $totals['donors']) }} · {{ number_format($totals['donations']) }} {{ Str::plural('gift', $totals['donations']) }}</p>
        </div>
        <div class="h-3 rounded-full bg-gray-100 dark:bg-white/10 overflow-hidden mt-3"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $pct }}%"></div></div>
        <p class="text-xs text-gray-400 mt-1">{{ $pct }}% of target</p>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card lg:col-span-2 p-0 overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-100 dark:border-white/5"><h2 class="text-sm font-bold text-gray-900 dark:text-white">Giving by year group</h2></div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02]">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Year group</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Donors</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Gifts</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @forelse($byYear as $r)
                    <tr>
                        <td class="px-5 py-2.5 font-medium text-gray-900 dark:text-white">Class of {{ $r->graduation_year }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums">{{ $r->donors }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums">{{ $r->donations }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums font-semibold">{{ number_format($r->total, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-sm text-gray-400">No gifts from alumni yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('admin.alumni.fundraising.donations.store', $project) }}" class="card space-y-3">
            @csrf
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">Record a donation</h2>
            <p class="text-[11px] text-gray-400 -mt-2">For gifts handed to the executives. Online gifts are recorded automatically.</p>
            <input type="text" name="index_number" value="{{ old('index_number') }}" maxlength="50" class="form-input" placeholder="Alumnus index number">
            <p class="text-[11px] text-gray-400 text-center">— or, for anyone else —</p>
            <input type="text" name="donor_name" value="{{ old('donor_name') }}" maxlength="150" class="form-input" placeholder="Donor name (person or company)">
            <input type="text" name="donor_phone" value="{{ old('donor_phone') }}" maxlength="20" class="form-input" placeholder="Donor phone (optional)">
            <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required class="form-input" placeholder="Amount">
            <select name="method" class="form-input">
                @foreach($methods as $key => $label)<option value="{{ $key }}" @selected(old('method') === $key)>{{ $label }}</option>@endforeach
            </select>
            <input type="text" name="note" value="{{ old('note') }}" maxlength="255" class="form-input" placeholder="Note (optional)">
            <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                <input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous')) class="rounded border-gray-300"> Anonymous on the donor wall
            </label>
            <button class="btn-primary w-full">Record donation</button>
        </form>
    </div>

    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 dark:border-white/5"><h2 class="text-sm font-bold text-gray-900 dark:text-white">Donations</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02]">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Donor</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Receipt</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Method</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Date</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @forelse($donations as $d)
                    <tr class="align-top">
                        <td class="px-5 py-2.5">
                            <p class="font-medium text-gray-900 dark:text-white">{{ $d->donorLabel() }}
                                @if($d->alumni)<span class="text-xs font-normal text-gray-400">· {{ $d->alumni->graduation_year }}</span>@endif
                                @if($d->is_anonymous)<span class="text-[10px] font-semibold text-gray-400 uppercase ml-1">anonymous</span>@endif</p>
                            @if($d->message)<p class="text-xs text-gray-500 italic">“{{ $d->message }}”</p>@endif
                            @if($d->note)<p class="text-xs text-gray-400">{{ $d->note }}</p>@endif
                        </td>
                        <td class="px-4 py-2.5 font-mono text-xs text-gray-500">{{ $d->receipt_number }}</td>
                        <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">{{ $d->methodLabel() }}@if($d->recorder)<p class="text-[11px] text-gray-400">by {{ $d->recorder->name }}</p>@endif</td>
                        <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">{{ $d->paid_at?->format('d M Y') }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums font-semibold">{{ number_format($d->amount, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-gray-400">No donations yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($donations->hasPages())<div class="px-5 py-3 border-t border-gray-100 dark:border-white/5">{{ $donations->links() }}</div>@endif
    </div>
</div>
@endsection
