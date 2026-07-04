@extends('layouts.app')
@section('page_title', 'Issue Book')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Issue Book</span>
@endsection

@section('content')
<div class="space-y-5" x-data="issueBook()">
    <div>
        <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Issue Book</h1>
        <p class="text-xs text-gray-400 mt-0.5">Issue a book to a student or staff member</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden self-start">
        <div class="h-1" style="background:linear-gradient(to right,#6366f1,#818cf8)"></div>
        <form @submit.prevent="submit()" class="p-6 space-y-5">

            {{-- Book (searchable combobox) --}}
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Book <span class="text-red-500">*</span></label>
                <div class="relative" @click.away="bookOpen = false">
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" x-ref="bookInput" x-model="bookSearch"
                               @focus="bookOpen = true" @input="bookOpen = true; if (!$event.target.value) clearBook()"
                               placeholder="Search book title or author…" class="form-input w-full text-sm" style="padding-left:2.25rem;padding-right:2rem" autocomplete="off">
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
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full flex-shrink-0" :class="b.available > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400'" x-text="b.available + ' available'"></span>
                            </button>
                        </template>
                    </div>
                    <div x-show="bookOpen && bookSearch.trim().length > 0 && filteredBooks.length === 0" x-cloak class="absolute top-full left-0 right-0 z-30 mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl p-4 text-center">
                        <p class="text-xs text-gray-400">No in-stock books match "<span class="font-medium text-gray-600 dark:text-gray-300" x-text="bookSearch"></span>"</p>
                    </div>
                </div>
                <p x-show="selectedBook" x-cloak class="text-[11px] mt-1" :class="selectedBook && selectedBook.available > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500'">
                    <span x-text="selectedBook ? selectedBook.available : 0"></span> copy(ies) available · max borrow period <span x-text="selectedBook ? selectedBook.max_borrow_days : ''"></span> days
                </p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Borrower Type</label>
                    <select x-model="borrowerType" @change="dueDate = defaultDueDate()" class="form-input w-full text-sm">
                        <option value="student">Student</option>
                        <option value="staff">Staff</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Due Date <span class="text-red-500">*</span></label>
                    <input type="date" x-model="dueDate" :min="minDate" :max="maxDate" required class="form-input w-full text-sm">
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Book Condition at Issue</label>
                    <select x-model="conditionAtIssue" class="form-input w-full text-sm">
                        <option value="new">New</option>
                        <option value="good" selected>Good</option>
                        <option value="fair">Fair</option>
                    </select>
                </div>
            </div>

            {{-- Student (AJAX searchable combobox) --}}
            <div class="space-y-1.5" x-show="borrowerType === 'student'">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Student <span class="text-red-500">*</span></label>
                <div class="relative" @click.away="studentOpen = false">
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" x-ref="studentInput" x-model="studentSearch"
                               @focus="studentOpen = true" @input.debounce.300ms="searchStudents()"
                               placeholder="Search by name or index number…" class="form-input w-full text-sm" style="padding-left:2.25rem;padding-right:2rem" autocomplete="off">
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

                {{-- Eligibility check result --}}
                <div x-show="eligibility.checking" x-cloak class="text-[11px] text-gray-400 mt-1.5">Checking eligibility…</div>
                <div x-show="!eligibility.checking && eligibility.checked && eligibility.allowed" x-cloak class="flex items-center gap-1.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 mt-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Eligible to borrow <span x-text="'(' + eligibility.active + ' currently out)'"></span>
                </div>
                <div x-show="!eligibility.checking && eligibility.checked && !eligibility.allowed" x-cloak class="rounded-lg bg-red-50 dark:bg-red-900/20 px-3 py-2 mt-1.5">
                    <template x-for="err in eligibility.errors" :key="err">
                        <p class="text-[11px] font-semibold text-red-600 dark:text-red-400" x-text="err"></p>
                    </template>
                </div>
            </div>

            {{-- Staff member --}}
            <div class="space-y-1.5" x-show="borrowerType === 'staff'">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Staff ID <span class="text-red-500">*</span></label>
                <input type="number" x-model="staffId" placeholder="Staff ID" class="form-input w-full text-sm">
            </div>

            <button type="submit" :disabled="saving || !canSubmit" class="btn-primary w-full justify-center text-sm py-3 disabled:opacity-60">
                <span x-show="!saving">Issue Book</span>
                <span x-show="saving">Issuing…</span>
            </button>
        </form>
    </div>

    {{-- Quick pick sidebar --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 self-start">
        <h3 class="text-xs font-bold text-gray-900 dark:text-white mb-1">Quick Pick</h3>
        <p class="text-[11px] text-gray-400 mb-3">In-stock books — click to select</p>
        <div class="space-y-1.5 max-h-[560px] overflow-y-auto">
            <template x-for="b in books.slice(0, 30)" :key="b.id">
                <button type="button" @click="selectBook(b)"
                        class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-left transition-colors hover:bg-emerald-50 dark:hover:bg-emerald-900/20"
                        :class="bookId === b.id ? 'bg-emerald-50 dark:bg-emerald-900/20 ring-1 ring-emerald-300 dark:ring-emerald-600' : ''">
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-gray-900 dark:text-white truncate" x-text="b.title"></p>
                        <p class="text-[10px] text-gray-400 truncate" x-text="b.author"></p>
                    </div>
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full flex-shrink-0" :class="b.available > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400'" x-text="b.available"></span>
                </button>
            </template>
            <p x-show="books.length === 0" class="text-xs text-gray-400 text-center py-6">No books currently in stock.</p>
        </div>
    </div>
    </div>
</div>

<script>
function issueBook() {
    return {
        books: @json($books),
        defaultMaxBorrowDays: {{ $defaultMaxBorrowDays }},
        saving: false,
        bookId: '', bookSearch: '', bookOpen: false, selectedBook: null,
        borrowerType: 'student',
        dueDate: '',
        conditionAtIssue: 'good',
        studentId: '', studentSearch: '', studentOpen: false, studentResults: [], studentSearching: false,
        staffId: '',
        eligibility: { checking: false, checked: false, allowed: true, errors: [], active: 0 },

        init() {
            this.dueDate = this.defaultDueDate();
        },
        get filteredBooks() {
            const q = this.bookSearch.toLowerCase().trim();
            const list = q ? this.books.filter(b => b.title.toLowerCase().includes(q) || b.author.toLowerCase().includes(q)) : this.books;
            return list.slice(0, 12);
        },
        get minDate() {
            return new Date(Date.now() + 86400000).toISOString().slice(0, 10);
        },
        get maxDate() {
            const days = this.selectedBook ? this.selectedBook.max_borrow_days : this.defaultMaxBorrowDays;
            return new Date(Date.now() + days * 86400000).toISOString().slice(0, 10);
        },
        get canSubmit() {
            if (!this.bookId || !this.dueDate) return false;
            if (this.borrowerType === 'student') return !!this.studentId && (!this.eligibility.checked || this.eligibility.allowed);
            return !!this.staffId;
        },
        defaultDueDate() {
            const days = this.selectedBook ? this.selectedBook.max_borrow_days : this.defaultMaxBorrowDays;
            return new Date(Date.now() + days * 86400000).toISOString().slice(0, 10);
        },
        selectBook(b) {
            this.bookId = b.id;
            this.bookSearch = b.title + ' — ' + b.author;
            this.selectedBook = b;
            this.bookOpen = false;
            this.dueDate = this.defaultDueDate();
        },
        clearBook() {
            this.bookId = ''; this.bookSearch = ''; this.selectedBook = null;
            this.$nextTick(() => this.$refs.bookInput.focus());
        },
        searchStudents() {
            this.studentOpen = true;
            if (!this.studentSearch.trim()) { this.studentResults = []; this.clearStudent(false); return; }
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
            this.checkEligibility();
        },
        clearStudent(focus = true) {
            this.studentId = '';
            this.eligibility = { checking: false, checked: false, allowed: true, errors: [], active: 0 };
            if (focus) this.$nextTick(() => this.$refs.studentInput.focus());
        },
        checkEligibility() {
            this.eligibility = { checking: true, checked: false, allowed: true, errors: [], active: 0 };
            fetch(`{{ route('admin.library.check-eligibility') }}?student_id=${this.studentId}`, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(data => { this.eligibility = { ...data, checking: false, checked: true }; })
                .catch(() => { this.eligibility.checking = false; });
        },
        submit() {
            this.saving = true;
            const payload = {
                book_id: this.bookId,
                borrower_type: this.borrowerType,
                borrower_id: this.borrowerType === 'student' ? this.studentId : this.staffId,
                due_date: this.dueDate,
                condition_at_issue: this.conditionAtIssue,
                _token: '{{ csrf_token() }}',
            };
            fetch('{{ route('admin.library.borrow') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    if (!ok) {
                        window._toast(data.message || Object.values(data.errors ?? {})[0]?.[0] || 'Could not issue book.', 'error');
                        return;
                    }
                    window._toast(data.message, 'success');
                    this.clearBook();
                    this.clearStudent(false);
                    this.staffId = '';
                    this.borrowerType = 'student';
                    this.conditionAtIssue = 'good';
                    this.dueDate = this.defaultDueDate();
                })
                .catch(() => { this.saving = false; window._toast('Could not issue book.', 'error'); });
        },
    };
}
</script>
@endsection
