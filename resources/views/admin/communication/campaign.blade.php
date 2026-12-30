@extends('layouts.app')
@section('page_title', 'Bulk SMS')
@section('breadcrumb', 'Communication / Bulk SMS')

@php
    $chip = match ($campaign->status) {
        'completed' => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400', 'bg-emerald-500'],
        'cancelled', 'rejected' => ['bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300', 'bg-gray-400'],
        'pending_approval', 'scheduled' => ['bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300', 'bg-violet-500'],
        default => ['bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300', 'bg-amber-500 animate-pulse'],
    };
    $live = ! in_array($campaign->status, ['cancelled', 'rejected', 'pending_approval'], true);
@endphp

@section('content')
<div class="space-y-5"
     x-data="campaignProgress(@js(route('admin.communication.sms.campaigns.status', $campaign)), @js([
        'status' => $campaign->status, 'status_label' => $campaign->statusLabel(), 'sent' => $campaign->sent_count,
        'failed' => $campaign->failed_count, 'pending' => $campaign->pendingCount(), 'percent' => $campaign->progressPercent(),
        'send_after' => $campaign->send_after?->format('j M, g:i a'),
        'delivered' => $campaign->delivered_count, 'undelivered' => $campaign->undelivered_count,
        'awaiting' => $campaign->awaitingReportCount(), 'whatsapp' => $campaign->whatsapp_count,
        'delivered_percent' => $campaign->deliveredPercent(),
     ]), @js($live))" x-init="start()">

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('admin.communication.index') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">← Communication</a>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white mt-1">Bulk SMS broadcast</h1>
            <p class="text-sm text-gray-500">{{ $campaign->audience_label }} · {{ $campaign->created_at->format('j M Y, g:i a') }}@if($campaign->creator) · by {{ $campaign->creator->name }}@endif</p>
            @if($campaign->parent)
            <p class="text-xs text-gray-400 mt-0.5">Resend of <a href="{{ route('admin.communication.sms.campaigns.show', $campaign->parent_campaign_id) }}" class="underline hover:text-emerald-700">an earlier broadcast</a></p>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($resendable)
            <form method="POST" action="{{ route('admin.communication.sms.campaigns.resend', $campaign) }}"
                  onsubmit="return confirm('Send this message again to the {{ $resendable }} people it did not reach?')">
                @csrf
                <button class="btn-primary text-xs">Resend to {{ number_format($resendable) }} not reached</button>
            </form>
            @endif
            @if($canCancel)
            <form method="POST" action="{{ route('admin.communication.sms.campaigns.cancel', $campaign) }}"
                  onsubmit="return confirm('Cancel this broadcast? Messages that have already gone out stay sent.')">
                @csrf
                <button class="btn-secondary text-xs text-red-600">Cancel broadcast</button>
            </form>
            @endif
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ $chip[0] }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $chip[1] }}"></span>
                <span x-text="s.status_label">{{ $campaign->statusLabel() }}</span>
            </span>
        </div>
    </div>

    {{-- Approval --}}
    @if($campaign->status === 'pending_approval')
    <div class="rounded-2xl border border-violet-200 dark:border-violet-500/30 bg-violet-50/70 dark:bg-violet-500/10 p-5 space-y-3">
        <div>
            <p class="text-sm font-bold text-violet-800 dark:text-violet-200">Waiting for approval</p>
            <p class="text-xs text-violet-700/80 dark:text-violet-300/80">
                This broadcast uses {{ number_format($campaign->credits) }} SMS credits, which is above the school's approval limit.
                Nothing goes out until a headmaster or admin approves it.
                @if($campaign->scheduled_for) Once approved, it is scheduled for {{ $campaign->scheduled_for->format('j M Y, g:i a') }}.@endif
            </p>
        </div>
        @if($canApprove)
        <div class="flex flex-wrap items-end gap-2">
            <form method="POST" action="{{ route('admin.communication.sms.campaigns.approve', $campaign) }}">
                @csrf
                <button class="btn-primary text-sm">Approve and send</button>
            </form>
            <form method="POST" action="{{ route('admin.communication.sms.campaigns.reject', $campaign) }}" class="flex flex-wrap items-end gap-2">
                @csrf
                <input type="text" name="note" maxlength="255" placeholder="Reason (optional)" class="form-input text-sm" style="width:16rem">
                <button class="btn-secondary text-sm text-red-600">Don't send</button>
            </form>
        </div>
        @endif
    </div>
    @elseif($campaign->status === 'rejected')
    <div class="rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 p-4 text-sm text-gray-600 dark:text-gray-300">
        Not approved{{ $campaign->approver ? ' by '.$campaign->approver->name : '' }}{{ $campaign->approved_at ? ' on '.$campaign->approved_at->format('j M, g:i a') : '' }}. Nothing was sent.
        @if($campaign->review_note)<span class="block text-xs text-gray-500 mt-1">“{{ $campaign->review_note }}”</span>@endif
    </div>
    @elseif($campaign->status === 'cancelled')
    <div class="rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 p-4 text-sm text-gray-600 dark:text-gray-300">
        Cancelled{{ $campaign->canceller ? ' by '.$campaign->canceller->name : '' }}{{ $campaign->cancelled_at ? ' on '.$campaign->cancelled_at->format('j M, g:i a') : '' }}.
        {{ $campaign->sent_count ? number_format($campaign->sent_count).' message(s) had already gone out.' : 'Nothing was sent.' }}
    </div>
    @endif
    @if($campaign->approved_by && $campaign->status !== 'rejected' && $campaign->approver)
    <p class="text-xs text-gray-500">Approved by {{ $campaign->approver->name }} · {{ $campaign->approved_at?->format('j M, g:i a') }}</p>
    @endif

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
        @if($campaign->status === 'scheduled' && $campaign->scheduled_for)
        <p class="text-xs text-violet-700 dark:text-violet-300">Scheduled to start sending on <span class="font-semibold">{{ $campaign->scheduled_for->format('l j M Y, g:i a') }}</span>. You can cancel it until then.</p>
        @endif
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
            ] as [$label, $static, $liveKey, $color])
            <div class="rounded-xl bg-gray-50 dark:bg-white/5 px-3 py-2.5">
                <div class="text-lg font-bold {{ $color }}" @if($liveKey) x-text="Number({{ $liveKey }}).toLocaleString()" @endif>{{ $static }}</div>
                <div class="text-[11px] text-gray-500">{{ $label }}</div>
            </div>
            @endforeach
        </div>
        @if($campaign->skipped_count)
        <p class="text-xs text-gray-500">{{ number_format($campaign->skipped_count) }} people in this audience were skipped (no valid phone number, or on the do-not-text list).</p>
        @endif
        <p class="text-[11px] text-gray-400">"Sent" means the SMS provider accepted the message. Delivery to the phone is reported below.</p>
    </div>

    {{-- Delivery --}}
    <div x-show="s.sent > 0" x-cloak class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-5 space-y-3">
        <div class="flex items-center justify-between text-sm">
            <span class="font-semibold text-gray-700 dark:text-gray-200">Delivered to phones</span>
            <span class="font-bold text-gray-900 dark:text-white" x-text="s.delivered_percent === null ? 'Waiting for reports' : s.delivered_percent + '%'"></span>
        </div>
        <div class="h-2.5 bg-gray-100 dark:bg-white/10 rounded-full overflow-hidden flex">
            <div class="h-full bg-sky-400 transition-all duration-500" :style="`width:${s.sent ? s.whatsapp / s.sent * 100 : 0}%`"></div>
            <div class="h-full bg-emerald-500 transition-all duration-500" :style="`width:${s.sent ? s.delivered / s.sent * 100 : 0}%`"></div>
            <div class="h-full bg-red-400 transition-all duration-500" :style="`width:${s.sent ? s.undelivered / s.sent * 100 : 0}%`"></div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="rounded-xl bg-gray-50 dark:bg-white/5 px-3 py-2.5"><div class="text-lg font-bold text-emerald-600 dark:text-emerald-400" x-text="Number(s.delivered).toLocaleString()"></div><div class="text-[11px] text-gray-500">Delivered</div></div>
            <div class="rounded-xl bg-gray-50 dark:bg-white/5 px-3 py-2.5"><div class="text-lg font-bold text-red-500" x-text="Number(s.undelivered).toLocaleString()"></div><div class="text-[11px] text-gray-500">Not delivered</div></div>
            <div class="rounded-xl bg-gray-50 dark:bg-white/5 px-3 py-2.5"><div class="text-lg font-bold text-gray-700 dark:text-gray-200" x-text="Number(s.awaiting).toLocaleString()"></div><div class="text-[11px] text-gray-500">No report yet</div></div>
            @if($campaign->channel === 'whatsapp_sms')
            <div class="rounded-xl bg-gray-50 dark:bg-white/5 px-3 py-2.5"><div class="text-lg font-bold text-sky-600" x-text="Number(s.whatsapp).toLocaleString()"></div><div class="text-[11px] text-gray-500">Sent on WhatsApp</div></div>
            @endif
        </div>
        <p class="text-[11px] text-gray-400">Phone networks report delivery within minutes to a few hours. A phone that is off for days shows as not delivered once the network gives up.</p>
    </div>

    {{-- Message --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-5">
        <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-2">Message{{ $campaign->personalised ? ' (personalised for each person)' : '' }}</h2>
        <p class="text-sm text-gray-800 dark:text-gray-100 whitespace-pre-wrap break-words">{{ $campaign->message }}</p>
        @if($campaign->channel === 'whatsapp_sms')
        <p class="text-xs text-gray-500 mt-2">Channel: WhatsApp first, SMS if not on WhatsApp.</p>
        @endif
    </div>

    {{-- Recipients --}}
    @php
        $filters = ['' => 'All', 'failed' => 'Failed', 'pending' => 'Waiting', 'sent' => 'Sent', 'delivered' => 'Delivered', 'undelivered' => 'Not delivered'];
        if ($campaign->channel === 'whatsapp_sms') $filters['whatsapp'] = 'WhatsApp';
        if ($statusCounts->get('cancelled')) $filters['cancelled'] = 'Not sent';
        $labels = ['sent' => ['Sent', 'text-emerald-600'], 'delivered' => ['Delivered', 'text-emerald-700'], 'undelivered' => ['Not delivered', 'text-red-500'],
                   'whatsapp' => ['WhatsApp', 'text-sky-600'], 'failed' => ['Failed', 'text-red-500'], 'pending' => ['Waiting', 'text-amber-600'], 'cancelled' => ['Not sent', 'text-gray-400']];
    @endphp
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 border-b border-gray-100 dark:border-white/8">
            <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wide">Recipients</h2>
            <div class="flex flex-wrap items-center gap-1 text-xs">
                @foreach($filters as $val => $lbl)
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
                    @php [$lbl, $color] = $labels[$r->displayStatus()] ?? [$r->status, 'text-gray-500']; @endphp
                    <tr>
                        <td class="px-5 py-2 text-gray-800 dark:text-gray-100">{{ $r->name ?: '—' }}</td>
                        <td class="px-5 py-2 font-mono text-xs text-gray-500">{{ $r->phone }}</td>
                        <td class="px-5 py-2 text-gray-500 max-w-md"><span class="line-clamp-2">{{ $r->message }}</span></td>
                        <td class="px-5 py-2 text-gray-500">{{ $r->segments }}</td>
                        <td class="px-5 py-2 whitespace-nowrap">
                            <span class="text-xs font-semibold {{ $color }}" @if($r->delivery_status) title="Network status: {{ $r->delivery_status }}" @endif>{{ $lbl }}</span>
                            @if($r->delivered_at)<span class="text-[11px] text-gray-400 block">{{ $r->delivered_at->format('g:i a') }}</span>
                            @elseif($r->sent_at)<span class="text-[11px] text-gray-400 block">{{ $r->sent_at->format('g:i a') }}</span>@endif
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
function campaignProgress(url, initial, live) {
    return {
        s: initial, total: {{ (int) $campaign->recipients_count }}, _timer: null, _was: initial.status,
        start() {
            if (!live) return;
            // While sending, every few seconds; afterwards, slowly while delivery reports arrive.
            const every = this.s.status === 'completed' ? 20000 : 4000;
            if (this.s.status !== 'completed' || this.s.awaiting > 0) this._timer = setInterval(() => this.poll(), every);
        },
        async poll() {
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                this.s = await res.json();
                if (this.s.status !== this._was && ['completed', 'cancelled'].includes(this.s.status)) {
                    clearInterval(this._timer); setTimeout(() => location.reload(), 800);
                }
                if (this.s.status === 'completed' && this._was === 'completed' && this.s.awaiting === 0) clearInterval(this._timer);
            } catch (e) {}
        },
    };
}
</script>
@endpush
@endsection
