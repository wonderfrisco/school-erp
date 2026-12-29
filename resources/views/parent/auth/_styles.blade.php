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
        /* Sign-in method tabs */
        .tabs { display: flex; gap: 4px; padding: 4px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px; margin-bottom: 22px; }
        .tab { flex: 1; height: 38px; border: none; border-radius: 9px; background: none; color: rgba(255,255,255,0.45); font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; transition: all 0.2s; }
        .tab svg { width: 15px; height: 15px; }
        .tab:hover { color: rgba(255,255,255,0.75); }
        .tab.on { background: rgba(16,185,129,0.16); color: #34d399; box-shadow: inset 0 0 0 1px rgba(16,185,129,0.3); }
        .panel[hidden] { display: none; }
        .alert-warning { background: rgba(245,158,11,0.14); border: 1px solid rgba(245,158,11,0.3); color: #fcd34d; }
        .code-input { padding: 0 14px; text-align: center; font-size: 24px; font-weight: 700; letter-spacing: 0.5em; height: 56px; font-variant-numeric: tabular-nums; }
        .sent-to { text-align: center; font-size: 13px; color: rgba(255,255,255,0.55); margin: -14px 0 22px; line-height: 1.55; }
        .sent-to b { color: #f1f5f9; font-weight: 700; }
        .row-links { display: flex; align-items: center; justify-content: space-between; margin-top: 16px; }
        .link-btn { background: none; border: none; padding: 0; font-family: inherit; font-size: 12px; font-weight: 600; color: #10b981; cursor: pointer; text-decoration: none; }
        .link-btn:hover { color: #34d399; }
        .link-muted { color: rgba(255,255,255,0.4); }
    </style>
