{{--
    PTA dues owed by the family, shown on the parent and student Fees pages.
    PTA dues are billed to the parent (PTA member), not to the student, and are
    paid to the PTA, so they are listed apart from school fees.
    Needs: $ptaDues (unpaid/partial PtaDue rows with term), $ptaAudience ('parent'|'student').
    Optional: $ptaCanPay (parent can pay online), $ptaFlash (show the pay result message).
--}}
@php
    $ptaOwed = (float) $ptaDues->sum(fn ($d) => $d->amount - $d->paid_amount);
    $ptaCur  = school_currency();
    $ptaFmt  = fn ($v) => $ptaCur.' '.number_format((float) $v, 2);
    $ptaTermId = (int) \App\Models\Term::withoutGlobalScopes()->where('school_id', $ptaDues->first()?->school_id)->where('is_active', true)->value('id');
@endphp
@if(($ptaFlash ?? false) && (session('success') || session('error') || session('info')))
@foreach(['success' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:bg-emerald-900/20 dark:border-emerald-800 dark:text-emerald-300', 'info' => 'border-sky-200 bg-sky-50 text-sky-700 dark:bg-sky-900/20 dark:border-sky-800 dark:text-sky-300', 'error' => 'border-red-200 bg-red-50 text-red-700 dark:bg-red-900/20 dark:border-red-800 dark:text-red-300'] as $k => $cls)
@if(session($k))<div class="rounded-xl border px-4 py-3 text-sm {{ $cls }}" role="status">{{ session($k) }}</div>@endif
@endforeach
@endif
@if($ptaDues->isNotEmpty())
<section id="pta-dues" class="bg-white dark:bg-slate-900 rounded-2xl border border-amber-200 dark:border-amber-800/60 p-5 shadow-sm">
    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-600 dark:text-amber-400">PTA dues</p>
            <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">
                {{ $ptaAudience === 'student' ? 'Owed by your parent or guardian to the PTA' : 'Owed to the PTA. Separate from school fees' }}
            </p>
        </div>
        <p class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 tabular-nums">{{ $ptaFmt($ptaOwed) }}</p>
    </div>
    <div class="mt-4 space-y-2">
        @foreach($ptaDues as $d)
        @php $pct = $d->amount > 0 ? min(100, $d->paid_amount / $d->amount * 100) : 0; @endphp
        <div class="rounded-xl bg-amber-50/70 dark:bg-amber-900/10 border border-amber-100 dark:border-amber-800/40 px-4 py-3">
            <div class="flex items-center justify-between gap-3 text-sm">
                <span class="font-semibold text-gray-900 dark:text-white">{{ $d->name() }}@if($d->isArrears($ptaTermId))<span class="ml-1.5 text-[10.5px] font-bold uppercase tracking-wide text-red-600 dark:text-red-400">Arrears</span>@endif</span>
                <span class="text-gray-500 dark:text-slate-400">{{ $ptaFmt($d->paid_amount) }} paid of {{ $ptaFmt($d->amount) }}</span>
            </div>
            <div class="mt-2 h-1.5 rounded-full bg-amber-100 dark:bg-slate-700 overflow-hidden"><div class="h-full rounded-full bg-amber-500" style="width: {{ $pct }}%"></div></div>
        </div>
        @endforeach
    </div>
    @if($ptaAudience === 'parent' && ($ptaCanPay ?? false))
    <form method="POST" action="{{ route('parent.pta.pay') }}" class="mt-4 flex items-center gap-3 flex-wrap" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <button type="submit" :disabled="busy" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-sm font-semibold shadow-sm">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            <span x-text="busy ? 'Opening Paystack…' : 'Pay {{ $ptaFmt($ptaOwed) }} online'">Pay {{ $ptaFmt($ptaOwed) }} online</span>
        </button>
        <span class="text-xs text-gray-500 dark:text-slate-400">Mobile money or card, through Paystack.</span>
    </form>
    @endif
    <p class="text-xs text-gray-500 dark:text-slate-400 mt-3">
        {{ $ptaAudience === 'parent' && ($ptaCanPay ?? false) ? 'Or pay' : 'Pay' }} at the school office or to the PTA treasurer and ask for a receipt.
        @if($ptaAudience === 'parent' && Route::has('parent.pta'))<a href="{{ route('parent.pta') }}" class="font-semibold text-emerald-600 hover:underline">PTA page →</a>@endif
    </p>
</section>
@endif
