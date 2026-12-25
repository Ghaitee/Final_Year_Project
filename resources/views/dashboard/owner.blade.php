@extends('layouts.app')

@section('content')
    @php
        $upcomingBookings = array_values(array_filter(
            $bookings,
            static fn (array $booking): bool => in_array($booking['status'], ['pending', 'confirmed'], true)
                && strtotime($booking['booking_date'] . ' ' . $booking['end_time']) >= time()
        ));
        $pendingVenues = count(array_filter($venues, static fn (array $venue): bool => $venue['approval_status'] === 'pending'));
    @endphp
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
                    <div><small>Net earnings</small><strong>{{ money($stats['net_earnings']) }}</strong><span>after commission</span></div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon">↗</span>
                    <div><small>Gross booking value</small><strong>{{ money($stats['gross_value']) }}</strong><span>confirmed + completed</span></div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon">%</span>
                    <div><small>Commission paid</small><strong>{{ money($stats['commission_earned']) }}</strong><span>{{ number_format($commissionRate, 2) }}% platform default</span></div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon">◷</span>
                    <div><small>Upcoming bookings</small><strong>{{ (int) $stats['upcoming_bookings'] }}</strong><span>{{ (int) $stats['pending_bookings'] }} awaiting payment</span></div>
                </div>
            </div>

            @if ($pendingVenues > 0)
                <div class="notice-banner">
                    <span class="notice-banner__icon">◷</span>
                    <div><strong>{{ $pendingVenues }} venue{{ $pendingVenues > 1 ? 's' : '' }} awaiting approval</strong><p>A platform admin must approve a new venue before it becomes publicly bookable. You can still add courts and prices now.</p></div>
                </div>
            @endif

            <div class="dashboard-grid dashboard-grid--owner">
                <div class="dashboard-main">
                    <div class="panel" id="my-venues">
                        <div class="panel__head">
                            <div>
                                <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Your portfolio</span>
                                <h2>My venues</h2>
                            </div>
                            <span class="badge badge--neutral">{{ count($venues) }} {{ count($venues) === 1 ? 'venue' : 'venues' }}</span>
                        </div>

                        @if ($venues === [])
                            <div class="empty-state empty-state--compact">
                                <span class="empty-state__icon">⌂</span>
                                <h3>No venues yet</h3>
                                <p>Add your first venue below. It will be reviewed by the platform admin before going live.</p>
                                <a class="btn btn--primary" href="#add-venue">Add a venue</a>
                            </div>
                        @endif

                        <div class="owner-venue-list">
                            @foreach ($venues as $venue)
                                <article class="owner-venue">
                                    <div class="owner-venue__head">
                                        <img src="{{ $venue['cover_image_url'] ?? '/assets/img/venue-1.jpg' }}" alt="{{ $venue['name'] }}">
                                        <div class="owner-venue__identity">
                                            <div class="owner-venue__title">
                                                <h3>{{ $venue['name'] }}</h3>
                                                <span class="badge badge--{{ status_tone($venue['approval_status']) }}">{{ status_label($venue['approval_status']) }}</span>
                                            </div>
                                            <p>{{ $venue['address'] }}, {{ $venue['city'] }}</p>
                                            <div class="owner-venue__meta">
                                                <span>{{ count($venue['courts']) }} courts</span>
                                                <span>{{ $venue['min_price'] !== null ? 'From ' . money($venue['min_price']) . '/hr' : 'No pricing yet' }}</span>
                                                <span class="owner-venue__commission">{{ $venue['commission_rate'] !== null ? 'Commission ' . number_format((float) $venue['commission_rate'], 2) . '% (venue override)' : 'Commission ' . number_format((float) $commissionRate, 2) . '% (platform default)' }}</span>
                                                @if ($venue['approval_status'] === 'approved')
                                                    <a href="/venues/{{ $venue['slug'] }}" target="_blank" rel="noopener">View public page ↗</a>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    @if ($venue['approval_status'] === 'rejected')
                                        <div class="venue-rejection" role="status">
                                            <strong>Venue application rejected</strong>
                                            <p>{{ $venue['rejection_reason'] ?: 'The platform admin did not provide a reason. Update the venue details or contact owner support.' }}</p>
                                        </div>
                                    @endif

                                    <div class="owner-venue__courts">
                                        @if ($venue['courts'] === [])
                                            <p class="muted">No courts yet. Add one below to start taking bookings.</p>
                                        @else
                                            @foreach ($venue['courts'] as $court)
                                                <div class="owner-court">
                                                    <div class="owner-court__main">
                                                        <span class="court-row__icon">{{ $court['court_type'] === 'indoor' ? '▦' : '◍' }}</span>
                                                        <div>
                                                            <strong>{{ $court['name'] }}</strong>
                                                            <small>{{ ucfirst($court['court_type']) }} · {{ status_label($court['status']) }} · {{ count($court['pricing_rules']) }} price bands</small>
                                                        </div>
                                                        <span class="badge badge--{{ status_tone($court['status']) }}">{{ status_label($court['status']) }}</span>
                                                    </div>
                                                    <details class="court-drawer">
                                                        <summary>Pricing &amp; court settings</summary>
                                                        <div class="court-drawer__body">
                                                            <form class="inline-form" data-api="/api/owner/courts/{{ (int) $court['id'] }}" data-method="PATCH" data-reload="1">
                                                                <div class="inline-form__title">Edit court</div>
                                                                <div class="inline-form__grid inline-form__grid--three">
                                                                    <label class="form-field form-field--sm"><span>Court name</span><input type="text" name="name" value="{{ $court['name'] }}" maxlength="100" required></label>
                                                                    <label class="form-field form-field--sm"><span>Type</span>
                                                                        <select name="court_type">
                                                                            <option value="indoor" {{ $court['court_type'] === 'indoor' ? 'selected' : '' }}>Indoor</option>
                                                                            <option value="outdoor" {{ $court['court_type'] === 'outdoor' ? 'selected' : '' }}>Outdoor</option>
                                                                        </select>
                                                                    </label>
                                                                    <label class="form-field form-field--sm"><span>Status</span>
                                                                        <select name="status">
                                                                            <option value="active" {{ $court['status'] === 'active' ? 'selected' : '' }}>Active</option>
                                                                            <option value="inactive" {{ $court['status'] === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                                        </select>
                                                                    </label>
                                                                </div>
                                                                <button class="btn btn--dark btn--sm" type="submit">Save court</button>
                                                            </form>

                                                            @if ($court['pricing_rules'] === [])
                                                                <p class="muted">No price bands yet. Add one so this court can be booked.</p>
                                                            @else
                                                                @foreach ($court['pricing_rules'] as $rule)
                                                                    <details class="price-row">
                                                                        <summary>
                                                                            <span>{{ $rule['name'] }} · {{ format_time($rule['start_time']) }} – {{ format_time($rule['end_time']) }}</span>
                                                                            <strong>{{ money($rule['hourly_rate']) }}/hr</strong>
                                                                        </summary>
                                                                        <form class="inline-form" data-api="/api/owner/courts/{{ (int) $court['id'] }}/pricing/{{ (int) $rule['id'] }}" data-method="PATCH" data-reload="1">
                                                                            <div class="inline-form__grid">
                                                                                <label class="form-field form-field--sm"><span>Name</span><input type="text" name="name" value="{{ $rule['name'] }}" maxlength="80" required></label>
                                                                                <label class="form-field form-field--sm"><span>Start</span><input type="time" name="start_time" value="{{ substr((string) $rule['start_time'], 0, 5) }}" required></label>
                                                                                <label class="form-field form-field--sm"><span>End</span><input type="time" name="end_time" value="{{ substr((string) $rule['end_time'], 0, 5) }}" required></label>
                                                                                <label class="form-field form-field--sm"><span>Rate / hour</span><input type="number" name="hourly_rate" value="{{ number_format((float) $rule['hourly_rate'], 2, '.', '') }}" min="0" step="50" required></label>
                                                                            </div>
                                                                            <button class="btn btn--dark btn--sm" type="submit">Save price</button>
                                                                        </form>
                                                                    </details>
                                                                @endforeach
                                                            @endif

                                                            <form class="inline-form" data-api="/api/owner/courts/{{ (int) $court['id'] }}/pricing" data-reload="1">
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
                                            @endforeach
                                        @endif
                                    </div>

                                    <details class="add-court">
                                        <summary>✎ Edit venue details</summary>
                                        <form class="inline-form" data-api="/api/owner/venues/{{ (int) $venue['id'] }}" data-method="PATCH" data-reload="1">
                                            <div class="inline-form__grid inline-form__grid--three">
                                                <label class="form-field form-field--sm"><span>Venue name</span><input type="text" name="name" value="{{ $venue['name'] }}" maxlength="160" required></label>
                                                <label class="form-field form-field--sm"><span>City</span><input type="text" name="city" value="{{ $venue['city'] }}" maxlength="80" required></label>
                                                <label class="form-field form-field--sm"><span>Phone</span><input type="tel" name="phone" value="{{ $venue['phone'] }}" maxlength="30"></label>
                                            </div>
                                            <div class="inline-form__grid inline-form__grid--three">
                                                <label class="form-field form-field--sm"><span>Street address</span><input type="text" name="address" value="{{ $venue['address'] }}" maxlength="255" required></label>
                                                <label class="form-field form-field--sm"><span>Email</span><input type="email" name="email" value="{{ $venue['email'] }}" maxlength="190"></label>
                                                <label class="form-field form-field--sm"><span>Cover image URL</span><input type="text" name="cover_image_url" value="{{ $venue['cover_image_url'] }}" maxlength="500" placeholder="/assets/img/venue-1.jpg"></label>
                                            </div>
                                            <label class="form-field form-field--sm"><span>Description</span><textarea name="description" rows="3" maxlength="3000">{{ $venue['description'] }}</textarea></label>
                                            <div class="inline-form__actions">
                                                <button class="btn btn--dark btn--sm" type="submit">Save venue</button>
                                                <span class="form-hint">Changes to the public page appear immediately after saving.</span>
                                            </div>
                                        </form>
                                    </details>

                                    @php
                                        $hoursByDay = [];
                                        foreach ($venue['operating_hours'] as $hourRow) {
                                            $hoursByDay[(int) $hourRow['day_of_week']] = $hourRow;
                                        }
                                    @endphp
                                    <details class="add-court">
                                        <summary>◷ Opening hours</summary>
                                        <form class="inline-form" data-api="/api/owner/venues/{{ (int) $venue['id'] }}/hours" data-method="PUT" data-reload="1">
                                            <div class="hours-grid">
                                                @for ($day = 0; $day < 7; $day++)
                                                    @php $hourRow = $hoursByDay[$day] ?? null; @endphp
                                                    <div class="hours-row">
                                                        <span class="hours-row__day">{{ day_name($day) }}</span>
                                                        <label class="form-field form-field--sm"><span>Opens</span><input type="time" name="hours[{{ $day }}][opens_at]" value="{{ $hourRow ? substr((string) $hourRow['opens_at'], 0, 5) : '06:00' }}" required></label>
                                                        <label class="form-field form-field--sm"><span>Closes</span><input type="time" name="hours[{{ $day }}][closes_at]" value="{{ $hourRow ? substr((string) $hourRow['closes_at'], 0, 5) : '23:00' }}" required></label>
                                                        <label class="form-field form-field--sm"><span>Status</span>
                                                            <select name="hours[{{ $day }}][is_closed]">
                                                                <option value="0" {{ ! $hourRow || ! $hourRow['is_closed'] ? 'selected' : '' }}>Open</option>
                                                                <option value="1" {{ $hourRow && $hourRow['is_closed'] ? 'selected' : '' }}>Closed</option>
                                                            </select>
                                                        </label>
                                                        <input type="hidden" name="hours[{{ $day }}][day_of_week]" value="{{ $day }}">
                                                    </div>
                                                @endfor
                                            </div>
                                            <div class="inline-form__actions">
                                                <button class="btn btn--dark btn--sm" type="submit">Save hours</button>
                                                <span class="form-hint">Availability is generated from these hours for every court at this venue.</span>
                                            </div>
                                        </form>
                                    </details>

                                    <details class="add-court">
                                        <summary>+ Add a court to {{ $venue['name'] }}</summary>
                                        <form class="inline-form" data-api="/api/owner/venues/{{ (int) $venue['id'] }}/courts" data-reload="1">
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
                            @endforeach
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

                    <div class="panel" id="bookings">
                        <div class="panel__head">
                            <div>
                                <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Operations</span>
                                <h2>Recent bookings</h2>
                            </div>
                            <span class="badge badge--neutral">{{ count($bookings) }} {{ $statusFilter !== '' ? strtolower(status_label($statusFilter)) : '' }} {{ count($bookings) === 1 ? 'booking' : 'bookings' }}</span>
                        </div>

                        <div class="owner-filters" aria-label="Filter bookings by status">
                            <a class="owner-filter {{ $statusFilter === '' ? 'is-active' : '' }}" href="/owner/dashboard#bookings">All</a>
                            @foreach ($statuses as $status)
                                <a class="owner-filter {{ $statusFilter === $status ? 'is-active' : '' }}" href="/owner/dashboard?status={{ $status }}#bookings">{{ status_label($status) }}</a>
                            @endforeach
                        </div>

                        @if ($bookings === [])
                            <p class="muted panel__empty">
                                @if ($statusFilter !== '')
                                    No {{ strtolower(status_label($statusFilter)) }} bookings found. <a class="owner-filter__reset" href="/owner/dashboard#bookings">Show all bookings</a>
                                @else
                                    Bookings for your venues will appear here.
                                @endif
                            </p>
                        @else
                            <div class="table-wrap">
                                <table class="data-table">
                                    <thead><tr><th>Customer</th><th>Venue / court</th><th>Slot</th><th>Status</th><th class="align-right">Gross</th><th class="align-right">Net</th><th></th></tr></thead>
                                    <tbody>
                                        @foreach ($bookings as $booking)
                                            <tr>
                                                <td><strong>{{ $booking['customer_name'] }}</strong><small>{{ $booking['customer_email'] }}</small></td>
                                                <td><strong>{{ $booking['venue_name'] }}</strong><small>{{ $booking['court_name'] }}</small></td>
                                                <td>{{ format_date($booking['booking_date'], 'j M') }}<small>{{ format_time($booking['start_time']) }} – {{ format_time($booking['end_time']) }}</small></td>
                                                <td><span class="badge badge--{{ status_tone($booking['status']) }}">{{ status_label($booking['status']) }}</span></td>
                                                <td class="align-right">{{ money($booking['total_amount']) }}</td>
                                                <td class="align-right">{!! $booking['commission_status'] === 'earned' ? money($booking['venue_net_amount']) : '<span class="muted">—</span>' !!}</td>
                                                <td class="align-right">
                                                    <div class="owner-booking-actions">
                                                        <a class="btn btn--ghost btn--xs" href="/bookings/{{ $booking['reference'] }}">View</a>
                                                        @if ($booking['status'] === 'confirmed')
                                                            <button class="btn btn--ghost btn--xs" type="button" data-owner-booking-status="{{ (int) $booking['id'] }}" data-status="completed">Mark completed</button>
                                                        @endif
                                                        @if (in_array($booking['status'], ['pending', 'confirmed'], true))
                                                            <button class="btn btn--danger-ghost btn--xs" type="button" data-owner-booking-status="{{ (int) $booking['id'] }}" data-status="cancelled">Cancel</button>
                                                        @endif
                                                    </div>
                                                </td>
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
                        <span class="badge badge--lime">Venue owner</span>
                        <div class="profile-card__rows">
                            <div><span>Email</span><strong>{{ $user['email'] }}</strong></div>
                            <div><span>Phone</span><strong>{{ $user['phone'] ?: 'Not added' }}</strong></div>
                            <div><span>Listing status</span><strong>{{ $pendingVenues > 0 ? 'Awaiting review' : 'Active' }}</strong></div>
                        </div>
                    </div>

                    <div class="panel commission-panel">
                        <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Money, explained</span>
                        <h3>How commission works</h3>
                        <p>The platform default is <strong>{{ number_format($commissionRate, 2) }}%</strong>. A venue-specific rate can override it. The rate is locked into each booking at payment time.</p>
                        <div class="commission-example">
                            <div><span>Booking total</span><strong>Rs 2,000</strong></div>
                            <div><span>Commission</span><strong class="negative">− Rs {{ number_format(2000 * $commissionRate / 100, 2) }}</strong></div>
                            <div class="is-total"><span>Your net</span><strong>Rs {{ number_format(2000 - (2000 * $commissionRate / 100), 2) }}</strong></div>
                        </div>
                    </div>

                    <div class="panel quick-panel">
                        <h3>Good to know</h3>
                        <a href="/venues"><span>◎</span><div><strong>Public venue page</strong><small>What players see</small></div><i>→</i></a>
                        <a href="#my-venues"><span>◫</span><div><strong>Court pricing</strong><small>Add 30-minute price bands</small></div><i>→</i></a>
                        <a href="mailto:support@maidaan.test"><span>i</span><div><strong>Owner support</strong><small>Commission or payouts</small></div><i>→</i></a>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
