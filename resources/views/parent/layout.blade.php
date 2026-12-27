<!DOCTYPE html>
<html lang="en" x-data="{ darkMode: localStorage.getItem('parent-dark') === 'true' }" :class="{ dark: darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#059669">
    <link rel="manifest" href="/manifest.json">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>@yield('page_title','Dashboard') — Parent Portal</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' }</script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
        .sidebar-link { @apply flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all; }
        .sidebar-link.active { @apply bg-emerald-500 text-white shadow-sm; }
        .sidebar-link:not(.active) { @apply text-slate-600 dark:text-slate-400 hover:bg-slate-100; }
    </style>
</head>
<body class="bg-slate-50 dark:bg-slate-950 h-screen overflow-hidden transition-colors" x-data="{ sidebarOpen: false }">

@php
    $r        = request()->route()?->getName() ?? '';
    $user     = auth('parent_portal')->user();
    // Use session-active guardian (matches controller logic)
    $activeGuardian = $allGuardians->firstWhere('id', $activeGId) ?? $allGuardians->first();
    $student  = $activeGuardian?->student;
    $school   = $student?->school;
@endphp

<div class="flex h-screen overflow-hidden">

    {{-- ── SIDEBAR ── --}}
    <aside class="w-60 bg-white dark:bg-slate-900 border-r border-gray-100 dark:border-slate-700/60 flex flex-col fixed inset-y-0 left-0 z-40
                   transition-transform duration-200 lg:translate-x-0"
           :class="sidebarOpen ? 'translate-x-0 shadow-2xl' : '-translate-x-full lg:translate-x-0'">

        {{-- Brand --}}
        <div class="px-5 py-5 border-b border-gray-100 dark:border-slate-700/60">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-gray-900 dark:text-white truncate leading-snug">{{ $school?->name ?? 'School' }}</p>
                    <p class="text-[10px] font-semibold text-emerald-600 tracking-wider uppercase">Parent Portal</p>
                </div>
            </div>
        </div>

        {{-- Active ward card --}}
        @if($student)
        <div class="px-4 py-3 border-b border-gray-100 dark:border-slate-700/60">
            <div class="flex items-center gap-2.5 mb-2">
                @if($student->passport_photo && file_exists(storage_path('app/public/'.$student->passport_photo)))
                <img src="{{ asset('storage/'.$student->passport_photo) }}"
                     class="w-9 h-9 rounded-xl object-cover object-top flex-shrink-0 border-2 border-emerald-300">
                @else
                <div class="w-9 h-9 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-sm font-bold flex-shrink-0">
                    {{ strtoupper(substr($student->full_name,0,1)) }}
                </div>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold text-gray-900 dark:text-white truncate leading-snug">{{ $student->full_name }}</p>
                    <p class="text-[10px] text-gray-400 dark:text-slate-500">{{ $student->class?->name ?? 'No class' }}</p>
                </div>
            </div>
            {{-- Mini stats for active child --}}
            @php
                $childFeeBalance = 0;
                $childDocsPending = 0;
                $childVisitCount = 0;
                try {
                    $childSchedules = \App\Models\FeeSchedule::where('is_active', true)
                        ->where(fn($q) => $q->where('class_id', $student->class_id)->orWhereNull('class_id'))
                        ->sum('amount');
                    $childPaid = \App\Models\FinancePayment::active()->where('student_id', $student->id)->sum('amount')
                        + \App\Models\FeePayment::where('student_id', $student->id)->where('status', 'success')->sum('amount');
                    $childFeeBalance = max(0, $childSchedules - $childPaid);
                } catch (\Throwable $e) {}
                try {
                    $childVisitCount = \App\Models\HealthVisit::where('student_id', $student->id)->count();
                } catch (\Throwable $e) {}
            @endphp
            <div class="grid grid-cols-3 gap-1.5">
                <div class="bg-gray-50 dark:bg-slate-800/30 rounded-lg px-2 py-1.5 text-center">
                    <p class="text-[10px] font-bold {{ $childFeeBalance > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                        {{ $childFeeBalance > 0 ? school_currency().' '.number_format($childFeeBalance, 0) : 'Paid' }}
                    </p>
                    <p class="text-[8px] text-gray-400 dark:text-slate-500">Fees</p>
                </div>
                <div class="bg-gray-50 dark:bg-slate-800/30 rounded-lg px-2 py-1.5 text-center">
                    <p class="text-[10px] font-bold text-gray-700 dark:text-slate-300">{{ $student->admission_status === 'admitted' ? 'Admitted' : ucfirst(str_replace('_', ' ', $student->admission_status ?? '—')) }}</p>
                    <p class="text-[8px] text-gray-400 dark:text-slate-500">Status</p>
                </div>
                <div class="bg-gray-50 dark:bg-slate-800/30 rounded-lg px-2 py-1.5 text-center">
                    <p class="text-[10px] font-bold text-gray-700 dark:text-slate-300">{{ $childVisitCount }}</p>
                    <p class="text-[8px] text-gray-400 dark:text-slate-500">Visits</p>
                </div>
            </div>
        </div>
        @endif

        {{-- Smart child switcher (multi-child) --}}
        @if($allGuardians->count() > 1)
        <div class="px-3 py-2 border-b border-gray-100 dark:border-slate-700/60" x-data="{ childrenOpen: false }">
            <button type="button" @click="childrenOpen = !childrenOpen"
                    class="w-full flex items-center justify-between mb-1.5">
                <span class="text-[9px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider">
                    Other Children ({{ $allGuardians->count() - 1 }})
                </span>
                <svg class="w-3 h-3 text-gray-400 transition-transform flex-shrink-0" :class="childrenOpen ? 'rotate-180' : ''"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div x-show="childrenOpen" x-cloak x-transition
                 class="space-y-1 max-h-[160px] overflow-y-auto">
                @foreach($allGuardians as $g)
                @if($g->student && $g->id != $activeGId)
                @php
                    $cs = $g->student;
                    // Smart alert: check most urgent issue
                    $csAlert = null;
                    $csAlertColor = 'gray';
                    try {
                        $csSchedules = \App\Models\FeeSchedule::where('is_active', true)
                            ->where(fn($q) => $q->where('class_id', $cs->class_id)->orWhereNull('class_id'))
                            ->sum('amount');
                        $csPaid = \App\Models\FinancePayment::active()->where('student_id', $cs->id)->sum('amount')
                            + \App\Models\FeePayment::where('student_id', $cs->id)->where('status', 'success')->sum('amount');
                        $csBal = max(0, $csSchedules - $csPaid);
                        if ($csBal > 0) { $csAlert = school_currency().' '.number_format($csBal, 0).' owed'; $csAlertColor = 'amber'; }
                    } catch (\Throwable $e) {}
                    if (!$csAlert && $cs->admission_status !== 'admitted') { $csAlert = ucfirst(str_replace('_', ' ', $cs->admission_status ?? 'pending')); $csAlertColor = 'blue'; }
                    if (!$csAlert) { $csAlert = 'All good'; $csAlertColor = 'emerald'; }
                @endphp
                <form method="POST" action="{{ route('parent.switch-child') }}">
                    @csrf
                    <input type="hidden" name="guardian_id" value="{{ $g->id }}">
                    <button type="submit"
                            class="w-full flex items-center gap-2 px-2 py-2 rounded-xl text-left transition-all hover:bg-emerald-50 group">
                        <div class="w-7 h-7 rounded-lg bg-gray-100 group-hover:bg-emerald-100 flex items-center justify-center flex-shrink-0 text-[10px] font-bold text-gray-500 group-hover:text-emerald-700 transition-colors">
                            {{ strtoupper(substr($cs->full_name, 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-[11px] font-semibold text-gray-700 dark:text-slate-300 group-hover:text-emerald-700 truncate transition-colors">{{ $cs->full_name }}</p>
                            <p class="text-[9px] text-{{ $csAlertColor }}-500 font-medium">{{ $csAlert }}</p>
                        </div>
                        <svg class="w-3 h-3 text-gray-300 group-hover:text-emerald-500 transition-colors flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </form>
                @endif
                @endforeach
            </div>
        </div>
        @endif

        {{-- Nav --}}
        <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-0.5">
            @php
            $navItems = [
                ['parent.dashboard',    'Dashboard',       'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                ['parent.student',      'My Ward',         'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                ['parent.documents',    'Documents',       'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                ['parent.results',      'Results',         'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                ['parent.attendance',   'Attendance',      'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
                ['parent.fees',         'Fees',            'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['parent.events',       'Events',          'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                ['parent.library',       'Library',          'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                ['parent.exeat',         'Exeat',            'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1'],
                ['parent.health',        'Health Records',   'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
                ['parent.notifications','Notifications',   'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
                ['parent.pta',          'PTA',             'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                ['parent.voting.index', 'Elections',       'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z'],
            ];
            @endphp

            @foreach($navItems as [$route, $label, $path])
            <a href="{{ route($route) }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors
                      {{ $r === $route || str_starts_with($r, str_replace('.index','',$route))
                           ? 'bg-emerald-500 text-white font-semibold'
                           : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 hover:text-gray-900 dark:text-white dark:hover:text-white font-medium' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $path }}"/>
                </svg>
                {{ $label }}
            </a>
            @endforeach
        </nav>

        {{-- User + logout --}}
        <div class="px-3 py-3 border-t border-gray-100 dark:border-slate-700/60 space-y-1">
            <div class="flex items-center gap-2.5 px-2 py-2">
                <div class="w-7 h-7 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-[11px] font-bold flex-shrink-0">
                    {{ strtoupper(substr($user->name,0,1)) }}
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-gray-900 dark:text-white truncate">{{ $user->name }}</p>
                    <p class="text-[10px] text-gray-400 dark:text-slate-500 capitalize">{{ $activeGuardian?->relationship ?? 'Guardian' }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('parent.logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium text-red-500 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Sign Out
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen=false"
         class="fixed inset-0 bg-black/50 z-30 lg:hidden"></div>

    {{-- ── MAIN ── --}}
    <div class="flex-1 flex flex-col lg:ml-60">

        {{-- Top bar --}}
        <header class="h-16 bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-700/60 flex items-center gap-4 px-6 sticky top-0 z-20 flex-shrink-0">
            <button @click="sidebarOpen=!sidebarOpen" class="lg:hidden text-slate-500 hover:text-slate-700">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="flex-1">
                <h1 class="text-sm font-bold text-slate-900 dark:text-white">@yield('page_title','Dashboard')</h1>
                @if($student)
                <p class="text-xs text-slate-400 dark:text-slate-500">Ward: <span class="font-semibold text-slate-600">{{ $student->full_name }}</span>
                @if($student->class) · {{ $student->class->name }} @endif</p>
                @endif
            </div>
            <div class="flex items-center gap-3">
                <button @click="darkMode = !darkMode; localStorage.setItem('parent-dark', darkMode)"
                        class="w-8 h-8 flex items-center justify-center rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 transition-colors">
                    <svg x-show="!darkMode" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                    <svg x-show="darkMode" x-cloak class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M17.657 17.657l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"/></svg>
                </button>
                <a href="{{ route('parent.notifications') }}"
                   class="w-8 h-8 flex items-center justify-center rounded-xl hover:bg-slate-100 text-slate-500 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                </a>
                <div class="w-8 h-8 rounded-full bg-emerald-500 flex items-center justify-center text-white font-bold text-xs">
                    {{ strtoupper(substr($user->name,0,1)) }}
                </div>
            </div>
        </header>

        {{-- Content --}}
        <main class="flex-1 overflow-y-auto p-6">
            @yield('content')
        </main>
        <div class="px-5 py-3 border-t border-gray-100 text-center flex-shrink-0">
            <p class="text-xs text-gray-400 dark:text-slate-500">
                Powered by <span class="font-semibold"><span style="color:#1B75BC">Wonda</span><span style="color:#F5821F">Tek</span></span>
            </p>
        </div>
    </div>
</div>

<script>if('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js').catch(()=>{});</script>
</body>
</html>
