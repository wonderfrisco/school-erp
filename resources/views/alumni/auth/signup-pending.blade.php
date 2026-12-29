@extends('alumni.auth.layout')
@section('title', 'Sign-up received')

@section('content')
<div class="text-center py-2">
    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-4">
        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
    </div>
    <h2 class="text-2xl font-black tracking-tight text-slate-900">Thank you — we've got your details</h2>
    <p class="text-sm text-slate-500 mt-2">
        We couldn't match them to the school's records automatically, so the school will check them.
        You'll get an SMS as soon as your account is approved.
    </p>
    <a href="{{ route('alumni.login', $school->slug) }}" class="inline-block mt-6 text-sm font-semibold text-emerald-700 hover:underline">Back to log in</a>
</div>
@endsection
