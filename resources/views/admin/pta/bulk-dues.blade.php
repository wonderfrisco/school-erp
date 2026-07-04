@extends('layouts.app')
@section('page_title', 'Bulk Dues')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Bulk Dues</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '', confirmBtnText: 'Confirm', confirmBtnClass: '', confirmIcon: 'action', confirmFormMethod: 'POST', showConfirm(a,t,m,btn,cls,icon,method) { this.confirmAction=a; this.confirmTitle=t; this.confirmMsg=m; this.confirmBtnText=btn||'Confirm'; this.confirmBtnClass=cls||'text-emerald-600 hover:bg-emerald-50'; this.confirmIcon=icon||'action'; this.confirmFormMethod=method||'POST'; this.confirmModal=true; } }">

<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Bulk Dues Generation</h1>
            <p class="text-xs text-gray-400 mt-0.5">Generate dues for all active members at once</p>
        </div>
    </div>
    <div class="flex items-center gap-2">
        <button type="button" @click="showConfirm('{{ route('admin.pta.dues.reminder') }}', 'Send SMS Reminders', 'Send payment reminders to all unpaid PTA members via SMS.', 'Send', 'text-amber-600 hover:bg-amber-50', 'info', 'POST')" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-amber-50 text-amber-600 border border-amber-200 hover:bg-amber-100 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
            Send Reminders
        </button>
    </div>
</div>

{{-- Stats --}}
<div class="card p-0 overflow-hidden">
    <div class="p-4 flex flex-wrap items-center gap-5">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black" style="background:var(--primary-soft);color:var(--primary)">{{ $totalMembers }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $totalMembers }}</p><p class="text-[9px] text-gray-400">Active Members</p></div>
        </div>
        <div class="hidden sm:block h-6 w-px bg-gray-200 dark:bg-gray-700"></div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black {{ $existingDues > 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-gray-100 text-gray-400' }}">{{ $existingDues }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $existingDues }}</p><p class="text-[9px] text-gray-400">Dues This Term</p></div>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-blue-50 text-blue-600">{{ $term?->name ?? '—' }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $term?->name ?? 'No term' }}</p><p class="text-[9px] text-gray-400">Active Term</p></div>
        </div>
    </div>
</div>

{{-- Generate form --}}
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700" style="background:linear-gradient(135deg, color-mix(in srgb, var(--primary) 5%, white), color-mix(in srgb, var(--primary) 3%, white))">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center" style="background:var(--primary-soft)">
                <svg class="w-4.5 h-4.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Generate Dues</h3>
                <p class="text-[10px] text-gray-400">Create due records for all {{ $totalMembers }} active members</p>
            </div>
        </div>
    </div>
    <form method="POST" action="{{ route('admin.pta.bulk-dues.generate') }}" class="p-5">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Amount per Unit <span class="text-red-500">*</span></label>
                <input type="number" name="amount" required step="0.01" min="0.01" class="form-input w-full text-sm mt-1" placeholder="e.g. 50.00">
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Charging Method</label>
                <select name="due_type" class="form-input w-full text-sm mt-1">
                    <option value="per_family">Per Family (flat rate)</option>
                    <option value="per_child">Per Child (amount x children)</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="inline-flex items-center gap-1.5 text-sm font-bold px-6 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5 w-full justify-center" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    Generate All
                </button>
            </div>
        </div>
        <p class="text-[10px] text-gray-400">Members who already have dues for this term will be skipped.</p>
    </form>
</div>

{{-- Batch history --}}
@if($batches->isNotEmpty())
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700">
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Generation History</h3>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
        @foreach($batches as $b)
        @php $paidPct = $b->total > 0 ? round($b->paid / $b->total * 100) : 0; @endphp
        <div class="px-5 py-3 flex flex-wrap items-center gap-4">
            <div class="flex-1 min-w-[150px]">
                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $b->cnt }} members</p>
                <p class="text-[9px] text-gray-400">{{ \Carbon\Carbon::parse($b->created)->diffForHumans() }}</p>
            </div>
            <div class="text-xs"><span class="text-gray-400">Target:</span> <span class="font-bold text-gray-700 dark:text-gray-300">{{ school_money($b->total) }}</span></div>
            <div class="text-xs"><span class="text-gray-400">Collected:</span> <span class="font-bold text-emerald-600">{{ school_money($b->paid) }}</span></div>
            <div class="w-20">
                <div class="h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                    <div class="h-full rounded-full {{ $paidPct >= 80 ? 'bg-emerald-500' : 'bg-amber-400' }}" style="width:{{ $paidPct }}%"></div>
                </div>
            </div>
            <span class="text-[10px] font-bold {{ $paidPct >= 80 ? 'text-emerald-600' : 'text-amber-500' }}">{{ $paidPct }}%</span>
        </div>
        @endforeach
    </div>
</div>
@endif

@include('admin.pta._confirm-modal')
</div>
@endsection
