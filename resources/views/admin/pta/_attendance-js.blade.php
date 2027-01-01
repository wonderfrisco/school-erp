@once
{{-- Shared client logic for PTA attendance: the meeting page list and the gate check-in screen.
     Check-ins that fail because the network is down are kept on the device and sent later. --}}
<script>
window.ptaHttp = async (url, method = 'GET', body = null) => {
    const res = await fetch(url, {
        method,
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
        body: body ? JSON.stringify(body) : null,
        credentials: 'same-origin',
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) { const e = new Error(data.message || 'Request failed'); e.status = res.status; e.data = data; throw e; }
    return data;
};

/**
 * Reads QR codes from a <video>. Uses the browser's own reader where there is one
 * (Chrome/Edge on Android); elsewhere (iPhone, Windows, Firefox) loads jsQR once and
 * decodes camera frames itself. Resolves to an async detect(video) → text|null.
 */
window.ptaQrReader = async () => {
    if ('BarcodeDetector' in window) {
        try {
            const formats = await BarcodeDetector.getSupportedFormats();
            if (formats.includes('qr_code')) {
                const det = new BarcodeDetector({ formats: ['qr_code'] });
                return async (video) => { const c = await det.detect(video); return c.length ? c[0].rawValue : null; };
            }
        } catch (e) {}
    }
    if (!window.jsQR) {
        await new Promise((ok, fail) => {
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js';
            s.onload = ok; s.onerror = () => fail(new Error('Could not load the QR reader. Check the internet connection.'));
            document.head.appendChild(s);
        });
    }
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    return async (video) => {
        if (!video.videoWidth) return null;
        const scale = Math.min(1, 640 / video.videoWidth);   // smaller frames decode fast on phones
        canvas.width = Math.round(video.videoWidth * scale); canvas.height = Math.round(video.videoHeight * scale);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const hit = window.jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' });
        return hit ? hit.data : null;
    };
};

window.ptaAttendance = (cfg) => ({
    q: '', view: cfg.view || 'all', rsvp: '', class_id: '', level: '', house_id: '', owing: false, first_time: false,
    rows: [], page: 1, total: 0, hasMore: false, loading: false, busy: {}, stats: cfg.stats, toast: null, undo: null,
    queue: JSON.parse(localStorage.getItem('pta-q-' + cfg.meeting) || '[]'), online: navigator.onLine,
    outsiders: [], outsidersFor: '',
    _t: null, _poll: null,

    init() {
        this.load(true);
        ['q'].forEach(k => this.$watch(k, () => { clearTimeout(this._t); this._t = setTimeout(() => this.load(true), 250); }));
        ['view', 'rsvp', 'class_id', 'level', 'house_id', 'owing', 'first_time'].forEach(k => this.$watch(k, () => this.load(true)));
        window.addEventListener('online', () => { this.online = true; this.flush(); });
        window.addEventListener('offline', () => this.online = false);
        if (cfg.live) this._poll = setInterval(() => this.refreshStats(), cfg.pollMs || 15000);
        this.flush();
        if (cfg.sentinel !== false) {
            this.$nextTick(() => {
                const s = this.$refs.sentinel;
                if (s) new IntersectionObserver(e => { if (e[0].isIntersecting && this.hasMore && !this.loading) this.more(); }, { rootMargin: '400px' }).observe(s);
            });
        }
    },

    params(extra = {}) {
        const p = { q: this.q, tab: this.view, rsvp: this.rsvp, class_id: this.class_id, level: this.level, house_id: this.house_id,
            owing: this.owing ? 1 : '', first_time: this.first_time ? 1 : '', ...extra };
        return Object.fromEntries(Object.entries(p).filter(([, v]) => v !== '' && v !== null && v !== undefined));
    },
    filtersOn() { return !!(this.rsvp || this.class_id || this.level || this.house_id || this.owing || this.first_time); },
    clearFilters() { this.rsvp = ''; this.class_id = ''; this.level = ''; this.house_id = ''; this.owing = false; this.first_time = false; },

    async load(reset) {
        if (reset) { this.page = 1; }
        if (cfg.requireQuery && this.q.trim().length < 2) { this.rows = []; this.total = 0; this.hasMore = false; return; }
        this.loading = true;
        try {
            const d = await ptaHttp(cfg.urls.data + '?' + new URLSearchParams(this.params({ page: this.page, per: cfg.per || 40 })));
            this.rows = reset ? d.rows : this.rows.concat(d.rows);
            this.total = d.total; this.hasMore = d.has_more;
            // nobody on the list: look for PTA members who weren't invited (walk-ins)
            if (reset) { this.outsiders = []; this.outsidersFor = ''; }
            if (reset && !d.total && cfg.urls.outsiders && this.q.trim().length >= 2) this.findOutsiders();
        } catch (e) { this.say('Could not load the list. ' + (navigator.onLine ? 'Try again.' : 'You are offline.'), 'err'); }
        this.loading = false;
    },
    more() { this.page++; this.load(false); },

    async refreshStats() {
        if (!navigator.onLine) return;
        try { this.stats = await ptaHttp(cfg.urls.stats); } catch (e) {}
    },

    async toggle(row) {
        if (this.busy[row.id]) return;
        this.busy[row.id] = true;
        try {
            const d = await ptaHttp(cfg.urls.row.replace('__ID__', row.id), row.attended ? 'DELETE' : 'POST', { method: 'staff' });
            Object.assign(row, d.row); this.mergeStats(d.stats);
            if (d.status === 'checked_in') this.say('✓ ' + row.name + ' checked in', 'ok', row);
        } catch (e) {
            if (!row.attended && (!navigator.onLine || !e.status)) {
                // offline: keep it on the device and show it as present now
                if (!this.queue.includes(row.id)) this.queue.push(row.id);
                this.saveQueue(); row.attended = true; row.time = new Date().toTimeString().slice(0, 5); row.pending = true;
                this.say('Saved on this device. It will sync when the connection is back.', 'warn');
            } else { this.say(e.message || 'Could not save.', 'err'); }
        }
        this.busy[row.id] = false;
    },

    async byCode(code, method = 'qr') {
        code = (code || '').trim();
        if (!code) return null;
        try {
            const d = await ptaHttp(cfg.urls.code, 'POST', { code, method });
            this.mergeStats(d.stats);
            const i = this.rows.findIndex(r => r.id === d.row.id);
            if (i >= 0) this.rows[i] = d.row; else this.rows.unshift(d.row);
            this.say((d.status === 'already' ? 'Already in: ' : '✓ ') + d.row.name, d.status === 'already' ? 'warn' : 'ok', d.row);
            return d.row;
        } catch (e) { this.say(e.status === 404 ? 'No invitation with that code.' : 'Could not check in. Try again.', 'err'); return null; }
    },

    async findOutsiders() {
        const q = this.q.trim();
        try {
            const d = await ptaHttp(cfg.urls.outsiders + '?' + new URLSearchParams({ q }));
            if (this.q.trim() === q) { this.outsiders = d.members; this.outsidersFor = q; }
        } catch (e) {}
    },
    async walkIn(m) {
        if (this.busy['w' + m.id]) return;
        this.busy['w' + m.id] = true;
        try {
            const d = await ptaHttp(cfg.urls.walkIn, 'POST', { member_id: m.id });
            this.mergeStats(d.stats);
            this.outsiders = this.outsiders.filter(x => x.id !== m.id);
            this.rows.unshift(d.row); this.total++;
            this.say('✓ ' + d.row.name + ' added as a walk-in and checked in', 'ok', d.row);
        } catch (e) { this.say(e.message || 'Could not add them.', 'err'); }
        this.busy['w' + m.id] = false;
    },

    saveQueue() { localStorage.setItem('pta-q-' + cfg.meeting, JSON.stringify(this.queue)); },
    async flush() {
        if (!this.queue.length || !navigator.onLine) return;
        try {
            const d = await ptaHttp(cfg.urls.sync, 'POST', { ids: this.queue });
            this.queue = []; this.saveQueue(); this.mergeStats(d.stats);
            this.rows.forEach(r => r.pending = false);
            if (d.synced) this.say(d.synced + ' check-ins saved on this device were synced.', 'ok');
        } catch (e) {}
    },

    async bulk(present) {
        const label = present ? 'present' : 'absent';
        if (!confirm('Mark all ' + this.total.toLocaleString() + ' shown ' + label + '? (every page, not just what you see)')) return;
        try {
            const d = await ptaHttp(cfg.urls.bulk, 'POST', this.params({ present: present ? 1 : 0 }));
            this.mergeStats(d.stats); this.undo = d.changed ? d : null;
            this.say(d.changed.toLocaleString() + ' marked ' + label + '.', 'ok');
            this.load(true);
        } catch (e) { this.say('Could not mark them. Try again.', 'err'); }
    },
    async undoBulk() {
        try {
            const d = await ptaHttp(cfg.urls.bulkUndo, 'POST');
            this.mergeStats(d.stats); this.undo = null; this.say('Undone: ' + d.reverted.toLocaleString() + ' changed back.', 'ok'); this.load(true);
        } catch (e) { this.say('Could not undo.', 'err'); }
    },

    mergeStats(s) { if (s) this.stats = Object.assign({}, this.stats, s); },
    say(text, kind = 'ok', row = null) { this.toast = { text, kind, row }; clearTimeout(this._toast); this._toast = setTimeout(() => this.toast = null, 4000); },

    pct(a, b) { return b ? Math.min(100, Math.round(a / b * 100)) : 0; },
    kids(row) { return (row.children || []).map(c => c.name.toLowerCase().replace(/\b\w/g, m => m.toUpperCase()) + (c.class ? ' · ' + c.class : '')).join(' / '); },
    houses(row) { return [...new Set((row.children || []).map(c => c.house).filter(Boolean))].join(', '); },
    rsvpLabel(r) { return { yes: 'Said yes', no: 'Can’t come', maybe: 'Maybe' }[r] || 'No reply'; },
    historyLabel(h) { return !h ? 'No past meetings' : ('Came to ' + h.came + ' of last ' + h.of); },
});
</script>
@endonce
