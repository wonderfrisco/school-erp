<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — {{ config('app.name', 'School ERP') }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --green:      {{ $primaryColor ?? '#059669' }};
            --green-dark: color-mix(in srgb, {{ $primaryColor ?? '#059669' }} 85%, black);
            --green-xd:   color-mix(in srgb, {{ $primaryColor ?? '#059669' }} 70%, black);
            --green-lt:   color-mix(in srgb, {{ $primaryColor ?? '#059669' }} 15%, white);
            --slate-950:  #020617;
            --slate-900:  #0f172a;
            --slate-800:  #1e293b;
            --slate-700:  #334155;
            --slate-500:  #64748b;
            --slate-400:  #94a3b8;
            --slate-200:  #e2e8f0;
            --slate-100:  #f1f5f9;
            --slate-50:   #f8fafc;
            --white:      #ffffff;
            --red:        #ef4444;
            --red-bg:     #fef2f2;
            --red-border: #fecaca;
        }

        html, body {
            height: 100%;
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--slate-50);
            color: var(--slate-900);
            -webkit-font-smoothing: antialiased;
        }

        /* ── Two-column shell ── */
        .shell {
            display: grid;
            grid-template-columns: 1fr 460px;
            min-height: 100vh;
        }

        /* ══ LEFT PANEL ══ */
        .panel-left {
            position: relative;
            @if(($loginStyle ?? 'gradient') === 'solid')
            background: {{ $primaryColor ?? '#059669' }};
            @elseif(($loginStyle ?? 'gradient') === 'image' && !empty($loginBgImage))
            background: url('{{ asset('storage/' . $loginBgImage) }}') center/cover no-repeat;
            @else
            background: linear-gradient(160deg, var(--slate-900) 0%, #0d2137 55%, #0a1f2e 100%);
            @endif
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 48px 56px;
            overflow: hidden;
        }

        /* Emerald glow blob */
        .panel-left::before {
            content: '';
            position: absolute;
            width: 480px;
            height: 480px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(5,150,105,.22) 0%, transparent 70%);
            top: -80px;
            left: -80px;
            pointer-events: none;
        }

        /* Bottom glow */
        .panel-left::after {
            content: '';
            position: absolute;
            width: 360px;
            height: 360px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(5,150,105,.14) 0%, transparent 70%);
            bottom: -60px;
            right: -60px;
            pointer-events: none;
        }

        /* Dot grid */
        .dot-grid {
            position: absolute;
            inset: 0;
            background-image: radial-gradient(circle, rgba(255,255,255,.045) 1px, transparent 1px);
            background-size: 28px 28px;
            pointer-events: none;
        }

        /* Decorative ring */
        .ring {
            position: absolute;
            border-radius: 50%;
            border: 1px solid rgba(5,150,105,.2);
            pointer-events: none;
        }
        .ring-1 { width: 320px; height: 320px; top: 50%; left: 58%; transform: translate(-50%,-50%); }
        .ring-2 { width: 520px; height: 520px; top: 50%; left: 58%; transform: translate(-50%,-50%); border-color: rgba(5,150,105,.09); }

        .panel-left-content { position: relative; z-index: 1; }

        /* Brand badge */
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 64px;
        }

        .brand-icon {
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .brand-name {
            font-size: 15px;
            font-weight: 600;
            color: rgba(255,255,255,.9);
            letter-spacing: -.01em;
        }

        .brand-sub {
            font-size: 11px;
            color: rgba(255,255,255,.35);
            font-weight: 400;
            margin-top: 1px;
        }

        /* Headline */
        .headline { margin-bottom: 32px; }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--green);
            margin-bottom: 18px;
        }

        .eyebrow-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--green);
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50%       { opacity: .5; transform: scale(.8); }
        }

        .headline h1 {
            font-size: clamp(32px, 3.5vw, 48px);
            font-weight: 700;
            line-height: 1.1;
            color: #fff;
            letter-spacing: -.03em;
        }

        .headline h1 em {
            font-style: normal;
            color: var(--green);
        }

        .headline p {
            margin-top: 16px;
            font-size: 14.5px;
            color: rgba(255,255,255,.38);
            line-height: 1.7;
            max-width: 340px;
            font-weight: 400;
        }

        /* Feature list */
        .features { display: flex; flex-direction: column; gap: 14px; margin-top: 40px; }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .feature-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(5,150,105,.15);
            border: 1px solid rgba(5,150,105,.25);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .feature-icon svg { width: 15px; height: 15px; color: var(--green); }

        .feature-text {
            font-size: 13px;
            color: rgba(255,255,255,.5);
            font-weight: 400;
        }

        .feature-text strong {
            color: rgba(255,255,255,.8);
            font-weight: 500;
            display: block;
            font-size: 13px;
        }

        /* Bottom separator */
        .panel-bottom {
            position: relative;
            z-index: 1;
            padding-top: 32px;
            border-top: 1px solid rgba(255,255,255,.07);
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .security-badge {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 11.5px;
            color: rgba(255,255,255,.28);
        }

        .security-badge svg { width: 13px; height: 13px; color: var(--green); opacity: .7; }

        /* ══ RIGHT PANEL ══ */
        .panel-right {
            background: var(--white);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 48px 44px;
            border-left: 1px solid rgba(0,0,0,.06);
            position: relative;
        }

        .form-wrap {
            width: 100%;
            max-width: 360px;
            animation: slideUp .4s cubic-bezier(.22,1,.36,1) both;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .shake { animation: shake 0.5s cubic-bezier(0.36,0.07,0.19,0.97) both; }
        @keyframes shake { 10%,90% { transform: translateX(-2px); } 20%,80% { transform: translateX(4px); } 30%,50%,70% { transform: translateX(-6px); } 40%,60% { transform: translateX(6px); } }

        /* Form header */
        .form-header { margin-bottom: 32px; }

        .form-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: var(--green-lt);
            color: var(--green-xd);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .07em;
            text-transform: uppercase;
            padding: 3px 10px;
            border-radius: 20px;
            margin-bottom: 14px;
        }

        .form-title {
            font-size: 26px;
            font-weight: 700;
            color: var(--slate-900);
            letter-spacing: -.025em;
            line-height: 1.15;
        }

        .form-subtitle {
            margin-top: 6px;
            font-size: 13.5px;
            color: var(--slate-400);
            font-weight: 400;
        }

        /* Error banner */
        .error-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: var(--red-bg);
            border: 1px solid var(--red-border);
            border-radius: 10px;
            padding: 11px 14px;
            margin-bottom: 20px;
        }

        .error-banner svg {
            width: 15px;
            height: 15px;
            color: var(--red);
            flex-shrink: 0;
            margin-top: 1px;
        }

        .error-banner span {
            font-size: 13px;
            color: #991b1b;
            line-height: 1.5;
        }

        /* Fields */
        .field { margin-bottom: 16px; }

        .field-label {
            font-size: 12.5px;
            font-weight: 500;
            color: var(--slate-700);
            margin-bottom: 6px;
            display: block;
        }

        .input-wrap { position: relative; }

        .input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
        }

        .input-icon svg { width: 15px; height: 15px; color: var(--slate-400); }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            height: 44px;
            padding: 0 42px 0 38px;
            border: 1px solid var(--slate-200);
            border-radius: 9px;
            font-size: 13.5px;
            font-family: 'Inter', sans-serif;
            color: var(--slate-900);
            background: var(--slate-50);
            transition: border-color .15s, box-shadow .15s, background .15s;
            outline: none;
        }

        input:focus {
            border-color: var(--green);
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(5,150,105,.12);
        }

        input.is-error {
            border-color: var(--red);
            background: var(--red-bg);
        }

        /* Password toggle */
        .pwd-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--slate-400);
            padding: 5px;
            display: flex;
            align-items: center;
            transition: color .15s;
        }

        .pwd-toggle:hover { color: var(--slate-600); }
        .pwd-toggle svg { width: 15px; height: 15px; }

        /* Options row */
        .options-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
            margin-top: 4px;
        }

        .remember-wrap {
            display: flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
        }

        .remember-wrap input[type="checkbox"] {
            width: 14px;
            height: 14px;
            padding: 0;
            border-radius: 4px;
            accent-color: var(--green);
            cursor: pointer;
        }

        .remember-wrap span {
            font-size: 13px;
            color: var(--slate-500);
            user-select: none;
        }

        /* Submit button */
        .btn-submit {
            width: 100%;
            height: 44px;
            background: var(--green);
            color: var(--white);
            border: none;
            border-radius: 9px;
            font-family: 'Inter', sans-serif;
            font-size: 13.5px;
            font-weight: 600;
            letter-spacing: .01em;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            transition: background .15s, transform .12s, box-shadow .15s;
            position: relative;
            overflow: hidden;
        }

        .btn-submit:hover {
            background: var(--green-dark);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(5,150,105,.35);
        }

        .btn-submit:active { transform: translateY(0); }
        .btn-submit svg { width: 15px; height: 15px; }

        /* Loading */
        .btn-submit.loading { pointer-events: none; opacity: .75; }
        .btn-submit.loading .btn-text { display: none; }
        .btn-submit.loading .spinner { display: block; }
        .spinner { display: none; animation: spin .7s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 22px 0;
        }

        .divider-line { flex: 1; height: 1px; background: var(--slate-200); }

        .divider-text {
            font-size: 11px;
            color: var(--slate-400);
            font-weight: 500;
            letter-spacing: .06em;
        }

        /* Portal links */
        .portal-links { display: flex; flex-direction: column; gap: 8px; }

        .portal-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 14px;
            border: 1px solid var(--slate-200);
            border-radius: 9px;
            text-decoration: none;
            transition: border-color .15s, background .15s, transform .1s;
            cursor: pointer;
            background: var(--white);
        }

        .portal-link:hover {
            border-color: var(--green);
            background: rgba(5,150,105,.03);
            transform: translateX(2px);
        }

        .portal-link-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .portal-link-icon {
            width: 30px;
            height: 30px;
            border-radius: 7px;
            background: var(--slate-100);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .portal-link-icon svg { width: 14px; height: 14px; color: var(--slate-500); }

        .portal-link-label {
            font-size: 13px;
            font-weight: 500;
            color: var(--slate-700);
        }

        .portal-link-sub {
            font-size: 11px;
            color: var(--slate-400);
            margin-top: 1px;
        }

        .portal-link-arrow {
            color: var(--slate-300);
            transition: color .15s, transform .15s;
        }

        .portal-link:hover .portal-link-arrow {
            color: var(--green);
            transform: translateX(2px);
        }

        .portal-link-arrow svg { width: 14px; height: 14px; }

        /* Footer */
        .form-footer {
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid var(--slate-100);
            text-align: center;
        }

        .form-footer p {
            font-size: 11px;
            color: var(--slate-400);
            line-height: 1.6;
        }

        /* ── Responsive ── */
        @media (max-width: 860px) {
            .shell { grid-template-columns: 1fr; }
            .panel-left { display: none; }
            .panel-right { padding: 36px 24px; align-items: center; }
        }
    </style>
</head>
<body>
<div class="shell">

    {{-- ══ LEFT PANEL ══ --}}
    <div class="panel-left">
        @if(($loginStyle ?? 'gradient') !== 'gradient')
        <div style="position:absolute;inset:0;background:rgba(0,0,0,.55);z-index:0"></div>
        @endif
        <canvas id="particles" style="position:absolute;inset:0;z-index:0;pointer-events:none"></canvas>
        <div class="dot-grid"></div>
        <div class="ring ring-1"></div>
        <div class="ring ring-2"></div>

        <div class="panel-left-content">
            {{-- Brand --}}
            <div class="brand">
                <div class="brand-icon">
                    <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'School ERP') }}" style="width:100%;height:100%;object-fit:contain">
                </div>
                <div>
                    <div class="brand-name">{{ config('app.name', 'School ERP') }}</div>
                    <div class="brand-sub">Administration System</div>
                </div>
            </div>

            {{-- Headline --}}
            <div class="headline">
                <div class="eyebrow">
                    <span class="eyebrow-dot"></span>
                    Administration Portal
                </div>
                <h1>Manage your school<br>with <em>confidence</em></h1>
                <p>A complete platform for student admissions, academic records, finance, staff, and more — all in one secure place.</p>
            </div>

            {{-- Feature list --}}
            <div class="features">
                <div class="feature-item">
                    <div class="feature-icon">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="feature-text">
                        <strong>Student Lifecycle Management</strong>
                        Admissions, grades, attendance & health records
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </div>
                    <div class="feature-text">
                        <strong>Real-time Dashboards</strong>
                        Finance, analytics, reports & insights
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <div class="feature-text">
                        <strong>Role-based Access Control</strong>
                        Granular permissions per staff member
                    </div>
                </div>
            </div>
        </div>

        {{-- Bottom security note --}}
        <div class="panel-bottom">
            <div class="security-badge">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                Encrypted &amp; Secure
            </div>
            <div class="security-badge">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                Authorised Personnel Only
            </div>
        </div>
    </div>

    {{-- ══ RIGHT PANEL ══ --}}
    <div class="panel-right">
        <div class="form-wrap {{ $errors->any() ? 'shake' : '' }}">

            @php($mode = $mode ?? 'password')
            <div class="form-header">
                <div class="form-tag">
                    <svg width="9" height="9" viewBox="0 0 24 24" fill="currentColor">
                        <circle cx="12" cy="12" r="10"/>
                    </svg>
                    {{ $mode === 'password' ? 'Admin Access' : 'Staff Access' }}
                </div>
                @if($mode === 'code')
                <h2 class="form-title">Sign in with a code</h2>
                <p class="form-subtitle">Enter your staff ID and we'll text a 6-digit code to the phone number on your staff record.</p>
                @elseif($mode === 'verify')
                <h2 class="form-title">Enter your code</h2>
                <p class="form-subtitle">If {{ $staffLabel }} can sign in this way, a 6-digit code is on its way by SMS. It expires in 10 minutes.</p>
                @else
                <h2 class="form-title">Welcome back</h2>
                <p class="form-subtitle">Sign in to your administration dashboard</p>
                @endif
            </div>

            @if ($errors->any())
                <div class="error-banner">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @elseif (session('warning'))
                <div class="error-banner" style="background:#fffbeb;border-color:#fde68a">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color:#d97706">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span style="color:#92400e">{{ session('warning') }}</span>
                </div>
            @elseif (session('status'))
                <div class="error-banner" style="background:#ecfdf5;border-color:#a7f3d0">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color:#059669">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span style="color:#065f46">{{ session('status') }}</span>
                </div>
            @endif

            @if($mode === 'code')
            <form method="POST" action="{{ route('login.code.send') }}" id="loginForm">
                @csrf
                <div class="field">
                    <label class="field-label" for="staffIdInput">Staff ID</label>
                    <div class="input-wrap">
                        <span class="input-icon">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                            </svg>
                        </span>
                        <input type="text" id="staffIdInput" name="staff_id" value="{{ old('staff_id') }}"
                            class="{{ $errors->has('staff_id') ? 'is-error' : '' }}"
                            placeholder="e.g. STF0012" autofocus autocomplete="username" required maxlength="50">
                    </div>
                </div>
                {{-- Submit --}}
                <button type="submit" class="btn-submit" id="submitBtn">
                    <span class="btn-text" style="display:flex;align-items:center;gap:7px;">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                        Text me a code
                    </span>
                    <svg class="spinner" width="18" height="18" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="10" stroke="rgba(255,255,255,.3)" stroke-width="3"/>
                        <path d="M12 2a10 10 0 0110 10" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                </button>
            </form>
            <p style="margin-top:16px;font-size:13px;color:#64748b;text-align:center">
                Admin or finance account? <a href="{{ route('login') }}" style="color:var(--green);font-weight:600;text-decoration:none">Sign in with your password</a>
            </p>
            @elseif($mode === 'verify')
            <form method="POST" action="{{ route('login.code.verify.post') }}" id="loginForm">
                @csrf
                <div class="field">
                    <label class="field-label" for="codeInput">6-digit code</label>
                    <div class="input-wrap">
                        <span class="input-icon">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                        </span>
                        <input type="text" id="codeInput" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="10"
                            class="{{ $errors->has('code') ? 'is-error' : '' }}"
                            placeholder="123456" autofocus autocomplete="one-time-code" required
                            style="letter-spacing:.3em;font-weight:600">
                    </div>
                </div>
                {{-- Submit --}}
                <button type="submit" class="btn-submit" id="submitBtn">
                    <span class="btn-text" style="display:flex;align-items:center;gap:7px;">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                        Verify and sign in
                    </span>
                    <svg class="spinner" width="18" height="18" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="10" stroke="rgba(255,255,255,.3)" stroke-width="3"/>
                        <path d="M12 2a10 10 0 0110 10" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                </button>
            </form>
            <div style="margin-top:16px;display:flex;justify-content:space-between;align-items:center;font-size:13px;color:#64748b">
                <a href="{{ route('login.code') }}" style="color:#64748b;text-decoration:none">&larr; Use a different staff ID</a>
                <form method="POST" action="{{ route('login.code.resend') }}" style="display:inline">
                    @csrf
                    <button type="submit" style="background:none;border:0;color:var(--green);font-weight:600;cursor:pointer;font-size:13px;font-family:inherit">Send a new code</button>
                </form>
            </div>
            @else
            <form method="POST" action="{{ route('login.post') }}" id="loginForm">
                @csrf

                {{-- Email / Username --}}
                <div class="field">
                    <label class="field-label" for="loginInput">Email or Username</label>
                    <div class="input-wrap">
                        <span class="input-icon">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </span>
                        <input type="text" id="loginInput" name="login" value="{{ old('login') }}"
                            class="{{ $errors->has('login') ? 'is-error' : '' }}"
                            placeholder="admin@school.edu.gh"
                            autofocus autocomplete="username" required>
                    </div>
                </div>

                {{-- Password --}}
                <div class="field">
                    <label class="field-label" for="pwdInput">Password</label>
                    <div class="input-wrap">
                        <span class="input-icon">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </span>
                        <input type="password" id="pwdInput" name="password"
                            class="{{ $errors->has('password') ? 'is-error' : '' }}"
                            placeholder="••••••••••"
                            autocomplete="current-password" required>
                        <button type="button" class="pwd-toggle" onclick="togglePwd()" tabindex="-1" aria-label="Toggle password visibility">
                            <svg id="eyeIcon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Options --}}
                <div class="options-row">
                    <label class="remember-wrap">
                        <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                        <span>Keep me signed in</span>
                    </label>
                    <a href="{{ route('password.forgot') }}" style="font-size:13px;color:#64748b;text-decoration:none;transition:color .2s;" onmouseover="this.style.color='#059669'" onmouseout="this.style.color='#64748b'">Forgot password?</a>
                </div>

                {{-- Submit --}}
                <button type="submit" class="btn-submit" id="submitBtn">
                    <span class="btn-text" style="display:flex;align-items:center;gap:7px;">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                        Sign in to Dashboard
                    </span>
                    <svg class="spinner" width="18" height="18" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="10" stroke="rgba(255,255,255,.3)" stroke-width="3"/>
                        <path d="M12 2a10 10 0 0110 10" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                </button>
            </form>
            @if($codeLogin ?? false)
            <p style="margin-top:16px;font-size:13px;color:#64748b;text-align:center">
                Teaching or support staff? <a href="{{ route('login.code') }}" style="color:var(--green);font-weight:600;text-decoration:none">Sign in with your staff ID and an SMS code</a>
            </p>
            @endif
            @endif

            {{-- Divider --}}
            <div class="divider">
                <div class="divider-line"></div>
                <span class="divider-text">Other portals</span>
                <div class="divider-line"></div>
            </div>

            {{-- Portal links --}}
            <div class="portal-links">
                <a href="{{ route('student.login') }}" class="portal-link">
                    <div class="portal-link-left">
                        <div class="portal-link-icon">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <div>
                            <div class="portal-link-label">Student Portal</div>
                            <div class="portal-link-sub">Grades, documents &amp; admissions</div>
                        </div>
                    </div>
                    <div class="portal-link-arrow">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </div>
                </a>

                <a href="{{ route('parent.login') }}" class="portal-link">
                    <div class="portal-link-left">
                        <div class="portal-link-icon">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="portal-link-label">Parent Portal</div>
                            <div class="portal-link-sub">Track your child's progress</div>
                        </div>
                    </div>
                    <div class="portal-link-arrow">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </div>
                </a>
            </div>

            <div class="form-footer">
                <p>Protected system &mdash; authorised personnel only.<br>Unauthorised access is strictly prohibited.</p>
                <p style="margin-top:10px">Powered by <strong style="font-weight:600"><span style="color:#1B75BC">Wonda</span><span style="color:#F5821F">Tek</span></strong></p>
            </div>
        </div>
    </div>

