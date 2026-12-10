<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;

final class PaymentRepository
{
    public static function create(
        int $bookingId,
        string $gateway,
        float $amount,
        string $status = 'initiated',
        ?string $providerReference = null,
        ?string $payload = null
    ): int {
        $payment = Payment::create([
            'booking_id' => $bookingId,
            'gateway' => $gateway,
            'amount' => $amount,
            'status' => $status,
            'provider_reference' => $providerReference,
            'provider_payload' => $payload,
            'verified_at' => $status === 'success' ? now() : null,
        ]);

        return (int) $payment->id;
    }

    public static function find(int $id): ?array
    {
        $payment = DB::selectOne(
            'SELECT p.*, b.reference AS booking_reference, b.customer_id, b.venue_id,
                    b.status AS booking_status, b.booking_date, b.start_time, b.end_time,
                    b.total_amount AS booking_total, c.name AS court_name,
                    v.name AS venue_name, v.slug AS venue_slug, v.owner_id,
                    u.first_name AS customer_first_name, u.last_name AS customer_last_name
             FROM payments p
             INNER JOIN bookings b ON b.id = p.booking_id
             INNER JOIN courts c ON c.id = b.court_id
             INNER JOIN venues v ON v.id = b.venue_id
             INNER JOIN users u ON u.id = b.customer_id
             WHERE p.id = ?
             LIMIT 1',
            [$id]
        );

        return $payment === null ? null : self::hydrate((array) $payment);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forBooking(int $bookingId): array
    {
        $rows = DB::select('SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC', [$bookingId]);

        return array_map(static fn (object $row): array => self::hydrate((array) $row), $rows);
    }

    public static function updateStatus(
        int $id,
        string $status,
        ?string $providerReference = null,
        ?string $payload = null
    ): void {
        $values = ['status' => $status, 'updated_at' => now()];

        if ($providerReference !== null) {
            $values['provider_reference'] = $providerReference;
        }

        if ($payload !== null) {
            $values['provider_payload'] = $payload;
        }

        if ($status === 'success') {
            $values['verified_at'] = now();
        }

        DB::table('payments')->where('id', $id)->update($values);
    }

    public static function latestForBooking(int $bookingId): ?array
    {
        $payment = DB::selectOne('SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC LIMIT 1', [$bookingId]);

        return $payment === null ? null : self::hydrate((array) $payment);
    }

    /**
     * @param  array<string, mixed>  $payment
     * @return array<string, mixed>
     */
    private static function hydrate(array $payment): array
    {
        $payment['id'] = (int) $payment['id'];
        $payment['booking_id'] = (int) $payment['booking_id'];
        $payment['amount'] = (float) $payment['amount'];

        if (isset($payment['customer_id'])) {
            $payment['customer_id'] = (int) $payment['customer_id'];
        }

        if (isset($payment['owner_id'])) {
            $payment['owner_id'] = (int) $payment['owner_id'];
        }

        if (isset($payment['booking_total'])) {
            $payment['booking_total'] = (float) $payment['booking_total'];
        }

        return $payment;
    }
}
