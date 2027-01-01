@extends('layouts.app')
@section('page_title','Book Catalog')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Catalog</span>
@endsection
@section('content')
<div class="space-y-6" x-data="bookCatalog()" x-init="init()">

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
                 style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Book Catalog</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Manage your library's books, copies, and stock.</p>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('admin.library.index') }}" class="btn-secondary text-sm">← Back</a>
            @can('manage_books')
            <button @click="categoriesOpen = true" class="inline-flex items-center gap-1.5 text-sm font-semibold px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5.586a1 1 0 01.707.293l7.414 7.414a1 1 0 010 1.414l-7.586 7.586a1 1 0 01-1.414 0L4.293 12.293A1 1 0 014 11.586V6a3 3 0 013-3z"/></svg>
                <span class="hidden sm:inline">Categories</span>
            </button>
            <button @click="openImport()" class="inline-flex items-center gap-1.5 text-sm font-semibold px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M12 12v9m0-9l-3 3m3-3l3 3"/></svg>
                <span class="hidden sm:inline">Import</span>
            </button>
            <a href="{{ route('admin.library.books.labels') }}" target="_blank" title="Print barcode labels for copies that don't have one yet" class="inline-flex items-center gap-1.5 text-sm font-semibold px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h1v12H4zM8 6h1v12H8zm4 0h2v12h-2zm5 0h1v12h-1zm3 0h1v12h-1z"/></svg>
                <span class="hidden sm:inline">Labels</span>
            </a>
            <button @click="openAdd()" class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Add Book
            </button>
            @endcan
        </div>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <template x-for="card in statCards" :key="card.label">
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-3 sm:p-4">
                <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-widest text-gray-400" x-text="card.label"></p>
                <p class="text-xl sm:text-2xl font-extrabold mt-1" :style="{ color: card.color }" x-text="card.value"></p>
            </div>
        </template>
    </div>

    {{-- Filters (live — no page reload) --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-4">
        <div class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 basis-full sm:basis-auto sm:min-w-[220px] space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Search</label>
                <div class="relative">
                    <input type="text" x-model="filters.search" @input.debounce.350ms="filters.page = 1; applyFilters()"
                           placeholder="Title, author, ISBN, barcode…" class="form-input w-full text-sm pr-8">
                    <svg x-show="loading" class="w-4 h-4 absolute right-2.5 top-1/2 -translate-y-1/2 animate-spin text-indigo-500" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                </div>
            </div>
            <div class="flex-1 basis-[calc(50%-0.375rem)] sm:basis-auto sm:min-w-[160px] space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Category</label>
                <select x-model="filters.category" @change="filters.page = 1; applyFilters()" class="form-input w-full text-sm">
                    <option value="">All Categories</option>
                    <template x-for="cat in categories" :key="cat">
                        <option :value="cat" x-text="cat"></option>
                    </template>
                </select>
            </div>
            <div class="flex-1 basis-[calc(50%-0.375rem)] sm:basis-auto sm:min-w-[110px] space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Per Page</label>
                <select x-model.number="filters.per_page" @change="filters.page = 1; applyFilters()" class="form-input w-full text-sm">
                    @foreach([10,20,50,100] as $n)
                    <option value="{{ $n }}">{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" x-show="filters.search || filters.category" x-cloak @click="clearFilters()" class="btn-secondary text-sm">Clear</button>
        </div>
    </div>

    {{-- Bulk action bar --}}
    @can('manage_books')
    <div x-show="selectedIds.size > 0" x-cloak class="flex flex-wrap items-center gap-3 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-100 dark:border-indigo-800/40 rounded-2xl px-4 py-3">
        <span class="text-sm font-bold text-indigo-700 dark:text-indigo-300" x-text="selectedIds.size + ' selected'"></span>
        <div class="flex items-center gap-2">
            <select x-model="bulkCategoryValue" class="form-input text-sm py-1.5 w-44">
                <option value="">Set category…</option>
                <template x-for="cat in categories" :key="cat">
                    <option :value="cat" x-text="cat"></option>
                </template>
            </select>
            <button type="button" @click="bulkSetCategory()" :disabled="!bulkCategoryValue" class="btn-secondary text-sm disabled:opacity-50">Apply</button>
        </div>
        @can('manage_books')
        <button type="button" @click="printLabelsSelected()" class="btn-secondary text-sm">Print labels</button>
        @endcan
        <button type="button" @click="bulkDelete()" class="inline-flex items-center gap-1.5 text-sm font-bold px-3.5 py-2 rounded-xl bg-red-500 hover:bg-red-600 text-white shadow-sm transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            Delete Selected
        </button>
        <button type="button" @click="clearSelection()" class="text-sm font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 ml-auto">Clear selection</button>
    </div>
    @endcan

    {{-- Table (replaced in-place on filter/sort/page changes) --}}
    <div id="booksTableWrap">
        @include('admin.library._books-table', ['books' => $books, 'sort' => $sort, 'direction' => $direction, 'categories' => $categories])
    </div>

    {{-- Add Book drawer --}}
    @can('manage_books')
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50" x-show="addOpen" x-cloak x-transition.opacity @click="addOpen=false"></div>
    <div class="fixed inset-y-0 right-0 w-[90%] sm:w-[28rem] max-w-md bg-white dark:bg-gray-800 shadow-2xl flex flex-col z-50 rounded-l-2xl overflow-hidden"
             x-show="addOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="translate-x-full">
            <div class="h-1 flex-shrink-0" style="background:linear-gradient(to right,#6366f1,#818cf8)"></div>
            <div class="flex items-start gap-3 p-5 border-b border-gray-100 dark:border-white/[0.06] flex-shrink-0">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0" style="background:rgba(99,102,241,0.1)">
                    <svg class="w-4 h-4" style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Add Book</h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">Scan the ISBN to fill in the details. Every copy gets its own accession number and barcode.</p>
                </div>
                <button @click="addOpen=false" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors flex-shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitAdd()" class="flex-1 overflow-y-auto p-5 space-y-5">
                <div x-show="isbnMatch" x-cloak class="rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700/40 px-3 py-2.5 text-xs text-amber-800 dark:text-amber-300">
                    <p class="font-semibold">This ISBN is already in the catalogue: <span x-text="isbnMatch?.title"></span> (<span x-text="isbnMatch?.quantity"></span> copies).</p>
                    <div class="flex items-center gap-2 mt-2">
                        <span>Add</span>
                        <input type="number" min="1" max="200" x-model.number="isbnAddCount" class="form-input text-xs py-1 w-16">
                        <span>more copies to it instead?</span>
                        <button type="button" @click="addCopiesToMatch()" class="text-[11px] font-bold px-3 py-1 rounded-lg bg-amber-600 text-white">Add copies</button>
                    </div>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-2">Basic Info</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1 sm:col-span-2">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Title <span class="text-red-500">*</span></label>
                            <input type="text" x-model="addBook.title" required class="form-input w-full text-sm">
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Author <span class="text-red-500">*</span></label>
                            <input type="text" x-model="addBook.author" required class="form-input w-full text-sm">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1.5">
                                ISBN
                                <span x-show="isbnFetching" class="text-indigo-500 text-[9px] font-bold">Fetching…</span>
                            </label>
                            <div class="flex gap-1.5">
                                <input type="text" x-ref="addIsbn" x-model="addBook.isbn" maxlength="20" @blur="fetchIsbn('add')" @keydown.enter.prevent="fetchIsbn('add')" class="form-input w-full text-sm" placeholder="Scan or type — fills the rest">
                                <button type="button" @click="openIsbnScan()" title="Scan the barcode on the back cover" class="btn-secondary text-xs px-2.5 whitespace-nowrap">Scan</button>
                            </div>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Category</label>
                            <select x-model="addBook.category" class="form-input w-full text-sm">
                                <option value="">Select category…</option>
                                <template x-for="cat in categories" :key="cat">
                                    <option :value="cat" x-text="cat"></option>
                                </template>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Copies <span class="text-red-500">*</span></label>
                            <input type="number" x-model.number="addBook.quantity" min="1" max="500" required class="form-input w-full text-sm">
                            <p class="text-[10px] text-gray-400">Each copy gets its own barcode label.</p>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Shelf Location</label>
                            <input type="text" x-model="addBook.shelf_location" class="form-input w-full text-sm">
                        </div>
                    </div>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-2">Publication</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Publisher</label>
                            <input type="text" x-model="addBook.publisher" class="form-input w-full text-sm">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Year Published</label>
                            <input type="number" x-model.number="addBook.year_published" min="1800" max="{{ date('Y') }}" class="form-input w-full text-sm">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Max Borrow Days</label>
                            <input type="number" x-model.number="addBook.max_borrow_days" min="1" max="90" class="form-input w-full text-sm">
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Description</label>
                            <textarea x-model="addBook.description" rows="2" class="form-input w-full text-sm"></textarea>
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Cover Image</label>
                            <input type="file" x-ref="addCoverImage" accept="image/*" class="form-input w-full text-sm">
                        </div>
                    </div>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-2">Acquisition</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Date</label>
                            <input type="date" x-model="addBook.acquisition_date" class="form-input w-full text-sm">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Cost</label>
                            <input type="number" x-model.number="addBook.acquisition_cost" min="0" step="0.01" class="form-input w-full text-sm">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Replacement Cost</label>
                            <input type="number" x-model.number="addBook.replacement_cost" min="0" step="0.01" class="form-input w-full text-sm" placeholder="Used for lost/damaged fines">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Vendor</label>
                            <input type="text" x-model="addBook.vendor" class="form-input w-full text-sm">
                        </div>
                    </div>
                </div>
            </form>
            <div class="flex gap-3 justify-end p-4 border-t border-gray-100 dark:border-white/[0.06] flex-shrink-0">
                <button type="button" @click="addOpen=false" class="btn-secondary text-sm">Cancel</button>
                <button type="button" @click="submitAdd(true)" :disabled="saving" class="btn-secondary text-sm disabled:opacity-60" title="Save, then scan the next book">Save &amp; scan next</button>
                <button type="button" @click="submitAdd()" :disabled="saving" class="btn-primary text-sm disabled:opacity-60">
                    <span x-show="!saving">Add Book</span>
                    <span x-show="saving">Saving…</span>
                </button>
            </div>
    </div>
    @endcan

    {{-- Edit Book drawer --}}
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50" x-show="editOpen" x-cloak x-transition.opacity @click="editOpen=false"></div>
    <div class="fixed inset-y-0 right-0 w-[90%] sm:w-[28rem] max-w-md bg-white dark:bg-gray-800 shadow-2xl flex flex-col z-50 rounded-l-2xl overflow-hidden"
             x-show="editOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="translate-x-full">
            <div class="h-1 flex-shrink-0" style="background:linear-gradient(to right,#6366f1,#818cf8)"></div>
            <div class="flex items-start gap-3 p-5 border-b border-gray-100 dark:border-white/[0.06] flex-shrink-0">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white flex-1">Edit Book</h3>
                <button @click="editOpen=false" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors flex-shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitEdit()" class="flex-1 overflow-y-auto p-5 space-y-3">
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Title <span class="text-red-500">*</span></label>
                    <input type="text" x-model="editBook.title" required class="form-input w-full text-sm">
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Author <span class="text-red-500">*</span></label>
                    <input type="text" x-model="editBook.author" required class="form-input w-full text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1.5">
                            ISBN
                            <span x-show="isbnFetching" class="text-indigo-500 text-[9px] font-bold">Fetching…</span>
                        </label>
                        <input type="text" x-model="editBook.isbn" @blur="fetchIsbn('edit')" class="form-input w-full text-sm" placeholder="Auto-fills blanks">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Category</label>
                        <select x-model="editBook.category" class="form-input w-full text-sm">
                            <option value="">Select category…</option>
                            <template x-for="cat in categories" :key="cat">
                                <option :value="cat" x-text="cat"></option>
                            </template>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Quantity <span class="text-red-500">*</span></label>
                        <input type="number" x-model.number="editBook.quantity" min="1" required class="form-input w-full text-sm">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Shelf Location</label>
                        <input type="text" x-model="editBook.shelf_location" class="form-input w-full text-sm">
                    </div>
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Cover Image</label>
                    <input type="file" x-ref="editCoverImage" accept="image/*" class="form-input w-full text-sm">
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-2">Publication</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Publisher</label>
                            <input type="text" x-model="editBook.publisher" class="form-input w-full text-sm">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Year Published</label>
                            <input type="number" x-model.number="editBook.year_published" min="1800" max="{{ date('Y') }}" class="form-input w-full text-sm">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Max Borrow Days</label>
                            <input type="number" x-model.number="editBook.max_borrow_days" min="1" max="90" class="form-input w-full text-sm">
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Description</label>
                            <textarea x-model="editBook.description" rows="2" class="form-input w-full text-sm"></textarea>
                        </div>
                    </div>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-2">Acquisition</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Date</label>
                            <input type="date" x-model="editBook.acquisition_date" class="form-input w-full text-sm">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Cost</label>
                            <input type="number" x-model.number="editBook.acquisition_cost" min="0" step="0.01" class="form-input w-full text-sm">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Replacement Cost</label>
                            <input type="number" x-model.number="editBook.replacement_cost" min="0" step="0.01" class="form-input w-full text-sm" placeholder="For lost/damaged fines">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Vendor</label>
                            <input type="text" x-model="editBook.vendor" class="form-input w-full text-sm">
                        </div>
                    </div>
                </div>
            </form>
            <div class="flex gap-3 justify-end p-4 border-t border-gray-100 dark:border-white/[0.06] flex-shrink-0">
                <button type="button" @click="editOpen=false" class="btn-secondary text-sm">Cancel</button>
                <button type="button" @click="submitEdit()" :disabled="saving" class="btn-primary text-sm disabled:opacity-60">
                    <span x-show="!saving">Save Changes</span>
                    <span x-show="saving">Saving…</span>
                </button>
            </div>
    </div>

    {{-- Categories drawer --}}
    @can('manage_books')
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50" x-show="categoriesOpen" x-cloak x-transition.opacity @click="categoriesOpen=false"></div>
    <div class="fixed inset-y-0 right-0 w-[90%] sm:w-[26rem] max-w-md bg-white dark:bg-gray-800 shadow-2xl flex flex-col z-50 rounded-l-2xl overflow-hidden"
         x-show="categoriesOpen"
         x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="translate-x-full">
        <div class="h-1 flex-shrink-0" style="background:linear-gradient(to right,#6366f1,#818cf8)"></div>
        <div class="flex items-start gap-3 p-5 border-b border-gray-100 dark:border-white/[0.06] flex-shrink-0">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0" style="background:rgba(99,102,241,0.1)">
                <svg class="w-4 h-4" style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5.586a1 1 0 01.707.293l7.414 7.414a1 1 0 010 1.414l-7.586 7.586a1 1 0 01-1.414 0L4.293 12.293A1 1 0 014 11.586V6a3 3 0 013-3z"/></svg>
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Manage Categories</h3>
                <p class="text-[11px] text-gray-400 mt-0.5">Used across Add/Edit Book and filters.</p>
            </div>
            <button @click="categoriesOpen=false" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors flex-shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="p-5 border-b border-gray-100 dark:border-white/[0.06] flex-shrink-0">
            <form @submit.prevent="addCategory()" class="flex gap-2">
                <input type="text" x-model="newCategoryName" placeholder="New category name…" class="form-input w-full text-sm">
                <button type="submit" :disabled="savingCategory || !newCategoryName.trim()" class="btn-primary text-sm disabled:opacity-60 whitespace-nowrap">Add</button>
            </form>
        </div>
        <div class="flex-1 overflow-y-auto p-3">
            <template x-if="categoryList.length === 0">
                <p class="text-xs text-gray-400 text-center py-8">No categories yet. Add one above.</p>
            </template>
            <template x-for="cat in categoryList" :key="cat.id">
                <div class="flex items-center gap-2 px-2.5 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-white/5 group">
                    <template x-if="editingCategoryId === cat.id">
                        <input type="text" x-model="editingCategoryName" @keydown.enter="renameCategory(cat)" @keydown.escape="editingCategoryId = null"
                               class="form-input flex-1 text-sm" x-init="$nextTick(() => $el.focus())">
                    </template>
                    <template x-if="editingCategoryId !== cat.id">
                        <span class="flex-1 text-sm text-gray-700 dark:text-gray-200" x-text="cat.name"></span>
                    </template>
                    <div class="flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity flex-shrink-0">
                        <template x-if="editingCategoryId === cat.id">
                            <button type="button" @click="renameCategory(cat)" title="Save" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-900/20">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </button>
                        </template>
                        <template x-if="editingCategoryId !== cat.id">
                            <button type="button" @click="editingCategoryId = cat.id; editingCategoryName = cat.name" title="Rename" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                            </button>
                        </template>
                        <button type="button" @click="deleteCategory(cat)" title="Delete" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
    @endcan

    {{-- ISBN camera scan --}}
    <div class="fixed inset-0 bg-black/70 z-[60] flex items-center justify-center p-4" x-show="isbnScanOpen" x-cloak @keydown.escape.window="closeIsbnScan()">
        <div class="bg-white dark:bg-gray-800 rounded-2xl w-full max-w-md overflow-hidden">
            <div class="px-4 py-3 flex items-center justify-between border-b border-gray-100 dark:border-white/[0.06]">
                <p class="text-sm font-bold text-gray-900 dark:text-white">Point the camera at the ISBN barcode</p>
                <button type="button" @click="closeIsbnScan()" class="text-gray-400 hover:text-gray-700">✕</button>
            </div>
            <div class="relative bg-black aspect-video"><video x-ref="isbnVideo" class="w-full h-full object-cover" muted playsinline></video><div class="absolute inset-x-8 top-1/2 h-0.5 bg-red-500/70"></div></div>
            <p class="px-4 py-3 text-xs" :class="isbnScanErr ? 'text-red-600' : 'text-gray-500'" x-text="isbnScanErr || 'The barcode on the back cover starting 978 or 979. Hold it flat and steady.'"></p>
        </div>
    </div>

    {{-- Copies drawer --}}
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50" x-show="copies.open" x-cloak x-transition.opacity @click="copies.open=false"></div>
    <div class="fixed inset-y-0 right-0 w-[92%] sm:w-[32rem] bg-white dark:bg-gray-800 shadow-2xl flex flex-col z-50 rounded-l-2xl overflow-hidden" x-show="copies.open" x-cloak
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
        <div class="p-5 border-b border-gray-100 dark:border-white/[0.06] flex items-start gap-3">
            <div class="flex-1 min-w-0">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white truncate" x-text="copies.book?.title || 'Copies'"></h3>
                <p class="text-[11px] text-gray-400"><span x-text="copies.book?.quantity ?? 0"></span> usable copies · each has its own label</p>
            </div>
            <button @click="copies.open=false" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100">✕</button>
        </div>
        @can('manage_books')
        <div class="px-5 py-3 border-b border-gray-100 dark:border-white/[0.06] flex flex-wrap items-center gap-2 text-sm">
            <span class="text-gray-500">Add</span>
            <input type="number" min="1" max="200" x-model.number="copies.add" class="form-input text-sm py-1 w-20">
            <span class="text-gray-500">copies</span>
            <button type="button" @click="addCopies()" :disabled="copies.busy" class="btn-primary text-xs disabled:opacity-50">Add</button>
            <div class="flex-1"></div>
            <a :href="copiesLabelUrl(false)" target="_blank" class="btn-secondary text-xs">Print new labels</a>
            <a :href="copiesLabelUrl(true)" target="_blank" class="btn-secondary text-xs">Print all</a>
        </div>
        @endcan
        <div class="flex-1 overflow-y-auto">
            <p x-show="copies.loading" class="p-5 text-sm text-gray-400">Loading…</p>
            <table class="school-table" x-show="!copies.loading">
                <thead><tr><th>Copy</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    <template x-for="c in copies.rows" :key="c.id">
                        <tr>
                            <td>
                                <p class="text-sm font-mono font-semibold text-gray-900 dark:text-white" x-text="c.accession"></p>
                                <p class="text-[10px] text-gray-400 font-mono" x-text="c.barcode + (c.labelled ? '' : ' · label not printed')"></p>
                            </td>
                            <td class="text-xs">
                                <span class="font-semibold" :class="{ 'text-emerald-600': c.status === 'available', 'text-indigo-600': c.status === 'on_loan', 'text-red-600': c.status === 'lost' || c.status === 'damaged', 'text-gray-400': c.status === 'withdrawn' }" x-text="c.status_label"></span>
                                <p x-show="c.borrower" class="text-[10px] text-gray-400" x-text="c.borrower + ' · due ' + c.due"></p>
                                <p x-show="c.notes && !c.borrower" class="text-[10px] text-gray-400" x-text="c.notes"></p>
                            </td>
                            <td class="text-right">
                                @can('manage_books')
                                <select x-show="c.status !== 'on_loan'" @change="setCopyStatus(c, $event.target.value); $event.target.value = ''" class="form-input text-[11px] py-1">
                                    <option value="">Change…</option>
                                    <template x-for="(label, key) in copies.statuses" :key="key"><option :value="key" x-show="key !== c.status" x-text="label"></option></template>
                                </select>
                                @endcan
                            </td>
                        </tr>
                    </template>
                    <tr x-show="!copies.rows.length && !copies.loading"><td colspan="3" class="text-center text-sm text-gray-400 py-8">No copies.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Import modal --}}
    <div x-show="importOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="importOpen=false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full z-10 overflow-hidden max-h-[90vh] overflow-y-auto transition-all"
             :class="importStep === 'preview' ? 'max-w-3xl' : 'max-w-md'">
            <div class="h-1" style="background:linear-gradient(to right,#6366f1,#818cf8)"></div>
            <div class="p-5 sm:p-6">
                <div class="flex items-start gap-3 mb-5">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white flex-1">
                        <span x-show="importStep === 'select'">Import Books</span>
                        <span x-show="importStep === 'preview'">Review Import</span>
                    </h3>
                    <button @click="importOpen=false" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Step 1: pick a file --}}
                <div x-show="importStep === 'select'">
                    <div class="flex items-start justify-between gap-4 mb-4 flex-wrap">
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Only <span class="font-mono">title</span> and <span class="font-mono">author</span> are required.
                        </p>
                        <a href="{{ route('admin.library.books.import-template') }}" class="btn-secondary text-xs whitespace-nowrap flex-shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Download Template
                        </a>
                    </div>

                    <div class="mb-4 pb-4 border-b border-gray-100 dark:border-white/[0.06]">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Columns</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach(['Title' => true, 'Author' => true, 'ISBN' => false, 'Category' => false, 'Quantity' => false, 'Shelf Location' => false, 'Publisher' => false, 'Year Published' => false] as $col => $required)
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium {{ $required ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300' }}">{{ $col }}</span>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div @click="$refs.importFile.click()"
                             @dragover.prevent="importDragOver = true" @dragleave.prevent="importDragOver = false"
                             @drop.prevent="importDragOver = false; handleImportFile($event.dataTransfer.files[0])"
                             class="border-2 border-dashed rounded-xl p-6 text-center cursor-pointer transition-colors"
                             :class="importDragOver ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/10' : 'border-gray-200 dark:border-gray-600 hover:border-gray-300'">
                            <input type="file" x-ref="importFile" accept=".csv,.xlsx,.xls" class="hidden" @change="handleImportFile($event.target.files[0])">
                            <svg class="w-8 h-8 mx-auto text-gray-300 dark:text-gray-500 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M12 12v9m0-9l-3 3m3-3l3 3"/></svg>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-300" x-show="!importFileName">Drag a file here, or click to browse</p>
                            <p class="text-sm font-semibold text-indigo-600 dark:text-indigo-400" x-show="importFileName" x-text="importFileName"></p>
                            <p class="text-[10px] text-gray-400 mt-1">.csv, .xlsx, .xls — up to 5MB</p>
                        </div>
                        <div class="flex gap-3 justify-end">
                            <button type="button" @click="importOpen=false" class="btn-secondary text-sm">Cancel</button>
                            <button type="button" @click="previewImport()" :disabled="!importFileName || saving" class="btn-primary text-sm disabled:opacity-60">
                                <span x-show="!saving">Preview</span>
                                <span x-show="saving">Reading…</span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Step 2: review parsed rows before committing --}}
                <div x-show="importStep === 'preview'">
                    <div class="flex flex-wrap gap-2 mb-4">
                        <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400" x-text="importPreview.summary.ready + ' ready'"></span>
                        <span x-show="importPreview.summary.duplicate > 0" class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400" x-text="importPreview.summary.duplicate + ' duplicate'"></span>
                        <span x-show="importPreview.summary.error > 0" class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400" x-text="importPreview.summary.error + ' will be skipped'"></span>
                        <span x-show="importPreview.summary.new_categories > 0" class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300" x-text="importPreview.summary.new_categories + ' new categor' + (importPreview.summary.new_categories === 1 ? 'y' : 'ies')"></span>
                    </div>
                    <p x-show="importPreview.truncated" class="text-[11px] text-gray-400 mb-2">Showing first <span x-text="importPreview.rows.length"></span> of <span x-text="importPreview.total"></span> rows.</p>

                    <div class="border border-gray-100 dark:border-white/[0.06] rounded-xl overflow-hidden mb-4">
                        <div class="overflow-y-auto" style="max-height:340px">
                            <table class="school-table">
                                <thead class="sticky top-0 bg-white dark:bg-gray-800">
                                    <tr><th>Title</th><th>Author</th><th>Category</th><th class="text-center">Qty</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    <template x-for="(row, i) in importPreview.rows" :key="i">
                                        <tr :class="row.status === 'error' ? 'opacity-50' : ''">
                                            <td class="text-xs font-medium" x-text="row.title || '—'"></td>
                                            <td class="text-xs" x-text="row.author || '—'"></td>
                                            <td class="text-xs" x-text="row.category || '—'"></td>
                                            <td class="text-xs text-center" x-text="row.quantity ?? '—'"></td>
                                            <td>
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full inline-block"
                                                      :class="{
                                                          'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400': row.status === 'ready',
                                                          'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400': row.status === 'duplicate',
                                                          'bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400': row.status === 'error',
                                                      }"
                                                      x-text="row.issues.length ? row.issues.join(' · ') : 'Ready'"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex gap-3 justify-end">
                        <button type="button" @click="resetImport()" class="btn-secondary text-sm">← Choose Different File</button>
                        <button type="button" @click="confirmImport()" :disabled="saving" class="btn-primary text-sm disabled:opacity-60">
                            <span x-show="!saving">Confirm Import</span>
                            <span x-show="saving">Importing…</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Borrowing history modal --}}
    <div x-show="history.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="history.open=false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-2xl w-full z-10 overflow-hidden">
            <div class="h-1" style="background:linear-gradient(to right,#6366f1,#818cf8)"></div>
            <div class="p-5 sm:p-6 max-h-[80vh] overflow-y-auto">
                <div class="flex items-start gap-3 mb-5">
                    <div class="flex-1 min-w-0">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white" x-text="history.book?.title || 'Borrowing History'"></h3>
                        <p class="text-[11px] text-gray-400 mt-0.5" x-text="history.book ? (history.book.author + ' · ' + (history.book.accession_number || '—')) : ''"></p>
                    </div>
                    <button @click="history.open=false" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div x-show="history.loading" class="text-center py-10 text-sm text-gray-400">Loading…</div>
                <div x-show="!history.loading && history.items.length === 0" class="text-center py-10 text-sm text-gray-400">No borrowing history for this book.</div>
                <div x-show="!history.loading && history.items.length > 0" class="overflow-x-auto">
                    <table class="school-table">
                        <thead><tr><th>Borrower</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th><th class="text-right">Fine</th></tr></thead>
                        <tbody>
                            <template x-for="row in history.items" :key="row.borrower + row.borrowed_date">
                                <tr>
                                    <td class="text-sm" x-text="row.borrower"></td>
                                    <td class="text-xs" x-text="row.borrowed_date"></td>
                                    <td class="text-xs" x-text="row.due_date"></td>
                                    <td class="text-xs" x-text="row.returned_date || '—'"></td>
                                    <td>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                              :class="{
                                                  'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400': row.status === 'Returned',
                                                  'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400': row.status === 'Overdue',
                                                  'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400': row.status === 'Borrowed',
                                              }"
                                              x-text="row.status"></span>
                                    </td>
                                    <td class="text-right text-xs font-semibold" x-text="row.fine ? row.fine.toFixed(2) : '—'"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@include('admin.library._scanner-js')
