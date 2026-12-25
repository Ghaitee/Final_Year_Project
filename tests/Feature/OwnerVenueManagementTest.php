<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class OwnerVenueManagementTest extends TestCase
{
    /**
     * @param  array<int, array<string, mixed>>  $overrides
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function hoursPayload(array $overrides = []): array
    {
        $hours = [];

        for ($day = 0; $day <= 6; $day++) {
            $hours[] = array_merge([
                'day_of_week' => $day,
                'opens_at' => '06:00',
                'closes_at' => '23:00',
                'is_closed' => false,
            ], $overrides[$day] ?? []);
        }

        return ['hours' => $hours];
    }

    public function test_owner_venue_list_is_scoped_and_ordered(): void
    {
        $ownerToken = $this->apiLogin('owner@maidaan.test');

        $response = $this->withToken($ownerToken)->getJson('/api/owner/venues')->assertOk();
        $response->assertJsonPath('data.count', 3);
        $this->assertSame([1, 2, 4], array_column($response->json('data.venues'), 'id'));
        $this->assertSame(
            ['approved', 'approved', 'pending'],
            array_column($response->json('data.venues'), 'approval_status')
        );

        $ownerTwoToken = $this->apiLogin('owner2@maidaan.test');
        $other = $this->withToken($ownerTwoToken)->getJson('/api/owner/venues')->assertOk();
        $other->assertJsonPath('data.count', 1);
        $this->assertSame([3], array_column($other->json('data.venues'), 'id'));
    }

    public function test_owner_can_submit_a_new_venue_with_normalized_fields(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $response = $this->withToken($token)->postJson('/api/owner/venues', [
            'name' => '  Lakeside Futsal Arena  ',
            'description' => '   ',
            'address' => '  Lakeside Road  ',
            'city' => '  Pokhara  ',
            'phone' => '  9801234567  ',
            'email' => '  HELLO@LAKESIDE.TEST  ',
        ])->assertCreated()
            ->assertJsonPath('message', 'Venue submitted for admin approval.')
            ->assertJsonPath('data.venue.name', 'Lakeside Futsal Arena')
            ->assertJsonPath('data.venue.slug', 'lakeside-futsal-arena')
            ->assertJsonPath('data.venue.address', 'Lakeside Road')
            ->assertJsonPath('data.venue.city', 'Pokhara')
            ->assertJsonPath('data.venue.phone', '9801234567')
            ->assertJsonPath('data.venue.email', 'hello@lakeside.test')
            ->assertJsonPath('data.venue.owner_id', 2)
            ->assertJsonPath('data.venue.approval_status', 'pending');

        $venueId = (int) $response->json('data.venue.id');
        $row = DB::table('venues')->where('id', $venueId)->first();

        $this->assertNotNull($row);
        $this->assertSame(2, (int) $row->owner_id);
        $this->assertSame('Lakeside Futsal Arena', $row->name);
        $this->assertSame('lakeside-futsal-arena', $row->slug);
        $this->assertSame('Lakeside Road', $row->address);
        $this->assertSame('Pokhara', $row->city);
        $this->assertSame('9801234567', $row->phone);
        $this->assertSame('hello@lakeside.test', $row->email);
        $this->assertNull($row->description);
        $this->assertSame('pending', $row->approval_status);
        $this->assertSame('/assets/img/venue-1.jpg', $row->cover_image_url);
    }

    public function test_owner_venue_submission_validates_required_fields_and_email(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $before = DB::table('venues')->count();

        $this->withToken($token)->postJson('/api/owner/venues', [
            'name' => '   ',
            'address' => '',
            'city' => '',
            'email' => 'not-an-email',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'Please complete the venue details.')
            ->assertJsonStructure([
                'error' => ['details' => ['name', 'address', 'city', 'email']],
            ]);

        $this->assertSame($before, DB::table('venues')->count());
    }

    public function test_owner_venue_submission_generates_a_unique_slug(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $this->withToken($token)->postJson('/api/owner/venues', [
            'name' => 'Goalpoint Futsal Arena',
            'address' => 'Second branch, Baneshwor',
            'city' => 'Kathmandu',
        ])->assertCreated()
            ->assertJsonPath('data.venue.name', 'Goalpoint Futsal Arena')
            ->assertJsonPath('data.venue.slug', 'goalpoint-futsal-arena-2');

        $this->assertSame('goalpoint-futsal-arena', DB::table('venues')->where('id', 1)->value('slug'));
    }

    public function test_owner_can_update_own_venue_with_normalization_and_slug_regeneration(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $this->withToken($token)->patchJson('/api/owner/venues/1', [
            'name' => '  Goalpoint Arena Renamed  ',
            'description' => '  Renovated pitch  ',
            'address' => '  New Baneshwor Road  ',
            'city' => '  Lalitpur  ',
            'phone' => '   ',
            'email' => '  NEW@GOALPOINT.TEST  ',
            'cover_image_url' => '  /assets/img/venue-2.jpg  ',
        ])->assertOk()
            ->assertJsonPath('message', 'Venue updated.')
            ->assertJsonPath('data.venue.name', 'Goalpoint Arena Renamed')
            ->assertJsonPath('data.venue.slug', 'goalpoint-arena-renamed')
            ->assertJsonPath('data.venue.email', 'new@goalpoint.test')
            ->assertJsonPath('data.venue.cover_image_url', '/assets/img/venue-2.jpg');

        $row = DB::table('venues')->where('id', 1)->first();
        $this->assertNotNull($row);
        $this->assertSame('Goalpoint Arena Renamed', $row->name);
        $this->assertSame('goalpoint-arena-renamed', $row->slug);
        $this->assertSame('Renovated pitch', $row->description);
        $this->assertSame('New Baneshwor Road', $row->address);
        $this->assertSame('Lalitpur', $row->city);
        $this->assertNull($row->phone);
        $this->assertSame('new@goalpoint.test', $row->email);
        $this->assertSame('/assets/img/venue-2.jpg', $row->cover_image_url);
    }

    public function test_partial_venue_update_keeps_unsupplied_fields_and_slug(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $this->withToken($token)->patchJson('/api/owner/venues/1', [
            'city' => 'Bhaktapur',
        ])->assertOk()
            ->assertJsonPath('data.venue.name', 'Goalpoint Futsal Arena')
            ->assertJsonPath('data.venue.slug', 'goalpoint-futsal-arena')
            ->assertJsonPath('data.venue.city', 'Bhaktapur')
            ->assertJsonPath('data.venue.address', 'Koteshwor Road, Baneshwor');

        $this->assertSame('Goalpoint Futsal Arena', DB::table('venues')->where('id', 1)->value('name'));
    }

    public function test_venue_update_rejects_blank_required_fields_and_invalid_email(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $cases = [
            ['name' => '   '],
            ['address' => ''],
            ['city' => '  '],
            ['email' => 'not-an-email'],
            ['name' => str_repeat('A', 161)],
        ];

        $expectedField = ['name', 'address', 'city', 'email', 'name'];

        foreach ($cases as $index => $payload) {
            $this->withToken($token)->patchJson('/api/owner/venues/1', $payload)
                ->assertUnprocessable()
                ->assertJsonPath('error.code', 'VALIDATION_ERROR')
                ->assertJsonStructure(['error' => ['details' => [$expectedField[$index]]]]);
        }

        $row = DB::table('venues')->where('id', 1)->first();
        $this->assertNotNull($row);
        $this->assertSame('Goalpoint Futsal Arena', $row->name);
        $this->assertSame('Koteshwor Road, Baneshwor', $row->address);
        $this->assertSame('Kathmandu', $row->city);
        $this->assertSame('hello@goalpoint.test', $row->email);
    }

    public function test_owner_cannot_manage_another_owners_venues_courts_or_pricing(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $this->withToken($token)->patchJson('/api/owner/venues/3', ['name' => 'Hijacked'])
            ->assertNotFound()
            ->assertJsonPath('error.code', 'VENUE_NOT_FOUND');

        $this->withToken($token)->putJson('/api/owner/venues/3/hours', $this->hoursPayload())
            ->assertNotFound()
            ->assertJsonPath('error.code', 'VENUE_NOT_FOUND');

        $this->withToken($token)->postJson('/api/owner/venues/3/courts', [
            'name' => 'Hijacked Court',
            'court_type' => 'indoor',
        ])->assertNotFound()
            ->assertJsonPath('error.code', 'VENUE_NOT_FOUND');

        $this->withToken($token)->patchJson('/api/owner/courts/4', ['name' => 'Hijacked Ground'])
            ->assertNotFound()
            ->assertJsonPath('error.code', 'COURT_NOT_FOUND');

        $this->withToken($token)->postJson('/api/owner/courts/4/pricing', [
            'name' => 'Hijacked Price',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'hourly_rate' => 500,
        ])->assertNotFound()
            ->assertJsonPath('error.code', 'COURT_NOT_FOUND');

        // Pricing rule 7 belongs to court 4 (owner2). Even under an owned court id it must not resolve.
        $this->withToken($token)->patchJson('/api/owner/courts/1/pricing/7', [
            'name' => 'Cross-tenant rule',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'hourly_rate' => 500,
        ])->assertNotFound()
            ->assertJsonPath('error.code', 'PRICING_NOT_FOUND');

        $this->assertSame('Himalayan Futsal Club', DB::table('venues')->where('id', 3)->value('name'));
        $this->assertSame('Himalayan Ground', DB::table('courts')->where('id', 4)->value('name'));
        $this->assertSame(0, DB::table('courts')->where('venue_id', 3)->where('name', 'Hijacked Court')->count());
        $this->assertSame('Day rate', DB::table('pricing_rules')->where('id', 7)->value('name'));
    }

    public function test_owner_can_update_opening_hours_and_closed_days(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $payload = $this->hoursPayload([
            0 => ['is_closed' => true, 'opens_at' => '06:00', 'closes_at' => '23:00'],
            1 => ['is_closed' => false, 'opens_at' => '07:00', 'closes_at' => '22:00'],
        ]);

        $response = $this->withToken($token)->putJson('/api/owner/venues/1/hours', $payload)
            ->assertOk()
            ->assertJsonPath('message', 'Operating hours updated.')
            ->assertJsonCount(7, 'data.operating_hours');

        $hours = collect($response->json('data.operating_hours'))->keyBy('day_of_week');
        $this->assertTrue($hours[0]['is_closed']);
        $this->assertStringStartsWith('07:00', (string) $hours[1]['opens_at']);
        $this->assertStringStartsWith('22:00', (string) $hours[1]['closes_at']);
        $this->assertFalse($hours[1]['is_closed']);

        $row = DB::table('operating_hours')->where('venue_id', 1)->where('day_of_week', 0)->first();
        $this->assertNotNull($row);
        $this->assertTrue((bool) $row->is_closed);
    }

    public function test_opening_hours_validation_rejects_incomplete_or_inverted_schedules(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $incomplete = $this->hoursPayload();
        array_pop($incomplete['hours']);

        $this->withToken($token)->putJson('/api/owner/venues/1/hours', $incomplete)
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['details' => ['hours']]]);

        $inverted = $this->hoursPayload([
            2 => ['opens_at' => '20:00', 'closes_at' => '08:00', 'is_closed' => false],
        ]);

        $this->withToken($token)->putJson('/api/owner/venues/1/hours', $inverted)
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'Closing time must be after opening time on open days.');

        $closedAllowed = $this->hoursPayload([
            2 => ['opens_at' => '20:00', 'closes_at' => '08:00', 'is_closed' => true],
        ]);

        $this->withToken($token)->putJson('/api/owner/venues/1/hours', $closedAllowed)
            ->assertOk();

        // Original schedule stays intact after the rejected writes except for the accepted closed day.
        $dayThree = DB::table('operating_hours')->where('venue_id', 1)->where('day_of_week', 3)->first();
        $this->assertNotNull($dayThree);
        $this->assertSame('23:00:00', $dayThree->closes_at);
    }

    public function test_owner_can_add_and_update_courts(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $created = $this->withToken($token)->postJson('/api/owner/venues/1/courts', [
            'name' => '  Court C  ',
            'court_type' => 'indoor',
            'status' => 'active',
        ])->assertCreated()
            ->assertJsonPath('message', 'Court added. Add a pricing rule before it can be booked.')
            ->assertJsonPath('data.court.name', 'Court C')
            ->assertJsonPath('data.court.venue_id', 1)
            ->assertJsonPath('data.court.court_type', 'indoor')
            ->assertJsonPath('data.court.status', 'active')
            ->assertJsonPath('data.court.pricing_rules', []);

        $courtId = (int) $created->json('data.court.id');

        $this->withToken($token)->patchJson('/api/owner/courts/'.$courtId, [
            'name' => '  Court C Prime  ',
            'court_type' => 'outdoor',
            'status' => 'inactive',
        ])->assertOk()
            ->assertJsonPath('message', 'Court updated.')
            ->assertJsonPath('data.court.id', $courtId)
            ->assertJsonPath('data.court.name', 'Court C Prime')
            ->assertJsonPath('data.court.court_type', 'outdoor')
            ->assertJsonPath('data.court.status', 'inactive');

        $row = DB::table('courts')->where('id', $courtId)->first();
        $this->assertNotNull($row);
        $this->assertSame('Court C Prime', $row->name);
        $this->assertSame('outdoor', $row->court_type);
        $this->assertSame('inactive', $row->status);
    }

    public function test_court_validation_rejects_blank_names_and_unknown_types(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $this->withToken($token)->postJson('/api/owner/venues/1/courts', [
            'name' => '   ',
            'court_type' => 'indoor',
        ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['details' => ['name']]]);

        $this->withToken($token)->postJson('/api/owner/venues/1/courts', [
            'name' => 'Beach Court',
            'court_type' => 'beach',
        ])->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['court_type']]]);

        $this->withToken($token)->patchJson('/api/owner/courts/1', [
            'name' => '  ',
        ])->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['name']]]);

        $this->assertSame('Court A', DB::table('courts')->where('id', 1)->value('name'));
    }

    public function test_court_names_are_unique_per_venue(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $this->withToken($token)->postJson('/api/owner/venues/1/courts', [
            'name' => 'Court A',
            'court_type' => 'indoor',
        ])->assertStatus(409)
            ->assertJsonPath('error.code', 'COURT_EXISTS');

        $this->withToken($token)->patchJson('/api/owner/courts/1', [
            'name' => 'Court B',
        ])->assertStatus(409)
            ->assertJsonPath('error.code', 'COURT_EXISTS');

        // The same court name remains usable at a different venue.
        $this->withToken($token)->postJson('/api/owner/venues/2/courts', [
            'name' => 'Court A',
            'court_type' => 'indoor',
        ])->assertCreated()
            ->assertJsonPath('data.court.name', 'Court A');
    }

    public function test_owner_can_add_and_update_pricing_rules(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $created = $this->withToken($token)->postJson('/api/owner/courts/1/pricing', [
            'name' => '  Late night  ',
            'start_time' => '21:00',
            'end_time' => '23:00',
            'hourly_rate' => 1900,
        ])->assertCreated()
            ->assertJsonPath('message', 'Pricing rule added.')
            ->assertJsonPath('data.pricing_rule.name', 'Late night')
            ->assertJsonPath('data.pricing_rule.court_id', 1)
            ->assertJsonPath('data.pricing_rule.start_time', '21:00')
            ->assertJsonPath('data.pricing_rule.end_time', '23:00')
            ->assertJsonPath('data.pricing_rule.hourly_rate', 1900);

        $ruleId = (int) $created->json('data.pricing_rule.id');

        $this->withToken($token)->patchJson('/api/owner/courts/1/pricing/'.$ruleId, [
            'name' => 'Late prime',
            'start_time' => '21:30',
            'end_time' => '22:30',
            'hourly_rate' => 2000,
        ])->assertOk()
            ->assertJsonPath('message', 'Pricing rule updated.')
            ->assertJsonPath('data.pricing_rule.id', $ruleId)
            ->assertJsonPath('data.pricing_rule.name', 'Late prime')
            ->assertJsonPath('data.pricing_rule.hourly_rate', 2000);

        $row = DB::table('pricing_rules')->where('id', $ruleId)->first();
        $this->assertNotNull($row);
        $this->assertSame('Late prime', $row->name);
        $this->assertSame('21:30:00', $row->start_time);
        $this->assertSame('22:30:00', $row->end_time);
    }

    public function test_pricing_validation_rejects_invalid_ranges_rates_and_missing_rules(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $this->withToken($token)->postJson('/api/owner/courts/1/pricing', [
            'name' => 'Backwards',
            'start_time' => '22:00',
            'end_time' => '21:00',
            'hourly_rate' => 1500,
        ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'The end time must be after the start time.');

        $this->withToken($token)->postJson('/api/owner/courts/1/pricing', [
            'name' => 'Free fall',
            'start_time' => '18:00',
            'end_time' => '19:00',
            'hourly_rate' => -50,
        ])->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['hourly_rate']]]);

        $this->withToken($token)->patchJson('/api/owner/courts/1/pricing/99999', [
            'name' => 'Ghost',
            'start_time' => '18:00',
            'end_time' => '19:00',
            'hourly_rate' => 1500,
        ])->assertNotFound()
            ->assertJsonPath('error.code', 'PRICING_NOT_FOUND');

        $this->assertSame(2, DB::table('pricing_rules')->where('court_id', 1)->count());
    }
}
