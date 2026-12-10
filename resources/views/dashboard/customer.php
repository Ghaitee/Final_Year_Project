<?php
/** @var array $stats */
/** @var array $upcoming */
/** @var array $history */
$user = \App\Core\Auth::user();
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
?>
<section class="dashboard-head">
    <div class="shell dashboard-head__inner">
        <div>
            <span class="eyebrow eyebrow--lime"><span class="eyebrow__dot"></span> Player dashboard</span>
            <h1><?= e($greeting) ?>, <?= e($user['first_name']) ?>.</h1>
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
                <div><small>Upcoming games</small><strong><?= (int) $stats['upcoming_bookings'] ?></strong><span>next on the calendar</span></div>
            </div>
            <div class="stat-card">
                <span class="stat-card__icon">◎</span>
                <div><small>Total bookings</small><strong><?= (int) $stats['total_bookings'] ?></strong><span>all time</span></div>
            </div>
            <div class="stat-card">
                <span class="stat-card__icon">✓</span>
                <div><small>Completed</small><strong><?= (int) $stats['completed_bookings'] ?></strong><span>games played</span></div>
            </div>
            <div class="stat-card stat-card--accent">
                <span class="stat-card__icon">₨</span>
                <div><small>Total spent</small><strong><?= e(money($stats['total_spent'])) ?></strong><span>confirmed bookings</span></div>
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
                        <span class="badge badge--neutral"><?= count($upcoming) ?> <?= count($upcoming) === 1 ? 'booking' : 'bookings' ?></span>
                    </div>

                    <?php if ($upcoming === []): ?>
                        <div class="empty-state empty-state--compact">
                            <span class="empty-state__icon">◷</span>
                            <h3>No upcoming games yet</h3>
                            <p>Find a venue and claim a slot — your next game is a few clicks away.</p>
                            <a class="btn btn--primary" href="/venues">Browse venues</a>
                        </div>
                    <?php else: ?>
                        <div class="booking-list">
                            <?php foreach ($upcoming as $booking): ?>
                                <article class="booking-item">
                                    <div class="date-tile">
                                        <span><?= e(date('M', strtotime($booking['booking_date']))) ?></span>
                                        <strong><?= e(date('d', strtotime($booking['booking_date']))) ?></strong>
                                    </div>
                                    <div class="booking-item__main">
                                        <div class="booking-item__top">
                                            <h3><?= e($booking['venue_name']) ?></h3>
                                            <span class="badge badge--<?= e(status_tone($booking['status'])) ?>"><?= e(status_label($booking['status'])) ?></span>
                                        </div>
                                        <p><?= e($booking['court_name']) ?> · <?= e(format_time($booking['start_time'])) ?> – <?= e(format_time($booking['end_time'])) ?> · <?= e(duration_label((int) $booking['duration_minutes'])) ?></p>
                                        <div class="booking-item__meta">
                                            <span>Ref <?= e($booking['reference']) ?></span>
                                            <?php if ($booking['status'] === 'pending'): ?>
                                                <span class="text-warn">Payment due <?= e(format_datetime($booking['expires_at'], 'g:i A')) ?></span>
                                            <?php else: ?>
                                                <span><?= e($booking['venue_city']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="booking-item__side">
                                        <strong><?= e(money($booking['total_amount'])) ?></strong>
                                        <div class="booking-item__actions">
                                            <?php if ($booking['status'] === 'pending'): ?>
                                                <a class="btn btn--primary btn--sm" href="/checkout/<?= e($booking['reference']) ?>">Pay now</a>
                                            <?php endif; ?>
                                            <a class="btn btn--ghost btn--sm" href="/bookings/<?= e($booking['reference']) ?>">View</a>
                                            <?php if ($booking['can_cancel']): ?>
                                                <button class="btn btn--danger-ghost btn--sm" type="button" data-cancel-booking="<?= e($booking['reference']) ?>">Cancel</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="panel">
                    <div class="panel__head">
                        <div>
                            <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> The archive</span>
                            <h2>Booking history</h2>
                        </div>
                    </div>

                    <?php if ($history === []): ?>
                        <p class="muted panel__empty">Completed and cancelled bookings will appear here.</p>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Venue / court</th><th>Date</th><th>Time</th><th>Status</th><th class="align-right">Total</th><th></th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($history as $booking): ?>
                                        <tr>
                                            <td>
                                                <strong><?= e($booking['venue_name']) ?></strong>
                                                <small><?= e($booking['court_name']) ?> · <?= e($booking['venue_city']) ?></small>
                                            </td>
                                            <td><?= e(format_date($booking['booking_date'], 'j M Y')) ?></td>
                                            <td><?= e(format_time($booking['start_time'])) ?> – <?= e(format_time($booking['end_time'])) ?></td>
                                            <td><span class="badge badge--<?= e(status_tone($booking['status'])) ?>"><?= e(status_label($booking['status'])) ?></span></td>
                                            <td class="align-right"><?= e(money($booking['total_amount'])) ?></td>
                                            <td class="align-right"><a class="text-link" href="/bookings/<?= e($booking['reference']) ?>">View</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <aside class="dashboard-aside">
                <div class="panel profile-card">
                    <span class="avatar avatar--xl"><?= e(initials($user)) ?></span>
                    <h3><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h3>
                    <span class="badge badge--lime"><?= e(role_label($user['role'])) ?></span>
                    <div class="profile-card__rows">
                        <div><span>Email</span><strong><?= e($user['email']) ?></strong></div>
                        <div><span>Phone</span><strong><?= e($user['phone'] ?: 'Not added') ?></strong></div>
                        <div><span>Member since</span><strong><?= e(format_date($user['created_at'], 'M Y')) ?></strong></div>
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
