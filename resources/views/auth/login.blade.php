@extends('layouts.app')

@section('content')
    <section class="auth-shell">
        <div class="auth-layout">
            <div class="auth-panel">
                <div class="auth-panel__inner">
                    <a class="auth-back" href="/">← Back to FutsalHub</a>
                    <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Welcome back</span>
                    <h1>Log in and get<br>back on the pitch.</h1>
                    <p class="auth-lead">Your bookings, venue dashboard and payment records are waiting.</p>

                    <form class="stack-form" data-auth-form data-api="/api/auth/login" data-next="{{ $next }}" novalidate>
                        <div class="form-alert" data-form-alert hidden></div>

                        <label class="form-field">
                            <span>Email address</span>
                            <input type="email" name="email" autocomplete="email" placeholder="you@example.com" required>
                        </label>
                        <label class="form-field">
                            <span>Password</span>
                            <input type="password" name="password" autocomplete="current-password" placeholder="Your password" required>
                        </label>

                        <button class="btn btn--primary btn--block btn--lg" type="submit" data-submit-button>
                            Log in <span>→</span>
                        </button>

                        <p class="form-footnote">New to FutsalHub? <a href="/register">Create an account</a></p>
                    </form>

                    <div class="demo-logins">
                        <div class="demo-logins__head">
                            <span>Demo accounts</span>
                            <small>Password: Password123!</small>
                        </div>
                        <div class="demo-logins__grid">
                            <button type="button" data-demo-email="customer@futsalhub.test" data-demo-password="Password123!" data-demo-target="login">
                                <strong>Player</strong><span>customer@futsalhub.test</span>
                            </button>
                            <button type="button" data-demo-email="owner@futsalhub.test" data-demo-password="Password123!" data-demo-target="login">
                                <strong>Venue owner</strong><span>owner@futsalhub.test</span>
                            </button>
                            <button type="button" data-demo-email="admin@futsalhub.test" data-demo-password="Password123!" data-demo-target="login">
                                <strong>Admin</strong><span>admin@futsalhub.test</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="auth-visual">
                <img src="{{ asset('assets/img/hero.jpg') }}" alt="Floodlit futsal court">
                <div class="auth-visual__overlay"></div>
                <div class="auth-visual__content">
                    <span class="eyebrow eyebrow--lime"><span class="eyebrow__dot"></span> One account, every venue</span>
                    <h2>Your game.<br>Your ground.<br><span class="text-lime">Your time.</span></h2>
                    <div class="auth-visual__quote">
                        <p>“Stop chasing venue pages and phone numbers. See what's actually free and book it in one place.”</p>
                        <div class="auth-visual__person">
                            <span class="avatar avatar--sand">NN</span>
                            <div><strong>FutsalHub player flow</strong><small>Design prototype · 2026</small></div>
                        </div>
                    </div>
                    <div class="auth-visual__stats">
                        <div><strong>{{ (int) $venueCount }}</strong><span>venues</span></div>
                        <div><strong>24/7</strong><span>availability</span></div>
                        <div><strong>15 min</strong><span>slot hold</span></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
