<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Sign-In — {{ $school->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
<div class="max-w-lg w-full">

    <div class="text-center mb-6">
        @if($school->logo)
        <img src="{{ Storage::disk('public')->url($school->logo) }}" alt="logo" class="w-16 h-16 mx-auto mb-2 rounded-full object-cover">
        @endif
        <h1 class="text-xl font-bold text-gray-900">{{ $school->name }}</h1>
        <p class="text-sm text-gray-500">Visitor Sign-In</p>
    </div>

    @if(session('error'))
    <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700 text-center">{{ session('error') }}</div>
    @endif

    @if($errors->any())
    <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700">
        <ul class="list-disc list-inside">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
    @endif

    <div class="bg-white rounded-2xl shadow-lg p-6" x-data="visitorForm()">
        <form method="POST" action="{{ route('kiosk.visitors.store', $school->slug) }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                <input type="text" name="visitor_name" value="{{ old('visitor_name') }}" required
                    class="w-full border border-gray-300 rounded-xl px-4 py-3 text-base focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                <input type="text" name="phone" value="{{ old('phone') }}" required
                    class="w-full border border-gray-300 rounded-xl px-4 py-3 text-base focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ID Number <span class="text-gray-400">(optional)</span></label>
                <input type="text" name="id_number" value="{{ old('id_number') }}"
                    class="w-full border border-gray-300 rounded-xl px-4 py-3 text-base focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>

            <div class="relative">
                <label class="block text-sm font-medium text-gray-700 mb-1">Who are you here to see? <span class="text-gray-400">(optional)</span></label>
                <input type="text" x-model="query" @input.debounce.300ms="search()" @focus="open = true"
                    placeholder="Search staff by name..."
                    class="w-full border border-gray-300 rounded-xl px-4 py-3 text-base focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                <input type="hidden" name="host_staff_id" x-model="hostId">

                <div x-show="open && results.length" @click.outside="open = false"
                    class="absolute z-10 w-full mt-1 bg-white border border-gray-200 rounded-xl shadow-lg max-h-56 overflow-y-auto">
                    <template x-for="staff in results" :key="staff.id">
                        <div @click="select(staff)" class="px-4 py-3 hover:bg-emerald-50 cursor-pointer border-b border-gray-100 last:border-0">
                            <p class="text-sm font-semibold text-gray-900" x-text="staff.name"></p>
                            <p class="text-xs text-gray-400" x-text="staff.department || staff.staff_number"></p>
                        </div>
                    </template>
                </div>

                <p x-show="hostId" class="text-xs text-emerald-600 mt-1">
                    Selected: <span x-text="selectedName"></span>
                    <button type="button" @click="clearHost()" class="text-gray-400 ml-1 underline">clear</button>
                </p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Purpose of Visit</label>
                <textarea name="purpose" required rows="3"
                    class="w-full border border-gray-300 rounded-xl px-4 py-3 text-base focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">{{ old('purpose') }}</textarea>
            </div>

            <button type="submit" class="w-full bg-emerald-600 text-white font-semibold rounded-xl py-3 text-base hover:bg-emerald-700">
                Sign In
            </button>
        </form>

        <div class="text-center mt-4">
            <a href="{{ route('kiosk.visitors.checkout-form', $school->slug) }}" class="text-sm text-gray-500 underline">
                Already signed in? Check out here
            </a>
        </div>
    </div>
</div>

<script>
function visitorForm() {
    return {
        query: '', results: [], open: false, hostId: '', selectedName: '',
        search() {
            if (!this.query) { this.results = []; return; }
            fetch(`{{ route('kiosk.visitors.search-host-staff', $school->slug) }}?q=${encodeURIComponent(this.query)}`)
                .then(r => r.json())
                .then(data => { this.results = data; this.open = true; });
        },
        select(staff) {
            this.hostId = staff.id;
            this.selectedName = staff.name;
            this.query = staff.name;
            this.open = false;
        },
        clearHost() {
            this.hostId = '';
            this.selectedName = '';
            this.query = '';
        },
    };
}
</script>
</body>
</html>
