<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Venue;
use Illuminate\Support\Facades\DB;

final class VenueRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function publicList(string $search = '', string $city = ''): array
    {
        $sql = 'SELECT v.*, u.first_name AS owner_first_name, u.last_name AS owner_last_name,
                       (SELECT COUNT(*) FROM courts c
                        WHERE c.venue_id = v.id AND c.status = \'active\') AS court_count,
                       (SELECT MIN(pr.hourly_rate)
                        FROM pricing_rules pr
                        INNER JOIN courts c2 ON c2.id = pr.court_id
                        WHERE c2.venue_id = v.id AND c2.status = \'active\' AND pr.is_active = 1) AS min_price
                FROM venues v
                INNER JOIN users u ON u.id = v.owner_id
                WHERE v.approval_status = \'approved\'';

        $params = [];

        if ($search !== '') {
            $sql .= ' AND (v.name LIKE ? OR v.city LIKE ? OR v.address LIKE ? OR v.description LIKE ?)';
            $like = '%'.$search.'%';
            array_push($params, $like, $like, $like, $like);
        }

        if ($city !== '') {
            $sql .= ' AND v.city = ?';
            $params[] = $city;
        }

        $sql .= ' ORDER BY (SELECT COUNT(*) FROM bookings b
                            WHERE b.venue_id = v.id AND b.status IN (\'confirmed\', \'completed\')) DESC,
                           v.name ASC';

        $rows = DB::select($sql, $params);

        return array_map(static fn (object $row): array => self::hydrate((array) $row), $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function featured(int $limit = 3): array
    {
        $limit = max(1, min($limit, 12));

        $rows = DB::select(
            'SELECT v.*, u.first_name AS owner_first_name, u.last_name AS owner_last_name,
                    (SELECT COUNT(*) FROM courts c
                     WHERE c.venue_id = v.id AND c.status = \'active\') AS court_count,
                    (SELECT MIN(pr.hourly_rate)
                     FROM pricing_rules pr
                     INNER JOIN courts c2 ON c2.id = pr.court_id
                     WHERE c2.venue_id = v.id AND c2.status = \'active\' AND pr.is_active = 1) AS min_price
             FROM venues v
             INNER JOIN users u ON u.id = v.owner_id
             WHERE v.approval_status = \'approved\'
             ORDER BY (SELECT COUNT(*) FROM bookings b
                       WHERE b.venue_id = v.id AND b.status IN (\'confirmed\', \'completed\')) DESC,
                      v.name ASC
             LIMIT '.$limit
        );

        return array_map(static fn (object $row): array => self::hydrate((array) $row), $rows);
    }

    public static function findApprovedBySlug(string $slug): ?array
    {
        $venue = DB::selectOne(
            'SELECT v.*, u.first_name AS owner_first_name, u.last_name AS owner_last_name, u.email AS owner_email
             FROM venues v
             INNER JOIN users u ON u.id = v.owner_id
             WHERE v.slug = ? AND v.approval_status = \'approved\'
             LIMIT 1',
            [$slug]
        );

        return $venue === null ? null : self::hydrate((array) $venue);
    }

    public static function findById(int $id): ?array
    {
        $venue = DB::selectOne(
            'SELECT v.*, u.first_name AS owner_first_name, u.last_name AS owner_last_name, u.email AS owner_email
             FROM venues v
             INNER JOIN users u ON u.id = v.owner_id
             WHERE v.id = ?
             LIMIT 1',
            [$id]
        );

        return $venue === null ? null : self::hydrate((array) $venue);
    }

    /**
     * @param  array<string, mixed>  $venue
     * @return array<string, mixed>
     */
    public static function details(array $venue): array
    {
        $courts = CourtRepository::forVenue((int) $venue['id']);
        $hours = self::operatingHours((int) $venue['id']);
        $minPrice = null;

        foreach ($courts as &$court) {
            $rules = CourtRepository::pricingRules((int) $court['id']);

            foreach ($rules as $rule) {
                if ($minPrice === null || $rule['hourly_rate'] < $minPrice) {
                    $minPrice = $rule['hourly_rate'];
                }
            }

            $court['pricing_rules'] = $rules;
        }
        unset($court);

        $venue['courts'] = $courts;
        $venue['operating_hours'] = $hours;
        $venue['court_count'] = count(array_filter($courts, static fn (array $court): bool => $court['status'] === 'active'));
        $venue['min_price'] = $minPrice;
        $venue['owner_name'] = trim(($venue['owner_first_name'] ?? '').' '.($venue['owner_last_name'] ?? ''));

        return $venue;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forOwner(int $ownerId): array
    {
        $rows = DB::select(
            'SELECT v.*, u.first_name AS owner_first_name, u.last_name AS owner_last_name
             FROM venues v
             INNER JOIN users u ON u.id = v.owner_id
             WHERE v.owner_id = ?
             ORDER BY FIELD(v.approval_status, \'approved\', \'pending\', \'rejected\'), v.name',
            [$ownerId]
        );

        $venues = array_map(static fn (object $row): array => self::hydrate((array) $row), $rows);

        return array_map([self::class, 'details'], $venues);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(array $data): int
    {
        $venue = Venue::create([
            'owner_id' => (int) $data['owner_id'],
            'name' => trim((string) $data['name']),
            'slug' => (string) $data['slug'],
            'description' => $data['description'] !== null ? trim((string) $data['description']) : null,
            'address' => trim((string) $data['address']),
            'city' => trim((string) $data['city']),
            'phone' => $data['phone'] !== null && $data['phone'] !== '' ? trim((string) $data['phone']) : null,
            'email' => $data['email'] !== null && $data['email'] !== '' ? mb_strtolower(trim((string) $data['email'])) : null,
            'cover_image_url' => $data['cover_image_url'] ?? null,
            'approval_status' => (string) ($data['approval_status'] ?? 'pending'),
            'commission_rate' => $data['commission_rate'] ?? null,
        ]);

        return (int) $venue->id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function update(int $id, array $data): void
    {
        $allowed = ['name', 'slug', 'description', 'address', 'city', 'phone', 'email', 'cover_image_url', 'commission_rate'];
        $values = array_intersect_key($data, array_flip($allowed));

        if ($values === []) {
            return;
        }

        $values['updated_at'] = now();

        DB::table('venues')->where('id', $id)->update($values);
    }

    public static function setApproval(int $id, string $status, ?string $reason = null): void
    {
        DB::table('venues')->where('id', $id)->update([
            'approval_status' => $status,
            'rejection_reason' => $status === 'rejected' ? $reason : null,
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function pendingWithOwners(): array
    {
        $rows = DB::select(
            'SELECT v.*, u.first_name AS owner_first_name, u.last_name AS owner_last_name,
                    u.email AS owner_email, u.phone AS owner_phone
             FROM venues v
             INNER JOIN users u ON u.id = v.owner_id
             WHERE v.approval_status = \'pending\'
             ORDER BY v.created_at ASC'
        );

        return array_map(static fn (object $row): array => self::hydrate((array) $row), $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allWithOwners(string $status = ''): array
    {
        $sql = 'SELECT v.*, u.first_name AS owner_first_name, u.last_name AS owner_last_name,
                       u.email AS owner_email,
                       (SELECT COUNT(*) FROM courts c WHERE c.venue_id = v.id) AS court_count
                FROM venues v
                INNER JOIN users u ON u.id = v.owner_id';
        $params = [];

        if ($status !== '') {
            $sql .= ' WHERE v.approval_status = ?';
            $params[] = $status;
        }

        $sql .= ' ORDER BY FIELD(v.approval_status, \'pending\', \'approved\', \'rejected\'), v.created_at DESC';

        $rows = DB::select($sql, $params);

        return array_map(static fn (object $row): array => self::hydrate((array) $row), $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function operatingHours(int $venueId): array
    {
        $rows = OperatingHour::query()
            ->where('venue_id', $venueId)
            ->orderBy('day_of_week')
            ->get();

        return $rows->map(static function (OperatingHour $row): array {
            return [
                'id' => (int) $row->id,
                'venue_id' => (int) $row->venue_id,
                'day_of_week' => (int) $row->day_of_week,
                'opens_at' => $row->opens_at,
                'closes_at' => $row->closes_at,
                'is_closed' => (bool) $row->is_closed,
                'day_name' => day_name((int) $row->day_of_week),
            ];
        })->all();
    }

    /**
     * Insert or update the seven weekly opening-hour rows for a venue.
     *
     * @param  array<int, array<string, mixed>>  $hours
     */
    public static function saveOperatingHours(int $venueId, array $hours): void
    {
        DB::transaction(static function () use ($venueId, $hours): void {
            foreach ($hours as $row) {
                OperatingHour::updateOrCreate(
                    [
                        'venue_id' => $venueId,
                        'day_of_week' => (int) $row['day_of_week'],
                    ],
                    [
                        'opens_at' => (string) $row['opens_at'],
                        'closes_at' => (string) $row['closes_at'],
                        'is_closed' => (bool) ($row['is_closed'] ?? false),
                    ]
                );
            }
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function hoursForDate(int $venueId, string $date): ?array
    {
        $day = (int) date('w', strtotime($date));

        $hours = DB::selectOne(
            'SELECT * FROM operating_hours WHERE venue_id = ? AND day_of_week = ? LIMIT 1',
            [$venueId, $day]
        );

        if ($hours === null) {
            return null;
        }

        $hours = (array) $hours;
        $hours['is_closed'] = (bool) $hours['is_closed'];

        return $hours;
    }

    /**
     * @return array<int, string>
     */
    public static function cities(): array
    {
        $rows = DB::select('SELECT DISTINCT city FROM venues WHERE approval_status = \'approved\' ORDER BY city');

        return array_column(array_map(static fn (object $row): array => (array) $row, $rows), 'city');
    }

    /**
     * @return array<string, int>
     */
    public static function stats(): array
    {
        $row = (array) DB::selectOne(
            'SELECT COUNT(*) AS total,
                    SUM(approval_status = \'approved\') AS approved,
                    SUM(approval_status = \'pending\') AS pending,
                    SUM(approval_status = \'rejected\') AS rejected
             FROM venues'
        );

        return [
            'total' => (int) ($row['total'] ?? 0),
            'approved' => (int) ($row['approved'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'rejected' => (int) ($row['rejected'] ?? 0),
        ];
    }

    public static function slugExists(string $slug): bool
    {
        return DB::table('venues')->where('slug', $slug)->exists();
    }

    public static function uniqueSlug(string $name): string
    {
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        $base = $base !== '' ? $base : 'venue';
        $slug = $base;
        $suffix = 2;

        while (self::slugExists($slug)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * @param  array<string, mixed>  $venue
     * @return array<string, mixed>
     */
    private static function hydrate(array $venue): array
    {
        $venue['id'] = (int) $venue['id'];
        $venue['owner_id'] = (int) $venue['owner_id'];
        $venue['commission_rate'] = $venue['commission_rate'] !== null ? (float) $venue['commission_rate'] : null;

        if (isset($venue['court_count'])) {
            $venue['court_count'] = (int) $venue['court_count'];
        }

        if (array_key_exists('min_price', $venue)) {
            $venue['min_price'] = $venue['min_price'] !== null ? (float) $venue['min_price'] : null;
        }

        if (isset($venue['owner_first_name'], $venue['owner_last_name'])) {
            $venue['owner_name'] = trim($venue['owner_first_name'].' '.$venue['owner_last_name']);
        }

        return $venue;
    }
}