<script>
function bookCatalog() {
    return {
        addOpen: false,
        editOpen: false,
        importOpen: false,
        categoriesOpen: false,
        saving: false,
        savingCategory: false,
        loading: false,
        importStep: 'select',
        importDragOver: false,
        importFileObj: null,
        importFileName: '',
        importPreview: { token: null, total: 0, truncated: false, rows: [], summary: {} },
        categories: @json($categories),
        categoryList: @json($categoryList),
        newCategoryName: '',
        editingCategoryId: null,
        editingCategoryName: '',
        stats: @json($stats),
        history: { open: false, loading: false, book: null, items: [] },
        filters: {
            search: @json(request('search', '')),
            category: @json(request('category', '')),
            per_page: {{ $perPage }},
            sort: @json($sort),
            direction: @json($direction),
            page: {{ $books->currentPage() }},
        },
        addBook: {},
        editBook: {},
        selectedIds: new Set(),
        bulkCategoryValue: '',
        isbnFetching: false,
        isbnMatch: null,
        isbnAddCount: 1,
        isbnScanOpen: false,
        isbnScanErr: '',
        isbnScanner: null,
        copies: { open: false, loading: false, busy: false, book: null, rows: [], statuses: {}, add: 1 },
        async openIsbnScan() {
            this.isbnScanErr = ''; this.isbnScanOpen = true;
            await this.$nextTick();
            this.isbnScanner = this.isbnScanner || libScanner();
            try {
                await this.isbnScanner.start(this.$refs.isbnVideo, code => {
                    const digits = code.replace(/[^0-9X]/gi, '');
                    if (digits.length !== 10 && digits.length !== 13) { this.isbnScanErr = 'That was not an ISBN (' + code + '). Try the other barcode.'; return; }
                    this.closeIsbnScan();
                    this.addBook.isbn = digits;
                    this.fetchIsbn('add');
                });
            } catch (e) { this.isbnScanErr = e.message; }
        },
        closeIsbnScan() { this.isbnScanner?.stop(); this.isbnScanOpen = false; },
        async checkIsbnExists(isbn) {
            try {
                const r = await fetch(`{{ route('admin.library.books.isbn-check') }}?isbn=${encodeURIComponent(isbn)}`, { headers: { 'Accept': 'application/json' } });
                this.isbnMatch = r.ok ? ((await r.json()).book || null) : null;
                this.isbnAddCount = 1;
            } catch (e) { this.isbnMatch = null; }
        },
        async addCopiesToMatch() {
            if (!this.isbnMatch) return;
            const ok = await this.postCopies(this.isbnMatch.id, this.isbnAddCount);
            if (ok) { this.isbnMatch = null; this.addBook = this.blankBook(); this.refresh(); this.$nextTick(() => this.$refs.addIsbn?.focus()); }
        },
        async postCopies(bookId, count) {
            const r = await fetch(`{{ url('admin/library/books') }}/${bookId}/copies`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ count }),
            }).catch(() => null);
            const d = r ? await r.json().catch(() => ({})) : {};
            window._toast(d.message || (r?.ok ? 'Copies added.' : 'Could not add copies.'), r?.ok ? 'success' : 'error');
            return !!r?.ok;
        },
        async openCopies(bookId) {
            this.copies = { ...this.copies, open: true, loading: true, rows: [], book: null, add: 1 };
            const r = await fetch(`{{ url('admin/library/books') }}/${bookId}/copies`, { headers: { 'Accept': 'application/json' } }).catch(() => null);
            if (!r?.ok) { this.copies.loading = false; window._toast('Could not load the copies.', 'error'); return; }
            const d = await r.json();
            this.copies = { ...this.copies, loading: false, book: d.book, rows: d.copies, statuses: d.statuses };
        },
        async addCopies() {
            if (!this.copies.book) return;
            this.copies.busy = true;
            const ok = await this.postCopies(this.copies.book.id, this.copies.add || 1);
            this.copies.busy = false;
            if (ok) { this.openCopies(this.copies.book.id); this.refresh(); }
        },
        async setCopyStatus(c, status) {
            if (!status) return;
            let notes = null;
            if (status !== 'available') {
                notes = prompt('Note (optional) — e.g. "water damage", "not found at stock check":', '');
                if (notes === null) return;
            }
            const r = await fetch(`{{ url('admin/library/copies') }}/${c.id}`, {
                method: 'PUT',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ status, notes }),
            }).catch(() => null);
            const d = r ? await r.json().catch(() => ({})) : {};
            window._toast(d.message || 'Could not change the copy.', r?.ok ? 'success' : 'error');
            if (r?.ok) { this.openCopies(this.copies.book.id); this.refresh(); }
        },
        copiesLabelUrl(all) {
            if (!this.copies.book) return '#';
            return `{{ route('admin.library.books.labels') }}?book_ids[]=${this.copies.book.id}&only_new=${all ? 0 : 1}`;
        },
        printLabelsSelected() {
            const ids = [...this.selectedIds];
            if (!ids.length) return;
            window.open(`{{ route('admin.library.books.labels') }}?only_new=0&` + ids.map(i => 'book_ids[]=' + i).join('&'), '_blank');
        },
        blankBook() {
            return { title: '', author: '', isbn: '', category: '', quantity: 1, shelf_location: '', publisher: '', year_published: '', max_borrow_days: '', description: '', acquisition_date: '', acquisition_cost: '', replacement_cost: '', vendor: '' };
        },
        async fetchIsbn(target) {
            const isbn = ((target === 'add' ? this.addBook.isbn : this.editBook.isbn) || '').replace(/[^0-9X]/gi, '');
            if (isbn.length !== 10 && isbn.length !== 13) return;
            if (target === 'add') this.checkIsbnExists(isbn);
            const book = target === 'add' ? this.addBook : this.editBook;
            const fill = (d) => {
                if (!book.title && d.title) book.title = d.title;
                if (!book.author && d.author) book.author = d.author;
                if (!book.publisher && d.publisher) book.publisher = d.publisher;
                if (!book.year_published && d.year) book.year_published = d.year;
                if (!book.description && d.description) book.description = String(d.description).slice(0, 1000);
            };
            this.isbnFetching = true;
            let found = false;
            // Open Library first, then Google Books (better for some African and school titles)
            try {
                const r = await fetch(`https://openlibrary.org/api/books?bibkeys=ISBN:${isbn}&format=json&jscmd=data`);
                const d = (await r.json())[`ISBN:${isbn}`];
                if (d) { found = true; fill({ title: d.title, author: d.authors?.[0]?.name, publisher: d.publishers?.[0]?.name, year: parseInt((d.publish_date || '').slice(-4)) || '' }); }
            } catch {}
            if (!found || !book.author) {
                try {
                    const r = await fetch(`https://www.googleapis.com/books/v1/volumes?q=isbn:${isbn}`);
                    const v = (await r.json()).items?.[0]?.volumeInfo;
                    if (v) { found = true; fill({ title: v.title, author: v.authors?.[0], publisher: v.publisher, year: parseInt((v.publishedDate || '').slice(0, 4)) || '', description: v.description }); }
                } catch {}
            }
            this.isbnFetching = false;
            window._toast(found ? 'Book details filled in from the ISBN. Check them before saving.' : 'No details found for that ISBN — type the title and author.', found ? 'success' : 'info');
        },
        get statCards() {
            return [
                { label: 'Total Books', value: this.stats.total_books, color: '#6366f1' },
                { label: 'Total Copies', value: this.stats.total_copies, color: '#0ea5e9' },
                { label: 'Available Copies', value: this.stats.available_copies, color: '#059669' },
                { label: 'Categories', value: this.stats.categories, color: '#d97706' },
            ];
        },
        init() {
            window.bookCatalog = this;
            document.getElementById('booksTableWrap').addEventListener('click', (e) => {
                if (!(e.target instanceof Element)) return;
                const a = e.target.closest('a[href]');
                if (!a || !a.href.includes('{{ route('admin.library.books') }}')) return;
                e.preventDefault();
                this.fetchUrl(a.href);
            });
            window.addEventListener('popstate', () => this.fetchUrl(window.location.href, false));

            const editId = new URLSearchParams(window.location.search).get('edit');
            if (editId) {
                fetch(`{{ url('admin/library/books') }}/${editId}/edit-data`, { headers: { 'Accept': 'application/json' } })
                    .then(r => r.ok ? r.json() : Promise.reject())
                    .then(data => this.openEdit(data))
                    .catch(() => window._toast('Could not load that book for editing.', 'error'));
            }
        },
        openAdd() {
            this.addBook = this.blankBook();
            this.isbnMatch = null;
            this.addOpen = true;
        },
        openEdit(book) {
            this.editBook = { ...book };
            this.editOpen = true;
        },
        clearFilters() {
            this.filters.search = '';
            this.filters.category = '';
            this.filters.page = 1;
            this.applyFilters();
        },
        toggleSelect(id, checked) {
            if (checked) this.selectedIds.add(id); else this.selectedIds.delete(id);
            this.selectedIds = new Set(this.selectedIds);
            const allBox = document.getElementById('booksSelectAllCheckbox');
            const visible = [...document.querySelectorAll('[data-book-checkbox]')].map(el => parseInt(el.dataset.bookCheckbox));
            if (allBox) allBox.checked = visible.length > 0 && visible.every(v => this.selectedIds.has(v));
        },
        toggleSelectAllVisible(checked) {
            document.querySelectorAll('[data-book-checkbox]').forEach(el => {
                const id = parseInt(el.dataset.bookCheckbox);
                el.checked = checked;
                if (checked) this.selectedIds.add(id); else this.selectedIds.delete(id);
            });
            this.selectedIds = new Set(this.selectedIds);
        },
        syncCheckboxes() {
            document.querySelectorAll('[data-book-checkbox]').forEach(el => {
                el.checked = this.selectedIds.has(parseInt(el.dataset.bookCheckbox));
            });
            const allBox = document.getElementById('booksSelectAllCheckbox');
            const visible = [...document.querySelectorAll('[data-book-checkbox]')].map(el => parseInt(el.dataset.bookCheckbox));
            if (allBox) allBox.checked = visible.length > 0 && visible.every(v => this.selectedIds.has(v));
        },
        clearSelection() {
            this.selectedIds = new Set();
            this.syncCheckboxes();
        },
        bulkDelete() {
            const ids = [...this.selectedIds];
            if (!ids.length) return;
            window._showModal({
                title: 'Delete Books',
                text: `Delete ${ids.length} selected book(s)? Books with active borrowings will be skipped. This cannot be undone.`,
                confirmText: 'Yes, Delete',
                danger: true,
            }).then(ok => {
                if (!ok) return;
                fetch('{{ route('admin.library.books.bulk-delete') }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ids, _token: '{{ csrf_token() }}' }),
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => {
                        window._toast(data.message, ok ? 'success' : 'error');
                        this.clearSelection();
                        if (ok) this.refresh();
                    })
                    .catch(() => window._toast('Could not delete books.', 'error'));
            });
        },
        bulkSetCategory() {
            const ids = [...this.selectedIds];
            if (!ids.length) return;
            fetch('{{ route('admin.library.books.bulk-category') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids, category: this.bulkCategoryValue, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    window._toast(data.message, ok ? 'success' : 'error');
                    this.bulkCategoryValue = '';
                    this.clearSelection();
                    if (ok) this.refresh();
                })
                .catch(() => window._toast('Could not update category.', 'error'));
        },
        applyFilters() {
            const u = new URL('{{ route('admin.library.books') }}', window.location.origin);
            if (this.filters.search) u.searchParams.set('search', this.filters.search);
            if (this.filters.category) u.searchParams.set('category', this.filters.category);
            u.searchParams.set('per_page', this.filters.per_page);
            u.searchParams.set('sort', this.filters.sort);
            u.searchParams.set('direction', this.filters.direction);
            u.searchParams.set('page', this.filters.page);
            this.fetchUrl(u.toString());
        },
        syncFiltersFromUrl(url) {
            const u = new URL(url, window.location.origin);
            this.filters.sort = u.searchParams.get('sort') || this.filters.sort;
            this.filters.direction = u.searchParams.get('direction') || this.filters.direction;
            this.filters.page = parseInt(u.searchParams.get('page') || '1');
        },
        fetchUrl(url, push = true) {
            this.loading = true;
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => {
                    document.getElementById('booksTableWrap').innerHTML = data.html;
                    this.stats = data.stats;
                    this.categories = data.categories;
                    this.categoryList = data.categoryList;
                    this.loading = false;
                    this.syncFiltersFromUrl(url);
                    this.syncCheckboxes();
                    if (push) history.pushState(null, '', url);
                })
                .catch(() => {
                    this.loading = false;
                    window._toast('Could not load books.', 'error');
                });
        },
        refresh() {
            this.applyFilters();
        },
        submitAdd(next = false) {
            this.saving = true;
            const fd = new FormData();
            Object.entries(this.addBook).forEach(([k, v]) => fd.append(k, v ?? ''));
            const file = this.$refs.addCoverImage?.files?.[0];
            if (file) fd.append('cover_image', file);
            fd.append('_token', '{{ csrf_token() }}');

            fetch('{{ route('admin.library.books.store') }}', {
                method: 'POST', body: fd,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    if (!ok) {
                        window._toast(data.message || Object.values(data.errors ?? {})[0]?.[0] || 'Could not add book.', 'error');
                        return;
                    }
                    window._toast(data.message, 'success');
                    this.refresh();
                    if (next) {
                        const keep = { category: this.addBook.category, shelf_location: this.addBook.shelf_location, vendor: this.addBook.vendor, acquisition_date: this.addBook.acquisition_date };
                        this.addBook = { ...this.blankBook(), ...keep };
                        this.isbnMatch = null;
                        if (this.$refs.addCoverImage) this.$refs.addCoverImage.value = '';
                        this.openIsbnScan();
                    } else {
                        this.addOpen = false;
                    }
                })
                .catch(() => { this.saving = false; window._toast('Could not add book.', 'error'); });
        },
        submitEdit() {
            this.saving = true;
            const fd = new FormData();
            Object.entries(this.editBook).forEach(([k, v]) => { if (k !== 'id') fd.append(k, v ?? ''); });
            const file = this.$refs.editCoverImage?.files?.[0];
            if (file) fd.append('cover_image', file);
            fd.append('_token', '{{ csrf_token() }}');
            fd.append('_method', 'PUT');

            fetch(`{{ url('admin/library/books') }}/${this.editBook.id}`, {
                method: 'POST', body: fd,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    if (!ok) {
                        window._toast(data.message || Object.values(data.errors ?? {})[0]?.[0] || 'Could not update book.', 'error');
                        return;
                    }
                    this.editOpen = false;
                    window._toast(data.message, 'success');
                    this.refresh();
                })
                .catch(() => { this.saving = false; window._toast('Could not update book.', 'error'); });
        },
        confirmDelete(id, title) {
            window._showModal({
                title: 'Delete Book',
                text: `Delete ${title}? This cannot be undone.`,
                confirmText: 'Yes, Delete',
                danger: true,
            }).then(ok => {
                if (!ok) return;
                fetch(`{{ url('admin/library/books') }}/${id}`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `_method=DELETE&_token={{ csrf_token() }}`,
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => {
                        window._toast(data.message, ok ? 'success' : 'error');
                        if (ok) this.refresh();
                    })
                    .catch(() => window._toast('Could not delete book.', 'error'));
            });
        },
        openImport() {
            this.importStep = 'select';
            this.importDragOver = false;
            this.importFileObj = null;
            this.importFileName = '';
            this.importPreview = { token: null, total: 0, truncated: false, rows: [], summary: {} };
            this.importOpen = true;
        },
        handleImportFile(file) {
            if (!file) return;
            this.importFileObj = file;
            this.importFileName = file.name;
        },
        resetImport() {
            this.importStep = 'select';
            this.importFileObj = null;
            this.importFileName = '';
            if (this.$refs.importFile) this.$refs.importFile.value = '';
        },
        previewImport() {
            if (!this.importFileObj) return;
            this.saving = true;
            const fd = new FormData();
            fd.append('file', this.importFileObj);
            fd.append('_token', '{{ csrf_token() }}');

            fetch('{{ route('admin.library.books.import.preview') }}', {
                method: 'POST', body: fd,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    if (!ok) {
                        window._toast(data.message || 'Could not read that file.', 'error');
                        return;
                    }
                    this.importPreview = data;
                    this.importStep = 'preview';
                })
                .catch(() => { this.saving = false; window._toast('Could not read that file.', 'error'); });
        },
        confirmImport() {
            if (!this.importPreview.token) return;
            this.saving = true;
            fetch('{{ route('admin.library.books.import.confirm') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' },
                body: JSON.stringify({ token: this.importPreview.token, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    window._toast(data.message, ok ? 'success' : 'error');
                    if (ok) {
                        this.importOpen = false;
                        this.resetImport();
                        this.refresh();
                    }
                })
                .catch(() => { this.saving = false; window._toast('Import failed.', 'error'); });
        },
        openHistory(bookId) {
            this.history = { open: true, loading: true, book: null, items: [] };
            fetch(`{{ url('admin/library/books') }}/${bookId}/history`, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(data => {
                    this.history.book = data.book;
                    this.history.items = data.history;
                    this.history.loading = false;
                })
                .catch(() => {
                    this.history.loading = false;
                    window._toast('Could not load history.', 'error');
                });
        },
        addCategory() {
            const name = this.newCategoryName.trim();
            if (!name) return;
            this.savingCategory = true;
            fetch('{{ route('admin.library.categories.store') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' },
                body: JSON.stringify({ name, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.savingCategory = false;
                    if (!ok) {
                        window._toast(data.message || Object.values(data.errors ?? {})[0]?.[0] || 'Could not add category.', 'error');
                        return;
                    }
                    this.categoryList.push(data.category);
                    this.categoryList.sort((a, b) => a.name.localeCompare(b.name));
                    this.categories = this.categoryList.map(c => c.name);
                    this.newCategoryName = '';
                    window._toast(data.message, 'success');
                })
                .catch(() => { this.savingCategory = false; window._toast('Could not add category.', 'error'); });
        },
        renameCategory(cat) {
            const name = this.editingCategoryName.trim();
            if (!name) return;
            fetch(`{{ url('admin/library/categories') }}/${cat.id}`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' },
                body: JSON.stringify({ name, _method: 'PUT', _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    if (!ok) {
                        window._toast(data.message || Object.values(data.errors ?? {})[0]?.[0] || 'Could not rename category.', 'error');
                        return;
                    }
                    cat.name = data.category.name;
                    this.categoryList.sort((a, b) => a.name.localeCompare(b.name));
                    this.categories = this.categoryList.map(c => c.name);
                    this.editingCategoryId = null;
                    window._toast(data.message, 'success');
                    this.refresh();
                })
                .catch(() => window._toast('Could not rename category.', 'error'));
        },
        deleteCategory(cat) {
            window._showModal({
                title: 'Delete Category',
                text: `Delete "${cat.name}"? Books using it will keep their category text, but it won't appear in this list anymore.`,
                confirmText: 'Yes, Delete',
                danger: true,
            }).then(ok => {
                if (!ok) return;
                fetch(`{{ url('admin/library/categories') }}/${cat.id}`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `_method=DELETE&_token={{ csrf_token() }}`,
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => {
                        window._toast(data.message, ok ? 'success' : 'error');
                        if (ok) {
                            this.categoryList = this.categoryList.filter(c => c.id !== cat.id);
                            this.categories = this.categoryList.map(c => c.name);
                        }
                    })
                    .catch(() => window._toast('Could not delete category.', 'error'));
            });
        },
    }
}
</script>
@endsection
