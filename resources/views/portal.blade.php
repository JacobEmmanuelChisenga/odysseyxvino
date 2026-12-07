<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Odyssey X Vino — Staff Portal</title>
    <link rel="icon" href="{{ asset('images/odyssey-x-vino-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #0c0c0c;
            --ink-soft: #1a1a1a;
            --wine: #9b011d;
            --wine-deep: #6e0114;
            --wine-glow: rgba(155, 1, 29, 0.35);
            --gold: #c9a962;
            --paper: #ffffff;
            --surface: rgba(255, 255, 255, 0.72);
            --surface-strong: rgba(255, 255, 255, 0.92);
            --muted: #5c5c5c;
            --muted-light: #8a8a8a;
            --line: rgba(10, 10, 10, 0.08);
            --shadow: 0 24px 60px rgba(10, 10, 10, 0.08);
            --shadow-hover: 0 32px 80px rgba(155, 1, 29, 0.14);
            --radius: 24px;
            --radius-sm: 16px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html { scroll-behavior: smooth; }

        body {
            min-height: 100vh;
            font-family: 'Outfit', sans-serif;
            color: var(--ink);
            background: #f7f5f3;
            overflow-x: hidden;
        }

        .bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            background:
                radial-gradient(ellipse 90% 60% at 50% -10%, rgba(155, 1, 29, 0.12), transparent 55%),
                radial-gradient(ellipse 50% 40% at 100% 20%, rgba(201, 169, 98, 0.1), transparent 50%),
                radial-gradient(ellipse 45% 35% at 0% 80%, rgba(155, 1, 29, 0.08), transparent 50%),
                linear-gradient(165deg, #faf8f6 0%, #f3f0ec 45%, #efeae5 100%);
        }

        .bg::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(10, 10, 10, 0.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(10, 10, 10, 0.025) 1px, transparent 1px);
            background-size: 48px 48px;
            mask-image: radial-gradient(ellipse 80% 70% at 50% 30%, black, transparent);
        }

        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.5;
            animation: float 18s ease-in-out infinite;
        }

        .orb--wine {
            width: 420px;
            height: 420px;
            background: var(--wine-glow);
            top: -120px;
            right: -80px;
        }

        .orb--gold {
            width: 280px;
            height: 280px;
            background: rgba(201, 169, 98, 0.25);
            bottom: 10%;
            left: -60px;
            animation-delay: -6s;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-12px, 16px) scale(1.04); }
        }

        .page {
            position: relative;
            z-index: 1;
            width: min(1120px, 100%);
            margin: 0 auto;
            padding: clamp(1.5rem, 4vw, 3rem) clamp(1.25rem, 4vw, 2rem) 2.5rem;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: clamp(2rem, 5vw, 3.5rem);
            animation: rise 600ms ease-out both;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.45rem 0.85rem;
            border-radius: 999px;
            background: var(--surface-strong);
            border: 1px solid var(--line);
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--wine);
            backdrop-filter: blur(12px);
        }

        .badge-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #22c55e;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.2);
        }

        .hero {
            text-align: center;
            max-width: 42rem;
            margin: 0 auto clamp(2.5rem, 6vw, 3.75rem);
            animation: rise 700ms ease-out 80ms both;
        }

        .logo-ring {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: clamp(108px, 18vw, 132px);
            height: clamp(108px, 18vw, 132px);
            margin-bottom: 1.5rem;
            border-radius: 28px;
            background: linear-gradient(145deg, #fff 0%, #f8f4f1 100%);
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow:
                0 0 0 1px var(--line),
                0 20px 50px rgba(10, 10, 10, 0.08),
                inset 0 1px 0 rgba(255, 255, 255, 0.9);
        }

        .logo-ring img {
            width: 78%;
            height: auto;
        }

        .brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2.75rem, 7vw, 4.25rem);
            font-weight: 600;
            letter-spacing: -0.03em;
            line-height: 0.95;
            color: var(--ink-soft);
        }

        .brand-sub {
            display: block;
            margin-top: 0.65rem;
            font-family: 'Outfit', sans-serif;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: var(--wine);
        }

        .lede {
            margin-top: 1.25rem;
            font-size: clamp(1rem, 2.2vw, 1.12rem);
            font-weight: 300;
            line-height: 1.7;
            color: var(--muted);
        }

        .grid {
            display: grid;
            gap: 1.25rem;
            grid-template-columns: repeat(3, 1fr);
        }

        @media (max-width: 900px) {
            .grid { grid-template-columns: 1fr; }
        }

        .card {
            position: relative;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            min-height: 280px;
            padding: 1.6rem 1.5rem 1.5rem;
            border-radius: var(--radius);
            background: var(--surface-strong);
            border: 1px solid rgba(255, 255, 255, 0.65);
            box-shadow: var(--shadow);
            backdrop-filter: blur(20px);
            overflow: hidden;
            transition: transform 220ms ease, box-shadow 220ms ease, border-color 220ms ease;
            animation: rise 700ms ease-out both;
        }

        .card:nth-child(1) { animation-delay: 160ms; }
        .card:nth-child(2) { animation-delay: 240ms; }
        .card:nth-child(3) { animation-delay: 320ms; }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--wine), var(--gold));
            opacity: 0.85;
        }

        .card--admin::before {
            background: linear-gradient(90deg, var(--ink-soft), var(--wine));
        }

        .card--api::before {
            background: linear-gradient(90deg, #64748b, #94a3b8);
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
            border-color: rgba(155, 1, 29, 0.12);
        }

        .card-head {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }

        .icon {
            flex-shrink: 0;
            display: grid;
            place-items: center;
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: linear-gradient(145deg, rgba(155, 1, 29, 0.1), rgba(155, 1, 29, 0.04));
            color: var(--wine);
        }

        .card--admin .icon {
            background: linear-gradient(145deg, rgba(12, 12, 12, 0.08), rgba(12, 12, 12, 0.03));
            color: var(--ink-soft);
        }

        .card--api .icon {
            background: linear-gradient(145deg, rgba(100, 116, 139, 0.12), rgba(100, 116, 139, 0.04));
            color: #475569;
        }

        .icon svg {
            width: 22px;
            height: 22px;
        }

        .card h2 {
            font-size: 1.2rem;
            font-weight: 600;
            letter-spacing: -0.02em;
            margin-bottom: 0.4rem;
        }

        .card p {
            font-size: 0.92rem;
            line-height: 1.6;
            font-weight: 300;
            color: var(--muted);
        }

        .tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
            margin-top: 0.85rem;
        }

        .tag {
            padding: 0.28rem 0.55rem;
            border-radius: 999px;
            background: rgba(10, 10, 10, 0.04);
            border: 1px solid var(--line);
            font-size: 0.68rem;
            font-weight: 500;
            letter-spacing: 0.04em;
            color: var(--muted-light);
            text-transform: uppercase;
        }

        .card-foot {
            margin-top: auto;
            padding-top: 0.25rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            text-decoration: none;
            border-radius: 14px;
            padding: 0.82rem 1.1rem;
            font-size: 0.92rem;
            font-weight: 600;
            transition: transform 160ms ease, background 160ms ease, box-shadow 160ms ease, color 160ms ease;
        }

        .btn svg {
            width: 16px;
            height: 16px;
            transition: transform 160ms ease;
        }

        .btn:hover svg { transform: translateX(3px); }

        .btn-primary {
            background: linear-gradient(135deg, var(--wine) 0%, var(--wine-deep) 100%);
            color: #fff;
            box-shadow: 0 10px 24px rgba(155, 1, 29, 0.28);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 32px rgba(155, 1, 29, 0.34);
        }

        .btn-dark {
            background: linear-gradient(135deg, #1a1a1a 0%, #0c0c0c 100%);
            color: #fff;
            box-shadow: 0 10px 24px rgba(10, 10, 10, 0.18);
        }

        .btn-dark:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 32px rgba(10, 10, 10, 0.24);
        }

        .btn-ghost {
            background: rgba(255, 255, 255, 0.7);
            color: var(--ink);
            border: 1px solid var(--line);
        }

        .btn-ghost:hover {
            border-color: rgba(155, 1, 29, 0.25);
            color: var(--wine);
            transform: translateY(-1px);
        }

        .notice {
            margin-top: 1.75rem;
            padding: 1rem 1.15rem;
            border-radius: var(--radius-sm);
            background: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(155, 1, 29, 0.15);
            box-shadow: var(--shadow);
            color: var(--muted);
            font-size: 0.92rem;
            line-height: 1.55;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.75rem;
            animation: rise 700ms ease-out 400ms both;
        }

        .notice .btn {
            width: auto;
            padding: 0.55rem 0.95rem;
            font-size: 0.85rem;
        }

        .footer {
            margin-top: 2.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--line);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            font-size: 0.82rem;
            color: var(--muted-light);
            animation: rise 700ms ease-out 480ms both;
        }

        .footer strong {
            color: var(--ink);
            font-weight: 500;
        }

        .footer-brand {
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            font-size: 0.72rem;
            color: var(--muted);
        }

        @keyframes rise {
            from { opacity: 0; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body>
    <div class="bg" aria-hidden="true">
        <div class="orb orb--wine"></div>
        <div class="orb orb--gold"></div>
    </div>

    <div class="page">
        <header class="topbar">
            <span class="badge">
                <span class="badge-dot"></span>
                Internal systems
            </span>
            <span class="footer-brand">Odyssey X Vino</span>
        </header>

        <section class="hero">
            <div class="logo-ring">
                <img src="{{ asset('images/odyssey-x-vino-logo.png') }}" alt="Odyssey X Vino">
            </div>
            <h1 class="brand">
                Odyssey X Vino
                <span class="brand-sub">Staff Portal</span>
            </h1>
            <p class="lede">
                Your command centre for wines, experiences, deliveries, and community.
                Choose your workspace below — you’ll land on the dashboard built for your role.
            </p>
        </section>

        <section class="grid">
            <article class="card">
                <div>
                    <div class="card-head">
                        <div class="icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </div>
                        <div>
                            <h2>Staff workspace</h2>
                            <p>Sign in for operations, store, warehouse, finance, drivers, chefs, and community teams.</p>
                        </div>
                    </div>
                    <div class="tags">
                        <span class="tag">Operations</span>
                        <span class="tag">Store</span>
                        <span class="tag">Driver</span>
                        <span class="tag">Chef</span>
                    </div>
                </div>
                <div class="card-foot">
                    @auth
                        @if(auth()->user()->user_type === 'staff' && auth()->user()->status)
                            <a class="btn btn-primary" href="{{ url($staffHome ?? '/admin') }}">
                                Open dashboard
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                            </a>
                        @else
                            <a class="btn btn-primary" href="{{ $staffLoginUrl }}">
                                Staff sign in
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                            </a>
                        @endif
                    @else
                        <a class="btn btn-primary" href="{{ $staffLoginUrl }}">
                            Staff sign in
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                    @endauth
                </div>
            </article>

            <article class="card card--admin">
                <div>
                    <div class="card-head">
                        <div class="icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            </svg>
                        </div>
                        <div>
                            <h2>Admin portal</h2>
                            <p>Super admins and administrators manage catalog, orders, users, and system settings.</p>
                        </div>
                    </div>
                    <div class="tags">
                        <span class="tag">Super admin</span>
                        <span class="tag">Admin</span>
                    </div>
                </div>
                <div class="card-foot">
                    @auth
                        @if(auth()->user()->user_type === 'staff' && auth()->user()->status && in_array(auth()->user()->role, ['super_admin', 'admin'], true))
                            <a class="btn btn-dark" href="{{ url($adminHomePath) }}">
                                Open admin dashboard
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                            </a>
                        @else
                            <a class="btn btn-dark" href="{{ $adminLoginUrl }}">
                                Admin sign in
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                            </a>
                        @endif
                    @else
                        <a class="btn btn-dark" href="{{ $adminLoginUrl }}">
                            Admin sign in
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                    @endauth
                </div>
            </article>

            <article class="card card--api">
                <div>
                    <div class="card-head">
                        <div class="icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <ellipse cx="12" cy="5" rx="9" ry="3"/>
                                <path d="M3 5v14a9 3 0 0 0 18 0V5"/>
                                <path d="M3 12a9 3 0 0 0 18 0"/>
                            </svg>
                        </div>
                        <div>
                            <h2>API health</h2>
                            <p>Quick status check for the Laravel API used by the mobile app and integrations.</p>
                        </div>
                    </div>
                    <div class="tags">
                        <span class="tag">Staging</span>
                        <span class="tag">/up</span>
                    </div>
                </div>
                <div class="card-foot">
                    <a class="btn btn-ghost" href="{{ url('/up') }}">
                        Check API status
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                </div>
            </article>
        </section>

        @auth
            @if(auth()->user()->user_type !== 'staff')
                <p class="notice">
                    You’re signed in as a customer account. Staff dashboards need a staff or admin login.
                    <a class="btn btn-ghost" href="{{ $staffLoginUrl }}">Use staff login</a>
                </p>
            @endif
        @endauth

        <footer class="footer">
            <span>
                @auth
                    Signed in as <strong>{{ auth()->user()->name }}</strong>
                    @if(auth()->user()->role)
                        · {{ str_replace('_', ' ', auth()->user()->role) }}
                    @endif
                @else
                    Guest access · staff credentials required
                @endauth
            </span>
            <span>Operations · Zambia</span>
        </footer>
    </div>
</body>
</html>
