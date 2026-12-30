<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — InovizIdeas Pvt Ltd</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/jpeg" href="{{ asset('logo.jpg') }}?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <style>
        :root {
            --font-heading: "Inter Tight", Inter, system-ui, sans-serif;
            --font-body: Inter, system-ui, sans-serif;
        }
        *, *::before, *::after { box-sizing: border-box; }
        [x-cloak] { display: none !important; }

        body { background: #0d0d0d; color: #e0e0e0; font-family: var(--font-body); margin: 0; }
        h1, h2, h3, header .page-heading { font-family: var(--font-heading); }
        table, .tabular { font-variant-numeric: tabular-nums; }
        input, select, textarea, button { font-family: inherit; }
        /* Keep paragraph copy readable on the dark dashboard theme. Inline and
           utility text colors are intentionally overridden for all app pages. */
        p, main p { color: #fff !important; }

        /* ── Top nav tabs ── */
        .nav-tab {
            display: inline-flex; align-items: center; gap: 0.4rem;
            padding: 0.8rem 1rem; font-size: 0.9rem; font-weight: 600;
            color: #e8e8e8 !important; border-bottom: 2px solid transparent;
            transition: color 150ms, border-color 150ms;
            white-space: nowrap; text-decoration: none;
        }
        .nav-tab:hover { color: #fff !important; background: #181818; }
        .nav-tab.active { color: #F5C518 !important; border-bottom-color: #F5C518; font-weight: 700; }

        /* Header copy must remain readable against the near-black shell. */
        header .page-heading { color:#fff !important; font-size:1rem; font-weight:700; }
        header .page-breadcrumb { color:#aaa !important; font-size:.8rem; }
        header .brand-subtitle, header .header-date, header .user-role { color:#aaa !important; }
        header .header-user-name { color:#fff !important; }

        /* ── Dark form controls (apply globally) ── */
        input:not([type=checkbox]):not([type=radio]),
        select, textarea {
            background: #1a1a1a !important;
            border: 1px solid #2e2e2e !important;
            color: #e0e0e0 !important;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            outline: none;
            transition: border-color 150ms;
            width: 100%;
        }
        input:not([type=checkbox]):not([type=radio]):focus,
        select:focus, textarea:focus {
            border-color: #F5C518 !important;
            box-shadow: 0 0 0 2px rgba(245,197,24,0.15);
        }
        input::placeholder, textarea::placeholder { color: #555 !important; }
        select option { background: #1a1a1a; color: #e0e0e0; }
        label { font-size: 0.8125rem; color: #888; font-weight: 500; display: block; margin-bottom: 0.375rem; }

        /* ── Dark cards / panels ── */
        .card {
            background: #161616;
            border: 1px solid #222;
            border-radius: 0.75rem;
            overflow: hidden;
        }
        .card-header {
            padding: 0.875rem 1.25rem;
            border-bottom: 1px solid #222;
            font-size: 0.875rem; font-weight: 600; color: #ccc;
            display: flex; align-items: center; justify-content: space-between;
        }

        /* ── Tables ── */
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        thead th {
            padding: 0.625rem 1rem; text-align: left;
            font-size: 0.72rem; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.06em; color: #666;
            background: #131313; border-bottom: 1px solid #222;
        }
        tbody tr { border-bottom: 1px solid #1a1a1a; transition: background 120ms; }
        tbody tr:hover { background: #181818; }
        tbody td { padding: 0.65rem 1rem; color: #ccc; font-size: 0.85rem; }

        /* Shared data-table controls */
        .data-table-scroll { overflow-x: auto; }
        .data-table-scroll > table { min-width: 640px; }
        .data-table-scroll > table td:last-child,
        .data-table-scroll > table th:last-child { white-space: nowrap; }
        .data-table-toolbar { display:flex; align-items:flex-end; gap:0.75rem; flex-wrap:wrap; padding:0.75rem 1rem; background:#161616; border-bottom:1px solid #222; }
        .data-table-search { display:flex; align-items:center; gap:0.5rem; margin:0; color:#777; font-size:0.72rem; text-transform:uppercase; letter-spacing:.05em; }
        .data-table-search input { width: min(18rem, 70vw) !important; padding:.4rem .65rem !important; font-size:.8rem !important; text-transform:none; letter-spacing:normal; }
        .data-table-result-count { color:#666; font-size:.75rem; margin-right:auto; padding-bottom:.45rem; }
        .data-table-page-size { display:flex; align-items:center; gap:.45rem; margin:0; color:#777; font-size:.72rem; }
        .data-table-page-size select { width:auto !important; min-width:4.25rem; padding:.35rem .5rem !important; font-size:.78rem !important; }
        .data-table-sortable { cursor:pointer; user-select:none; white-space:nowrap; }
        .data-table-sortable::after { content:' ↕'; color:#444; font-size:.7rem; }
        .data-table-sortable[data-sort-direction="asc"]::after { content:' ↑'; color:#F5C518; }
        .data-table-sortable[data-sort-direction="desc"]::after { content:' ↓'; color:#F5C518; }
        .data-table-pagination { display:flex; align-items:center; justify-content:flex-end; gap:.65rem; padding:.65rem 1rem; border-top:1px solid #222; color:#777; font-size:.75rem; }
        .data-table-pagination button { border:1px solid #2e2e2e; background:#222; color:#ccc; border-radius:.375rem; padding:.3rem .6rem; cursor:pointer; font-size:.72rem; }
        .data-table-pagination button:hover:not(:disabled) { border-color:#F5C518; color:#F5C518; }
        .data-table-pagination button:disabled { opacity:.35; cursor:not-allowed; }
        @media (max-width: 640px) { .data-table-toolbar { align-items:stretch; } .data-table-search { width:100%; } .data-table-search input { flex:1; width:auto !important; } .data-table-page-size { margin-left:auto; } }

        /* ── Buttons ── */
        .btn-gold {
            display: inline-flex; align-items: center; gap: 0.4rem;
            padding: 0.5rem 1rem; border-radius: 0.5rem;
            background: #F5C518; color: #000; font-weight: 600;
            font-size: 0.8125rem; border: none; cursor: pointer;
            transition: opacity 150ms;
        }
        .btn-gold:hover { opacity: 0.85; }
        .btn-dark {
            display: inline-flex; align-items: center; gap: 0.4rem;
            padding: 0.5rem 1rem; border-radius: 0.5rem;
            background: #222; color: #ccc; font-weight: 500;
            font-size: 0.8125rem; border: 1px solid #2e2e2e; cursor: pointer;
            transition: background 150ms, color 150ms; text-decoration: none;
        }
        .btn-dark:hover { background: #2a2a2a; color: #fff; }
        .btn-green {
            display: inline-flex; align-items: center; gap: 0.4rem;
            padding: 0.5rem 1rem; border-radius: 0.5rem;
            background: #14532d; color: #4ade80; font-weight: 600;
            font-size: 0.8125rem; border: 1px solid #166534; cursor: pointer;
            transition: opacity 150ms;
        }
        .btn-green:hover { opacity: 0.85; }
        .btn-red {
            display: inline-flex; align-items: center; gap: 0.4rem;
            padding: 0.5rem 1rem; border-radius: 0.5rem;
            background: #450a0a; color: #f87171; font-weight: 600;
            font-size: 0.8125rem; border: 1px solid #7f1d1d; cursor: pointer;
            transition: opacity 150ms;
        }
        .btn-red:hover { opacity: 0.85; }

        /* ── Badge ── */
        .badge-gold { display:inline-flex; align-items:center; justify-content:center; min-width:1.25rem; height:1.25rem; padding:0 0.35rem; background:#F5C518; color:#000; font-size:0.65rem; font-weight:700; border-radius:9999px; }
        .badge-gray { background:#222; color:#888; }

        /* ── Status chips ── */
        .chip { display:inline-block; padding:0.2rem 0.6rem; border-radius:9999px; font-size:0.7rem; font-weight:600; }
        .chip-pending  { background:#2a2000; color:#F5C518; border:1px solid #3a3000; }
        .chip-approved { background:#0a2a0a; color:#4ade80; border:1px solid #14532d; }
        .chip-paid     { background:#0a1a2a; color:#60a5fa; border:1px solid #1e3a5f; }
        .chip-rejected { background:#2a0a0a; color:#f87171; border:1px solid #7f1d1d; }

        /* ── Scrollbar ── */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { background: #111; }
        ::-webkit-scrollbar-thumb { background: #2a2a2a; border-radius: 2px; }
        ::-webkit-scrollbar-thumb:hover { background: #F5C518; }

        /* ── Override Tailwind light classes globally ── */
        .bg-white { background: #161616 !important; }
        .bg-slate-50 { background: #131313 !important; }
        .bg-slate-100 { background: #1f1f1f !important; }
        .border-slate-200 { border-color: #2e2e2e !important; }
        .border-slate-100 { border-color: #1a1a1a !important; }
        .text-slate-800, .text-slate-900 { color: #e0e0e0 !important; }
        .text-slate-700 { color: #d0d0d0 !important; }
        .text-slate-600 { color: #bbb !important; }
        .text-slate-500 { color: #777 !important; }
        .text-slate-400 { color: #555 !important; }
        .text-slate-300 { color: #444 !important; }
        .hover\:bg-slate-50:hover { background: #181818 !important; }
        .hover\:bg-slate-100:hover { background: #252525 !important; }
        .hover\:bg-slate-200:hover { background: #2a2a2a !important; }
        .divide-slate-50 > * + *, .divide-y > * + * { border-color: #1a1a1a !important; }
        .divide-slate-100 > * + * { border-color: #1f1f1f !important; }
        /* Buttons: indigo → gold */
        .bg-indigo-600 { background: #F5C518 !important; color: #000 !important; }
        .hover\:bg-indigo-700:hover { background: #d4aa10 !important; }
        .text-indigo-600 { color: #F5C518 !important; }
        .hover\:text-indigo-800:hover { color: #d4aa10 !important; }
        .text-indigo-700 { color: #60a5fa !important; }
        .focus\:ring-indigo-300:focus { box-shadow: 0 0 0 2px rgba(245,197,24,0.2) !important; }
        .bg-slate-700 { background: #2a2a2a !important; }
        .hover\:bg-slate-800:hover { background: #333 !important; }
        /* green export button */
        .bg-green-600 { background: #14532d !important; color: #4ade80 !important; }
        .hover\:bg-green-700:hover { background: #0f3d20 !important; }
        /* small visible text fix */
        h3.text-sm, h3.text-base { color: #e0e0e0 !important; }
        .shadow-sm { box-shadow: none !important; }

        /* ── File input dark ── */
        input[type=file] { background:transparent !important; border:1px dashed #2e2e2e !important; border-radius:0.5rem; padding:0.5rem; color:#aaa !important; cursor:pointer; }
        input[type=file]::file-selector-button { background:#222; border:1px solid #2e2e2e; color:#ccc; border-radius:0.375rem; padding:0.3rem 0.6rem; font-size:0.75rem; cursor:pointer; margin-right:0.5rem; }
        input[type=file]::file-selector-button:hover { background:#2a2a2a; color:#fff; }

        /* ── Mobile nav ── */
        .mobile-nav { display: none; }
        @media (max-width: 768px) {
            .desktop-nav { display: none !important; }
            .mobile-nav { display: flex; }
        }

        /* Phone layout: keep the shell compact and let wide tables scroll inside their card. */
        @media (max-width: 640px) {
            body { overflow-x: hidden; }
            .app-topbar { gap: .5rem !important; padding: .65rem .75rem !important; }
            .app-topbar > div:first-child { gap: .45rem !important; }
            .app-topbar > div:first-child > div:nth-child(2) { display: none; }
            .app-topbar > div:first-child > div:nth-child(3) { display: none; }
            .app-topbar .page-heading { font-size: .85rem !important; }
            .app-topbar .page-breadcrumb { display: none; }
            .app-header-actions { gap: .45rem !important; }
            .app-header-actions .header-date { display: none; }
            .app-header-actions > a, .app-header-actions > button { padding: .45rem .6rem !important; font-size: .72rem !important; white-space: nowrap; }
            .mobile-nav { padding: .5rem .75rem !important; }
            .app-main { padding: 1rem .75rem !important; min-height: calc(100vh - 105px) !important; }
            .data-table-scroll { overflow-x: auto !important; -webkit-overflow-scrolling: touch; }
            .data-table-scroll > table { min-width: 640px; }
            .data-table-toolbar { padding: .65rem .75rem; gap: .55rem; }
            .data-table-pagination { justify-content: center; padding: .6rem .75rem; }
            .data-table-search input { min-height: 2.25rem; }
            .btn-gold, .btn-dark, .btn-green, .btn-red { min-height: 2.25rem; justify-content: center; }
            .grid { gap: .75rem !important; }
            .rounded-xl { border-radius: .65rem !important; }
            main form[style*="display:flex"] { width: 100%; }
            main form[style*="display:flex"] > div { flex: 1 1 100%; }
            main form[style*="display:flex"] > button,
            main form[style*="display:flex"] > a { flex: 1 1 auto; }
        }
    </style>
</head>
<body>

{{-- ═══════════════════════════════════════════════
     TOP BAR
═══════════════════════════════════════════════ --}}
<header style="background:#111; border-bottom:1px solid #1f1f1f; position:sticky; top:0; z-index:100;">

    {{-- Logo row --}}
    <div class="app-topbar" style="display:flex; align-items:center; gap:1rem; padding:0.75rem 1.5rem; border-bottom:1px solid #1a1a1a;">
        <div style="display:flex; align-items:center; gap:0.6rem; flex:1; min-width:0;">
            <div style="width:2.25rem; height:2.25rem; background:#F5C518; border-radius:0.5rem; overflow:hidden; shrink:0; flex-shrink:0;">
                <img src="{{ asset('logo.jpg') }}" alt="InovizIdeas Pvt Ltd" style="width:100%; height:100%; object-fit:contain;">
            </div>
            <div>
                <div style="font-size:0.875rem; font-weight:700; color:#F5C518; line-height:1.1; white-space:nowrap;">InovizIdeas Pvt Ltd</div>
                <div class="brand-subtitle" style="font-size:0.78rem; color:#666; line-height:1.1;">Payment Tracker</div>
            </div>
            <div style="width:1px; height:1.75rem; background:#222; margin:0 0.5rem;"></div>
            <div>
                <div class="page-heading" style="font-size:0.95rem; font-weight:700; color:#ccc;">@yield('page-title', 'Dashboard')</div>
                @hasSection('breadcrumb')
                    <div class="page-breadcrumb" style="font-size:0.78rem; color:#666;">@yield('breadcrumb')</div>
                @endif
            </div>
        </div>

        {{-- Right side --}}
        <div class="app-header-actions" style="display:flex; align-items:center; gap:1rem; flex-shrink:0;">
            @yield('header-actions')
            <div class="header-date" style="font-size:0.78rem; color:#555;">{{ now()->format('d M Y') }}</div>
            <div style="display:flex; align-items:center; gap:0.5rem;">
                <div style="width:1.75rem; height:1.75rem; background:#F5C518; border-radius:9999px; display:flex; align-items:center; justify-content:center; font-size:0.7rem; font-weight:700; color:#000; flex-shrink:0;">
                    {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                </div>
                <div style="display:none;" class="sm-show">
                    <div class="header-user-name" style="font-size:0.78rem; font-weight:700; color:#ccc;">{{ auth()->user()->name }}</div>
                    <div class="user-role" style="font-size:0.75rem; color:#666; text-transform:capitalize;">{{ auth()->user()->isSuperAdmin() ? 'Super Admin' : ucfirst(auth()->user()->role) }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                @csrf
                <button type="submit" title="Logout"
                        style="background:none; border:none; color:#555; cursor:pointer; padding:0.25rem; display:flex; align-items:center;"
                        onmouseover="this.style.color='#F5C518'" onmouseout="this.style.color='#555'">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                </button>
            </form>
        </div>
    </div>

    {{-- Tab navigation --}}
    <nav style="display:flex; overflow-x:auto; padding:0 1.5rem; gap:0.25rem;" class="desktop-nav">
        @php
            $pendingCount  = \App\Models\Payment::where('status','pending')->count();
            $rejectedCount = \App\Models\Payment::where('status','rejected')
                ->whereNull('dismissed_at')
                ->where('rejected_at', '>=', now()->subDays(30))
                ->count();
        @endphp

        <a href="{{ route('dashboard') }}" class="nav-tab {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            {{ auth()->user()->canViewBalances() ? 'Director view' : 'My work' }}
            @if($pendingCount > 0)
                <span class="badge-gold">{{ $pendingCount }}</span>
            @endif
        </a>
        @if(auth()->user()->canAccess('daily-tracker'))
        <a href="{{ route('daily-tracker.index') }}" class="nav-tab {{ request()->routeIs('daily-tracker.*') ? 'active' : '' }}">
            Daily tracker
        </a>
        @endif
        @if(auth()->user()->canAccess('payments'))
        <a href="{{ route('payments.index') }}" class="nav-tab {{ request()->routeIs('payments.*') ? 'active' : '' }}">
            Payments
            @if($rejectedCount > 0)
                <span class="badge-gold" style="background:#ef4444; color:#fff;" title="Rejected payments">{{ $rejectedCount }}</span>
            @endif
        </a>
        @endif
        @if(auth()->user()->canAccess('receipts'))
        <a href="{{ route('receipts.index') }}" class="nav-tab {{ request()->routeIs('receipts.*') ? 'active' : '' }}">
            Receipts
        </a>
        @endif
        @if(auth()->user()->canAccess('reports'))
        <a href="{{ route('reports.index') }}" class="nav-tab {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            Summary
        </a>
        @endif
        @if(auth()->user()->canAccess('bank-reconciliation'))
        <a href="{{ route('bank-reconciliation.index') }}" class="nav-tab {{ request()->routeIs('bank-reconciliation.*') ? 'active' : '' }}">
            Bank reconciliation
        </a>
        @endif
        @if(auth()->user()->isAdmin() || auth()->user()->isDirector() || auth()->user()->isAccounts())
        <a href="{{ route('settings.index') }}" class="nav-tab {{ request()->routeIs('settings.*') ? 'active' : '' }}">
            Settings
        </a>
        @endif
    </nav>

    {{-- Mobile nav (dropdown) --}}
    <div class="mobile-nav" x-data="{ open: false }" style="padding:0.5rem 1rem; border-top:1px solid #1a1a1a;">
        <button @click="open = !open" style="display:flex; align-items:center; gap:0.5rem; background:#1a1a1a; border:1px solid #2a2a2a; border-radius:0.5rem; padding:0.5rem 0.75rem; color:#ccc; font-size:0.8rem; cursor:pointer; width:100%; justify-content:space-between;">
            <span>Menu</span>
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open" x-cloak style="margin-top:0.5rem; background:#1a1a1a; border:1px solid #2a2a2a; border-radius:0.5rem; overflow:hidden;">
            <a href="{{ route('dashboard') }}" style="display:block; padding:0.6rem 1rem; color:{{ request()->routeIs('dashboard') ? '#F5C518' : '#ccc' }}; font-size:0.85rem; text-decoration:none; border-bottom:1px solid #222;">{{ auth()->user()->canViewBalances() ? 'Director view' : 'My work' }}</a>
            @if(auth()->user()->canAccess('daily-tracker'))<a href="{{ route('daily-tracker.index') }}" style="display:block; padding:0.6rem 1rem; color:{{ request()->routeIs('daily-tracker.*') ? '#F5C518' : '#ccc' }}; font-size:0.85rem; text-decoration:none; border-bottom:1px solid #222;">Daily tracker</a>@endif
            @if(auth()->user()->canAccess('payments'))<a href="{{ route('payments.index') }}" style="display:block; padding:0.6rem 1rem; color:{{ request()->routeIs('payments.*') ? '#F5C518' : '#ccc' }}; font-size:0.85rem; text-decoration:none; border-bottom:1px solid #222;">Payments</a>@endif
            @if(auth()->user()->canAccess('receipts'))<a href="{{ route('receipts.index') }}" style="display:block; padding:0.6rem 1rem; color:{{ request()->routeIs('receipts.*') ? '#F5C518' : '#ccc' }}; font-size:0.85rem; text-decoration:none; border-bottom:1px solid #222;">Receipts</a>@endif
            @if(auth()->user()->canAccess('reports'))<a href="{{ route('reports.index') }}" style="display:block; padding:0.6rem 1rem; color:{{ request()->routeIs('reports.*') ? '#F5C518' : '#ccc' }}; font-size:0.85rem; text-decoration:none; border-bottom:1px solid #222;">Summary</a>@endif
            @if(auth()->user()->canAccess('bank-reconciliation'))<a href="{{ route('bank-reconciliation.index') }}" style="display:block; padding:0.6rem 1rem; color:{{ request()->routeIs('bank-reconciliation.*') ? '#F5C518' : '#ccc' }}; font-size:0.85rem; text-decoration:none;">Bank reconciliation</a>@endif
            @if(auth()->user()->isAdmin() || auth()->user()->isDirector() || auth()->user()->isAccounts())<a href="{{ route('settings.index') }}" style="display:block; padding:0.6rem 1rem; color:{{ request()->routeIs('settings.*') ? '#F5C518' : '#ccc' }}; font-size:0.85rem; text-decoration:none;">Settings</a>@endif
        </div>
    </div>
</header>

{{-- Flash messages --}}
@if(session('success'))
<div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
     style="margin:1rem 1.5rem 0; display:flex; align-items:center; gap:0.5rem; background:#0f2a0f; border:1px solid #1a4a1a; color:#4ade80; padding:0.75rem 1rem; border-radius:0.5rem; font-size:0.85rem;">
    <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
    {{ session('success') }}
</div>
@endif
@if(session('error') || $errors->any())
<div style="margin:1rem 1.5rem 0; display:flex; align-items:center; gap:0.5rem; background:#2a0f0f; border:1px solid #4a1a1a; color:#f87171; padding:0.75rem 1rem; border-radius:0.5rem; font-size:0.85rem;">
    <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
    {{ session('error') ?? $errors->first() }}
</div>
@endif

{{-- Page content --}}
<main class="app-main" style="padding:1.5rem; min-height:calc(100vh - 120px);">
    @yield('content')
</main>

@stack('scripts')
</body>
</html>
