@extends('layouts.app')
@section('page_title','Alumni Dues')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Dues</span>
@endsection

@section('content')
<div class="space-y-5">
    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Dues</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Association dues, and who still owes in each year group.</p>
        </div>
        <a href="{{ route('admin.alumni.dues.create') }}" class="btn-primary">New dues charge</a>
    </div>

    @unless($onlineEnabled)
    <a href="{{ route('admin.alumni.association.index') }}" class="block rounded-xl border border-amber-200 bg-amber-50 dark:bg-amber-500/10 dark:border-amber-500/25 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
        Online payment is off until the association's Paystack subaccount is set. Payments taken by executives can still be recorded. →
    </a>
    @endunless

    @error('due')<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

    <div class="card p-0 overflow-hidden">
        @if($dues->isEmpty())
        <div class="py-16 text-center">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">No dues yet</p>
            <p class="text-xs text-gray-400 mt-1">Create a dues charge, e.g. "{{ now()->year }} annual dues".</p>
        </div>
        @else
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Dues</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Amount</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Paid / members</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Collected</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @foreach($dues as ['due' => $due, 'totals' => $t])
                @php $pct = $t['expected'] > 0 ? min(100, round($t['collected'] / $t['expected'] * 100)) : 0; @endphp
                <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                    <td class="px-5 py-3">
                        <a href="{{ route('admin.alumni.dues.show', $due) }}" class="font-semibold text-gray-900 dark:text-white hover:text-primary-600">{{ $due->title }}</a>
                        @unless($due->is_active)<span class="text-[10px] font-semibold text-gray-400 uppercase ml-1">closed</span>@endunless
                        <p class="text-xs text-gray-400">{{ $due->yearsLabel() }}@if($due->due_date) · due {{ school_date($due->due_date) }}@endif</p>
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ school_currency() }} {{ number_format($due->amount, 2) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($t['paid_full']) }} / {{ number_format($t['members']) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">
                        {{ school_currency() }} {{ number_format($t['collected'], 2) }}
                        <div class="h-1 mt-1 rounded-full bg-gray-100 dark:bg-white/10 overflow-hidden w-24 ml-auto"><div class="h-full bg-emerald-500" style="width: {{ $pct }}%"></div></div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>
@endsection
