<div x-data="{ open: false, uid: 'va-{{ $v->id }}' }" class="relative inline-flex justify-end"
     @click.outside="open=false" @keydown.escape.window="open=false"
     @open-visit-menu.window="if($event.detail !== uid) open=false">
    <button @click.stop="open=!open; if(open) $dispatch('open-visit-menu', uid)"
            class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
            <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
        </svg>
    </button>
    <div x-show="open" x-cloak @click="open=false"
         x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
         class="absolute right-0 top-9 z-50 bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-100 dark:border-gray-700 py-1.5 w-48">

        <a href="{{ route('admin.health.show', $v->student) }}"
           class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            Student Profile
        </a>

        @can('manage_health')
        <button type="button" onclick="openEditVisit({{ $v->id }}, {{ json_encode($v->only(['visit_type','complaint','diagnosis','treatment_given','medication','attending_staff_id','attended_by_name','follow_up_date','notes','admitted_to_sick_bay','referred_to_hospital','hospital_name'])) }})"
                class="w-full flex items-center gap-2 px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
            Edit Visit
        </button>
        @endcan

        @can('view_health')
        <a href="{{ route('admin.health.sick-note', $v) }}" target="_blank"
           class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Sick Note PDF
        </a>
        @endcan

        @if($v->attachments && count($v->attachments) > 0)
        @foreach($v->attachments as $idx => $att)
        <a href="{{ route('admin.health.visit.attachment', [$v, $idx]) }}" target="_blank"
           class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
            Attachment {{ $idx + 1 }}
        </a>
        @endforeach
        @endif

        @if($v->is_admitted)
        @can('manage_health')
        <div class="my-1 border-t border-gray-100 dark:border-gray-700"></div>
        <button type="button" onclick="openDischargeModal({{ $v->id }})"
                class="w-full flex items-center gap-2 px-3 py-2 text-xs font-medium text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/20">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            Discharge
        </button>
        @endcan
        @endif

        @can('manage_health')
        <div class="my-1 border-t border-gray-100 dark:border-gray-700"></div>
        <form method="POST" action="{{ route('admin.health.visit.destroy', $v) }}" onsubmit="return openHealthDelete(this)">
            @csrf @method('DELETE')
            <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                Delete Visit
            </button>
        </form>
        @endcan
    </div>
</div>
