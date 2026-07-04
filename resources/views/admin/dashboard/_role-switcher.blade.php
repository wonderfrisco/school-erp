{{-- Role switcher — shown when user has multiple dashboard views --}}
@if(count($availableRoles) > 1)
<div class="flex items-center gap-1.5 flex-wrap">
    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-wider mr-1">View as:</span>
    @foreach($availableRoles as $key => $label)
    <a href="{{ route('admin.dashboard', ['view' => $key]) }}"
       class="text-[10px] font-semibold px-2.5 py-1.5 rounded-lg transition-all
       {{ $dashRole === $key ? 'text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-600' }}"
       @if($dashRole === $key) style="background:var(--primary)" @endif>{{ $label }}</a>
    @endforeach
</div>
@endif
