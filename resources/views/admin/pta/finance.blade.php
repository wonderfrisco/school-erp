@extends('layouts.app')
@section('page_title', 'PTA Finance')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Finance</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showDue: false, showExpense: false }">

<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">PTA Finance</h1>
            <p class="text-xs text-gray-400 mt-0.5">Dues, expenses, and budget tracking</p>
        </div>
    </div>
    <div class="flex items-center gap-2">
        <button @click="showDue = true" class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white" style="background:var(--primary)">+ Record Due</button>
        <button @click="showExpense = true" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">+ Expense</button>
    </div>
</div>

{{-- KPIs --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-emerald-500"></div>
        <p class="text-2xl font-black text-emerald-600">{{ school_money($totalIncome) }}</p><p class="text-[10px] text-gray-400 mt-1">Dues Collected</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-red-500"></div>
        <p class="text-2xl font-black text-red-500">{{ school_money($totalExpense) }}</p><p class="text-[10px] text-gray-400 mt-1">Total Expenses</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-blue-500"></div>
        <p class="text-2xl font-black {{ $balance >= 0 ? 'text-blue-600' : 'text-red-500' }}">{{ school_money($balance) }}</p><p class="text-[10px] text-gray-400 mt-1">Balance</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5" style="background:var(--primary)"></div>
        @php $pct = $totalTarget > 0 ? round($totalIncome / $totalTarget * 100) : 0; @endphp
        <p class="text-2xl font-black" style="color:var(--primary)">{{ $pct }}%</p><p class="text-[10px] text-gray-400 mt-1">Collection Rate</p></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Dues --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Dues ({{ $dues->total() }})</h3>
        </div>
        <div class="divide-y divide-gray-50 dark:divide-gray-700/50 max-h-80 overflow-y-auto">
            @forelse($dues as $d)
            <div class="px-5 py-2.5 flex items-center gap-3">
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-medium text-gray-700 dark:text-gray-300 truncate">{{ $d->member?->user?->name }}</p>
                    <p class="text-[9px] text-gray-400">{{ school_money($d->paid_amount) }} / {{ school_money($d->amount) }}</p>
                </div>
                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full {{ $d->status === 'paid' ? 'bg-emerald-50 text-emerald-600' : ($d->status === 'partial' ? 'bg-amber-50 text-amber-600' : 'bg-red-50 text-red-500') }}">{{ $d->status }}</span>
            </div>
            @empty
            <div class="py-6 text-center text-xs text-gray-400">No dues recorded</div>
            @endforelse
        </div>
        @if($dues->hasPages())<div class="p-3 border-t border-gray-100 dark:border-gray-700">{{ $dues->links() }}</div>@endif
    </div>

    {{-- Expenses --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Expenses ({{ $expenses->count() }})</h3>
        </div>
        <div class="divide-y divide-gray-50 dark:divide-gray-700/50 max-h-80 overflow-y-auto">
            @forelse($expenses as $e)
            <div class="px-5 py-2.5 flex items-center gap-3">
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $e->description ?? $e->category }}</p>
                    <p class="text-[9px] text-gray-400">{{ $e->category }} &middot; {{ $e->expense_date->format('d M Y') }}</p>
                </div>
                <span class="text-xs font-bold text-red-500">{{ school_money($e->amount) }}</span>
            </div>
            @empty
            <div class="py-6 text-center text-xs text-gray-400">No expenses recorded</div>
            @endforelse
        </div>
    </div>
</div>

{{-- Budget Tracking --}}
@if($budgets->isNotEmpty())
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Budget Items</h3>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
        @foreach($budgets as $b)
        <div class="px-5 py-3 flex flex-wrap items-center gap-4">
            <div class="flex-1 min-w-[120px]">
                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $b->category }}</p>
                @if($b->notes)<p class="text-[9px] text-gray-400">{{ Str::limit($b->notes, 50) }}</p>@endif
            </div>
            <div class="text-xs"><span class="text-gray-400">Proposed:</span> <span class="font-bold">{{ school_money($b->proposed) }}</span></div>
            <div class="text-xs"><span class="text-gray-400">Approved:</span> <span class="font-bold text-emerald-600">{{ school_money($b->approved) }}</span></div>
            <div class="text-xs"><span class="text-gray-400">Spent:</span> <span class="font-bold text-red-500">{{ school_money($b->spent) }}</span></div>
            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full uppercase {{ $b->status === 'approved' ? 'bg-emerald-50 text-emerald-600' : ($b->status === 'rejected' ? 'bg-red-50 text-red-500' : 'bg-amber-50 text-amber-600') }}">{{ $b->status }}</span>
            @if($b->status === 'proposed')
            <form method="POST" action="{{ route('admin.pta.budgets.approve', $b) }}" class="flex items-center gap-1">
                @csrf @method('PUT')
                <input type="hidden" name="approved" value="{{ $b->proposed }}">
                <button type="submit" name="status" value="approved" class="text-[9px] font-bold px-2 py-1 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-100">Approve</button>
                <button type="submit" name="status" value="rejected" class="text-[9px] font-bold px-2 py-1 rounded-lg bg-red-50 text-red-500 hover:bg-red-100">Reject</button>
            </form>
            @endif
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- Budget Proposal form --}}
<div class="card p-4" x-data="{ showBudget: false }">
    <div class="flex items-center justify-between">
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Propose Budget Item</h3>
        <button @click="showBudget = !showBudget" class="text-[10px] font-semibold" style="color:var(--primary)" x-text="showBudget ? 'Hide' : 'Show'"></button>
    </div>
    <form x-show="showBudget" x-cloak method="POST" action="{{ route('admin.pta.budgets.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-3">
        @csrf
        <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Category</label><input type="text" name="category" required class="form-input w-full text-sm mt-1" placeholder="e.g. Fence, Library"></div>
        <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Proposed Amount</label><input type="number" name="proposed" required step="0.01" min="0" class="form-input w-full text-sm mt-1"></div>
        <div class="flex items-end"><button type="submit" class="text-xs font-bold px-4 py-2.5 rounded-xl text-white w-full" style="background:var(--primary)">Propose</button></div>
    </form>
