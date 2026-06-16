<div class="card overflow-hidden">
    @if($awards->isEmpty())
    <div class="py-16 text-center">
        <div class="w-14 h-14 rounded-2xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center mx-auto mb-4">
            <svg class="w-7 h-7 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
            </svg>
        </div>
        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">No awards found</p>
        <p class="text-xs text-gray-400 mt-1">Try adjusting the filters or add a new award</p>
    </div>
    @else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 dark:border-gray-800">
                    <th class="tbl-th">Student</th>
                    <th class="tbl-th">Award</th>
                    <th class="tbl-th">Category</th>
                    <th class="tbl-th">Level</th>
                    <th class="tbl-th">Date</th>
                    <th class="tbl-th text-center">Featured</th>
                    <th class="tbl-th text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
                @foreach($awards as $award)
                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    {{-- Student --}}
                    <td class="tbl-td">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-500/20 flex items-center justify-center flex-shrink-0 text-amber-700 dark:text-amber-300 text-xs font-bold">
                                {{ strtoupper(substr($award->student?->full_name ?? '?', 0, 1)) }}
                            </div>
                            <div>
                                <div class="font-medium text-gray-900 dark:text-gray-100 text-sm leading-tight">
                                    {{ $award->student?->full_name ?? 'Unknown' }}
                                </div>
                                <div class="text-xs text-gray-400">
                                    {{ $award->student?->index_number }}
                                    @if($award->student?->class)
                                    &middot; {{ $award->student->class->name }}
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>

                    {{-- Award title --}}
                    <td class="tbl-td">
                        <div class="font-medium text-gray-900 dark:text-gray-100 leading-tight">{{ $award->title }}</div>
                        @if($award->awarded_by)
                        <div class="text-xs text-gray-400 mt-0.5">by {{ $award->awarded_by }}</div>
                        @endif
                    </td>

                    {{-- Category --}}
                    <td class="tbl-td">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium"
                              style="background:{{ $award->categoryColor() }}1a; color:{{ $award->categoryColor() }}">
                            {{ $award->categoryLabel() }}
                        </span>
                    </td>

                    {{-- Level --}}
                    <td class="tbl-td">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $award->levelBadgeColor() }}">
                            {{ $award->levelLabel() }}
                        </span>
                    </td>

                    {{-- Date --}}
                    <td class="tbl-td whitespace-nowrap">
                        <div class="text-sm text-gray-700 dark:text-gray-300">{{ $award->awarded_at->format('d M Y') }}</div>
                        @if($award->academic_year)
                        <div class="text-xs text-gray-400">{{ $award->academic_year }}</div>
                        @endif
                    </td>

                    {{-- Featured --}}
                    <td class="tbl-td text-center">
                        @can('manage_awards')
                        <form method="POST" action="{{ route('admin.awards.toggle-featured', $award) }}" class="inline">
                            @csrf
                            <button type="submit" title="{{ $award->is_featured ? 'Remove from featured' : 'Mark as featured' }}"
                                    class="transition-colors {{ $award->is_featured ? 'text-amber-500 hover:text-amber-600' : 'text-gray-300 hover:text-amber-400' }}">
                                <svg class="w-5 h-5" fill="{{ $award->is_featured ? 'currentColor' : 'none' }}" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                </svg>
                            </button>
                        </form>
                        @else
                        @if($award->is_featured)
                        <svg class="w-5 h-5 text-amber-400 mx-auto" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                        </svg>
                        @else
                        <span class="text-gray-300">—</span>
                        @endif
                        @endcan
                    </td>

                    {{-- Actions (three-dot) --}}
                    <td class="tbl-td text-right">
                        @can('manage_awards')
                        <div x-data="{ open: false }" class="relative inline-flex justify-end" @click.outside="open=false" @keydown.escape.window="open=false">
                            <button @click.stop="open=!open"
                                    class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 dark:hover:text-gray-300 transition-colors">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                                </svg>
                            </button>
                            <div x-show="open" x-cloak @click="open=false"
                                 class="absolute right-0 top-8 z-50 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 py-1 w-40">
                                <button type="button"
                                        onclick='openAwardDrawer({
                                            id:       {{ $award->id }},
                                            title:    {{ json_encode($award->title) }},
                                            category: {{ json_encode($award->category) }},
                                            level:    {{ json_encode($award->level) }},
                                            awarded_at: {{ json_encode($award->awarded_at->format('Y-m-d')) }},
                                            year:     {{ json_encode($award->academic_year) }},
                                            by:       {{ json_encode($award->awarded_by) }},
                                            desc:     {{ json_encode($award->description) }},
                                            featured: {{ $award->is_featured ? 'true' : 'false' }},
                                            student:  {{ json_encode($award->student?->full_name) }}
                                        })'
                                        class="w-full text-left px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 flex items-center gap-2.5">
                                    <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    Edit
                                </button>
                                <div class="border-t border-gray-100 dark:border-gray-700 my-1"></div>
                                <form method="POST" action="{{ route('admin.awards.destroy', $award) }}"
                                      onsubmit="return awSingleDelete(this)">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="w-full text-left px-3 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 flex items-center gap-2.5">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                        @endcan
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if($awards->hasPages())
    <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-800">
        {{ $awards->links() }}
    </div>
    @endif
    @endif
</div>
