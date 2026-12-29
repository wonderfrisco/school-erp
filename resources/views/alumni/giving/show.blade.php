@extends('alumni.layout')
@section('page_title', $project->title)

@section('content')
@php
    $cur  = school_currency();
    $days = $project->ends_on && $project->acceptsDonations() ? (int) now()->startOfDay()->diffInDays($project->ends_on, false) : null;
    $left = max(0, (float) $project->target_amount - $project->raised());
@endphp
<a href="{{ route('alumni.giving', $school->slug) }}" class="ap-link inline-flex items-center gap-1 -mb-2">
    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>All projects
</a>

@error('payment')
<div class="ap-flash ap-flash-bad">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <span>{{ $message }}</span>
</div>
@enderror

<div class="grid md:grid-cols-5 gap-5 items-start">
    <div class="md:col-span-3 flex flex-col gap-5">
        <section class="ap-card overflow-hidden">
            <div class="h-1.5 {{ $project->acceptsDonations() ? 'bg-gradient-to-r from-amber-400 via-emerald-500 to-teal-500' : 'bg-slate-200' }}"></div>
            <div class="p-5 sm:p-6">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="ap-pill {{ $project->acceptsDonations() ? 'ok' : 'mute' }}">{{ $project->acceptsDonations() ? 'Open for gifts' : ($project->status === 'completed' ? 'Completed' : 'Closed') }}</span>
                    @if($days !== null && $days >= 0)<span class="ap-pill {{ $days <= 14 ? 'warn' : 'mute' }}">{{ $days === 0 ? 'Last day' : $days.' '.Str::plural('day', $days).' left' }}</span>@endif
                </div>
                <h1 class="ap-h1" style="font-size:26px;margin-top:10px">{{ $project->title }}</h1>
                @if($project->summary)<p class="ap-lede">{{ $project->summary }}</p>@endif

                <div class="mt-5 rounded-2xl bg-slate-50 border border-slate-100 p-4">
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p class="text-2xl font-black tracking-tight tabular">{{ $cur }} {{ number_format($project->raised(), 2) }}</p>
                            <p class="text-xs text-slate-500">raised of {{ $cur }} {{ number_format($project->target_amount, 2) }}</p>
                        </div>
                        <p class="text-2xl font-black text-emerald-700 tabular">{{ $project->progress() }}%</p>
                    </div>
                    <div class="ap-bar lg mt-3"><span style="width: {{ $project->progress() }}%"></span></div>
                    <div class="grid grid-cols-3 gap-3 mt-4 text-center">
                        <div><p class="text-base font-black tabular">{{ number_format($donorCount) }}</p><p class="text-[11px] text-slate-500">{{ Str::plural('donor', $donorCount) }}</p></div>
                        <div><p class="text-base font-black tabular">{{ $left > 0 ? $cur.' '.number_format($left, 0) : 'Reached' }}</p><p class="text-[11px] text-slate-500">{{ $left > 0 ? 'still needed' : 'target' }}</p></div>
                        <div><p class="text-base font-black tabular">{{ $project->ends_on ? $project->ends_on->format($project->ends_on->isCurrentYear() ? 'j M' : 'j M Y') : '—' }}</p><p class="text-[11px] text-slate-500">{{ $project->acceptsDonations() ? 'closes' : 'ended' }}</p></div>
                    </div>
                </div>

                @if($project->description)
                <div class="text-[14.5px] text-slate-700 mt-5 whitespace-pre-line leading-relaxed">{{ $project->description }}</div>
                @endif
            </div>
        </section>

        @if($project->show_donor_wall)
        <section class="ap-card">
            <div class="ap-card-h"><div><div class="ap-card-t">Donor wall</div><div class="ap-card-s">Alumni who have given to this project</div></div></div>
            <div class="ap-card-b" style="padding-top:6px">
                @forelse($wall as $d)
                @php $nm = $d->wallName(); @endphp
                <div class="ap-row" style="align-items:flex-start">
                    <span class="ap-av" style="--h: {{ $d->is_anonymous ? 150 : crc32($nm) % 360 }}; {{ $d->is_anonymous ? 'background:#cbd5d1' : '' }}">{{ $d->is_anonymous ? '?' : mb_strtoupper(mb_substr($nm, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="flex justify-between gap-3">
                            <p class="ap-name">{{ $nm }}
                                @if(!$d->is_anonymous && $d->alumni)<span class="text-xs font-medium text-slate-400">· Class of {{ $d->alumni->graduation_year }}</span>@endif</p>
                            @if($project->show_amounts)<p class="text-sm font-bold text-slate-700 tabular">{{ $cur }} {{ number_format($d->amount, 2) }}</p>@endif
                        </div>
                        @if($d->message)<p class="text-[13px] text-slate-600 italic mt-0.5">“{{ $d->message }}”</p>@endif
                        @if($d->paid_at)<p class="ap-meta">{{ $d->paid_at->diffForHumans() }}</p>@endif
                    </div>
                </div>
                @empty
                <div class="ap-empty" style="padding:22px 10px">Be the first to give.</div>
                @endforelse
            </div>
        </section>
        @endif
    </div>

    <div class="md:col-span-2 md:sticky md:top-32">
        <section class="ap-card" style="padding:20px">
            @if(!$project->acceptsDonations())
            <div class="ap-empty" style="padding:14px 4px">
                <div class="ap-empty-ic" style="background:#eef1ef;color:var(--ap-muted)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg></div>
                <b>This project is not taking donations right now.</b>
                Thank you to everyone who gave.
            </div>
            @elseif(!$onlineEnabled)
            <p class="ap-card-t">Online giving is not available yet.</p>
            <p class="text-[13px] text-slate-500 mt-1.5">To give, please contact your year group leader or the association executives.</p>
            @else
            <form method="POST" action="{{ route('alumni.giving.donate', [$school->slug, $project]) }}" class="flex flex-col gap-4"
                  x-data="{ amount: @js(old('amount', '')), anon: @js((bool) old('is_anonymous')), busy: false }" @submit="busy = true">
                @csrf
                <div>
                    <h2 class="ap-card-t">Make a gift</h2>
                    <p class="ap-card-s">Choose an amount or type your own</p>
                </div>
                <div class="grid grid-cols-4 gap-2">
                    @foreach([50, 100, 200, 500] as $preset)
                    <button type="button" @click="amount = {{ $preset }}" :class="amount == {{ $preset }} ? 'bg-emerald-700 text-white border-emerald-700 shadow' : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-300'"
                            class="h-11 rounded-xl border text-sm font-bold tabular transition">{{ $preset }}</button>
                    @endforeach
                </div>
                <div>
                    <label class="ap-label" for="gift-amount">Amount ({{ $cur }})</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">{{ $cur }}</span>
                        <input id="gift-amount" type="number" name="amount" x-model="amount" step="0.01" min="{{ $min }}" required inputmode="decimal"
                               class="ap-field tabular @error('amount') is-error @enderror" style="padding-left:{{ 22 + strlen($cur) * 9 }}px;font-weight:700">
                    </div>
                    @error('amount')<p class="ap-err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="ap-label" for="gift-msg">Message <small>(optional, shown on the wall)</small></label>
                    <input id="gift-msg" type="text" name="message" value="{{ old('message') }}" maxlength="255" class="ap-field" placeholder="e.g. For the next generation">
                </div>
                <label class="ap-switch">
                    <input type="checkbox" name="is_anonymous" value="1" x-model="anon" @checked(old('is_anonymous'))>
                    <span class="ap-knob"></span>
                    <span><span class="block text-sm font-bold text-slate-800">Give anonymously</span><span class="block text-xs text-slate-500" x-text="anon ? 'The wall will show “Anonymous”.' : 'Your name will be on the donor wall.'">Your name will be on the donor wall.</span></span>
                </label>
                <button class="ap-btn ap-btn-primary w-full" style="height:48px;font-size:15px" :disabled="busy">
                    <span x-show="!busy">Give<span x-show="amount" x-text="' {{ $cur }} ' + Number(amount).toFixed(2)"></span></span>
                    <span x-show="busy" x-cloak>Opening Paystack…</span>
                </button>
                <p class="flex gap-2 text-[11.5px] text-slate-500">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    Paid securely through Paystack (Mobile Money or card), straight to the association's account.
                </p>
            </form>
            @endif
        </section>
    </div>
</div>
@endsection
