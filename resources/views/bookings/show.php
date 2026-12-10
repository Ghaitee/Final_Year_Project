<?php
/** @var array $booking */
/** @var array $payments */
/** @var bool $canSeeCommission */
$paid = isset($_GET['paid']);
$latestPayment = $payments[0] ?? null;
$paymentTone = $latestPayment !== null ? status_tone($latestPayment['status']) : 'neutral';
$timeline = [
    ['label' => 'Booking created', 'detail' => format_datetime($booking['created_at']), 'done' => true],
    ['label' => 'Payment verified', 'detail' => $latestPayment !== null && $latestPayment['verified_at'] !== null ? format_datetime($latestPayment['verified_at']) : 'Waiting for payment', 'done' => $booking['status'] === 'confirmed' || $booking['status'] === 'completed'],
    ['label' => 'Play your game', 'detail' => format_date($booking['booking_date'], 'D, j M') . ' · ' . format_time($booking['start_time']), 'done' => in_array($booking['status'], ['completed'], true)],
    ['label' => 'Booking closed', 'detail' => $booking['status'] === 'completed' ? 'Game completed' : 'After the slot ends', 'done' => $booking['status'] === 'completed'],
];
?>
<section class="booking-hero booking-hero--<?= e(status_tone($booking['status'])) ?>">
    <div class="shell">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="/">Home</a><span>/</span>
            <a href="<?= e(role_home(\App\Core\Auth::user()['role'])) ?>">Dashboard</a><span>/</span>
            <span><?= e($booking['reference']) ?></span>
        </nav>
        <div class="booking-hero__inner">
            <div>
                <span class="eyebrow eyebrow--lime"><span class="eyebrow__dot"></span> Booking <?= e($booking['reference']) ?></span>
                <h1><?= e($booking['venue_name']) ?></h1>
                <p><?= e($booking['court_name']) ?> · <?= e(format_date($booking['booking_date'], 'D, j M Y')) ?> · <?= e(format_time($booking['start_time'])) ?> – <?= e(format_time($booking['end_time'])) ?></p>
            </div>
            <span class="status-pill status-pill--<?= e(status_tone($booking['status'])) ?>"><?= e(status_label($booking['status'])) ?></span>
        </div>
    </div>
</section>

