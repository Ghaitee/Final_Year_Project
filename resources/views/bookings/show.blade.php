@extends('layouts.app')

@section('content')
    @php
        $latestPayment = $payments[0] ?? null;
        $paymentTone = $latestPayment !== null ? status_tone($latestPayment['status']) : 'neutral';
        $timeline = [
            ['label' => 'Booking created', 'detail' => format_datetime($booking['created_at']), 'done' => true],
            ['label' => 'Payment verified', 'detail' => $latestPayment !== null && $latestPayment['verified_at'] !== null ? format_datetime($latestPayment['verified_at']) : 'Waiting for payment', 'done' => $booking['status'] === 'confirmed' || $booking['status'] === 'completed'],
            ['label' => 'Play your game', 'detail' => format_date($booking['booking_date'], 'D, j M') . ' · ' . format_time($booking['start_time']), 'done' => in_array($booking['status'], ['completed'], true)],
            ['label' => 'Booking closed', 'detail' => $booking['status'] === 'completed' ? 'Game completed' : 'After the slot ends', 'done' => $booking['status'] === 'completed'],
        ];
    @endphp
    <section class="booking-hero booking-hero--{{ status_tone($booking['status']) }}">
        <div class="shell">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="/">Home</a><span>/</span>
                <a href="{{ role_home($user['role']) }}">Dashboard</a><span>/</span>
                <span>{{ $booking['reference'] }}</span>
            </nav>
            <div class="booking-hero__inner">
                <div>
                    <span class="eyebrow eyebrow--lime"><span class="eyebrow__dot"></span> Booking {{ $booking['reference'] }}</span>
                    <h1>{{ $booking['venue_name'] }}</h1>
                    <p>{{ $booking['court_name'] }} · {{ format_date($booking['booking_date'], 'D, j M Y') }} · {{ format_time($booking['start_time']) }} – {{ format_time($booking['end_time']) }}</p>
                </div>
                <span class="status-pill status-pill--{{ status_tone($booking['status']) }}">{{ status_label($booking['status']) }}</span>
            </div>
        </div>
    </section>

    <section class="section section--booking-detail">
        <div class="shell">
            @if ($paid && $booking['status'] === 'confirmed')
                <div class="success-banner">
                    <span class="success-banner__icon">✓</span>
                    <div><strong>Payment verified — you're on the pitch.</strong><p>The booking is confirmed and your slot is locked in. A confirmation reference is shown below.</p></div>
                </div>
            @endif

            <div class="booking-detail-grid">
                <div class="booking-detail-main">
                    <div class="panel">
                        <div class="panel__head">
                            <div>
                                <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Match card</span>
                                <h2>Booking details</h2>
                            </div>
                            <span class="badge badge--{{ status_tone($booking['status']) }}">{{ status_label($booking['status']) }}</span>
                        </div>
                        <div class="match-card">
                            <div class="match-card__venue">
                                <img src="{{ asset('assets/img/venue-1.jpg') }}" alt="{{ $booking['venue_name'] }}">
                                <div>
                                    <span class="label-pill">{{ $booking['venue_city'] }}</span>
                                    <h3>{{ $booking['venue_name'] }}</h3>
                                    <p>{{ $booking['venue_address'] }}</p>
                                </div>
                            </div>
                            <div class="match-card__score">
                                <div><small>Date</small><strong>{{ format_date($booking['booking_date'], 'd') }}</strong><span>{{ format_date($booking['booking_date'], 'M') }}</span></div>
                                <span class="match-card__vs">VS</span>
                                <div><small>Kick-off</small><strong>{{ format_date($booking['start_time'], 'g:i') }}</strong><span>{{ format_date($booking['start_time'], 'A') }}</span></div>
                            </div>
                        </div>
                        <div class="detail-rows">
                            <div><span>Court</span><strong>{{ $booking['court_name'] }} · {{ ucfirst($booking['court_type']) }}</strong></div>
                            <div><span>Duration</span><strong>{{ duration_label((int) $booking['duration_minutes']) }}</strong></div>
                            <div><span>Player</span><strong>{{ $booking['customer_name'] }}</strong></div>
                            <div><span>Email</span><strong>{{ $booking['customer_email'] }}</strong></div>
                            <div><span>Venue contact</span><strong>{{ $booking['venue_phone'] ?: 'Shared after confirmation' }}</strong></div>
                            <div><span>Booked on</span><strong>{{ format_datetime($booking['created_at']) }}</strong></div>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="panel__head panel__head--tight">
                            <h2>Status timeline</h2>
                        </div>
                        <div class="timeline">
                            @foreach ($timeline as $index => $step)
                                <div class="timeline__step {{ $step['done'] ? 'is-done' : '' }}">
                                    <span class="timeline__dot">{{ $step['done'] ? '✓' : $index + 1 }}</span>
                                    <div><strong>{{ $step['label'] }}</strong><small>{{ $step['detail'] }}</small></div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="panel">
                        <div class="panel__head">
                            <div><h2>Payment history</h2><p>Each attempt is retained for audit, including failed or cancelled payments.</p></div>
                            <span class="badge badge--{{ $paymentTone }}">{{ status_label($latestPayment['status'] ?? 'No payment') }}</span>
                        </div>
                        @if ($payments === [])
                            <p class="muted panel__empty">No payment attempt has been made yet.</p>
                        @else
                            <div class="table-wrap">
                                <table class="data-table">
                                    <thead><tr><th>Gateway</th><th>Reference</th><th>Amount</th><th>Status</th><th>Verified</th></tr></thead>
                                    <tbody>
                                        @foreach ($payments as $payment)
                                            <tr>
                                                <td><strong>{{ strtoupper($payment['gateway']) }}</strong></td>
                                                <td class="mono">{{ $payment['provider_reference'] ?: '—' }}</td>
                                                <td>{{ money($payment['amount']) }}</td>
                                                <td><span class="badge badge--{{ status_tone($payment['status']) }}">{{ status_label($payment['status']) }}</span></td>
                                                <td>{{ format_datetime($payment['verified_at']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <aside class="booking-detail-aside">
                    <div class="panel receipt">
                        <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Receipt</span>
                        <h2>Price breakdown</h2>
                        <div class="receipt__rows">
                            <div><span>Court hire</span><strong>{{ money($booking['subtotal']) }}</strong></div>
                            <div class="is-total"><span>Total</span><strong>{{ money($booking['total_amount']) }}</strong></div>
                            @if ($canSeeCommission)
                                <div class="receipt__divider"></div>
                                <div><span>Commission ({{ number_format((float) $booking['commission_rate'], 2) }}%)</span><strong class="negative">− {{ money($booking['commission_amount']) }}</strong></div>
                                <div><span>Venue net</span><strong>{{ money($booking['venue_net_amount']) }}</strong></div>
                                <div><span>Commission status</span><strong><span class="badge badge--{{ status_tone($booking['commission_status']) }}">{{ status_label($booking['commission_status']) }}</span></strong></div>
                            @endif
                        </div>

                        @if ($booking['status'] === 'pending')
                            <a class="btn btn--primary btn--block btn--lg" href="/checkout/{{ $booking['reference'] }}">Complete payment <span>→</span></a>
                            <p class="receipt__note">This hold expires {{ format_datetime($booking['expires_at'], 'g:i A, j M') }}.</p>
                        @elseif ($booking['status'] === 'confirmed')
                            <div class="receipt__paid"><span>✓</span> Paid and confirmed</div>
                        @elseif ($booking['status'] === 'completed')
                            <div class="receipt__paid"><span>✓</span> Game completed</div>
                        @endif

                        @if (! empty($booking['can_cancel']) && in_array($booking['status'], ['pending', 'confirmed'], true))
                            <button class="btn btn--danger-ghost btn--block" type="button" data-cancel-booking="{{ $booking['reference'] }}">Cancel booking</button>
                            <p class="receipt__note">Cancelling releases the slot. If a payment was verified, the commission entry is marked for reversal; refunds are handled outside this prototype.</p>
                        @endif
                    </div>

                    <div class="panel booking-help">
                        <h3>Need to change something?</h3>
                        <p>Contact the venue directly for match changes. For platform issues, include your reference <strong>{{ $booking['reference'] }}</strong>.</p>
                        <a class="text-link" href="mailto:support@futsalhub.test">Contact support →</a>
                    </div>

                    <a class="text-link checkout-back" href="{{ role_home($user['role']) }}">← Back to dashboard</a>
                </aside>
            </div>
        </div>
    </section>
@endsection
