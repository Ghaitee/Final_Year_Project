@extends('layouts.app')

@section('content')
    <section class="auth-shell">
        <div class="auth-layout auth-layout--register">
            <div class="auth-panel">
                <div class="auth-panel__inner">
                    <a class="auth-back" href="/">← Back to FutsalHub</a>
                    <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Join the network</span>
                    <h1>Create your<br>FutsalHub account.</h1>
                    <p class="auth-lead">Book as a player or apply to list your venue. You can set up your details now and complete the rest later.</p>

                    <form class="stack-form" data-auth-form data-api="/api/auth/register" data-register-form novalidate>
                        <div class="form-alert" data-form-alert hidden></div>

                        <fieldset class="role-picker">
                            <legend>I'm joining as</legend>
                            <label class="role-option">
                                <input type="radio" name="role" value="customer" {{ $selectedRole === 'customer' ? 'checked' : '' }}>
                                <span class="role-option__body">
                                    <span class="role-option__icon">⚽</span>
                                    <span><strong>Player</strong><small>Book courts and manage my games</small></span>
                                    <span class="role-option__check">✓</span>
                                </span>
                            </label>
                            <label class="role-option">
                                <input type="radio" name="role" value="owner" {{ $selectedRole === 'owner' ? 'checked' : '' }}>
                                <span class="role-option__body">
                                    <span class="role-option__icon role-option__icon--green">⌂</span>
                                    <span><strong>Venue owner</strong><small>List a venue and manage bookings</small></span>
                                    <span class="role-option__check">✓</span>
                                </span>
                            </label>
                        </fieldset>

                        <div class="form-row">
                            <label class="form-field">
                                <span>First name</span>
                                <input type="text" name="first_name" autocomplete="given-name" placeholder="Nayan" required>
                            </label>
                            <label class="form-field">
                                <span>Last name</span>
                                <input type="text" name="last_name" autocomplete="family-name" placeholder="Nembang" required>
                            </label>
                        </div>

                        <label class="form-field">
                            <span>Email address</span>
                            <input type="email" name="email" autocomplete="email" placeholder="you@example.com" required>
                        </label>

                        <label class="form-field">
                            <span>Phone number <em>optional</em></span>
                            <input type="tel" name="phone" autocomplete="tel" placeholder="98XXXXXXXX">
                        </label>

                        <div class="form-row">
                            <label class="form-field">
                                <span>Password</span>
                                <input type="password" name="password" autocomplete="new-password" placeholder="At least 8 characters" minlength="8" required>
                            </label>
                            <label class="form-field">
                                <span>Confirm password</span>
                                <input type="password" name="password_confirmation" autocomplete="new-password" placeholder="Repeat password" minlength="8" required>
                            </label>
                        </div>

                        <label class="check-row">
                            <input type="checkbox" name="academic_ack" required>
                            <span>I understand this is an academic project prototype and my details are used only for booking and account management.</span>
                        </label>

                        <button class="btn btn--primary btn--block btn--lg" type="submit" data-submit-button>
                            Create account <span>→</span>
                        </button>

                        <p class="form-footnote">Already have an account? <a href="/login">Log in</a></p>
                    </form>
                </div>
            </div>

            <div class="auth-visual auth-visual--register">
                <img src="{{ asset('assets/img/venue-2.jpg') }}" alt="Covered futsal dome">
                <div class="auth-visual__overlay"></div>
                <div class="auth-visual__content">
                    <span class="eyebrow eyebrow--lime"><span class="eyebrow__dot"></span> Built for both sides of the game</span>
                    <h2>Players book.<br>Owners grow.<br><span class="text-lime">Everyone wins.</span></h2>
                    <div class="auth-feature-list">
                        <div><span>01</span><p><strong>One profile</strong><small>See bookings, payments and history in one dashboard.</small></p></div>
                        <div><span>02</span><p><strong>Clean handover</strong><small>Venue applications are reviewed by the platform admin.</small></p></div>
                        <div><span>03</span><p><strong>Transparent money</strong><small>Gross value, commission and net earnings are recorded per booking.</small></p></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
