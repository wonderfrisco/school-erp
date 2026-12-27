@extends('alumni.auth.layout')
@section('title', 'Log in')

@section('content')
<h2 class="text-lg font-bold text-slate-900">Log in</h2>
<p class="text-sm text-slate-500 mt-1 mb-5">Enter your index number. We'll text a one-time code to the phone number on your alumni record.</p>

<form method="POST" action="{{ route('alumni.login.post', $school->slug) }}" class="space-y-4" x-data="{ busy: false }" @submit="busy = true">
    @csrf
    <div>
        <label for="index_number" class="block text-xs font-semibold text-slate-600 mb-1">Index number</label>
        <input id="index_number" type="text" name="index_number" value="{{ old('index_number') }}" required autofocus
               autocomplete="username" class="field font-mono uppercase {{ $errors->has('index_number') ? 'is-error' : '' }}">
        @error('index_number')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="btn" :disabled="busy">
        <span x-show="!busy">Send me a code</span>
        <span x-show="busy" x-cloak>Sending…</span>
    </button>
</form>

<div class="mt-6 pt-5 border-t border-slate-100 text-sm text-slate-500 space-y-2">
    <p>Don't have an account, or graduated before the school used this system?
        <a href="{{ route('alumni.signup', $school->slug) }}" class="font-semibold text-emerald-600 hover:underline">Sign up</a>
    </p>
    <p class="text-xs text-slate-400">Changed your phone number? Contact the school office to update it, then log in again.</p>
</div>
@endsection
