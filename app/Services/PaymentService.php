<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\BookingRepository;
use App\Repositories\PaymentRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class PaymentService
{
    /**
     * @param  array<string, mixed>  $user
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function initiate(array $user, array $data): array
    {
        $validator = Validator::make($data, [
            'booking_reference' => ['required', 'string', 'max:30'],
            'gateway' => ['required', 'in:esewa,khalti,mock'],
        ]);

        if ($validator->fails()) {
            throw new ApiException(
                'VALIDATION_ERROR',
                'Choose a valid payment method.',
                422,
                $validator->errors()->toArray()
            );
        }

        $booking = BookingRepository::findByReference((string) $data['booking_reference']);

        if ($booking === null) {
            throw new ApiException('BOOKING_NOT_FOUND', 'Booking not found.', 404);
        }

        if ((int) $booking['customer_id'] !== (int) $user['id'] && $user['role'] !== 'admin') {
            throw new ApiException('FORBIDDEN', 'You cannot pay for this booking.', 403);
        }

        if ($booking['status'] === 'confirmed') {
            throw new ApiException('ALREADY_PAID', 'This booking is already confirmed.', 409);
        }

        if ($booking['status'] !== 'pending') {
            throw new ApiException('BOOKING_NOT_PAYABLE', 'This booking is no longer awaiting payment.', 409);
        }

        if ($booking['expires_at'] !== null && CarbonImmutable::parse((string) $booking['expires_at'])->lte(now())) {
            BookingRepository::expireHolds();
            throw new ApiException('BOOKING_EXPIRED', 'The payment window has expired. Please book the slot again.', 410);
        }

        $gateway = (string) $data['gateway'];

        if ($gateway === 'mock') {
            if (! (bool) config('payments.mock_enabled', true)) {
                throw new ApiException('MOCK_DISABLED', 'The test gateway is disabled on this environment.', 403);
            }
        } else {
            $credentials = config('payments.'.$gateway, []);
            $configured = $gateway === 'esewa'
                ? ! empty($credentials['merchant_code']) && ! empty($credentials['secret_key'])
                : ! empty($credentials['public_key']) && ! empty($credentials['secret_key']);

            if (! $configured) {
                throw new ApiException(
                    'GATEWAY_NOT_CONFIGURED',
                    ucfirst($gateway).' sandbox credentials are not configured. Use the demo payment method for now.',
                    503
                );
            }

            throw new ApiException(
                'GATEWAY_INTEGRATION_PENDING',
                ucfirst($gateway).' credentials are present, but the live redirect flow is scheduled for the payment integration phase.',
                501
            );
        }

        $paymentId = PaymentRepository::create(
            (int) $booking['id'],
            'mock',
            (float) $booking['total_amount'],
            'initiated',
            'MOCK-'.strtoupper(bin2hex(random_bytes(6))),
            json_encode(['environment' => config('app.env'), 'mode' => 'mock'])
        );

        $payment = PaymentRepository::find($paymentId);

        return [
            'payment' => $payment,
            'gateway' => 'mock',
            'redirect_url' => '/payment/mock/'.$paymentId,
        ];
    }

    /**
     * @param  array<string, mixed>  $user
     * @return array<string, mixed>
     */
    public static function completeMock(array $user, int $paymentId, string $outcome): array
    {
        if (! in_array($outcome, ['success', 'failed', 'cancelled'], true)) {
            throw new ApiException('VALIDATION_ERROR', 'Outcome must be success, failed or cancelled.', 422);
        }

        if (! (bool) config('payments.mock_enabled', true)) {
            throw new ApiException('MOCK_DISABLED', 'The test gateway is disabled on this environment.', 403);
        }

        $payment = PaymentRepository::find($paymentId);

        if ($payment === null || $payment['gateway'] !== 'mock') {
            throw new ApiException('PAYMENT_NOT_FOUND', 'Payment not found.', 404);
        }

        if ((int) $payment['customer_id'] !== (int) $user['id'] && $user['role'] !== 'admin') {
            throw new ApiException('FORBIDDEN', 'You cannot complete this payment.', 403);
        }

        if ($payment['status'] === 'success') {
            $booking = BookingRepository::findById((int) $payment['booking_id']);

            return [
                'payment' => $payment,
                'booking' => $booking,
                'redirect_url' => $booking !== null ? '/bookings/'.$booking['reference'] : '/dashboard',
            ];
        }

        if ($outcome === 'failed' || $outcome === 'cancelled') {
            PaymentRepository::updateStatus(
                $paymentId,
                $outcome === 'failed' ? 'failed' : 'cancelled',
                null,
                json_encode(['mock_outcome' => $outcome])
            );

            if ($outcome === 'cancelled') {
                $booking = BookingRepository::findById((int) $payment['booking_id']);

                if ($booking !== null && $booking['status'] === 'pending') {
                    DB::transaction(static function () use ($booking): void {
                        BookingRepository::deleteSlots((int) $booking['id']);
                        BookingRepository::setStatus((int) $booking['id'], 'cancelled', true);
                    });
                }
            }

            $booking = BookingRepository::findById((int) $payment['booking_id']);

            return [
                'payment' => PaymentRepository::find($paymentId),
                'booking' => $booking,
                'redirect_url' => $outcome === 'cancelled'
                    ? '/dashboard'
                    : '/checkout/'.($booking['reference'] ?? ''),
            ];
        }

        $result = DB::transaction(static function () use ($paymentId, $payment): array {
            $booking = (array) DB::table('bookings')
                ->join('venues', 'venues.id', '=', 'bookings.venue_id')
                ->where('bookings.id', (int) $payment['booking_id'])
                ->select('bookings.*', 'venues.commission_rate AS venue_commission_rate')
                ->lockForUpdate()
                ->first();

            if ($booking === []) {
                throw new ApiException('BOOKING_NOT_FOUND', 'Booking not found.', 404);
            }

            if ($booking['status'] === 'confirmed') {
                PaymentRepository::updateStatus($paymentId, 'success');

                return ['booking_id' => (int) $booking['id'], 'already_confirmed' => true];
            }

            if ($booking['status'] !== 'pending') {
                throw new ApiException('BOOKING_NOT_PAYABLE', 'This booking is no longer pending.', 409);
            }

            if ($booking['expires_at'] !== null
                && CarbonImmutable::parse((string) $booking['expires_at'])->lte(now())) {
                BookingRepository::deleteSlots((int) $booking['id']);
                BookingRepository::setStatus((int) $booking['id'], 'expired');
                PaymentRepository::updateStatus($paymentId, 'failed');

                return ['booking_id' => (int) $booking['id'], 'expired' => true];
            }

            if (abs((float) $payment['amount'] - (float) $booking['total_amount']) > 0.01) {
                throw new ApiException('AMOUNT_MISMATCH', 'The payment amount does not match the booking total.', 422);
            }

            $breakdown = CommissionService::breakdown(
                (float) $booking['total_amount'],
                $booking['venue_commission_rate'] !== null ? (float) $booking['venue_commission_rate'] : null
            );

            PaymentRepository::updateStatus(
                $paymentId,
                'success',
                null,
                json_encode([
                    'mock_outcome' => 'success',
                    'verified_at' => now()->toAtomString(),
                    'amount' => (float) $booking['total_amount'],
                ])
            );

            BookingRepository::confirm(
                (int) $booking['id'],
                $breakdown['commission_rate'],
                $breakdown['commission_amount'],
                $breakdown['venue_net_amount']
            );

            return ['booking_id' => (int) $booking['id'], 'already_confirmed' => false];
        });

        if (! empty($result['expired'])) {
            throw new ApiException('BOOKING_EXPIRED', 'The booking hold expired before payment was verified.', 410);
        }

        $booking = BookingRepository::findById((int) $result['booking_id']);

        return [
            'payment' => PaymentRepository::find($paymentId),
            'booking' => $booking,
            'redirect_url' => $booking !== null ? '/bookings/'.$booking['reference'] : '/dashboard',
        ];
    }
}
