@extends('student.layout')
@section('page_title', 'My Fees')

@section('content')
<div class="space-y-6">

    <div class="flex items-center justify-between gap-4 flex-wrap">
        <h1 class="text-xl font-bold text-gray-900">My Fees</h1>
        <form method="GET">
            <select name="term_id" class="text-sm border border-gray-200 rounded-lg px-3 py-1.5" onchange="this.form.submit()">
                @foreach($terms as $t)
                <option value="{{ $t->id }}" {{ $selectedTerm?->id == $t->id ? 'selected' : '' }}>
                    {{ $t->name }} â€” {{ $t->academicYear?->name }}
                </option>
                @endforeach
            </select>
        </form>
    </div>

    @if(!$selectedTerm)
    <div class="bg-white rounded-2xl border border-gray-200 p-8 text-center text-gray-400">
        <p class="text-sm">No term selected.</p>
    </div>
    @else

    {{-- â”€â”€ Summary â”€â”€ --}}
    @php $balance = $totalBilled - $totalPaid; @endphp
    <div class="grid grid-cols-3 gap-3">
        <div class="bg-white rounded-2xl border border-gray-200 p-4 text-center">
            <p class="text-xl font-bold text-gray-900">{{ school_currency() }} {{ number_format($totalBilled, 2) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Total Billed</p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-4 text-center">
            <p class="text-xl font-bold text-emerald-600">{{ school_currency() }} {{ number_format($totalPaid, 2) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Total Paid</p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-4 text-center">
            <p class="text-xl font-bold {{ $balance > 0 ? 'text-red-500' : 'text-emerald-600' }}">
                {{ school_currency() }} {{ number_format(abs($balance), 2) }}
            </p>
            <p class="text-xs text-gray-400 mt-0.5">
                {{ $balance > 0 ? 'Outstanding' : ($balance < 0 ? 'Overpaid' : 'Cleared') }}
            </p>
        </div>
    </div>

    @if($balance > 0)
    <div class="bg-amber-50 border border-amber-200 rounded-2xl px-4 py-3 text-sm text-amber-700">
        You have an outstanding balance of <strong>{{ school_currency() }} {{ number_format($balance, 2) }}</strong> for {{ $selectedTerm->name }}.
        Please visit the finance office to settle your fees.
    </div>
    @elseif($totalBilled > 0)
    <div class="bg-emerald-50 border border-emerald-200 rounded-2xl px-4 py-3 text-sm text-emerald-700">
        All fees for {{ $selectedTerm->name }} have been paid. Thank you!
    </div>
    @endif

    {{-- â”€â”€ Fee Schedule â”€â”€ --}}
    @if($schedules->isNotEmpty())
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100">
            <p class="text-sm font-bold text-gray-900">Fee Schedule</p>
            <p class="text-xs text-gray-400 mt-0.5">What you are billed for {{ $selectedTerm->name }}</p>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Fee Type</th>
                    <th class="px-5 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Amount ({{ school_currency() }})</th>
                    <th class="px-5 py-2.5 text-center text-[11px] font-semibold text-gray-500 uppercase hidden sm:table-cell">Due Date</th>
                    <th class="px-5 py-2.5 text-center text-[11px] font-semibold text-gray-500 uppercase">Type</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($schedules as $sch)
                <tr>
                    <td class="px-5 py-3 font-medium text-gray-900">{{ $sch->feeCategory?->name }}</td>
                    <td class="px-5 py-3 text-right font-bold text-gray-900">{{ number_format($sch->amount, 2) }}</td>
                    <td class="px-5 py-3 text-center text-xs text-gray-400 hidden sm:table-cell">
                        {{ $sch->due_date?->format('d M Y') ?? 'â€”' }}
                    </td>
                    <td class="px-5 py-3 text-center">
                        @if($sch->feeCategory?->is_compulsory)
                        <span class="text-[10px] font-semibold text-red-600 bg-red-50 px-2 py-0.5 rounded-full">Compulsory</span>
                        @else
                        <span class="text-[10px] font-semibold text-gray-500 bg-gray-100 px-2 py-0.5 rounded-full">Optional</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-gray-50 border-t border-gray-200">
                <tr>
                    <td class="px-5 py-3 font-bold text-gray-900">Total</td>
                    <td class="px-5 py-3 text-right font-bold text-gray-900">{{ number_format($totalBilled, 2) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @elseif($student->class_id)
    <div class="bg-white rounded-2xl border border-gray-200 p-8 text-center text-gray-400">
        <p class="text-sm">No fee schedule set for {{ $selectedTerm->name }} yet.</p>
    </div>
    @else
    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-sm text-amber-700">
        You have not been assigned to a class yet. Fee information will be available once you are fully admitted.
    </div>
    @endif

    {{-- â”€â”€ Payment History â”€â”€ --}}
    @if($payments->isNotEmpty())
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100">
            <p class="text-sm font-bold text-gray-900">Payment History</p>
            <p class="text-xs text-gray-400 mt-0.5">Payments recorded for {{ $selectedTerm->name }}</p>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Date</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Receipt No.</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase hidden sm:table-cell">Category</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase hidden sm:table-cell">Method</th>
                    <th class="px-5 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Amount ({{ school_currency() }})</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($payments as $pay)
                <tr>
                    <td class="px-5 py-3 text-gray-600">{{ $pay->payment_date->format('d M Y') }}</td>
                    <td class="px-5 py-3 font-mono text-xs text-gray-700">{{ $pay->receipt_number }}</td>
                    <td class="px-5 py-3 text-gray-500 hidden sm:table-cell text-xs">{{ $pay->category?->name ?? 'â€”' }}</td>
                    <td class="px-5 py-3 text-gray-500 hidden sm:table-cell text-xs capitalize">
                        {{ str_replace('_', ' ', $pay->payment_method) }}
                    </td>
                    <td class="px-5 py-3 text-right font-bold text-emerald-600">{{ number_format($pay->amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-gray-50 border-t border-gray-200">
                <tr>
                    <td colspan="4" class="px-5 py-3 font-bold text-gray-900">Total Paid</td>
                    <td class="px-5 py-3 text-right font-bold text-emerald-600">{{ number_format($totalPaid, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif

    @endif {{-- end selectedTerm guard --}}
</div>
@endsection

