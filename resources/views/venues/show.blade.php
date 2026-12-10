@extends('layouts.app')

@section('content')
    @php
        $today = now()->toDateString();
        $currentDay = (int) now()->dayOfWeek;
        $tomorrow = now()->addDay()->toDateString();
        $defaultDate = $tomorrow >= $maxDate ? $maxDate : $tomorrow;
        $courtsPayload = array_map(static fn (array $court): array => [
            'id' => (int) $court['id'],
            'name' => $court['name'],
            'type' => $court['court_type'],
        ], $courts);
    @endphp
    <section class="venue-masthead">
        <div class="venue-masthead__image">
            <img src="{{ $venue['cover_image_url'] ?? '/assets/img/venue-1.jpg' }}" alt="{{ $venue['name'] }}">
            <div class="venue-masthead__scrim"></div>
        </div>
        <div class="shell venue-masthead__content">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="/">Home</a><span>/</span><a href="/venues">Venues</a><span>/</span><span>{{ $venue['name'] }}</span>
            </nav>
            <div class="venue-masthead__badges">
                <span class="badge badge--lime">Verified venue</span>
                <span class="badge badge--glass">★ 4.8 player rating</span>
            </div>
            <h1>{{ $venue['name'] }}</h1>
            <p class="venue-masthead__location">
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 18s6-5.1 6-10A6 6 0 0 0 4 8c0 4.9 6 10 6 10Z" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="10" cy="8" r="2.2" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
                {{ $venue['address'] }}, {{ $venue['city'] }}
            </p>
            <div class="venue-masthead__meta">
                <span>{{ (int) $venue['court_count'] }} {{ (int) $venue['court_count'] === 1 ? 'court' : 'courts' }}</span>
                <span class="meta-dot">•</span>
                <span>Open 7 days</span>
                <span class="meta-dot">•</span>
                <span>{{ $venue['min_price'] !== null ? 'From ' . money($venue['min_price']) . ' / hour' : 'Pricing on request' }}</span>
            </div>
        </div>
    </section>

    <section class="section section--venue-detail">
        <div class="shell venue-layout">
            <div class="venue-detail">
                <div class="detail-block">
                    <h2>About the venue</h2>
                    <p class="detail-lead">{!! nl2br(e($venue['description'] ?? 'A verified futsal venue on the FutsalHub network.')) !!}</p>
                    <div class="amenity-grid">
                        <div class="amenity"><span>◈</span><div><strong>Floodlit courts</strong><small>Evening games covered</small></div></div>
                        <div class="amenity"><span>◫</span><div><strong>Changing rooms</strong><small>Get match-ready</small></div></div>
                        <div class="amenity"><span>◌</span><div><strong>Free parking</strong><small>On-site spaces</small></div></div>
                        <div class="amenity"><span>◉</span><div><strong>Spectator area</strong><small>Room for the bench</small></div></div>
                    </div>
                </div>

                <div class="detail-block">
                    <div class="detail-block__head">
                        <div>
                            <h2>Courts &amp; pricing</h2>
                            <p>Prices are shown per hour. Book in 30-minute blocks.</p>
                        </div>
                        <span class="badge badge--neutral">{{ count($courts) }} bookable</span>
                    </div>
                    <div class="court-list">
                        @foreach ($courts as $court)
                            <article class="court-row">
                                <div class="court-row__main">
                                    <span class="court-row__icon">{{ $court['court_type'] === 'indoor' ? '▦' : '◍' }}</span>
                                    <div>
                                        <h3>{{ $court['name'] }}</h3>
                                        <p>{{ ucfirst($court['court_type']) }} court · {{ count($court['pricing_rules']) }} price bands</p>
                                    </div>
                                </div>
                                <div class="court-row__prices">
                                    @if ($court['pricing_rules'] === [])
                                        <span class="muted">Pricing coming soon</span>
                                    @else
                                        @foreach ($court['pricing_rules'] as $rule)
                                            <div class="price-line">
                                                <span>{{ format_time($rule['start_time']) }} – {{ format_time($rule['end_time']) }}</span>
                                                <strong>{{ money($rule['hourly_rate']) }}<small>/hr</small></strong>
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                <div class="detail-block detail-block--split">
                    <div>
                        <h2>Opening hours</h2>
                        <div class="hours-list">
                            @foreach ($venue['operating_hours'] as $hours)
                                <div class="{{ $hours['day_of_week'] === $currentDay ? 'is-today' : '' }}">
                                    <span>{{ $hours['day_name'] }}{{ $hours['day_of_week'] === $currentDay ? ' · Today' : '' }}</span>
                                    <strong>{{ $hours['is_closed'] ? 'Closed' : format_time($hours['opens_at']) . ' – ' . format_time($hours['closes_at']) }}</strong>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <h2>Good to know</h2>
                        <ul class="policy-list">
                            <li><span>01</span> Arrive 10 minutes before your slot.</li>
                            <li><span>02</span> Free cancellation while the booking is pending or before the slot starts.</li>
                            <li><span>03</span> Bring indoor shoes — no studs on the turf.</li>
                            <li><span>04</span> The venue contact is shared on your booking confirmation.</li>
                        </ul>
                    </div>
                </div>

                <div class="detail-block venue-contact">
                    <div>
                        <h2>Questions for the venue?</h2>
                        <p>Contact {{ $venue['owner_name'] ?? 'the venue team' }} directly about facilities, tournaments or group bookings.</p>
                    </div>
                    <div class="venue-contact__details">
                        @if (!empty($venue['phone']))<a href="tel:{{ $venue['phone'] }}">☎ {{ $venue['phone'] }}</a>@endif
                        @if (!empty($venue['email']))<a href="mailto:{{ $venue['email'] }}">✉ {{ $venue['email'] }}</a>@endif
                    </div>
                </div>
            </div>

            <aside class="booking-column">
                <div class="booking-card"
                     data-booking-widget
                     data-venue-id="{{ (int) $venue['id'] }}"
                     data-venue-slug="{{ $venue['slug'] }}"
                     data-authenticated="{{ $user !== null ? '1' : '0' }}"
                     data-login-url="{{ $loginUrl }}"
                     data-today="{{ $today }}"
                     data-max-date="{{ $maxDate }}">
                    <div class="booking-card__head">
                        <div>
                            <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Book a court</span>
                            <h2>Claim your slot</h2>
                        </div>
                        <span class="booking-card__hold">15 min hold</span>
                    </div>

                    <label class="form-field">
                        <span>Court</span>
                        <select id="booking-court" data-booking-court>
                            @foreach ($courts as $court)
                                <option value="{{ (int) $court['id'] }}">{{ $court['name'] }} · {{ ucfirst($court['court_type']) }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="form-field">
                        <span>Date</span>
                        <input type="date" id="booking-date" data-booking-date value="{{ $defaultDate }}" min="{{ $today }}" max="{{ $maxDate }}">
                    </label>

                    <div class="booking-slots-head">
                        <span>Available slots</span>
                        <span class="booking-slots-legend"><i></i> Open <i class="is-booked"></i> Taken</span>
                    </div>
                    <div class="slot-picker" data-booking-slots>
                        <div class="slot-picker__loading"><span></span> Checking live availability…</div>
                    </div>

                    <div class="booking-options" data-booking-options hidden>
                        <label class="form-field">
                            <span>Duration</span>
                            <select id="booking-duration" data-booking-duration></select>
                        </label>
                        <div class="booking-summary">
                            <div><span>Court</span><strong data-booking-summary-court>—</strong></div>
                            <div><span>Time</span><strong data-booking-summary-time>—</strong></div>
                            <div class="is-total"><span>Total</span><strong data-booking-total>Rs 0</strong></div>
                        </div>
                    </div>

                    <button class="btn btn--primary btn--block" type="button" data-booking-submit disabled>
                        {{ $user !== null ? 'Continue to payment' : 'Log in to book this slot' }}
                    </button>
                    <p class="booking-card__note">You'll be redirected to payment after choosing a slot. The booking is confirmed only after server-side payment verification.</p>
                    <div class="form-alert" data-booking-alert hidden></div>
                </div>

                <div class="booking-assurance">
                    <div><span>✓</span><p><strong>No double booking</strong><small>Database-level slot lock</small></p></div>
                    <div><span>↺</span><p><strong>Flexible cancel</strong><small>Before your slot starts</small></p></div>
                    <div><span>₨</span><p><strong>Local payments</strong><small>eSewa / Khalti ready</small></p></div>
                </div>
            </aside>
        </div>
    </section>

    <script type="application/json" id="booking-courts-data">@json($courtsPayload)</script>
@endsection
