<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Repositories\BookingRepository;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class BookingWorkflowTest extends TestCase
{
    public function test_availability_marks_seeded_booked_slots_unavailable(): void
    {
        $tomorrow = now()->addDay()->toDateString();

        $bookedStarts = BookingRepository::bookedSlotStarts(1, $tomorrow);
        sort($bookedStarts);
        $this->assertSame(['18:00', '18:30'], $bookedStarts);

        $response = $this->getJson('/api/courts/1/availability?date='.$tomorrow)->assertOk();
        $slots = collect($response->json('data.slots'))->keyBy('start_time');

        $this->assertFalse($slots['18:00']['available']);
        $this->assertSame('booked', $slots['18:00']['reason']);
        $this->assertFalse($slots['18:30']['available']);
        $this->assertSame('booked', $slots['18:30']['reason']);
        $this->assertTrue($slots['17:30']['available']);
        $this->assertNull($slots['17:30']['reason']);
        $this->assertTrue($slots['19:00']['available']);
        $this->assertNull($slots['19:00']['reason']);

        // Multi-slot booking (19:00-20:30) on court 3 at +2 days occupies 3 half-hour slots.
        $plusTwo = now()->addDays(2)->toDateString();
        $multi = $this->getJson('/api/courts/3/availability?date='.$plusTwo)->assertOk();
        $multiSlots = collect($multi->json('data.slots'))->keyBy('start_time');

        foreach (['19:00', '19:30', '20:00'] as $slotStart) {
            $this->assertFalse($multiSlots[$slotStart]['available'], $slotStart.' should be booked');
            $this->assertSame('booked', $multiSlots[$slotStart]['reason']);
        }

        $this->assertTrue($multiSlots['18:30']['available']);
        $this->assertTrue($multiSlots['20:30']['available']);
    }

    public function test_cancelling_a_booking_releases_its_slots_for_availability(): void
    {
        $tomorrow = now()->addDay()->toDateString();
        $token = $this->apiLogin('customer@maidaan.test');

        $this->withToken($token)->postJson('/api/bookings/FB-DEMO-0001/cancel')
            ->assertOk()
            ->assertJsonPath('message', 'Booking cancelled.')
            ->assertJsonPath('data.booking.status', 'cancelled');

        $this->assertSame(0, DB::table('booking_slots')->where('booking_id', 1)->count());
        $this->assertSame('cancelled', DB::table('bookings')->where('id', 1)->value('status'));
        $this->assertSame('reversed', DB::table('bookings')->where('id', 1)->value('commission_status'));

        $available = $this->getJson('/api/courts/1/availability?date='.$tomorrow)->assertOk();
        $slots = collect($available->json('data.slots'))->keyBy('start_time');
        $this->assertTrue($slots['18:00']['available']);
        $this->assertTrue($slots['18:30']['available']);
    }

    public function test_owner_can_complete_a_confirmed_booking_and_it_becomes_locked(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $this->withToken($token)->patchJson('/api/owner/bookings/1', ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('message', 'Booking updated.')
            ->assertJsonPath('data.booking.status', 'completed')
            ->assertJsonPath('data.booking.commission_status', 'earned');

        $this->assertSame('completed', DB::table('bookings')->where('id', 1)->value('status'));
        $this->assertSame('earned', DB::table('bookings')->where('id', 1)->value('commission_status'));
        $this->assertSame(2, DB::table('booking_slots')->where('booking_id', 1)->count());

        $this->withToken($token)->patchJson('/api/owner/bookings/1', ['status' => 'completed'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INVALID_STATUS');

        $this->withToken($token)->patchJson('/api/owner/bookings/1', ['status' => 'cancelled'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INVALID_STATUS')
            ->assertJsonPath('error.message', 'This booking cannot be cancelled.');

        $this->assertSame('completed', DB::table('bookings')->where('id', 1)->value('status'));
        $this->assertSame('earned', DB::table('bookings')->where('id', 1)->value('commission_status'));

        $completed = $this->withToken($token)->getJson('/api/owner/bookings?status=completed')->assertOk();
        $completed->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.bookings.0.reference', 'FB-DEMO-0001');
    }

    public function test_owner_can_cancel_pending_and_confirmed_bookings_with_commission_and_slot_rules(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        // Pending booking: slots released, no commission was earned yet.
        $this->withToken($token)->patchJson('/api/owner/bookings/3', ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.booking.status', 'cancelled')
            ->assertJsonPath('data.booking.commission_status', 'pending');

        $this->assertNotNull(DB::table('bookings')->where('id', 3)->value('cancelled_at'));
        $this->assertSame(0, DB::table('booking_slots')->where('booking_id', 3)->count());

        // Confirmed booking: slots released, earned commission reversed but amount retained.
        $this->withToken($token)->patchJson('/api/owner/bookings/2', ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.booking.status', 'cancelled')
            ->assertJsonPath('data.booking.commission_status', 'reversed');

        $bookingTwo = DB::table('bookings')->where('id', 2)->first();
        $this->assertNotNull($bookingTwo);
        $this->assertNotNull($bookingTwo->cancelled_at);
        $this->assertSame('reversed', $bookingTwo->commission_status);
        $this->assertSame('360.00', $bookingTwo->commission_amount);
        $this->assertSame(0, DB::table('booking_slots')->where('booking_id', 2)->count());

        // Remaining earned commission and net come only from booking 1.
        $dashboard = $this->withToken($token)->getJson('/api/owner/dashboard')->assertOk();
        $dashboard->assertJsonPath('data.stats.total_bookings', 4)
            ->assertJsonPath('data.stats.upcoming_bookings', 1)
            ->assertJsonPath('data.stats.pending_bookings', 0)
            ->assertJsonPath('data.stats.gross_value', 1800)
            ->assertJsonPath('data.stats.commission_earned', 180)
            ->assertJsonPath('data.stats.net_earnings', 1620);

        // Already cancelled booking cannot be cancelled again.
        $this->withToken($token)->patchJson('/api/owner/bookings/5', ['status' => 'cancelled'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INVALID_STATUS');
    }

    public function test_owner_cannot_complete_pending_or_cancelled_bookings(): void
    {
        $token = $this->apiLogin('owner@maidaan.test');

        $this->withToken($token)->patchJson('/api/owner/bookings/3', ['status' => 'completed'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INVALID_STATUS')
            ->assertJsonPath('error.message', 'Only confirmed bookings can be marked completed.');

        $this->withToken($token)->patchJson('/api/owner/bookings/5', ['status' => 'completed'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INVALID_STATUS');

        $this->assertSame('pending', DB::table('bookings')->where('id', 3)->value('status'));
        $this->assertSame(2, DB::table('booking_slots')->where('booking_id', 3)->count());
    }

    public function test_owner_booking_status_endpoint_enforces_ownership_roles_and_payload(): void
    {
        $ownerToken = $this->apiLogin('owner@maidaan.test');
        $ownerTwoToken = $this->apiLogin('owner2@maidaan.test');
        $customerToken = $this->apiLogin('customer@maidaan.test');

        // Owner 2 cannot manage owner 1's bookings.
        $this->withToken($ownerTwoToken)->patchJson('/api/owner/bookings/3', ['status' => 'cancelled'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->withToken($ownerTwoToken)->patchJson('/api/owner/bookings/1', ['status' => 'completed'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');

        // Customers cannot call owner management endpoints.
        $this->withToken($customerToken)->patchJson('/api/owner/bookings/3', ['status' => 'cancelled'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');

        // Owner 1 supports only completed/cancelled transitions and must target an existing booking.
        $this->withToken($ownerToken)->patchJson('/api/owner/bookings/3', ['status' => 'pending'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $this->withToken($ownerToken)->patchJson('/api/owner/bookings/99999', ['status' => 'completed'])
            ->assertNotFound()
            ->assertJsonPath('error.code', 'BOOKING_NOT_FOUND');

        $this->assertSame('pending', DB::table('bookings')->where('id', 3)->value('status'));
        $this->assertSame('confirmed', DB::table('bookings')->where('id', 1)->value('status'));
    }
}