<section class="section section--booking-detail">
    <div class="shell">
        <?php if ($paid && $booking['status'] === 'confirmed'): ?>
            <div class="success-banner">
                <span class="success-banner__icon">✓</span>
                <div><strong>Payment verified — you're on the pitch.</strong><p>The booking is confirmed and your slot is locked in. A confirmation reference is shown below.</p></div>
            </div>
        <?php endif; ?>

        <div class="booking-detail-grid">
            <div class="booking-detail-main">
                <div class="panel">
                    <div class="panel__head">
                        <div>
                            <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Match card</span>
                            <h2>Booking details</h2>
                        </div>
                        <span class="badge badge--<?= e(status_tone($booking['status'])) ?>"><?= e(status_label($booking['status'])) ?></span>
                    </div>
                    <div class="match-card">
                        <div class="match-card__venue">
                            <img src="<?= e(asset('img/venue-1.jpg')) ?>" alt="<?= e($booking['venue_name']) ?>">
                            <div>
                                <span class="label-pill"><?= e($booking['venue_city']) ?></span>
                                <h3><?= e($booking['venue_name']) ?></h3>
                                <p><?= e($booking['venue_address']) ?></p>
                            </div>
                        </div>
                        <div class="match-card__score">
                            <div><small>Date</small><strong><?= e(date('d', strtotime($booking['booking_date']))) ?></strong><span><?= e(date('M', strtotime($booking['booking_date']))) ?></span></div>
                            <span class="match-card__vs">VS</span>
                            <div><small>Kick-off</small><strong><?= e(date('g:i', strtotime($booking['start_time']))) ?></strong><span><?= e(date('A', strtotime($booking['start_time']))) ?></span></div>
                        </div>
                    </div>
                    <div class="detail-rows">
                        <div><span>Court</span><strong><?= e($booking['court_name']) ?> · <?= e(ucfirst($booking['court_type'])) ?></strong></div>
                        <div><span>Duration</span><strong><?= e(duration_label((int) $booking['duration_minutes'])) ?></strong></div>
                        <div><span>Player</span><strong><?= e($booking['customer_name']) ?></strong></div>
                        <div><span>Email</span><strong><?= e($booking['customer_email']) ?></strong></div>
                        <div><span>Venue contact</span><strong><?= e($booking['venue_phone'] ?: 'Shared after confirmation') ?></strong></div>
                        <div><span>Booked on</span><strong><?= e(format_datetime($booking['created_at'])) ?></strong></div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel__head panel__head--tight">
                        <h2>Status timeline</h2>
                    </div>
                    <div class="timeline">
                        <?php foreach ($timeline as $index => $step): ?>
                            <div class="timeline__step <?= $step['done'] ? 'is-done' : '' ?>">
                                <span class="timeline__dot"><?= $step['done'] ? '✓' : $index + 1 ?></span>
                                <div><strong><?= e($step['label']) ?></strong><small><?= e($step['detail']) ?></small></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel__head">
                        <div><h2>Payment history</h2><p>Each attempt is retained for audit, including failed or cancelled payments.</p></div>
                        <span class="badge badge--<?= e($paymentTone) ?>"><?= e(status_label($latestPayment['status'] ?? 'No payment')) ?></span>
                    </div>
                    <?php if ($payments === []): ?>
                        <p class="muted panel__empty">No payment attempt has been made yet.</p>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead><tr><th>Gateway</th><th>Reference</th><th>Amount</th><th>Status</th><th>Verified</th></tr></thead>
                                <tbody>
                                    <?php foreach ($payments as $payment): ?>
                                        <tr>
                                            <td><strong><?= e(strtoupper($payment['gateway'])) ?></strong></td>
                                            <td class="mono"><?= e($payment['provider_reference'] ?: '—') ?></td>
                                            <td><?= e(money($payment['amount'])) ?></td>
                                            <td><span class="badge badge--<?= e(status_tone($payment['status'])) ?>"><?= e(status_label($payment['status'])) ?></span></td>
                                            <td><?= e(format_datetime($payment['verified_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <aside class="booking-detail-aside">
                <div class="panel receipt">
                    <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Receipt</span>
                    <h2>Price breakdown</h2>
                    <div class="receipt__rows">
                        <div><span>Court hire</span><strong><?= e(money($booking['subtotal'])) ?></strong></div>
                        <div class="is-total"><span>Total</span><strong><?= e(money($booking['total_amount'])) ?></strong></div>
                        <?php if ($canSeeCommission): ?>
                            <div class="receipt__divider"></div>
                            <div><span>Commission (<?= e(number_format((float) $booking['commission_rate'], 2)) ?>%)</span><strong class="negative">− <?= e(money($booking['commission_amount'])) ?></strong></div>
                            <div><span>Venue net</span><strong><?= e(money($booking['venue_net_amount'])) ?></strong></div>
                            <div><span>Commission status</span><strong><span class="badge badge--<?= e(status_tone($booking['commission_status'])) ?>"><?= e(status_label($booking['commission_status'])) ?></span></strong></div>
                        <?php endif; ?>
                    </div>

                    <?php if ($booking['status'] === 'pending'): ?>
                        <a class="btn btn--primary btn--block btn--lg" href="/checkout/<?= e($booking['reference']) ?>">Complete payment <span>→</span></a>
                        <p class="receipt__note">This hold expires <?= e(format_datetime($booking['expires_at'], 'g:i A, j M')) ?>.</p>
                    <?php elseif ($booking['status'] === 'confirmed'): ?>
                        <div class="receipt__paid"><span>✓</span> Paid and confirmed</div>
                    <?php elseif ($booking['status'] === 'completed'): ?>
                        <div class="receipt__paid"><span>✓</span> Game completed</div>
                    <?php endif; ?>

                    <?php if (!empty($booking['can_cancel']) && in_array($booking['status'], ['pending', 'confirmed'], true)): ?>
                        <button class="btn btn--danger-ghost btn--block" type="button" data-cancel-booking="<?= e($booking['reference']) ?>">Cancel booking</button>
                        <p class="receipt__note">Cancelling releases the slot. If a payment was verified, the commission entry is marked for reversal; refunds are handled outside this prototype.</p>
                    <?php endif; ?>
                </div>

                <div class="panel booking-help">
                    <h3>Need to change something?</h3>
                    <p>Contact the venue directly for match changes. For platform issues, include your reference <strong><?= e($booking['reference']) ?></strong>.</p>
                    <a class="text-link" href="mailto:support@futsalhub.test">Contact support →</a>
                </div>

                <a class="text-link checkout-back" href="<?= e(role_home(\App\Core\Auth::user()['role'])) ?>">← Back to dashboard</a>
            </aside>
        </div>
    </div>
</section>
