@php $isDark = auth()->user()?->theme === 'dark'; @endphp
<!DOCTYPE html>
{{--
    The `dark` class is rendered server-side so it is present from the very
    first byte — preventing the flash of light-mode styles (FOUC) that occurs
    when JavaScript adds it after the DOM is already painted.

    Alpine's :class binding then manages reactive toggles after init.
    Because Alpine MERGES its class changes rather than replacing them,
    the server-rendered `dark` class and the reactive binding work in sync.
--}}
<html lang="en"
    class="{{ $isDark ? 'dark' : '' }}"
    x-data="{
        sidebarOpen: window.innerWidth >= 1024,
        sidebarCollapsed: false,
        isMobile: window.innerWidth < 1024,
        darkMode: {{ $isDark ? 'true' : 'false' }},
        init() {
            const onResize = () => {
                const mobile = window.innerWidth < 1024;
                this.isMobile = mobile;
                if (mobile) { this.sidebarOpen = false; this.sidebarCollapsed = false; }
                else { this.sidebarOpen = true; }
            };
            window.addEventListener('resize', onResize);
        }
    }"
    :class="{ 'dark': darkMode }">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<meta name="color-scheme" content="{{ $isDark ? 'dark' : 'light' }}" id="colorSchemeMeta">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<link rel="alternate icon" href="/favicon.ico">
<title>@yield('page_title','Dashboard') — {{ current_school()?->name ?? config('app.name') }}</title>
{{-- Vite handles Tailwind v4 compilation, Alpine, and all assets.
     The dark class on <html> is rendered server-side by PHP so dark mode
     is active from the very first byte — no FOUC, no CDN timing hacks. --}}
@vite(['resources/css/app.css', 'resources/js/app.js'])
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

@stack('styles')
</head>
<body class="bg-slate-50 h-screen overflow-hidden antialiased">
<div id="pageLoadBar"></div>
<div class="flex h-screen overflow-hidden" style="display:flex;height:100vh;overflow:hidden">

{{-- Mobile overlay --}}
<div x-show="sidebarOpen && isMobile" x-cloak @click="sidebarOpen=false"
     class="fixed inset-0 z-20 bg-black/60 lg:hidden"></div>

{{-- SIDEBAR --}}
<aside id="main-sidebar"
       class="sidebar sidebar-w fixed inset-y-0 left-0 z-30 flex flex-col lg:relative overflow-hidden"
       :class="[
           sidebarOpen ? (sidebarCollapsed && !isMobile ? 'w-16' : 'w-64') : 'w-0',
           (sidebarCollapsed && !isMobile && sidebarOpen) ? 'sidebar-collapsed' : ''
       ]">

    {{-- Logo --}}
    <div class="flex items-center gap-3 px-4 py-[18px] border-b border-white/5 flex-shrink-0"
         :class="sidebarCollapsed ? 'justify-center px-2' : ''">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 bg-gradient-to-br from-emerald-400 to-emerald-700 shadow-lg">
            @if(current_school()?->logo && current_school()?->logo_path && file_exists(current_school()->logo_path))
                <img src="{{ current_school()->logo_url }}"
                     class="w-9 h-9 rounded-xl object-cover"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                <div class="w-9 h-9 rounded-xl hidden items-center justify-center font-bold text-base text-white" style="background:#059669">
                    {{ strtoupper(substr(current_school()->name ?? 'S', 0, 1)) }}
                </div>
            @else
                <span class="text-white font-bold text-base">{{ strtoupper(substr(current_school()?->name ?? 'S',0,1)) }}</span>
            @endif
        </div>
        <div x-show="!sidebarCollapsed" x-cloak class="min-w-0">
            <p class="text-slate-800 dark:text-white text-sm font-semibold truncate leading-tight">{{ current_school()?->name ?? config('app.name') }}</p>
            <p class="text-slate-400 dark:text-emerald-300/50 text-xs mt-0.5">School ERP</p>
        </div>
    </div>

    {{-- Nav --}}
    <nav class="flex-1 overflow-y-auto py-2 px-2 space-y-0.5"
         @click="if(isMobile && $event.target.closest('a.nav-item, a.nav-sub-item')) sidebarOpen = false">
        @include('layouts.sidebar-nav')
    </nav>

    {{-- User footer --}}
    @php
        $qkActions = [];
        $authu = auth()->user();
        if($authu->can('admit_students'))   $qkActions[] = ['icon'=>'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z','label'=>'Add Student','url'=>route('admin.admission.index'),'bg'=>'bg-violet-100 text-violet-600 dark:bg-violet-500/20 dark:text-violet-300'];
        if($authu->can('view_attendance'))  $qkActions[] = ['icon'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4','label'=>'Mark Attendance','url'=>route('admin.attendance.index'),'bg'=>'bg-teal-100 text-teal-600 dark:bg-teal-500/20 dark:text-teal-300'];
        if($authu->can('view_finance'))     $qkActions[] = ['icon'=>'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z','label'=>'Log Payment','url'=>route('admin.finance.index'),'bg'=>'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-300'];
        if($authu->can('view_letters'))     $qkActions[] = ['icon'=>'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z','label'=>'Log Letter','url'=>route('admin.letters.create'),'bg'=>'bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-300'];
    @endphp
    <div class="px-2 pb-3 border-t border-gray-100 dark:border-white/5 pt-2 flex-shrink-0 relative" x-data="{qa:false}">

        {{-- Quick actions panel --}}
        @if(count($qkActions))
        <div x-show="qa" @click.outside="qa=false" x-cloak class="qa-panel">
            <div class="cmd-group-label" style="padding:6px 10px 3px">Quick Actions</div>
            @foreach($qkActions as $qact)
            <a href="{{ $qact['url'] }}" class="qa-item" @click="qa=false">
                <div class="qa-icon {{ $qact['bg'] }}">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $qact['icon'] }}"/>
                    </svg>
                </div>
                {{ $qact['label'] }}
            </a>
            @endforeach
        </div>
        @endif

        <div class="flex items-center gap-2 px-2 py-2 rounded-lg" :class="sidebarCollapsed ? 'justify-center' : ''">
            {{-- Quick actions trigger (hidden in icon-only mode) --}}
            @if(count($qkActions))
            <div x-show="!sidebarCollapsed" x-cloak>
                <button @click="qa=!qa" title="Quick Actions"
                        class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 dark:text-white/30 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 hover:text-emerald-600 dark:hover:text-emerald-400 transition-all">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </button>
            </div>
            @endif

            {{-- Avatar --}}
            <div class="w-8 h-8 rounded-full flex-shrink-0 bg-gradient-to-br from-emerald-500 to-emerald-700 flex items-center justify-center text-white text-xs font-semibold">
                {{ strtoupper(substr(auth()->user()->name,0,1)) }}
            </div>

            {{-- Name + role badge --}}
            <div x-show="!sidebarCollapsed" x-cloak class="flex-1 min-w-0">
                <p class="text-slate-700 dark:text-white/80 text-xs font-semibold truncate leading-tight">{{ auth()->user()->name }}</p>
                <span class="inline-flex items-center mt-0.5 text-[9px] font-semibold px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300 capitalize leading-none">{{ auth()->user()->primary_role }}</span>
            </div>

            {{-- Logout --}}
            <div x-show="!sidebarCollapsed" x-cloak>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Sign Out" class="text-slate-300 dark:text-white/25 hover:text-red-400 transition-colors p-1 rounded">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </div>
