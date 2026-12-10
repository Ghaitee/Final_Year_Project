<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\ApiException;
use App\Core\Database;
use App\Core\Validator;
use App\Repositories\BookingRepository;
use App\Repositories\CourtRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\VenueRepository;
use DateTimeImmutable;
use PDOException;

final class BookingService
{
    public static function availability(int $courtId, string $date): array
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            throw new ApiException('VALIDATION_ERROR', 'Choose a valid date.', 422, ['date' => ['Date must use YYYY-MM-DD.']]);
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new ApiException('VALIDATION_ERROR', 'Choose a valid date.', 422, ['date' => ['Date is invalid.']]);
        }

        $today = new DateTimeImmutable('today');
        $maxDate = $today->modify('+' . (int) config('booking.max_advance_days', 60) . ' days');

        if ($parsed < $today) {
            throw new ApiException('DATE_IN_PAST', 'Availability cannot be checked for a past date.', 422);
        }

        if ($parsed > $maxDate) {
            throw new ApiException(
                'DATE_TOO_FAR',
                'Bookings can be made up to ' . config('booking.max_advance_days', 60) . ' days in advance.',
                422
            );
        }

        BookingRepository::expireHolds();

        $court = CourtRepository::find($courtId);

        if ($court === null || $court['venue_approval_status'] !== 'approved') {
            throw new ApiException('COURT_NOT_FOUND', 'This court could not be found.', 404);
        }

        if ($court['status'] !== 'active') {
            throw new ApiException('COURT_UNAVAILABLE', 'This court is currently unavailable for booking.', 409);
        }

        $hours = VenueRepository::hoursForDate((int) $court['venue_id'], $date);
        $slotMinutes = (int) config('booking.slot_minutes', 30);
        $held = array_fill_keys(BookingRepository::bookedSlotStarts($courtId, $date), true);
        $rules = CourtRepository::pricingRules($courtId, $date);
        $nowMinutes = $date === date('Y-m-d') ? ((int) date('G') * 60 + (int) date('i')) : null;
        $slots = [];

        if ($hours !== null && !$hours['is_closed']) {
            $openMinutes = self::toMinutes((string) $hours['opens_at']);
            $closeMinutes = self::toMinutes((string) $hours['closes_at']);

            for ($start = $openMinutes; $start + $slotMinutes <= $closeMinutes; $start += $slotMinutes) {
                $startTime = self::toTime($start);
                $endTime = self::toTime($start + $slotMinutes);
                $rule = self::ruleForSlot($rules, $startTime);
                $isPast = $nowMinutes !== null && $start <= $nowMinutes;
                $isHeld = isset($held[$startTime]);
                $reason = null;

                if ($isHeld) {
                    $reason = 'booked';
                } elseif ($isPast) {
                    $reason = 'past';
                } elseif ($rule === null) {
                    $reason = 'no_price';
                }

                $slots[] = [
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'price' => $rule !== null ? round((float) $rule['hourly_rate'] / 2, 2) : null,
                    'available' => $reason === null,
                    'reason' => $reason,
                ];
            }
        }

        return [
            'venue' => [
                'id' => (int) $court['venue_id'],
                'name' => $court['venue_name'],
                'slug' => $court['venue_slug'],
            ],
            'court' => [
                'id' => (int) $court['id'],
                'name' => $court['name'],
                'court_type' => $court['court_type'],
            ],
            'date' => $date,
            'day_name' => day_name((int) date('w', strtotime($date))),
            'is_closed' => $hours === null || (bool) $hours['is_closed'],
            'hours' => $hours !== null ? [
                'opens_at' => $hours['opens_at'],
                'closes_at' => $hours['closes_at'],
            ] : null,
            'slot_minutes' => $slotMinutes,
            'currency' => 'NPR',
            'slots' => $slots,
            'pricing_rules' => $rules,
        ];
    }

    public static function create(array $user, array $data): array
    {
        $errors = Validator::validate($data, [
            'court_id' => 'required|integer',
            'booking_date' => 'required|date',
            'start_time' => 'required|time',
            'duration_minutes' => 'required|integer|in:' . implode(',', config('booking.durations', [30, 60, 90, 120, 150, 180])),
            'notes' => 'max:500',
        ]);

        if ($errors !== []) {
            throw new ApiException('VALIDATION_ERROR', 'Some booking details are invalid.', 422, $errors);
        }

        $courtId = (int) $data['court_id'];
        $date = (string) $data['booking_date'];
        $startTime = substr((string) $data['start_time'], 0, 5);
        $duration = (int) $data['duration_minutes'];
        $court = CourtRepository::find($courtId);

        if ($court === null || $court['venue_approval_status'] !== 'approved') {
            throw new ApiException('COURT_NOT_FOUND', 'This court could not be found.', 404);
        }

        if ($court['status'] !== 'active') {
            throw new ApiException('COURT_UNAVAILABLE', 'This court is currently unavailable for booking.', 409);
        }

        if ($duration % 30 !== 0) {
            throw new ApiException('VALIDATION_ERROR', 'Bookings must be in 30-minute blocks.', 422);
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new ApiException('VALIDATION_ERROR', 'Choose a valid booking date.', 422);
        }

        $today = new DateTimeImmutable('today');
        $maxDate = $today->modify('+' . (int) config('booking.max_advance_days', 60) . ' days');

        if ($parsed < $today || $parsed > $maxDate) {
            throw new ApiException(
                'DATE_OUT_OF_RANGE',
                'Bookings can be made from today up to ' . config('booking.max_advance_days', 60) . ' days ahead.',
                422
            );
        }

        $startMinutes = self::toMinutes($startTime);

        if ($startMinutes % (int) config('booking.slot_minutes', 30) !== 0) {
            throw new ApiException('INVALID_SLOT', 'Choose a slot on a 30-minute boundary.', 422);
        }

        $endMinutes = $startMinutes + $duration;
        $endTime = self::toTime($endMinutes);
        $hours = VenueRepository::hoursForDate((int) $court['venue_id'], $date);

        if ($hours === null || $hours['is_closed']) {
            throw new ApiException('VENUE_CLOSED', 'The venue is closed on the selected date.', 409);
        }

        if ($startMinutes < self::toMinutes((string) $hours['opens_at'])
            || $endMinutes > self::toMinutes((string) $hours['closes_at'])) {
            throw new ApiException(
                'OUTSIDE_HOURS',
                'The selected time is outside the venue opening hours.',
                422
            );
        }

        if ($date === date('Y-m-d') && $startMinutes <= ((int) date('G') * 60 + (int) date('i'))) {
            throw new ApiException('SLOT_IN_PAST', 'That time has already passed. Choose a later slot.', 422);
        }

        $rules = CourtRepository::pricingRules($courtId, $date);
        $slotStarts = [];
        $slotPrices = [];

        for ($minute = $startMinutes; $minute < $endMinutes; $minute += (int) config('booking.slot_minutes', 30)) {
            $slotStart = self::toTime($minute);
            $rule = self::ruleForSlot($rules, $slotStart);

            if ($rule === null) {
                throw new ApiException(
                    'PRICE_NOT_CONFIGURED',
                    'The venue has not configured a price for ' . format_time($slotStart) . '.',
                    409
                );
            }

            $slotStarts[] = $slotStart;
            $slotPrices[] = round((float) $rule['hourly_rate'] / 2, 2);
        }

        $total = round(array_sum($slotPrices), 2);
        $firstRule = self::ruleForSlot($rules, $slotStarts[0]);
        $hourlyRate = $firstRule !== null ? (float) $firstRule['hourly_rate'] : round($total * 60 / $duration, 2);
        $expiresAt = date('Y-m-d H:i:s', time() + ((int) config('booking.hold_minutes', 15) * 60));

        BookingRepository::expireHolds();

        $reference = self::reference();

        try {
            Database::transaction(static function () use (
                $user, $court, $date, $startTime, $endTime, $duration, $hourlyRate,
                $total, $expiresAt, $reference, $slotStarts, $data
            ): void {
                $lock = Database::pdo()->prepare('SELECT id FROM courts WHERE id = ? FOR UPDATE');
                $lock->execute([(int) $court['id']]);

                $conflicts = BookingRepository::conflictingSlots((int) $court['id'], $date, $slotStarts);

                if ($conflicts !== []) {
                    throw new ApiException(
                        'SLOT_UNAVAILABLE',
                        'One or more of those slots was just booked. Please choose another time.',
                        409,
                        ['conflicts' => $conflicts]
                    );
                }

                $bookingId = BookingRepository::create([
                    'reference' => $reference,
                    'customer_id' => (int) $user['id'],
                    'venue_id' => (int) $court['venue_id'],
                    'court_id' => (int) $court['id'],
                    'booking_date' => $date,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'duration_minutes' => $duration,
                    'hourly_rate' => $hourlyRate,
                    'subtotal' => $total,
                    'total_amount' => $total,
                    'status' => 'pending',
                    'expires_at' => $expiresAt,
                    'notes' => $data['notes'] ?? null,
                ]);

                BookingRepository::insertSlots($bookingId, (int) $court['id'], $date, $slotStarts);
            });
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new ApiException(
                    'SLOT_UNAVAILABLE',
                    'One or more of those slots was just booked. Please choose another time.',
                    409
                );
            }

            throw $exception;
        }

        $booking = BookingRepository::findByReference($reference);

        if ($booking === null) {
            throw new ApiException('BOOKING_FAILED', 'The booking could not be created.', 500);
        }

        return $booking;
    }

    public static function cancel(array $user, string $reference): array
    {
        $booking = BookingRepository::findByReference($reference);

        if ($booking === null) {
            throw new ApiException('BOOKING_NOT_FOUND', 'Booking not found.', 404);
        }

        $isCustomer = (int) $booking['customer_id'] === (int) $user['id'];
        $isOwner = (int) $booking['owner_id'] === (int) $user['id'];
        $isAdmin = $user['role'] === 'admin';

        if (!$isCustomer && !$isOwner && !$isAdmin) {
            throw new ApiException('FORBIDDEN', 'You cannot cancel this booking.', 403);
        }

        if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
            throw new ApiException('BOOKING_NOT_CANCELLABLE', 'This booking can no longer be cancelled.', 409);
        }

        if (!$booking['can_cancel']) {
            throw new ApiException('BOOKING_IN_PAST', 'Past bookings cannot be cancelled.', 409);
        }

        Database::transaction(static function () use ($booking): void {
            $lock = Database::pdo()->prepare('SELECT status FROM bookings WHERE id = ? FOR UPDATE');
            $lock->execute([(int) $booking['id']]);
            $status = $lock->fetchColumn();

            if (!in_array($status, ['pending', 'confirmed'], true)) {
                throw new ApiException('BOOKING_NOT_CANCELLABLE', 'This booking can no longer be cancelled.', 409);
            }

            BookingRepository::deleteSlots((int) $booking['id']);
            BookingRepository::setStatus((int) $booking['id'], 'cancelled', true);

            if ($status === 'confirmed') {
                BookingRepository::reverseCommission((int) $booking['id']);
            }
        });

        return BookingRepository::findByReference($reference) ?? $booking;
    }

    public static function ownerSetStatus(array $user, int $bookingId, string $status): array
    {
        $booking = BookingRepository::findById($bookingId);

        if ($booking === null) {
            throw new ApiException('BOOKING_NOT_FOUND', 'Booking not found.', 404);
        }

        if ($user['role'] !== 'admin' && (int) $booking['owner_id'] !== (int) $user['id']) {
            throw new ApiException('FORBIDDEN', 'You can only manage bookings for your own venues.', 403);
        }

        if ($status === 'completed') {
            if ($booking['status'] !== 'confirmed') {
                throw new ApiException('INVALID_STATUS', 'Only confirmed bookings can be marked completed.', 409);
            }

            BookingRepository::setStatus($bookingId, 'completed');

            return BookingRepository::findById($bookingId) ?? $booking;
        }

        if ($status === 'cancelled') {
            if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
                throw new ApiException('INVALID_STATUS', 'This booking cannot be cancelled.', 409);
            }

            Database::transaction(static function () use ($booking): void {
                BookingRepository::deleteSlots((int) $booking['id']);
                BookingRepository::setStatus((int) $booking['id'], 'cancelled', true);

                if ($booking['status'] === 'confirmed') {
                    BookingRepository::reverseCommission((int) $booking['id']);
                }
            });

            return BookingRepository::findById($bookingId) ?? $booking;
        }

        throw new ApiException('INVALID_STATUS', 'Unsupported booking status.', 422);
    }

    public static function paymentsFor(array $booking): array
    {
        return PaymentRepository::forBooking((int) $booking['id']);
    }

    private static function reference(): string
    {
        return 'FB-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    private static function toMinutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', substr($time, 0, 5)));

        return $hours * 60 + $minutes;
    }

    private static function toTime(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    private static function ruleForSlot(array $rules, string $slotStart): ?array
    {
        $value = self::toMinutes($slotStart);

        foreach ($rules as $rule) {
            if (self::toMinutes((string) $rule['start_time']) <= $value
                && self::toMinutes((string) $rule['end_time']) > $value) {
                return $rule;
            }
        }

        return null;
    }
}
