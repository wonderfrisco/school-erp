<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Check-Out — {{ $school->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
<div class="max-w-lg w-full">

    <div class="text-center mb-6">
        <h1 class="text-xl font-bold text-gray-900">{{ $school->name }}</h1>
        <p class="text-sm text-gray-500">Visitor Check-Out</p>
    </div>

    @if(session('error'))
    <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700 text-center">{{ session('error') }}</div>
    @endif
    @if(session('success'))
    <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-sm text-emerald-700 text-center">{{ session('success') }}</div>
    @endif

    <div class="bg-white rounded-2xl shadow-lg p-6">
        <form method="POST" action="{{ route('kiosk.visitors.checkout', $school->slug) }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Badge Code or Phone Number</label>
                <input type="text" name="identifier" required autofocus
                    class="w-full border border-gray-300 rounded-xl px-4 py-3 text-base focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <button type="submit" class="w-full bg-emerald-600 text-white font-semibold rounded-xl py-3 text-base hover:bg-emerald-700">
                Check Out
            </button>
        </form>
        <div class="text-center mt-4">
            <a href="{{ route('kiosk.visitors.show', $school->slug) }}" class="text-sm text-gray-500 underline">Back to sign-in</a>
        </div>
    </div>
</div>
</body>
</html>