</div>

<script>
    function togglePwd() {
        const input = document.getElementById('pwdInput');
        const icon  = document.getElementById('eyeIcon');
        if (input.type === 'password') {
            input.type = 'text';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>';
        } else {
            input.type = 'password';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
        }
    }

    document.getElementById('loginForm').addEventListener('submit', function () {
        document.getElementById('submitBtn').classList.add('loading');
    });

    // Particle animation
    (function() {
        var c = document.getElementById('particles');
        if (!c) return;
        var ctx = c.getContext('2d');
        var particles = [];
        var count = 60;
        var mouse = { x: -999, y: -999 };

        function resize() {
            var panel = c.parentElement;
            c.width = panel.offsetWidth;
            c.height = panel.offsetHeight;
        }
        resize();
        window.addEventListener('resize', resize);

        c.parentElement.addEventListener('mousemove', function(e) {
            var r = c.getBoundingClientRect();
            mouse.x = e.clientX - r.left;
            mouse.y = e.clientY - r.top;
        });
        c.parentElement.addEventListener('mouseleave', function() {
            mouse.x = -999; mouse.y = -999;
        });

        for (var i = 0; i < count; i++) {
            particles.push({
                x: Math.random() * c.width,
                y: Math.random() * c.height,
                vx: (Math.random() - 0.5) * 0.4,
                vy: (Math.random() - 0.5) * 0.4,
                r: Math.random() * 2 + 0.5,
                o: Math.random() * 0.4 + 0.1,
            });
        }

        function draw() {
            ctx.clearRect(0, 0, c.width, c.height);
            for (var i = 0; i < particles.length; i++) {
                var p = particles[i];
                p.x += p.vx;
                p.y += p.vy;
                if (p.x < 0) p.x = c.width;
                if (p.x > c.width) p.x = 0;
                if (p.y < 0) p.y = c.height;
                if (p.y > c.height) p.y = 0;

                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = 'rgba(255,255,255,' + p.o + ')';
                ctx.fill();

                // Connect nearby particles
                for (var j = i + 1; j < particles.length; j++) {
                    var q = particles[j];
                    var dx = p.x - q.x, dy = p.y - q.y;
                    var dist = Math.sqrt(dx * dx + dy * dy);
                    if (dist < 120) {
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(q.x, q.y);
                        ctx.strokeStyle = 'rgba(255,255,255,' + (0.08 * (1 - dist / 120)) + ')';
                        ctx.lineWidth = 0.5;
                        ctx.stroke();
                    }
                }

                // Mouse interaction — particles near cursor glow brighter and connect
                var mdx = p.x - mouse.x, mdy = p.y - mouse.y;
                var mdist = Math.sqrt(mdx * mdx + mdy * mdy);
                if (mdist < 150) {
                    ctx.beginPath();
                    ctx.moveTo(p.x, p.y);
                    ctx.lineTo(mouse.x, mouse.y);
                    ctx.strokeStyle = 'rgba(255,255,255,' + (0.15 * (1 - mdist / 150)) + ')';
                    ctx.lineWidth = 0.8;
                    ctx.stroke();

                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.r + 1, 0, Math.PI * 2);
                    ctx.fillStyle = 'rgba(255,255,255,' + (0.3 * (1 - mdist / 150)) + ')';
                    ctx.fill();
                }
            }
            requestAnimationFrame(draw);
        }
        draw();
    })();
</script>
<script>
// Auto-refresh page before CSRF token expires (every 90 minutes)
setTimeout(function(){ location.reload(); }, 90 * 60 * 1000);
</script>
</body>
</html>
