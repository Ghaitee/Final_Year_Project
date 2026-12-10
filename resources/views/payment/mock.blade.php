@extends('layouts.app')

@section('content')
    <section class="mock-pay-page">
        <div class="mock-pay">
            <div class="mock-pay__top">
                <div class="mock-pay__brand">
                    <span class="mock-pay__mark">F</span>
                    <div><strong>FutsalHub Pay</strong><small>Test gateway · not a real transaction</small></div>
                </div>
                <span class="badge badge--warn">Test mode</span>
            </div>

            <div class="mock-pay__amount">
                <span>Amount to pay</span>
                <strong>{{ money($payment['amount']) }}</strong>
                <small>Booking {{ $booking['reference'] }}</small>
            </div>

            <div class="mock-pay__details">
                <div><span>Merchant</span><strong>{{ $booking['venue_name'] }}</strong></div>
                <div><span>Court</span><strong>{{ $booking['court_name'] }}</strong></div>
                <div><span>Slot</span><strong>{{ format_date($booking['booking_date'], 'D, j M') }} · {{ format_time($booking['start_time']) }} – {{ format_time($booking['end_time']) }}</strong></div>
                <div><span>Payment reference</span><strong class="mono">{{ $payment['provider_reference'] }}</strong></div>
            </div>

            <div class="mock-pay__timer">
                <span class="countdown countdown--lg" data-countdown data-expires-in="{{ (int) $secondsLeft }}">{{ sprintf('%02d:%02d', intdiv($secondsLeft, 60), $secondsLeft % 60) }}</span>
                <span>left to complete this test payment</span>
            </div>

            <div class="mock-pay__actions" data-mock-payment="{{ (int) $payment['id'] }}" data-booking-reference="{{ $booking['reference'] }}">
                <button class="btn btn--primary btn--block btn--lg" type="button" data-mock-outcome="success">Simulate successful payment</button>
                <div class="mock-pay__secondary">
                    <button class="btn btn--outline" type="button" data-mock-outcome="failed">Simulate failure</button>
                    <button class="btn btn--danger-ghost" type="button" data-mock-outcome="cancelled">Cancel payment</button>
                </div>
                <div class="form-alert" data-mock-alert hidden></div>
            </div>

            <div class="mock-pay__note">
                <span>i</span>
                <p>This screen replaces the eSewa/Khalti redirect for demonstration. Choosing “successful” calls the same server-side verification endpoint that a real gateway callback would use — the booking is confirmed and commission is recorded only after verification.</p>
            </div>

            <div class="mock-pay__footer">
                <span>FutsalHub academic prototype · 2026</span>
                <a href="/checkout/{{ $booking['reference'] }}">Back to checkout</a>
            </div>
        </div>
    </section>
@endsection
