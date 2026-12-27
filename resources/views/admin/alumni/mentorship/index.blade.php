@extends('layouts.app')
@section('page_title','Alumni Mentorship')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Mentorship</span>
@endsection

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Mentorship</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            Alumni who offer to mentor students. Students only see mentors you approve. Mentors see a student's first name and class, never their contact details.
        </p>
    </div>

    @if($errors->any())<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

    <div class="flex gap-1 border-b border-gray-200 dark:border-white/10">
        @foreach(\App\Models\AlumniMentor::STATUSES as $key => $label)
        <a href="{{ route('admin.alumni.mentorship.index', ['status' => $key]) }}"
           class="px-4 py-2 text-sm font-medium -mb-px {{ $status === $key ? 'border-b-2 border-primary-500 text-primary-600' : 'text-gray-500 hover:text-gray-700' }}">
            {{ $key === 'pending' ? 'Waiting' : $label }}
            @if(($counts[$key] ?? 0) > 0)<span class="ml-1 text-[11px] font-bold {{ $key === 'pending' ? 'text-amber-600' : 'text-gray-400' }}">{{ $counts[$key] }}</span>@endif
        </a>
        @endforeach
    </div>

    <div class="space-y-3">
        @forelse($mentors as $m)
        <div class="card">
            <div class="flex items-start justify-between gap-4 flex-wrap">
                <div class="min-w-0">
                    <p class="text-sm font-bold text-gray-900 dark:text-white">
                        @if($m->alumni)<a href="{{ route('admin.alumni.directory.show', $m->alumni) }}" class="hover:text-primary-600">{{ $m->alumni->full_name }}</a>@endif
                        <span class="text-xs font-normal text-gray-400">· Class of {{ $m->alumni?->graduation_year }}</span>
                    </p>
                    <p class="text-sm text-gray-700 dark:text-gray-200 mt-0.5">{{ $m->headline }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">
                        {{ implode(', ', $m->fields ?? []) }} · up to {{ $m->max_mentees }} {{ Str::plural('student', $m->max_mentees) }} · {{ $m->active_count }} active
                        · {{ $m->is_accepting ? 'accepting' : 'not accepting' }}
                    </p>
                    @if($m->about)<p class="text-xs text-gray-600 dark:text-gray-300 mt-2 whitespace-pre-line">{{ $m->about }}</p>@endif
                    <p class="text-[11px] text-gray-400 mt-2">
                        Shares with accepted students: {{ collect(['phone' => $m->share_phone, 'email' => $m->share_email])->filter()->keys()->implode(' and ') ?: 'nothing' }}
                        @if($m->reviewer) · reviewed by {{ $m->reviewer->name }} {{ $m->reviewed_at?->diffForHumans() }}@endif
                        @if($m->review_note) · “{{ $m->review_note }}”@endif
                    </p>
                </div>
                <div class="flex flex-col gap-2 items-end" x-data="{ reject: false }">
                    <div class="flex gap-2">
                        @if($m->status !== 'approved')
                        <form method="POST" action="{{ route('admin.alumni.mentorship.review', $m) }}">@csrf
                            <input type="hidden" name="status" value="approved">
                            <button class="btn-primary text-xs">Approve</button>
                        </form>
                        @endif
                        @if($m->status === 'pending')
                        <button type="button" @click="reject = !reject" class="btn-secondary text-xs">Reject…</button>
                        @endif
                        @if($m->status === 'approved')
                        <form method="POST" action="{{ route('admin.alumni.mentorship.review', $m) }}" onsubmit="return confirm('Suspend this mentor? Their open mentoring will be ended.')">@csrf
                            <input type="hidden" name="status" value="suspended">
                            <button class="btn-secondary text-xs text-red-600">Suspend</button>
                        </form>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('admin.alumni.mentorship.review', $m) }}" x-show="reject" x-cloak class="flex gap-2">@csrf
                        <input type="hidden" name="status" value="rejected">
                        <input type="text" name="note" required maxlength="255" class="form-input text-xs" placeholder="Reason (shown to the alumnus)">
                        <button class="btn-secondary text-xs">Send</button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="card py-12 text-center text-sm text-gray-400">No mentors here.</div>
        @endforelse
        @if($mentors->hasPages()){{ $mentors->links() }}@endif
    </div>

    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 dark:border-white/5">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">Recent mentoring requests</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02]">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Student</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Mentor</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Topic</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Sent</th>
                        <th class="px-5 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @forelse($requests as $q)
                    <tr class="align-top">
                        <td class="px-5 py-2.5 text-gray-900 dark:text-white">{{ $q->student?->full_name }}<p class="text-xs text-gray-400">{{ $q->student?->class?->name }}</p></td>
                        <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">{{ $q->mentor?->alumni?->full_name }}</td>
                        <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">{{ $q->topic }}
                            <p class="text-xs text-gray-400 line-clamp-2" title="{{ $q->message }}">{{ $q->message }}</p></td>
                        <td class="px-4 py-2.5 text-xs font-semibold {{ $q->status === 'accepted' ? 'text-emerald-600' : ($q->status === 'pending' ? 'text-amber-600' : 'text-gray-400') }}">{{ $q->statusLabel() }}</td>
                        <td class="px-4 py-2.5 text-xs text-gray-400">{{ $q->created_at->format('d M Y') }}</td>
                        <td class="px-5 py-2.5 text-right">
                            @if(in_array($q->status, \App\Models\MentorshipRequest::OPEN_STATUSES, true))
                            <form method="POST" action="{{ route('admin.alumni.mentorship.requests.close', $q) }}" onsubmit="return confirm('End this mentoring?')">@csrf
                                <button class="text-xs text-red-500 hover:text-red-700">End</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-gray-400">No requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
