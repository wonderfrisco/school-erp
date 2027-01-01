<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#6366f1,#818cf8)"></div>
    <div class="overflow-x-auto">
        <table class="school-table">
            <thead>
                <tr>
                    @can('manage_books')
                    <th class="w-8">
                        <input type="checkbox" id="booksSelectAllCheckbox" onchange="window.bookCatalog && window.bookCatalog.toggleSelectAllVisible(this.checked)" class="rounded border-gray-300">
                    </th>
                    @endcan
                    <th class="hidden sm:table-cell"></th>
                    @foreach([['title','Title'],['author','Author'],['category','Category']] as [$key, $label])
                    <th class="{{ $key === 'category' ? 'hidden md:table-cell' : '' }}">
                        <a href="{{ request()->fullUrlWithQuery(['sort' => $key, 'direction' => $sort === $key && $direction === 'asc' ? 'desc' : 'asc']) }}" class="inline-flex items-center gap-1 hover:text-primary-600">
                            {{ $label }}
                            @if($sort === $key)
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    @if($direction === 'asc')<path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/>@else<path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>@endif
                                </svg>
                            @endif
                        </a>
                    </th>
                    @endforeach
                    <th class="hidden md:table-cell">ISBN</th>
                    <th class="hidden lg:table-cell">Accession / Barcode</th>
                    <th class="text-center">
                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'quantity', 'direction' => $sort === 'quantity' && $direction === 'asc' ? 'desc' : 'asc']) }}" class="inline-flex items-center gap-1 hover:text-primary-600">
                            Qty
                            @if($sort === 'quantity')
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    @if($direction === 'asc')<path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/>@else<path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>@endif
                                </svg>
                            @endif
                        </a>
                    </th>
                    <th class="text-center">Available</th>
                    <th class="hidden lg:table-cell">Shelf</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($books as $book)
                @php $available = max(0, $book->quantity - $book->active_borrowings_count); @endphp
                <tr class="group hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
                    @can('manage_books')
                    <td class="w-8">
                        <input type="checkbox" data-book-checkbox="{{ $book->id }}" onchange="window.bookCatalog && window.bookCatalog.toggleSelect({{ $book->id }}, this.checked)" class="rounded border-gray-300">
                    </td>
                    @endcan
                    <td class="w-12 hidden sm:table-cell">
                        @if($book->cover_image)
                        <img src="{{ Storage::url($book->cover_image) }}" alt="" class="w-8 h-10 object-cover rounded shadow-sm">
                        @else
                        <div class="w-8 h-10 rounded bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        </div>
                        @endif
                    </td>
                    <td class="font-medium">
                        {{ $book->title }}
                        <div class="text-xs text-gray-400 md:hidden">{{ $book->category ?? '' }}</div>
                    </td>
                    <td class="text-sm">{{ $book->author }}</td>
                    <td class="text-sm text-gray-500 dark:text-slate-400 hidden md:table-cell">{{ $book->category ?? '—' }}</td>
                    <td class="font-mono text-xs hidden md:table-cell">{{ $book->isbn ?? '—' }}</td>
                    <td class="text-xs hidden lg:table-cell">
                        <div class="font-mono text-gray-600 dark:text-gray-300">{{ $book->accession_number ?? '—' }}</div>
                        <div class="font-mono text-gray-400">{{ $book->barcode ?? '—' }}</div>
                    </td>
                    <td class="text-center font-semibold">{{ $book->quantity }}</td>
                    <td class="text-center">
                        <span class="text-xs font-bold px-2 py-0.5 rounded-full {{ $available > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' }}">
                            {{ $available }}
                        </span>
                    </td>
                    <td class="text-sm text-gray-500 dark:text-slate-400 hidden lg:table-cell">{{ $book->shelf_location ?? '—' }}</td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-0.5 opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity duration-150">
                            @if($available <= 0)
                            <a href="{{ route('admin.library.reservations') }}?book_id={{ $book->id }}" title="Reserve" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 01-2-2V5a1 1 0 011-1h16a1 1 0 011 1v1a2 2 0 01-2 2M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8"/></svg>
                            </a>
                            @endif
                            <button type="button" onclick="window.bookCatalog && window.bookCatalog.openHistory({{ $book->id }})" title="Borrowing History" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </button>
                            <button type="button" onclick="window.bookCatalog && window.bookCatalog.openCopies({{ $book->id }})" title="Copies &amp; labels" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h1v12H4zM8 6h1v12H8zm4 0h2v12h-2zm5 0h1v12h-1zm3 0h1v12h-1z"/></svg>
                            </button>
                            @can('manage_books')
                            @php
                                $editPayload = $book->only(['id','title','author','isbn','category','quantity','shelf_location','publisher','year_published','description','max_borrow_days','acquisition_cost','vendor']);
                                $editPayload['acquisition_date'] = $book->acquisition_date?->format('Y-m-d');
                            @endphp
                            <button type="button"
                                    onclick="window.bookCatalog && window.bookCatalog.openEdit({{ Illuminate\Support\Js::from($editPayload) }})"
                                    title="Edit" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                </svg>
                            </button>
                            @if($book->active_borrowings_count == 0)
                            <button type="button"
                                    onclick="window.bookCatalog && window.bookCatalog.confirmDelete({{ $book->id }}, {{ Illuminate\Support\Js::from($book->title) }})"
                                    title="Delete" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                            @endif
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11" class="text-center py-14">
                        <div class="flex flex-col items-center gap-2 text-gray-400">
                            <div class="w-12 h-12 rounded-2xl flex items-center justify-center" style="background:rgba(99,102,241,0.07)">
                                <svg class="w-6 h-6" style="color:#6366f1;opacity:0.4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                </svg>
                            </div>
                            <p class="text-sm font-medium">No books in catalog.</p>
                            <p class="text-xs">Add one above, or import a spreadsheet to get started.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($books->hasPages())<div class="px-4 sm:px-6 py-4 border-t border-gray-100 dark:border-white/[0.06]">{{ $books->withQueryString()->links() }}</div>@endif
</div>
