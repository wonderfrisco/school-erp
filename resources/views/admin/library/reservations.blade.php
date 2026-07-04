@extends('layouts.app')
@section('page_title', 'Book Reservations')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Reservations</span>
@endsection

@section('content')
<div class="space-y-5" x-data="reservationsPage()" x-init="init()">

    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 01-2-2V5a1 1 0 011-1h16a1 1 0 011 1v1a2 2 0 01-2 2M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Reservations / Hold Queue</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">{{ $reservations->total() }} active reservation(s)</p>
            </div>
        </div>
        <button type="button" @click="openAdd()" class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            New Reservation
        </button>
    </div>

    {{-- Search --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
        <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" x-model="search" @input.debounce.350ms="applyFilters()"
                   placeholder="Search by book title or student name…" class="form-input w-full text-sm" style="padding-left:2.25rem">
        </div>
    </div>

    <div id="reservationsListWrap">
        @include('admin.library._reservations-list', ['reservations' => $reservations])
    </div>

    {{-- New Reservation drawer --}}
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50" x-show="addOpen" x-cloak x-transition.opacity @click="addOpen=false"></div>
    <div class="fixed inset-y-0 right-0 w-[90%] sm:w-[26rem] max-w-md bg-white dark:bg-gray-800 shadow-2xl flex flex-col z-50 rounded-l-2xl overflow-hidden"
         x-show="addOpen" x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="translate-x-full">
        <div class="h-1 flex-shrink-0" style="background:linear-gradient(to right, var(--primary), color-mix(in srgb, var(--primary) 60%, white))"></div>
        <div class="flex items-start gap-3 p-5 border-b border-gray-100 dark:border-white/[0.06] flex-shrink-0">
            <div class="flex-1 min-w-0">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">New Reservation</h3>
                <p class="text-[11px] text-gray-400 mt-0.5">Only for books with zero copies available right now.</p>
            </div>
            <button @click="addOpen=false" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors flex-shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-5 space-y-5">

            {{-- Book combobox --}}
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Book <span class="text-red-500">*</span></label>
                <div class="relative" @click.away="bookOpen = false">
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" x-ref="bookInput" x-model="bookSearch"
                               @focus="bookOpen = true" @input="bookOpen = true; if (!$event.target.value) clearBook()"
                               placeholder="Search fully-borrowed books…" class="form-input w-full text-sm" style="padding-left:2.25rem">
                        <button type="button" x-show="bookId" @click="clearBook()" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div x-show="bookOpen && filteredBooks.length > 0" x-cloak class="absolute top-full left-0 right-0 z-30 mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl overflow-hidden max-h-56 overflow-y-auto">
                        <template x-for="b in filteredBooks" :key="b.id">
                            <button type="button" @click="selectBook(b)" class="w-full flex items-center gap-3 px-4 py-2.5 text-left transition-colors hover:bg-emerald-50 dark:hover:bg-emerald-900/20 border-b border-gray-100 dark:border-gray-700/40 last:border-0">
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="b.title"></p>
                                    <p class="text-[11px] text-gray-400 truncate" x-text="b.author"></p>
                                </div>
                            </button>
                        </template>
                    </div>
                    <div x-show="bookOpen && bookSearch.trim().length > 0 && filteredBooks.length === 0" x-cloak class="absolute top-full left-0 right-0 z-30 mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl p-4 text-center">
                        <p class="text-xs text-gray-400">No fully-borrowed books match "<span class="font-medium text-gray-600 dark:text-gray-300" x-text="bookSearch"></span>"</p>
                    </div>
                </div>
            </div>

            {{-- Student combobox (AJAX) --}}
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Student <span class="text-red-500">*</span></label>
                <div class="relative" @click.away="studentOpen = false">
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" x-ref="studentInput" x-model="studentSearch"
                               @focus="studentOpen = true" @input.debounce.300ms="searchStudents()"
                               placeholder="Search by name or index number…" class="form-input w-full text-sm" style="padding-left:2.25rem">
                        <button type="button" x-show="studentId" @click="clearStudent()" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div x-show="studentOpen && studentResults.length > 0" x-cloak class="absolute top-full left-0 right-0 z-30 mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl overflow-hidden max-h-56 overflow-y-auto">
                        <template x-for="s in studentResults" :key="s.id">
                            <button type="button" @click="selectStudent(s)" class="w-full flex items-center gap-3 px-4 py-2.5 text-left transition-colors hover:bg-emerald-50 dark:hover:bg-emerald-900/20 border-b border-gray-100 dark:border-gray-700/40 last:border-0">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 text-[11px] font-bold text-white" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))" x-text="s.name.charAt(0).toUpperCase()"></div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="s.name"></p>
                                    <p class="text-[11px] text-gray-400 font-mono" x-text="s.index + (s.class ? ' · ' + s.class : '')"></p>
                                </div>
                            </button>
                        </template>
                    </div>
                    <div x-show="studentOpen && studentSearching" x-cloak class="absolute top-full left-0 right-0 z-30 mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl p-4 text-center">
                        <p class="text-xs text-gray-400">Searching…</p>
                    </div>
                    <div x-show="studentOpen && !studentSearching && studentSearch.trim().length > 0 && studentResults.length === 0" x-cloak class="absolute top-full left-0 right-0 z-30 mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl p-4 text-center">
                        <p class="text-xs text-gray-400">No students match "<span class="font-medium text-gray-600 dark:text-gray-300" x-text="studentSearch"></span>"</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="flex gap-3 justify-end p-4 border-t border-gray-100 dark:border-white/[0.06] flex-shrink-0">
            <button type="button" @click="addOpen=false" class="btn-secondary text-sm">Cancel</button>
            <button type="button" @click="submitAdd()" :disabled="saving || !bookId || !studentId" class="btn-primary text-sm disabled:opacity-60">
                <span x-show="!saving">Add to Queue</span>
                <span x-show="saving">Adding…</span>
            </button>
        </div>
    </div>
</div>

<script>
function reservationsPage() {
    return {
        search: @json(request('search', '')),
        addOpen: false,
        saving: false,
        books: @json($reservableBooks),
        bookId: '', bookSearch: '', bookOpen: false,
        studentId: '', studentSearch: '', studentOpen: false, studentResults: [], studentSearching: false,

        init() {
            window.reservationsPage = this;
            document.getElementById('reservationsListWrap').addEventListener('click', (e) => {
                if (!(e.target instanceof Element)) return;
                const a = e.target.closest('a[href]');
                if (!a || !a.href.includes('{{ route('admin.library.reservations') }}')) return;
                e.preventDefault();
                this.fetchUrl(a.href);
            });
            @if($preselectBookId)
            const pre = this.books.find(b => b.id === {{ $preselectBookId }});
            if (pre) { this.selectBook(pre); this.addOpen = true; }
            @endif
        },
        get filteredBooks() {
            const q = this.bookSearch.toLowerCase().trim();
            const list = q ? this.books.filter(b => b.title.toLowerCase().includes(q) || b.author.toLowerCase().includes(q)) : this.books;
            return list.slice(0, 12);
        },
        openAdd() {
            this.bookId = ''; this.bookSearch = '';
            this.studentId = ''; this.studentSearch = ''; this.studentResults = [];
            this.addOpen = true;
        },
        selectBook(b) {
            this.bookId = b.id;
            this.bookSearch = b.title + ' — ' + b.author;
            this.bookOpen = false;
        },
        clearBook() {
            this.bookId = ''; this.bookSearch = '';
            this.$nextTick(() => this.$refs.bookInput.focus());
        },
        searchStudents() {
            this.studentOpen = true;
            if (!this.studentSearch.trim()) { this.studentResults = []; this.studentId = ''; return; }
            this.studentSearching = true;
            fetch(`{{ route('admin.library.search-students') }}?q=${encodeURIComponent(this.studentSearch)}`, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(data => { this.studentResults = data; this.studentSearching = false; })
                .catch(() => { this.studentSearching = false; });
        },
        selectStudent(s) {
            this.studentId = s.id;
            this.studentSearch = s.name + ' (' + s.index + ')';
            this.studentOpen = false;
            this.studentResults = [];
        },
        clearStudent() {
            this.studentId = ''; this.studentSearch = '';
            this.$nextTick(() => this.$refs.studentInput.focus());
        },
        applyFilters() {
            const u = new URL('{{ route('admin.library.reservations') }}', window.location.origin);
            if (this.search) u.searchParams.set('search', this.search);
            this.fetchUrl(u.toString());
        },
        fetchUrl(url, push = true) {
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => {
                    document.getElementById('reservationsListWrap').innerHTML = data.html;
                    if (push) history.pushState(null, '', url);
                })
                .catch(() => window._toast('Could not load reservations.', 'error'));
        },
        refresh() {
            this.applyFilters();
        },
        submitAdd() {
            if (!this.bookId || !this.studentId) return;
            this.saving = true;
            fetch('{{ route('admin.library.reservations.store') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' },
                body: JSON.stringify({ book_id: this.bookId, student_id: this.studentId, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    window._toast(data.message || Object.values(data.errors ?? {})[0]?.[0] || 'Could not add reservation.', ok ? 'success' : 'error');
                    if (ok) {
                        this.addOpen = false;
                        this.refresh();
                    }
                })
                .catch(() => { this.saving = false; window._toast('Could not add reservation.', 'error'); });
        },
        fulfillOne(id) {
            fetch(`{{ url('admin/library/reservations') }}/${id}/fulfill`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `_token={{ csrf_token() }}`,
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    window._toast(data.message, ok ? 'success' : 'error');
                    if (ok) this.refresh();
                })
                .catch(() => window._toast('Could not issue book.', 'error'));
        },
        cancelOne(id) {
            window._showModal({
                title: 'Cancel Reservation',
                text: 'Cancel this reservation? This cannot be undone.',
                confirmText: 'Yes, Cancel',
                danger: true,
            }).then(ok => {
                if (!ok) return;
                fetch(`{{ url('admin/library/reservations') }}/${id}/cancel`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `_token={{ csrf_token() }}`,
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => {
                        window._toast(data.message, ok ? 'success' : 'error');
                        if (ok) this.refresh();
                    })
                    .catch(() => window._toast('Could not cancel reservation.', 'error'));
            });
        },
    };
}
</script>
@endsection