</div>

{{-- Record Due Modal --}}
<div x-show="showDue" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showDue = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))"><h3 class="text-sm font-bold text-white">Record Due</h3></div>
        <form method="POST" action="{{ route('admin.pta.dues.store') }}" class="p-6 space-y-4">
            @csrf
            <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Member <span class="text-red-500">*</span></label><select name="member_id" required class="form-input w-full text-sm mt-1"><option value="">Select...</option>@foreach($members as $m)<option value="{{ $m->id }}">{{ $m->user?->name }}</option>@endforeach</select></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Amount Due</label><input type="number" name="amount" required step="0.01" min="0" class="form-input w-full text-sm mt-1"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Paid</label><input type="number" name="paid_amount" step="0.01" min="0" value="0" class="form-input w-full text-sm mt-1"></div>
            </div>
            <div class="flex gap-2"><button type="submit" class="flex-1 btn-primary py-2.5">Record</button><button type="button" @click="showDue = false" class="px-4 py-2.5 text-sm text-gray-500 bg-gray-100 rounded-xl">Cancel</button></div>
        </form>
    </div>
</div>

{{-- Record Expense Modal --}}
<div x-show="showExpense" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showExpense = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))"><h3 class="text-sm font-bold text-white">Record Expense</h3></div>
        <form method="POST" action="{{ route('admin.pta.expenses.store') }}" class="p-6 space-y-4">
            @csrf
            <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Category <span class="text-red-500">*</span></label><input type="text" name="category" required class="form-input w-full text-sm mt-1" placeholder="e.g. Construction, Stationery"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Amount</label><input type="number" name="amount" required step="0.01" min="0.01" class="form-input w-full text-sm mt-1"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Date</label><input type="date" name="expense_date" required class="form-input w-full text-sm mt-1" value="{{ today()->format('Y-m-d') }}"></div>
            </div>
            <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Description</label><textarea name="description" rows="2" class="form-input w-full text-sm mt-1" placeholder="Details..."></textarea></div>
            <div class="flex gap-2"><button type="submit" class="flex-1 btn-primary py-2.5">Record</button><button type="button" @click="showExpense = false" class="px-4 py-2.5 text-sm text-gray-500 bg-gray-100 rounded-xl">Cancel</button></div>
        </form>
    </div>
</div>

</div>
@endsection
