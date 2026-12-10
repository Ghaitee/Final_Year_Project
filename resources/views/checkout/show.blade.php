@extends('layouts.app')

@section('content')
    @php
        $initiated = array_values(array_filter($payments, static fn (array $payment): bool => $payment['status'] === 'initiated'));
    @endphp
    <section class="checkout-page">
        <div class="shell">
            <div class="checkout-stepper">
                <div class="checkout-stepper__step is-done"><span>1</span><div><strong>Choose a slot</strong><small>{{ $booking['court_name'] }}</small></div></div>
                <div class="checkout-stepper__line is-done"></div>
                <div class="checkout-stepper__step is-current"><span>2</span><div><strong>Complete payment</strong><small>Secure checkout</small></div></div>
                <div class="checkout-stepper__line"></div>
                <div class="checkout-stepper__step"><span>3</span><div><strong>Play</strong><small>{{ format_date($booking['booking_date'], 'D, j M') }}</small></div></div>
            </div>

            <div class="checkout-grid">
                <div class="checkout-main">
                    <div class="panel">
                        <div class="panel__head">
                            <div>
                                <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Your reservation</span>
                                <h1>Almost on the pitch.</h1>
                                <p>Review the details and complete payment to confirm your slot.</p>
                            </div>
                            <span class="badge badge--warn">Awaiting payment</span>
                        </div>

                        <div class="checkout-venue">
                            <img src="/assets/img/venue-1.jpg" alt="{{ $booking['venue_name'] }}">
                            <div>
                                <span class="label-pill">{{ $booking['venue_city'] }}</span>
                                <h2>{{ $booking['venue_name'] }}</h2>
                                <p>{{ $booking['venue_address'] }}</p>
                            </div>
                        </div>

                        <div class="detail-rows">
                            <div><span>Court</span><strong>{{ $booking['court_name'] }} · {{ ucfirst($booking['court_type']) }}</strong></div>
                            <div><span>Date</span><strong>{{ format_date($booking['booking_date'], 'D, j M Y') }}</strong></div>
                            <div><span>Time</span><strong>{{ format_time($booking['start_time']) }} – {{ format_time($booking['end_time']) }}</strong></div>
                            <div><span>Duration</span><strong>{{ duration_label((int) $booking['duration_minutes']) }}</strong></div>
                            <div><span>Booking reference</span><strong class="mono">{{ $booking['reference'] }}</strong></div>
                            <div><span>Player</span><strong>{{ $booking['customer_name'] }}</strong></div>
                        </div>

                        <div class="checkout-notice">
                            <span>i</span>
                            <p>Your slot is held for a limited time. If payment is not completed and verified, the slot is automatically released for other players.</p>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="panel__head panel__head--tight">
                            <h2>Payment options</h2>
                            <span class="badge badge--neutral">NPR</span>
                        </div>
                        <div class="payment-methods">
                            <label class="payment-method is-disabled">
                                <input type="radio" name="gateway" value="esewa" disabled>
                                <span class="payment-method__logo payment-method__logo--esewa">eSewa</span>
                                <span class="payment-method__body"><strong>eSewa ePay</strong><small>Merchant sandbox credentials required</small></span>
                                <span class="badge badge--neutral">Setup pending</span>
                            </label>
                            <label class="payment-method is-disabled">
                                <input type="radio" name="gateway" value="khalti" disabled>
                                <span class="payment-method__logo payment-method__logo--khalti">Khalti</span>
                                <span class="payment-method__body"><strong>Khalti ePayment</strong><small>Merchant sandbox credentials required</small></span>
                                <span class="badge badge--neutral">Setup pending</span>
                            </label>
                            <label class="payment-method is-selected">
                                <input type="radio" name="gateway" value="mock" checked {{ $mockEnabled ? '' : 'disabled' }}>
                                <span class="payment-method__logo payment-method__logo--mock">T</span>
                                <span class="payment-method__body"><strong>Test payment</strong><small>Development gateway — no real money is charged</small></span>
                                <span class="badge badge--good">Available</span>
                            </label>
                        </div>
                        <p class="payment-disclaimer">For this academic prototype, eSewa and Khalti redirect flows are scaffolded but remain disabled until merchant sandbox credentials are supplied. The test gateway exercises the same server-side verification and commission logic.</p>
                    </div>
                </div>

                <aside class="checkout-aside">
                    <div class="checkout-summary" data-checkout data-booking-reference="{{ $booking['reference'] }}" data-expires-in="{{ (int) $secondsLeft }}">
                        <div class="checkout-summary__head">
                            <span>Order summary</span>
                            <span class="countdown" data-countdown data-expires-in="{{ (int) $secondsLeft }}">{{ sprintf('%02d:%02d', intdiv($secondsLeft, 60), $secondsLeft % 60) }}</span>
                        </div>
                        <div class="checkout-summary__rows">
                            <div><span>Court hire</span><strong>{{ money($booking['subtotal']) }}</strong></div>
                            <div><span>Platform fee</span><strong>Included</strong></div>
                            <div class="is-total"><span>Total due</span><strong>{{ money($booking['total_amount']) }}</strong></div>
                        </div>
                        <button class="btn btn--primary btn--block btn--lg" type="button" data-pay-now>
                            Pay {{ money($booking['total_amount']) }} <span>→</span>
                        </button>
                        <div class="form-alert" data-checkout-alert hidden></div>
                        <p class="checkout-summary__note">By paying, you accept the venue's booking and cancellation rules. The booking is confirmed only after the payment is verified server-side.</p>
                        <div class="checkout-summary__secure"><span>✓</span> Server-verified payment · PCI-safe redirect model</div>
                    </div>

                    @if ($initiated !== [])
                        <div class="panel pending-payment">
                            <strong>Payment already started</strong>
                            <p>If you closed the payment window, start a new attempt. Unverified attempts are recorded for audit.</p>
                        </div>
                    @endif

                    <a class="text-link checkout-back" href="/venues/{{ $booking['venue_slug'] }}">← Back to venue</a>
                </aside>
            </div>
        </div>
    </section>
@endsection
