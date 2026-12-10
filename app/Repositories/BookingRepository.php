<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class BookingRepository
{
    public static function expireHolds(): void
    {
        $pdo = Database::pdo();

        $pdo->beginTransaction();

        try {
            $pdo->exec(
                'DELETE bs FROM booking_slots bs
                 INNER JOIN bookings b ON b.id = bs.booking_id
                 WHERE b.status = \'pending\' AND b.expires_at IS NOT NULL AND b.expires_at < NOW()'
            );

            $pdo->exec(
                'UPDATE payments p
                 INNER JOIN bookings b ON b.id = p.booking_id
                 SET p.status = \'failed\'
                 WHERE b.status = \'pending\' AND b.expires_at IS NOT NULL AND b.expires_at < NOW()
                   AND p.status = \'initiated\''
            );

            $pdo->exec(
                'UPDATE bookings
                 SET status = \'expired\'
                 WHERE status = \'pending\' AND expires_at IS NOT NULL AND expires_at < NOW()'
            );

            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }

    public static function findByReference(string $reference): ?array
    {
        $statement = Database::pdo()->prepare(self::baseQuery() . ' WHERE b.reference = ? LIMIT 1');
        $statement->execute([$reference]);
        $booking = $statement->fetch();

        return $booking === false ? null : self::hydrate($booking);
    }

    public static function findById(int $id): ?array
    {
        $statement = Database::pdo()->prepare(self::baseQuery() . ' WHERE b.id = ? LIMIT 1');
        $statement->execute([$id]);
        $booking = $statement->fetch();

        return $booking === false ? null : self::hydrate($booking);
    }

    public static function create(array $data): int
    {
        $statement = Database::pdo()->prepare(
            'INSERT INTO bookings
                (reference, customer_id, venue_id, court_id, booking_date, start_time, end_time,
                 duration_minutes, hourly_rate, subtotal, total_amount, status, expires_at, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $data['reference'],
            (int) $data['customer_id'],
            (int) $data['venue_id'],
            (int) $data['court_id'],
            $data['booking_date'],
            $data['start_time'],
            $data['end_time'],
            (int) $data['duration_minutes'],
            (float) $data['hourly_rate'],
            (float) $data['subtotal'],
            (float) $data['total_amount'],
            $data['status'] ?? 'pending',
            $data['expires_at'] ?? null,
            $data['notes'] ?? null,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    /**
     * @param string[] $slotStarts Times in H:i format.
     */
    public static function insertSlots(int $bookingId, int $courtId, string $date, array $slotStarts): void
    {
        $statement = Database::pdo()->prepare(
            'INSERT INTO booking_slots (court_id, booking_date, slot_start, booking_id) VALUES (?, ?, ?, ?)'
        );

        foreach ($slotStarts as $slotStart) {
            $statement->execute([$courtId, $date, $slotStart, $bookingId]);
        }
    }

    public static function deleteSlots(int $bookingId): void
    {
        $statement = Database::pdo()->prepare('DELETE FROM booking_slots WHERE booking_id = ?');
        $statement->execute([$bookingId]);
    }

    public static function bookedSlotStarts(int $courtId, string $date): array
    {
        $statement = Database::pdo()->prepare(
            'SELECT slot_start FROM booking_slots WHERE court_id = ? AND booking_date = ?'
        );
        $statement->execute([$courtId, $date]);

        return array_map('strval', array_column($statement->fetchAll(), 'slot_start'));
    }

    /**
     * @param string[] $slotStarts
     * @return string[] Conflicting slots.
     */
    public static function conflictingSlots(int $courtId, string $date, array $slotStarts): array
    {
        if ($slotStarts === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($slotStarts), '?'));
        $statement = Database::pdo()->prepare(
            "SELECT slot_start FROM booking_slots
             WHERE court_id = ? AND booking_date = ? AND slot_start IN ({$placeholders})"
        );
        $statement->execute(array_merge([$courtId, $date], $slotStarts));

        return array_map('strval', array_column($statement->fetchAll(), 'slot_start'));
    }

    public static function confirm(int $bookingId, float $commissionRate, float $commissionAmount, float $venueNet): void
    {
        $statement = Database::pdo()->prepare(
            'UPDATE bookings
             SET status = \'confirmed\', commission_rate = ?, commission_amount = ?,
                 venue_net_amount = ?, commission_status = \'earned\', expires_at = NULL
             WHERE id = ?'
        );
        $statement->execute([$commissionRate, $commissionAmount, $venueNet, $bookingId]);
    }

    public static function setStatus(int $bookingId, string $status, bool $cancelled = false): void
    {
        $statement = Database::pdo()->prepare(
            'UPDATE bookings SET status = ?, cancelled_at = ' . ($cancelled ? 'NOW()' : 'cancelled_at') . ' WHERE id = ?'
        );
        $statement->execute([$status, $bookingId]);
    }

    public static function reverseCommission(int $bookingId): void
    {
        $statement = Database::pdo()->prepare(
            'UPDATE bookings SET commission_status = \'reversed\' WHERE id = ? AND commission_amount > 0'
        );
        $statement->execute([$bookingId]);
    }

    public static function forCustomer(int $customerId): array
    {
        $statement = Database::pdo()->prepare(
            self::baseQuery() . ' WHERE b.customer_id = ? ORDER BY b.booking_date DESC, b.start_time DESC'
        );
        $statement->execute([$customerId]);

        return array_map([self::class, 'hydrate'], $statement->fetchAll());
    }

    public static function forOwner(int $ownerId, int $limit = 100, string $status = ''): array
    {
        $sql = self::baseQuery() . ' WHERE b.venue_id IN (SELECT id FROM venues WHERE owner_id = ?)';
        $params = [$ownerId];

        if ($status !== '') {
            $sql .= ' AND b.status = ?';
            $params[] = $status;
        }

        $sql .= ' ORDER BY b.booking_date DESC, b.start_time DESC LIMIT ' . max(1, min($limit, 500));

        $statement = Database::pdo()->prepare($sql);
        $statement->execute($params);

        return array_map([self::class, 'hydrate'], $statement->fetchAll());
    }

    public static function recentAll(int $limit = 12): array
    {
        $limit = max(1, min($limit, 50));
        $statement = Database::pdo()->query(
            self::baseQuery() . ' ORDER BY b.created_at DESC LIMIT ' . $limit
        );

        return array_map([self::class, 'hydrate'], $statement->fetchAll());
    }

    public static function customerStats(int $customerId): array
    {
        $statement = Database::pdo()->prepare(
            'SELECT COUNT(*) AS total_bookings,
                    SUM(status = \'confirmed\' AND booking_date >= CURDATE()) AS upcoming_bookings,
                    SUM(status = \'completed\') AS completed_bookings,
                    SUM(status = \'pending\') AS pending_bookings,
                    COALESCE(SUM(CASE WHEN status IN (\'confirmed\', \'completed\') THEN total_amount ELSE 0 END), 0) AS total_spent
             FROM bookings
             WHERE customer_id = ?'
        );
        $statement->execute([$customerId]);
        $row = $statement->fetch() ?: [];

        return [
            'total_bookings' => (int) ($row['total_bookings'] ?? 0),
            'upcoming_bookings' => (int) ($row['upcoming_bookings'] ?? 0),
            'completed_bookings' => (int) ($row['completed_bookings'] ?? 0),
            'pending_bookings' => (int) ($row['pending_bookings'] ?? 0),
            'total_spent' => (float) ($row['total_spent'] ?? 0),
        ];
    }

    public static function ownerStats(int $ownerId): array
    {
        $statement = Database::pdo()->prepare(
            'SELECT COUNT(*) AS total_bookings,
                    SUM(b.status = \'confirmed\' AND b.booking_date >= CURDATE()) AS upcoming_bookings,
                    SUM(b.status = \'pending\') AS pending_bookings,
                    SUM(b.status = \'completed\') AS completed_bookings,
                    COALESCE(SUM(CASE WHEN b.status IN (\'confirmed\', \'completed\') THEN b.total_amount ELSE 0 END), 0) AS gross_value,
                    COALESCE(SUM(CASE WHEN b.commission_status = \'earned\' THEN b.commission_amount ELSE 0 END), 0) AS commission_earned,
                    COALESCE(SUM(CASE WHEN b.commission_status = \'earned\' THEN b.venue_net_amount ELSE 0 END), 0) AS net_earnings
             FROM bookings b
             INNER JOIN venues v ON v.id = b.venue_id
             WHERE v.owner_id = ?'
        );
        $statement->execute([$ownerId]);
        $row = $statement->fetch() ?: [];

        return [
            'total_bookings' => (int) ($row['total_bookings'] ?? 0),
            'upcoming_bookings' => (int) ($row['upcoming_bookings'] ?? 0),
            'pending_bookings' => (int) ($row['pending_bookings'] ?? 0),
            'completed_bookings' => (int) ($row['completed_bookings'] ?? 0),
            'gross_value' => (float) ($row['gross_value'] ?? 0),
            'commission_earned' => (float) ($row['commission_earned'] ?? 0),
            'net_earnings' => (float) ($row['net_earnings'] ?? 0),
        ];
    }

    public static function adminStats(): array
    {
        $bookings = Database::pdo()->query(
            'SELECT COUNT(*) AS total_bookings,
                    SUM(status = \'confirmed\') AS confirmed_bookings,
                    SUM(status = \'pending\') AS pending_bookings,
                    COALESCE(SUM(CASE WHEN status IN (\'confirmed\', \'completed\') THEN total_amount ELSE 0 END), 0) AS gross_value,
                    COALESCE(SUM(CASE WHEN commission_status = \'earned\' THEN commission_amount ELSE 0 END), 0) AS commission_earned,
                    COALESCE(SUM(CASE WHEN commission_status = \'earned\' THEN venue_net_amount ELSE 0 END), 0) AS venue_net,
                    COALESCE(SUM(CASE WHEN commission_status = \'earned\' AND created_at >= DATE_FORMAT(NOW(), \'%Y-%m-01\') THEN commission_amount ELSE 0 END), 0) AS commission_this_month
             FROM bookings'
        )->fetch() ?: [];

        return [
            'total_bookings' => (int) ($bookings['total_bookings'] ?? 0),
            'confirmed_bookings' => (int) ($bookings['confirmed_bookings'] ?? 0),
            'pending_bookings' => (int) ($bookings['pending_bookings'] ?? 0),
            'gross_value' => (float) ($bookings['gross_value'] ?? 0),
            'commission_earned' => (float) ($bookings['commission_earned'] ?? 0),
            'venue_net' => (float) ($bookings['venue_net'] ?? 0),
            'commission_this_month' => (float) ($bookings['commission_this_month'] ?? 0),
        ];
    }

    public static function venuePerformance(): array
    {
        $statement = Database::pdo()->query(
            'SELECT v.id, v.name, v.city, v.approval_status,
                    COUNT(b.id) AS booking_count,
                    COALESCE(SUM(CASE WHEN b.status IN (\'confirmed\', \'completed\') THEN b.total_amount ELSE 0 END), 0) AS gross_value,
                    COALESCE(SUM(CASE WHEN b.commission_status = \'earned\' THEN b.commission_amount ELSE 0 END), 0) AS commission
             FROM venues v
             LEFT JOIN bookings b ON b.venue_id = v.id
             GROUP BY v.id, v.name, v.city, v.approval_status
             ORDER BY gross_value DESC, booking_count DESC
             LIMIT 10'
        );

        return array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            $row['booking_count'] = (int) $row['booking_count'];
            $row['gross_value'] = (float) $row['gross_value'];
            $row['commission'] = (float) $row['commission'];

            return $row;
        }, $statement->fetchAll());
    }

    private static function baseQuery(): string
    {
        return 'SELECT b.*, c.name AS court_name, c.court_type,
                       v.name AS venue_name, v.slug AS venue_slug, v.address AS venue_address,
                       v.city AS venue_city, v.phone AS venue_phone, v.owner_id,
                       v.commission_rate AS venue_commission_rate,
                       u.first_name AS customer_first_name, u.last_name AS customer_last_name,
                       u.email AS customer_email, u.phone AS customer_phone,
                       (SELECT p.status FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS latest_payment_status,
                       (SELECT p.gateway FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS latest_payment_gateway,
                       (SELECT p.id FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS latest_payment_id
                FROM bookings b
                INNER JOIN courts c ON c.id = b.court_id
                INNER JOIN venues v ON v.id = b.venue_id
                INNER JOIN users u ON u.id = b.customer_id';
    }

    private static function hydrate(array $booking): array
    {
        foreach (['id', 'customer_id', 'venue_id', 'court_id', 'owner_id', 'duration_minutes'] as $field) {
            if (isset($booking[$field])) {
                $booking[$field] = (int) $booking[$field];
            }
        }

        foreach (['hourly_rate', 'subtotal', 'total_amount', 'commission_rate', 'commission_amount',
                  'venue_net_amount', 'venue_commission_rate'] as $field) {
            if (array_key_exists($field, $booking) && $booking[$field] !== null) {
                $booking[$field] = (float) $booking[$field];
            }
        }

        if (isset($booking['latest_payment_id'])) {
            $booking['latest_payment_id'] = $booking['latest_payment_id'] !== null
                ? (int) $booking['latest_payment_id']
                : null;
        }

        $booking['customer_name'] = trim(
            ($booking['customer_first_name'] ?? '') . ' ' . ($booking['customer_last_name'] ?? '')
        );

        $booking['can_cancel'] = in_array($booking['status'], ['pending', 'confirmed'], true)
            && strtotime($booking['booking_date'] . ' ' . $booking['start_time']) > time();

        return $booking;
    }
}
