{{--
    PTA dues owed by the family, shown on the parent and student Fees pages.
    PTA dues are billed to the parent (PTA member), not to the student, and are
    paid to the PTA, so they are listed apart from school fees.
    Needs: $ptaDues (unpaid/partial PtaDue rows with term), $ptaAudience ('parent'|'student').
--}}
@php
    $ptaOwed = (float) $ptaDues->sum(fn ($d) => $d->amount - $d->paid_amount);
    $ptaCur  = school_currency();
    $ptaFmt  = fn ($v) => $ptaCur.' '.number_format((float) $v, 2);
@endphp
@if($ptaDues->isNotEmpty())
<section class="bg-white dark:bg-slate-900 rounded-2xl border border-amber-200 dark:border-amber-800/60 p-5 shadow-sm">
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
                <span class="font-semibold text-gray-900 dark:text-white">{{ $d->term?->name ?? 'PTA dues' }}</span>
                <span class="text-gray-500 dark:text-slate-400">{{ $ptaFmt($d->paid_amount) }} paid of {{ $ptaFmt($d->amount) }}</span>
            </div>
            <div class="mt-2 h-1.5 rounded-full bg-amber-100 dark:bg-slate-700 overflow-hidden"><div class="h-full rounded-full bg-amber-500" style="width: {{ $pct }}%"></div></div>
        </div>
        @endforeach
    </div>
    <p class="text-xs text-gray-500 dark:text-slate-400 mt-3">
        Pay at the school office or to the PTA treasurer and ask for a receipt.
        @if($ptaAudience === 'parent' && Route::has('parent.pta'))<a href="{{ route('parent.pta') }}" class="font-semibold text-emerald-600 hover:underline">PTA page →</a>@endif
    </p>
</section>
@endif
