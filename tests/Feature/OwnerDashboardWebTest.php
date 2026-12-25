<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Repositories\VenueRepository;
use Tests\TestCase;

final class OwnerDashboardWebTest extends TestCase
{
    public function test_owner_dashboard_renders_stats_commission_hints_and_booking_links(): void
    {
        $response = $this->actingAs($this->owner())->get('/owner/dashboard');

        $response->assertOk()
            ->assertViewIs('dashboard.owner')
            ->assertViewHas('statusFilter', '')
            ->assertViewHas('statuses', ['pending', 'confirmed', 'completed', 'cancelled', 'expired'])
            ->assertViewHas('bookings', static fn (array $bookings): bool => count($bookings) === 4)
            ->assertViewHas('venues', static fn (array $venues): bool => count($venues) === 3);

        $response->assertSee('Run the venue.')
            ->assertSee('Goalpoint Futsal Arena')
            ->assertSee("Striker's Dome")
            ->assertSee('Bhaktapur Khel Maidan')
            ->assertSee('Rs 4,260')
            ->assertSee('Rs 4,800')
            ->assertSee('Rs 540')
            ->assertSee('Commission 10.00% (platform default)')
            ->assertSee('Commission 12.00% (venue override)')
            ->assertSee('href="/bookings/FB-DEMO-0001"', false)
            ->assertSee('href="/bookings/FB-DEMO-0002"', false)
            ->assertSee('href="/bookings/FB-DEMO-0003"', false)
            ->assertSee('href="/bookings/FB-DEMO-0005"', false)
            ->assertSee('href="/owner/dashboard?status=pending#bookings"', false)
            ->assertSee('href="/owner/dashboard?status=confirmed#bookings"', false)
            ->assertSee('href="/owner/dashboard?status=completed#bookings"', false)
            ->assertSee('href="/owner/dashboard?status=cancelled#bookings"', false)
            ->assertSee('href="/owner/dashboard?status=expired#bookings"', false)
            ->assertSee('data-owner-booking-status="3"', false)
            ->assertSee('data-status="completed"', false);

        // Only the confirmed booking gets the "Mark completed" action.
        $this->assertSame(2, substr_count((string) $response->getContent(), 'data-status="completed"'));
    }

    public function test_owner_dashboard_filters_bookings_by_status_query(): void
    {
        $response = $this->actingAs($this->owner())->get('/owner/dashboard?status=pending');

        $response->assertOk()
            ->assertViewHas('statusFilter', 'pending')
            ->assertViewHas('bookings', static fn (array $bookings): bool => count($bookings) === 1
                && $bookings[0]['reference'] === 'FB-DEMO-0003');

        $response->assertSee('FB-DEMO-0003')
            ->assertDontSee('FB-DEMO-0001')
            ->assertDontSee('FB-DEMO-0002')
            ->assertDontSee('FB-DEMO-0005')
            ->assertSee('1 pending booking')
            ->assertSee('class="owner-filter is-active" href="/owner/dashboard?status=pending#bookings"', false);
    }

    public function test_owner_dashboard_empty_filter_state_and_invalid_status_fallback(): void
    {
        $owner = $this->owner();

        $empty = $this->actingAs($owner)->get('/owner/dashboard?status=completed');
        $empty->assertOk()
            ->assertViewHas('statusFilter', 'completed')
            ->assertViewHas('bookings', [])
            ->assertSee('No completed bookings found.')
            ->assertSee('Show all bookings')
            ->assertDontSee('data-owner-booking-status=', false);

        $fallback = $this->actingAs($owner)->get('/owner/dashboard?status=refunded');
        $fallback->assertOk()
            ->assertViewHas('statusFilter', '')
            ->assertViewHas('bookings', static fn (array $bookings): bool => count($bookings) === 4);

        $this->assertStringNotContainsString('refunded', strtolower((string) $fallback->getContent()));
    }

    public function test_owner_dashboard_shows_rejected_venue_notice_with_reason_fallback(): void
    {
        VenueRepository::setApproval(4, 'rejected', 'Missing safety certificate');
        $owner = $this->owner();

        $this->actingAs($owner)->get('/owner/dashboard')
            ->assertOk()
            ->assertSee('Venue application rejected')
            ->assertSee('Missing safety certificate')
            ->assertSee('venue-rejection', false)
            ->assertSee('Rejected');

        VenueRepository::setApproval(4, 'rejected', null);

        $this->actingAs($owner)->get('/owner/dashboard')
            ->assertOk()
            ->assertSee('Venue application rejected')
            ->assertSee('The platform admin did not provide a reason.');
    }

    public function test_owner_dashboard_requires_login_and_owner_role(): void
    {
        $this->get('/owner/dashboard')
            ->assertRedirect('/login?next=%2Fowner%2Fdashboard');

        $customer = User::query()->findOrFail(4);
        $this->actingAs($customer)->get('/owner/dashboard')->assertForbidden();

        $admin = User::query()->findOrFail(1);
        $this->actingAs($admin)->get('/owner/dashboard')->assertForbidden();
    }

    public function test_booking_detail_shows_commission_to_owning_owner_only(): void
    {
        $owner = $this->owner();

        $ownerView = $this->actingAs($owner)->get('/bookings/FB-DEMO-0001');
        $ownerView->assertOk()
            ->assertViewIs('bookings.show')
            ->assertViewHas('canSeeCommission', true)
            ->assertSee('FB-DEMO-0001')
            ->assertSee('Commission (10.00%)')
            ->assertSee('Rs 180')
            ->assertSee('Venue net')
            ->assertSee('Rs 1,620');

        // The owner cannot open a booking belonging to another owner's venue.
        $this->actingAs($owner)->get('/bookings/FB-DEMO-0004')->assertForbidden();

        // The customer who made the booking sees it, but without commission economics.
        $customer = User::query()->findOrFail(4);
        $customerView = $this->actingAs($customer)->get('/bookings/FB-DEMO-0001');
        $customerView->assertOk()
            ->assertViewHas('canSeeCommission', false)
            ->assertSee('FB-DEMO-0001')
            ->assertDontSee('Commission (10.00%)')
            ->assertDontSee('Venue net')
            ->assertDontSee('Rs 1,620');

        // Guests are redirected to login, and unknown references return 404.
        auth()->logout();
        $this->get('/bookings/FB-DEMO-0001')
            ->assertRedirect('/login?next=%2Fbookings%2FFB-DEMO-0001');

        $this->actingAs($owner)->get('/bookings/FB-UNKNOWN-9999')->assertNotFound();
    }
}
