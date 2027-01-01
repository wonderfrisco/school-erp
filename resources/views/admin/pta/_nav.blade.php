{{-- Tab bar shared by every PTA admin page. --}}
@php
    $r  = request()->route()?->getName() ?? '';
    $on = fn (string $p) => $r === $p || str_starts_with($r, $p.'.');
    $ptBadge = [];
    try {
        $ptBadge['finance'] = \App\Models\PtaExpense::where('approval_status', 'pending')->count()
            + \App\Models\PtaBudget::where('status', 'proposed')->count();
    } catch (\Throwable $e) {}
    $ptTabs = [
        ['admin.pta.index', 'Overview', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z', $r === 'admin.pta.index'],
        ['admin.pta.members', 'Members', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z', $on('admin.pta.members')],
        ['admin.pta.meetings', 'Meetings', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', $on('admin.pta.meetings')],
        ['admin.pta.finance', 'Finance', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', $r === 'admin.pta.finance'],
        ...(auth()->user()?->canAny(['manage_pta', 'collect_pta_dues']) ? [['admin.pta.payments', 'Payments', 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', $on('admin.pta.payments') || $on('admin.pta.money-log')]] : []),
        ['admin.pta.bulk-dues', 'Bill dues', 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z', $on('admin.pta.bulk-dues')],
        ['admin.pta.projects', 'Projects', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', $on('admin.pta.projects')],
        ['admin.pta.donations', 'Donations', 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z', $on('admin.pta.donations')],
    ];
@endphp
<nav class="pt-nav" aria-label="PTA sections">
    @foreach($ptTabs as [$route, $label, $icon, $active])
    <a href="{{ route($route) }}" class="{{ $active ? 'on' : '' }}" @if($active) aria-current="page" @endif>
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>{{ $label }}
        @if($route === 'admin.pta.finance' && ! empty($ptBadge['finance']))<b title="Waiting for approval">{{ $ptBadge['finance'] }}</b>@endif
    </a>
    @endforeach
    <span class="sp"></span>
    <a href="{{ route('admin.pta.settings') }}" class="{{ $on('admin.pta.settings') ? 'on' : '' }}" @if($on('admin.pta.settings')) aria-current="page" @endif>
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>Settings
    </a>
    <a href="{{ route('admin.pta.annual-report') }}" target="_blank" rel="noopener">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>Annual report
    </a>
</nav>
