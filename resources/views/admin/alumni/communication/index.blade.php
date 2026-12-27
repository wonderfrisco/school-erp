@extends('layouts.app')
@section('page_title','Alumni Communication')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Communication</span>
@endsection

@section('content')
@php $cur = school_currency(); @endphp
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Send SMS to Alumni</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            Sent in the background. Numbers are checked, duplicates removed and opted-out numbers skipped, so each phone gets one message.
        </p>
    </div>

    @if(session('error'))<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif

    <div class="grid lg:grid-cols-5 gap-5">
        <div class="card lg:col-span-3"
             x-data="{
                year: @js(old('year', $selectedYear)),
                message: @js(old('message', '')),
                counts: @js($recipientCounts),
                price: {{ $price }},
                get recipients() { return this.counts[this.year] ?? 0; },
                get gsm() { return /^[A-Za-z0-9 \r\n@£$¥èéùìòÇØøÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ!&quot;#¤%&'()*+,\-.\/:;<=>?¡ÄÖÑÜ§¿äöñüà^{}\\\[~\]|€]*$/.test(this.message); },
                get parts() {
                    const n = [...this.message].length;
                    if (n === 0) return 1;
                    return this.gsm ? (n <= 160 ? 1 : Math.ceil(n / 153)) : (n <= 70 ? 1 : Math.ceil(n / 67));
                },
                get cost() { return (this.recipients * this.parts * this.price).toFixed(2); },
             }">
            <form method="POST" action="{{ route('admin.alumni.communication.send') }}" class="space-y-4"
                  @submit="if (!confirm('Send this SMS to ' + recipients + ' number(s)? Estimated cost {{ $cur }} ' + cost + '.')) $event.preventDefault()">
                @csrf
                <div>
                    <label class="form-label">Year group</label>
                    <select name="year" x-model="year" class="form-input w-full">
                        <option value="">All year groups</option>
                        @foreach($years as $yr)<option value="{{ $yr }}">{{ $yr }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <div class="flex items-center justify-between">
                        <label class="form-label">Message *</label>
                        <select class="text-xs border-0 bg-transparent text-primary-600 font-semibold focus:ring-0 cursor-pointer"
                                @change="if ($event.target.value) { message = $event.target.value; } $event.target.value = ''">
                            <option value="">Use a template…</option>
                            @foreach($templates as $name => $text)<option value="{{ trim($text) }}">{{ $name }}</option>@endforeach
                        </select>
                    </div>
                    <textarea name="message" x-model="message" required minlength="5" maxlength="480" rows="5"
                              class="form-input w-full resize-none @error('message') border-red-400 @enderror" placeholder="Type your message…"></textarea>
                    @error('message')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    <p class="text-xs text-gray-400 mt-1">
                        <span x-text="[...message].length"></span>/480 characters ·
                        <span x-text="parts"></span> SMS part(s) each
                        <span x-show="!gsm && message.length" x-cloak class="text-amber-600">· emoji or special symbols make each part shorter</span>
                    </p>
                    <p x-show="/\[[A-Z]+\]/.test(message)" x-cloak class="text-xs text-amber-600 mt-1">Replace the [PLACEHOLDERS] before sending.</p>
                </div>

                <div class="rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-100 dark:border-emerald-500/20 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
                    Will send to <strong x-text="recipients.toLocaleString()"></strong> unique number(s) —
                    <strong x-text="(recipients * parts).toLocaleString()"></strong> SMS credit(s), about <strong>{{ $cur }} <span x-text="cost"></span></strong>.
                    <span class="block text-[11px] opacity-75 mt-0.5">Estimate at {{ $cur }} {{ number_format($price, 3) }} per SMS part. Change the rate in Alumni Settings.</span>
                </div>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('admin.alumni.overview') }}" class="btn-secondary">Cancel</a>
                    <button type="submit" class="btn-primary" :disabled="recipients === 0 || message.trim().length < 5">Send SMS</button>
                </div>
            </form>
        </div>

        <div class="card lg:col-span-2">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">Opted out <span class="text-gray-400 font-normal">· {{ number_format($optOutCount) }}</span></h2>
            <p class="text-xs text-gray-400 mb-3">These numbers never get alumni bulk SMS or dues reminders. Login codes still reach them.</p>
            <form method="POST" action="{{ route('admin.alumni.communication.opt-outs.store') }}" class="flex gap-2 mb-3">
                @csrf
                <input type="text" name="phone" required maxlength="20" class="form-input text-sm" placeholder="Phone number, e.g. 024…">
                <button class="btn-secondary text-xs">Add</button>
            </form>
            @error('phone')<p class="text-xs text-red-500 -mt-2 mb-2">{{ $message }}</p>@enderror
            <div class="max-h-72 overflow-y-auto divide-y divide-gray-50 dark:divide-white/5">
                @forelse($optOuts as $o)
                <div class="flex items-center justify-between gap-2 py-2 text-sm">
                    <div>
                        <p class="font-mono text-xs text-gray-700 dark:text-gray-200">{{ $o->phone }}</p>
                        <p class="text-[11px] text-gray-400">{{ $o->alumni ? $o->alumni->full_name.' · '.$o->alumni->graduation_year : 'Not linked' }} · {{ $o->source === 'portal' ? 'chose on portal' : 'added by staff' }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.alumni.communication.opt-outs.destroy', $o) }}">@csrf @method('DELETE')
                        <button class="text-xs text-gray-400 hover:text-red-600">Remove</button>
                    </form>
                </div>
                @empty
                <p class="text-sm text-gray-400 py-2">Nobody has opted out.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 dark:border-white/5"><h2 class="text-sm font-bold text-gray-900 dark:text-white">Sent messages</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02]">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Message</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">To</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Delivered</th>
                        <th class="px-4 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase">Est. cost</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Sent</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @forelse($history as $c)
                    <tr class="align-top">
                        <td class="px-5 py-2.5 text-gray-700 dark:text-gray-200 max-w-md"><p class="line-clamp-2" title="{{ $c->message }}">{{ $c->message }}</p></td>
                        <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300 whitespace-nowrap">{{ $c->audience }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap">
                            @if($c->status === 'queued')<span class="text-xs text-amber-600">sending… ({{ number_format($c->recipients) }})</span>
                            @else <span class="{{ $c->status === 'failed' ? 'text-red-600' : '' }}">{{ number_format((int) $c->sent_count) }} / {{ number_format($c->recipients) }}</span>@endif
                        </td>
                        <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format((float) $c->estimated_cost, 2) }}</td>
                        <td class="px-4 py-2.5 text-xs text-gray-400 whitespace-nowrap">{{ $c->created_at->format('d M Y, H:i') }}<br>{{ $c->sender?->name }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-gray-400">No messages sent yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
