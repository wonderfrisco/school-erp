@extends('auth.layout')
@section('title','Forgot Password')
@section('content')

<p class="card-title">Reset Password</p>
<p class="card-subtitle">Enter your email and we'll send a reset link</p>

@if(session('success'))
<div class="alert-success">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    <span>{{ session('success') }}</span>
</div>
@endif

@if($errors->any())
<div class="alert-error">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    <div>@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
</div>
@endif

<form method="POST" action="{{ route('password.forgot.send') }}" class="space-y">
    @csrf
    <div>
        <label class="form-label">Email Address</label>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus
               class="form-input" placeholder="admin@school.edu.gh">
    </div>
    <button type="submit" class="btn-submit">Send Reset Link</button>
</form>

<a href="{{ route('login') }}" class="back-link">← Back to sign in</a>

@endsection
