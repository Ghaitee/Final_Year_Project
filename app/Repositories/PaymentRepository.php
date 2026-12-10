<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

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
        $statement = Database::pdo()->prepare(
            'INSERT INTO payments (booking_id, gateway, amount, status, provider_reference, provider_payload, verified_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $bookingId,
            $gateway,
            $amount,
            $status,
            $providerReference,
            $payload,
            $status === 'success' ? date('Y-m-d H:i:s') : null,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::pdo()->prepare(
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
             LIMIT 1'
        );
        $statement->execute([$id]);
        $payment = $statement->fetch();

        return $payment === false ? null : self::hydrate($payment);
    }

    public static function forBooking(int $bookingId): array
    {
        $statement = Database::pdo()->prepare(
            'SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC'
        );
        $statement->execute([$bookingId]);

        return array_map([self::class, 'hydrate'], $statement->fetchAll());
    }

    public static function updateStatus(
        int $id,
        string $status,
        ?string $providerReference = null,
        ?string $payload = null
    ): void {
        $statement = Database::pdo()->prepare(
            'UPDATE payments
             SET status = ?, provider_reference = COALESCE(?, provider_reference),
                 provider_payload = COALESCE(?, provider_payload),
                 verified_at = CASE WHEN ? = \'success\' THEN NOW() ELSE verified_at END
             WHERE id = ?'
        );
        $statement->execute([$status, $providerReference, $payload, $status, $id]);
    }

    public static function latestForBooking(int $bookingId): ?array
    {
        $statement = Database::pdo()->prepare(
            'SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC LIMIT 1'
        );
        $statement->execute([$bookingId]);
        $payment = $statement->fetch();

        return $payment === false ? null : self::hydrate($payment);
    }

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
