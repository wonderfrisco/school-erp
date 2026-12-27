@extends('layouts.app')
@section('page_title', $due->title)
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.dues.index') }}" class="hover:text-primary-600">Dues</a>
    <span class="mx-2">/</span><span>{{ $due->title }}</span>
@endsection

@section('content')
@php $t = $report['totals']; $cur = school_currency(); @endphp
<div class="space-y-5">
    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">{{ $due->title }}
                @unless($due->is_active)<span class="text-xs font-semibold text-gray-400 uppercase ml-1">closed</span>@endunless</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ $cur }} {{ number_format($due->amount, 2) }} each · {{ $due->yearsLabel() }}@if($due->due_date) · due {{ school_date($due->due_date) }}@endif</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.alumni.dues.edit', $due) }}" class="btn-secondary">Edit</a>
            @if($t['collected'] == 0)
            <form method="POST" action="{{ route('admin.alumni.dues.destroy', $due) }}" onsubmit="return confirm('Delete this dues charge?')">@csrf @method('DELETE')
                <button class="btn-secondary text-red-600">Delete</button>
            </form>
            @endif
        </div>
    </div>

    @if($errors->any())
    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        @foreach([['Members', number_format($t['members'])], ['Paid in full', number_format($t['paid_full'])], ['Still owe', number_format($t['owing'])], ['Collected', $cur.' '.number_format($t['collected'], 2)]] as [$label, $value])
        <div class="rounded-2xl bg-white dark:bg-white/5 border border-gray-100 dark:border-white/8 p-4">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">{{ $label }}</p>
            <p class="text-2xl font-black text-gray-900 dark:text-white tabular-nums leading-tight mt-1">{{ $value }}</p>
        </div>
        @endforeach
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        {{-- By year group --}}
        <div class="card p-0 overflow-hidden lg:col-span-2">
            <div class="px-5 py-3 border-b border-gray-100 dark:border-white/5"><h2 class="text-sm font-bold text-gray-900 dark:text-white">By year group</h2></div>
            <div class="overflow-x-auto max-h-96">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-white/[0.02] sticky top-0">
                        <tr>
                            <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Year</th>
                            <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Members</th>
                            <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Paid</th>
                            <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Part paid</th>
                            <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Owe</th>
                            <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Collected</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                        @forelse($report['years'] as $r)
                        <tr class="{{ $year === $r['year'] ? 'bg-primary-50/50 dark:bg-primary-500/10' : '' }}">
                            <td class="px-5 py-2.5"><a href="{{ route('admin.alumni.dues.show', [$due, 'year' => $r['year']]) }}" class="font-medium text-gray-900 dark:text-white hover:text-primary-600">{{ $r['year'] }}</a></td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ $r['members'] }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-emerald-600">{{ $r['paid_full'] }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-amber-600">{{ $r['part_paid'] }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-red-500">{{ $r['owing'] }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($r['collected'], 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-gray-400">No alumni in these year groups.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Record payment --}}
        <form method="POST" action="{{ route('admin.alumni.dues.payments.store', $due) }}" class="card space-y-3">
            @csrf
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">Record a payment</h2>
            <p class="text-[11px] text-gray-400 -mt-2">For money handed to an executive. Online payments are recorded automatically.</p>
            <input type="text" name="index_number" value="{{ old('index_number') }}" required maxlength="50" class="form-input" placeholder="Index number">
            <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount', $due->amount) }}" required class="form-input" placeholder="Amount">
            <select name="method" class="form-input">
                @foreach($methods as $key => $label)<option value="{{ $key }}" @selected(old('method') === $key)>{{ $label }}</option>@endforeach
            </select>
            <input type="text" name="note" value="{{ old('note') }}" maxlength="255" class="form-input" placeholder="Note, e.g. bank slip number (optional)">
            <button class="btn-primary w-full">Record payment</button>
        </form>
    </div>

    {{-- Who owes --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 dark:border-white/5 flex items-center justify-between gap-3 flex-wrap">
            <div>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Who owes{{ $year ? " — Class of $year" : '' }}</h2>
                <p class="text-xs text-gray-400">{{ number_format($owing->total()) }} {{ Str::plural('person', $owing->total()) }}
                    @if($year) · <a href="{{ route('admin.alumni.dues.show', $due) }}" class="text-primary-600 hover:underline">show all years</a>@endif</p>
            </div>
            <a href="{{ route('admin.alumni.dues.owing.export', [$due, 'year' => $year]) }}" class="btn-secondary text-xs">Download CSV</a>
        </div>
        @can('send_alumni_messages')
        @if($owing->total() > 0)
        <form method="POST" action="{{ route('admin.alumni.dues.remind', $due) }}" class="px-5 py-3 border-b border-gray-100 dark:border-white/5 flex gap-2 flex-wrap items-start" x-data="{ msg: @js("Reminder: {$due->title} ({$cur} ".number_format($due->amount, 2).") is outstanding. Pay on the alumni portal: ".route('alumni.dues', current_school()->slug)) }">
            @csrf
            <input type="hidden" name="year" value="{{ $year }}">
            <textarea name="message" x-model="msg" rows="2" maxlength="480" class="form-input flex-1 min-w-64 text-sm"></textarea>
            <div>
                <button class="btn-secondary">Send SMS reminder</button>
                <p class="text-[11px] text-gray-400 mt-1" x-text="msg.length + ' characters'"></p>
            </div>
        </form>
        @endif
        @endcan
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02]">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Name</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Index No.</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Year</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Phone</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Paid</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @forelse($owing as $a)
                    <tr>
                        <td class="px-5 py-2.5"><a href="{{ route('admin.alumni.directory.show', $a) }}" class="font-medium text-gray-900 dark:text-white hover:text-primary-600">{{ $a->full_name }}</a></td>
                        <td class="px-4 py-2.5 font-mono text-xs text-gray-500">{{ $a->index_number }}</td>
                        <td class="px-4 py-2.5">{{ $a->graduation_year }}</td>
                        <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">{{ $a->phone_number ?: '—' }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format((float) $a->paid, 2) }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-red-500">{{ number_format((float) $due->amount - (float) $a->paid, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-gray-400">Everyone has paid. 🎉</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($owing->hasPages())<div class="px-5 py-3 border-t border-gray-100 dark:border-white/5">{{ $owing->links() }}</div>@endif
    </div>

    {{-- Recent payments --}}
    <div class="card">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Recent payments</h2>
        @forelse($payments as $p)
        <div class="flex items-center justify-between gap-3 py-2 text-sm {{ !$loop->last ? 'border-b border-gray-50 dark:border-white/5' : '' }}">
            <div>
                <p class="font-medium text-gray-900 dark:text-white">{{ $p->alumni?->full_name }} <span class="text-xs text-gray-400">· {{ $p->alumni?->graduation_year }}</span></p>
                <p class="text-xs text-gray-400">{{ $p->receipt_number }} · {{ $p->methodLabel() }}@if($p->recorder) · recorded by {{ $p->recorder->name }}@endif @if($p->note) · {{ $p->note }}@endif</p>
            </div>
            <div class="text-right">
                <p class="font-semibold tabular-nums">{{ $cur }} {{ number_format($p->amount, 2) }}</p>
                <p class="text-xs text-gray-400">{{ $p->paid_at?->format('d M Y') }}</p>
            </div>
        </div>
        @empty
        <p class="text-sm text-gray-400">No payments yet.</p>
        @endforelse
    </div>
</div>
@endsection
