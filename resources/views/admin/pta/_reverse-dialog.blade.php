{{-- Reverse a payment: needs `rev` ({url, receipt, name, amount, online}) in the page's Alpine data. --}}
<div x-show="rev" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="rev = null"></div>
    <template x-if="rev">
    <form method="POST" :action="rev.url" class="pt-dlg-box" style="max-width:440px" @click.stop role="dialog" aria-modal="true">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i" style="background:var(--ax-red-soft);color:var(--ax-red)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg></div>
            <div><div class="pt-dlg-t">Reverse <span x-text="rev.receipt"></span></div><div class="pt-dlg-s"><span x-text="rev.name"></span> · <span x-text="rev.amount"></span></div></div>
            <button type="button" class="pt-dlg-x" @click="rev = null" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b">
            <label class="pt-f" for="rev-why">Why</label>
            <input id="rev-why" type="text" name="reason" required maxlength="150" class="pt-fi" placeholder="e.g. Recorded for the wrong parent" x-init="$nextTick(() => $el.focus())">
            <div class="pt-help">The money comes off the bills it paid, and the receipt is kept, marked reversed. It shows in the money log.</div>
            <div class="pt-help" x-show="rev.online" style="color:var(--ax-amber)">This was paid online. Reversing it here does not send money back: refund the parent from your Paystack dashboard.</div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="rev = null">Keep it</button>
            <button type="submit" class="ax-tb ax-tb-primary" style="background:var(--ax-red);box-shadow:none">Reverse payment</button>
        </div>
    </form>
    </template>
</div>
