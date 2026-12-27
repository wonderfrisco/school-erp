@extends('layouts.app')
@section('page_title',"Class of $year")
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.year-groups.index') }}" class="hover:text-primary-600">Year Groups</a>
    <span class="mx-2">/</span><span>{{ $year }}</span>
@endsection

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Class of {{ $year }}@if($group->name) <span class="text-gray-400 font-medium">· {{ $group->name }}</span>@endif</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ number_format($members->total()) }} members</p>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        {{-- Details --}}
        <div class="card lg:col-span-1">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Year group details</h2>
            @can('manage_alumni')
            <form method="POST" action="{{ route('admin.alumni.year-groups.update', $year) }}" class="space-y-3">
                @csrf @method('PUT')
                <div>
                    <label class="form-label">Nickname <span class="text-gray-400 font-normal text-xs">(optional)</span></label>
                    <input type="text" name="name" value="{{ old('name', $group->name) }}" maxlength="100" class="form-input" placeholder="e.g. Golden Class">
                </div>
                <div>
                    <label class="form-label">WhatsApp group link</label>
                    <input type="url" name="whatsapp_link" value="{{ old('whatsapp_link', $group->whatsapp_link) }}" class="form-input" placeholder="https://chat.whatsapp.com/…">
                    @error('whatsapp_link')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    <p class="text-[11px] text-gray-400 mt-1">Shown only to members of this year group on the alumni portal.</p>
                </div>
                <div>
                    <label class="form-label">About</label>
                    <textarea name="description" rows="3" maxlength="2000" class="form-input">{{ old('description', $group->description) }}</textarea>
                </div>
                <button class="btn-primary w-full">Save</button>
            </form>
            @else
            <p class="text-sm text-gray-600 dark:text-gray-300 whitespace-pre-line">{{ $group->description ?: 'No details yet.' }}</p>
            @endcan
        </div>

        {{-- Leaders --}}
        <div class="card lg:col-span-2">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Year group leaders</h2>
            @forelse($leaders as $l)
            <div class="flex items-center justify-between gap-3 py-2 {{ !$loop->last ? 'border-b border-gray-50 dark:border-white/5' : '' }}">
                <div>
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $l->alumni?->full_name }}
                        @unless($l->isCurrent())<span class="text-[10px] font-semibold text-gray-400 uppercase ml-1">past</span>@endunless
                    </p>
                    <p class="text-xs text-gray-400">{{ $l->position }}@if($l->termLabel()) · {{ $l->termLabel() }}@endif @if($l->alumni?->phone_number) · {{ $l->alumni->phone_number }}@endif</p>
                </div>
                @can('manage_alumni')
                <div class="flex gap-2">
                    @if($l->isCurrent())
                    <form method="POST" action="{{ route('admin.alumni.association.officers.end', $l) }}">@csrf
                        <button class="text-xs text-gray-500 hover:text-gray-800">End term</button>
                    </form>
                    @endif
                    <form method="POST" action="{{ route('admin.alumni.association.officers.destroy', $l) }}" onsubmit="return confirm('Remove this entry?')">@csrf @method('DELETE')
                        <button class="text-xs text-red-500 hover:text-red-700">Remove</button>
                    </form>
                </div>
                @endcan
            </div>
            @empty
            <p class="text-sm text-gray-400">No leaders yet.</p>
            @endforelse

            @can('manage_alumni')
            <form method="POST" action="{{ route('admin.alumni.year-groups.leaders.store', $year) }}" class="grid sm:grid-cols-4 gap-2 mt-4 pt-4 border-t border-gray-100 dark:border-white/5">
                @csrf
                <select name="alumni_id" required class="form-input sm:col-span-2">
                    <option value="">Choose a member…</option>
                    @foreach($choices as $c)<option value="{{ $c->id }}">{{ $c->full_name }} ({{ $c->index_number }})</option>@endforeach
                </select>
                <input type="text" name="position" required maxlength="60" value="Year Group Leader" list="leader-positions" class="form-input">
                <datalist id="leader-positions">
                    @foreach(config('school-erp.alumni.officer_positions', []) as $p)<option value="{{ $p }}">@endforeach
                </datalist>
                <button class="btn-primary">Add leader</button>
                <div class="sm:col-span-2"><label class="text-[11px] text-gray-400">From</label><input type="date" name="starts_on" class="form-input"></div>
                <div class="sm:col-span-2"><label class="text-[11px] text-gray-400">Until (optional)</label><input type="date" name="ends_on" class="form-input"></div>
                @error('alumni_id')<p class="text-xs text-red-600 sm:col-span-4">{{ $message }}</p>@enderror
            </form>
            @endcan
        </div>
    </div>

    {{-- Dues --}}
    @can('manage_alumni_finance')
    @if($dues->isNotEmpty())
    <div class="card">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Dues for this year group</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($dues as ['due' => $due, 'row' => $row])
            <a href="{{ route('admin.alumni.dues.show', [$due, 'year' => $year]) }}" class="rounded-xl border border-gray-100 dark:border-white/8 p-3 hover:border-primary-300">
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $due->title }}</p>
                <p class="text-xs text-gray-400">{{ school_currency() }} {{ number_format($due->amount, 2) }} each</p>
                <p class="text-xs mt-2"><span class="font-semibold text-emerald-600">{{ $row['paid_full'] ?? 0 }} paid</span> · <span class="font-semibold text-red-500">{{ $row['owing'] ?? 0 }} owe</span></p>
                <p class="text-xs text-gray-500">Collected {{ school_currency() }} {{ number_format($row['collected'] ?? 0, 2) }}</p>
            </a>
            @endforeach
        </div>
    </div>
    @endif
    @endcan

    {{-- Members --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 dark:border-white/5"><h2 class="text-sm font-bold text-gray-900 dark:text-white">Members</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02]">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Name</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Index No.</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Programme</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Phone</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Portal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @foreach($members as $m)
                    <tr>
                        <td class="px-5 py-2.5"><a href="{{ route('admin.alumni.directory.show', $m) }}" class="font-medium text-gray-900 dark:text-white hover:text-primary-600">{{ $m->full_name }}</a>
                            @if($m->status !== 'active')<span class="text-[10px] text-gray-400 uppercase ml-1">{{ $m->status }}</span>@endif</td>
                        <td class="px-4 py-2.5 font-mono text-xs text-gray-500">{{ $m->index_number }}</td>
                        <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">{{ $m->program ?: '—' }}</td>
                        <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">{{ $m->phone_number ?: '—' }}
                            @if($m->contact_verified_at)<span class="text-[10px] font-semibold text-emerald-600 ml-1">confirmed</span>@endif</td>
                        <td class="px-4 py-2.5 text-xs">{{ $m->user_id ? 'Yes' : '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($members->hasPages())<div class="px-5 py-3 border-t border-gray-100 dark:border-white/5">{{ $members->links() }}</div>@endif
    </div>
</div>
@endsection
