@extends('layouts.app')

@section('content')
    @php
        $heroVenue = $featuredVenues[0] ?? null;
    @endphp
    <section class="hero">
        <div class="shell hero__grid">
            <div class="hero__copy">
                <span class="eyebrow"><span class="eyebrow__dot"></span> Nepal's multi-venue futsal platform</span>
                <h1>Find a pitch.<br><span class="text-lime">Own the night.</span></h1>
                <p class="hero__lead">Compare real futsal venues, see live slot availability and lock in your game — all before someone else takes your time.</p>

                <form class="search-card" action="/venues" method="get">
                    <label class="search-card__field">
                        <span>Where</span>
                        <select name="city">
                            <option value="">Anywhere in Nepal</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city }}">{{ $city }}</option>
                            @endforeach
                        </select>
                    </label>
                    <span class="search-card__divider" aria-hidden="true"></span>
                    <label class="search-card__field">
                        <span>Venue or area</span>
                        <input type="text" name="q" placeholder="e.g. Baneshwor">
                    </label>
                    <button class="btn btn--primary search-card__button" type="submit">
                        Find a court
                        <span aria-hidden="true">→</span>
                    </button>
                </form>

                <div class="hero__proof">
                    <div class="avatar-stack" aria-hidden="true">
                        <span class="avatar avatar--mini avatar--sand">NN</span>
                        <span class="avatar avatar--mini avatar--blue">RK</span>
                        <span class="avatar avatar--mini avatar--green">SS</span>
                    </div>
                    <div>
                        <strong>{{ number_format($bookingCount) }} bookings and counting</strong>
                        <span>One account for every venue in the network.</span>
                    </div>
                </div>
            </div>

            <div class="hero__visual">
                <div class="hero__image-wrap">
                    <img class="hero__image" src="{{ asset('assets/img/hero.jpg') }}" alt="Futsal players on a floodlit court">
                    <span class="hero__image-badge">Open tonight</span>
                </div>

                <div class="hero-float">
                    <div class="hero-float__top">
                        <span class="label-pill">Popular this week</span>
                        <span class="live-dot">Live slots</span>
                    </div>
                    <h3>{{ $heroVenue['name'] ?? 'Goalpoint Futsal Arena' }}</h3>
                    <p>{{ $heroVenue['city'] ?? 'Kathmandu' }} · {{ (int) ($heroVenue['court_count'] ?? 2) }} courts available</p>
                    <div class="hero-float__times">
                        <span>6:00 PM</span>
                        <span class="is-active">7:00 PM</span>
                        <span>8:00 PM</span>
                        <span class="is-muted">9:00 PM</span>
                    </div>
                    <div class="hero-float__bottom">
                        <div>
                            <small>Starting from</small>
                            <strong>{{ $heroVenue !== null && $heroVenue['min_price'] !== null ? money($heroVenue['min_price']) : 'Rs 1,400' }}<span>/hr</span></strong>
                        </div>
                        <a class="btn btn--dark btn--sm" href="{{ $heroVenue !== null ? '/venues/' . $heroVenue['slug'] : '/venues' }}">Book a slot</a>
                    </div>
                </div>

                <div class="hero-chip hero-chip--one">
                    <span class="hero-chip__icon">✓</span>
                    <span><strong>Instant hold</strong><small>15 min to pay</small></span>
                </div>
                <div class="hero-chip hero-chip--two">
                    <span class="hero-chip__icon hero-chip__icon--lime">₨</span>
                    <span><strong>eSewa &amp; Khalti</strong><small>Gateway-ready</small></span>
                </div>
            </div>
        </div>

        <div class="shell">
            <div class="stat-strip">
                <div><strong>{{ (int) $venueCount }}</strong><span>Verified venues</span></div>
                <div><strong>{{ (int) $citiesCount }}</strong><span>Cities covered</span></div>
                <div><strong>30 min</strong><span>Booking blocks</span></div>
                <div><strong>3 roles</strong><span>Player · Owner · Admin</span></div>
            </div>
        </div>
    </section>

    <section class="section section--venues">
        <div class="shell">
            <div class="section-head">
                <div>
                    <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> The line-up</span>
                    <h2>Venues worth playing at</h2>
                    <p>Hand-picked futsal grounds with transparent pricing and live availability.</p>
                </div>
                <a class="btn btn--outline" href="/venues">Browse all venues <span>→</span></a>
            </div>

            <div class="venue-grid">
                @foreach ($featuredVenues as $venue)
                    @include('partials.venue-card', ['venue' => $venue])
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--how" id="how-it-works">
        <div class="shell">
            <div class="how-grid">
                <div class="how-copy">
                    <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> No phone calls, no guesswork</span>
                    <h2>From “who's booking?”<br>to “we're on.”</h2>
                    <p>FutsalHub replaces scattered phone calls and social-media messages with one clear booking flow. Pick a venue, choose a real open slot, pay and play.</p>
                    <div class="how-points">
                        <div class="how-point">
                            <span class="step-number">01</span>
                            <div><strong>Find your ground</strong><p>Filter by city, compare prices and check court details in one place.</p></div>
                        </div>
                        <div class="how-point">
                            <span class="step-number">02</span>
                            <div><strong>Claim your slot</strong><p>Live availability is checked server-side, so two teams can't book the same pitch.</p></div>
                        </div>
                        <div class="how-point">
                            <span class="step-number">03</span>
                            <div><strong>Pay and play</strong><p>Complete the booking through your preferred gateway. The slot is confirmed after verification.</p></div>
                        </div>
                    </div>
                </div>
                <div class="how-visual">
                    <div class="phone-mock">
                        <div class="phone-mock__top">
                            <span class="phone-mock__brand"><span></span> FutsalHub</span>
                            <span class="phone-mock__dots">•••</span>
                        </div>
                        <div class="phone-mock__heading">
                            <small>Thursday, 3 Dec</small>
                            <strong>Pick a slot</strong>
                        </div>
                        <div class="phone-mock__venue">
                            <div class="phone-mock__thumb"></div>
                            <div><strong>Goalpoint Arena</strong><small>Court A · Indoor</small></div>
                            <span class="rating-pill">★ 4.8</span>
                        </div>
                        <div class="phone-mock__slots">
                            <span>5:30</span><span>6:00</span><span class="is-selected">6:30</span><span class="is-booked">7:00</span>
                            <span class="is-selected">7:30</span><span>8:00</span><span>8:30</span><span>9:00</span>
                        </div>
                        <div class="phone-mock__summary">
                            <div><small>1 hr 30 min selected</small><strong>Rs 2,700</strong></div>
                            <span class="phone-mock__cta">Continue →</span>
                        </div>
                    </div>
                    <div class="how-float how-float--top">
                        <span class="hero-chip__icon">✓</span>
                        <div><strong>Slot secured</strong><small>Held for 15 minutes</small></div>
                    </div>
                    <div class="how-float how-float--bottom">
                        <span class="how-float__pulse"></span>
                        <div><strong>No double bookings</strong><small>Database-enforced</small></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--roles">
        <div class="shell">
            <div class="section-head section-head--center">
                <div>
                    <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Three dashboards, one platform</span>
                    <h2>Built for everyone on the pitch</h2>
                </div>
            </div>
            <div class="role-grid">
                <article class="role-card role-card--dark">
                    <span class="role-card__number">01</span>
                    <div class="role-card__icon">⚽</div>
                    <h3>Players</h3>
                    <p>Discover venues, compare rates, see real availability and keep every booking in one dashboard.</p>
                    <ul>
                        <li>Live 30-minute slots</li>
                        <li>Booking history and status</li>
                        <li>Cancel within venue rules</li>
                    </ul>
                    <a class="text-link text-link--light" href="/register">Create a player account <span>→</span></a>
                </article>
                <article class="role-card">
                    <span class="role-card__number">02</span>
                    <div class="role-card__icon role-card__icon--green">⌂</div>
                    <h3>Venue owners</h3>
                    <p>Manage your venue, courts and price bands, then see exactly what you earn after commission.</p>
                    <ul>
                        <li>Court and schedule control</li>
                        <li>Gross, commission and net reports</li>
                        <li>Admin-approved listings</li>
                    </ul>
                    <a class="text-link" href="/register?role=owner">List your venue <span>→</span></a>
                </article>
                <article class="role-card">
                    <span class="role-card__number">03</span>
                    <div class="role-card__icon role-card__icon--blue">◎</div>
                    <h3>Platform admin</h3>
                    <p>Approve venues, manage accounts, set the commission rate and monitor platform activity.</p>
                    <ul>
                        <li>Venue approval workflow</li>
                        <li>Platform-wide revenue view</li>
                        <li>Account status controls</li>
                    </ul>
                    <a class="text-link" href="/login">Admin sign in <span>→</span></a>
                </article>
            </div>
        </div>
    </section>

    <section class="section section--owners" id="owners">
        <div class="shell">
            <div class="owners-panel">
                <div class="owners-panel__copy">
                    <span class="eyebrow eyebrow--lime"><span class="eyebrow__dot"></span> For venue operators</span>
                    <h2>Your venue. Your schedule.<br>Clear earnings.</h2>
                    <p>FutsalHub doesn't just send you bookings — it gives you a proper operations view. Publish courts and price bands, see upcoming games and track commission deductions against every paid booking.</p>
                    <div class="owners-panel__metrics">
                        <div><strong>Configurable</strong><span>Commission rate</span></div>
                        <div><strong>Per booking</strong><span>Net earnings</span></div>
                        <div><strong>Audit-ready</strong><span>Payment records</span></div>
                    </div>
                    <a class="btn btn--lime" href="/register?role=owner">Apply to list your venue <span>→</span></a>
                </div>
                <div class="owners-panel__visual">
                    <div class="earnings-card">
                        <div class="earnings-card__head">
                            <span>Owner overview</span>
                            <span class="badge badge--good">This month</span>
                        </div>
                        <div class="earnings-card__amount">
                            <small>Net earnings</small>
                            <strong>Rs 48,620</strong>
                            <span>+18% vs last month</span>
                        </div>
                        <div class="earnings-bars" aria-hidden="true">
                            <span style="height: 38%"></span><span style="height: 62%"></span><span style="height: 48%"></span>
                            <span style="height: 74%"></span><span style="height: 58%"></span><span style="height: 92%"></span>
                            <span style="height: 78%"></span><span style="height: 100%"></span>
                        </div>
                        <div class="earnings-card__rows">
                            <div><span>Gross bookings</span><strong>Rs 55,250</strong></div>
                            <div><span>Platform commission</span><strong class="negative">− Rs 6,630</strong></div>
                            <div class="is-total"><span>Net earnings</span><strong>Rs 48,620</strong></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--cta">
        <div class="shell">
            <div class="cta-band">
                <div>
                    <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Your next game starts here</span>
                    <h2>Less organising.<br>More playing.</h2>
                </div>
                <div class="cta-band__actions">
                    <a class="btn btn--dark btn--lg" href="/venues">Find a venue <span>→</span></a>
                    @if ($user === null)
                        <a class="btn btn--outline btn--lg" href="/register">Create an account</a>
                    @else
                        <a class="btn btn--outline btn--lg" href="{{ role_home($user['role']) }}">Open my dashboard</a>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
