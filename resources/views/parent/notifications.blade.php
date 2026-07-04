@extends('parent.layout')
@section('page_title', 'Notifications')

@section('content')
<div class="space-y-5 max-w-3xl">

    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">Notifications</h1>
        <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">School announcements and updates about your ward</p>
    </div>

    @if($notifications->count())
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-100 dark:border-slate-700/60 overflow-hidden shadow-sm divide-y divide-gray-50 dark:divide-slate-700/50">
        @foreach($notifications as $n)
        <div class="px-5 py-4 hover:bg-gray-50 dark:hover:bg-slate-700/50/50 transition-colors">
            <div class="flex items-start justify-between gap-3">
                <div class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center flex-shrink-0 mt-0.5">
                    <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $n->title }}</p>
                    <p class="text-sm text-gray-500 dark:text-slate-400 mt-1 leading-relaxed">{{ $n->content }}</p>
                    <p class="text-[10px] text-gray-300 mt-2">{{ $n->published_at->format('d M Y, g:i A') }} · {{ $n->published_at->diffForHumans() }}</p>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="flex justify-center">
        {{ $notifications->links() }}
    </div>
    @else
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-100 dark:border-slate-700/60 px-6 py-16 text-center shadow-sm">
        <svg class="w-10 h-10 text-gray-200 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        <p class="text-sm font-semibold text-gray-400 dark:text-slate-500">No notifications yet</p>
        <p class="text-xs text-gray-300 mt-1">You'll be notified when there are updates about your ward</p>
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
function openContactModal() {
    document.getElementById('contactModal').classList.remove('hidden');
}
function closeContactModal() {
    document.getElementById('contactModal').classList.add('hidden');
}
</script>
@endpush
