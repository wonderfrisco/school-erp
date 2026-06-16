@extends('layouts.app')
@section('page_title', $staff->full_name)

@section('breadcrumb')
    <a href="{{ route('admin.staff.index') }}" class="hover:text-primary-600">Staff</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">{{ $staff->full_name }}</span>
@endsection

@section('content')
<div class="space-y-5" x-data="{ tab: 'profile' }">

    {{-- ── Header card ── --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-6">
        <div class="flex flex-col sm:flex-row items-start gap-5">

            {{-- Avatar / Photo --}}
            <div class="flex-shrink-0">
                @if($staff->photo)
                <div class="w-20 h-20 rounded-2xl overflow-hidden border-2 border-gray-100 dark:border-white/10 shadow-sm">
                    <img src="{{ route('admin.staff.photo', $staff) }}"
                         alt="{{ $staff->full_name }}"
                         class="w-full h-full object-cover"
                         onerror="this.parentElement.innerHTML='<div class=\'w-full h-full flex items-center justify-center text-2xl font-bold text-primary-600 dark:text-primary-400 bg-primary-100 dark:bg-primary-500/20\'>{{ $staff->initials }}</div>'">
                </div>
                @else
                @php
                    $colors = ['bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300',
                               'bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300',
                               'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                               'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                               'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300'];
                    $color = $colors[$staff->id % count($colors)];
                @endphp
                <div class="w-20 h-20 rounded-2xl {{ $color }} flex items-center justify-center text-2xl font-bold shadow-sm">
                    {{ $staff->initials }}
                </div>
                @endif
            </div>

            {{-- Name + badges + actions --}}
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 class="text-xl font-bold text-gray-900 dark:text-white leading-tight">{{ $staff->full_name }}</h1>
                        <p class="text-sm font-mono text-gray-400 dark:text-gray-500 mt-0.5">{{ $staff->staff_number }}</p>
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            <span class="inline-flex items-center gap-1 text-xs px-2.5 py-1 rounded-full font-medium
                                {{ $staff->status === 'active'
                                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400'
                                    : 'bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400' }}">
                                <span class="w-1.5 h-1.5 rounded-full inline-block
                                    {{ $staff->status === 'active' ? 'bg-emerald-500' : 'bg-gray-400' }}"></span>
                                {{ ucfirst($staff->status ?? 'active') }}
                            </span>
                            <span class="inline-flex items-center text-xs px-2.5 py-1 rounded-full font-medium bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300">
                                {{ ucfirst(str_replace('-', ' ', $staff->employment_type ?? '')) }}
                            </span>
                            @if($staff->department_name)
                            <span class="inline-flex items-center text-xs px-2.5 py-1 rounded-full font-medium bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-400">
                                {{ $staff->department_name }}
                            </span>
                            @endif
                            @if($staff->tenure)
                            <span class="inline-flex items-center text-xs px-2.5 py-1 rounded-full font-medium bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">
                                {{ $staff->tenure }} tenure
                            </span>
                            @endif
                        </div>
                        {{-- Roles --}}
                        @if($staff->user && $staff->user->roles->isNotEmpty())
                        <div class="flex flex-wrap gap-1 mt-2">
                            @foreach($staff->user->roles as $role)
                            <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded-full font-semibold bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300">
                                {{ ucwords(str_replace('_', ' ', $role->name)) }}
                            </span>
                            @endforeach
                        </div>
                        @endif
                    </div>

                    {{-- Actions --}}
                    <div class="flex gap-2 flex-shrink-0">
                        @can('manage_staff')
                        <form method="POST" action="{{ route('admin.staff.toggle-status', $staff) }}" class="inline">
                            @csrf @method('PATCH')
                            <button type="submit"
                                    class="btn-secondary text-sm inline-flex items-center gap-1.5">
                                @if($staff->status === 'active')
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                Deactivate
                                @else
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Activate
                                @endif
                            </button>
                        </form>
                        <a href="{{ route('admin.staff.edit', $staff) }}" class="btn-primary text-sm inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            Edit
                        </a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Tabs ── --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
        <div class="border-b border-gray-100 dark:border-white/5 flex gap-0 px-2">
            @foreach(['profile' => 'Profile', 'subjects' => 'Teaching', 'leave' => 'Leave'] as $id => $label)
            <button @click="tab='{{ $id }}'"
                    :class="tab==='{{ $id }}'
                        ? 'border-b-2 border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400'
                        : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
                    class="px-5 py-3.5 text-sm font-medium transition-colors">
                {{ $label }}
                @if($id === 'subjects')
                <span class="ml-1.5 text-[10px] font-bold px-1.5 py-0.5 rounded-full
                    {{ $staff->subjects->count() ? 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-400' : 'bg-gray-100 text-gray-400' }}">
                    {{ $staff->subjects->count() }}
                </span>
                @endif
                @if($id === 'leave')
                @php $pendingLeave = $staff->leaveApplications->where('status','pending')->count(); @endphp
                @if($pendingLeave)
                <span class="ml-1.5 text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400">
                    {{ $pendingLeave }}
                </span>
                @endif
                @endif
            </button>
            @endforeach
        </div>

        {{-- ── Profile tab ── --}}
        <div x-show="tab==='profile'" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-0">

                {{-- Personal --}}
                <div>
                    <h3 class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-3">Personal</h3>
                    @foreach([
                        ['Gender',           ucfirst($staff->gender ?? '—')],
                        ['Date of Birth',     $staff->date_of_birth?->format('d M Y') ?? '—'],
                        ['Phone',             $staff->phone_number],
                        ['Email',             $staff->email ?? '—'],
                        ['Ghana Card No.',    $staff->ghana_card_number ?? '—'],
                        ['Emergency Phone',   $staff->emergency_contact_phone ?? '—'],
                        ['Address',           $staff->address ?? '—'],
                    ] as [$label, $value])
                    <div class="flex justify-between items-start py-2.5 border-b border-gray-50 dark:border-white/[0.04] last:border-0 gap-4">
                        <span class="text-sm text-gray-400 dark:text-gray-500 flex-shrink-0">{{ $label }}</span>
                        <span class="text-sm font-medium text-gray-900 dark:text-white text-right">{{ $value }}</span>
                    </div>
                    @endforeach
                </div>

                {{-- Employment --}}
                <div class="mt-6 md:mt-0">
                    <h3 class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-3">Employment</h3>
                    @foreach([
                        ['Type',           ucfirst(str_replace('-', ' ', $staff->employment_type ?? ''))],
                        ['Status',         ucfirst($staff->status ?? 'active')],
                        ['Joining Date',   $staff->joining_date?->format('d M Y') ?? '—'],
                        ['Tenure',         $staff->tenure ?? '—'],
                        ['Department',     $staff->department_name ?? '—'],
                        ['Specialization', $staff->specialization ?? '—'],
                        ['Assigned Class', $staff->class?->name ?? 'None'],
                        ['Assigned House', $staff->house?->name ?? 'None'],
                    ] as [$label, $value])
                    <div class="flex justify-between items-start py-2.5 border-b border-gray-50 dark:border-white/[0.04] last:border-0 gap-4">
                        <span class="text-sm text-gray-400 dark:text-gray-500 flex-shrink-0">{{ $label }}</span>
                        <span class="text-sm font-medium text-gray-900 dark:text-white text-right">{{ $value }}</span>
                    </div>
                    @endforeach

                    @if($staff->user)
                    <div class="flex justify-between items-start py-2.5 gap-4">
                        <span class="text-sm text-gray-400 dark:text-gray-500 flex-shrink-0">Login Account</span>
                        <span class="text-sm font-mono font-medium text-emerald-600 dark:text-emerald-400">
                            {{ $staff->user->username ?? $staff->user->email }}
                        </span>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Teaching Assignments tab ── --}}
        <div x-show="tab==='subjects'" style="display:none" class="p-6 space-y-6">

            {{-- Coordinated Subjects (coordinator role only) --}}
            @if($staff->user?->hasRole('subject_coordinator') && $staff->coordinatedSubjects->count())
            <div>
                <div class="flex items-center gap-2 mb-3">
                    <h3 class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest">Coordinated Subjects</h3>
                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-400">
                        Cross-class · All levels
                    </span>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach($staff->coordinatedSubjects->sortBy(fn($c) => $c->subject?->name) as $cs)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-medium bg-teal-100 text-teal-800 dark:bg-teal-500/20 dark:text-teal-300 border border-teal-200 dark:border-teal-500/30">
                        <svg class="w-3.5 h-3.5 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        {{ $cs->subject?->name ?? '—' }}
                        @if($cs->subject?->code)
                        <span class="text-[10px] font-mono opacity-60">{{ $cs->subject->code }}</span>
                        @endif
                    </span>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Teaching Assignments --}}
            <div>
                @if($staff->subjects->count())
                <h3 class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-3">Teaching Assignments</h3>
                <div class="rounded-xl border border-gray-100 dark:border-white/8 overflow-hidden">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-white/[0.03]">
                                <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">#</th>
                                <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Subject</th>
                                <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Class</th>
                                <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider hidden sm:table-cell">Year</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                            @foreach($staff->subjects->sortBy(fn($s) => $s->subject?->name) as $a)
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
                                <td class="px-4 py-3 text-xs text-gray-400">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900 dark:text-white">{{ $a->subject?->name ?? '—' }}</div>
                                    @if($a->subject?->code)
                                    <div class="text-[10px] text-gray-400 font-mono">{{ $a->subject->code }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex text-xs px-2 py-0.5 rounded-full bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300 font-medium">
                                        {{ $a->class?->name ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-400 hidden sm:table-cell">
                                    {{ $a->academicYear?->name ?? '—' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="text-center py-10">
                    <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/>
                    </svg>
                    <p class="text-sm text-gray-400 dark:text-gray-500">No teaching assignments yet.</p>
                    @can('manage_staff')
                    <a href="{{ route('admin.staff.edit', $staff) }}" class="mt-2 inline-flex text-xs text-primary-600 dark:text-primary-400 hover:underline">Add assignments →</a>
                    @endcan
                </div>
                @endif
            </div>
        </div>

        {{-- ── Leave tab ── --}}
        <div x-show="tab==='leave'" style="display:none" class="p-6 space-y-4">

            @can('manage_leave')
            {{-- Apply for Leave --}}
            <div x-data="{ open: false }"
                 class="rounded-xl border border-gray-100 dark:border-white/8 overflow-hidden">
                <button @click="open = !open"
                        class="w-full flex items-center justify-between px-4 py-3 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Apply for Leave
                    </span>
                    <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <div x-show="open" style="display:none"
                     class="border-t border-gray-100 dark:border-white/5 px-4 py-4">
                    <form method="POST" action="{{ route('admin.staff.leave.apply') }}"
                          class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @csrf
                        <input type="hidden" name="staff_id" value="{{ $staff->id }}">
                        <div class="sm:col-span-2">
                            <label class="form-label">Leave Type</label>
                            <select name="leave_type_id" class="form-input w-full" required>
                                <option value="">— Select type —</option>
                                @foreach($leaveTypes as $lt)
                                <option value="{{ $lt->id }}">{{ $lt->name }} ({{ $lt->days_allowed_per_year }} days/yr)</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-input w-full" required min="{{ today()->toDateString() }}">
                        </div>
                        <div>
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" class="form-input w-full" required>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label">Reason</label>
                            <textarea name="reason" rows="2" class="form-input w-full" required minlength="10"
                                      placeholder="Provide a brief reason…"></textarea>
                        </div>
                        <div class="sm:col-span-2 flex justify-end">
                            <button type="submit" class="btn-primary text-sm">Submit Application</button>
                        </div>
                    </form>
                </div>
            </div>
            @endcan

            {{-- Leave history --}}
            @forelse($staff->leaveApplications->sortByDesc('created_at') as $app)
            <div class="rounded-xl border border-gray-100 dark:border-white/8 p-4 space-y-2">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $app->leaveType?->name }}</p>
                        <p class="text-xs text-gray-400 mt-0.5">
                            {{ $app->start_date?->format('d M Y') }} — {{ $app->end_date?->format('d M Y') }}
                            <span class="ml-1 font-medium">({{ $app->days_count }} days)</span>
                        </p>
                    </div>
                    <span class="inline-flex items-center text-xs px-2.5 py-1 rounded-full font-semibold flex-shrink-0
                        {{ $app->status === 'approved' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400'
                        : ($app->status === 'rejected' ? 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400'
                        : 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400') }}">
                        {{ ucfirst($app->status) }}
                    </span>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 italic">"{{ $app->reason }}"</p>
                @if($app->approval_note)
                <p class="text-xs text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-white/[0.03] rounded-lg px-3 py-2">
                    <span class="font-semibold">Note:</span> {{ $app->approval_note }}
                </p>
                @endif

                @if($app->status === 'pending')
                @can('approve_leave')
                <div x-data="{ showReject: false }" class="flex flex-wrap gap-2 pt-1">
                    <form method="POST" action="{{ route('admin.staff.leave.approve', $app) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="inline-flex items-center gap-1.5 text-xs px-3 py-1.5 rounded-lg bg-emerald-100 text-emerald-700 hover:bg-emerald-200 dark:bg-emerald-500/20 dark:text-emerald-400 font-medium transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Approve
                        </button>
                    </form>
                    <button type="button" @click="showReject = !showReject"
                            class="inline-flex items-center gap-1.5 text-xs px-3 py-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 font-medium transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        Reject
                    </button>
                    <form x-show="showReject" style="display:none"
                          method="POST" action="{{ route('admin.staff.leave.reject', $app) }}"
                          class="w-full space-y-2 mt-1">
                        @csrf @method('PATCH')
                        <textarea name="approval_note" rows="2" required
                                  class="form-input w-full text-sm"
                                  placeholder="Reason for rejection (required)…"></textarea>
                        <div class="flex gap-2">
                            <button type="submit" class="text-xs px-3 py-1.5 rounded-lg bg-red-600 text-white hover:bg-red-700 font-medium">Confirm Reject</button>
                            <button type="button" @click="showReject=false" class="text-xs px-3 py-1.5 rounded-lg btn-secondary">Cancel</button>
                        </div>
                    </form>
                </div>
                @endcan
                @endif
            </div>
            @empty
            <p class="text-center py-8 text-sm text-gray-400 dark:text-gray-500">No leave applications on record.</p>
            @endforelse
        </div>

    </div>{{-- end tabs card --}}

</div>
@endsection
