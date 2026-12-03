@php
    $rtl = app()->getLocale() === 'ar';
    $site = \App\Models\CompanySetting::current(); // contact details from Company Settings
    $otherLocale = $rtl ? 'en' : 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Future Book Center</title>
    <meta name="description" content="{{ __('site.tagline') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy: #001949;
            --navy-700: #0b2a66;
            --navy-50: #eef2fa;
            --ink: #111827;
            --muted: #5b6474;
            --line: #e3e8f2;
            --bg: #ffffff;
            --radius: 16px;
            --container: 1120px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'IBM Plex Sans Arabic', 'Segoe UI', Tahoma, sans-serif;
            color: var(--ink);
            background: var(--bg);
            line-height: 1.7;
            -webkit-font-smoothing: antialiased;
        }

        a { color: inherit; text-decoration: none; }

        .container { width: 100%; max-width: var(--container); margin-inline: auto; padding-inline: 20px; }

        section[id] { scroll-margin-top: 84px; }

        /* ── Header ── */
        .header {
            position: sticky; top: 0; z-index: 10;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: saturate(180%) blur(10px);
            border-bottom: 1px solid var(--line);
        }
        .header .container { display: flex; align-items: center; justify-content: space-between; gap: 16px; height: 72px; }
        .header .brand img { height: 48px; width: auto; display: block; }
        .nav { display: flex; align-items: center; gap: 28px; font-weight: 500; }
        .nav a.link { color: var(--muted); transition: color .2s; }
        .nav a.link:hover { color: var(--navy); }
        .lang {
            font-size: 14px; font-weight: 600; color: var(--navy);
            border: 1px solid var(--line); border-radius: 999px; padding: 6px 14px;
            transition: background .2s, border-color .2s;
        }
        .lang:hover { background: var(--navy-50); border-color: #cdd6ea; }

        /* ── Hero ── */
        .hero {
            position: relative; overflow: hidden;
            background:
                radial-gradient(60rem 30rem at 85% -10%, rgba(0, 25, 73, 0.07), transparent 60%),
                radial-gradient(40rem 24rem at 0% 110%, rgba(0, 25, 73, 0.06), transparent 60%),
                #f8faff;
            border-bottom: 1px solid var(--line);
        }
        .hero .container { display: grid; grid-template-columns: 1.1fr 1fr; align-items: center; gap: 48px; padding-block: 88px; }
        .eyebrow {
            display: inline-block; font-size: 14px; font-weight: 600; color: var(--navy);
            background: var(--navy-50); border: 1px solid #d9e1f2; border-radius: 999px; padding: 4px 14px; margin-bottom: 20px;
        }
        .hero h1 { font-size: clamp(34px, 5vw, 54px); line-height: 1.15; font-weight: 700; color: var(--navy); letter-spacing: -0.01em; }
        .hero p { margin-top: 18px; font-size: clamp(17px, 2vw, 20px); color: var(--muted); max-width: 34ch; }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 32px; }
        .btn {
            display: inline-flex; align-items: center; gap: 8px; font-weight: 600; font-size: 16px;
            padding: 13px 26px; border-radius: 12px; transition: transform .15s, box-shadow .2s, background .2s;
        }
        .btn-primary { background: var(--navy); color: #fff; box-shadow: 0 8px 20px -8px rgba(0, 25, 73, .55); }
        .btn-primary:hover { background: var(--navy-700); transform: translateY(-1px); }
        .btn-ghost { color: var(--navy); border: 1px solid #cdd6ea; background: #fff; }
        .btn-ghost:hover { background: var(--navy-50); }
        .hero-card {
            background: #fff; border: 1px solid var(--line); border-radius: 24px; padding: 40px;
            box-shadow: 0 30px 60px -30px rgba(0, 25, 73, .25);
        }
        .hero-card img { width: 100%; height: auto; display: block; }

        /* ── Sections ── */
        .section { padding-block: 96px; }
        .section-title { font-size: clamp(28px, 3.4vw, 38px); font-weight: 700; color: var(--navy); line-height: 1.25; }
        .section-lead { margin-top: 14px; font-size: 18px; color: var(--muted); max-width: 60ch; }
        .kicker { font-size: 14px; font-weight: 600; color: var(--navy); letter-spacing: .04em; text-transform: uppercase; margin-bottom: 10px; }
        [dir="rtl"] .kicker { letter-spacing: 0; }

        .about { display: grid; grid-template-columns: 1fr 1.2fr; gap: 56px; align-items: center; }
        .about-mark {
            aspect-ratio: 1; max-width: 320px; width: 100%; justify-self: center;
            border-radius: 16%; /* covers the icon's own rounded (white) corners */
            background: var(--navy) url('{{ asset('images/fbc-mark-512.png') }}') center / 104% no-repeat;
            box-shadow: 0 30px 60px -30px rgba(0, 25, 73, .5);
        }
        .about-text p { font-size: 18px; color: #374151; margin-top: 18px; }

        .contact { background: #f8faff; border-top: 1px solid var(--line); }
        .contact-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-top: 40px; }
        .contact-card {
            display: flex; align-items: center; gap: 16px; background: #fff; border: 1px solid var(--line);
            border-radius: var(--radius); padding: 22px 24px; transition: border-color .2s, box-shadow .2s, transform .15s;
        }
        a.contact-card:hover { border-color: #c4cfe6; box-shadow: 0 16px 30px -20px rgba(0, 25, 73, .35); transform: translateY(-2px); }
        .contact-icon {
            flex: none; width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center;
            background: var(--navy-50); color: var(--navy);
        }
        .contact-icon svg { width: 22px; height: 22px; }
        .contact-label { font-size: 14px; color: var(--muted); }
        .contact-value { font-weight: 600; color: var(--ink); overflow-wrap: anywhere; }
        .ltr { direction: ltr; unicode-bidi: isolate; display: inline-block; }

        /* ── Footer ── */
        .footer { background: var(--navy); color: rgba(255, 255, 255, .75); font-size: 14px; }
        .footer .container { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 12px; padding-block: 24px; }
        .footer a { color: rgba(255, 255, 255, .75); }
        .footer a:hover { color: #fff; }

        /* ── Small screens ── */
        @media (max-width: 860px) {
            .hero .container, .about { grid-template-columns: 1fr; }
            .hero .container { padding-block: 56px; gap: 36px; }
            .hero-card { padding: 28px; max-width: 460px; width: 100%; }
            .about-mark { max-width: 180px; justify-self: start; }
            .section { padding-block: 64px; }
        }
        @media (max-width: 560px) {
            .nav a.link { display: none; }
            .header .brand img { height: 40px; }
        }
    </style>
</head>
<body>

<header class="header">
    <div class="container">
        <a href="{{ route('home') }}" class="brand" aria-label="Future Book Center">
            <img src="{{ asset('images/FBC_logo_web.png') }}" alt="Future Book Center" width="101" height="48">
        </a>
        <nav class="nav">
            <a class="link" href="#about">{{ __('About Us') }}</a>
            <a class="link" href="#contact">{{ __('Contact Us') }}</a>
            <a class="lang" href="{{ route('lang.switch', $otherLocale) }}" lang="{{ $otherLocale }}">{{ $rtl ? 'English' : 'العربية' }}</a>
        </nav>
    </div>
</header>

<main>
    <section class="hero">
        <div class="container">
            <div>
                <span class="eyebrow">Future Book Center</span>
                <h1>{{ __('site.headline') }}</h1>
                <p>{{ __('site.tagline') }}</p>
                <div class="actions">
                    <a href="#contact" class="btn btn-primary">{{ __('Contact Us') }}</a>
                    <a href="#about" class="btn btn-ghost">{{ __('About Us') }}</a>
                </div>
            </div>
            <div class="hero-card">
                <img src="{{ asset('images/FBC_logo_web.png') }}" alt="Future Book Center logo" width="640" height="305">
            </div>
        </div>
    </section>

    <section id="about" class="section">
        <div class="container about">
            <div class="about-mark" role="img" aria-label="FBC"></div>
            <div class="about-text">
                <div class="kicker">{{ __('About Us') }}</div>
                <h2 class="section-title">Future Book Center</h2>
                <p>{{ __('site.about') }}</p>
            </div>
        </div>
    </section>

    <section id="contact" class="section contact">
        <div class="container">
            <div class="kicker">{{ __('Contact Us') }}</div>
            <h2 class="section-title">{{ __('site.contact_title') }}</h2>
            <p class="section-lead">{{ __('site.contact_lead') }}</p>

            <div class="contact-grid">
                @if ($site->phone)
                    <a class="contact-card" href="tel:{{ preg_replace('/[^\d+]/', '', $site->phone) }}">
                        <span class="contact-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        </span>
                        <span>
                            <span class="contact-label">{{ __('Phone') }}</span><br>
                            <span class="contact-value ltr">{{ $site->phone }}</span>
                        </span>
                    </a>
                @endif

                @if ($site->email)
                    <a class="contact-card" href="mailto:{{ $site->email }}">
                        <span class="contact-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
                        </span>
                        <span>
                            <span class="contact-label">{{ __('Email') }}</span><br>
                            <span class="contact-value ltr">{{ $site->email }}</span>
                        </span>
                    </a>
                @endif

                @if ($site->address)
                    <div class="contact-card">
                        <span class="contact-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        </span>
                        <span>
                            <span class="contact-label">{{ __('Address') }}</span><br>
                            <span class="contact-value">{!! nl2br(e($site->address)) !!}</span>
                        </span>
                    </div>
                @endif
            </div>
        </div>
    </section>
</main>

<footer class="footer">
    <div class="container">
        <span>&copy; {{ date('Y') }} Future Book Center. {{ __('site.rights') }}</span>
    </div>
</footer>

</body>
</html>
