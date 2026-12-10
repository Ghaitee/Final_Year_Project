@extends('layouts.app')

@section('content')
    @php
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    @endphp
    <section class="dashboard-head">
        <div class="shell dashboard-head__inner">
            <div>
                <span class="eyebrow eyebrow--lime"><span class="eyebrow__dot"></span> Player dashboard</span>
                <h1>{{ $greeting }}, {{ $user['first_name'] }}.</h1>
                <p>Your next game, payment status and booking history — all in one place.</p>
            </div>
            <a class="btn btn--lime" href="/venues">Book a court <span>→</span></a>
        </div>
    </section>

    <section class="section section--dashboard">
        <div class="shell">
            <div class="stat-grid">
                <div class="stat-card">
                    <span class="stat-card__icon">◷</span>
                    <div><small>Upcoming games</small><strong>{{ (int) $stats['upcoming_bookings'] }}</strong><span>next on the calendar</span></div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon">◎</span>
                    <div><small>Total bookings</small><strong>{{ (int) $stats['total_bookings'] }}</strong><span>all time</span></div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon">✓</span>
                    <div><small>Completed</small><strong>{{ (int) $stats['completed_bookings'] }}</strong><span>games played</span></div>
                </div>
                <div class="stat-card stat-card--accent">
                    <span class="stat-card__icon">₨</span>
                    <div><small>Total spent</small><strong>{{ money($stats['total_spent']) }}</strong><span>confirmed bookings</span></div>
                </div>
            </div>

            <div class="dashboard-grid">
                <div class="dashboard-main">
                    <div class="panel">
                        <div class="panel__head">
                            <div>
                                <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Next up</span>
                                <h2>Upcoming bookings</h2>
                            </div>
                            <span class="badge badge--neutral">{{ count($upcoming) }} {{ count($upcoming) === 1 ? 'booking' : 'bookings' }}</span>
                        </div>

                        @if ($upcoming === [])
                            <div class="empty-state empty-state--compact">
                                <span class="empty-state__icon">◷</span>
                                <h3>No upcoming games yet</h3>
                                <p>Find a venue and claim a slot — your next game is a few clicks away.</p>
                                <a class="btn btn--primary" href="/venues">Browse venues</a>
                            </div>
                        @else
                            <div class="booking-list">
                                @foreach ($upcoming as $booking)
                                    <article class="booking-item">
                                        <div class="date-tile">
                                            <span>{{ format_date($booking['booking_date'], 'M') }}</span>
                                            <strong>{{ format_date($booking['booking_date'], 'd') }}</strong>
                                        </div>
                                        <div class="booking-item__main">
                                            <div class="booking-item__top">
                                                <h3>{{ $booking['venue_name'] }}</h3>
                                                <span class="badge badge--{{ status_tone($booking['status']) }}">{{ status_label($booking['status']) }}</span>
                                            </div>
                                            <p>{{ $booking['court_name'] }} · {{ format_time($booking['start_time']) }} – {{ format_time($booking['end_time']) }} · {{ duration_label((int) $booking['duration_minutes']) }}</p>
                                            <div class="booking-item__meta">
                                                <span>Ref {{ $booking['reference'] }}</span>
                                                @if ($booking['status'] === 'pending')
                                                    <span class="text-warn">Payment due {{ format_datetime($booking['expires_at'], 'g:i A') }}</span>
                                                @else
                                                    <span>{{ $booking['venue_city'] }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="booking-item__side">
                                            <strong>{{ money($booking['total_amount']) }}</strong>
                                            <div class="booking-item__actions">
                                                @if ($booking['status'] === 'pending')
                                                    <a class="btn btn--primary btn--sm" href="/checkout/{{ $booking['reference'] }}">Pay now</a>
                                                @endif
                                                <a class="btn btn--ghost btn--sm" href="/bookings/{{ $booking['reference'] }}">View</a>
                                                @if ($booking['can_cancel'])
                                                    <button class="btn btn--danger-ghost btn--sm" type="button" data-cancel-booking="{{ $booking['reference'] }}">Cancel</button>
                                                @endif
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="panel">
                        <div class="panel__head">
                            <div>
                                <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> The archive</span>
                                <h2>Booking history</h2>
                            </div>
                        </div>

                        @if ($history === [])
                            <p class="muted panel__empty">Completed and cancelled bookings will appear here.</p>
                        @else
                            <div class="table-wrap">
                                <table class="data-table">
                                    <thead>
                                        <tr><th>Venue / court</th><th>Date</th><th>Time</th><th>Status</th><th class="align-right">Total</th><th></th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($history as $booking)
                                            <tr>
                                                <td>
                                                    <strong>{{ $booking['venue_name'] }}</strong>
                                                    <small>{{ $booking['court_name'] }} · {{ $booking['venue_city'] }}</small>
                                                </td>
                                                <td>{{ format_date($booking['booking_date'], 'j M Y') }}</td>
                                                <td>{{ format_time($booking['start_time']) }} – {{ format_time($booking['end_time']) }}</td>
                                                <td><span class="badge badge--{{ status_tone($booking['status']) }}">{{ status_label($booking['status']) }}</span></td>
                                                <td class="align-right">{{ money($booking['total_amount']) }}</td>
                                                <td class="align-right"><a class="text-link" href="/bookings/{{ $booking['reference'] }}">View</a></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <aside class="dashboard-aside">
                    <div class="panel profile-card">
                        <span class="avatar avatar--xl">{{ initials($user) }}</span>
                        <h3>{{ $user['first_name'] . ' ' . $user['last_name'] }}</h3>
                        <span class="badge badge--lime">{{ role_label($user['role']) }}</span>
                        <div class="profile-card__rows">
                            <div><span>Email</span><strong>{{ $user['email'] }}</strong></div>
                            <div><span>Phone</span><strong>{{ $user['phone'] ?: 'Not added' }}</strong></div>
                            <div><span>Member since</span><strong>{{ format_date($user['created_at'], 'M Y') }}</strong></div>
                        </div>
                    </div>

                    <div class="panel quick-panel">
                        <h3>Quick actions</h3>
                        <a href="/venues"><span>⌕</span><div><strong>Find a venue</strong><small>Browse courts and live slots</small></div><i>→</i></a>
                        <a href="/#how-it-works"><span>?</span><div><strong>How booking works</strong><small>Hold, pay, play</small></div><i>→</i></a>
                        <a href="/venues"><span>★</span><div><strong>Popular venues</strong><small>See what's trending</small></div><i>→</i></a>
                    </div>

                    <div class="support-card">
                        <span class="support-card__icon">i</span>
                        <h3>Need a hand?</h3>
                        <p>Payment or booking issue? Contact the platform team with your booking reference.</p>
                        <a href="mailto:support@futsalhub.test">support@futsalhub.test</a>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
