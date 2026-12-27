<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php $schoolName = current_school()?->name ?? \App\Models\School::value('name') ?? config('app.name', 'School ERP'); @endphp
    <title>@yield('title') — {{ $schoolName }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            position: relative;
            overflow: hidden;
        }
        /* subtle grid background */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.03) 1px, transparent 1px);
            background-size: 40px 40px;
            pointer-events: none;
        }
        /* green glow blob */
        body::after {
            content: '';
            position: fixed;
            top: -120px; left: 50%;
            transform: translateX(-50%);
            width: 600px; height: 400px;
            background: radial-gradient(ellipse, rgba(5,150,105,.18) 0%, transparent 70%);
            pointer-events: none;
        }
        .card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 420px;
            background: rgba(30,41,59,.85);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 20px;
            padding: 40px 36px;
            box-shadow: 0 24px 64px rgba(0,0,0,.5);
        }
        .school-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 28px;
        }
        .school-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg,#059669,#047857);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(5,150,105,.4);
        }
        .school-icon svg { width: 22px; height: 22px; color: #fff; }
        .school-name {
            font-size: 14px;
            font-weight: 700;
            color: #f1f5f9;
            letter-spacing: -.01em;
        }
        .card-title {
            font-size: 22px;
            font-weight: 700;
            color: #f8fafc;
            text-align: center;
            margin-bottom: 6px;
            letter-spacing: -.02em;
        }
        .card-subtitle {
            font-size: 13px;
            color: #64748b;
            text-align: center;
            margin-bottom: 28px;
        }
        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #94a3b8;
            margin-bottom: 6px;
            letter-spacing: .03em;
            text-transform: uppercase;
        }
        .form-input {
            width: 100%;
            padding: 11px 14px;
            background: rgba(15,23,42,.7);
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 10px;
            font-size: 14px;
            color: #f1f5f9;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
            font-family: 'Inter', sans-serif;
        }
        .form-input::placeholder { color: #475569; }
        .form-input:focus {
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(5,150,105,.2);
        }
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg,#059669,#047857);
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: opacity .2s, transform .1s;
            letter-spacing: .01em;
            margin-top: 4px;
        }
        .btn-submit:hover { opacity: .9; }
        .btn-submit:active { transform: scale(.99); }
        .alert-success {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 12px 14px;
            background: rgba(5,150,105,.12);
            border: 1px solid rgba(5,150,105,.3);
            border-radius: 10px;
            color: #34d399;
            font-size: 13px;
            margin-bottom: 20px;
        }
        .alert-success svg { width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px; }
        .alert-error {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 12px 14px;
            background: rgba(239,68,68,.1);
            border: 1px solid rgba(239,68,68,.25);
            border-radius: 10px;
            color: #f87171;
            font-size: 13px;
            margin-bottom: 20px;
        }
        .alert-error svg { width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px; }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
            color: #475569;
            text-decoration: none;
            transition: color .2s;
        }
        .back-link:hover { color: #059669; }
        .space-y > * + * { margin-top: 16px; }
    </style>
</head>
<body>
    <div class="card">
        {{-- School badge --}}
        <div class="school-badge">
            <div class="school-icon">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                </svg>
            </div>
            <span class="school-name">{{ $schoolName }}</span>
        </div>

        @yield('content')

        <p style="margin-top:24px;text-align:center;font-size:11px;color:#475569">
            Powered by <strong style="font-weight:600"><span style="color:#1B75BC">Wonda</span><span style="color:#F5821F">Tek</span></strong>
        </p>
    </div>
</body>
</html>
