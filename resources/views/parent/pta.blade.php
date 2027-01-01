@extends('parent.layout')
@section('page_title', 'PTA')

@php
    $cur    = school_currency();
    $money  = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $me     = auth()->guard('parent_portal')->user();
    $owed   = (float) $duesBalance->sum(fn ($d) => $d->amount - $d->paid_amount);
    $myRate = $myAttendance['total'] ? (int) round($myAttendance['came'] / $myAttendance['total'] * 100) : null;
    $reply  = $rsvp?->rsvp_status;
    $daysTo = $nextMeeting ? (int) today()->diffInDays($nextMeeting->meeting_date, false) : null;
    $balance = $totalIncome - $totalExpense;
    $initials = collect(preg_split('/\s+/', trim((string) ($me->name ?? '?'))))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $card = 'bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60';
@endphp

@section('content')
<div class="space-y-5">

    {{-- Header --}}
    <section class="relative overflow-hidden rounded-3xl p-6 text-white" style="background:radial-gradient(120% 140% at 100% 0%, color-mix(in srgb, var(--primary, #059669) 60%, #0f172a) 0%, #0f172a 65%)">
        <div class="absolute -right-16 -top-16 w-64 h-64 rounded-full border border-white/10"></div>
        <p class="text-[11px] font-bold uppercase tracking-[.14em] text-white/60">Parent-Teacher Association</p>
        <div class="mt-3 flex flex-wrap items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-white/15 flex items-center justify-center text-lg font-extrabold">{{ $initials }}</div>
            <div class="min-w-0">
                <h1 class="text-2xl font-extrabold tracking-tight">{{ $me->name }}</h1>
                @if($member)
                <p class="text-sm text-white/75 mt-0.5">
                    {{ \App\Models\PtaMember::ROLES[$member->role] ?? ucfirst($member->role) }}
                    · {{ ucfirst($member->status) }} member
                    @if($member->joined_at) · since {{ $member->joined_at->format('M Y') }}@endif
                </p>
                @else
                <p class="text-sm text-white/75 mt-0.5">You are not a PTA member yet. Ask the school office to add you.</p>
                @endif
            </div>
        </div>
        @if($member)
        <div class="mt-5 grid grid-cols-3 gap-2 max-w-xl">
            <div class="rounded-xl bg-white/10 px-3 py-2.5">
                <p class="text-[11px] text-white/60">You owe</p>
                <p class="text-lg font-extrabold tabular-nums {{ $owed > 0 ? 'text-amber-300' : '' }}">{{ $owed > 0 ? $money($owed) : 'Nothing' }}</p>
            </div>
            <div class="rounded-xl bg-white/10 px-3 py-2.5">
                <p class="text-[11px] text-white/60">You've paid</p>
                <p class="text-lg font-extrabold tabular-nums">{{ $money($duesPaid) }}</p>
            </div>
            <div class="rounded-xl bg-white/10 px-3 py-2.5">
                <p class="text-[11px] text-white/60">Meetings attended</p>
                <p class="text-lg font-extrabold tabular-nums">{{ $myRate === null ? '—' : $myAttendance['came'].' of '.$myAttendance['total'] }}</p>
            </div>
        </div>
        @endif
    </section>

    @if(session('success'))
    <div class="rounded-xl border border-emerald-200 bg-emerald-50 dark:bg-emerald-900/20 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="rounded-xl border border-red-200 bg-red-50 dark:bg-red-900/20 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-300">{{ session('error') }}</div>
    @endif

    <div class="grid lg:grid-cols-5 gap-5">
        <div class="lg:col-span-3 space-y-5">

            {{-- Next meeting --}}
            <section class="{{ $card }} p-5">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Next meeting</h2>
                    @if($nextMeeting)<span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">{{ $daysTo === 0 ? 'Today' : ($daysTo === 1 ? 'Tomorrow' : 'In '.$daysTo.' days') }}</span>@endif
                </div>
                @if($nextMeeting)
                <div class="flex items-start gap-4">
                    <div class="w-16 flex-shrink-0 rounded-2xl overflow-hidden text-center border border-gray-200 dark:border-slate-700">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-white py-1" style="background:var(--primary, #059669)">{{ $nextMeeting->meeting_date->format('M') }}</div>
                        <div class="text-2xl font-extrabold py-1.5 text-gray-900 dark:text-white">{{ $nextMeeting->meeting_date->format('j') }}</div>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[15px] font-bold text-gray-900 dark:text-white">{{ $nextMeeting->title }}</p>
                        <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">{{ $nextMeeting->meeting_date->format('l j F') }} · {{ $nextMeeting->timeRange() }}</p>
                        <p class="text-sm text-gray-500 dark:text-slate-400">{{ $nextMeeting->venue ?: 'Venue to be announced' }}</p>
                        @if($fineNotice = app(\App\Services\PtaFineService::class)->notice($nextMeeting))<p class="text-sm font-semibold text-amber-600 dark:text-amber-400 mt-1">{{ $fineNotice }}</p>@endif
                    </div>
                </div>

                @php $ptaSchool = $student->school; $canReply = $ptaSchool?->ptaOption('portal_replies') ?? true; $allowMaybe = $ptaSchool?->ptaOption('allow_maybe') ?? true; @endphp
                @if($member && ! $canReply)
                <p class="mt-5 text-sm text-gray-500 dark:text-slate-400">Reply using the link in your SMS invitation.</p>
                @endif
                @if($member && $canReply)
                <form method="POST" action="{{ route('parent.pta.rsvp') }}" class="mt-5">
                    @csrf
                    <input type="hidden" name="meeting_id" value="{{ $nextMeeting->id }}">
                    <p class="text-sm font-semibold text-gray-700 dark:text-slate-300 mb-2">
                        @if($reply && $reply !== 'pending')
                            You said: <span class="{{ $reply === 'yes' ? 'text-emerald-600' : ($reply === 'no' ? 'text-red-500' : 'text-amber-600') }}">{{ ['yes' => 'I will come', 'no' => 'I can\'t come', 'maybe' => 'Maybe'][$reply] }}</span>. You can change it.
                        @else
                            Will you come?
                        @endif
                    </p>
                    <div class="grid {{ $allowMaybe ? 'grid-cols-3' : 'grid-cols-2' }} gap-2">
                        @foreach(array_filter(['yes' => ['I will come', 'emerald'], 'maybe' => $allowMaybe ? ['Maybe', 'amber'] : null, 'no' => ['I can\'t come', 'red']]) as $val => [$label, $c])
                        <button type="submit" name="response" value="{{ $val }}"
                            class="h-11 rounded-xl text-sm font-semibold border transition {{ $reply === $val
                                ? "bg-$c-500 border-$c-500 text-white shadow-sm"
                                : "bg-white dark:bg-slate-800 border-gray-200 dark:border-slate-600 text-gray-700 dark:text-slate-200 hover:border-$c-400 hover:text-$c-600" }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </form>
                @endif
                @if($member && $rsvp?->token)
                <a href="{{ route('pta.invite', $rsvp->token) }}" class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-emerald-600 hover:underline">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    {{ $canReply ? 'Your invitation: entry pass and agenda' : 'Open your invitation to reply' }}
                </a>
                @endif
                @else
                <p class="text-sm text-gray-500 dark:text-slate-400">No meeting has been scheduled yet. You will get a text when one is.</p>
                @endif
            </section>

            {{-- Dues --}}
            @if($member)
            <section class="{{ $card }} p-5">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">My dues</h2>
                    <a href="{{ route('parent.pta.statement') }}" target="_blank" class="text-xs font-semibold text-[var(--primary,#059669)] hover:underline">Statement</a>
                </div>
                @forelse($duesBalance as $d)
                @php $p = $d->amount > 0 ? min(100, $d->paid_amount / $d->amount * 100) : 0; @endphp
                <div class="rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/60 dark:bg-amber-900/10 p-4 {{ $loop->first ? '' : 'mt-2' }}">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $d->name() }}</p>
                            <p class="text-xs text-gray-500 dark:text-slate-400">{{ $money($d->paid_amount) }} paid of {{ $money($d->amount) }}</p>
                        </div>
                        <p class="text-lg font-extrabold text-amber-600 dark:text-amber-400 tabular-nums">{{ $money($d->amount - $d->paid_amount) }}</p>
                    </div>
                    <div class="mt-3 h-1.5 rounded-full bg-amber-100 dark:bg-slate-700 overflow-hidden"><div class="h-full rounded-full bg-amber-500" style="width: {{ $p }}%"></div></div>
                </div>
                @empty
                <div class="flex items-center gap-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/15 border border-emerald-200 dark:border-emerald-800/60 p-4">
                    <svg class="w-6 h-6 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <p class="text-sm text-emerald-800 dark:text-emerald-300">You are up to date. Thank you for supporting the PTA.</p>
                </div>
                @endforelse
                @if($owed > 0)<p class="text-xs text-gray-500 dark:text-slate-400 mt-3">Pay at the school office or to the PTA treasurer and ask for a receipt.</p>@endif

                @if($plan && $planProgress)
                <div class="mt-5 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-2">My instalment plan</h3>
                    <div class="text-gray-700 dark:text-slate-300">@include('pta._plan-schedule', ['progress' => $planProgress, 'money' => $money])</div>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-2">Any payment, at the office or online, counts towards the next part.</p>
                </div>
                @endif
            </section>

            <section class="{{ $card }} p-5" id="pta-payments">
                <h2 class="text-base font-bold text-gray-900 dark:text-white mb-3">My payments</h2>
                @forelse($payments as $p)
                <div class="flex items-center gap-3 py-2.5 {{ $loop->first ? '' : 'border-t border-gray-100 dark:border-slate-700/60' }} {{ $p->isReversed() ? 'opacity-60' : '' }}">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $p->paid_at?->format('j M Y') }} · {{ $p->methodLabel() }}</p>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Receipt {{ $p->receipt_number }}@if($p->isReversed()) · cancelled by the school @endif</p>
                    </div>
                    <p class="text-sm font-extrabold tabular-nums text-gray-900 dark:text-white {{ $p->isReversed() ? 'line-through' : '' }}">{{ $money($p->amount) }}</p>
                    @unless($p->isReversed())<a href="{{ route('parent.pta.receipt', $p) }}" target="_blank" class="text-xs font-semibold text-[var(--primary,#059669)] hover:underline">Receipt</a>@endunless
                </div>
                @empty
                <p class="text-sm text-gray-500 dark:text-slate-400">No payments yet. Receipts for what you pay, at the office or online, appear here.</p>
                @endforelse
            </section>
            @endif

            {{-- Recent meetings and decisions --}}
            <section class="{{ $card }} p-5">
                <h2 class="text-base font-bold text-gray-900 dark:text-white mb-1">What was decided</h2>
                <p class="text-xs text-gray-500 dark:text-slate-400 mb-4">Resolutions passed at recent meetings</p>
                @forelse($recentMeetings as $m)
                <div class="{{ $loop->first ? '' : 'border-t border-gray-100 dark:border-slate-700/60 pt-4 mt-4' }}">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $m->title }}</p>
                        <span class="text-xs text-gray-400 whitespace-nowrap">{{ $m->meeting_date->format('j M Y') }}</span>
                    </div>
                    @if($m->resolutions->isNotEmpty())
                    <ul class="mt-2 space-y-1.5">
                        @foreach($m->resolutions as $r)
                        <li class="flex gap-2 text-sm text-gray-600 dark:text-slate-300">
                            <svg class="w-4 h-4 mt-0.5 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>{{ $r->description }}</span>
                        </li>
                        @endforeach
                    </ul>
                    @else
                    <p class="text-xs text-gray-400 mt-1">{{ $m->resolutions_count ? 'No resolutions were passed.' : 'No resolutions recorded.' }}</p>
                    @endif
                </div>
                @empty
                <p class="text-sm text-gray-500 dark:text-slate-400">No meetings have been held yet.</p>
                @endforelse
            </section>
        </div>

        <div class="lg:col-span-2 space-y-5">
            {{-- Money --}}
            <section class="{{ $card }} p-5">
                <h2 class="text-base font-bold text-gray-900 dark:text-white mb-4">PTA money</h2>
                <div class="space-y-3">
                    <div class="flex items-center justify-between text-sm"><span class="text-gray-500 dark:text-slate-400">Collected</span><span class="font-bold text-gray-900 dark:text-white tabular-nums">{{ $money($totalIncome) }}</span></div>
                    <div class="flex items-center justify-between text-sm pl-3"><span class="text-xs text-gray-400">of which donations</span><span class="text-xs text-gray-500 tabular-nums">{{ $money($totalDonations) }}</span></div>
                    <div class="flex items-center justify-between text-sm"><span class="text-gray-500 dark:text-slate-400">Spent</span><span class="font-bold text-gray-900 dark:text-white tabular-nums">{{ $money($totalExpense) }}</span></div>
                    <div class="h-2 rounded-full bg-gray-100 dark:bg-slate-700 overflow-hidden"><div class="h-full rounded-full" style="width: {{ $totalIncome > 0 ? min(100, $totalExpense / $totalIncome * 100) : 0 }}%;background:var(--primary, #059669)"></div></div>
                    <div class="flex items-center justify-between pt-3 border-t border-gray-100 dark:border-slate-700/60"><span class="text-sm font-semibold text-gray-700 dark:text-slate-300">Balance</span><span class="text-lg font-extrabold tabular-nums {{ $balance < 0 ? 'text-red-500' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $money($balance) }}</span></div>
                </div>
            </section>

            {{-- Projects --}}
            <section class="{{ $card }} p-5">
                <h2 class="text-base font-bold text-gray-900 dark:text-white mb-4">Projects</h2>
                @forelse($projects as $p)
                <div class="{{ $loop->first ? '' : 'mt-4 pt-4 border-t border-gray-100 dark:border-slate-700/60' }}">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $p->name }}</p>
                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">{{ (int) $p->progress_percent }}%</span>
                    </div>
                    @if($p->description)<p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">{{ Str::limit($p->description, 90) }}</p>@endif
                    <div class="mt-2 h-1.5 rounded-full bg-gray-100 dark:bg-slate-700 overflow-hidden"><div class="h-full rounded-full" style="width: {{ (int) $p->progress_percent }}%;background:var(--primary, #059669)"></div></div>
                    <p class="text-[11px] text-gray-400 mt-1.5">Budget {{ $money($p->budget) }} · spent {{ $money($p->spent) }}</p>
                </div>
                @empty
                <p class="text-sm text-gray-500 dark:text-slate-400">No projects under way right now.</p>
                @endforelse
            </section>
        </div>
    </div>
</div>
@endsection
