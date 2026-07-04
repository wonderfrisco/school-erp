<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="school-table">
            <thead>
                <tr>
                    <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'accession_number', 'direction' => $sort === 'accession_number' && $direction === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-700 dark:hover:text-gray-200">Acc. No. {!! $sort === 'accession_number' ? ($direction === 'asc' ? '↑' : '↓') : '' !!}</a></th>
                    <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'title', 'direction' => $sort === 'title' && $direction === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-700 dark:hover:text-gray-200">Title {!! $sort === 'title' ? ($direction === 'asc' ? '↑' : '↓') : '' !!}</a></th>
                    <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'author', 'direction' => $sort === 'author' && $direction === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-700 dark:hover:text-gray-200">Author {!! $sort === 'author' ? ($direction === 'asc' ? '↑' : '↓') : '' !!}</a></th>
                    <th>ISBN</th>
                    <th>Category</th>
                    <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'quantity', 'direction' => $sort === 'quantity' && $direction === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-700 dark:hover:text-gray-200">Qty {!! $sort === 'quantity' ? ($direction === 'asc' ? '↑' : '↓') : '' !!}</a></th>
                    <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'acquisition_date', 'direction' => $sort === 'acquisition_date' && $direction === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-700 dark:hover:text-gray-200">Acquired {!! $sort === 'acquisition_date' ? ($direction === 'asc' ? '↑' : '↓') : '' !!}</a></th>
                    <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'acquisition_cost', 'direction' => $sort === 'acquisition_cost' && $direction === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-700 dark:hover:text-gray-200">Cost {!! $sort === 'acquisition_cost' ? ($direction === 'asc' ? '↑' : '↓') : '' !!}</a></th>
                    <th>Vendor</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($books as $b)
                @php $incomplete = !$b->acquisition_date && !$b->acquisition_cost && !$b->vendor; @endphp
                <tr>
                    <td class="font-mono text-xs">
                        {{ $b->accession_number ?? '—' }}
                        @if($b->is_duplicate_accession)
                        <span class="ml-1 text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400" title="Duplicate accession number">DUP</span>
                        @endif
                    </td>
                    <td class="font-medium text-sm">{{ $b->title }}</td>
                    <td class="text-xs text-gray-500 dark:text-gray-400">{{ $b->author }}</td>
                    <td class="text-xs text-gray-400">{{ $b->isbn ?? '—' }}</td>
                    <td class="text-xs text-gray-400">{{ $b->category ?? '—' }}</td>
                    <td class="text-center font-semibold">{{ $b->quantity }}</td>
                    <td class="text-xs text-gray-400">{{ $b->acquisition_date?->format('d M Y') ?? '—' }}</td>
                    <td class="text-xs text-gray-400">{{ $b->acquisition_cost ? number_format($b->acquisition_cost, 2) : '—' }}</td>
                    <td class="text-xs text-gray-400">{{ $b->vendor ?? '—' }}</td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            @if($incomplete)
                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400">Incomplete</span>
                            @endif
                            @can('manage_books')
                            <a href="{{ route('admin.library.books') }}?edit={{ $b->id }}" title="Fix in Books catalog" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors flex-shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center py-10 text-gray-400 text-sm">No books in catalogue</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($books->hasPages())
    <div class="px-4 sm:px-6 py-4 border-t border-gray-100 dark:border-white/[0.06]">{{ $books->links() }}</div>
    @endif
</div>
