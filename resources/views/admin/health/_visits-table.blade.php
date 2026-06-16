@if($visits->isEmpty())
<div class="py-16 text-center">
    <div class="w-14 h-14 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center mx-auto mb-4">
        <svg class="w-7 h-7 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
        </svg>
    </div>
    <p class="text-sm font-medium text-gray-900 dark:text-gray-100">No visits found</p>
    <p class="text-xs text-gray-400 mt-1">Try adjusting the filters or log a new visit</p>
</div>
@else
<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-100 dark:border-gray-800">
                <th class="tbl-th">Student</th>
                <th class="tbl-th">Type</th>
                <th class="tbl-th">Complaint</th>
                <th class="tbl-th">Diagnosis</th>
                <th class="tbl-th">Date</th>
                <th class="tbl-th">Status</th>
                <th class="tbl-th text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
            @foreach($visits as $v)
            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                <td class="tbl-td">
                    <a href="{{ route('admin.health.show', $v->student) }}" class="flex items-center gap-2.5 group">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold"
                             style="background:{{ $v->visitTypeColor() }}1a; color:{{ $v->visitTypeColor() }}">
                            {{ strtoupper(substr($v->student?->full_name ?? '?', 0, 1)) }}
                        </div>
                        <div>
                            <div class="font-medium text-gray-900 dark:text-gray-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors leading-tight">
                                {{ $v->student?->full_name ?? 'Unknown' }}
                            </div>
                            <div class="text-xs text-gray-400">{{ $v->student?->class?->name }}</div>
                        </div>
                    </a>
                </td>
                <td class="tbl-td">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                          style="background:{{ $v->visitTypeColor() }}1a; color:{{ $v->visitTypeColor() }}">
                        {{ $v->visitTypeLabel() }}
                    </span>
                </td>
                <td class="tbl-td max-w-[180px]">
                    <p class="text-sm text-gray-700 dark:text-gray-300 truncate" title="{{ $v->complaint }}">{{ $v->complaint }}</p>
                </td>
                <td class="tbl-td max-w-[150px]">
                    <p class="text-sm text-gray-500 truncate">{{ $v->diagnosis ?? '—' }}</p>
                </td>
                <td class="tbl-td whitespace-nowrap">
                    <div class="text-sm text-gray-700 dark:text-gray-300">{{ $v->visit_date->format('d M Y') }}</div>
                    @if($v->visit_time)
                    <div class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($v->visit_time)->format('H:i') }}</div>
                    @endif
                </td>
                <td class="tbl-td">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $v->statusBadgeClass() }}">
                        {{ $v->statusLabel() }}
                    </span>
                    @if($v->referred_to_hospital && $v->hospital_name)
                    <div class="text-xs text-gray-400 mt-0.5">{{ $v->hospital_name }}</div>
                    @endif
                </td>
                <td class="tbl-td text-right">
                    <div x-data="{ open: false }" class="relative inline-flex justify-end" @click.outside="open=false" @keydown.escape.window="open=false">
                        <button @click.stop="open=!open"
                                class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                            </svg>
                        </button>
                        <div x-show="open" x-cloak @click="open=false"
                             class="absolute right-0 top-8 z-50 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 py-1 w-44">
                            <a href="{{ route('admin.health.show', $v->student) }}"
                               class="w-full text-left px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 flex items-center gap-2.5">
                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                Student Profile
                            </a>
                            @can('view_health')
                            <a href="{{ route('admin.health.sick-note', $v) }}" target="_blank"
                               class="w-full text-left px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 flex items-center gap-2.5">
                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                Sick Note PDF
                            </a>
                            @endcan
                            @if($v->is_admitted)
                            @can('manage_health')
                            <button type="button" onclick="openDischargeModal({{ $v->id }})"
                                    class="w-full text-left px-3 py-2 text-sm text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 flex items-center gap-2.5">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                Discharge
                            </button>
                            @endcan
                            @endif
                            @can('manage_health')
                            <div class="border-t border-gray-100 dark:border-gray-700 my-1"></div>
                            <form method="POST" action="{{ route('admin.health.visit.destroy', $v) }}" onsubmit="return openHealthDelete(this)">
                                @csrf @method('DELETE')
                                <button type="submit" class="w-full text-left px-3 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 flex items-center gap-2.5">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    Delete
                                </button>
                            </form>
                            @endcan
                        </div>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@if($visits->hasPages())
<div class="px-4 py-3 border-t border-gray-100 dark:border-gray-800">{{ $visits->links() }}</div>
@endif
@endif
