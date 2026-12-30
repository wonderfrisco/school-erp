@extends('layouts.app')
@section('page_title', 'Do-not-text list')
@section('breadcrumb', 'Communication / Bulk SMS / Do-not-text list')

@section('content')
<div class="space-y-5">
    <div>
        <a href="{{ route('admin.communication.index') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">← Communication</a>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white mt-1">Do-not-text list</h1>
        <p class="text-sm text-gray-500">These numbers are left out of every bulk SMS, whichever audience they turn up in. One-to-one messages such as login codes still reach them.</p>
    </div>

    <form method="POST" action="{{ route('admin.communication.sms.opt-outs.store') }}"
          class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-5 grid sm:grid-cols-3 gap-3">
        @csrf
        <div class="sm:col-span-3">
            <label class="form-label">Phone numbers</label>
            <textarea name="phones" rows="2" required class="form-input w-full font-mono text-sm" placeholder="0244000001, 0201234567 … (commas or one per line)">{{ old('phones') }}</textarea>
        </div>
        <div><label class="form-label">Name (optional)</label><input type="text" name="name" maxlength="255" value="{{ old('name') }}" class="form-input w-full text-sm"></div>
        <div><label class="form-label">Reason (optional)</label><input type="text" name="reason" maxlength="255" value="{{ old('reason') }}" class="form-input w-full text-sm" placeholder="e.g. Asked to stop by phone"></div>
        <div class="flex items-end"><button class="btn-primary text-sm w-full">Add to list</button></div>
    </form>

    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
        <form method="GET" class="flex items-center gap-2 px-5 py-3 border-b border-gray-100 dark:border-white/8">
            <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wide mr-auto">{{ number_format($optOuts->total()) }} number(s)</h2>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search number or name" class="form-input text-sm" style="width:14rem">
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/60 dark:bg-white/3 text-left text-[11px] uppercase tracking-wide text-gray-500">
                    <tr><th class="px-5 py-2">Phone</th><th class="px-5 py-2">Name</th><th class="px-5 py-2">Reason</th><th class="px-5 py-2">Added</th><th class="px-5 py-2"></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse($optOuts as $o)
                    <tr>
                        <td class="px-5 py-2 font-mono text-xs text-gray-700 dark:text-gray-200">{{ $o->phone }}</td>
                        <td class="px-5 py-2 text-gray-700 dark:text-gray-200">{{ $o->name ?: '—' }}</td>
                        <td class="px-5 py-2 text-gray-500">{{ $o->reason ?: '—' }}</td>
                        <td class="px-5 py-2 text-xs text-gray-500 whitespace-nowrap">{{ $o->created_at->format('j M Y') }}@if($o->creator) · {{ $o->creator->name }}@endif</td>
                        <td class="px-5 py-2 text-right">
                            <form method="POST" action="{{ route('admin.communication.sms.opt-outs.destroy', $o) }}" onsubmit="return confirm('Allow bulk SMS to {{ $o->phone }} again?')">
                                @csrf @method('DELETE')
                                <button class="text-xs font-semibold text-red-600 hover:underline">Remove</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-gray-400">No numbers on the list{{ request('q') ? ' match your search' : ' yet' }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($optOuts->hasPages())
        <div class="px-5 py-3 border-t border-gray-100 dark:border-white/8">{{ $optOuts->links() }}</div>
        @endif
    </div>
</div>
@endsection
