<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#059669">
    <title>@yield('title') — {{ $school->name }} Alumni</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
        .field { width: 100%; height: 44px; padding: 0 14px; border: 1.5px solid #e2e8f0; border-radius: 12px; font-size: 14px; outline: none; background: #fff; }
        .field:focus { border-color: #059669; box-shadow: 0 0 0 4px rgba(5,150,105,.1); }
        .field.is-error { border-color: #ef4444; background: #fef2f2; }
        .btn { width: 100%; height: 46px; border-radius: 12px; background: #059669; color: #fff; font-weight: 600; font-size: 14px; }
        .btn:hover { background: #047857; }
        .btn:disabled { opacity: .6; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-emerald-50 via-white to-teal-50 flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            @if($school->logo_url)
            <img src="{{ $school->logo_url }}" alt="" class="w-14 h-14 rounded-2xl object-cover mx-auto mb-3">
            @else
            <div class="w-14 h-14 rounded-2xl bg-emerald-600 text-white flex items-center justify-center mx-auto mb-3 text-xl font-black">
                {{ strtoupper(substr($school->name, 0, 1)) }}
            </div>
            @endif
            <p class="text-sm font-semibold text-slate-500">{{ $school->name }}</p>
            <h1 class="text-xl font-black text-slate-900">Alumni Portal</h1>
        </div>

        <div class="bg-white rounded-2xl shadow-xl shadow-emerald-900/5 border border-slate-100 p-6">
            @foreach(['success' => 'emerald', 'warning' => 'amber', 'error' => 'red', 'info' => 'sky'] as $key => $color)
                @if(session($key))
                <div class="mb-4 rounded-xl border border-{{ $color }}-200 bg-{{ $color }}-50 px-4 py-3 text-sm text-{{ $color }}-800">{{ session($key) }}</div>
                @endif
            @endforeach

            @yield('content')
        </div>

        <p class="text-center text-xs text-slate-400 mt-6">&copy; {{ date('Y') }} {{ $school->name }}</p>
    </div>
</body>
</html>
