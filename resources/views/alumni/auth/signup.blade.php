@extends('alumni.auth.layout')
@section('title', 'Sign up')

@section('content')
<h2 class="text-lg font-bold text-slate-900">Join the alumni network</h2>
<p class="text-sm text-slate-500 mt-1 mb-5">
    If your details match the school's records, your account is ready straight away. Otherwise the school will check them and text you.
</p>

<form method="POST" action="{{ route('alumni.signup.post', $school->slug) }}" class="space-y-4" x-data="{ busy: false }" @submit="busy = true">
    @csrf
    @php
        $fields = [
            ['full_name', 'Full name', 'text', 'name'],
            ['index_number', 'Index number', 'text', 'off'],
        ];
    @endphp
    @foreach($fields as [$name, $label, $type, $ac])
    <div>
        <label for="{{ $name }}" class="block text-xs font-semibold text-slate-600 mb-1">{{ $label }}</label>
        <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name) }}" required autocomplete="{{ $ac }}"
               class="field {{ $name === 'index_number' ? 'font-mono uppercase' : '' }} {{ $errors->has($name) ? 'is-error' : '' }}">
        @error($name)<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    @endforeach

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="graduation_year" class="block text-xs font-semibold text-slate-600 mb-1">Year completed</label>
            <input id="graduation_year" type="number" name="graduation_year" value="{{ old('graduation_year') }}" required min="1950" max="{{ date('Y') }}"
                   class="field {{ $errors->has('graduation_year') ? 'is-error' : '' }}">
            @error('graduation_year')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="date_of_birth" class="block text-xs font-semibold text-slate-600 mb-1">Date of birth</label>
            <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" required max="{{ date('Y-m-d') }}"
                   class="field {{ $errors->has('date_of_birth') ? 'is-error' : '' }}">
            @error('date_of_birth')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="phone_number" class="block text-xs font-semibold text-slate-600 mb-1">Mobile number</label>
        <input id="phone_number" type="tel" name="phone_number" value="{{ old('phone_number') }}" required placeholder="e.g. 0244123456" autocomplete="tel"
               class="field {{ $errors->has('phone_number') ? 'is-error' : '' }}">
        <p class="mt-1 text-[11px] text-slate-400">We'll text a code to confirm it. You'll use it to log in.</p>
        @error('phone_number')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="email" class="block text-xs font-semibold text-slate-600 mb-1">Email <span class="font-normal text-slate-400">(optional)</span></label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email"
               class="field {{ $errors->has('email') ? 'is-error' : '' }}">
        @error('email')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>

    <label class="flex items-start gap-2.5 text-xs text-slate-600">
        <input type="checkbox" name="consent" value="1" @checked(old('consent')) class="mt-0.5 rounded border-slate-300 text-emerald-600">
        <span>I agree to {{ $school->name }} storing these details to keep in touch with me as an alumnus. I can ask for them to be removed at any time.</span>
    </label>
    @error('consent')<p class="-mt-2 text-xs text-red-500">{{ $message }}</p>@enderror

    <button type="submit" class="btn" :disabled="busy">Continue</button>
</form>

<p class="mt-5 text-sm text-slate-500">Already have an account?
    <a href="{{ route('alumni.login', $school->slug) }}" class="font-semibold text-emerald-600 hover:underline">Log in</a>
</p>
@endsection