</aside>

{{-- MAIN --}}
<div class="flex-1 flex flex-col overflow-hidden min-w-0 overflow-x-hidden" style="flex:1 1 0%;display:flex;flex-direction:column;overflow:hidden;min-width:0">

    {{-- Topbar --}}
    <header class="topbar flex items-center justify-between px-5 h-14 flex-shrink-0 z-10">
        <div class="flex items-center gap-3">
            <div class="relative">
                <button @click="isMobile ? sidebarOpen=!sidebarOpen : sidebarCollapsed=!sidebarCollapsed"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-white/5 dark:hover:text-gray-200 transition-all">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <span id="hamburgerBadge" style="display:none;position:absolute;top:2px;right:2px;min-width:15px;height:15px;border-radius:99px;background:#ef4444;color:#fff;font-size:9px;font-weight:700;align-items:center;justify-content:center;padding:0 3px;border:1.5px solid #fff;pointer-events:none"></span>
            </div>
            <nav class="hidden md:flex items-center text-sm gap-1.5">
                <a href="{{ route('admin.dashboard') }}" class="text-gray-400 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                </a>
                @hasSection('breadcrumb')
                <svg class="w-4 h-4 text-gray-200 dark:text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span class="text-gray-500 dark:text-gray-400 text-sm">@yield('breadcrumb')</span>
                @endif
            </nav>
        </div>

        <div class="flex items-center gap-1.5">
            @php $activeTerm=\App\Models\Term::where('is_active',true)->first();$activeYear=\App\Models\AcademicYear::current(); @endphp
            @if($activeYear)
            <div class="hidden md:flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-full border
                        bg-emerald-50 text-emerald-700 border-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/20">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                {{ $activeYear->name }}{{ $activeTerm?' · '.$activeTerm->name:'' }}
            </div>
            @endif

            <button @click="
                darkMode = !darkMode;
                document.getElementById('colorSchemeMeta')?.setAttribute('content', darkMode ? 'dark' : 'light');
                fetch('/preferences/theme', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ theme: darkMode ? 'dark' : 'light' })
                })
            "
                    class="p-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-white/5 dark:hover:text-gray-200 transition-all">
                <svg x-show="!darkMode" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                <svg x-show="darkMode" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </button>

            {{-- Notification bell — only for roles with view_letters --}}
            @can('view_letters')
            <div class="relative" x-data="{open:false}">
                @php $nc=cache()->remember('notif_'.auth()->id(),60,fn()=>\App\Models\Letter::whereIn('status',['received','under_review'])->count()); @endphp
                <button @click="open=!open" class="relative p-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-white/5 dark:hover:text-gray-200 transition-all">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    @if($nc>0)<span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 bg-red-500 rounded-full"></span>@endif
                </button>
                <div x-show="open" @click.outside="open=false" x-cloak
                     class="absolute right-0 top-full mt-2 w-72 bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-white/8 shadow-2xl overflow-hidden z-50">
                    <div class="px-4 py-3 border-b border-gray-100 dark:border-white/5 flex items-center justify-between">
                        <span class="text-sm font-semibold text-gray-900 dark:text-white">Notifications</span>
                        @if($nc>0)<span class="badge badge-red text-xs">{{ $nc }} pending</span>@endif
                    </div>
                    @if($nc>0)
                    <a href="{{ route('admin.letters.index') }}" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <div class="w-8 h-8 rounded-full bg-orange-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8"/></svg>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-900 dark:text-white">{{ $nc }} letters await review</p>
                            <p class="text-xs text-gray-400 mt-0.5">View letters →</p>
                        </div>
                    </a>
                    @else
                    <div class="px-4 py-8 text-center text-xs text-gray-400">No new notifications</div>
                    @endif
                </div>
            </div>
            @endcan

            {{-- User menu --}}
            <div class="relative" x-data="{open:false}">
                <button @click="open=!open" class="flex items-center gap-2 pl-1 pr-3 py-1 rounded-xl hover:bg-gray-100 dark:hover:bg-white/5 transition-all">
                    <div class="w-7 h-7 rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 flex items-center justify-center text-white text-xs font-semibold">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</div>
                    <span class="hidden sm:block text-xs font-medium text-gray-700 dark:text-gray-300">{{ Str::before(auth()->user()->name,' ') }}</span>
                    <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="open" @click.outside="open=false" x-cloak
                     class="absolute right-0 top-full mt-2 w-48 bg-white dark:bg-slate-800 rounded-xl border border-gray-100 dark:border-white/8 shadow-xl overflow-hidden z-50 py-1">
                    <div class="px-3 py-2.5 border-b border-gray-100 dark:border-white/5">
                        <p class="text-xs font-semibold text-gray-900 dark:text-white">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-gray-400 truncate mt-0.5">{{ auth()->user()->email }}</p>
                    </div>
                    @can('manage_settings')
                    <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2 px-3 py-2 text-xs text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/></svg>
                        Settings
                    </a>
                    @endcan
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 text-xs text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            Sign Out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    {{-- Forced password change banner --}}
    @if(auth()->user()->force_password_change && !request()->routeIs('admin.password.*'))
    <div class="bg-amber-50 dark:bg-amber-500/10 border-b border-amber-200 dark:border-amber-500/20 px-5 py-2.5 flex items-center gap-3 flex-shrink-0">
        <svg class="w-4 h-4 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
        <p class="text-sm text-amber-800 dark:text-amber-300 flex-1">
            <strong>Action required:</strong> You must change your password before using the system.
        </p>
        <a href="{{ route('admin.password.change') }}" class="btn-primary text-xs py-1.5 px-3">Change Password →</a>
    </div>
    @endif

    {{-- Page content --}}
    <main class="flex-1 overflow-y-auto main-content flex flex-col" style="flex:1 1 0%;overflow-y:auto;min-height:0">

        {{-- Impersonation banner --}}
        @if(session('impersonating_school_id'))
        @php $impSchool = \App\Models\School::withoutGlobalScopes()->find(session('impersonating_school_id')); @endphp
        <div class="bg-red-600 dark:bg-red-700 px-4 py-2.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-white flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                <p class="text-sm font-semibold text-white">
                    Viewing as: <span class="font-bold">{{ $impSchool?->name ?? 'Unknown School' }}</span>
                    <span class="font-normal opacity-80 ml-1">— you are impersonating this school's admin</span>
                </p>
            </div>
            <form method="POST" action="{{ route('super_admin.stop-impersonate') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg bg-white/20 hover:bg-white/30 text-white transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 15l-3-3m0 0l3-3m-3 3h8M3 12a9 9 0 1118 0 9 9 0 01-18 0z"/></svg>
                    Return to Super Admin
                </button>
            </form>
        </div>
        @endif

        <div class="p-5 md:p-7 max-w-screen-2xl mx-auto w-full flex-1 flex flex-col">

            @if(session('success'))
            <div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,5000)"
                 x-transition:leave="transition ease-in duration-200" x-transition:leave-end="opacity-0 translate-y-1"
                 class="mb-5 flex items-center gap-3 bg-white dark:bg-slate-800 rounded-xl px-4 py-3.5 border border-emerald-100 dark:border-emerald-500/20 shadow-lg shadow-emerald-500/5">
                <div class="w-7 h-7 rounded-full bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center flex-shrink-0">
                    <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                </div>
                <p class="text-sm font-medium text-gray-800 dark:text-gray-200 flex-1">{{ session('success') }}</p>
                <button @click="show=false" class="text-gray-300 hover:text-gray-500"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            @endif

            @if(session('error') || $errors->any())
            <div x-data="{show:true}" x-show="show"
                 class="mb-5 flex items-start gap-3 bg-white dark:bg-slate-800 rounded-xl px-4 py-3.5 border border-red-100 dark:border-red-500/20 shadow-lg">
                <div class="w-7 h-7 rounded-full bg-red-100 dark:bg-red-500/20 flex items-center justify-center flex-shrink-0 mt-0.5">
                    <svg class="w-3.5 h-3.5 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div class="flex-1">
                    @if(session('error'))<p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ session('error') }}</p>@endif
                    @if($errors->any())<ul class="space-y-0.5">@foreach($errors->all() as $e)<li class="text-sm text-red-600 dark:text-red-400">{{ $e }}</li>@endforeach</ul>@endif
                </div>
                <button @click="show=false" class="text-gray-300 hover:text-gray-500"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            @endif

            @yield('content')
        </div>
    </main>
    <div class="px-5 py-3 border-t border-gray-100 dark:border-white/5 text-center flex-shrink-0">
        <p class="text-xs text-gray-400 dark:text-gray-600">
            Powered by <span class="font-semibold"><span style="color:#1B75BC">Wonda</span><span style="color:#F5821F">Tek</span></span>
        </p>
    </div>
