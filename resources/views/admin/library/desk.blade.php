@extends('layouts.app')
@section('page_title', 'Lending Desk')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Lending desk</span>
@endsection
@section('content')
<div class="space-y-5" x-data="libDesk()" x-init="init()">

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Lending desk</h1>
            <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Scan the borrower's ID card, then scan books. A book that is out comes back; a book from the shelf goes out.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.library.index') }}" class="btn-secondary text-sm">← Library</a>
            <a href="{{ route('admin.library.return-form') }}" class="btn-secondary text-sm">Returns list</a>
        </div>
    </div>

    <div class="grid lg:grid-cols-5 gap-5">
        {{-- Scan --}}
        <div class="lg:col-span-3 space-y-4">
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 sm:p-5 space-y-3">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Scan or type a code</label>
                <form @submit.prevent="submitCode()" class="flex gap-2">
                    <input x-ref="code" x-model="code" type="text" autocomplete="off" autofocus
                           placeholder="ID card, book label, ISBN, or index number…"
                           class="form-input flex-1 text-base font-mono">
                    <button type="submit" class="btn-primary text-sm" :disabled="!!busy">Go</button>
                    <button type="button" @click="toggleCamera()" class="btn-secondary text-sm whitespace-nowrap"
                            x-text="camOn ? 'Stop camera' : 'Camera'"></button>
                </form>
                <div x-show="camOn" x-cloak class="relative rounded-xl overflow-hidden bg-black aspect-video max-h-72">
                    <video x-ref="video" class="w-full h-full object-cover" muted playsinline></video>
                    <div class="absolute inset-x-8 top-1/2 h-0.5 bg-red-500/70"></div>
                </div>
                <p x-show="camErr" x-cloak class="text-xs text-red-600" x-text="camErr"></p>

                <div class="grid sm:grid-cols-2 gap-3 pt-1">
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Lend for</label>
                        <select x-model.number="days" class="form-input w-full text-sm">
                            <template x-for="d in [3, 7, 14, 21, 30]" :key="d"><option :value="d" x-text="d + ' days'"></option></template>
                        </select>
                        <p class="text-[10px] text-gray-400">A book with a shorter limit uses its own limit.</p>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Next return comes back</label>
                        <select x-model="condition" class="form-input w-full text-sm" :class="condition === 'damaged' || condition === 'lost' ? 'ring-2 ring-red-300' : ''">
                            <option value="good">In good condition</option>
                            <option value="fair">Fair (some wear)</option>
                            <option value="damaged">Damaged (charge 50%)</option>
                            <option value="lost">Lost (charge replacement)</option>
                        </select>
                        <p class="text-[10px] text-gray-400">Goes back to "good" after one return.</p>
                    </div>
                </div>

                <div x-show="flash" x-cloak class="rounded-xl px-4 py-3 text-sm font-semibold"
                     :class="{ 'bg-emerald-50 text-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300': flash?.kind === 'ok',
                               'bg-amber-50 text-amber-800 dark:bg-amber-900/20 dark:text-amber-300': flash?.kind === 'warn',
                               'bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-300': flash?.kind === 'err' }">
                    <span x-text="flash?.text"></span>
                </div>
            </div>

            {{-- Activity --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm">
                <div class="px-4 py-3 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between">
                    <p class="text-sm font-bold text-gray-900 dark:text-white">This session</p>
                    <p class="text-[11px] text-gray-400"><span x-text="counts.lent"></span> lent · <span x-text="counts.returned"></span> returned</p>
                </div>
                <ul class="divide-y divide-gray-100 dark:divide-white/[0.06] max-h-96 overflow-y-auto">
                    <template x-for="a in log" :key="a.key">
                        <li class="px-4 py-2.5 flex items-center gap-3 text-sm">
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full uppercase"
                                  :class="a.action === 'lent' ? 'bg-indigo-100 text-indigo-700' : (a.action === 'returned' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600')"
                                  x-text="a.action"></span>
                            <span class="flex-1 min-w-0 text-gray-700 dark:text-gray-200" x-text="a.text"></span>
                            <span class="text-[11px] text-gray-400" x-text="a.time"></span>
                            <button type="button" x-show="a.undo_url && !a.undone && Date.now() - a.at < 60000" @click="undo(a)"
                                    class="text-[11px] font-bold text-red-600 hover:underline">Undo</button>
                        </li>
                    </template>
                    <li x-show="!log.length" class="px-4 py-6 text-center text-sm text-gray-400">Nothing yet. Scan an ID card to start.</li>
                </ul>
            </div>
        </div>

        {{-- Borrower --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Borrower</p>
                    <button type="button" x-show="who" x-cloak @click="clearWho()" class="text-[11px] font-semibold text-gray-500 hover:text-gray-800">Clear (next person)</button>
                </div>

                <div x-show="!who" class="relative">
                    <input type="text" x-model="q" @input.debounce.300ms="search()" placeholder="…or search by name / index number"
                           class="form-input w-full text-sm">
                    <div x-show="results.length" x-cloak class="absolute z-10 mt-1 w-full bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-100 dark:border-white/[0.06] max-h-64 overflow-y-auto">
                        <template x-for="r in results" :key="r.type + r.id">
                            <button type="button" @click="pick(r)" class="w-full text-left px-3 py-2 hover:bg-gray-50 dark:hover:bg-white/5">
                                <p class="text-sm font-semibold text-gray-900 dark:text-white" x-text="r.name"></p>
                                <p class="text-[11px] text-gray-400" x-text="r.sub"></p>
                            </button>
                        </template>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-2">Books scanned with no borrower chosen are returned if they are out.</p>
                </div>

                <template x-if="who">
                    <div class="space-y-3">
                        <div>
                            <p class="text-lg font-extrabold text-gray-900 dark:text-white" x-text="who.name"></p>
                            <p class="text-xs text-gray-400" x-text="who.sub"></p>
                        </div>
                        <div x-show="!who.allowed" class="rounded-lg bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-300 text-xs px-3 py-2">
                            <p class="font-semibold">Cannot borrow right now</p>
                            <template x-for="e in who.errors"><p x-text="e"></p></template>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Books out (<span x-text="who.loans.length"></span>)</p>
                            <ul class="space-y-1">
                                <template x-for="l in who.loans" :key="l.id">
                                    <li class="text-sm flex justify-between gap-2">
                                        <span class="truncate text-gray-700 dark:text-gray-200"><span x-text="l.title"></span> <span class="text-[10px] text-gray-400" x-text="l.copy ? '· ' + l.copy : ''"></span></span>
                                        <span class="text-[11px] whitespace-nowrap" :class="l.overdue ? 'text-red-600 font-bold' : 'text-gray-400'" x-text="(l.overdue ? 'overdue · ' : 'due ') + l.due"></span>
                                    </li>
                                </template>
                                <li x-show="!who.loans.length" class="text-xs text-gray-400">None.</li>
                            </ul>
                        </div>
                        <div x-show="who.fines.length">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Unpaid fines · <span x-text="money(who.fines_total)"></span></p>
                            <ul class="space-y-2">
                                <template x-for="f in who.fines" :key="f.id">
                                    <li class="text-sm">
                                        <div class="flex justify-between gap-2"><span class="truncate" x-text="f.title"></span><b x-text="money(f.amount)"></b></div>
                                        <div class="flex gap-1.5 mt-1">
                                            <select x-model="payMethod" class="form-input text-xs py-1 flex-1">
                                                @foreach($methods as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                                            </select>
                                            <button type="button" @click="pay(f)" :disabled="!!busy" class="text-[11px] font-bold px-3 rounded-lg bg-emerald-600 text-white disabled:opacity-50">Take payment</button>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
            </div>

            <div class="rounded-2xl border border-dashed border-gray-200 dark:border-white/10 p-4 text-xs text-gray-500 dark:text-gray-400 space-y-1">
                <p class="font-semibold text-gray-700 dark:text-gray-200">Tips</p>
                <p>A USB scanner works too: keep the cursor in the code box and scan.</p>
                <p>Each copy's label has its own barcode, so the desk knows exactly which copy went out. Print labels from the Catalogue.</p>
                <p>Returns can be undone for one minute if you scanned the wrong book.</p>
            </div>
        </div>
    </div>
</div>

@include('admin.library._scanner-js')
<script>
function libDesk() {
    const csrf = @json(csrf_token());
    const currency = @json($currency);
    const http = async (url, opts = {}) => {
        const r = await fetch(url, { ...opts, headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', ...(opts.headers || {}) } });
        const d = await r.json().catch(() => ({}));
        return { ok: r.ok, status: r.status, d };
    };
    return {
        code: '', q: '', results: [], who: null, busy: 0, flash: null, log: [], counts: { lent: 0, returned: 0 },
        days: {{ $defaultDays }}, condition: 'good', payMethod: 'cash',
        camOn: false, camErr: '', scanner: null,

        init() {
            if (![3, 7, 14, 21, 30].includes(this.days)) this.days = 14;
            document.addEventListener('visibilitychange', () => { if (document.hidden) this.stopCamera(); });
        },
        money(v) { return currency + ' ' + Number(v || 0).toFixed(2); },
        say(text, kind = 'ok') { this.flash = { text, kind }; },
        focus() { this.$nextTick(() => this.$refs.code?.focus()); },

        async submitCode() {
            const c = this.code.trim();
            this.code = '';
            if (c) await this.scan(c);
            this.focus();
        },
        async scan(code) {
            this.busy++;
            const { ok, d } = await http(@json(route('admin.library.desk.scan')), {
                method: 'POST',
                body: JSON.stringify({ code, borrower_type: this.who?.type, borrower_id: this.who?.id, days: this.days, condition: this.condition }),
            }).catch(() => ({ ok: false, d: { message: 'No connection. Try again.' } }));
            this.busy--;
            if (d.borrower) this.who = d.borrower;
            if (d.action === 'borrower') { this.say('Borrower: ' + d.borrower.name + (d.borrower.allowed ? '. Now scan the books.' : '. They cannot borrow right now — see the red box.'), d.borrower.allowed ? 'ok' : 'warn'); return; }
            if (d.action === 'lent') { this.counts.lent++; this.addLog('lent', d.message); this.say(d.message); return; }
            if (d.action === 'returned') {
                this.counts.returned++; this.condition = 'good';
                this.addLog('returned', d.message + (d.fine > 0 ? ' Fine ' + this.money(d.fine) + '.' : ''), d.undo_url);
                this.say(d.message + (d.fine > 0 ? ' Fine: ' + this.money(d.fine) + ' — take payment on the right, or later on the Fines page.' : ''), d.fine > 0 ? 'warn' : 'ok');
                return;
            }
            this.say(d.message || (ok ? 'Done.' : 'Something went wrong.'), d.action === 'need_borrower' ? 'warn' : 'err');
        },
        addLog(action, text, undo_url = null) {
            const now = new Date();
            this.log.unshift({ key: now.getTime() + Math.random(), at: now.getTime(), time: now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }), action, text, undo_url, undone: false });
            this.log = this.log.slice(0, 60);
        },
        async undo(a) {
            const { ok, d } = await http(a.undo_url, { method: 'POST', body: '{}' });
            this.say(d.message || (ok ? 'Undone.' : 'Could not undo.'), ok ? 'ok' : 'err');
            if (ok) { a.undone = true; this.counts.returned--; a.text += ' (undone)'; this.refreshWho(); }
        },
        async search() {
            if (this.q.trim().length < 2) { this.results = []; return; }
            const { d } = await http(@json(route('admin.library.desk.search')) + '?q=' + encodeURIComponent(this.q.trim()));
            this.results = Array.isArray(d) ? d : [];
        },
        async pick(r) {
            this.results = []; this.q = '';
            const { ok, d } = await http(@json(route('admin.library.desk.borrower')) + '?type=' + r.type + '&id=' + r.id);
            if (ok) { this.who = d.borrower; this.say('Borrower: ' + d.borrower.name + '. Now scan the books.'); }
            this.focus();
        },
        async refreshWho() {
            if (!this.who) return;
            const { ok, d } = await http(@json(route('admin.library.desk.borrower')) + '?type=' + this.who.type + '&id=' + this.who.id);
            if (ok) this.who = d.borrower;
        },
        clearWho() { this.who = null; this.flash = null; this.focus(); },
        async pay(f) {
            this.busy++;
            const { ok, d } = await http(f.pay_url, { method: 'POST', body: JSON.stringify({ method: this.payMethod }) });
            this.busy--;
            this.say(d.message || (ok ? 'Paid.' : 'Could not record the payment.'), ok ? 'ok' : 'err');
            if (ok) {
                this.addLog('paid', f.title + ' — ' + this.money(f.amount));
                if (d.receipt_url) window.open(d.receipt_url, '_blank');
                this.refreshWho();
            }
        },
        async toggleCamera() { this.camOn ? this.stopCamera() : this.startCamera(); },
        async startCamera() {
            this.camErr = ''; this.camOn = true;
            await this.$nextTick();
            this.scanner = this.scanner || libScanner();
            try { await this.scanner.start(this.$refs.video, code => this.scan(code)); }
            catch (e) { this.camErr = e.message; this.camOn = false; }
        },
        stopCamera() { this.scanner?.stop(); this.camOn = false; },
    };
}
</script>
@endsection
