@extends('alumni.auth.layout')
@section('title', $heading)

@section('content')
<h2 class="text-2xl font-black tracking-tight text-slate-900">{{ $heading }}</h2>
<p class="text-sm text-slate-500 mt-1 mb-5">{{ $intro }}</p>

<form method="POST" action="{{ $action }}" class="space-y-4" x-data="{ busy: false }" @submit="busy = true">
    @csrf
    <div>
        <label for="code" class="ap-label">6-digit code</label>
        <input id="code" type="text" name="code" required autofocus inputmode="numeric" pattern="[0-9]*" maxlength="6"
               autocomplete="one-time-code"
               class="field font-mono text-center text-lg tracking-[0.5em] {{ $errors->has('code') ? 'is-error' : '' }}">
        @error('code')<p class="ap-err">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="btn" :disabled="busy">Continue</button>
</form>

<div class="mt-5 flex items-center justify-between text-sm">
    <a href="{{ $backUrl }}" class="text-slate-500 hover:underline">← Back</a>
    @if($resendUrl)
    <form method="POST" action="{{ $resendUrl }}">
        @csrf
        <button type="submit" class="font-semibold text-emerald-700 hover:underline">Send a new code</button>
    </form>
    @endif
</div>
<p class="text-xs text-slate-400 mt-4">The code expires in {{ \App\Services\LoginCodeService::TTL_MINUTES }} minutes. The school will never ask you for it.</p>
@endsection