</div>
</div>

{{-- ── Native confirm modal ── --}}
<div id="app-modal" class="fixed inset-0 z-[9999] flex items-center justify-center hidden" role="dialog" aria-modal="true">
    <div id="app-modal-backdrop" class="absolute inset-0 bg-black/40"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-6 w-full max-w-sm mx-4" style="z-index:1">
        <h2 id="app-modal-title" class="text-base font-bold text-gray-900 dark:text-white mb-2"></h2>
        <div id="app-modal-body" class="text-sm text-gray-500 dark:text-gray-400 mb-6 leading-relaxed"></div>
        <div class="flex items-center justify-end gap-3">
            <button id="app-modal-cancel" type="button"
                    class="px-5 py-2 text-sm font-semibold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-white/10 hover:bg-gray-200 dark:hover:bg-white/20 rounded-full transition-colors">
                Cancel
            </button>
            <button id="app-modal-confirm" type="button"
                    class="px-5 py-2 text-sm font-bold text-white rounded-full transition-colors">
                Confirm
            </button>
        </div>
    </div>
</div>

{{-- ── Keyboard shortcuts overlay ── --}}
<div id="kbdOverlay">
    <div id="kbdBox">
        <div class="kbd-title">
            Keyboard Shortcuts
            <button onclick="document.getElementById('kbdOverlay').classList.remove('open')"
                    style="background:none;border:none;cursor:pointer;color:#9ca3af;padding:0;line-height:1">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="kbd-row"><span class="kbd-desc">Open command palette</span><div class="kbd-keys"><span class="kbd-key">Ctrl</span><span class="kbd-key">K</span></div></div>
        <div class="kbd-row"><span class="kbd-desc">Quick search (outside inputs)</span><div class="kbd-keys"><span class="kbd-key">/</span></div></div>
        <div class="kbd-row"><span class="kbd-desc">Show shortcuts</span><div class="kbd-keys"><span class="kbd-key">?</span></div></div>
        <div class="kbd-row"><span class="kbd-desc">Navigate palette results</span><div class="kbd-keys"><span class="kbd-key">↑</span><span class="kbd-key">↓</span></div></div>
        <div class="kbd-row"><span class="kbd-desc">Go to result / confirm</span><div class="kbd-keys"><span class="kbd-key">↵</span></div></div>
        <div class="kbd-row"><span class="kbd-desc">Close overlay</span><div class="kbd-keys"><span class="kbd-key">Esc</span></div></div>
        <div class="kbd-row"><span class="kbd-desc">Pin / unpin nav item</span><div class="kbd-keys"><span class="kbd-key">Right-click</span></div></div>
    </div>
