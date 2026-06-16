@php
    $scopeCoordinatorIds ??= null;
    $hasScope = !empty($scopeClassId) || !empty($scopeDeptId) || $scopeCoordinatorIds !== null;
@endphp
@if($hasScope)
<div class="flex items-center gap-3 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/25">
    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
    </svg>
    <div>
        <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-300">Scoped view</p>
        <p class="text-xs text-emerald-700 dark:text-emerald-400 mt-0.5">
            @if(!empty($scopeClassId))
                You can only view results for your assigned class.
            @elseif(!empty($scopeDeptId))
                You can only view results for your assigned department.
            @elseif($scopeCoordinatorIds !== null)
                @if(count($scopeCoordinatorIds) === 0)
                    You have no subjects assigned to coordinate. Contact your administrator.
                @else
                    You can only view results for the {{ count($scopeCoordinatorIds) }} subject{{ count($scopeCoordinatorIds) === 1 ? '' : 's' }} you coordinate.
                @endif
            @endif
        </p>
    </div>
</div>
@endif
