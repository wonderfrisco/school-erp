@extends('layouts.app')
@section('page_title', 'Bulk Issue')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Bulk Issue</span>
@endsection

@section('content')
<div class="space-y-5" x-data="bulkIssuePage()" x-init="init()">

    <div class="flex items-center gap-3 sm:gap-4">
        <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
            <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        </div>
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Bulk Issue</h1>
            <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Issue the same book to an entire class at once</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">

    {{-- Step 1: book / class / due date --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 space-y-5">

        {{-- Book combobox --}}
        <div class="space-y-1.5">
            <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Book <span class="text-red-500">*</span></label>
            <div class="relative" @click.away="bookOpen = false">
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" x-ref="bookInput" x-model="bookSearch"
                           @focus="bookOpen = true" @input="bookOpen = true; if (!$event.target.value) clearBook()"
                           placeholder="Search the catalogue by title or author…" class="form-input w-full text-sm" style="padding-left:2.25rem">
                    <button type="button" x-show="bookId" @click="clearBook()" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div x-show="bookOpen && filteredBooks.length > 0" x-cloak class="absolute top-full left-0 right-0 z-30 mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl overflow-hidden max-h-56 overflow-y-auto">
                    <template x-for="b in filteredBooks" :key="b.id">
                        <button type="button" @click="selectBook(b)" class="w-full flex items-center justify-between gap-3 px-4 py-2.5 text-left transition-colors hover:bg-emerald-50 dark:hover:bg-emerald-900/20 border-b border-gray-100 dark:border-gray-700/40 last:border-0">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="b.title"></p>
                                <p class="text-[11px] text-gray-400 truncate" x-text="b.author"></p>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full flex-shrink-0 bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400" x-text="b.available + ' avail.'"></span>
                        </button>
                    </template>
                </div>
                <div x-show="bookOpen && bookSearch.trim().length > 0 && filteredBooks.length === 0" x-cloak class="absolute top-full left-0 right-0 z-30 mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl p-4 text-center">
                    <p class="text-xs text-gray-400">No available books match "<span class="font-medium text-gray-600 dark:text-gray-300" x-text="bookSearch"></span>"</p>
                </div>
            </div>
        </div>

        {{-- Academic year + Class --}}
        <div class="grid grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Academic Year <span class="text-red-500">*</span></label>
                <select x-model="academicYearId" @change="loadRoster()" class="form-input w-full text-sm">
                    @foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach
                </select>
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Class <span class="text-red-500">*</span></label>
                <select x-model="classId" @change="loadRoster()" class="form-input w-full text-sm">
                    <option value="">Select class…</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </div>
        </div>
        <p class="text-[11px] text-gray-400 -mt-3">The roster reflects who was actually enrolled in this class during the selected year.</p>

        {{-- Due date --}}
        <div class="space-y-1.5">
            <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Due Date <span class="text-red-500">*</span></label>
            <input type="date" x-model="dueDate" :min="minDate" class="form-input w-full text-sm">
            <div class="flex items-center gap-1.5 pt-0.5">
                <template x-for="days in [7, 14, 30]" :key="days">
                    <button type="button" @click="setDueInDays(days)" class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors" x-text="'+' + days + 'd'"></button>
                </template>
                <button type="button" x-show="suggestedDays" @click="setDueInDays(suggestedDays)" class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400" x-text="'Book default (' + suggestedDays + 'd)'"></button>
            </div>
        </div>
    </div>

    {{-- Step 2: roster preview --}}
    <div x-show="classId && bookId" x-cloak class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="flex items-center justify-between gap-3 p-4 sm:p-5 border-b border-gray-100 dark:border-white/[0.06]">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Class Roster</h3>
                <p class="text-[11px] text-gray-400 mt-0.5" x-show="!loadingRoster">
                    <span x-text="selectedIds.size"></span> selected ·
                    <span x-text="eligibleCount"></span> eligible ·
                    <span :class="bookAvailable !== null && selectedIds.size > bookAvailable ? 'text-red-500 font-bold' : ''" x-text="bookAvailable !== null ? bookAvailable + ' cop' + (bookAvailable === 1 ? 'y' : 'ies') + ' available' : ''"></span>
                </p>
            </div>
            <button type="button" x-show="!loadingRoster && roster.length > 0" @click="toggleSelectAllEligible()" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline flex-shrink-0">
                <span x-text="allEligibleSelected ? 'Deselect all' : 'Select all eligible'"></span>
            </button>
        </div>

        <div x-show="loadingRoster" class="p-8 text-center text-sm text-gray-400">Loading roster…</div>

        <div x-show="!loadingRoster && roster.length === 0" class="p-8 text-center text-sm text-gray-400">No active students in this class.</div>

        <div x-show="!loadingRoster && roster.length > 0" class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-white/[0.06]">
            <template x-for="s in roster" :key="s.id">
                <label class="flex items-center gap-3 px-4 sm:px-5 py-2.5" :class="s.eligible ? 'cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/30' : 'opacity-60'">
                    <input type="checkbox" :checked="selectedIds.has(s.id)" :disabled="!s.eligible" @change="toggleSelect(s.id, $event.target.checked)" class="rounded border-gray-300 flex-shrink-0">
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="s.name"></p>
                        <p class="text-[11px] text-gray-400 font-mono" x-text="s.index"></p>
                    </div>
                    <span x-show="!s.eligible" class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-red-50 dark:bg-red-900/20 text-red-500 dark:text-red-400 flex-shrink-0 text-right" x-text="s.reason"></span>
                </label>
            </template>
        </div>

        <div class="p-4 sm:p-5 border-t border-gray-100 dark:border-white/[0.06]">
            <p x-show="bookAvailable !== null && selectedIds.size > bookAvailable" class="text-xs font-semibold text-red-500 mb-3">
                Only <span x-text="bookAvailable"></span> cop<span x-text="bookAvailable === 1 ? 'y' : 'ies'"></span> available — deselect <span x-text="selectedIds.size - bookAvailable"></span> student(s) before issuing.
            </p>
            <button type="button" @click="submitIssue()" :disabled="issuing || selectedIds.size === 0 || !dueDate || (bookAvailable !== null && selectedIds.size > bookAvailable)"
                    class="w-full text-sm font-bold py-3 rounded-xl text-white shadow-sm transition-colors disabled:opacity-50" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
                <span x-show="!issuing">Issue to <span x-text="selectedIds.size"></span> Student<span x-show="selectedIds.size !== 1">s</span></span>
                <span x-show="issuing">Issuing…</span>
            </button>
        </div>
    </div>

    {{-- Results summary --}}
    <div x-show="result" x-cloak class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="h-1 bg-emerald-500"></div>
        <div class="p-5 space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4.5 h-4.5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-900 dark:text-white"><span x-text="result?.issued"></span> book(s) issued</p>
                    <p class="text-[11px] text-gray-400" x-show="result?.skipped?.length"><span x-text="result?.skipped?.length"></span> student(s) skipped</p>
                </div>
            </div>
            <div x-show="result?.skipped?.length" class="space-y-1.5 max-h-48 overflow-y-auto">
                <template x-for="sk in (result?.skipped ?? [])" :key="sk.id">
                    <div class="flex items-center justify-between gap-3 text-xs px-3 py-2 rounded-lg bg-red-50 dark:bg-red-900/10">
                        <span class="font-medium text-gray-700 dark:text-gray-300" x-text="sk.name"></span>
                        <span class="text-red-500 dark:text-red-400 text-right" x-text="sk.reason"></span>
                    </div>
                </template>
            </div>
            <button type="button" @click="reset()" class="btn-secondary text-sm w-full justify-center">Issue Another Book</button>
        </div>
    </div>

    </div>

    {{-- Sidebar --}}
    <div class="space-y-5">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 space-y-4">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Borrowing Policy</h3>
            <div class="space-y-3">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500 dark:text-gray-400">Max books per student</span>
                    <span class="font-bold text-gray-900 dark:text-white">{{ $maxBooksPerStudent }}</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500 dark:text-gray-400">Block on unpaid fines</span>
                    <span class="font-bold {{ $blockOnFine ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400' }}">{{ $blockOnFine ? 'Yes' : 'No' }}</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500 dark:text-gray-400">Default loan period</span>
                    <span class="font-bold text-gray-900 dark:text-white">{{ $defaultMaxBorrowDays }} days</span>
                </div>
            </div>
            <p class="text-[11px] text-gray-400 leading-relaxed">Students who already hold the maximum number of books, or who owe unpaid fines, are automatically flagged as ineligible in the roster below.</p>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 space-y-3">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">How It Works</h3>
            <ol class="space-y-2.5 text-xs text-gray-500 dark:text-gray-400">
                <li class="flex gap-2"><span class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-bold flex items-center justify-center text-[10px]">1</span>Pick a book and the class to issue it to.</li>
                <li class="flex gap-2"><span class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-bold flex items-center justify-center text-[10px]">2</span>Review the roster — ineligible students are flagged with a reason and can't be selected.</li>
                <li class="flex gap-2"><span class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-bold flex items-center justify-center text-[10px]">3</span>Deselect anyone you don't want to include, then issue.</li>
            </ol>
        </div>
    </div>
    </div>
</div>

<script>
function bulkIssuePage() {
    return {
        books: @json($books),
        bookId: '', bookSearch: '', bookOpen: false, suggestedDays: null,
        academicYearId: @json($activeYearId ?? optional($years->first())->id ?? ''),
        classId: '',
        dueDate: '',
        minDate: new Date(Date.now() + 86400000).toISOString().slice(0, 10),
        roster: [], loadingRoster: false, bookAvailable: null,
        selectedIds: new Set(),
        issuing: false,
        result: null,

        init() {
            window.bulkIssuePage = this;
        },
        get filteredBooks() {
            const q = this.bookSearch.toLowerCase().trim();
            const list = q ? this.books.filter(b => b.title.toLowerCase().includes(q) || b.author.toLowerCase().includes(q)) : this.books;
            return list.slice(0, 12);
        },
        get eligibleCount() {
            return this.roster.filter(s => s.eligible).length;
        },
        get allEligibleSelected() {
            const eligibleIds = this.roster.filter(s => s.eligible).map(s => s.id);
            return eligibleIds.length > 0 && eligibleIds.every(id => this.selectedIds.has(id));
        },
        selectBook(b) {
            this.bookId = b.id;
            this.bookSearch = b.title + ' — ' + b.author;
            this.bookAvailable = b.available;
            this.suggestedDays = b.max_borrow_days;
            this.bookOpen = false;
            if (!this.dueDate) this.setDueInDays(b.max_borrow_days);
            this.loadRoster();
        },
        clearBook() {
            this.bookId = ''; this.bookSearch = ''; this.bookAvailable = null; this.suggestedDays = null;
            this.$nextTick(() => this.$refs.bookInput.focus());
        },
        setDueInDays(days) {
            const d = new Date();
            d.setDate(d.getDate() + days);
            this.dueDate = d.toISOString().slice(0, 10);
        },
        loadRoster() {
            if (!this.bookId || !this.classId) return;
            this.loadingRoster = true;
            this.roster = [];
            this.selectedIds = new Set();
            fetch('{{ route('admin.library.bulk-issue.preview') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ book_id: this.bookId, class_id: this.classId, academic_year_id: this.academicYearId, _token: '{{ csrf_token() }}' }),
            })
                .then(r => r.json())
                .then(data => {
                    this.roster = data.students;
                    this.bookAvailable = data.book.available;
                    this.selectedIds = new Set(data.students.filter(s => s.eligible).map(s => s.id));
                    this.loadingRoster = false;
                })
                .catch(() => { this.loadingRoster = false; window._toast('Could not load class roster.', 'error'); });
        },
        toggleSelect(id, checked) {
            if (checked) this.selectedIds.add(id); else this.selectedIds.delete(id);
        },
        toggleSelectAllEligible() {
            if (this.allEligibleSelected) {
                this.selectedIds = new Set();
            } else {
                this.selectedIds = new Set(this.roster.filter(s => s.eligible).map(s => s.id));
            }
        },
        submitIssue() {
            if (this.selectedIds.size === 0 || !this.dueDate) return;
            this.issuing = true;
            fetch('{{ route('admin.library.bulk-issue.store') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({
                    book_id: this.bookId,
                    class_id: this.classId,
                    due_date: this.dueDate,
                    student_ids: Array.from(this.selectedIds),
                    _token: '{{ csrf_token() }}',
                }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.issuing = false;
                    if (ok) {
                        this.result = data;
                        window._toast(data.message, 'success');
                    } else {
                        window._toast(data.message || Object.values(data.errors ?? {})[0]?.[0] || 'Could not issue books.', 'error');
                    }
                })
                .catch(() => { this.issuing = false; window._toast('Could not issue books.', 'error'); });
        },
        reset() {
            this.result = null;
            this.bookId = ''; this.bookSearch = ''; this.bookAvailable = null; this.suggestedDays = null;
            this.classId = ''; this.dueDate = '';
            this.roster = []; this.selectedIds = new Set();
        },
    };
}
</script>
@endsection
