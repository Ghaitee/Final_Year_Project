<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Repositories\BookingRepository;
use App\Support\ApiAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CustomerDashboardController extends ApiController
{
    public function show(Request $request): JsonResponse
    {
        return $this->respond(function () use ($request): array {
            $user = ApiAuth::require($request);
            $bookings = BookingRepository::forCustomer((int) $user['id']);
            $presented = array_map(fn (array $booking): array => $this->presentBooking($booking, $user), $bookings);
            $upcoming = array_values(array_filter(
                $presented,
                static fn (array $booking): bool => in_array($booking['status'], ['pending', 'confirmed'], true)
                    && strtotime($booking['booking_date'].' '.$booking['end_time']) >= time()
            ));

            return [
                'stats' => BookingRepository::customerStats((int) $user['id']),
                'upcoming' => $upcoming,
                'bookings' => $presented,
            ];
        });
    }
}