</div>

{{-- ── Nav context menu ── --}}
<div id="navCtxMenu" style="display:none"></div>

{{-- ── Command Palette ── --}}
@php
    $is2 = fn(string $p) => str_starts_with(request()->route()?->getName() ?? '', $p);
    $authu2 = auth()->user();
    $paletteLinks = [['label'=>'Dashboard','url'=>route('admin.dashboard'),'sec'=>'']];
    if($authu2->canAny(['view_students','admit_students'])){
        $paletteLinks[]=(['label'=>'All Students','url'=>route('admin.admission.index'),'sec'=>'Students']);
        if($authu2->can('import_students')) $paletteLinks[]=(['label'=>'Student Import','url'=>route('admin.admission.import'),'sec'=>'Students']);
        $paletteLinks[]=(['label'=>'Documents','url'=>route('admin.documents.index'),'sec'=>'Students']);
    }
    if($authu2->can('view_houses')) $paletteLinks[]=(['label'=>'Houses','url'=>route('admin.houses.index'),'sec'=>'Students']);
    if($authu2->canAny(['manage_academic_years','manage_classes','manage_subjects','promote_students'])){
        $paletteLinks[]=(['label'=>'Programmes','url'=>route('admin.programs.index'),'sec'=>'Academics']);
        $paletteLinks[]=(['label'=>'Years & Terms','url'=>route('admin.academic.years'),'sec'=>'Academics']);
        $paletteLinks[]=(['label'=>'Classes & Streams','url'=>route('admin.academic.classes'),'sec'=>'Academics']);
        $paletteLinks[]=(['label'=>'Subjects','url'=>route('admin.academic.subjects'),'sec'=>'Academics']);
        if($authu2->can('manage_subjects')) $paletteLinks[]=(['label'=>'Departments','url'=>route('admin.departments.index'),'sec'=>'Academics']);
        if($authu2->can('promote_students'))  $paletteLinks[]=(['label'=>'Promote Students', 'url'=>route('admin.academic.promotion'), 'sec'=>'Academics']);
        if($authu2->can('graduate_students')) $paletteLinks[]=(['label'=>'Graduate Students','url'=>route('admin.academic.graduation'),'sec'=>'Academics']);
    }
    if($authu2->canAny(['view_grades','enter_grades','generate_reports'])){
        $paletteLinks[]=(['label'=>'Grade Entry','url'=>route('admin.grades.index'),'sec'=>'Grades']);
        if($authu2->canAny(['view_grades','enter_grades'])){
            $paletteLinks[]=(['label'=>'Class Results','url'=>route('admin.grades.class-results'),'sec'=>'Grades']);
            $paletteLinks[]=(['label'=>'Subject Results','url'=>route('admin.grades.subject-results'),'sec'=>'Grades']);
            $paletteLinks[]=(['label'=>'Grade Analytics','url'=>route('admin.grades.analytics'),'sec'=>'Grades']);
        }
        if($authu2->can('generate_reports')) $paletteLinks[]=(['label'=>'Report Cards','url'=>route('admin.reports.index'),'sec'=>'Grades']);
    }
    if($authu2->can('view_attendance')) $paletteLinks[]=(['label'=>'Attendance','url'=>route('admin.attendance.index'),'sec'=>'Academics']);
    if($authu2->can('view_staff')){
        $paletteLinks[]=(['label'=>'All Staff','url'=>route('admin.staff.index'),'sec'=>'Staff']);
        if($authu2->can('manage_leave')) $paletteLinks[]=(['label'=>'Leave Applications','url'=>route('admin.staff.leave.index'),'sec'=>'Staff']);
    }
    if($authu2->can('view_finance')){
        $paletteLinks[]=(['label'=>'Finance','url'=>route('admin.finance.index'),'sec'=>'Finance']);
        $paletteLinks[]=(['label'=>'Finance Categories','url'=>route('admin.finance.categories'),'sec'=>'Finance']);
        $paletteLinks[]=(['label'=>'Finance Reports','url'=>route('admin.finance.reports'),'sec'=>'Finance']);
    }
    if($authu2->can('view_discipline')) $paletteLinks[]=(['label'=>'Discipline','url'=>route('admin.discipline.index'),'sec'=>'Administration']);
    if($authu2->can('view_health')) $paletteLinks[]=(['label'=>'Health & Clinic','url'=>route('admin.health.index'),'sec'=>'Administration']);
    if($authu2->can('view_transport')) $paletteLinks[]=(['label'=>'Transport','url'=>route('admin.transport.index'),'sec'=>'Administration']);
    if($authu2->can('view_letters')) $paletteLinks[]=(['label'=>'Letters','url'=>route('admin.letters.index'),'sec'=>'Administration']);
    if($authu2->can('send_announcements')) $paletteLinks[]=(['label'=>'Communication','url'=>route('admin.communication.index'),'sec'=>'Administration']);
    if($authu2->can('view_events')) $paletteLinks[]=(['label'=>'Events','url'=>route('admin.events.index'),'sec'=>'Administration']);
    if($authu2->can('manage_elections')) $paletteLinks[]=(['label'=>'Elections','url'=>route('admin.elections.index'),'sec'=>'Administration']);
    if($authu2->can('view_alumni')) $paletteLinks[]=(['label'=>'Alumni','url'=>route('admin.alumni.index'),'sec'=>'Administration']);
    if($authu2->can('view_inventory')) $paletteLinks[]=(['label'=>'Inventory','url'=>route('admin.inventory.index'),'sec'=>'Resources']);
    if($authu2->can('view_library')) $paletteLinks[]=(['label'=>'Library','url'=>route('admin.library.index'),'sec'=>'Resources']);
    if($authu2->can('generate_certificates')){
        $paletteLinks[]=(['label'=>'Certificates','url'=>route('admin.certificates.index'),'sec'=>'Documents']);
        if($authu2->can('generate_id_cards')) $paletteLinks[]=(['label'=>'ID Cards','url'=>route('admin.idcards.index'),'sec'=>'Documents']);
    }
    if($authu2->can('manage_users')) $paletteLinks[]=(['label'=>'Users','url'=>route('admin.users.index'),'sec'=>'System']);
    if($authu2->can('manage_roles')) $paletteLinks[]=(['label'=>'Roles & Permissions','url'=>route('admin.roles.index'),'sec'=>'System']);
    if($authu2->can('view_audit_logs')) $paletteLinks[]=(['label'=>'Audit Logs','url'=>route('admin.audit.index'),'sec'=>'System']);
    if($authu2->can('manage_settings')) $paletteLinks[]=(['label'=>'Settings','url'=>route('admin.settings.index'),'sec'=>'System']);

    $mbbActive = [
        'dashboard' => $is2('admin.dashboard'),
        'students'  => $is2('admin.admission') || $is2('admin.documents') || $is2('admin.houses'),
        'grades'    => $is2('admin.grades') || $is2('admin.reports') || $is2('admin.attendance'),
        'finance'   => $is2('admin.finance'),
    ];
    $mbbTotalBadge = (is_numeric($pendingLetters ?? 0) ? (int)($pendingLetters ?? 0) : 0)
        + (is_numeric($lowStock ?? 0) ? (int)($lowStock ?? 0) : 0)
        + (is_numeric($overdueBooks ?? 0) ? (int)($overdueBooks ?? 0) : 0);
