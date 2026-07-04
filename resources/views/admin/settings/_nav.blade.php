@php
    $settingsPages = [
        ['route' => 'admin.settings.index',         'label' => 'School',        'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
        ['route' => 'admin.settings.admission',      'label' => 'Admission',     'icon' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z'],
        ['route' => 'admin.settings.grading',        'label' => 'Grading',       'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ['route' => 'admin.settings.integrations',   'label' => 'Integrations',  'icon' => 'M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['route' => 'admin.settings.notifications',  'label' => 'Notifications', 'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
        ['route' => 'admin.settings.general',        'label' => 'General',       'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
    ];
    $currentRoute = request()->route()?->getName() ?? '';
@endphp

{{-- Tab navigation --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm mb-5 overflow-hidden">
    <div class="settings-nav flex items-center overflow-x-auto scrollbar-none">
        @foreach($settingsPages as $pg)
        @php $active = $currentRoute === $pg['route'] || str_starts_with($currentRoute, $pg['route']); @endphp
        <a href="{{ route($pg['route']) }}"
           class="flex items-center gap-2 px-5 py-3.5 text-[12px] font-semibold whitespace-nowrap border-b-2 transition-all
                  {{ $active
                     ? 'border-current text-gray-900 dark:text-white'
                     : 'border-transparent text-gray-400 dark:text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}"
           style="{{ $active ? 'border-color: var(--primary, #059669)' : '' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $pg['icon'] }}"/>
            </svg>
            {{ $pg['label'] }}
        </a>
        @endforeach
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Collapsible sections
    document.querySelectorAll('.settings-wrap .s-collapse-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var body = btn.closest('[data-section]')?.querySelector('.s-collapse-body');
            if (!body) return;
            var expanded = btn.getAttribute('aria-expanded') !== 'false';
            btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            if (expanded) {
                body.style.maxHeight = body.scrollHeight + 'px';
                requestAnimationFrame(function() { body.style.maxHeight = '0'; body.style.opacity = '0'; });
            } else {
                body.style.maxHeight = body.scrollHeight + 'px';
                body.style.opacity = '1';
                setTimeout(function() { body.style.maxHeight = 'none'; }, 300);
            }
        });
    });

    // Init collapse bodies
    document.querySelectorAll('.s-collapse-body').forEach(function(body) {
        body.style.transition = 'max-height .3s cubic-bezier(.4,.2,.2,1), opacity .2s ease';
        body.style.overflow = 'hidden';
    });
});
</script>
@endpush
