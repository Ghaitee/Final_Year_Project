<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class VenueRepository
{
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
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }

        if ($city !== '') {
            $sql .= ' AND v.city = ?';
            $params[] = $city;
        }

        $sql .= ' ORDER BY (SELECT COUNT(*) FROM bookings b
                            WHERE b.venue_id = v.id AND b.status IN (\'confirmed\', \'completed\')) DESC,
                           v.name ASC';

        $statement = Database::pdo()->prepare($sql);
        $statement->execute($params);

        return array_map([self::class, 'hydrate'], $statement->fetchAll());
    }

    public static function featured(int $limit = 3): array
    {
        $limit = max(1, min($limit, 12));
        $statement = Database::pdo()->query(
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
             LIMIT ' . $limit
        );

        return array_map([self::class, 'hydrate'], $statement->fetchAll());
    }

    public static function findApprovedBySlug(string $slug): ?array
    {
        $statement = Database::pdo()->prepare(
            'SELECT v.*, u.first_name AS owner_first_name, u.last_name AS owner_last_name, u.email AS owner_email
             FROM venues v
             INNER JOIN users u ON u.id = v.owner_id
             WHERE v.slug = ? AND v.approval_status = \'approved\'
             LIMIT 1'
        );
        $statement->execute([$slug]);
        $venue = $statement->fetch();

        return $venue === false ? null : self::hydrate($venue);
    }

    public static function findById(int $id): ?array
    {
        $statement = Database::pdo()->prepare(
            'SELECT v.*, u.first_name AS owner_first_name, u.last_name AS owner_last_name, u.email AS owner_email
             FROM venues v
             INNER JOIN users u ON u.id = v.owner_id
             WHERE v.id = ?
             LIMIT 1'
        );
        $statement->execute([$id]);
        $venue = $statement->fetch();

        return $venue === false ? null : self::hydrate($venue);
    }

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
        $venue['owner_name'] = trim(($venue['owner_first_name'] ?? '') . ' ' . ($venue['owner_last_name'] ?? ''));

        return $venue;
    }

    public static function forOwner(int $ownerId): array
    {
        $statement = Database::pdo()->prepare(
            'SELECT v.*, u.first_name AS owner_first_name, u.last_name AS owner_last_name
             FROM venues v
             INNER JOIN users u ON u.id = v.owner_id
             WHERE v.owner_id = ?
             ORDER BY FIELD(v.approval_status, \'approved\', \'pending\', \'rejected\'), v.name'
        );
        $statement->execute([$ownerId]);
        $venues = array_map([self::class, 'hydrate'], $statement->fetchAll());

        return array_map([self::class, 'details'], $venues);
    }

    public static function create(array $data): int
    {
        $statement = Database::pdo()->prepare(
            'INSERT INTO venues (owner_id, name, slug, description, address, city, phone, email,
                                 cover_image_url, approval_status, commission_rate)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            (int) $data['owner_id'],
            trim((string) $data['name']),
            (string) $data['slug'],
            $data['description'] !== null ? trim((string) $data['description']) : null,
            trim((string) $data['address']),
            trim((string) $data['city']),
            $data['phone'] !== null && $data['phone'] !== '' ? trim((string) $data['phone']) : null,
            $data['email'] !== null && $data['email'] !== '' ? mb_strtolower(trim((string) $data['email'])) : null,
            $data['cover_image_url'] ?? null,
            (string) ($data['approval_status'] ?? 'pending'),
            $data['commission_rate'] ?? null,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $allowed = ['name', 'slug', 'description', 'address', 'city', 'phone', 'email', 'commission_rate'];
        $sets = [];
        $values = [];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $sets[] = $field . ' = ?';
                $values[] = $data[$field];
            }
        }

        if ($sets === []) {
            return;
        }

        $values[] = $id;
        $statement = Database::pdo()->prepare('UPDATE venues SET ' . implode(', ', $sets) . ' WHERE id = ?');
        $statement->execute($values);
    }

    public static function setApproval(int $id, string $status, ?string $reason = null): void
    {
        $statement = Database::pdo()->prepare(
            'UPDATE venues SET approval_status = ?, rejection_reason = ? WHERE id = ?'
        );
        $statement->execute([$status, $status === 'rejected' ? $reason : null, $id]);
    }

    public static function pendingWithOwners(): array
    {
        $statement = Database::pdo()->query(
            'SELECT v.*, u.first_name AS owner_first_name, u.last_name AS owner_last_name,
                    u.email AS owner_email, u.phone AS owner_phone
             FROM venues v
             INNER JOIN users u ON u.id = v.owner_id
             WHERE v.approval_status = \'pending\'
             ORDER BY v.created_at ASC'
        );

        return array_map([self::class, 'hydrate'], $statement->fetchAll());
    }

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

        $statement = Database::pdo()->prepare($sql);
        $statement->execute($params);

        return array_map([self::class, 'hydrate'], $statement->fetchAll());
    }

    public static function operatingHours(int $venueId): array
    {
        $statement = Database::pdo()->prepare(
            'SELECT id, venue_id, day_of_week, opens_at, closes_at, is_closed
             FROM operating_hours
             WHERE venue_id = ?
             ORDER BY day_of_week'
        );
        $statement->execute([$venueId]);
        $rows = $statement->fetchAll();

        return array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            $row['venue_id'] = (int) $row['venue_id'];
            $row['day_of_week'] = (int) $row['day_of_week'];
            $row['is_closed'] = (bool) $row['is_closed'];
            $row['day_name'] = day_name($row['day_of_week']);

            return $row;
        }, $rows);
    }

    public static function hoursForDate(int $venueId, string $date): ?array
    {
        $day = (int) date('w', strtotime($date));
        $statement = Database::pdo()->prepare(
            'SELECT * FROM operating_hours WHERE venue_id = ? AND day_of_week = ? LIMIT 1'
        );
        $statement->execute([$venueId, $day]);
        $hours = $statement->fetch();

        if ($hours === false) {
            return null;
        }

        $hours['is_closed'] = (bool) $hours['is_closed'];

        return $hours;
    }

    public static function cities(): array
    {
        $statement = Database::pdo()->query(
            'SELECT DISTINCT city FROM venues WHERE approval_status = \'approved\' ORDER BY city'
        );

        return array_column($statement->fetchAll(), 'city');
    }

    public static function stats(): array
    {
        $row = Database::pdo()->query(
            'SELECT COUNT(*) AS total,
                    SUM(approval_status = \'approved\') AS approved,
                    SUM(approval_status = \'pending\') AS pending,
                    SUM(approval_status = \'rejected\') AS rejected
             FROM venues'
        )->fetch();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'approved' => (int) ($row['approved'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'rejected' => (int) ($row['rejected'] ?? 0),
        ];
    }

    public static function slugExists(string $slug): bool
    {
        $statement = Database::pdo()->prepare('SELECT 1 FROM venues WHERE slug = ? LIMIT 1');
        $statement->execute([$slug]);

        return $statement->fetchColumn() !== false;
    }

    public static function uniqueSlug(string $name): string
    {
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        $base = $base !== '' ? $base : 'venue';
        $slug = $base;
        $suffix = 2;

        while (self::slugExists($slug)) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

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
            $venue['owner_name'] = trim($venue['owner_first_name'] . ' ' . $venue['owner_last_name']);
        }

        return $venue;
    }
}
