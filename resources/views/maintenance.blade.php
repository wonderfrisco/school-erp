<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance — {{ $school->name ?? 'School Portal' }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #f0fdf4, #ecfdf5); padding: 20px; }
        .card { max-width: 420px; width: 100%; background: #fff; border-radius: 20px; padding: 48px 36px; text-align: center; box-shadow: 0 20px 50px rgba(0,0,0,0.06); }
        .icon { width: 64px; height: 64px; margin: 0 auto 24px; background: #fef3c7; border-radius: 16px; display: flex; align-items: center; justify-content: center; }
        .icon svg { width: 32px; height: 32px; color: #d97706; }
        h1 { font-size: 22px; font-weight: 700; color: #0f172a; margin-bottom: 8px; }
        p { font-size: 14px; color: #64748b; line-height: 1.7; margin-bottom: 24px; }
        .school { font-size: 12px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17l-5.13-2.56a1 1 0 01-.08-1.7l9.36-5.85a1 1 0 011.4.47l.59 1.9a1 1 0 01-.16 1L11.42 15.17zm0 0l.59 1.9m-6.77-2.56l6.77 2.56m0 0l.59 1.9m-6.77-2.56L3.17 15.88M11.42 15.17L15.88 20M3.17 15.88l4.54 4.73"/></svg></div>
        <h1>Under Maintenance</h1>
        <p>{{ $message }}</p>
        <p class="school">{{ $school->name ?? '' }}</p>
    </div>
</body>
</html>
