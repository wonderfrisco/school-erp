<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checked In — {{ $school->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
<div class="max-w-lg w-full">
    <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
        <div class="bg-emerald-600 p-6 text-white text-center">
            <svg class="w-16 h-16 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            <h1 class="text-2xl font-bold">You're Checked In</h1>
            <p class="text-emerald-100 mt-1">Welcome, {{ $visitor->visitor_name }}</p>
        </div>
        <div class="p-6 space-y-3">
            <div class="flex justify-between py-2 border-b border-gray-100">
                <span class="text-sm text-gray-500">Badge Code</span>
                <span class="text-sm font-mono font-semibold">{{ $visitor->badge_code }}</span>
            </div>
            <div class="flex justify-between py-2 border-b border-gray-100">
                <span class="text-sm text-gray-500">Host</span>
                <span class="text-sm font-semibold">{{ $visitor->host?->full_name ?? 'General Visit' }}</span>
            </div>
            <div class="flex justify-between py-2">
                <span class="text-sm text-gray-500">Checked In</span>
                <span class="text-sm font-semibold">{{ $visitor->checked_in_at->format('d M Y, H:i') }}</span>
            </div>
            <p class="text-xs text-gray-400 text-center mt-4">
                Please show your badge code at reception when you leave, or use the check-out kiosk.
            </p>
            <a href="{{ route('kiosk.visitors.show', $school->slug) }}" class="block text-center w-full bg-gray-100 text-gray-600 font-semibold rounded-xl py-3 mt-4">
                Done
            </a>
        </div>
    </div>
</div>
</body>
</html>
