@extends('layouts.app')
@section('page_title','Alumni Association')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Association</span>
@endsection

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">{{ $associationName ?: 'Alumni Association' }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Association executives and settings. Year group leaders are set on each <a href="{{ route('admin.alumni.year-groups.index') }}" class="text-primary-600 hover:underline">year group</a>.</p>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        {{-- Officers --}}
        <div class="card lg:col-span-2">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Executives</h2>
            @forelse($officers as $o)
            <div class="flex items-center justify-between gap-3 py-2.5 {{ !$loop->last ? 'border-b border-gray-50 dark:border-white/5' : '' }}">
                <div>
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $o->position }}
                        @unless($o->isCurrent())<span class="text-[10px] font-semibold text-gray-400 uppercase ml-1">past</span>@endunless
                    </p>
                    <p class="text-xs text-gray-500">
                        @if($o->alumni)<a href="{{ route('admin.alumni.directory.show', $o->alumni) }}" class="hover:text-primary-600">{{ $o->alumni->full_name }}</a> · Class of {{ $o->alumni->graduation_year }}@endif
                        @if($o->termLabel()) · {{ $o->termLabel() }}@endif
                    </p>
                </div>
                @can('manage_alumni')
                <div class="flex gap-3">
                    @if($o->isCurrent())
                    <form method="POST" action="{{ route('admin.alumni.association.officers.end', $o) }}">@csrf
                        <button class="text-xs text-gray-500 hover:text-gray-800">End term</button>
                    </form>
                    @endif
                    <form method="POST" action="{{ route('admin.alumni.association.officers.destroy', $o) }}" onsubmit="return confirm('Remove this entry?')">@csrf @method('DELETE')
                        <button class="text-xs text-red-500 hover:text-red-700">Remove</button>
                    </form>
                </div>
                @endcan
            </div>
            @empty
            <p class="text-sm text-gray-400">No executives added yet.</p>
            @endforelse

            @can('manage_alumni')
            <form method="POST" action="{{ route('admin.alumni.association.officers.store') }}" class="grid sm:grid-cols-4 gap-2 mt-4 pt-4 border-t border-gray-100 dark:border-white/5">
                @csrf
                <div class="sm:col-span-2">
                    <input type="text" name="index_number" value="{{ old('index_number') }}" required maxlength="50" class="form-input" placeholder="Alumnus index number">
                    @error('index_number')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <input type="text" name="position" value="{{ old('position') }}" required maxlength="60" list="positions" class="form-input" placeholder="Position">
                <datalist id="positions">@foreach($positions as $p)<option value="{{ $p }}">@endforeach</datalist>
                <button class="btn-primary">Add</button>
                <div class="sm:col-span-2"><label class="text-[11px] text-gray-400">From</label><input type="date" name="starts_on" value="{{ old('starts_on') }}" class="form-input"></div>
                <div class="sm:col-span-2"><label class="text-[11px] text-gray-400">Until (optional)</label><input type="date" name="ends_on" value="{{ old('ends_on') }}" class="form-input">
                    @error('ends_on')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
            </form>
            @endcan
        </div>

        <div class="card space-y-2">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">Association account</h2>
            <p class="text-xs text-gray-500">Dues and donations go to the association's own Paystack subaccount.</p>
            <p class="text-xs font-semibold {{ $onlineEnabled ? 'text-emerald-600' : 'text-amber-600' }}">{{ $onlineEnabled ? 'Online dues payment is on.' : 'Online dues payment is off.' }}</p>
            <a href="{{ route('admin.alumni.settings') }}" class="text-xs font-semibold text-primary-600 hover:underline">Alumni settings →</a>
        </div>
    </div>
</div>
@endsection
