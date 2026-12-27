<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal — {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', system-ui, sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; background: #f0fdf4; position: relative; overflow: hidden; -webkit-font-smoothing: antialiased; }

        /* Animated gradient background */
        body::before { content: ''; position: fixed; inset: 0; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 25%, #a7f3d0 50%, #6ee7b7 75%, #34d399 100%); background-size: 400% 400%; animation: gradientShift 12s ease infinite; z-index: 0; }
        @keyframes gradientShift { 0%,100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }

        /* Floating shapes */
        .shape { position: fixed; border-radius: 50%; opacity: 0.08; z-index: 0; animation: float 20s ease-in-out infinite; }
        .shape-1 { width: 400px; height: 400px; background: #059669; top: -100px; right: -100px; animation-delay: 0s; }
        .shape-2 { width: 300px; height: 300px; background: #10b981; bottom: -80px; left: -80px; animation-delay: -7s; }
        .shape-3 { width: 200px; height: 200px; background: #34d399; top: 50%; left: 20%; animation-delay: -14s; }
        @keyframes float { 0%,100% { transform: translate(0,0) rotate(0deg); } 33% { transform: translate(30px,-20px) rotate(5deg); } 66% { transform: translate(-20px,15px) rotate(-3deg); } }

        /* Card */
        .login-card { position: relative; z-index: 1; width: 100%; max-width: 420px; background: rgba(255,255,255,0.85); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.6); border-radius: 24px; padding: 40px 36px; box-shadow: 0 25px 60px rgba(0,0,0,0.08), 0 4px 16px rgba(0,0,0,0.04); animation: cardEntry 0.5s cubic-bezier(0.22,1,0.36,1) both; }
        @keyframes cardEntry { from { opacity: 0; transform: translateY(20px) scale(0.98); } to { opacity: 1; transform: translateY(0) scale(1); } }

        /* Shake on error */
        .shake { animation: shake 0.5s cubic-bezier(0.36,0.07,0.19,0.97) both; }
        @keyframes shake { 10%,90% { transform: translateX(-2px); } 20%,80% { transform: translateX(4px); } 30%,50%,70% { transform: translateX(-6px); } 40%,60% { transform: translateX(6px); } }

        /* Header */
        .header { text-align: center; margin-bottom: 32px; }
        .header-icon { width: 56px; height: 56px; border-radius: 16px; background: linear-gradient(135deg, #059669, #10b981); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; box-shadow: 0 8px 24px rgba(5,150,105,0.3); }
        .header-icon svg { width: 28px; height: 28px; color: #fff; }
        .header h1 { font-size: 22px; font-weight: 800; color: #0f172a; letter-spacing: -0.02em; }
        .header p { font-size: 13px; color: #94a3b8; margin-top: 4px; }

        /* Alerts */
        .alert { display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px; border-radius: 12px; margin-bottom: 20px; font-size: 13px; }
        .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .alert svg { width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px; }

        /* Form */
        .field { margin-bottom: 18px; position: relative; }
        .field-label { font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 6px; display: block; transition: color 0.2s; }
        .field:focus-within .field-label { color: #059669; }

        .input-wrap { position: relative; }
        .input-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none; transition: color 0.2s; }
        .input-icon svg { width: 16px; height: 16px; color: #94a3b8; }
        .field:focus-within .input-icon svg { color: #059669; }

        .field-input { width: 100%; height: 46px; padding: 0 14px 0 40px; border: 1.5px solid #e2e8f0; border-radius: 12px; font-size: 14px; font-family: inherit; color: #0f172a; background: rgba(255,255,255,0.7); transition: all 0.2s; outline: none; }
        .field-input:focus { border-color: #059669; background: #fff; box-shadow: 0 0 0 4px rgba(5,150,105,0.1); }
        .field-input.is-error { border-color: #ef4444; background: #fef2f2; }
        .field-input::placeholder { color: #cbd5e1; }
        .field-input[type="date"] { font-family: inherit; }
        .field-input.mono { font-family: 'SF Mono', 'Fira Code', monospace; letter-spacing: 0.03em; }

        .field-error { font-size: 11px; color: #ef4444; margin-top: 4px; font-weight: 500; }

        /* Checkbox */
        .remember-row { display: flex; align-items: center; gap: 8px; margin-bottom: 22px; }
        .remember-row input { width: 16px; height: 16px; accent-color: #059669; border-radius: 4px; cursor: pointer; }
        .remember-row label { font-size: 13px; color: #64748b; cursor: pointer; user-select: none; }

        /* Submit */
        .btn-submit { width: 100%; height: 46px; background: linear-gradient(135deg, #059669, #047857); color: #fff; border: none; border-radius: 12px; font-family: inherit; font-size: 14px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.2s; position: relative; overflow: hidden; }
        .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(5,150,105,0.35); }
        .btn-submit:active { transform: translateY(0); }
        .btn-submit.loading { pointer-events: none; opacity: 0.7; }
        .btn-submit.loading .btn-label { display: none; }
        .btn-submit.loading .btn-spinner { display: block; }
        .btn-submit svg { width: 16px; height: 16px; }
        .btn-spinner { display: none; animation: spin 0.7s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Portal switcher */
        .portal-switch { margin-top: 24px; padding-top: 20px; border-top: 1px solid rgba(0,0,0,0.06); }
        .portal-switch-title { font-size: 10px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.1em; text-align: center; margin-bottom: 10px; }
        .portal-links { display: flex; gap: 8px; }
        .portal-link { flex: 1; display: flex; align-items: center; justify-content: center; gap: 6px; padding: 10px; border: 1px solid #e2e8f0; border-radius: 10px; text-decoration: none; font-size: 12px; font-weight: 500; color: #64748b; transition: all 0.2s; background: rgba(255,255,255,0.5); }
        .portal-link:hover { border-color: #059669; color: #059669; background: rgba(5,150,105,0.04); transform: translateY(-1px); }
        .portal-link svg { width: 14px; height: 14px; }

        /* Footer */
        .footer { text-align: center; margin-top: 20px; font-size: 11px; color: #94a3b8; }
        .footer a { color: #059669; text-decoration: none; font-weight: 500; }
        .footer a:hover { text-decoration: underline; }

        /* Dark mode */
        html.dark body::before { background: linear-gradient(135deg, #0f172a, #1e293b, #0f172a); }
        html.dark .shape { opacity: 0.04; }
        html.dark .login-card { background: rgba(30,41,59,0.9); border-color: rgba(255,255,255,0.08); }
        html.dark .header h1 { color: #f1f5f9; }
        html.dark .header p { color: #64748b; }
        html.dark .field-label { color: #94a3b8; }
        html.dark .field-input { background: rgba(15,23,42,0.6); border-color: #334155; color: #f1f5f9; }
        html.dark .field-input:focus { border-color: #059669; background: #0f172a; }
        html.dark .portal-link { border-color: #334155; color: #94a3b8; background: rgba(15,23,42,0.5); }
        html.dark .portal-link:hover { border-color: #059669; color: #10b981; }
        html.dark .portal-switch { border-color: rgba(255,255,255,0.06); }
        html.dark .remember-row label { color: #94a3b8; }
        html.dark .alert-error { background: #450a0a; border-color: #7f1d1d; color: #fca5a5; }
        html.dark .alert-success { background: #064e3b; border-color: #065f46; color: #6ee7b7; }

        .dark-toggle { position: fixed; top: 16px; right: 16px; z-index: 10; width: 36px; height: 36px; border-radius: 10px; border: 1px solid rgba(0,0,0,0.1); background: rgba(255,255,255,0.5); backdrop-filter: blur(8px); display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.2s; }
        .dark-toggle:hover { background: rgba(255,255,255,0.8); }
        .dark-toggle svg { width: 16px; height: 16px; color: #64748b; }
        html.dark .dark-toggle { border-color: rgba(255,255,255,0.1); background: rgba(30,41,59,0.5); }
        html.dark .dark-toggle svg { color: #fbbf24; }
    </style>
</head>
<body>
    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>
    <div class="shape shape-3"></div>

    {{-- Dark mode toggle --}}
    <button class="dark-toggle" onclick="document.documentElement.classList.toggle('dark'); localStorage.setItem('student-dark', document.documentElement.classList.contains('dark'))" title="Toggle dark mode">
        <svg id="dm-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
    </button>

    <div class="login-card {{ $errors->any() ? 'shake' : '' }}">

        {{-- Header --}}
        <div class="header">
            <div class="header-icon">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                </svg>
            </div>
            <h1>Student Portal</h1>
            <p>Sign in with your index number and date of birth</p>
        </div>

        {{-- Alerts --}}
        @if(!empty($announcement ?? ''))
        <div class="alert" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;margin-bottom:16px">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
            <span>{{ $announcement }}</span>
        </div>
        @endif

        @if(session('success'))
        <div class="alert alert-success">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('success') }}</span>
        </div>
        @endif
        @if($errors->any())
        <div class="alert alert-error">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <div>@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
        </div>
        @endif

        {{-- Form --}}
        <form method="POST" action="{{ route('student.login.post') }}" id="loginForm">
            @csrf

            <div class="field">
                <label class="field-label">Index Number</label>
                <div class="input-wrap">
                    <span class="input-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2"/></svg></span>
                    <input type="text" name="index_number" value="{{ old('index_number') }}"
                           class="field-input mono {{ $errors->has('index_number') ? 'is-error' : '' }}"
                           placeholder="e.g. GHSHS/2026/00001" autofocus autocomplete="off" required>
                </div>
                @error('index_number')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label class="field-label">Date of Birth</label>
                <div class="input-wrap">
                    <span class="input-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" max="{{ date('Y-m-d') }}"
                           class="field-input {{ $errors->has('date_of_birth') ? 'is-error' : '' }}"
                           autocomplete="bday" required>
                </div>
                @error('date_of_birth')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="remember-row">
                <input type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
                <label for="remember">Keep me signed in</label>
            </div>

            <button type="submit" class="btn-submit" id="submitBtn">
                <span class="btn-label" style="display:flex;align-items:center;gap:7px">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                    Sign In
                </span>
                <svg class="btn-spinner" width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="rgba(255,255,255,.3)" stroke-width="3"/><path d="M12 2a10 10 0 0110 10" stroke="#fff" stroke-width="3" stroke-linecap="round"/></svg>
            </button>
        </form>

        {{-- Portal switcher --}}
        <div class="portal-switch">
            <p class="portal-switch-title">Other Portals</p>
            <div class="portal-links">
                <a href="{{ route('login') }}" class="portal-link">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Admin
                </a>
                <a href="{{ route('parent.login') }}" class="portal-link">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Parent
                </a>
            </div>
        </div>

        <div class="footer">
            <p>Powered by <strong style="font-weight:600"><span style="color:#1B75BC">Wonda</span><span style="color:#F5821F">Tek</span></strong></p>
        </div>
    </div>

<script>
if (localStorage.getItem('student-dark') === 'true') document.documentElement.classList.add('dark');
document.getElementById('loginForm').addEventListener('submit', function() { document.getElementById('submitBtn').classList.add('loading'); });
</script>
</body>
</html>
