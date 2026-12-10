<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Repositories\BookingRepository;
use App\Support\ApiAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    /**
     * @param  callable(): array<string, mixed>  $callback
     */
    protected function respond(callable $callback, int $status = 200, string $message = 'OK'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $callback(),
        ], $status);
    }

    /**
     * @param  array<string, mixed>  $user
     * @return array<string, mixed>
     */
    protected function bookingForUser(Request $request, string $reference, array $user): array
    {
        $booking = BookingRepository::findByReference($reference);

        if ($booking === null) {
            throw new ApiException('BOOKING_NOT_FOUND', 'Booking not found.', 404);
        }

        $canAccess = (int) $booking['customer_id'] === (int) $user['id']
            || (int) $booking['owner_id'] === (int) $user['id']
            || $user['role'] === 'admin';

        if (! $canAccess) {
            throw new ApiException('FORBIDDEN', 'You cannot view this booking.', 403);
        }

        return $this->presentBooking($booking, $user);
    }

    /**
     * @param  array<string, mixed>  $booking
     * @param  array<string, mixed>  $user
     * @return array<string, mixed>
     */
    protected function presentBooking(array $booking, array $user): array
    {
        $canSeeCommission = $user['role'] === 'admin'
            || ($user['role'] === 'owner' && (int) $booking['owner_id'] === (int) $user['id']);

        if (! $canSeeCommission) {
            unset(
                $booking['commission_rate'],
                $booking['commission_amount'],
                $booking['venue_net_amount'],
                $booking['commission_status'],
                $booking['venue_commission_rate']
            );
        }

        return $booking;
    }
}
