@extends('layouts.app')
@section('page_title','Edit Alumni')
@section('content')
<div class="max-w-lg space-y-6">
    <h1 class="text-2xl font-bold">Edit — {{ $alumni->full_name }}</h1>
    <div class="card">
        <form method="POST" action="{{ route('admin.alumni.update',$alumni) }}" class="space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2"><label class="form-label">Full Name *</label><input type="text" name="full_name" required value="{{ $alumni->full_name }}" class="form-input w-full"></div>
                <div><label class="form-label">Graduation Year *</label><input type="number" name="graduation_year" required value="{{ $alumni->graduation_year }}" class="form-input w-full"></div>
                <div>
                    <label class="form-label">Programme</label>
                    <select name="program" class="form-input w-full">
                        <option value="">— Select programme —</option>
                        @foreach($programs as $prog)
                        <option value="{{ $prog->name }}" {{ $alumni->program === $prog->name ? 'selected' : '' }}>{{ $prog->name }}</option>
                        @endforeach
                        {{-- Keep existing value even if programme was deleted/renamed --}}
                        @if($alumni->program && !$programs->contains('name', $alumni->program))
                        <option value="{{ $alumni->program }}" selected>{{ $alumni->program }} (legacy)</option>
                        @endif
                    </select>
                </div>
                <div><label class="form-label">Phone</label><input type="tel" name="phone" value="{{ $alumni->phone }}" class="form-input w-full"></div>
                <div><label class="form-label">Email</label><input type="email" name="email" value="{{ $alumni->email }}" class="form-input w-full"></div>
                <div><label class="form-label">Current Occupation</label><input type="text" name="current_occupation" value="{{ $alumni->current_occupation }}" class="form-input w-full"></div>
                <div><label class="form-label">Current Location</label><input type="text" name="current_location" value="{{ $alumni->current_location }}" class="form-input w-full"></div>
            </div>
            <div class="flex gap-3 justify-end">
                <a href="{{ route('admin.alumni.show',$alumni) }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection
