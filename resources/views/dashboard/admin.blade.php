@extends('layouts.app')

@section('content')
    <section class="dashboard-head dashboard-head--admin">
        <div class="shell dashboard-head__inner">
            <div>
                <span class="eyebrow eyebrow--lime"><span class="eyebrow__dot"></span> Platform control</span>
                <h1>Admin command centre.</h1>
                <p>Review venue applications, manage accounts and watch the platform's booking and commission health.</p>
            </div>
            <div class="dashboard-head__actions">
                <a class="btn btn--ghost btn--light" href="#approvals">Approvals {{ $venueStats['pending'] > 0 ? '(' . (int) $venueStats['pending'] . ')' : '' }}</a>
                <a class="btn btn--lime" href="#users">Manage users</a>
            </div>
        </div>
    </section>

    <section class="section section--dashboard">
        <div class="shell">
            <div class="stat-grid">
                <div class="stat-card stat-card--accent">
                    <span class="stat-card__icon">₨</span>
                    <div><small>Commission earned</small><strong>{{ money($stats['commission_earned']) }}</strong><span>{{ money($stats['commission_this_month']) }} this month</span></div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon">↗</span>
                    <div><small>Gross booking value</small><strong>{{ money($stats['gross_value']) }}</strong><span>confirmed + completed</span></div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon">◷</span>
                    <div><small>Total bookings</small><strong>{{ (int) $stats['total_bookings'] }}</strong><span>{{ (int) $stats['confirmed_bookings'] }} confirmed</span></div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon">⌂</span>
                    <div><small>Venues</small><strong>{{ (int) $venueStats['approved'] }}</strong><span>{{ (int) $venueStats['pending'] }} awaiting approval</span></div>
                </div>
            </div>

            <div class="dashboard-grid">
                <div class="dashboard-main">
                    <div class="panel" id="approvals">
                        <div class="panel__head">
                            <div>
                                <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Needs a decision</span>
                                <h2>Venue applications</h2>
                            </div>
                            <span class="badge badge--{{ $pendingVenues === [] ? 'good' : 'warn' }}">{{ count($pendingVenues) }} pending</span>
                        </div>

                        @if ($pendingVenues === [])
                            <div class="empty-state empty-state--compact">
                                <span class="empty-state__icon">✓</span>
                                <h3>All caught up</h3>
                                <p>No venue applications are waiting for review.</p>
                            </div>
                        @else
                            <div class="approval-list">
                                @foreach ($pendingVenues as $venue)
                                    <article class="approval-card">
                                        <img src="{{ $venue['cover_image_url'] ?? '/assets/img/venue-1.jpg' }}" alt="{{ $venue['name'] }}">
                                        <div class="approval-card__body">
                                            <div class="approval-card__title">
                                                <h3>{{ $venue['name'] }}</h3>
                                                <span class="badge badge--warn">Pending</span>
                                            </div>
                                            <p>{{ $venue['address'] }}, {{ $venue['city'] }}</p>
                                            <p class="muted">Owner: {{ $venue['owner_name'] }} · {{ $venue['owner_email'] }} · {{ $venue['owner_phone'] ?: 'no phone' }}</p>
                                            <p class="approval-card__desc">{{ $venue['description'] ?: 'No description provided.' }}</p>
                                            <div class="approval-actions">
                                                <input class="form-field form-field--sm" type="text" placeholder="Reason if rejecting" data-rejection-reason>
                                                <button class="btn btn--dark btn--sm" type="button" data-admin-approval="{{ (int) $venue['id'] }}" data-status="approved">Approve venue</button>
                                                <button class="btn btn--danger-ghost btn--sm" type="button" data-admin-approval="{{ (int) $venue['id'] }}" data-status="rejected">Reject</button>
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
                                <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Platform health</span>
                                <h2>Venue performance</h2>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead><tr><th>Venue</th><th>Status</th><th class="align-right">Bookings</th><th class="align-right">Gross</th><th class="align-right">Commission</th><th class="align-right">Rate</th></tr></thead>
                                <tbody>
                                    @foreach ($venuePerformance as $venue)
                                        <tr>
                                            <td><strong>{{ $venue['name'] }}</strong><small>{{ $venue['city'] }}</small></td>
                                            <td><span class="badge badge--{{ status_tone($venue['approval_status']) }}">{{ status_label($venue['approval_status']) }}</span></td>
                                            <td class="align-right">{{ (int) $venue['booking_count'] }}</td>
                                            <td class="align-right">{{ money($venue['gross_value']) }}</td>
                                            <td class="align-right">{{ money($venue['commission']) }}</td>
                                            <td class="align-right">
                                                <form class="table-inline-form" data-api="/api/admin/venues/{{ (int) $venue['id'] }}/commission" data-method="PUT" data-reload="1"
                                                      title="Leave blank to use the platform default of {{ number_format($commissionRate, 2) }}%">
                                                    <input type="number" name="commission_rate" value="{{ $venue['commission_rate'] !== null ? number_format((float) $venue['commission_rate'], 2, '.', '') : '' }}" placeholder="{{ number_format($commissionRate, 2, '.', '') }}" min="0" max="50" step="0.25" aria-label="Commission rate for {{ $venue['name'] }}">
                                                    <button class="btn btn--ghost btn--xs" type="submit">Set</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="form-hint">A blank venue rate uses the platform default ({{ number_format($commissionRate, 2) }}%). Historical bookings keep the rate stored when payment was confirmed.</p>
                    </div>

                    <div class="panel" id="users">
                        <div class="panel__head">
                            <div>
                                <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Accounts</span>
                                <h2>People on the platform</h2>
                            </div>
                            <span class="badge badge--neutral">{{ (int) $userStats['total'] }} users</span>
                        </div>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Joined</th><th class="align-right">Action</th></tr></thead>
                                <tbody>
                                    @foreach ($users as $account)
                                        <tr>
                                            <td><strong>{{ $account['first_name'] . ' ' . $account['last_name'] }}</strong><small>{{ $account['email'] }}</small></td>
                                            <td><span class="badge badge--neutral">{{ role_label($account['role']) }}</span></td>
                                            <td><span class="badge badge--{{ status_tone($account['status']) }}">{{ status_label($account['status']) }}</span></td>
                                            <td>{{ format_date($account['created_at'], 'j M Y') }}</td>
                                            <td class="align-right">
                                                @if ((int) $account['id'] !== (int) $user['id'] && $account['role'] !== 'admin')
                                                    <button class="btn btn--ghost btn--xs" type="button"
                                                            data-admin-user-status="{{ (int) $account['id'] }}"
                                                            data-status="{{ $account['status'] === 'suspended' ? 'active' : 'suspended' }}">
                                                        {{ $account['status'] === 'suspended' ? 'Reactivate' : 'Suspend' }}
                                                    </button>
                                                @else
                                                    <span class="muted">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <aside class="dashboard-aside">
                    <div class="panel commission-config">
                        <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Platform settings</span>
                        <h3>Commission rate</h3>
                        <p>This default applies to venues without a custom rate. Changing it never rewrites historical bookings.</p>
                        <form data-api="/api/admin/settings/commission" data-method="PUT" data-reload="1">
                            <label class="form-field">
                                <span>Default commission (%)</span>
                                <div class="input-suffix">
                                    <input type="number" name="commission_rate" value="{{ number_format($commissionRate, 2, '.', '') }}" min="0" max="50" step="0.25" required>
                                    <span>%</span>
                                </div>
                            </label>
                            <button class="btn btn--primary btn--block" type="submit">Update rate</button>
                        </form>
                        <div class="commission-config__split">
                            <div><span>Platform revenue</span><strong>{{ money($stats['commission_earned']) }}</strong></div>
                            <div><span>Venue net paid</span><strong>{{ money($stats['venue_net']) }}</strong></div>
                        </div>
                    </div>

                    <div class="panel">
                        <h3>User mix</h3>
                        <div class="user-mix">
                            <div><span>Players</span><strong>{{ (int) $userStats['customers'] }}</strong></div>
                            <div><span>Venue owners</span><strong>{{ (int) $userStats['owners'] }}</strong></div>
                            <div><span>Admins</span><strong>{{ (int) $userStats['admins'] }}</strong></div>
                            <div><span>Suspended</span><strong>{{ (int) $userStats['suspended'] }}</strong></div>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="panel__head panel__head--tight">
                            <h3>Latest bookings</h3>
                            <span class="badge badge--neutral">{{ count($recentBookings) }}</span>
                        </div>
                        <div class="mini-booking-list">
                            @foreach ($recentBookings as $booking)
                                <a href="/bookings/{{ $booking['reference'] }}">
                                    <div>
                                        <strong>{{ $booking['venue_name'] }}</strong>
                                        <small>{{ $booking['customer_name'] }} · {{ format_date($booking['booking_date'], 'j M') }} · {{ format_time($booking['start_time']) }}</small>
                                    </div>
                                    <span class="badge badge--{{ status_tone($booking['status']) }}">{{ status_label($booking['status']) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