@endphp

<div id="cmdPalette" role="dialog" aria-modal="true" aria-label="Command palette">
    <div id="cmdBox">
        <input id="cmdInput" type="text" placeholder="Search pages… (type a name or section)" autocomplete="off" spellcheck="false">
        <div id="cmdList"></div>
        <div id="cmdFooter">
            <span><span class="cmd-key">↑↓</span> Navigate</span>
            <span><span class="cmd-key">↵</span> Go</span>
            <span><span class="cmd-key">Esc</span> Close</span>
            <span style="margin-left:auto"><span class="cmd-key">Ctrl K</span> or <span class="cmd-key">/</span> to open</span>
        </div>
    </div>
</div>

{{-- ── Mobile bottom bar ── --}}
<div id="mobileBottomBar">
    <a href="{{ route('admin.dashboard') }}" class="mbb-item {{ $mbbActive['dashboard'] ? 'active' : '' }}">
        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm0 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10-10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zm0 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/></svg>
        Home
    </a>
    @canany(['view_students','admit_students'])
    <a href="{{ route('admin.admission.index') }}" class="mbb-item {{ $mbbActive['students'] ? 'active' : '' }}">
        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
        Students
    </a>
    @endcanany
    @canany(['view_grades','view_attendance'])
    <a href="{{ route('admin.attendance.index') }}" class="mbb-item {{ $mbbActive['grades'] ? 'active' : '' }}">
        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0112 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"/></svg>
        Grades
    </a>
    @endcanany
    @can('view_finance')
    <a href="{{ route('admin.finance.index') }}" class="mbb-item {{ $mbbActive['finance'] ? 'active' : '' }}">
        @if($mbbTotalBadge > 0)<span class="mbb-dot"></span>@endif
        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        Finance
    </a>
    @endcan
    <button class="mbb-item" @click="sidebarOpen=!sidebarOpen" x-data>
        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        More
    </button>
</div>

