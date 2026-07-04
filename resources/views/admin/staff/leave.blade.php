@extends('layouts.app')
@section('page_title','Leave Applications')
@section('breadcrumb')
    <a href="{{ route('admin.staff.index') }}" class="hover:text-primary-600">Staff</a>
    <span class="mx-2">/</span><span>Leave Applications</span>
@endsection
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Leave Applications</h1>
        <div class="flex gap-2">
            <form method="GET" class="flex gap-2">
                <select name="status" class="form-input" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    @foreach(['pending','approved','rejected'] as $s)
                    <option value="{{ $s }}" {{ request('status')===$s?'selected':'' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    {{-- New application --}}
    @can('manage_leave')
    <div class="card" x-data="{open:false}">
        <button @click="open=!open" class="text-sm font-medium text-primary-600">+ Submit Leave Application</button>
        <div x-show="open" x-cloak class="mt-4">
            <form method="POST" action="{{ route('admin.staff.leave.apply') }}" class="grid grid-cols-2 md:grid-cols-3 gap-3">
                @csrf
                <div>
                    <label class="form-label">Staff Member *</label>
                    <select name="staff_id" required class="form-input w-full">
                        <option value="">Select…</option>
                        @foreach(\App\Models\Staff::where('status','active')->orderBy('full_name')->get() as $s)
                        <option value="{{ $s->id }}">{{ $s->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Leave Type *</label>
                    <select name="leave_type_id" required class="form-input w-full">
                        @foreach($leaveTypes as $lt)
                        <option value="{{ $lt->id }}">{{ $lt->name }} ({{ $lt->days_allowed_per_year }}d/yr)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Start Date *</label>
                    <input type="date" name="start_date" required min="{{ today()->toDateString() }}" class="form-input w-full">
                </div>
                <div>
                    <label class="form-label">End Date *</label>
                    <input type="date" name="end_date" required class="form-input w-full">
                </div>
                <div class="col-span-2 md:col-span-3">
                    <label class="form-label">Reason *</label>
                    <textarea name="reason" required rows="2" minlength="10" class="form-input w-full"></textarea>
                </div>
                <div class="col-span-2 md:col-span-3 flex justify-end">
                    <button type="submit" class="btn-primary">Submit Application</button>
                </div>
            </form>
        </div>
    </div>
    @endcan

    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead><tr><th>Staff</th><th>Leave Type</th><th>Period</th><th>Days</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($applications as $app)
                <tr>
                    <td class="font-medium">{{ $app->staff?->full_name }}</td>
                    <td class="text-sm">{{ $app->leaveType?->name }}</td>
                    <td class="text-sm">{{ $app->start_date?->format('d/m/Y') }} — {{ $app->end_date?->format('d/m/Y') }}</td>
                    <td class="text-center font-semibold">{{ $app->days_count }}</td>
                    <td>
                        <span class="{{ $app->status==='approved'?'badge-green':($app->status==='rejected'?'badge-red':'badge-yellow') }}">
                            {{ ucfirst($app->status) }}
                        </span>
                    </td>
                    <td>
                        @if($app->status==='pending')
                        @can('approve_leave')
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('admin.staff.leave.approve',$app) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn-success text-xs">Approve</button>
                            </form>
                            <form method="POST" action="{{ route('admin.staff.leave.reject',$app) }}" x-data="{note:''}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="approval_note" :value="note">
                                <button type="button" class="btn-danger text-xs"
                                    @click="note=prompt('Reason for rejection:'); if(note) $el.closest('form').submit()">
                                    Reject
                                </button>
                            </form>
                        </div>
                        @endcan
                        @else
                        <span class="text-xs text-gray-400 dark:text-slate-500">{{ $app->approval_note ? Str::limit($app->approval_note,30) : '—' }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-8 text-gray-400 dark:text-slate-500">No leave applications found.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($applications->hasPages())<div class="px-6 py-4 border-t">{{ $applications->withQueryString()->links() }}</div>@endif
    </div>
</div>
@endsection
