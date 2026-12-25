<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class OwnerDashboardApiTest extends TestCase
{
    public function test_guest_cannot_access_owner_api(): void
    {
        $this->getJson('/api/owner/dashboard')
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->getJson('/api/owner/bookings')
            ->assertUnauthorized();
    }

    public function test_customer_role_is_forbidden_from_owner_api(): void
    {
        $token = $this->apiLogin('customer@maidaan.test');

        $this->withToken($token)->getJson('/api/owner/dashboard')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->withToken($token)->getJson('/api/owner/bookings')
            ->assertForbidden();

        $this->withToken($token)->postJson('/api/owner/venues', [
            'name' => 'Not Allowed FC',
            'address' => 'Somewhere',
            'city' => 'Kathmandu',
        ])->assertForbidden();
    }

    public function test_owner_dashboard_returns_only_their_venues_bookings_and_stats(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $response = $this->withToken($token)->getJson('/api/owner/dashboard')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonPath('data.stats.total_bookings', 4)
            ->assertJsonPath('data.stats.upcoming_bookings', 2)
            ->assertJsonPath('data.stats.pending_bookings', 1)
            ->assertJsonPath('data.stats.completed_bookings', 0)
            ->assertJsonPath('data.stats.gross_value', 4800)
            ->assertJsonPath('data.stats.commission_earned', 540)
            ->assertJsonPath('data.stats.net_earnings', 4260);

        $venues = $response->json('data.venues');
        $bookings = $response->json('data.recent_bookings');

        $this->assertCount(3, $venues);
        $this->assertSame([1, 2, 4], array_column($venues, 'id'));
        $this->assertSame([2], array_values(array_unique(array_column($venues, 'owner_id'))));

        $this->assertCount(4, $bookings);
        $this->assertEqualsCanonicalizing([1, 2, 3, 5], array_column($bookings, 'id'));
        $this->assertNotContains(4, array_column($bookings, 'id'));

        $bookingOne = collect($bookings)->firstWhere('id', 1);
        $this->assertSame('FB-DEMO-0001', $bookingOne['reference']);
        $this->assertEquals(180.0, $bookingOne['commission_amount']);
        $this->assertSame('earned', $bookingOne['commission_status']);
    }

    public function test_owner_dashboard_is_scoped_to_each_owner(): void
    {
        $token = $this->apiLogin('owner2@maidaan.test');

        $response = $this->withToken($token)->getJson('/api/owner/dashboard')->assertOk();

        $response->assertJsonPath('data.stats.total_bookings', 1)
            ->assertJsonPath('data.stats.upcoming_bookings', 0)
            ->assertJsonPath('data.stats.pending_bookings', 0)
            ->assertJsonPath('data.stats.completed_bookings', 1)
            ->assertJsonPath('data.stats.gross_value', 1400)
            ->assertJsonPath('data.stats.commission_earned', 140)
            ->assertJsonPath('data.stats.net_earnings', 1260);

        $this->assertSame([3], array_column($response->json('data.venues'), 'id'));
        $this->assertSame(['FB-DEMO-0004'], array_column($response->json('data.recent_bookings'), 'reference'));
    }

    public function test_owner_bookings_can_be_filtered_by_status(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $all = $this->withToken($token)->getJson('/api/owner/bookings')->assertOk();
        $all->assertJsonPath('data.count', 4);

        $pending = $this->withToken($token)->getJson('/api/owner/bookings?status=pending')->assertOk();
        $pending->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.bookings.0.reference', 'FB-DEMO-0003');

        $confirmed = $this->withToken($token)->getJson('/api/owner/bookings?status=confirmed')->assertOk();
        $confirmed->assertJsonPath('data.count', 2);
        $this->assertEqualsCanonicalizing(
            ['FB-DEMO-0001', 'FB-DEMO-0002'],
            array_column($confirmed->json('data.bookings'), 'reference')
        );

        $cancelled = $this->withToken($token)->getJson('/api/owner/bookings?status=cancelled')->assertOk();
        $cancelled->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.bookings.0.reference', 'FB-DEMO-0005');

        $completed = $this->withToken($token)->getJson('/api/owner/bookings?status=completed')->assertOk();
        $completed->assertJsonPath('data.count', 0)
            ->assertJsonPath('data.bookings', []);

        $expired = $this->withToken($token)->getJson('/api/owner/bookings?status=expired')->assertOk();
        $expired->assertJsonPath('data.count', 0);

        $ownerTwoToken = $this->apiLogin('owner2@maidaan.test');
        $other = $this->withToken($ownerTwoToken)->getJson('/api/owner/bookings?status=completed')->assertOk();
        $other->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.bookings.0.reference', 'FB-DEMO-0004');
    }

    public function test_owner_bookings_rejects_unknown_status_filter(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $this->withToken($token)->getJson('/api/owner/bookings?status=refunded')
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'Choose a valid booking status.')
            ->assertJsonStructure(['error' => ['details' => ['status']]]);
    }
}
