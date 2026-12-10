@php
    $appName = config('app.name', 'FutsalHub');
    $user = $user ?? null;
    $currentPath = $currentPath ?? '/';
    $flashes = $flashes ?? [];
    $sectionTitle = trim($__env->yieldContent('title'));
    $resolvedTitle = $title ?? ($sectionTitle !== '' ? $sectionTitle : null);
    $pageTitle = $resolvedTitle ? $resolvedTitle . ' · ' . $appName : $appName;
    $isHome = $currentPath === '/';
    $dashboardPath = $user !== null ? role_home($user['role']) : '/dashboard';
    $navLinks = [
        ['label' => 'Venues', 'href' => '/venues', 'active' => str_starts_with($currentPath, '/venues')],
        ['label' => 'How it works', 'href' => '/#how-it-works', 'active' => false],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="FutsalHub is a multi-venue futsal booking and management platform for players, venue owners and administrators in Nepal.">
    <meta name="theme-color" content="#10251d">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body class="{{ $isHome ? 'is-home' : '' }}">
<div class="site-frame">
    <header class="site-header" data-site-header>
        <div class="shell site-header__inner">
            <a class="brand" href="/" aria-label="{{ $appName }} home">
                <span class="brand__mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none">
                        <path d="M16 3.5c6.9 0 12.5 5.6 12.5 12.5S22.9 28.5 16 28.5 3.5 22.9 3.5 16 9.1 3.5 16 3.5Z" stroke="currentColor" stroke-width="2.2"/>
                        <path d="m16 9.2 5.2 3.8-2 6.1h-6.4l-2-6.1L16 9.2Z" fill="currentColor"/>
                        <path d="M16 9.2V4M21.2 13l4.8-1.5M19.2 19.1l3 4.1M12.8 19.1l-3 4.1M10.8 13 6 11.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="brand__word">Futsal<span>Hub</span></span>
            </a>

            <nav class="site-nav" data-site-nav aria-label="Main navigation">
                @foreach ($navLinks as $link)
                    <a href="{{ $link['href'] }}" class="{{ $link['active'] ? 'is-active' : '' }}">{{ $link['label'] }}</a>
                @endforeach
                @if ($user !== null)
                    <a href="{{ $dashboardPath }}" class="{{ str_contains($currentPath, 'dashboard') ? 'is-active' : '' }}">
                        {{ $user['role'] === 'owner' ? 'Owner studio' : ($user['role'] === 'admin' ? 'Admin' : 'My bookings') }}
                    </a>
                @endif
                <div class="site-nav__mobile-actions">
                    @if ($user === null)
                        <a class="btn btn--ghost btn--sm" href="/login">Log in</a>
                        <a class="btn btn--primary btn--sm" href="/register">Create account</a>
                    @else
                        <a class="btn btn--primary btn--sm" href="{{ $dashboardPath }}">Go to dashboard</a>
                        <form method="post" action="/logout">
                            @csrf
                            <button class="btn btn--ghost btn--sm" type="submit">Log out</button>
                        </form>
                    @endif
                </div>
            </nav>

            <div class="site-header__actions">
                @if ($user === null)
                    <a class="btn btn--ghost btn--sm header-login" href="/login">Log in</a>
                    <a class="btn btn--primary btn--sm" href="/register">Get started</a>
                @else
                    <details class="user-menu">
                        <summary>
                            <span class="avatar">{{ initials($user) }}</span>
                            <span class="user-menu__copy">
                                <strong>{{ $user['first_name'] }}</strong>
                                <small>{{ role_label($user['role']) }}</small>
                            </span>
                            <svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                        </summary>
                        <div class="user-menu__panel">
                            <div class="user-menu__identity">
                                <span class="avatar avatar--lg">{{ initials($user) }}</span>
                                <div>
                                    <strong>{{ $user['first_name'] . ' ' . $user['last_name'] }}</strong>
                                    <small>{{ $user['email'] }}</small>
                                </div>
                            </div>
                            <a href="{{ $dashboardPath }}">{{ $user['role'] === 'customer' ? 'My bookings' : 'Dashboard' }}</a>
                            @if ($user['role'] === 'customer')
                                <a href="/venues">Browse venues</a>
                            @endif
                            <form method="post" action="/logout">
                                @csrf
                                <button type="submit">Log out</button>
                            </form>
                        </div>
                    </details>
                @endif
                <button class="nav-toggle" type="button" data-nav-toggle aria-label="Open menu" aria-expanded="false">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
    </header>

    <main class="site-main">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="shell">
            <div class="site-footer__top">
                <div class="site-footer__brand">
                    <a class="brand brand--light" href="/">
                        <span class="brand__mark" aria-hidden="true">
                            <svg viewBox="0 0 32 32" fill="none">
                                <path d="M16 3.5c6.9 0 12.5 5.6 12.5 12.5S22.9 28.5 16 28.5 3.5 22.9 3.5 16 9.1 3.5 16 3.5Z" stroke="currentColor" stroke-width="2.2"/>
                                <path d="m16 9.2 5.2 3.8-2 6.1h-6.4l-2-6.1L16 9.2Z" fill="currentColor"/>
                            </svg>
                        </span>
                        <span class="brand__word">Futsal<span>Hub</span></span>
                    </a>
                    <p>One place to find, compare and book futsal courts across Nepal. Built as a final-year project at Biratnagar International College.</p>
                    <div class="footer-socials" aria-label="Project technologies">
                        <span>Laravel</span><span>MySQL</span><span>JS</span>
                    </div>
                </div>
                <div class="site-footer__columns">
                    <div>
                        <h4>Players</h4>
                        <a href="/venues">Find a venue</a>
                        <a href="/#how-it-works">How it works</a>
                        <a href="{{ $user !== null && $user['role'] === 'customer' ? '/dashboard' : '/register' }}">My bookings</a>
                    </div>
                    <div>
                        <h4>Venue owners</h4>
                        <a href="/register?role=owner">List your venue</a>
                        <a href="/owner/dashboard">Owner studio</a>
                        <a href="/#owners">Commission model</a>
                    </div>
                    <div>
                        <h4>Project</h4>
                        <span>Nayan Nembang</span>
                        <span>Student ID 2511204</span>
                        <span>Supervisor: Bishal Jimee</span>
                    </div>
                </div>
            </div>
            <div class="site-footer__bottom">
                <span>© {{ date('Y') }} FutsalHub. Academic software artefact.</span>
                <span>6CS007 Project and Professionalism · BSc (Hons) Computer Science</span>
            </div>
        </div>
    </footer>
</div>

<div class="toast-stack" id="toast-stack" aria-live="polite">
    @foreach ($flashes as $flash)
        <div class="toast toast--{{ $flash['type'] }}" data-toast>
            <span class="toast__icon">{{ $flash['type'] === 'error' ? '!' : '✓' }}</span>
            <p>{{ $flash['message'] }}</p>
            <button type="button" data-toast-close aria-label="Dismiss">×</button>
        </div>
    @endforeach
</div>

<script>
window.APP = {!! json_encode([
    'csrfToken' => csrf_token(),
    'authenticated' => $user !== null,
    'role' => $user['role'] ?? null,
    'home' => $user !== null ? role_home($user['role']) : '/login',
    'baseUrl' => '',
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
</script>
<script src="{{ asset('assets/js/app.js') }}" defer></script>
@stack('scripts')
</body>
</html>
