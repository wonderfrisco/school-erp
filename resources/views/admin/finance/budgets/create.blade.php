@extends('layouts.app')
@section('page_title', 'New Budget')

@section('breadcrumb')
    <a href="{{ route('admin.finance.index') }}" class="hover:text-emerald-600">Finance</a>
    <span class="mx-2 text-gray-400">/</span>
    <a href="{{ route('admin.finance.budgets') }}" class="hover:text-emerald-600">Budgets</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">New</span>
@endsection

@section('content')
<div class="max-w-3xl space-y-6" x-data="budgetForm()">

@if($errors->any())
<div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-400">
    @foreach($errors->all() as $e)<p>• {{ $e }}</p>@endforeach
</div>
@endif

<h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">New Expense Budget</h1>

<form method="POST" action="{{ route('admin.finance.budgets.store') }}" class="space-y-5">
@csrf

{{-- Basic info --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-6 space-y-4">
    <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Budget Details</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Term *</label>
            <select name="term_id" required
                    class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <option value="">Select term…</option>
                @foreach($terms as $t)
                <option value="{{ $t->id }}" {{ old('term_id') == $t->id ? 'selected' : '' }}>
                    {{ $t->name }} — {{ $t->academicYear?->name }}
                </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Title *</label>
            <input type="text" name="title" required maxlength="200"
                   value="{{ old('title') }}"
                   placeholder="e.g. Term 1 2025/26 Expense Budget"
                   class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
    </div>

    <div>
        <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Notes</label>
        <textarea name="notes" rows="2" maxlength="2000"
                  class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none">{{ old('notes') }}</textarea>
    </div>
</div>

{{-- Budget lines --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-6 space-y-4">
    <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Budget Lines</p>
        <button type="button" @click="addLine()"
                class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline flex items-center gap-1">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add Line
        </button>
    </div>

    <div class="space-y-3">
        <template x-for="(line, i) in lines" :key="line.id">
        <div class="grid grid-cols-12 gap-2 items-start">
            {{-- Category --}}
            <div class="col-span-4">
                <label x-show="i === 0" class="block text-[10px] font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-1">Category</label>
                <select :name="'lines[' + i + '][finance_category_id]'"
                        class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-2.5 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">None</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            {{-- Label --}}
            <div class="col-span-4">
                <label x-show="i === 0" class="block text-[10px] font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-1">Label *</label>
                <input type="text" :name="'lines[' + i + '][label]'" required maxlength="200"
                       x-model="line.label"
                       placeholder="e.g. Staff Salaries"
                       class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-2.5 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            {{-- Amount --}}
            <div class="col-span-3">
                <label x-show="i === 0" class="block text-[10px] font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-1">Budget Amount *</label>
                <input type="number" :name="'lines[' + i + '][budgeted_amount]'" required min="0" step="0.01"
                       x-model="line.amount"
                       placeholder="0.00"
                       class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-2.5 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 tabular-nums">
            </div>
            {{-- Remove --}}
            <div class="col-span-1 flex items-end pb-0.5" :class="i === 0 ? 'mt-5' : ''">
                <button type="button" @click="removeLine(i)" x-show="lines.length > 1"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        </template>
    </div>

    {{-- Totals --}}
    <div class="border-t border-gray-100 dark:border-slate-700/60 pt-3 flex justify-end">
        <div class="text-sm">
            <span class="text-gray-500 dark:text-slate-400">Total Budget:</span>
            <span class="font-bold text-gray-900 dark:text-white ml-2 tabular-nums"
                  x-text="total().toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2})"></span>
        </div>
    </div>
</div>

{{-- Actions --}}
<div class="flex flex-wrap items-center gap-3">
    <button type="submit"
            class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-6 py-2.5 rounded-xl transition-colors">
        Save Budget
    </button>
    <a href="{{ route('admin.finance.budgets') }}"
       class="text-sm text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300">Cancel</a>
</div>

</form>
</div>

@push('scripts')
<script>
function budgetForm() {
    return {
        lines: [{ id: 1, label: '', amount: '' }],
        nextId: 2,
        addLine()   { this.lines.push({ id: this.nextId++, label: '', amount: '' }); },
        removeLine(i) { this.lines.splice(i, 1); },
        total() {
            return this.lines.reduce((sum, l) => sum + (parseFloat(l.amount) || 0), 0);
        },
    };
}
</script>
@endpush
@endsection
