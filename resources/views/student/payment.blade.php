<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admission Payment — {{ $student->school->name ?? config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --green:    #059669;
            --green-dk: #047857;
            --ink:      #0f1a16;
            --ink-2:    #374151;
            --ink-3:    #6b7280;
        }
        html, body {
            height: 100%; overflow: hidden;
            font-family: 'Inter', system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        body {
            background: linear-gradient(145deg, #022c22 0%, #064e3b 40%, #065f46 100%);
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            padding: 12px 16px;
            gap: 10px;
        }
        body::before {
            content: ''; position: fixed; inset: 0; pointer-events: none;
            background-image: radial-gradient(circle, rgba(255,255,255,.04) 1px, transparent 1px);
            background-size: 28px 28px;
        }

        /* ── School header ── */
        .school-header {
            display: flex; align-items: center; gap: 10px;
            z-index: 1;
        }
        .logo-ring {
            width: 40px; height: 40px; flex-shrink: 0;
            background: rgba(255,255,255,.12);
            border: 1.5px solid rgba(255,255,255,.25);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            overflow: hidden;
        }
        .logo-ring img { width: 100%; height: 100%; object-fit: cover; }
        .logo-ring-fallback { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 800; color: #fff; }
        .school-name { font-family: 'Syne', sans-serif; font-size: 15px; font-weight: 700; color: #fff; }
        .school-tag  { font-size: 10px; color: rgba(255,255,255,.45); letter-spacing: .08em; text-transform: uppercase; }

        /* ── Card ── */
        .card {
            background: #fff; border-radius: 20px;
            box-shadow: 0 24px 64px rgba(0,0,0,.4);
            overflow: hidden; width: 100%; max-width: 460px;
            z-index: 1;
        }

        /* Banner */
        .banner {
            background: linear-gradient(135deg, var(--green) 0%, var(--green-dk) 100%);
            padding: 14px 20px; position: relative; overflow: hidden;
        }
        .banner::after {
            content: ''; position: absolute; right: -20px; top: -20px;
            width: 90px; height: 90px; border-radius: 50%;
            background: rgba(255,255,255,.06);
        }
        .banner-label { font-size: 9px; font-weight: 700; letter-spacing: .12em; color: rgba(255,255,255,.55); text-transform: uppercase; margin-bottom: 3px; }
        .banner-name  { font-family: 'Syne', sans-serif; font-size: 17px; font-weight: 700; color: #fff; }
        .banner-meta  { display: flex; align-items: center; gap: 6px; margin-top: 5px; flex-wrap: wrap; }
        .tag       { background: rgba(255,255,255,.18); color: #fff; font-size: 10px; font-family: monospace; font-weight: 600; padding: 2px 8px; border-radius: 5px; }
        .tag-plain { color: rgba(255,255,255,.65); font-size: 11px; }

        /* Body */
        .body { padding: 16px 20px; display: flex; flex-direction: column; gap: 12px; }

        /* Alerts */
        .alert { display: flex; align-items: flex-start; gap: 8px; padding: 10px 12px; border-radius: 10px; font-size: 12px; line-height: 1.4; }
        .alert-error   { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #065f46; }
        .alert svg { width: 14px; height: 14px; flex-shrink: 0; margin-top: 1px; }

        /* Amount */
        .amount-box {
            background: linear-gradient(135deg, #f0fdf4, #dcfce7);
            border: 1.5px solid #bbf7d0; border-radius: 12px;
            padding: 8px 14px; text-align: center;
        }
        .amount-label { font-size: 9px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--green); margin-bottom: 2px; }
        .amount-value { font-family: 'Syne', sans-serif; font-size: clamp(22px, 7vw, 30px); font-weight: 800; color: var(--green-dk); line-height: 1; }
        .amount-note  { font-size: 10px; color: #6b7280; margin-top: 2px; }

        /* Email field */
        .field {}
        .field-label { display: block; font-size: 11px; font-weight: 600; color: var(--ink-2); margin-bottom: 4px; }
        .prefilled-note { font-size: 10px; color: var(--green); font-weight: 500; margin-bottom: 3px; }
        .field-wrap { position: relative; }
        .field-icon { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #9ca3af; pointer-events: none; }
        .field-icon svg { width: 14px; height: 14px; }
        .field-input {
            width: 100%; height: 40px; padding: 0 10px 0 34px;
            border: 1.5px solid #e5e7eb; border-radius: 9px;
            font-size: 13px; font-family: 'Inter', sans-serif; color: var(--ink);
            background: #fafafa; outline: none;
            transition: border-color .15s, box-shadow .15s;
        }
        .field-input:focus { border-color: var(--green); background: #fff; box-shadow: 0 0 0 3px rgba(5,150,105,.1); }
        .field-note { font-size: 10px; color: #9ca3af; margin-top: 3px; }

        /* Steps */
        .steps-label { font-size: 9px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #9ca3af; margin-top: 4px; margin-bottom: 8px; padding-top: 10px; border-top: 1px solid #f3f4f6; }
        .steps { display: flex; }
        .step { flex: 1; display: flex; flex-direction: column; align-items: center; text-align: center; position: relative; }
        .step:not(:last-child)::after {
            content: ''; position: absolute; top: 12px; left: calc(50% + 12px);
            width: calc(100% - 24px); height: 1.5px;
            background: linear-gradient(to right, #bbf7d0, #e5e7eb);
        }
        .step-circle {
            width: 24px; height: 24px; border-radius: 50%;
            border: 1.5px solid #bbf7d0; background: #f0fdf4;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 5px; z-index: 1;
        }
        .step-circle svg { width: 11px; height: 11px; color: var(--green); }
        .step-title { font-size: 10px; font-weight: 700; color: var(--ink-2); }
        .step-text  { font-size: 9.5px; color: var(--ink-3); line-height: 1.3; margin-top: 1px; }

        /* Pay button */
        .btn-pay {
            width: 100%; height: 46px;
            background: linear-gradient(135deg, var(--green), var(--green-dk));
            color: #fff; border: none; border-radius: 12px;
            font-family: 'Syne', sans-serif; font-size: 14px; font-weight: 700;
            letter-spacing: .02em; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 7px;
            box-shadow: 0 4px 20px rgba(5,150,105,.4);
            transition: transform .12s, box-shadow .12s;
        }
        .btn-pay:hover  { transform: translateY(-1px); box-shadow: 0 6px 24px rgba(5,150,105,.45); }
        .btn-pay.loading { pointer-events: none; opacity: .8; }
        .btn-text { display: flex; align-items: center; gap: 7px; }
        .btn-pay.loading .btn-text { display: none !important; }
        .btn-pay.loading .spinner  { display: flex; }
        .spinner { display: none; align-items: center; gap: 7px; font-size: 13px; }

        /* Trust strip */
        .trust-strip { display: flex; align-items: center; justify-content: center; gap: 10px; flex-wrap: wrap; }
        .trust-item { display: flex; align-items: center; gap: 4px; font-size: 10px; color: #9ca3af; }
        .trust-item svg { width: 11px; height: 11px; }
        .trust-divider { width: 1px; height: 10px; background: #e5e7eb; }

        /* Logout */
        .logout-wrap { z-index: 1; }
        .btn-logout { background: none; border: none; color: rgba(255,255,255,.35); font-size: 11px; cursor: pointer; transition: color .15s; padding: 4px; }
        .btn-logout:hover { color: rgba(255,255,255,.65); }

        @keyframes spin { to { transform: rotate(360deg); } }
        .spin-svg { animation: spin .7s linear infinite; }
    </style>
</head>
<body>

    {{-- School Header (inline, compact) --}}
    <div class="school-header">
        <div class="logo-ring">
            @if($student->school?->logo && file_exists(storage_path('app/public/' . $student->school->logo)))
                <img src="{{ asset('storage/' . $student->school->logo) }}" alt="">
            @else
                <span class="logo-ring-fallback">{{ strtoupper(substr($student->school->name ?? 'S', 0, 1)) }}</span>
            @endif
        </div>
        <div>
            <p class="school-name">{{ $student->school->name ?? config('app.name') }}</p>
            <p class="school-tag">Admission Processing Fee</p>
        </div>
    </div>

    {{-- Card --}}
    <div class="card">

        {{-- Student banner --}}
        <div class="banner">
            <p class="banner-label">Student</p>
            <h2 class="banner-name">{{ strtoupper($student->full_name) }}</h2>
            <div class="banner-meta">
                <span class="tag">{{ $student->index_number }}</span>
                @if($student->program)<span class="tag-plain">{{ $student->program->name }}</span>@endif
                @if($student->status)<span class="tag-plain">{{ $student->status }}</span>@endif
            </div>
        </div>

        <div class="body">

            {{-- Alerts --}}
            @if(session('success'))
            <div class="alert alert-success">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
            @endif
            @if($errors->any())
            <div class="alert alert-error">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
            @endif

            {{-- Amount --}}
            <div class="amount-box">
                <p class="amount-label">Amount Due</p>
                <p class="amount-value">{{ school_currency() }} {{ number_format($feeGhs, 2) }}</p>
                <p class="amount-note">One-time &middot; Non-refundable</p>
            </div>

            {{-- Payment form --}}
            <form method="POST" action="{{ route('student.payment.initialize') }}" id="payForm" novalidate>
                @csrf

@php
    $gwName    = match($gateway) { 'hubtel' => 'Hubtel', 'flutterwave' => 'Flutterwave', default => 'Paystack' };
    $gwVia     = match($gateway) { 'hubtel' => 'Via Hubtel', 'flutterwave' => 'Via Flutterwave', default => 'Via Paystack' };
    $gwLoading = match($gateway) { 'hubtel' => 'Connecting to Hubtel…', 'flutterwave' => 'Connecting to Flutterwave…', default => 'Connecting to Paystack…' };
@endphp
                <div class="field">
                    <label for="pay_email" class="field-label">Email Address <span style="color:#ef4444">*</span></label>
                    @if($student->email)<p class="prefilled-note">✓ Pre-filled from your student record</p>@endif
                    <div class="field-wrap">
                        <span class="field-icon">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </span>
                        <input type="email" id="pay_email" name="email"
                               value="{{ old('email', $student->email ?? '') }}"
                               class="field-input" placeholder="your@email.com"
                               autocomplete="email" novalidate>
                    </div>
                    <p class="field-note">Payment receipt will be sent to this email.</p>
                </div>

                {{-- What happens next --}}
                <div>
                    <p class="steps-label">What happens next</p>
                    <div class="steps">
                        @foreach([
                            ['M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', 'Pay', $gwVia],
                            ['M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'Fill Form', 'Admission form'],
                            ['M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12', 'Upload', 'Documents'],
                            ['M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z', 'Admitted', 'Office review'],
                        ] as [$icon, $title, $text])
                        <div class="step">
                            <div class="step-circle">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/></svg>
                            </div>
                            <p class="step-title">{{ $title }}</p>
                            <p class="step-text">{{ $text }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Pay button --}}
                <button type="submit" class="btn-pay" id="payBtn">
                    <span class="btn-text">
                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        Pay {{ school_currency() }} {{ number_format($feeGhs, 2) }} with {{ $gwName }}
                    </span>
                    <span class="spinner">
                        <svg class="spin-svg" width="16" height="16" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="10" stroke="rgba(255,255,255,.3)" stroke-width="3"/>
                            <path d="M12 2a10 10 0 0110 10" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                        {{ $gwLoading }}
                    </span>
                </button>

                {{-- Trust strip --}}
                <div class="trust-strip">
                    <span class="trust-item">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        256-bit SSL
                    </span>
                    <span class="trust-divider"></span>
                    <span class="trust-item">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        Secured by {{ $gwName }}
                    </span>
                    <span class="trust-divider"></span>
                    <span class="trust-item">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        Cards &amp; Mobile Money
                    </span>
                </div>

            </form>
        </div>
    </div>

    {{-- Logout --}}
    <div class="logout-wrap">
        <form method="POST" action="{{ route('student.logout') }}">
            @csrf
            <button type="submit" class="btn-logout">Sign out</button>
        </form>
    </div>

<script>
document.getElementById('payForm').addEventListener('submit', function(e) {
    var email = document.getElementById('pay_email').value.trim();
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        e.preventDefault();
        var inp = document.getElementById('pay_email');
        inp.style.borderColor = '#ef4444';
        inp.focus();
        return;
    }
    var btn = document.getElementById('payBtn');
    btn.classList.add('loading');
    setTimeout(function() { btn.classList.remove('loading'); }, 20000);
});
document.getElementById('pay_email').addEventListener('input', function() {
    this.style.borderColor = '';
});
</script>
</body>
</html>
