@extends('auth.layout')
@section('title','Set New Password')
@section('content')

<p class="card-title">Set New Password</p>
<p class="card-subtitle">Choose a strong password for your account</p>

@if($errors->any())
<div class="alert-error">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    <div>@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
</div>
@endif

<form method="POST" action="{{ route('password.reset') }}" class="space-y">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <input type="hidden" name="email" value="{{ $email }}">
    <div>
        <label class="form-label">New Password</label>
        <input type="password" name="password" required minlength="8"
               class="form-input" placeholder="Minimum 8 characters">
    </div>
    <div>
        <label class="form-label">Confirm Password</label>
        <input type="password" name="password_confirmation" required
               class="form-input" placeholder="Repeat new password">
    </div>
    <button type="submit" class="btn-submit">Reset Password</button>
</form>

<a href="{{ route('login') }}" class="back-link">← Back to sign in</a>

@endsection
