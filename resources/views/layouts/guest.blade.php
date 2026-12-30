<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'InovizIdeas Pvt Ltd') }}</title>
        <link rel="icon" type="image/jpeg" href="{{ asset('logo.jpg') }}?v=1">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <style>
        * { box-sizing: border-box; }
        body, body.font-sans { font-family: Inter, system-ui, sans-serif; }
        h1, h2, h3, .auth-brand-name { font-family: "Inter Tight", Inter, system-ui, sans-serif; }
        body { margin:0; background:#090b0f; color:#eef0f3; }
        .auth-page { min-height:100vh; display:flex; align-items:center; justify-content:center; padding:2rem 1rem; background:radial-gradient(circle at 15% 10%, rgba(245,197,24,.12), transparent 32rem), #090b0f; }
        .auth-shell { width:min(960px, 100%); display:grid; grid-template-columns:.9fr 1.1fr; overflow:hidden; border:1px solid #252a32; border-radius:1.25rem; background:#11151b; box-shadow:0 24px 80px rgba(0,0,0,.45); }
        .auth-brand { display:flex; flex-direction:column; justify-content:space-between; padding:2.5rem; background:linear-gradient(145deg,#171c23,#0d1015); border-right:1px solid #252a32; }
        .auth-logo {  height:3.5rem; object-fit:contain; border-radius: 1rem;  padding:.25rem; }
        .auth-brand-name { margin-top:1.25rem; color:#f5c518; font-size:1.45rem; font-weight:800; letter-spacing:.02em; }
        .auth-brand-copy { color:#b9c0ca; font-size:.9rem; line-height:1.65; max-width:18rem; }
        .auth-feature { display:flex; align-items:center; gap:.65rem; color:#dce1e8; font-size:.8rem; margin-top:.8rem; }
        .auth-feature-dot { width:.45rem; height:.45rem; border-radius:999px; background:#f5c518; box-shadow:0 0 0 4px rgba(245,197,24,.12); }
        .auth-card { padding:2.5rem; background:#f8fafc; color:#17202b; }
        .auth-card h1 { margin:0; color:#121820; font-size:1.6rem; font-weight:800; letter-spacing:-.02em; }
        .auth-card .auth-subtitle { margin:.45rem 0 1.75rem; color:#647080; font-size:.9rem; }
        .auth-card label { color:#334155 !important; font-weight:600; }
        .auth-card input:not([type=checkbox]) { min-height:2.75rem; background:#fff !important; border:1px solid #d6dce5 !important; color:#17202b !important; border-radius:.55rem; }
        .auth-card input:not([type=checkbox]):focus { border-color:#d5a900 !important; box-shadow:0 0 0 3px rgba(245,197,24,.18) !important; }
        .auth-card button[type=submit] { background:#eab900; color:#111827; border:0; border-radius:.55rem; font-weight:700; box-shadow:0 5px 14px rgba(234,185,0,.2); }
        .auth-card button[type=submit]:hover { background:#f5c518; }
        .auth-card a { color:#9a7600; }
        .auth-card a:hover { color:#725700; }
        @media (max-width:700px) { .auth-page { padding:1rem; } .auth-shell { grid-template-columns:1fr; } .auth-brand { padding:1.5rem; border-right:0; border-bottom:1px solid #252a32; } .auth-brand-copy { display:none; } .auth-feature { display:none; } .auth-card { padding:1.5rem; } }
    </style>
    <body class="font-sans antialiased">
        <main class="auth-page">
            <div class="auth-shell">
                <section class="auth-brand">
                    <div>
                        <a href="/" aria-label="InovizIdeas Pvt Ltd">
                            <img src="{{ asset('logo.jpg') }}" alt="InovizIdeas Pvt Ltd" class="auth-logo">
                        </a>
                        <div class="auth-brand-name">InovizIdeas Pvt Ltd</div>
                        <p class="auth-brand-copy">A clear, controlled workspace for payments, receipts, approvals and bank reconciliation.</p>
                    </div>
                    <div>
                        <div class="auth-feature"><span class="auth-feature-dot"></span> Payment approvals in one place</div>
                        <div class="auth-feature"><span class="auth-feature-dot"></span> Reports and reconciliation ready</div>
                    </div>
                </section>
                <section class="auth-card">
                    {{ $slot }}
                </section>
            </div>
        </main>
    </body>
</html>
