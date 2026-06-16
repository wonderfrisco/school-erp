@extends('layouts.app')
@section('page_title', 'Announcements')
@section('breadcrumb', 'Announcements')

@section('content')
@php
$audienceCfg = [
    'all'      => ['label' => 'Everyone',  'color' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-400'],
    'students' => ['label' => 'Students',  'color' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400'],
    'staff'    => ['label' => 'Staff',     'color' => 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-400'],
    'parents'  => ['label' => 'Parents',   'color' => 'bg-teal-100 text-teal-700 dark:bg-teal-500/15 dark:text-teal-400'],
    'alumni'   => ['label' => 'Alumni',    'color' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400'],
];
$statusCfg = [
    'active'    => ['label' => 'Active',    'color' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400', 'dot' => 'bg-emerald-500'],
    'scheduled' => ['label' => 'Scheduled', 'color' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400',   'dot' => 'bg-amber-500'],
    'expired'   => ['label' => 'Expired',   'color' => 'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-500',            'dot' => 'bg-gray-400'],
    'draft'     => ['label' => 'Draft',     'color' => 'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-500',            'dot' => 'bg-gray-400'],
];
@endphp

<div class="space-y-5">

    {{-- ── Header ── --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Announcements</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Publish notices to students, staff or parents</p>
        </div>
        @can('send_announcements')
        <a href="{{ route('admin.communication.announcements.create') }}"
           class="btn-primary text-sm inline-flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            New Announcement
        </a>
        @endcan
    </div>

    {{-- ── Stat chips ── --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.communication.announcements.index') }}"
           class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors
                  {{ !request()->hasAny(['status','audience','q'])
                        ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900 border-gray-900 dark:border-white'
                        : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-white/10 hover:border-gray-400' }}">
            All <span class="opacity-60">{{ $stats['total'] }}</span>
        </a>
        @foreach([
            ['status' => 'active',    'label' => 'Active',    'count' => $stats['active'],    'dot' => 'bg-emerald-500'],
            ['status' => 'urgent',    'label' => 'Urgent',    'count' => $stats['urgent'],    'dot' => 'bg-red-500'],
            ['status' => 'scheduled', 'label' => 'Scheduled', 'count' => $stats['scheduled'], 'dot' => 'bg-amber-500'],
            ['status' => 'expired',   'label' => 'Expired',   'count' => $stats['expired'],   'dot' => 'bg-gray-400'],
        ] as $chip)
        <a href="{{ request()->fullUrlWithQuery(['status' => $chip['status'], 'q' => '', 'audience' => '']) }}"
           class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors
                  {{ request('status') === $chip['status']
                        ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900 border-gray-900 dark:border-white'
                        : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-white/10 hover:border-gray-400' }}">
            <span class="w-1.5 h-1.5 rounded-full {{ $chip['dot'] }} inline-block"></span>
            {{ $chip['label'] }} <span class="opacity-60">{{ $chip['count'] }}</span>
        </a>
        @endforeach
    </div>

    {{-- ── Filters ── --}}
    <form method="GET" action="{{ route('admin.communication.announcements.index') }}"
          id="annFilterForm"
          class="flex flex-wrap gap-2 items-center">

        <div class="relative flex-1 min-w-48">
            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Search title or content…"
                   class="form-input pl-9 h-9 text-sm py-1.5 w-full">
        </div>

        <select name="audience" class="form-input h-9 text-sm py-1.5 w-36"
                onchange="document.getElementById('annFilterForm').submit()">
            <option value="all">All Audiences</option>
            @foreach(['students' => 'Students', 'staff' => 'Staff', 'parents' => 'Parents', 'alumni' => 'Alumni'] as $val => $label)
            <option value="{{ $val }}" {{ request('audience') === $val ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn-secondary h-9 text-sm px-4">Filter</button>

        @if(request()->hasAny(['q','status','audience']))
        <a href="{{ route('admin.communication.announcements.index') }}"
           class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 flex items-center gap-1">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            Clear
        </a>
        @endif

        <span class="ml-auto text-xs text-gray-400">
            {{ $announcements->total() }} result{{ $announcements->total() != 1 ? 's' : '' }}
        </span>
    </form>

    {{-- ── List ── --}}
    <div class="card p-0 overflow-hidden divide-y divide-gray-100 dark:divide-white/5">
        @forelse($announcements as $ann)
        @php
            $now     = now();
            $status  = match(true) {
                ($ann->expires_at && $ann->expires_at < $now)   => 'expired',
                (!$ann->published_at || $ann->published_at > $now) => 'scheduled',
                default                                           => 'active',
            };
            $sc  = $statusCfg[$status]  ?? $statusCfg['draft'];
            $ac  = $audienceCfg[$ann->audience] ?? $audienceCfg['all'];

            // Expiry countdown
            $expiryNote = null;
            if ($ann->expires_at && $ann->expires_at > $now) {
                $days = (int) $now->diffInDays($ann->expires_at);
                $expiryNote = $days === 0 ? 'Expires today'
                            : ($days === 1 ? 'Expires tomorrow'
                            : "Expires in {$days} days");
            }
        @endphp

        <div class="flex items-start gap-4 px-5 py-4
                    hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors
                    {{ $ann->is_urgent ? 'border-l-[3px] border-l-red-500' : '' }}">

            {{-- Icon --}}
            <div class="flex-shrink-0 mt-0.5">
                @if($ann->is_urgent)
                <div class="w-9 h-9 rounded-xl bg-red-100 dark:bg-red-500/20 flex items-center justify-center">
                    <svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                </div>
                @else
                <div class="w-9 h-9 rounded-xl bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center">
                    <svg class="w-5 h-5 text-primary-500 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                    </svg>
                </div>
                @endif
            </div>

            {{-- Body --}}
            <div class="flex-1 min-w-0">
                {{-- Title + badges --}}
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $ann->title }}</p>

                    @if($ann->is_urgent)
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-red-100 text-red-600 dark:bg-red-500/15 dark:text-red-400 uppercase tracking-wider">
                        Urgent
                    </span>
                    @endif

                    {{-- Status --}}
                    <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full {{ $sc['color'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $sc['dot'] }} inline-block"></span>
                        {{ $sc['label'] }}
                    </span>

                    {{-- Audience --}}
                    <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $ac['color'] }}">
                        {{ $ac['label'] }}
                    </span>

                    {{-- Delivery channels --}}
                    @if($ann->send_sms)
                    <span class="inline-flex items-center gap-1 text-[10px] font-medium px-1.5 py-0.5 rounded bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-400">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        SMS
                    </span>
                    @endif
                    @if($ann->send_email)
                    <span class="inline-flex items-center gap-1 text-[10px] font-medium px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-400">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        Email
                    </span>
                    @endif
                </div>

                {{-- Preview --}}
                <p class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2 mb-1.5">
                    {{ Str::limit(strip_tags($ann->content), 160) }}
                </p>

                {{-- Meta --}}
                <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px] text-gray-400">
                    @if($status === 'scheduled')
                    <span class="text-amber-500 font-medium flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Scheduled {{ $ann->published_at?->format('d M Y, H:i') }}
                    </span>
                    @else
                    <span>Published {{ $ann->published_at?->format('d M Y, H:i') ?? '—' }}</span>
                    @endif

                    @if($ann->createdBy)
                    <span class="flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        {{ $ann->createdBy->name }}
                    </span>
                    @endif

                    @if($expiryNote)
                    <span class="flex items-center gap-1 {{ str_contains($expiryNote, 'today') || str_contains($expiryNote, 'tomorrow') ? 'text-orange-500 font-medium' : '' }}">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ $expiryNote }}
                    </span>
                    @elseif($ann->expires_at && $ann->expires_at < now())
                    <span class="text-gray-300 dark:text-gray-600">Expired {{ $ann->expires_at->format('d M Y') }}</span>
                    @endif
                </div>
            </div>

            {{-- Actions --}}
            @can('send_announcements')
            <div class="flex items-center gap-1 flex-shrink-0">
                {{-- Edit --}}
                <a href="{{ route('admin.communication.announcements.edit', $ann) }}"
                   title="Edit"
                   class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-amber-600 bg-amber-50 border border-amber-200 hover:bg-amber-100 dark:text-amber-400 dark:bg-amber-500/10 dark:border-amber-500/20 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </a>

                {{-- Duplicate --}}
                <form method="POST" action="{{ route('admin.communication.announcements.duplicate', $ann) }}">
                    @csrf
                    <button type="submit" title="Duplicate"
                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-sky-600 bg-sky-50 border border-sky-200 hover:bg-sky-100 dark:text-sky-400 dark:bg-sky-500/10 dark:border-sky-500/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    </button>
                </form>

                {{-- Delete --}}
                <form method="POST" action="{{ route('admin.communication.announcements.destroy', $ann) }}">
                    @csrf @method('DELETE')
                    <button type="button" title="Delete"
                            onclick="swalSubmit(this,'Delete Announcement','Delete &ldquo;{{ addslashes($ann->title) }}&rdquo;? This cannot be undone.','Delete')"
                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-red-500 bg-red-50 border border-red-200 hover:bg-red-100 dark:text-red-400 dark:bg-red-500/10 dark:border-red-500/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </form>
            </div>
            @endcan
        </div>
        @empty
        <div class="px-5 py-16 text-center">
            <div class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-white/5 flex items-center justify-center mx-auto mb-3">
                <svg class="w-7 h-7 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
            </div>
            <p class="text-sm font-medium text-gray-400 dark:text-gray-500">No announcements found</p>
            @if(request()->hasAny(['q','status','audience']))
            <a href="{{ route('admin.communication.announcements.index') }}"
               class="mt-2 text-xs text-primary-600 dark:text-primary-400 hover:underline inline-block">Clear filters</a>
            @else
            @can('send_announcements')
            <a href="{{ route('admin.communication.announcements.create') }}"
               class="mt-2 text-xs text-primary-600 dark:text-primary-400 hover:underline inline-block">Create your first announcement →</a>
            @endcan
            @endif
        </div>
        @endforelse
    </div>

    @if($announcements->hasPages())
    <div class="flex items-center justify-between">
        <p class="text-xs text-gray-400">
            Showing {{ $announcements->firstItem() }}–{{ $announcements->lastItem() }} of {{ $announcements->total() }}
        </p>
        {{ $announcements->withQueryString()->links() }}
    </div>
    @endif

</div>
@endsection
