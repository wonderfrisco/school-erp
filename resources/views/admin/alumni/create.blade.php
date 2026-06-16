@extends('layouts.app')
@section('page_title','Add Alumni')
@section('content')
<div class="max-w-lg space-y-6">
    <h1 class="text-2xl font-bold">Add Alumni Record</h1>
    <div class="card">
        <form method="POST" action="{{ route('admin.alumni.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2"><label class="form-label">Full Name *</label><input type="text" name="full_name" required class="form-input w-full"></div>
                <div><label class="form-label">Index Number *</label><input type="text" name="index_number" required class="form-input w-full"></div>
                <div><label class="form-label">Graduation Year *</label><input type="number" name="graduation_year" required min="1980" max="{{ date('Y') }}" class="form-input w-full"></div>
                <div>
                    <label class="form-label">Programme</label>
                    <select name="program" class="form-input w-full">
                        <option value="">— Select programme —</option>
                        @foreach($programs as $prog)
                        <option value="{{ $prog->name }}">{{ $prog->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="form-label">Phone</label><input type="tel" name="phone" class="form-input w-full"></div>
                <div><label class="form-label">Email</label><input type="email" name="email" class="form-input w-full"></div>
                <div><label class="form-label">Current Occupation</label><input type="text" name="current_occupation" class="form-input w-full"></div>
                <div class="col-span-2"><label class="form-label">Current Location</label><input type="text" name="current_location" class="form-input w-full" placeholder="City, Country"></div>
            </div>
            <div class="flex gap-3 justify-end">
                <a href="{{ route('admin.alumni.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Add Alumni</button>
            </div>
        </form>
    </div>
</div>
@endsection
