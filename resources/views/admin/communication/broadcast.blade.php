@extends('layouts.app')
@section('page_title','Broadcast Message')

@section('content')
<div class="space-y-6 max-w-2xl">
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">Broadcast Message</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Send SMS, email or in-app notification to parents</p>
    </div>

    @if(session('success'))
    <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-emerald-700 dark:text-emerald-400 px-4 py-3 rounded-xl text-sm flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('success') }}
    </div>
    @endif

    <form method="POST" action="{{ route('admin.communication.broadcast.send') }}" class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-white/5 rounded-2xl p-6 space-y-5 shadow-sm">
        @csrf

        <div>
            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Subject / Title <span class="text-red-500">*</span></label>
            <input type="text" name="subject" value="{{ old('subject') }}" required maxlength="150"
                   class="w-full px-4 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400"
                   placeholder="e.g. School reopens Monday 6th January">
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Message <span class="text-red-500">*</span></label>
            <textarea name="message" required maxlength="1000" rows="4"
                      class="w-full px-4 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400 resize-none"
                      placeholder="Your message to parents...">{{ old('message') }}</textarea>
            <p class="text-xs text-gray-400 mt-1">Max 1000 characters. SMS will include parent name prefix automatically.</p>
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Send Via <span class="text-red-500">*</span></label>
            <div class="flex flex-wrap gap-3">
                @foreach(['sms'=>'SMS','email'=>'Email','in_app'=>'In-App Notification'] as $val=>$label)
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="channels[]" value="{{ $val }}" class="accent-emerald-600 w-4 h-4">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $label }}</span>
                </label>
                @endforeach
            </div>
        </div>

        <div x-data="{ audience: 'all' }">
            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Audience <span class="text-red-500">*</span></label>
            <div class="flex flex-wrap gap-3 mb-3">
                @foreach(['all'=>'All Students','admitted'=>'Admitted Only','class'=>'Specific Class'] as $val=>$label)
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="audience" value="{{ $val }}" x-model="audience"
                           {{ old('audience','all') === $val ? 'checked' : '' }} class="accent-emerald-600 w-4 h-4">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $label }}</span>
                </label>
                @endforeach
            </div>
            <div x-show="audience === 'class'" x-cloak>
                <select name="class_id" class="px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    <option value="">Select class…</option>
                    @foreach($classes as $cls)
                    <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-xl px-4 py-3">
            <p class="text-xs text-amber-700 dark:text-amber-400 font-medium">
                ⚠ This will send to Parent 1 of each selected student. SMS charges apply. Review carefully before sending.
            </p>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.communication.announcements.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                Send Broadcast
            </button>
        </div>
    </form>
</div>
@endsection
