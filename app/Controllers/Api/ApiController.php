<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiException;
use App\Core\Response;
use App\Repositories\BookingRepository;
use Throwable;

abstract class ApiController
{
    protected function respond(callable $callback, int $status = 200, string $message = 'OK'): never
    {
        try {
            $data = $callback();
            Response::success($data, $message, $status);
        } catch (ApiException $exception) {
            Response::error(
                $exception->errorCode,
                $exception->getMessage(),
                $exception->status,
                $exception->details
            );
        } catch (Throwable $exception) {
            error_log('[FutsalHub] ' . $exception->getMessage() . ' at ' . $exception->getFile() . ':' . $exception->getLine());

            $details = (bool) config('app.debug', false)
                ? ['debug' => $exception->getMessage()]
                : null;

            Response::error('SERVER_ERROR', 'An unexpected server error occurred.', 500, $details);
        }
    }

    protected function bookingForUser(string $reference, array $user): array
    {
        $booking = BookingRepository::findByReference($reference);

        if ($booking === null) {
            throw new ApiException('BOOKING_NOT_FOUND', 'Booking not found.', 404);
        }

        $canAccess = (int) $booking['customer_id'] === (int) $user['id']
            || (int) $booking['owner_id'] === (int) $user['id']
            || $user['role'] === 'admin';

        if (!$canAccess) {
            throw new ApiException('FORBIDDEN', 'You cannot view this booking.', 403);
        }

        return $this->presentBooking($booking, $user);
    }

    protected function presentBooking(array $booking, array $user): array
    {
        $canSeeCommission = $user['role'] === 'admin'
            || ($user['role'] === 'owner' && (int) $booking['owner_id'] === (int) $user['id']);

        if (!$canSeeCommission) {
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
