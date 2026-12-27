<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Parent Portal — Sign In</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', system-ui, sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; position: relative; overflow: hidden; -webkit-font-smoothing: antialiased; background: #0f172a; }

        /* Animated dark gradient */
        body::before { content: ''; position: fixed; inset: 0; background: linear-gradient(135deg, #0f172a 0%, #064e3b 30%, #0f172a 60%, #1e293b 100%); background-size: 400% 400%; animation: darkShift 15s ease infinite; z-index: 0; }
        @keyframes darkShift { 0%,100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }

        /* Grid pattern */
        body::after { content: ''; position: fixed; inset: 0; background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.04) 1px, transparent 0); background-size: 32px 32px; z-index: 0; }

        /* Glow orbs */
        .orb { position: fixed; border-radius: 50%; z-index: 0; animation: orbFloat 18s ease-in-out infinite; filter: blur(60px); }
        .orb-1 { width: 300px; height: 300px; background: rgba(5,150,105,0.15); top: -50px; right: 10%; animation-delay: 0s; }
        .orb-2 { width: 250px; height: 250px; background: rgba(16,185,129,0.1); bottom: 10%; left: -50px; animation-delay: -6s; }
        .orb-3 { width: 180px; height: 180px; background: rgba(52,211,153,0.08); top: 40%; right: -30px; animation-delay: -12s; }
        @keyframes orbFloat { 0%,100% { transform: translate(0,0); } 33% { transform: translate(40px,-30px); } 66% { transform: translate(-25px,20px); } }

        /* Card */
        .login-card { position: relative; z-index: 1; width: 100%; max-width: 420px; background: rgba(30,41,59,0.7); backdrop-filter: blur(24px); border: 1px solid rgba(255,255,255,0.08); border-radius: 24px; padding: 40px 36px; box-shadow: 0 25px 60px rgba(0,0,0,0.3); animation: cardUp 0.5s cubic-bezier(0.22,1,0.36,1) both; }
        @keyframes cardUp { from { opacity: 0; transform: translateY(24px) scale(0.97); } to { opacity: 1; transform: translateY(0) scale(1); } }

        .shake { animation: shake 0.5s cubic-bezier(0.36,0.07,0.19,0.97) both; }
        @keyframes shake { 10%,90% { transform: translateX(-2px); } 20%,80% { transform: translateX(4px); } 30%,50%,70% { transform: translateX(-6px); } 40%,60% { transform: translateX(6px); } }

        /* Header */
        .header { text-align: center; margin-bottom: 32px; }
        .header-icon { width: 56px; height: 56px; border-radius: 16px; background: linear-gradient(135deg, #10b981, #059669); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; box-shadow: 0 8px 30px rgba(16,185,129,0.35); }
        .header-icon svg { width: 28px; height: 28px; color: #fff; }
        .header h1 { font-size: 22px; font-weight: 800; color: #f1f5f9; letter-spacing: -0.02em; }
        .header p { font-size: 13px; color: rgba(148,163,184,0.8); margin-top: 4px; }

        /* Alerts */
        .alert { display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px; border-radius: 12px; margin-bottom: 20px; font-size: 13px; }
        .alert-success { background: rgba(5,150,105,0.15); border: 1px solid rgba(5,150,105,0.3); color: #6ee7b7; }
        .alert-error { background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.3); color: #fca5a5; }
        .alert svg { width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px; }

        /* Fields */
        .field { margin-bottom: 18px; }
        .field-label { font-size: 11px; font-weight: 600; color: rgba(255,255,255,0.45); text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 6px; display: block; transition: color 0.2s; }
        .field:focus-within .field-label { color: #10b981; }

        .input-wrap { position: relative; }
        .input-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); pointer-events: none; }
        .input-icon svg { width: 16px; height: 16px; color: rgba(255,255,255,0.25); transition: color 0.2s; }
        .field:focus-within .input-icon svg { color: #10b981; }

        .field-input { width: 100%; height: 48px; padding: 0 14px 0 42px; border: 1.5px solid rgba(255,255,255,0.08); border-radius: 12px; font-size: 14px; font-family: inherit; color: #f1f5f9; background: rgba(255,255,255,0.06); transition: all 0.2s; outline: none; }
        .field-input:focus { border-color: #10b981; background: rgba(255,255,255,0.1); box-shadow: 0 0 0 4px rgba(16,185,129,0.15); }
        .field-input::placeholder { color: rgba(255,255,255,0.2); }
        .field-input.is-error { border-color: #ef4444; background: rgba(239,68,68,0.1); }

        .pwd-toggle { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: rgba(255,255,255,0.3); padding: 4px; display: flex; transition: color 0.2s; }
        .pwd-toggle:hover { color: rgba(255,255,255,0.7); }
        .pwd-toggle svg { width: 16px; height: 16px; }

        .field-note { display: flex; align-items: center; justify-content: space-between; margin-top: 6px; }
        .field-note p { font-size: 11px; color: rgba(255,255,255,0.25); }
        .field-note a { font-size: 11px; color: #10b981; text-decoration: none; font-weight: 600; transition: color 0.2s; }
        .field-note a:hover { color: #34d399; }

        /* Remember */
        .remember-row { display: flex; align-items: center; gap: 8px; margin-bottom: 22px; }
        .remember-row input { width: 16px; height: 16px; accent-color: #10b981; cursor: pointer; }
        .remember-row label { font-size: 13px; color: rgba(255,255,255,0.5); cursor: pointer; }

        /* Submit */
        .btn-submit { width: 100%; height: 48px; background: linear-gradient(135deg, #10b981, #059669); color: #fff; border: none; border-radius: 12px; font-family: inherit; font-size: 14px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.2s; position: relative; overflow: hidden; }
        .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 8px 30px rgba(16,185,129,0.4); }
        .btn-submit:active { transform: translateY(0); }
        .btn-submit.loading { pointer-events: none; opacity: 0.7; }
        .btn-submit.loading .btn-label { display: none; }
        .btn-submit.loading .btn-spinner { display: block; }
        .btn-submit svg { width: 16px; height: 16px; }
        .btn-spinner { display: none; animation: spin 0.7s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Portal switcher */
        .portal-switch { margin-top: 24px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.06); }
        .portal-switch-title { font-size: 10px; font-weight: 600; color: rgba(255,255,255,0.25); text-transform: uppercase; letter-spacing: 0.1em; text-align: center; margin-bottom: 10px; }
        .portal-links { display: flex; gap: 8px; }
        .portal-link { flex: 1; display: flex; align-items: center; justify-content: center; gap: 6px; padding: 10px; border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; text-decoration: none; font-size: 12px; font-weight: 500; color: rgba(255,255,255,0.4); transition: all 0.2s; background: rgba(255,255,255,0.03); }
        .portal-link:hover { border-color: #10b981; color: #10b981; background: rgba(16,185,129,0.08); transform: translateY(-1px); }
        .portal-link svg { width: 14px; height: 14px; }

        .footer { text-align: center; margin-top: 20px; font-size: 11px; color: rgba(255,255,255,0.2); }
    </style>
</head>
<body>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>

    <div class="login-card {{ $errors->any() ? 'shake' : '' }}">

        <div class="header">
            <div class="header-icon">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <h1>Parent Portal</h1>
            <p>Track your ward's academic progress</p>
        </div>

        @if(session('success'))
        <div class="alert alert-success">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('success') }}</span>
        </div>
        @endif
        @if($errors->any())
        <div class="alert alert-error">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
        </div>
        @endif

        <form method="POST" action="{{ route('parent.login.post') }}" id="loginForm">
            @csrf

            <div class="field">
                <label class="field-label">Email Address</label>
                <div class="input-wrap">
                    <span class="input-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></span>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="field-input {{ $errors->has('email') ? 'is-error' : '' }}"
                           placeholder="your@email.com" autocomplete="email">
                </div>
            </div>

            <div class="field">
                <label class="field-label">Password</label>
                <div class="input-wrap">
                    <span class="input-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg></span>
                    <input type="password" name="password" id="pwdInput" required
                           class="field-input {{ $errors->has('password') ? 'is-error' : '' }}"
                           placeholder="••••••••" autocomplete="current-password" style="padding-right:42px">
                    <button type="button" class="pwd-toggle" onclick="togglePwd()" tabindex="-1">
                        <svg id="eyeIcon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
                <div class="field-note">
                    <p>Sent when your ward submitted their form.</p>
                    <a href="{{ route('parent.forgot') }}">Forgot?</a>
                </div>
            </div>

            <div class="remember-row">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember">Remember me</label>
            </div>

            <button type="submit" class="btn-submit" id="submitBtn">
                <span class="btn-label" style="display:flex;align-items:center;gap:7px">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                    Sign In
                </span>
                <svg class="btn-spinner" width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="rgba(255,255,255,.3)" stroke-width="3"/><path d="M12 2a10 10 0 0110 10" stroke="#fff" stroke-width="3" stroke-linecap="round"/></svg>
            </button>
        </form>

        <div class="portal-switch">
            <p class="portal-switch-title">Other Portals</p>
            <div class="portal-links">
                <a href="{{ route('login') }}" class="portal-link">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Admin
                </a>
                <a href="{{ route('student.login') }}" class="portal-link">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                    Student
                </a>
            </div>
        </div>

        <div class="footer">
            <p>Powered by <strong style="font-weight:600"><span style="color:#1B75BC">Wonda</span><span style="color:#F5821F">Tek</span></strong></p>
        </div>
    </div>

<script>
function togglePwd() {
    const i = document.getElementById('pwdInput'), e = document.getElementById('eyeIcon');
    if (i.type === 'password') { i.type = 'text'; e.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>'; }
    else { i.type = 'password'; e.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>'; }
}
document.getElementById('loginForm').addEventListener('submit', function() { document.getElementById('submitBtn').classList.add('loading'); });
</script>
</body>
</html>
