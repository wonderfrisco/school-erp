<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#047857">
    <title>@yield('page_title', 'Home') — {{ $school->name }} Alumni</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    @include('alumni._styles')
    @stack('styles')
</head>
@php
    $me  = request()->attributes->get('alumni');
    $r   = request()->route()?->getName() ?? '';
    $on  = fn ($route) => $r === $route || str_starts_with($r, $route.'.');
    $initial = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

    // Small counts for the nav. Cheap queries; never fail the page.
    $badges = [];
    try {
        if ($me) {
            $owing = app(\App\Services\AlumniDuesService::class)->duesFor($me)->filter(fn ($d) => $d->balance > 0)->count();
            if ($owing) $badges['alumni.dues'] = $owing;
            $mentor = $me->mentor;
            if ($mentor && $mentor->status === 'approved') {
                $waiting = $mentor->requests()->where('status', 'pending')->count();
                if ($waiting) $badges['alumni.mentoring'] = $waiting;
            }
            $open = \App\Models\Vote::where('eligible_voters', 'alumni')->where('is_open', true)->count();
            if ($open) $badges['alumni.elections'] = $open;
        }
    } catch (\Throwable $e) {}

    $nav = [
        'alumni.dashboard'     => ['Home', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        'alumni.year-group'    => ['My class', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
        'alumni.directory'     => ['Directory', 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z'],
        'alumni.dues'          => ['Dues', 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z'],
        'alumni.giving'        => ['Give', 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
        'alumni.mentoring'     => ['Mentoring', 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z'],
        'alumni.opportunities' => ['Opportunities', 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
        'alumni.elections'     => ['Elections', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
    ];
    $flash = [
        'success' => ['ap-flash-ok',   'M5 13l4 4L19 7'],
        'warning' => ['ap-flash-warn', 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
        'error'   => ['ap-flash-bad',  'M6 18L18 6M6 6l12 12'],
        'info'    => ['ap-flash-info', 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
@endphp
<body class="ap" x-data="{ menu: false }" @keydown.escape="menu = false">

<header class="ap-top">
    <div class="ap-wrap ap-top-in">
        <a href="{{ route('alumni.dashboard', $school->slug) }}" class="ap-brand">
            @if($school->logo_url)
                <img src="{{ $school->logo_url }}" alt="" class="ap-mark" style="object-fit:cover">
            @else
                <span class="ap-mark">{{ mb_strtoupper(mb_substr($school->name, 0, 1)) }}</span>
            @endif
            <span class="min-w-0">
                <span class="ap-brand-n">{{ $school->name }}</span>
                <span class="ap-brand-s">Alumni portal</span>
            </span>
        </a>

        <div class="flex items-center gap-2">
            @if($me)
            <div class="relative hidden sm:block" x-data="{ open: false }" @click.outside="open = false">
                <button type="button" class="ap-me" @click="open = !open" :aria-expanded="open">
                    @if($me->profile_photo)
                        <img src="{{ route('alumni.photo', [$school->slug, $me]) }}" alt="" class="ap-me-av" style="object-fit:cover">
                    @else
                        <span class="ap-me-av" style="--h: {{ crc32((string) $me->full_name) % 360 }}">{{ $initial($me->full_name) }}</span>
                    @endif
                    <span class="text-left leading-tight hidden md:block">
                        <span class="block text-[13px] font-bold text-slate-900">{{ strtok($me->full_name, ' ') }}</span>
                        <span class="block text-[11px] text-slate-500">Class of {{ $me->graduation_year }}</span>
                    </span>
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="ap-pop" x-show="open" x-cloak x-transition.opacity>
                    <a href="{{ route('alumni.profile', $school->slug) }}">My profile</a>
                    <a href="{{ route('alumni.year-group', $school->slug) }}">My class</a>
                    <form method="POST" action="{{ route('alumni.logout', $school->slug) }}">
                        @csrf
                        <button type="submit">Log out</button>
                    </form>
                </div>
            </div>
            @endif
            <button class="ap-burger sm:hidden" @click="menu = !menu" aria-label="Menu" :aria-expanded="menu">
                <svg x-show="!menu" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg x-show="menu" x-cloak fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    <nav class="ap-tabs hidden sm:block" aria-label="Portal">
        <div class="ap-wrap ap-tabs-in">
            @foreach($nav as $route => [$label, $icon])
            <a href="{{ route($route, $school->slug) }}" class="{{ $on($route) ? 'on' : '' }}" @if($on($route)) aria-current="page" @endif>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                {{ $label }}
                @isset($badges[$route])<b>{{ $badges[$route] }}</b>@endisset
            </a>
            @endforeach
        </div>
    </nav>

    <div class="ap-sheet sm:hidden" x-show="menu" x-cloak x-transition.opacity>
        @if($me)
        <div class="flex items-center gap-3 px-1 pb-3 mb-2 border-b border-slate-100">
            <span class="ap-me-av" style="--h: {{ crc32((string) $me->full_name) % 360 }}">{{ $initial($me->full_name) }}</span>
            <span class="leading-tight"><span class="block text-sm font-bold">{{ $me->full_name }}</span><span class="block text-xs text-slate-500">Class of {{ $me->graduation_year }}</span></span>
        </div>
        @endif
        <div class="grid grid-cols-2 gap-1.5">
            @foreach($nav as $route => [$label, $icon])
            <a href="{{ route($route, $school->slug) }}" class="ap-sheet-a {{ $on($route) ? 'on' : '' }}">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                <span class="flex-1">{{ $label }}</span>
                @isset($badges[$route])<b>{{ $badges[$route] }}</b>@endisset
            </a>
            @endforeach
            <a href="{{ route('alumni.profile', $school->slug) }}" class="ap-sheet-a {{ $on('alumni.profile') ? 'on' : '' }}">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span class="flex-1">My profile</span>
            </a>
            <form method="POST" action="{{ route('alumni.logout', $school->slug) }}">
                @csrf
                <button type="submit" class="ap-sheet-a w-full">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span class="flex-1 text-left">Log out</span>
                </button>
            </form>
        </div>
    </div>
</header>

<main class="ap-wrap ap-main">
    @foreach($flash as $key => [$cls, $icon])
        @if(session($key))
        <div class="ap-flash {{ $cls }}" role="status">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
            <span>{{ session($key) }}</span>
        </div>
        @endif
    @endforeach

    @yield('content')
</main>

<footer class="ap-wrap ap-foot">
    <span>&copy; {{ date('Y') }} {{ $school->name }}</span>
    <span>Your details are only shared the way you choose on <a href="{{ route('alumni.profile', $school->slug) }}">your profile</a>.</span>
</footer>
@stack('scripts')
</body>
</html>