<script>
// ── Native modal (replaces SweetAlert2) ──────────────────────────────────
(function () {
    let _resolve = null;
    function _el(id) { return document.getElementById(id); }
    function _close(val) {
        _el('app-modal').classList.add('hidden');
        document.body.style.overflow = '';
        if (_resolve) { const r = _resolve; _resolve = null; r(val ?? false); }
    }
    document.addEventListener('DOMContentLoaded', function () {
        _el('app-modal-backdrop').addEventListener('click', () => _close(false));
        _el('app-modal-cancel').addEventListener('click',   () => _close(false));
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !_el('app-modal').classList.contains('hidden')) _close(false);
        });
    });

    window._showModal = function ({ title = '', text = '', html = '', confirmText = 'Confirm', cancelText = 'Cancel', danger = false, alertOnly = false } = {}) {
        return new Promise(function (resolve) {
            _resolve = resolve;
            _el('app-modal-title').textContent = title;
            const body = _el('app-modal-body');
            if (html) body.innerHTML = html; else body.textContent = text;
            _el('app-modal-cancel').textContent = cancelText;
            _el('app-modal-cancel').style.display = alertOnly ? 'none' : '';
            const btn = _el('app-modal-confirm');
            btn.textContent = confirmText;
            const bg = danger ? '#ef4444' : '#16a34a';
            const hv = danger ? '#dc2626' : '#15803d';
            btn.style.background = bg;
            btn.onmouseover = () => btn.style.background = hv;
            btn.onmouseout  = () => btn.style.background = bg;
            btn.onclick = function () { _close(true); };
            _el('app-modal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        });
    };

    window._alertModal = function (title, text) {
        _showModal({ title, text, confirmText: 'OK', alertOnly: true });
    };

    window._toast = function (msg, type) {
        const colors = { success:'#16a34a', error:'#ef4444', warning:'#f59e0b', info:'#0ea5e9' };
        const t = document.createElement('div');
        t.textContent = msg;
        t.style.cssText = [
            'position:fixed','top:1.25rem','right:1.25rem','z-index:99999',
            'max-width:22rem','padding:.75rem 1.25rem','border-radius:.875rem',
            'background:' + (colors[type] ?? colors.success),
            'color:#fff','font-size:.8125rem','font-weight:600',
            'box-shadow:0 8px 24px -4px rgba(0,0,0,.25)',
            'transition:opacity .3s,transform .3s',
            'opacity:0','transform:translateY(-.5rem)',
        ].join(';');
        document.body.appendChild(t);
        requestAnimationFrame(() => { t.style.opacity = '1'; t.style.transform = 'translateY(0)'; });
        setTimeout(() => {
            t.style.opacity = '0'; t.style.transform = 'translateY(-.5rem)';
            setTimeout(() => t.remove(), 300);
        }, 3000);
    };
})();

function swalSubmit(btn, title, text, confirmText = 'Confirm', danger = false) {
    const form = btn.closest('form');
    _showModal({ title, text, confirmText, danger }).then(ok => { if (ok) form.submit(); });
}

function confirmModal() {
    return {
        show({ title = 'Are you sure?', message = '', confirmText = 'Confirm', callback, danger = true } = {}) {
            _showModal({ title, text: message, confirmText, danger })
                .then(ok => { if (ok && callback) callback(); });
        }
    };
}
$.ajaxSetup({headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'}});

// ── Command palette ───────────────────────────────────────────────────────────
var CMD_LINKS = @json($paletteLinks);
(function(){
    var palette = document.getElementById('cmdPalette');
    var input   = document.getElementById('cmdInput');
    var list    = document.getElementById('cmdList');
    if(!palette) return;
    var selIdx = -1;

    function openPalette(){
        palette.classList.add('open');
        input.value = '';
        selIdx = -1;
        renderList('');
        setTimeout(function(){ input.focus(); }, 40);
    }
    function closePalette(){ palette.classList.remove('open'); }

    function renderList(q){
        var term = q.toLowerCase().trim();
        var filtered = CMD_LINKS.filter(function(l){
            return !term || l.label.toLowerCase().includes(term) || l.sec.toLowerCase().includes(term);
        });
        selIdx = -1;
        if(!filtered.length){
            list.innerHTML = '<div class="cmd-empty">No pages match &ldquo;'+q+'&rdquo;</div>';
            return;
        }
        var html = '', lastSec = null;
        filtered.forEach(function(l, i){
            if(l.sec && l.sec !== lastSec){
                html += '<div class="cmd-group-label">'+l.sec+'</div>';
                lastSec = l.sec;
            }
            var pinned = window._navPin && window._navPin.isPinned(l.url);
            html += '<a href="'+l.url+'" class="cmd-item" data-idx="'+i+'">'+
                '<span class="cmd-item-label">'+l.label+'</span>'+
                (l.sec ? '<span class="cmd-item-sec">'+l.sec+'</span>' : '')+
                '<button class="cmd-pin-btn'+(pinned?' pinned':'')+'" data-url="'+l.url+'" data-label="'+l.label.replace(/"/g,'&quot;')+'" title="'+(pinned?'Unpin':'Pin to sidebar')+'">'+
                '<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M16 12V4h1V2H7v2h1v8l-2 2v2h5.2v6h1.6v-6H18v-2l-2-2z"/></svg>'+
                '</button>'+
                '</a>';
        });
        list.innerHTML = html;
    }

    list.addEventListener('click', function(e){
        var btn = e.target.closest('.cmd-pin-btn');
        if(!btn || !window._navPin) return;
        e.preventDefault();
        e.stopPropagation();
        window._navPin.togglePin(btn.dataset.label, btn.dataset.url);
        renderList(input.value);
    });

    function getItems(){ return list.querySelectorAll('.cmd-item'); }

    function moveSel(dir){
        var items = getItems();
        if(!items.length) return;
        if(items[selIdx]) items[selIdx].classList.remove('cmd-sel');
        selIdx = (selIdx + dir + items.length) % items.length;
        items[selIdx].classList.add('cmd-sel');
        items[selIdx].scrollIntoView({block:'nearest'});
    }

    input.addEventListener('input', function(){ renderList(this.value); });
    input.addEventListener('keydown', function(e){
        if(e.key==='ArrowDown'){ e.preventDefault(); moveSel(1); }
        else if(e.key==='ArrowUp'){ e.preventDefault(); moveSel(-1); }
        else if(e.key==='Enter'){
            e.preventDefault();
            var items = getItems();
            var target = items[selIdx] || items[0];
            if(target) window.location.href = target.href;
        }
        else if(e.key==='Escape'){ closePalette(); }
    });
    palette.addEventListener('click', function(e){ if(e.target===palette) closePalette(); });

    document.addEventListener('keydown', function(e){
        var tag = document.activeElement.tagName;
        var editable = document.activeElement.isContentEditable;
        if((e.metaKey||e.ctrlKey) && e.key==='k'){
            e.preventDefault();
            palette.classList.contains('open') ? closePalette() : openPalette();
        }
        if(e.key==='/' && tag!=='INPUT' && tag!=='TEXTAREA' && !editable && !palette.classList.contains('open')){
            e.preventDefault();
            openPalette();
        }
    });
})();

// ── Page loading bar ─────────────────────────────────────────────────────────
(function(){
    var bar = document.getElementById('pageLoadBar');
    if(!bar) return;
    var loadTimer;
    function startBar(){
        clearTimeout(loadTimer);
        bar.style.transition = 'none';
        bar.style.width = '0';
        bar.style.opacity = '1';
        setTimeout(function(){
            bar.style.transition = 'width 8s cubic-bezier(0.1,0.6,0.4,1)';
            bar.style.width = '82%';
        }, 20);
    }
    function finishBar(){
        clearTimeout(loadTimer);
        bar.style.transition = 'width .15s ease';
        bar.style.width = '100%';
        loadTimer = setTimeout(function(){
            bar.style.transition = 'opacity .3s ease';
            bar.style.opacity = '0';
        }, 180);
    }
    document.addEventListener('click', function(e){
        var a = e.target.closest('a[href]');
        if(!a || !a.href || a.href === window.location.href || a.href.startsWith(window.location.origin+'#') ||
           a.target === '_blank' || e.ctrlKey || e.metaKey || e.shiftKey || a.hasAttribute('download')) return;
        startBar();
    });
    window.addEventListener('pageshow', finishBar);
    finishBar();
})();

// ── Keyboard shortcuts overlay ────────────────────────────────────────────────
(function(){
    var overlay = document.getElementById('kbdOverlay');
    if(!overlay) return;
    overlay.addEventListener('click', function(e){ if(e.target === overlay) overlay.classList.remove('open'); });
    document.addEventListener('keydown', function(e){
        if(e.key === 'Escape') overlay.classList.remove('open');
        if(e.key === '?'){
            var tag = document.activeElement.tagName;
            if(tag === 'INPUT' || tag === 'TEXTAREA' || document.activeElement.isContentEditable) return;
            if(document.getElementById('cmdPalette')?.classList.contains('open')) return;
            e.preventDefault();
            overlay.classList.toggle('open');
        }
    });
})();

// ── Pinned favourites ─────────────────────────────────────────────────────────
(function(){
    var MAX = 6;
    var KEY = 'nav_pinned_v2';
    var pinSection = document.getElementById('navPinnedSection');
    var ctxMenu    = document.getElementById('navCtxMenu');
    if(!pinSection || !ctxMenu) return;
    var curPath = window.location.pathname;
    var dragSrcIdx = null;

    // ── Storage helpers ──
    function getPinned(){ try{ return JSON.parse(localStorage.getItem(KEY)||'[]'); }catch(e){ return []; } }
    function setPinned(a){ try{ localStorage.setItem(KEY, JSON.stringify(a)); }catch(e){} }
    function isPinned(url){ return getPinned().some(function(p){ return p.url === url; }); }

    // ── Toast ──
    function showToast(msg){
        var t = document.getElementById('pinToast') || document.createElement('div');
        t.id = 'pinToast'; t.className = 'nav-pin-toast'; t.textContent = msg;
        document.body.appendChild(t);
        clearTimeout(t._timer);
        t._timer = setTimeout(function(){ t.remove(); }, 2500);
    }

    // ── Pin / Unpin / Toggle ──
    function pin(label, url){
        var list = getPinned();
        if(list.some(function(p){ return p.url === url; })) return;
        if(list.length >= MAX){ showToast('Pinned list is full — unpin one first'); return; }
        list.unshift({ label: label, url: url });
        setPinned(list);
        refresh();
    }
    function unpin(url){
        setPinned(getPinned().filter(function(p){ return p.url !== url; }));
        refresh();
    }
    function togglePin(label, url){ isPinned(url) ? unpin(url) : pin(label, url); }

    // ── Render pinned section ──
    function renderPinned(){
        var pinned = getPinned();
        if(!pinned.length){
            pinSection.innerHTML =
                '<div class="nav-pin-empty">' +
                '<svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor" style="flex-shrink:0;opacity:.6"><path d="M16 12V4h1V2H7v2h1v8l-2 2v2h5.2v6h1.6v-6H18v-2l-2-2z"/></svg>' +
                'Right-click any item to pin</div>';
            return;
        }
        var html = '<div class="nav-dyn-label">' +
            '<svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><path d="M16 12V4h1V2H7v2h1v8l-2 2v2h5.2v6h1.6v-6H18v-2l-2-2z"/></svg>' +
            'Pinned <span style="opacity:.45;font-weight:400;letter-spacing:0;text-transform:none">'+pinned.length+'/'+MAX+'</span></div>';
        pinned.forEach(function(p, i){
            var active = curPath === p.url;
            var safeLabel = p.label.replace(/"/g,'&quot;');
            html += '<div class="nav-pin-item'+(active?' active':'')+'" draggable="true" data-pin-idx="'+i+'" data-pin-url="'+p.url+'">' +
                '<span class="nav-pin-drag" title="Drag to reorder">' +
                '<svg width="9" height="12" viewBox="0 0 9 14" fill="currentColor"><circle cx="2.5" cy="2" r="1.3"/><circle cx="6.5" cy="2" r="1.3"/><circle cx="2.5" cy="7" r="1.3"/><circle cx="6.5" cy="7" r="1.3"/><circle cx="2.5" cy="12" r="1.3"/><circle cx="6.5" cy="12" r="1.3"/></svg>' +
                '</span>' +
                '<a href="'+p.url+'" style="flex:1;min-width:0;display:flex;align-items:center;gap:6px;color:inherit;text-decoration:none;overflow:hidden" title="'+safeLabel+'">' +
                '<span class="nav-pin-dot" style="background:rgba(5,150,105,.55);flex-shrink:0"></span>' +
                '<span style="flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px">'+p.label+'</span>' +
                '</a>' +
                '<button class="nav-pin-x" data-unpin-url="'+p.url+'" title="Unpin">' +
                '<svg width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>' +
                '</button>' +
                '</div>';
        });
        pinSection.innerHTML = html;
        bindPinnedEvents();
    }

    // ── Events on rendered pinned items ──
    function bindPinnedEvents(){
        // Unpin × buttons
        pinSection.querySelectorAll('.nav-pin-x').forEach(function(btn){
            btn.addEventListener('click', function(e){
                e.stopPropagation();
                unpin(btn.dataset.unpinUrl);
            });
        });
        // Drag-to-reorder
        pinSection.querySelectorAll('[data-pin-idx]').forEach(function(el){
            el.addEventListener('dragstart', function(e){
                dragSrcIdx = parseInt(el.dataset.pinIdx);
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', dragSrcIdx);
                setTimeout(function(){ el.classList.add('dragging'); }, 0);
            });
            el.addEventListener('dragend', function(){
                el.classList.remove('dragging');
                pinSection.querySelectorAll('.drag-over').forEach(function(x){ x.classList.remove('drag-over'); });
            });
            el.addEventListener('dragover', function(e){
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                pinSection.querySelectorAll('.drag-over').forEach(function(x){ x.classList.remove('drag-over'); });
                el.classList.add('drag-over');
            });
            el.addEventListener('dragleave', function(){ el.classList.remove('drag-over'); });
            el.addEventListener('drop', function(e){
                e.preventDefault();
                el.classList.remove('drag-over');
                var dropIdx = parseInt(el.dataset.pinIdx);
                if(dragSrcIdx === null || dragSrcIdx === dropIdx) return;
                var p = getPinned();
                var moved = p.splice(dragSrcIdx, 1)[0];
                p.splice(dropIdx, 0, moved);
                setPinned(p);
                renderPinned();
            });
            // Context menu on pinned items
            el.addEventListener('contextmenu', function(e){
                var url   = el.dataset.pinUrl;
                var label = el.querySelector('a span:last-child')?.textContent.trim() || url;
                showCtx(e, url, label);
            });
        });
    }

    // ── Inject hover-pin button into each nav item ──
    function injectPinBtn(el){
        if(el.querySelector('.nav-pin-btn')) return;
        var url = el.getAttribute('href');
        if(!url || url === '#') return;
        var btn = document.createElement('button');
        btn.className = 'nav-pin-btn' + (isPinned(url) ? ' pinned' : '');
        btn.title = isPinned(url) ? 'Unpin' : 'Pin to sidebar';
        btn.innerHTML = '<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M16 12V4h1V2H7v2h1v8l-2 2v2h5.2v6h1.6v-6H18v-2l-2-2z"/></svg>';
        btn.addEventListener('click', function(e){
            e.preventDefault(); e.stopPropagation();
            togglePin(getLabel(el), url);
        });
        el.appendChild(btn);
    }

    // ── Update all injected pin buttons after a change ──
    function updatePinBtns(){
        document.querySelectorAll('a.nav-item[href] .nav-pin-btn, a.nav-sub-item[href] .nav-pin-btn').forEach(function(btn){
            var url = btn.closest('a').getAttribute('href');
            var p = isPinned(url);
            btn.className = 'nav-pin-btn' + (p ? ' pinned' : '');
            btn.title = p ? 'Unpin' : 'Pin to sidebar';
        });
        // Refresh cmd palette pin buttons if open
        var input = document.getElementById('cmdInput');
        if(input && document.getElementById('cmdPalette')?.classList.contains('open')){
            input.dispatchEvent(new Event('input'));
        }
    }

    // ── Combined refresh ──
    function refresh(){ renderPinned(); updatePinBtns(); }

    // ── Context menu ──
    function hideCtx(){ ctxMenu.style.display = 'none'; }
    function showCtx(e, url, label){
        e.preventDefault();
        var pinned = isPinned(url);
        ctxMenu.innerHTML = (pinned
            ? '<div class="ctx-item" id="ctxAct"><svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M16 12V4h1V2H7v2h1v8l-2 2v2h5.2v6h1.6v-6H18v-2l-2-2z"/></svg> Unpin from sidebar</div>'
            : '<div class="ctx-item" id="ctxAct"><svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M16 12V4h1V2H7v2h1v8l-2 2v2h5.2v6h1.6v-6H18v-2l-2-2z"/></svg> Pin to sidebar</div>');
        ctxMenu.style.cssText = 'display:block;left:'+Math.min(e.clientX,window.innerWidth-190)+'px;top:'+Math.min(e.clientY,window.innerHeight-70)+'px';
        document.getElementById('ctxAct').addEventListener('click', function(){
            pinned ? unpin(url) : pin(label, url);
            hideCtx();
        });
    }

    function getLabel(el){
        var span = el.querySelector('.nav-item-text');
        return (span || el).textContent.trim().replace(/\s+/g,' ').replace(/\s*\d+\s*$/,'').trim();
    }

    function attachCtx(el){
        el.addEventListener('contextmenu', function(e){
            showCtx(e, el.getAttribute('href') || curPath, getLabel(el));
        });
        var longTap;
        el.addEventListener('touchstart', function(e){
            longTap = setTimeout(function(){
                showCtx({preventDefault:function(){},clientX:e.touches[0].clientX,clientY:e.touches[0].clientY},
                    el.getAttribute('href') || curPath, getLabel(el));
            }, 600);
        }, {passive:true});
        el.addEventListener('touchend', function(){ clearTimeout(longTap); });
        el.addEventListener('touchmove', function(){ clearTimeout(longTap); });
    }

    // ── Init ──
    document.querySelectorAll('a.nav-item[href], a.nav-sub-item[href]').forEach(function(el){
        injectPinBtn(el);
        attachCtx(el);
    });
    document.addEventListener('click', function(e){ if(!ctxMenu.contains(e.target)) hideCtx(); });
    document.addEventListener('keydown', function(e){ if(e.key==='Escape') hideCtx(); });

    renderPinned();

    // Expose for command palette integration
    window._navPin = { isPinned: isPinned, togglePin: togglePin };
})();

// ── Hamburger badge roll-up ───────────────────────────────────────────────────
(function(){
    var dot = document.getElementById('hamburgerBadge');
    if(!dot) return;
    var total = 0;
    document.querySelectorAll('.nav-badge').forEach(function(b){
        total += parseInt(b.textContent) || 1;
    });
    if(total > 0){
        dot.textContent = total > 9 ? '9+' : total;
        dot.style.display = 'flex';
    }
})();

// ── Auto-scroll sidebar to active item ───────────────────────────────────────
(function(){
    var active = document.querySelector('.nav-sub-item.active') || document.querySelector('a.nav-item.active');
    if(active) setTimeout(function(){ active.scrollIntoView({block:'nearest', behavior:'smooth'}); }, 100);
})();

// Sidebar flyout
(function() {
    var panel = null;
    var hideTimer = null;

    function isCollapsed() {
        var sb = document.getElementById('main-sidebar');
        return sb && sb.classList.contains('sidebar-collapsed');
    }

    function show(el) {
        clearTimeout(hideTimer);
        if (panel) { panel.remove(); panel = null; }

        var html = el.getAttribute('data-flyout');
        if (!html) return;

        var rect = el.getBoundingClientRect();
        panel = document.createElement('div');
        panel.className = 'nav-flyout-panel';
        panel.style.cssText = [
            'position:fixed',
            'top:' + Math.min(rect.top, window.innerHeight - 260) + 'px',
            'left:68px',
            'z-index:9999',
            'min-width:180px',
            'border-radius:12px',
            'padding:6px',
            'overflow:hidden',
        ].join(';');
        panel.innerHTML = html;
        document.body.appendChild(panel);

        panel.addEventListener('mouseenter', function() { clearTimeout(hideTimer); });
        panel.addEventListener('mouseleave', hide);
    }

    function hide() {
        hideTimer = setTimeout(function() {
            if (panel) { panel.remove(); panel = null; }
        }, 120);
    }

    document.addEventListener('mouseover', function(e) {
        if (!isCollapsed()) { if (panel) { panel.remove(); panel = null; } return; }
        var item = e.target.closest('[data-flyout]');
        if (item) { show(item); return; }
        if (!e.target.closest('.nav-flyout-panel')) { hide(); }
    });

    document.addEventListener('mouseleave', function(e) {
        if (!e.target.closest('.nav-flyout-panel') && !e.target.closest('[data-flyout]')) hide();
    });
})();
</script>
@stack('scripts')
@include('partials.session-timeout')
</body>
</html>
