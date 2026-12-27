@extends('student.layout')
@section('page_title', 'Alumni Mentors')

@section('content')
@php $box = 'bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 p-5'; @endphp
<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Alumni Mentors</h1>
        <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Old students of your school who have offered to help with careers and further studies. Every mentor has been checked by the school.</p>
    </div>

    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-500/30 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300">{{ session('success') }}</div>
    @endif
    @if($errors->any())
    <div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-500/30 px-4 py-3 text-sm text-red-700 dark:text-red-300">{{ $errors->first() }}</div>
    @endif

    @if($mine->isNotEmpty())
    <div class="{{ $box }}">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-3">My requests</h2>
        @foreach($mine as $q)
        @php $contact = $q->status === 'accepted' && $q->mentor ? $service->sharedContact($q->mentor) : null; @endphp
        <div class="py-3 {{ !$loop->last ? 'border-b border-gray-50 dark:border-slate-700/60' : '' }}">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $q->mentor?->alumni?->full_name }} <span class="text-xs font-normal text-gray-400">· {{ $q->topic }}</span></p>
                    <p class="text-xs font-semibold {{ $q->status === 'accepted' ? 'text-emerald-600' : ($q->status === 'pending' ? 'text-amber-600' : 'text-gray-400') }}">{{ $q->statusLabel() }}</p>
                </div>
                @if(in_array($q->status, \App\Models\MentorshipRequest::OPEN_STATUSES, true))
                <form method="POST" action="{{ route('student.mentors.cancel', $q) }}" onsubmit="return confirm('{{ $q->status === 'pending' ? 'Cancel this request?' : 'End this mentorship?' }}')">@csrf
                    <button class="text-xs text-gray-500 hover:text-red-600">{{ $q->status === 'pending' ? 'Cancel' : 'End' }}</button>
                </form>
                @endif
            </div>
            @if($q->mentor_reply)<p class="text-sm text-gray-600 dark:text-slate-300 mt-1 italic">“{{ $q->mentor_reply }}”</p>@endif
            @if($contact && ($contact['phone'] || $contact['email']))
            <div class="mt-2 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 px-3 py-2 text-sm text-emerald-800 dark:text-emerald-300">
                Reach your mentor:
                @if($contact['email'])<a href="mailto:{{ $contact['email'] }}" class="font-semibold underline">{{ $contact['email'] }}</a>@endif
                @if($contact['phone'])@if($contact['email']) · @endif<span class="font-semibold">{{ $contact['phone'] }}</span>@endif
                <p class="text-[11px] opacity-80 mt-0.5">Meet in public or online, and tell a parent or teacher before you meet anyone.</p>
            </div>
            @endif
        </div>
        @endforeach
    </div>
    @endif

    <form method="GET" class="flex gap-2 items-center">
        <select name="field" onchange="this.form.submit()" class="h-10 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 text-sm text-gray-700 dark:text-slate-200">
            <option value="">All fields</option>
            @foreach($fields as $f)<option value="{{ $f }}" @selected($field === $f)>{{ $f }}</option>@endforeach
        </select>
    </form>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($mentors as $m)
        @php $full = $m->active_count >= $m->max_mentees; $asked = in_array($m->id, $openIds, true); @endphp
        <div class="{{ $box }} flex flex-col" x-data="{ ask: false }">
            <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $m->alumni?->full_name }}</p>
            <p class="text-xs text-gray-400">Class of {{ $m->alumni?->graduation_year }}@if($m->alumni?->job_title) · {{ $m->alumni->job_title }}@endif @if($m->alumni?->employer) at {{ $m->alumni->employer }}@endif</p>
            <p class="text-sm text-gray-700 dark:text-slate-200 mt-2">{{ $m->headline }}</p>
            @if($m->about)<p class="text-xs text-gray-500 dark:text-slate-400 mt-1 line-clamp-3">{{ $m->about }}</p>@endif
            <div class="flex flex-wrap gap-1 mt-2">
                @foreach($m->fields ?? [] as $f)<span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300">{{ $f }}</span>@endforeach
            </div>
            <div class="mt-auto pt-3">
                @if($asked)
                <p class="text-xs font-semibold text-amber-600">You have a request with this mentor.</p>
                @elseif($full)
                <p class="text-xs text-gray-400">Not taking new students right now.</p>
                @else
                <button type="button" @click="ask = !ask" class="text-sm font-semibold text-emerald-600 hover:underline" x-show="!ask">Ask for mentoring →</button>
                <form method="POST" action="{{ route('student.mentors.request', $m) }}" x-show="ask" x-cloak class="space-y-2">
                    @csrf
                    <select name="topic" required class="w-full h-10 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 text-sm">
                        @foreach($m->fields ?? [] as $f)<option value="{{ $f }}">{{ $f }}</option>@endforeach
                        <option value="University / further studies">University / further studies</option>
                        <option value="General career advice">General career advice</option>
                    </select>
                    <textarea name="message" rows="3" required minlength="20" maxlength="1000" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm" placeholder="Introduce yourself and say what you would like help with"></textarea>
                    <p class="text-[11px] text-gray-400">The mentor sees your first name and class only.</p>
                    <div class="flex gap-2">
                        <button class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl">Send</button>
                        <button type="button" @click="ask = false" class="px-3 py-2 text-sm text-gray-500">Cancel</button>
                    </div>
                </form>
                @endif
            </div>
        </div>
        @empty
        <div class="sm:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-gray-200 dark:border-slate-700 py-12 text-center text-sm text-gray-400">No mentors available{{ $field ? ' in this field' : '' }} yet.</div>
        @endforelse
    </div>
    {{ $mentors->links() }}
</div>
@endsection
