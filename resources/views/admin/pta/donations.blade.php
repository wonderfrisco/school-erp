@extends('layouts.app')
@section('page_title', 'PTA Donations')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Donations</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showAdd: false }">

<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Donations & Fundraising</h1>
            <p class="text-xs text-gray-400 mt-0.5">Track donations, sponsorships, and contributions</p>
        </div>
    </div>
    <button @click="showAdd = true" class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary)">+ Record Donation</button>
</div>

{{-- KPIs --}}
<div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5" style="background:var(--primary)"></div>
        <p class="text-2xl font-black text-gray-900 dark:text-white">{{ school_money($totalDonations) }}</p><p class="text-[10px] text-gray-400 mt-1">Total Donations</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-emerald-500"></div>
        <p class="text-2xl font-black text-emerald-600">{{ school_money($thisYear) }}</p><p class="text-[10px] text-gray-400 mt-1">This Year</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-blue-500"></div>
        <p class="text-2xl font-black text-blue-600">{{ $donations->total() }}</p><p class="text-[10px] text-gray-400 mt-1">Total Records</p></div>
</div>

{{-- Donations list --}}
<div class="card p-0 overflow-hidden">
    <div class="hidden sm:grid grid-cols-12 gap-2 px-5 py-2.5 bg-gray-50 dark:bg-gray-700/30 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
        <div class="col-span-3">Donor</div><div class="col-span-1">Type</div><div class="col-span-2">Amount</div><div class="col-span-2">Purpose</div><div class="col-span-2">Date</div><div class="col-span-2">Receipt</div>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
        @forelse($donations as $d)
        <div class="grid grid-cols-12 gap-2 items-center px-5 py-3 hover:bg-gray-50/50 transition-colors">
            <div class="col-span-6 sm:col-span-3">
                <p class="text-xs font-semibold text-gray-900 dark:text-white">{{ $d->donor_name }}</p>
                @if($d->donor_phone)<p class="text-[9px] text-gray-400">{{ $d->donor_phone }}</p>@endif
            </div>
            <div class="col-span-3 sm:col-span-1"><span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-gray-100 text-gray-500">{{ \App\Models\PtaDonation::DONOR_TYPES[$d->donor_type] ?? $d->donor_type }}</span></div>
            <div class="col-span-3 sm:col-span-2 text-sm font-bold" style="color:var(--primary)">{{ school_money($d->amount) }}</div>
            <div class="col-span-6 sm:col-span-2 text-xs text-gray-500 truncate">{{ $d->purpose ?? '—' }}</div>
            <div class="col-span-3 sm:col-span-2 text-xs text-gray-400">{{ $d->donation_date->format('d M Y') }}</div>
            <div class="col-span-3 sm:col-span-2 text-[10px] font-mono text-gray-400">{{ $d->receipt_number ?? '—' }}</div>
        </div>
        @empty
        <div class="py-12 text-center text-xs text-gray-400">No donations recorded yet</div>
        @endforelse
    </div>
    @if($donations->hasPages())<div class="p-3 border-t border-gray-100 dark:border-gray-700">{{ $donations->links() }}</div>@endif
</div>

{{-- Record Donation Modal --}}
<div x-show="showAdd" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showAdd = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-lg w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))"><h3 class="text-sm font-bold text-white">Record Donation</h3></div>
        <form method="POST" action="{{ route('admin.pta.donations.store') }}" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Donor Name <span class="text-red-500">*</span></label><input type="text" name="donor_name" required class="form-input w-full text-sm mt-1"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Phone</label><input type="text" name="donor_phone" class="form-input w-full text-sm mt-1"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Type</label><select name="donor_type" class="form-input w-full text-sm mt-1">@foreach(\App\Models\PtaDonation::DONOR_TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">PTA Member</label><select name="member_id" class="form-input w-full text-sm mt-1"><option value="">Not a member</option>@foreach($members as $m)<option value="{{ $m->id }}">{{ $m->user?->name }}</option>@endforeach</select></div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Amount <span class="text-red-500">*</span></label><input type="number" name="amount" required step="0.01" min="0.01" class="form-input w-full text-sm mt-1"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Date</label><input type="date" name="donation_date" required class="form-input w-full text-sm mt-1" value="{{ today()->format('Y-m-d') }}"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Method</label><select name="payment_method" class="form-input w-full text-sm mt-1"><option value="cash">Cash</option><option value="mobile_money">Mobile Money</option><option value="bank_transfer">Bank Transfer</option><option value="cheque">Cheque</option></select></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Purpose</label><input type="text" name="purpose" class="form-input w-full text-sm mt-1" placeholder="e.g. Library fund"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Link to Project</label><select name="project_id" class="form-input w-full text-sm mt-1"><option value="">None</option>@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            </div>
            <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Notes</label><textarea name="notes" rows="2" class="form-input w-full text-sm mt-1"></textarea></div>
            <div class="flex gap-2"><button type="submit" class="flex-1 btn-primary py-2.5">Record Donation</button><button type="button" @click="showAdd = false" class="px-4 py-2.5 text-sm text-gray-500 bg-gray-100 rounded-xl">Cancel</button></div>
        </form>
    </div>
</div>

</div>
@endsection
