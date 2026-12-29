<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#047857">
    <title>@yield('title') — {{ $school->name }} Alumni</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    @include('alumni._styles')
    <style>
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;height:48px;border-radius:12px;background:var(--ap-brand);color:#fff;font-weight:700;font-size:15px;border:0;cursor:pointer;box-shadow:0 8px 20px -10px rgba(4,120,87,.8);transition:background .12s;font-family:inherit}
        .btn:hover{background:#065f46}
        .btn:disabled{opacity:.6;cursor:wait}
        .ap-auth-side{background:radial-gradient(900px 500px at 110% -10%,rgba(255,255,255,.16),transparent 60%),linear-gradient(150deg,#064e3b 0%,#047857 55%,#0d9488 100%)}
        .ap-auth-ring{position:absolute;border-radius:50%;border:56px solid rgba(255,255,255,.05)}
    </style>
</head>
<body class="ap">
<div class="min-h-screen grid lg:grid-cols-[1fr_minmax(0,560px)]">
    {{-- Brand panel (large screens) --}}
    <aside class="ap-auth-side relative overflow-hidden hidden lg:flex flex-col justify-between p-12 text-white">
        <span class="ap-auth-ring" style="width:420px;height:420px;right:-140px;bottom:-160px"></span>
        <span class="ap-auth-ring" style="width:260px;height:260px;left:-120px;top:120px;border-width:40px"></span>
        <div class="relative flex items-center gap-3">
            @if($school->logo_url)
            <img src="{{ $school->logo_url }}" alt="" class="w-12 h-12 rounded-2xl object-cover bg-white">
            @else
            <span class="w-12 h-12 rounded-2xl bg-white/15 border border-white/20 flex items-center justify-center text-xl font-black">{{ strtoupper(substr($school->name, 0, 1)) }}</span>
            @endif
            <div>
                <p class="font-extrabold leading-tight">{{ $school->name }}</p>
                <p class="text-xs font-semibold text-emerald-200 tracking-wide">Alumni Portal</p>
            </div>
        </div>
        <div class="relative max-w-md">
            <p class="text-xs font-extrabold uppercase tracking-[.12em] text-emerald-200">Once a student, always family</p>
            <h2 class="text-4xl font-black tracking-tight leading-[1.1] mt-3">Stay connected to your school and your classmates.</h2>
            <ul class="mt-8 flex flex-col gap-4 text-[15px] text-emerald-50">
                @foreach([
                    ['M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z', 'Find your year group and old friends'],
                    ['M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z', 'Mentor students who sit where you sat'],
                    ['M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z', 'Pay dues and give to school projects'],
                ] as [$ic, $txt])
                <li class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-white/10 border border-white/10 flex items-center justify-center"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ic }}"/></svg></span>
                    {{ $txt }}
                </li>
                @endforeach
            </ul>
        </div>
        <p class="relative text-xs text-emerald-200/80">&copy; {{ date('Y') }} {{ $school->name }}</p>
    </aside>

    {{-- Form --}}
    <main class="flex flex-col justify-center px-4 py-10 sm:px-10">
        <div class="w-full max-w-[420px] mx-auto">
            <div class="lg:hidden text-center mb-7">
                @if($school->logo_url)
                <img src="{{ $school->logo_url }}" alt="" class="w-14 h-14 rounded-2xl object-cover mx-auto mb-3">
                @else
                <div class="ap-mark mx-auto mb-3" style="width:56px;height:56px;border-radius:16px;font-size:22px">{{ strtoupper(substr($school->name, 0, 1)) }}</div>
                @endif
                <p class="text-sm font-semibold text-slate-500">{{ $school->name }}</p>
                <h1 class="text-xl font-black text-slate-900">Alumni Portal</h1>
            </div>

            <div class="ap-card" style="padding:28px;border-radius:22px">
                @foreach(['success' => 'ok', 'warning' => 'warn', 'error' => 'bad', 'info' => 'info'] as $key => $tone)
                    @if(session($key))
                    <div class="ap-flash ap-flash-{{ $tone }} mb-5"><span>{{ session($key) }}</span></div>
                    @endif
                @endforeach

                @yield('content')
            </div>

            <p class="text-center text-xs text-slate-400 mt-6 lg:hidden">&copy; {{ date('Y') }} {{ $school->name }}</p>
        </div>
    </main>
</div>
</body>
</html>
