@extends('layouts.app')
@section('page_title', 'Communication')
@section('breadcrumb', 'Communication')

@section('content')
@php
$audienceCfg = [
    'all'      => ['label' => 'Everyone', 'color' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-400'],
    'students' => ['label' => 'Students', 'color' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400'],
    'staff'    => ['label' => 'Staff',    'color' => 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-400'],
    'parents'  => ['label' => 'Parents',  'color' => 'bg-teal-100 text-teal-700 dark:bg-teal-500/15 dark:text-teal-400'],
    'alumni'   => ['label' => 'Alumni',   'color' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400'],
];
@endphp
<div class="space-y-5" x-data="{ tab: localStorage.getItem('comm_tab') || 'announcements' }">

    {{-- ── Header ── --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Communication</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Announcements &amp; bulk SMS to students, staff and parents</p>
        </div>
        <div class="flex gap-2">
            @can('send_announcements')
            <a href="{{ route('admin.communication.announcements.create') }}" class="btn-primary text-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                New Announcement
            </a>
            @endcan
            @can('send_sms')
            <a href="{{ route('admin.communication.sms-log') }}" class="btn-secondary text-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                SMS Log
            </a>
            @endcan
            @can('send_announcements')
            <a href="{{ route('admin.communication.email-templates') }}" class="btn-secondary text-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                Email Templates
            </a>
            @endcan
            @can('send_sms')
            <a href="{{ route('admin.communication.sms-templates') }}" class="btn-secondary text-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                SMS Templates
            </a>
            @endcan
        </div>
    </div>

    {{-- ── SMS Stats ── --}}
    @can('send_sms')
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route('admin.communication.sms-log') }}"
           class="card text-center py-4 hover:shadow-md transition-shadow block">
            <p class="text-2xl font-extrabold text-blue-600 dark:text-blue-400">{{ number_format($smsToday) }}</p>
            <p class="text-xs text-gray-500 mt-0.5 font-medium">SMS Today</p>
        </a>
        <a href="{{ route('admin.communication.sms-log') }}"
           class="card text-center py-4 hover:shadow-md transition-shadow block">
            <p class="text-2xl font-extrabold text-violet-600 dark:text-violet-400">{{ number_format($smsMonth) }}</p>
            <p class="text-xs text-gray-500 mt-0.5 font-medium">SMS This Month</p>
        </a>
        <a href="{{ route('admin.communication.sms-log') }}"
           class="card text-center py-4 hover:shadow-md transition-shadow block">
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format($smsSentMonth) }}</p>
            <p class="text-xs text-gray-500 mt-0.5 font-medium">Delivered</p>
            @if($smsDelivRate !== null)
            <p class="text-[10px] font-semibold mt-0.5 {{ $smsDelivRate >= 90 ? 'text-emerald-500' : ($smsDelivRate >= 70 ? 'text-amber-500' : 'text-red-500') }}">
                {{ $smsDelivRate }}% rate
            </p>
            @endif
        </a>
        <a href="{{ route('admin.communication.sms-log') }}"
           class="card text-center py-4 hover:shadow-md transition-shadow block">
            <p class="text-2xl font-extrabold {{ $smsFailMonth > 0 ? 'text-red-500' : 'text-gray-300 dark:text-gray-600' }}">
                {{ number_format($smsFailMonth) }}
            </p>
            <p class="text-xs text-gray-500 mt-0.5 font-medium">Failed</p>
            @if($smsFailMonth > 0)
            <p class="text-[10px] text-red-400 mt-0.5">Check SMS Log</p>
            @endif
        </a>
    </div>
    @endcan

    {{-- ── WhatsApp Stats ── --}}
    @if($waEnabled)
    @can('send_sms')
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
        <a href="{{ route('admin.communication.whatsapp-log') }}"
           class="card text-center py-4 hover:shadow-md transition-shadow block">
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format($waToday) }}</p>
            <p class="text-xs text-gray-500 mt-0.5 font-medium">WhatsApp Today</p>
        </a>
        <a href="{{ route('admin.communication.whatsapp-log') }}"
           class="card text-center py-4 hover:shadow-md transition-shadow block">
            <p class="text-2xl font-extrabold text-teal-600 dark:text-teal-400">{{ number_format($waMonth) }}</p>
            <p class="text-xs text-gray-500 mt-0.5 font-medium">WhatsApp This Month</p>
        </a>
        <a href="{{ route('admin.communication.whatsapp-log') }}"
           class="card text-center py-4 hover:shadow-md transition-shadow block">
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format($waSentMonth) }}</p>
            <p class="text-xs text-gray-500 mt-0.5 font-medium">Delivered This Month</p>
        </a>
    </div>
    @endcan
    @endif

    {{-- ── Tabs ── --}}
    <div class="card p-0 overflow-hidden">

        {{-- Tab bar --}}
        <div class="border-b border-gray-200 dark:border-gray-700 flex gap-1 px-3 pt-1 overflow-x-auto">
            <button @click="tab='announcements'; localStorage.setItem('comm_tab','announcements')"
                    :class="tab==='announcements'
                        ? 'border-b-2 border-primary-600 text-primary-600 dark:text-primary-400 dark:border-primary-400'
                        : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-200 border-b-2 border-transparent'"
                    class="px-4 py-3 text-sm font-medium transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                Announcements
                <span class="text-xs font-bold px-1.5 py-0.5 rounded-full bg-gray-100 dark:bg-white/10 text-gray-500 dark:text-gray-400">{{ $annStats['total'] }}</span>
            </button>
            @can('send_sms')
            <button @click="tab='sms'; localStorage.setItem('comm_tab','sms')"
                    :class="tab==='sms'
                        ? 'border-b-2 border-primary-600 text-primary-600 dark:text-primary-400 dark:border-primary-400'
                        : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-200 border-b-2 border-transparent'"
                    class="px-4 py-3 text-sm font-medium transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                Bulk SMS
            </button>
            @endcan
            @if($waEnabled)
            @can('send_sms')
            <button @click="tab='whatsapp'; localStorage.setItem('comm_tab','whatsapp')"
                    :class="tab==='whatsapp'
                        ? 'border-b-2 border-primary-600 text-primary-600 dark:text-primary-400 dark:border-primary-400'
                        : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-200 border-b-2 border-transparent'"
                    class="px-4 py-3 text-sm font-medium transition-colors flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.138.563 4.14 1.539 5.875L.055 23.448a.5.5 0 00.612.612l5.618-1.476A11.952 11.952 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 22c-1.897 0-3.67-.52-5.19-1.427l-.373-.222-3.863 1.015 1.029-3.752-.243-.386A9.953 9.953 0 012 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z"/></svg>
                WhatsApp
            </button>
            @endcan
            @endif
        </div>

        {{-- ── Announcements tab ── --}}
        <div x-show="tab==='announcements'" class="p-5">

            {{-- Mini stat chips --}}
            <div class="flex flex-wrap gap-2 mb-4">
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span>
                    {{ $annStats['active'] }} Active
                </span>
                @if($annStats['urgent'] > 0)
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    {{ $annStats['urgent'] }} Urgent
                </span>
                @endif
                @if($annStats['scheduled'] > 0)
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 inline-block"></span>
                    {{ $annStats['scheduled'] }} Scheduled
                </span>
                @endif
            </div>

            {{-- Recent list --}}
            <div class="space-y-2">
                @forelse($recentAnnouncements as $ann)
                @php
                    $now    = now();
                    $status = match(true) {
                        ($ann->expires_at && $ann->expires_at < $now)      => 'expired',
                        (!$ann->published_at || $ann->published_at > $now) => 'scheduled',
                        default                                             => 'active',
                    };
                    $sc = match($status) {
                        'active'    => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400',
                        'scheduled' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400',
                        default     => 'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-500',
                    };
                    $sl = ucfirst($status);
                    $ac = $audienceCfg[$ann->audience] ?? $audienceCfg['all'];
                @endphp
                <div class="flex items-center gap-3 px-3 py-3 rounded-xl border
                            {{ $ann->is_urgent
                                ? 'border-red-200 dark:border-red-500/20 bg-red-50/40 dark:bg-red-500/5 border-l-[3px] border-l-red-500'
                                : 'border-gray-100 dark:border-white/5 hover:bg-gray-50 dark:hover:bg-white/[0.02]' }}
                            transition-colors">

                    {{-- Icon --}}
                    <div class="flex-shrink-0">
                        @if($ann->is_urgent)
                        <div class="w-8 h-8 rounded-lg bg-red-100 dark:bg-red-500/20 flex items-center justify-center">
                            <svg class="w-4 h-4 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        </div>
                        @else
                        <div class="w-8 h-8 rounded-lg bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center">
                            <svg class="w-4 h-4 text-primary-500 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                        </div>
                        @endif
                    </div>

                    {{-- Body --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5 mb-0.5">
                            <span class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $ann->title }}</span>
                            @if($ann->is_urgent)
                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-red-100 text-red-600 dark:bg-red-500/15 dark:text-red-400 uppercase tracking-wider flex-shrink-0">Urgent</span>
                            @endif
                            <span class="text-[10px] font-medium px-2 py-0.5 rounded-full flex-shrink-0 {{ $sc }}">{{ $sl }}</span>
                            <span class="text-[10px] font-medium px-2 py-0.5 rounded-full flex-shrink-0 {{ $ac['color'] }}">{{ $ac['label'] }}</span>
                        </div>
                        <p class="text-[11px] text-gray-400 truncate">{{ Str::limit(strip_tags($ann->content), 90) }}</p>
                        <p class="text-[10px] text-gray-300 dark:text-gray-600 mt-0.5">
                            @if($status === 'scheduled') Scheduled @else Published @endif
                            {{ $ann->published_at?->format('d M, H:i') ?? '—' }}
                            · {{ $ann->createdBy?->name ?? '—' }}
                        </p>
                    </div>

                    {{-- Edit button --}}
                    @can('send_announcements')
                    <a href="{{ route('admin.communication.announcements.edit', $ann) }}"
                       class="flex-shrink-0 w-7 h-7 inline-flex items-center justify-center rounded-lg text-amber-600 bg-amber-50 border border-amber-200 hover:bg-amber-100 dark:text-amber-400 dark:bg-amber-500/10 dark:border-amber-500/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </a>
                    @endcan
                </div>
                @empty
                <div class="text-center py-10">
                    <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                    <p class="text-sm text-gray-400">No announcements yet.</p>
                    @can('send_announcements')
                    <a href="{{ route('admin.communication.announcements.create') }}" class="text-xs text-primary-600 dark:text-primary-400 hover:underline mt-1 inline-block">Create one →</a>
                    @endcan
                </div>
                @endforelse
            </div>

            {{-- Footer link --}}
            <div class="mt-4 pt-3 border-t border-gray-100 dark:border-white/5 flex items-center justify-between">
                <p class="text-xs text-gray-400">Showing latest {{ $recentAnnouncements->count() }} of {{ $annStats['total'] }}</p>
                <a href="{{ route('admin.communication.announcements.index') }}"
                   class="text-xs font-medium text-primary-600 dark:text-primary-400 hover:underline inline-flex items-center gap-1">
                    View all announcements
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>

        {{-- ── Bulk SMS tab ── --}}
        @can('send_sms')
        <div x-show="tab==='sms'" style="display:none"
             class="p-5">
            <form method="POST" action="{{ route('admin.communication.sms.bulk') }}"
                  class="space-y-5" x-data="smsSender()" @submit="submitting = true">
                @csrf

                {{-- Audience --}}
                <div>
                    <label class="form-label">Send To <span class="text-red-500">*</span></label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 mt-1">
                        @foreach([
                            'all_students' => ['All Students',           'blue'],
                            'all_parents'  => ['All Parents / Guardians','teal'],
                            'all_staff'    => ['All Staff',              'violet'],
                            'class'        => ['Specific Class',         'amber'],
                            'custom'       => ['Custom Numbers',         'gray'],
                        ] as $val => [$label, $color])
                        <label class="relative cursor-pointer">
                            <input type="radio" name="audience" value="{{ $val }}"
                                   x-model="audience" class="sr-only peer"
                                   {{ $val === 'all_students' ? 'checked' : '' }}>
                            <div class="flex items-center gap-2 px-3 py-2.5 rounded-xl border text-sm transition-colors
                                        border-gray-200 dark:border-white/10
                                        peer-checked:border-{{ $color }}-400 peer-checked:bg-{{ $color }}-50 dark:peer-checked:border-{{ $color }}-500 dark:peer-checked:bg-{{ $color }}-500/10
                                        hover:border-gray-300 dark:hover:border-white/20">
                                <span class="w-2 h-2 rounded-full bg-{{ $color }}-400 flex-shrink-0"></span>
                                <span class="font-medium text-gray-700 dark:text-gray-300 text-xs">{{ $label }}</span>
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- Class picker --}}
                <div x-show="audience === 'class'" style="display:none">
                    <label class="form-label">Select Class</label>
                    <select name="class_id" class="form-input w-full">
                        @foreach($classes as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Custom numbers --}}
                <div x-show="audience === 'custom'" style="display:none">
                    <label class="form-label">Phone Numbers</label>
                    <textarea name="phones" rows="3" class="form-input w-full font-mono"
                              placeholder="0244000001, 0244000002, …"></textarea>
                    <p class="text-xs text-gray-400 mt-1">Comma-separated numbers</p>
                </div>

                {{-- Message --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="form-label mb-0">Message <span class="text-red-500">*</span></label>
                        <div class="flex items-center gap-3 text-xs">
                            <span :class="charCount > 320 ? 'text-red-500 font-bold' : charCount > 160 ? 'text-amber-500' : 'text-gray-400'">
                                <span x-text="charCount"></span> / 320
                            </span>
                            <span class="px-2 py-0.5 rounded-full font-semibold text-[10px]"
                                  :class="smsCredits === 1 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400'">
                                <span x-text="smsCredits"></span> credit<span x-text="smsCredits > 1 ? 's' : ''"></span>
                            </span>
                        </div>
                    </div>
                    @if(isset($templates) && $templates->isNotEmpty())
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px">
                        <select @change="if($event.target.value) message = $event.target.value; $event.target.value = ''" class="form-input" style="width:auto;font-size:11px;flex:1">
                            <option value="">Load from template...</option>
                            @foreach($templates as $tpl)
                            <option value="{{ $tpl->body }}">{{ $tpl->name }} ({{ \App\Models\SmsTemplate::CATEGORIES[$tpl->category] ?? $tpl->category }})</option>
                            @endforeach
                        </select>
                        <a href="{{ route('admin.communication.sms-templates') }}" style="font-size:10px;font-weight:600;color:var(--primary);text-decoration:none;white-space:nowrap">Manage</a>
                    </div>
                    @endif
                    <textarea name="message" required rows="5" maxlength="320"
                              class="form-input w-full resize-none"
                              x-model="message"
                              placeholder="Type your message… (160 chars = 1 SMS credit, 320 = 2 credits)"></textarea>

                    {{-- Character progress bar --}}
                    <div class="h-1 bg-gray-100 dark:bg-gray-700 rounded-full mt-2 overflow-hidden">
                        <div class="h-full rounded-full transition-all"
                             :class="charCount > 160 ? 'bg-amber-400' : 'bg-emerald-500'"
                             :style="`width: ${Math.min(100, charCount / 3.2)}%`"></div>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-1">Standard SMS = 160 characters · under 160 = 1 credit per recipient</p>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <p class="text-xs text-gray-400" x-show="audience !== 'custom'">
                        Message will be sent to all matching active records.
                    </p>
                    <button type="submit"
                            class="btn-primary inline-flex items-center gap-2"
                            :disabled="submitting || charCount > 320 || charCount === 0">
                        <svg x-show="!submitting" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        <svg x-show="submitting" style="display:none" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                        <span x-text="submitting ? 'Sending…' : 'Send Bulk SMS'"></span>
                    </button>
                </div>
            </form>
        </div>
        @endcan

        {{-- ── WhatsApp tab ── --}}
        @if($waEnabled)
        @can('send_sms')
        <div x-show="tab==='whatsapp'" class="p-5" x-data="waSender()">
            @if(session('success') && str_contains(session('success'), 'WhatsApp'))
            <div class="mb-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400">
                {{ session('success') }}
            </div>
            @endif

            <form method="POST" action="{{ route('admin.communication.whatsapp.bulk') }}"
                  @submit.prevent="submitting=true; $el.submit()">
                @csrf
                <div class="space-y-4">

                    {{-- Audience --}}
                    <div>
                        <p class="form-label mb-2">Audience</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            @foreach(['all_parents' => 'All Parents', 'all_staff' => 'All Staff', 'class' => 'By Class', 'custom' => 'Custom Numbers'] as $val => $label)
                            <label class="relative flex items-center gap-2 p-3 rounded-xl border cursor-pointer transition-colors"
                                   :class="audience === '{{ $val }}' ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-900/20' : 'border-gray-200 dark:border-slate-700 hover:border-gray-300'">
                                <input type="radio" name="audience" value="{{ $val }}" x-model="audience" class="sr-only">
                                <span class="text-sm font-medium text-gray-800 dark:text-slate-200">{{ $label }}</span>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Class picker --}}
                    <div x-show="audience === 'class'" style="display:none">
                        <label class="form-label">Select Class</label>
                        <select name="class_id" class="form-input w-full">
                            @foreach($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Custom numbers --}}
                    <div x-show="audience === 'custom'" style="display:none">
                        <label class="form-label">Phone Numbers</label>
                        <textarea name="phones" rows="2" class="form-input w-full font-mono"
                                  placeholder="0244000001, 0244000002, …"></textarea>
                    </div>

                    {{-- Mode --}}
                    <div>
                        <p class="form-label mb-2">Message Mode</p>
                        <div class="flex gap-3">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="mode" value="template" x-model="mode">
                                <span class="text-sm text-gray-700 dark:text-slate-300">Template <span class="text-xs text-gray-400">(business-initiated)</span></span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="mode" value="text" x-model="mode">
                                <span class="text-sm text-gray-700 dark:text-slate-300">Free text <span class="text-xs text-gray-400">(24h window only)</span></span>
                            </label>
                        </div>
                    </div>

                    {{-- Template name --}}
                    <div x-show="mode === 'template'">
                        <label class="form-label">Template Name *</label>
                        <input type="text" name="template_name" maxlength="100"
                               placeholder="e.g. school_announcement"
                               class="form-input w-full">
                        <p class="text-xs text-gray-400 mt-1">Must match an approved template in your WhatsApp Business account.</p>
                    </div>

                    {{-- Free text --}}
                    <div x-show="mode === 'text'">
                        <label class="form-label">Message *</label>
                        <textarea name="message" rows="4" maxlength="1024"
                                  class="form-input w-full resize-none"
                                  placeholder="Your message…"></textarea>
                        <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">
                            Free-text works only when the recipient messaged you within the last 24 hours. Use a template for outbound campaigns.
                        </p>
                    </div>

                    <div class="flex items-center justify-end pt-1">
                        <button type="submit"
                                class="btn-primary inline-flex items-center gap-2"
                                :disabled="submitting">
                            <svg x-show="!submitting" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.138.563 4.14 1.539 5.875L.055 23.448a.5.5 0 00.612.612l5.618-1.476A11.952 11.952 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 22c-1.897 0-3.67-.52-5.19-1.427l-.373-.222-3.863 1.015 1.029-3.752-.243-.386A9.953 9.953 0 012 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z"/></svg>
                            <svg x-show="submitting" style="display:none" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                            <span x-text="submitting ? 'Sending…' : 'Send WhatsApp'"></span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
        @endcan
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
function smsSender() {
    return {
        audience:   'all_students',
        message:    '',
        submitting: false,
        get charCount()  { return this.message.length; },
        get smsCredits() { return this.charCount <= 160 ? 1 : 2; },
    };
}
function waSender() {
    return {
        audience:   'all_parents',
        mode:       'template',
        submitting: false,
    };
}
</script>
@endpush
