@extends('layouts.app')
@section('page_title', 'Bulk SMS')
@section('breadcrumb', 'Communication / Bulk SMS')

@section('content')
<div class="space-y-5"
     x-data="campaignProgress(@js(route('admin.communication.sms.campaigns.status', $campaign)), @js([
        'status' => $campaign->status, 'status_label' => $campaign->statusLabel(), 'sent' => $campaign->sent_count,
        'failed' => $campaign->failed_count, 'pending' => $campaign->pendingCount(), 'percent' => $campaign->progressPercent(),
        'send_after' => $campaign->send_after?->format('j M, g:i a'),
     ]))" x-init="start()">

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('admin.communication.index') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">← Communication</a>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white mt-1">Bulk SMS broadcast</h1>
            <p class="text-sm text-gray-500">{{ $campaign->audience_label }} · {{ $campaign->created_at->format('j M Y, g:i a') }}@if($campaign->creator) · by {{ $campaign->creator->name }}@endif</p>
        </div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold"
              :class="s.status === 'completed' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300'">
            <span class="w-1.5 h-1.5 rounded-full" :class="s.status === 'completed' ? 'bg-emerald-500' : 'bg-amber-500 animate-pulse'"></span>
            <span x-text="s.status_label"></span>
        </span>
    </div>

    {{-- Progress --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-5 space-y-4">
        <div class="flex items-center justify-between text-sm">
            <span class="font-semibold text-gray-700 dark:text-gray-200">Progress</span>
            <span class="font-bold text-gray-900 dark:text-white" x-text="s.percent + '%'"></span>
        </div>
        <div class="h-2.5 bg-gray-100 dark:bg-white/10 rounded-full overflow-hidden flex">
            <div class="h-full bg-emerald-500 transition-all duration-500" :style="`width:${total ? s.sent / total * 100 : 0}%`"></div>
            <div class="h-full bg-red-400 transition-all duration-500" :style="`width:${total ? s.failed / total * 100 : 0}%`"></div>
        </div>
        <p x-show="s.status === 'waiting'" class="text-xs text-amber-700 dark:text-amber-400">
            It's the school's quiet hours, so sending starts at <span class="font-semibold" x-text="s.send_after"></span>.
        </p>
        <p x-show="s.status === 'queued'" class="text-xs text-gray-500">Waiting for the background sender to pick it up — usually within a minute.</p>

        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            @foreach([
                ['Recipients', number_format($campaign->recipients_count), null, 'text-gray-900 dark:text-white'],
                ['Sent', null, 's.sent', 'text-emerald-600 dark:text-emerald-400'],
                ['Failed', null, 's.failed', 'text-red-500'],
                ['Waiting', null, 's.pending', 'text-amber-600 dark:text-amber-400'],
                ['SMS credits', number_format($campaign->credits), null, 'text-gray-900 dark:text-white'],
            ] as [$label, $static, $live, $color])
            <div class="rounded-xl bg-gray-50 dark:bg-white/5 px-3 py-2.5">
                <div class="text-lg font-bold {{ $color }}" @if($live) x-text="Number({{ $live }}).toLocaleString()" @endif>{{ $static }}</div>
                <div class="text-[11px] text-gray-500">{{ $label }}</div>
            </div>
            @endforeach
        </div>
        @if($campaign->skipped_count)
        <p class="text-xs text-gray-500">{{ number_format($campaign->skipped_count) }} people in this audience were skipped because they had no valid phone number.</p>
        @endif
        <p class="text-[11px] text-gray-400">"Sent" means the SMS provider accepted the message.</p>
    </div>

    {{-- Message --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-5">
        <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-2">Message{{ $campaign->personalised ? ' (personalised for each person)' : '' }}</h2>
        <p class="text-sm text-gray-800 dark:text-gray-100 whitespace-pre-wrap break-words">{{ $campaign->message }}</p>
    </div>

    {{-- Recipients --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 border-b border-gray-100 dark:border-white/8">
            <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wide">Recipients</h2>
            <div class="flex items-center gap-1 text-xs">
                @foreach(['' => 'All', 'failed' => 'Failed', 'pending' => 'Waiting', 'sent' => 'Sent'] as $val => $lbl)
                <a href="{{ request()->fullUrlWithQuery(['status' => $val ?: null, 'page' => null]) }}"
                   class="px-2.5 py-1 rounded-full font-semibold {{ request('status', '') === $val ? 'bg-emerald-600 text-white' : 'text-gray-500 hover:bg-gray-100 dark:hover:bg-white/5' }}">{{ $lbl }}</a>
                @endforeach
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/60 dark:bg-white/3 text-left text-[11px] uppercase tracking-wide text-gray-500">
                    <tr><th class="px-5 py-2">Name</th><th class="px-5 py-2">Phone</th><th class="px-5 py-2">Message</th><th class="px-5 py-2">SMS</th><th class="px-5 py-2">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse($recipients as $r)
                    <tr>
                        <td class="px-5 py-2 text-gray-800 dark:text-gray-100">{{ $r->name ?: '—' }}</td>
                        <td class="px-5 py-2 font-mono text-xs text-gray-500">{{ $r->phone }}</td>
                        <td class="px-5 py-2 text-gray-500 max-w-md"><span class="line-clamp-2">{{ $r->message }}</span></td>
                        <td class="px-5 py-2 text-gray-500">{{ $r->segments }}</td>
                        <td class="px-5 py-2 whitespace-nowrap">
                            @php $c = ['sent' => 'text-emerald-600', 'failed' => 'text-red-500', 'pending' => 'text-amber-600'][$r->status] ?? 'text-gray-500'; @endphp
                            <span class="text-xs font-semibold {{ $c }}">{{ ['sent' => 'Sent', 'failed' => 'Failed', 'pending' => 'Waiting'][$r->status] ?? $r->status }}</span>
                            @if($r->sent_at)<span class="text-[11px] text-gray-400 block">{{ $r->sent_at->format('g:i a') }}</span>@endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-gray-400">No recipients with this status.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($recipients->hasPages())
        <div class="px-5 py-3 border-t border-gray-100 dark:border-white/8">{{ $recipients->links() }}</div>
        @endif
    </div>
</div>

@push('scripts')
<script>
function campaignProgress(url, initial) {
    return {
        s: initial, total: {{ (int) $campaign->recipients_count }}, _timer: null,
        start() { if (this.s.status !== 'completed') this._timer = setInterval(() => this.poll(), 3000); },
        async poll() {
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                this.s = await res.json();
                if (this.s.status === 'completed') { clearInterval(this._timer); setTimeout(() => location.reload(), 800); }
            } catch (e) {}
        },
    };
}
</script>
@endpush
@endsection
