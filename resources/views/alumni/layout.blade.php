<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#059669">
    <title>@yield('page_title', 'Home') — {{ $school->name }} Alumni</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
        .field { width: 100%; height: 42px; padding: 0 12px; border: 1.5px solid #e2e8f0; border-radius: 10px; font-size: 14px; outline: none; background: #fff; }
        .field:focus { border-color: #059669; box-shadow: 0 0 0 3px rgba(5,150,105,.1); }
        .field.is-error { border-color: #ef4444; }
        textarea.field { height: auto; padding: 8px 12px; }
        .label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px; }
        .btn-primary { display: inline-flex; align-items: center; justify-content: center; height: 40px; padding: 0 16px; border-radius: 10px; background: #059669; color: #fff; font-weight: 600; font-size: 14px; }
        .btn-primary:hover { background: #047857; }
        .btn-secondary { display: inline-flex; align-items: center; justify-content: center; height: 40px; padding: 0 16px; border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; color: #334155; font-weight: 500; font-size: 14px; }
        .card { background: #fff; border: 1px solid #f1f5f9; border-radius: 16px; padding: 20px; }
    </style>
</head>
<body class="min-h-screen bg-slate-50" x-data="{ menu: false }">
@php
    $r = request()->route()?->getName() ?? '';
    $nav = [
        'alumni.dashboard'  => 'Home',
        'alumni.year-group' => 'My Year Group',
        'alumni.directory'  => 'Directory',
        'alumni.dues'       => 'Dues',
        'alumni.giving'     => 'Give',
        'alumni.mentoring'  => 'Mentoring',
        'alumni.opportunities' => 'Opportunities',
        'alumni.elections'  => 'Elections',
        'alumni.profile'   => 'My Profile',
    ];
@endphp

<header class="bg-white border-b border-slate-100 sticky top-0 z-30">
    <div class="max-w-5xl mx-auto px-4 h-14 flex items-center justify-between gap-4">
        <a href="{{ route('alumni.dashboard', $school->slug) }}" class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-sm font-black flex-shrink-0">
                {{ strtoupper(substr($school->name, 0, 1)) }}
            </span>
            <span class="min-w-0">
                <span class="block text-sm font-bold text-slate-900 truncate">{{ $school->name }}</span>
                <span class="block text-[11px] text-slate-400 -mt-0.5">Alumni Portal</span>
            </span>
        </a>

        <nav class="hidden sm:flex items-center gap-1">
            <form method="POST" action="{{ route('alumni.logout', $school->slug) }}">
                @csrf
                <button type="submit" class="px-3 py-2 rounded-lg text-sm font-medium text-slate-500 hover:bg-slate-100">Log out</button>
            </form>
        </nav>

        <button class="sm:hidden p-2 rounded-lg hover:bg-slate-100" @click="menu = !menu" aria-label="Menu">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>
    <div class="hidden sm:block border-t border-slate-100">
        <nav class="max-w-5xl mx-auto px-4 py-1.5 flex items-center gap-1 overflow-x-auto">
            @foreach($nav as $route => $label)
            <a href="{{ route($route, $school->slug) }}"
               class="px-3 py-1.5 rounded-lg text-sm font-medium whitespace-nowrap {{ ($r === $route || str_starts_with($r, $route.'.')) ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
    <div class="sm:hidden border-t border-slate-100 px-4 py-2 space-y-1" x-show="menu" x-cloak>
        @foreach($nav as $route => $label)
        <a href="{{ route($route, $school->slug) }}" class="block px-3 py-2 rounded-lg text-sm {{ ($r === $route || str_starts_with($r, $route.'.')) ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600' }}">{{ $label }}</a>
        @endforeach
        <form method="POST" action="{{ route('alumni.logout', $school->slug) }}">
            @csrf
            <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-sm text-slate-500">Log out</button>
        </form>
    </div>
</header>

<main class="max-w-5xl mx-auto px-4 py-6 space-y-5">
    @foreach(['success' => 'emerald', 'warning' => 'amber', 'error' => 'red', 'info' => 'sky'] as $key => $color)
        @if(session($key))
        <div class="rounded-xl border border-{{ $color }}-200 bg-{{ $color }}-50 px-4 py-3 text-sm text-{{ $color }}-800">{{ session($key) }}</div>
        @endif
    @endforeach

    @yield('content')
</main>
</body>
</html>
