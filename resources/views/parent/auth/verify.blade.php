<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Parent Portal — Enter your code</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @include('parent.auth._styles')
</head>
<body>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>

    <div class="login-card {{ $errors->any() ? 'shake' : '' }}">

        <div class="header">
            <div class="header-icon">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                </svg>
            </div>
            <h1>Check your phone</h1>
            <p>Enter the 6-digit code we sent you</p>
        </div>

        <p class="sent-to">If <b>{{ $maskedPhone }}</b> is registered with the school, a code is on its way by SMS. It expires in 10 minutes.</p>

        @if(session('success'))
        <div class="alert alert-success">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('success') }}</span>
        </div>
        @endif
        @if(session('warning'))
        <div class="alert alert-warning">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            <span>{{ session('warning') }}</span>
        </div>
        @endif
        @if($errors->any())
        <div class="alert alert-error">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
        </div>
        @endif

        <form method="POST" action="{{ route('parent.login.code.verify.post') }}" data-busy>
            @csrf
            <div class="field">
                <label class="field-label" for="codeInput">Code</label>
                <input type="text" name="code" id="codeInput" required autofocus maxlength="6"
                       class="field-input code-input {{ $errors->has('code') ? 'is-error' : '' }}"
                       placeholder="••••••" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]*">
            </div>

            <div class="remember-row">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember">Keep me signed in on this device</label>
            </div>

            <button type="submit" class="btn-submit">
                <span class="btn-label" style="display:flex;align-items:center;gap:7px">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                    Sign In
                </span>
                <svg class="btn-spinner" width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="rgba(255,255,255,.3)" stroke-width="3"/><path d="M12 2a10 10 0 0110 10" stroke="#fff" stroke-width="3" stroke-linecap="round"/></svg>
            </button>
        </form>

        <div class="row-links">
            <a href="{{ route('parent.login') }}" class="link-btn link-muted">&larr; Use a different number</a>
            <form method="POST" action="{{ route('parent.login.code.resend') }}">
                @csrf
                <button type="submit" class="link-btn">Send a new code</button>
            </form>
        </div>

        <div class="footer">
            <p>No SMS after a few minutes? Your number may not be on the school's records — please contact the school office.</p>
        </div>
    </div>

<script>
document.querySelectorAll('form[data-busy]').forEach(f => f.addEventListener('submit', () => f.querySelector('.btn-submit').classList.add('loading')));
const c = document.getElementById('codeInput');
c.addEventListener('input', () => { c.value = c.value.replace(/\D/g, '').slice(0, 6); if (c.value.length === 6) c.form.requestSubmit(); });
</script>
</body>
</html>
