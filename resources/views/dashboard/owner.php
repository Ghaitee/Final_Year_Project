<?php
/** @var array $stats */
/** @var array $venues */
/** @var array $bookings */
/** @var float $commissionRate */
$user = \App\Core\Auth::user();
$upcomingBookings = array_values(array_filter(
    $bookings,
    static fn (array $booking): bool => in_array($booking['status'], ['pending', 'confirmed'], true)
        && strtotime($booking['booking_date'] . ' ' . $booking['end_time']) >= time()
));
$pendingVenues = count(array_filter($venues, static fn (array $venue): bool => $venue['approval_status'] === 'pending'));
?>
<section class="dashboard-head dashboard-head--owner">
    <div class="shell dashboard-head__inner">
        <div>
            <span class="eyebrow eyebrow--lime"><span class="eyebrow__dot"></span> Owner studio</span>
            <h1>Run the venue.<br>We'll handle the bookings.</h1>
            <p>Manage courts and prices, watch upcoming games and track exactly what lands in your account.</p>
        </div>
        <div class="dashboard-head__actions">
            <a class="btn btn--ghost btn--light" href="#my-venues">My venues</a>
            <a class="btn btn--lime" href="#add-venue">Add a venue <span>+</span></a>
        </div>
    </div>
</section>

<section class="section section--dashboard">
    <div class="shell">
        <div class="stat-grid">
            <div class="stat-card stat-card--accent">
                <span class="stat-card__icon">₨</span>
                <div><small>Net earnings</small><strong><?= e(money($stats['net_earnings'])) ?></strong><span>after commission</span></div>
            </div>
            <div class="stat-card">
                <span class="stat-card__icon">↗</span>
                <div><small>Gross booking value</small><strong><?= e(money($stats['gross_value'])) ?></strong><span>confirmed + completed</span></div>
            </div>
            <div class="stat-card">
                <span class="stat-card__icon">%</span>
                <div><small>Commission paid</small><strong><?= e(money($stats['commission_earned'])) ?></strong><span><?= e(number_format($commissionRate, 2)) ?>% platform default</span></div>
            </div>
            <div class="stat-card">
                <span class="stat-card__icon">◷</span>
                <div><small>Upcoming bookings</small><strong><?= (int) $stats['upcoming_bookings'] ?></strong><span><?= (int) $stats['pending_bookings'] ?> awaiting payment</span></div>
            </div>
        </div>

        <?php if ($pendingVenues > 0): ?>
            <div class="notice-banner">
                <span class="notice-banner__icon">◷</span>
                <div><strong><?= $pendingVenues ?> venue<?= $pendingVenues > 1 ? 's' : '' ?> awaiting approval</strong><p>A platform admin must approve a new venue before it becomes publicly bookable. You can still add courts and prices now.</p></div>
            </div>
        <?php endif; ?>

        <div class="dashboard-grid dashboard-grid--owner">
            <div class="dashboard-main">
                <div class="panel" id="my-venues">
                    <div class="panel__head">
                        <div>
                            <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Your portfolio</span>
                            <h2>My venues</h2>
                        </div>
                        <span class="badge badge--neutral"><?= count($venues) ?> <?= count($venues) === 1 ? 'venue' : 'venues' ?></span>
                    </div>

                    <?php if ($venues === []): ?>
                        <div class="empty-state empty-state--compact">
                            <span class="empty-state__icon">⌂</span>
                            <h3>No venues yet</h3>
                            <p>Add your first venue below. It will be reviewed by the platform admin before going live.</p>
                            <a class="btn btn--primary" href="#add-venue">Add a venue</a>
                        </div>
                    <?php endif; ?>

                    <div class="owner-venue-list">
                        <?php foreach ($venues as $venue): ?>
                            <article class="owner-venue">
                                <div class="owner-venue__head">
                                    <img src="<?= e($venue['cover_image_url'] ?? '/assets/img/venue-1.jpg') ?>" alt="<?= e($venue['name']) ?>">
                                    <div class="owner-venue__identity">
                                        <div class="owner-venue__title">
                                            <h3><?= e($venue['name']) ?></h3>
                                            <span class="badge badge--<?= e(status_tone($venue['approval_status'])) ?>"><?= e(status_label($venue['approval_status'])) ?></span>
                                        </div>
                                        <p><?= e($venue['address']) ?>, <?= e($venue['city']) ?></p>
                                        <div class="owner-venue__meta">
                                            <span><?= count($venue['courts']) ?> courts</span>
                                            <span><?= $venue['min_price'] !== null ? 'From ' . e(money($venue['min_price'])) . '/hr' : 'No pricing yet' ?></span>
                                            <?php if ($venue['approval_status'] === 'approved'): ?>
                                                <a href="/venues/<?= e($venue['slug']) ?>" target="_blank" rel="noopener">View public page ↗</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="owner-venue__courts">
                                    <?php if ($venue['courts'] === []): ?>
                                        <p class="muted">No courts yet. Add one below to start taking bookings.</p>
                                    <?php else: ?>
                                        <?php foreach ($venue['courts'] as $court): ?>
                                            <div class="owner-court">
                                                <div class="owner-court__main">
                                                    <span class="court-row__icon"><?= $court['court_type'] === 'indoor' ? '▦' : '◍' ?></span>
                                                    <div>
                                                        <strong><?= e($court['name']) ?></strong>
                                                        <small><?= e(ucfirst($court['court_type'])) ?> · <?= e(status_label($court['status'])) ?> · <?= count($court['pricing_rules']) ?> price bands</small>
                                                    </div>
                                                    <span class="badge badge--<?= e(status_tone($court['status'])) ?>"><?= e(status_label($court['status'])) ?></span>
                                                </div>
                                                <details class="court-drawer">
                                                    <summary>Pricing &amp; court settings</summary>
                                                    <div class="court-drawer__body">
                                                        <div class="mini-price-list">
                                                            <?php if ($court['pricing_rules'] === []): ?>
                                                                <p class="muted">No price bands yet. Add one so this court can be booked.</p>
                                                            <?php else: ?>
                                                                <?php foreach ($court['pricing_rules'] as $rule): ?>
                                                                    <div><span><?= e($rule['name']) ?> · <?= e(format_time($rule['start_time'])) ?> – <?= e(format_time($rule['end_time'])) ?></span><strong><?= e(money($rule['hourly_rate'])) ?>/hr</strong></div>
                                                                <?php endforeach; ?>
                                                            <?php endif; ?>
                                                        </div>
                                                        <form class="inline-form" data-api="/api/owner/courts/<?= (int) $court['id'] ?>/pricing" data-reload="1">
                                                            <div class="inline-form__title">Add a price band</div>
                                                            <div class="inline-form__grid">
                                                                <label class="form-field form-field--sm"><span>Name</span><input type="text" name="name" value="Standard" maxlength="80"></label>
                                                                <label class="form-field form-field--sm"><span>Start</span><input type="time" name="start_time" value="17:00" required></label>
                                                                <label class="form-field form-field--sm"><span>End</span><input type="time" name="end_time" value="23:00" required></label>
                                                                <label class="form-field form-field--sm"><span>Rate / hour</span><input type="number" name="hourly_rate" value="1500" min="0" step="50" required></label>
                                                            </div>
                                                            <div class="inline-form__actions">
                                                                <button class="btn btn--dark btn--sm" type="submit">Add price</button>
                                                                <span class="form-hint">Bookings are charged in 30-minute blocks.</span>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </details>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>

                                <details class="add-court">
                                    <summary>+ Add a court to <?= e($venue['name']) ?></summary>
                                    <form class="inline-form" data-api="/api/owner/venues/<?= (int) $venue['id'] ?>/courts" data-reload="1">
                                        <div class="inline-form__grid inline-form__grid--three">
                                            <label class="form-field form-field--sm"><span>Court name</span><input type="text" name="name" placeholder="Court C" required></label>
                                            <label class="form-field form-field--sm"><span>Type</span>
                                                <select name="court_type"><option value="indoor">Indoor</option><option value="outdoor">Outdoor</option></select>
                                            </label>
                                            <label class="form-field form-field--sm"><span>Status</span>
                                                <select name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                                            </label>
                                        </div>
                                        <button class="btn btn--dark btn--sm" type="submit">Add court</button>
                                    </form>
                                </details>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>

                <details class="panel drawer" id="add-venue">
                    <summary class="drawer__summary">
                        <span><strong>Add a new venue</strong><small>Submit a venue for admin approval</small></span>
                        <span class="drawer__plus">+</span>
                    </summary>
                    <form class="stack-form" data-api="/api/owner/venues" data-reload="1">
                        <div class="form-row">
                            <label class="form-field"><span>Venue name</span><input type="text" name="name" placeholder="e.g. Riverside Futsal Arena" required></label>
                            <label class="form-field"><span>City</span><input type="text" name="city" placeholder="Kathmandu" required></label>
                        </div>
                        <label class="form-field"><span>Street address</span><input type="text" name="address" placeholder="Area, street, landmark" required></label>
                        <div class="form-row">
                            <label class="form-field"><span>Phone</span><input type="tel" name="phone" placeholder="98XXXXXXXX"></label>
                            <label class="form-field"><span>Email</span><input type="email" name="email" placeholder="venue@example.com"></label>
                        </div>
                        <label class="form-field"><span>Description</span><textarea name="description" rows="4" placeholder="Facilities, surface, parking, changing rooms…"></textarea></label>
                        <div class="inline-form__actions">
                            <button class="btn btn--primary" type="submit">Submit venue for approval</button>
                            <span class="form-hint">You can add courts and pricing after submitting.</span>
                        </div>
                    </form>
                </details>

                <div class="panel">
                    <div class="panel__head">
                        <div>
                            <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Operations</span>
                            <h2>Recent bookings</h2>
                        </div>
                        <span class="badge badge--neutral"><?= count($bookings) ?> loaded</span>
                    </div>

                    <?php if ($bookings === []): ?>
                        <p class="muted panel__empty">Bookings for your venues will appear here.</p>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead><tr><th>Customer</th><th>Venue / court</th><th>Slot</th><th>Status</th><th class="align-right">Gross</th><th class="align-right">Net</th><th></th></tr></thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                        <tr>
                                            <td><strong><?= e($booking['customer_name']) ?></strong><small><?= e($booking['customer_email']) ?></small></td>
                                            <td><strong><?= e($booking['venue_name']) ?></strong><small><?= e($booking['court_name']) ?></small></td>
                                            <td><?= e(format_date($booking['booking_date'], 'j M')) ?><small><?= e(format_time($booking['start_time'])) ?> – <?= e(format_time($booking['end_time'])) ?></small></td>
                                            <td><span class="badge badge--<?= e(status_tone($booking['status'])) ?>"><?= e(status_label($booking['status'])) ?></span></td>
                                            <td class="align-right"><?= e(money($booking['total_amount'])) ?></td>
                                            <td class="align-right"><?= $booking['commission_status'] === 'earned' ? e(money($booking['venue_net_amount'])) : '<span class="muted">—</span>' ?></td>
                                            <td class="align-right">
                                                <?php if ($booking['status'] === 'confirmed'): ?>
                                                    <button class="btn btn--ghost btn--xs" type="button" data-owner-booking-status="<?= (int) $booking['id'] ?>" data-status="completed">Mark completed</button>
                                                <?php endif; ?>
                                                <?php if (in_array($booking['status'], ['pending', 'confirmed'], true)): ?>
                                                    <button class="btn btn--danger-ghost btn--xs" type="button" data-owner-booking-status="<?= (int) $booking['id'] ?>" data-status="cancelled">Cancel</button>
                                                <?php endif; ?>
                                            </td>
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
                    <span class="badge badge--lime">Venue owner</span>
                    <div class="profile-card__rows">
                        <div><span>Email</span><strong><?= e($user['email']) ?></strong></div>
                        <div><span>Phone</span><strong><?= e($user['phone'] ?: 'Not added') ?></strong></div>
                        <div><span>Listing status</span><strong><?= $pendingVenues > 0 ? 'Awaiting review' : 'Active' ?></strong></div>
                    </div>
                </div>

                <div class="panel commission-panel">
                    <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Money, explained</span>
                    <h3>How commission works</h3>
                    <p>The platform default is <strong><?= e(number_format($commissionRate, 2)) ?>%</strong>. A venue-specific rate can override it. The rate is locked into each booking at payment time.</p>
                    <div class="commission-example">
                        <div><span>Booking total</span><strong>Rs 2,000</strong></div>
                        <div><span>Commission</span><strong class="negative">− Rs <?= e(number_format(2000 * $commissionRate / 100, 2)) ?></strong></div>
                        <div class="is-total"><span>Your net</span><strong>Rs <?= e(number_format(2000 - (2000 * $commissionRate / 100), 2)) ?></strong></div>
                    </div>
                </div>

                <div class="panel quick-panel">
                    <h3>Good to know</h3>
                    <a href="/venues"><span>◎</span><div><strong>Public venue page</strong><small>What players see</small></div><i>→</i></a>
                    <a href="#my-venues"><span>◫</span><div><strong>Court pricing</strong><small>Add 30-minute price bands</small></div><i>→</i></a>
                    <a href="mailto:support@futsalhub.test"><span>i</span><div><strong>Owner support</strong><small>Commission or payouts</small></div><i>→</i></a>
                </div>
            </aside>
        </div>
    </div>
</section>
