<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Repositories\BookingRepository;
use App\Services\BookingService;
use App\Support\ApiAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class BookingController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        return $this->respond(function () use ($request): array {
            $user = ApiAuth::require($request);
            $bookings = BookingRepository::forCustomer((int) $user['id']);
            $bookings = array_map(
                fn (array $booking): array => $this->presentBooking($booking, $user),
                $bookings
            );

            return ['bookings' => $bookings, 'count' => count($bookings)];
        });
    }

    public function store(Request $request): JsonResponse
    {
        return $this->respond(function () use ($request): array {
            $user = ApiAuth::require($request);
            $booking = BookingService::create($user, $request->all());

            return ['booking' => $this->presentBooking($booking, $user)];
        }, 201, 'Booking created. Complete payment within 15 minutes to confirm it.');
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        return $this->respond(function () use ($request, $reference): array {
            $user = ApiAuth::require($request);
            $booking = $this->bookingForUser($request, $reference, $user);

            return [
                'booking' => $booking,
                'payments' => BookingService::paymentsFor($booking),
            ];
        });
    }

    public function cancel(Request $request, string $reference): JsonResponse
    {
        return $this->respond(function () use ($request, $reference): array {
            $user = ApiAuth::require($request);
            $booking = BookingService::cancel($user, $reference);

            return ['booking' => $this->presentBooking($booking, $user)];
        }, 200, 'Booking cancelled.');
    }
}
