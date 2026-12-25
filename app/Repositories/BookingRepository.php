<?php

declare(strict_types=1);

namespace App\Repositories;

use Illuminate\Support\Facades\DB;

final class BookingRepository
{
    public static function expireHolds(): void
    {
        DB::transaction(static function (): void {
            DB::delete(
                'DELETE bs FROM booking_slots bs
                 INNER JOIN bookings b ON b.id = bs.booking_id
                 WHERE b.status = \'pending\' AND b.expires_at IS NOT NULL AND b.expires_at < NOW()'
            );

            DB::update(
                'UPDATE payments p
                 INNER JOIN bookings b ON b.id = p.booking_id
                 SET p.status = \'failed\'
                 WHERE b.status = \'pending\' AND b.expires_at IS NOT NULL AND b.expires_at < NOW()
                   AND p.status = \'initiated\''
            );

            DB::update(
                'UPDATE bookings
                 SET status = \'expired\'
                 WHERE status = \'pending\' AND expires_at IS NOT NULL AND expires_at < NOW()'
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(array $data): int
    {
        return (int) DB::table('bookings')->insertGetId([
            'reference' => (string) $data['reference'],
            'customer_id' => (int) $data['customer_id'],
            'venue_id' => (int) $data['venue_id'],
            'court_id' => (int) $data['court_id'],
            'booking_date' => (string) $data['booking_date'],
            'start_time' => (string) $data['start_time'],
            'end_time' => (string) $data['end_time'],
            'duration_minutes' => (int) $data['duration_minutes'],
            'hourly_rate' => (float) $data['hourly_rate'],
            'subtotal' => (float) $data['subtotal'],
            'total_amount' => (float) $data['total_amount'],
            'status' => (string) ($data['status'] ?? 'pending'),
            'commission_rate' => (float) ($data['commission_rate'] ?? 0),
            'commission_amount' => (float) ($data['commission_amount'] ?? 0),
            'venue_net_amount' => (float) ($data['venue_net_amount'] ?? 0),
            'commission_status' => (string) ($data['commission_status'] ?? 'pending'),
            'expires_at' => $data['expires_at'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function findById(int $id): ?array
    {
        return self::findWhere('id', $id);
    }

    public static function findByReference(string $reference): ?array
    {
        return self::findWhere('reference', $reference);
    }

    /**
     * @param  array<int, string>  $slotStarts
     */
    public static function insertSlots(int $bookingId, int $courtId, string $date, array $slotStarts): void
    {
        $rows = array_map(static fn (string $slotStart): array => [
            'court_id' => $courtId,
            'booking_date' => $date,
            'slot_start' => $slotStart,
            'booking_id' => $bookingId,
        ], $slotStarts);

        DB::table('booking_slots')->insert($rows);
    }

    public static function deleteSlots(int $bookingId): void
    {
        DB::table('booking_slots')->where('booking_id', $bookingId)->delete();
    }

    /**
     * @return array<int, string>
     */
    public static function bookedSlotStarts(int $courtId, string $date): array
    {
        $rows = DB::select(
            'SELECT slot_start FROM booking_slots WHERE court_id = ? AND booking_date = ?',
            [$courtId, $date]
        );

        // MariaDB returns TIME columns as HH:MM:SS; availability keys use HH:MM.
        return array_map(
            static fn (object $row): string => substr((string) $row->slot_start, 0, 5),
            $rows
        );
    }

    /**
     * @param  array<int, string>  $slotStarts
     * @return array<int, string> Conflicting slots.
     */
    public static function conflictingSlots(int $courtId, string $date, array $slotStarts): array
    {
        if ($slotStarts === []) {
            return [];
        }

        $rows = DB::table('booking_slots')
            ->select('slot_start')
            ->where('court_id', $courtId)
            ->where('booking_date', $date)
            ->whereIn('slot_start', $slotStarts)
            ->get();

        return $rows->pluck('slot_start')->map(static fn ($value): string => (string) $value)->all();
    }

    public static function confirm(int $bookingId, float $commissionRate, float $commissionAmount, float $venueNet): void
    {
        DB::table('bookings')->where('id', $bookingId)->update([
            'status' => 'confirmed',
            'commission_rate' => $commissionRate,
            'commission_amount' => $commissionAmount,
            'venue_net_amount' => $venueNet,
            'commission_status' => 'earned',
            'expires_at' => null,
            'updated_at' => now(),
        ]);
    }

    public static function setStatus(int $bookingId, string $status, bool $cancelled = false): void
    {
        $values = ['status' => $status, 'updated_at' => now()];

        if ($cancelled) {
            $values['cancelled_at'] = now();
        }

        DB::table('bookings')->where('id', $bookingId)->update($values);
    }

    public static function reverseCommission(int $bookingId): void
    {
        DB::table('bookings')
            ->where('id', $bookingId)
            ->where('commission_amount', '>', 0)
            ->update(['commission_status' => 'reversed', 'updated_at' => now()]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forCustomer(int $customerId): array
    {
        $rows = DB::select(
            self::baseQuery().' WHERE b.customer_id = ? ORDER BY b.booking_date DESC, b.start_time DESC',
            [$customerId]
        );

        return array_map(static fn (object $row): array => self::hydrate((array) $row), $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forOwner(int $ownerId, int $limit = 100, string $status = ''): array
    {
        $sql = self::baseQuery().' WHERE b.venue_id IN (SELECT id FROM venues WHERE owner_id = ?)';
        $params = [$ownerId];

        if ($status !== '') {
            $sql .= ' AND b.status = ?';
            $params[] = $status;
        }

        $sql .= ' ORDER BY b.booking_date DESC, b.start_time DESC LIMIT '.max(1, min($limit, 500));

        $rows = DB::select($sql, $params);

        return array_map(static fn (object $row): array => self::hydrate((array) $row), $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function recentAll(int $limit = 12): array
    {
        $limit = max(1, min($limit, 50));

        $rows = DB::select(self::baseQuery().' ORDER BY b.created_at DESC LIMIT '.$limit);

        return array_map(static fn (object $row): array => self::hydrate((array) $row), $rows);
    }

    /**
     * @return array<string, int|float>
     */
    public static function customerStats(int $customerId): array
    {
        $row = (array) (DB::selectOne(
            'SELECT COUNT(*) AS total_bookings,
                    SUM(status = \'confirmed\' AND booking_date >= CURDATE()) AS upcoming_bookings,
                    SUM(status = \'completed\') AS completed_bookings,
                    SUM(status = \'pending\') AS pending_bookings,
                    COALESCE(SUM(CASE WHEN status IN (\'confirmed\', \'completed\') THEN total_amount ELSE 0 END), 0) AS total_spent
             FROM bookings
             WHERE customer_id = ?',
            [$customerId]
        ) ?? []);

        return [
            'total_bookings' => (int) ($row['total_bookings'] ?? 0),
            'upcoming_bookings' => (int) ($row['upcoming_bookings'] ?? 0),
            'completed_bookings' => (int) ($row['completed_bookings'] ?? 0),
            'pending_bookings' => (int) ($row['pending_bookings'] ?? 0),
            'total_spent' => (float) ($row['total_spent'] ?? 0),
        ];
    }

    /**
     * @return array<string, int|float>
     */
    public static function ownerStats(int $ownerId): array
    {
        $row = (array) (DB::selectOne(
            'SELECT COUNT(*) AS total_bookings,
                    SUM(b.status = \'confirmed\' AND b.booking_date >= CURDATE()) AS upcoming_bookings,
                    SUM(b.status = \'pending\') AS pending_bookings,
                    SUM(b.status = \'completed\') AS completed_bookings,
                    COALESCE(SUM(CASE WHEN b.status IN (\'confirmed\', \'completed\') THEN b.total_amount ELSE 0 END), 0) AS gross_value,
                    COALESCE(SUM(CASE WHEN b.commission_status = \'earned\' THEN b.commission_amount ELSE 0 END), 0) AS commission_earned,
                    COALESCE(SUM(CASE WHEN b.commission_status = \'earned\' THEN b.venue_net_amount ELSE 0 END), 0) AS net_earnings
             FROM bookings b
             INNER JOIN venues v ON v.id = b.venue_id
             WHERE v.owner_id = ?',
            [$ownerId]
        ) ?? []);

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

    /**
     * @return array<string, int|float>
     */
    public static function adminStats(): array
    {
        $bookings = (array) (DB::selectOne(
            'SELECT COUNT(*) AS total_bookings,
                    SUM(status = \'confirmed\') AS confirmed_bookings,
                    SUM(status = \'pending\') AS pending_bookings,
                    COALESCE(SUM(CASE WHEN status IN (\'confirmed\', \'completed\') THEN total_amount ELSE 0 END), 0) AS gross_value,
                    COALESCE(SUM(CASE WHEN commission_status = \'earned\' THEN commission_amount ELSE 0 END), 0) AS commission_earned,
                    COALESCE(SUM(CASE WHEN commission_status = \'earned\' THEN venue_net_amount ELSE 0 END), 0) AS venue_net,
                    COALESCE(SUM(CASE WHEN commission_status = \'earned\' AND created_at >= DATE_FORMAT(NOW(), \'%Y-%m-01\') THEN commission_amount ELSE 0 END), 0) AS commission_this_month
             FROM bookings'
        ) ?? []);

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

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function venuePerformance(): array
    {
        $rows = DB::select(
            'SELECT v.id, v.name, v.city, v.approval_status, v.commission_rate,
                    COUNT(b.id) AS booking_count,
                    COALESCE(SUM(CASE WHEN b.status IN (\'confirmed\', \'completed\') THEN b.total_amount ELSE 0 END), 0) AS gross_value,
                    COALESCE(SUM(CASE WHEN b.commission_status = \'earned\' THEN b.commission_amount ELSE 0 END), 0) AS commission
             FROM venues v
             LEFT JOIN bookings b ON b.venue_id = v.id
             GROUP BY v.id, v.name, v.city, v.approval_status, v.commission_rate
             ORDER BY gross_value DESC, booking_count DESC
             LIMIT 10'
        );

        return array_map(static function (object $row): array {
            $row = (array) $row;
            $row['id'] = (int) $row['id'];
            $row['booking_count'] = (int) $row['booking_count'];
            $row['gross_value'] = (float) $row['gross_value'];
            $row['commission'] = (float) $row['commission'];
            $row['commission_rate'] = $row['commission_rate'] !== null ? (float) $row['commission_rate'] : null;

            return $row;
        }, $rows);
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function findWhere(string $column, mixed $value): ?array
    {
        $row = DB::selectOne(self::baseQuery().' WHERE b.'.$column.' = ? LIMIT 1', [$value]);

        return $row === null ? null : self::hydrate((array) $row);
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

    /**
     * @param  array<string, mixed>  $booking
     * @return array<string, mixed>
     */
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
            ($booking['customer_first_name'] ?? '').' '.($booking['customer_last_name'] ?? '')
        );

        $booking['can_cancel'] = in_array($booking['status'], ['pending', 'confirmed'], true)
            && strtotime($booking['booking_date'].' '.$booking['start_time']) > time();

        return $booking;
    }
}
