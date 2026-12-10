<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Request;
use App\Repositories\BookingRepository;
use App\Services\BookingService;

final class BookingController extends ApiController
{
    public function index(): never
    {
        $this->respond(static function (): array {
            $user = Auth::requireApi();
            $bookings = BookingRepository::forCustomer((int) $user['id']);
            $bookings = array_map(
                static fn (array $booking): array => (new self())->presentBooking($booking, $user),
                $bookings
            );

            return ['bookings' => $bookings, 'count' => count($bookings)];
        });
    }

    public function store(): never
    {
        $this->respond(static function (): array {
            $user = Auth::requireApi();
            $booking = BookingService::create($user, Request::body());

            return ['booking' => (new self())->presentBooking($booking, $user)];
        }, 201, 'Booking created. Complete payment within 15 minutes to confirm it.');
    }

    public function show(string $reference): never
    {
        $this->respond(function () use ($reference): array {
            $user = Auth::requireApi();
            $booking = $this->bookingForUser($reference, $user);

            return [
                'booking' => $booking,
                'payments' => BookingService::paymentsFor($booking),
            ];
        });
    }

    public function cancel(string $reference): never
    {
        $this->respond(static function () use ($reference): array {
            $user = Auth::requireApi();
            $booking = BookingService::cancel($user, $reference);

            return ['booking' => (new self())->presentBooking($booking, $user)];
        }, 200, 'Booking cancelled.');
    }

    public function ownerIndex(): never
    {
        $this->respond(static function (): array {
            $user = Auth::requireApi(['owner', 'admin']);
            $status = trim((string) Request::query('status', ''));

            if ($status !== '' && !in_array($status, ['pending', 'confirmed', 'completed', 'cancelled', 'expired'], true)) {
                throw new ApiException('VALIDATION_ERROR', 'Unknown booking status filter.', 422);
            }

            if ($user['role'] === 'admin') {
                $bookings = BookingRepository::recentAll(200);
            } else {
                $bookings = BookingRepository::forOwner((int) $user['id'], 200, $status);
            }

            return ['bookings' => $bookings, 'count' => count($bookings)];
        });
    }

    public function ownerUpdateStatus(string $id): never
    {
        $this->respond(static function () use ($id): array {
            $user = Auth::requireApi(['owner', 'admin']);
            $status = (string) Request::input('status', '');

            if (!in_array($status, ['completed', 'cancelled'], true)) {
                throw new ApiException('VALIDATION_ERROR', 'Status must be completed or cancelled.', 422);
            }

            $booking = BookingService::ownerSetStatus($user, (int) $id, $status);

            return ['booking' => $booking];
        }, 200, 'Booking updated.');
    }
}
