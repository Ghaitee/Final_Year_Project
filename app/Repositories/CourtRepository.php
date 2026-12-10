<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class CourtRepository
{
    public static function find(int $id): ?array
    {
        $statement = Database::pdo()->prepare(
            'SELECT c.*, v.name AS venue_name, v.slug AS venue_slug, v.owner_id,
                    v.approval_status AS venue_approval_status, v.commission_rate AS venue_commission_rate
             FROM courts c
             INNER JOIN venues v ON v.id = c.venue_id
             WHERE c.id = ?
             LIMIT 1'
        );
        $statement->execute([$id]);
        $court = $statement->fetch();

        return $court === false ? null : self::hydrate($court);
    }

    public static function forVenue(int $venueId): array
    {
        $statement = Database::pdo()->prepare(
            'SELECT * FROM courts WHERE venue_id = ? ORDER BY status = \'active\' DESC, name ASC'
        );
        $statement->execute([$venueId]);

        return array_map([self::class, 'hydrate'], $statement->fetchAll());
    }

    public static function create(int $venueId, array $data): int
    {
        $statement = Database::pdo()->prepare(
            'INSERT INTO courts (venue_id, name, court_type, status) VALUES (?, ?, ?, ?)'
        );
        $statement->execute([
            $venueId,
            trim((string) $data['name']),
            (string) ($data['court_type'] ?? 'indoor'),
            (string) ($data['status'] ?? 'active'),
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $allowed = ['name', 'court_type', 'status'];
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
        $statement = Database::pdo()->prepare('UPDATE courts SET ' . implode(', ', $sets) . ' WHERE id = ?');
        $statement->execute($values);
    }

    public static function pricingRules(int $courtId, ?string $date = null): array
    {
        $date ??= date('Y-m-d');
        $statement = Database::pdo()->prepare(
            'SELECT id, court_id, name, start_time, end_time, hourly_rate, effective_from, effective_to, is_active
             FROM pricing_rules
             WHERE court_id = ?
               AND is_active = 1
               AND (effective_from IS NULL OR effective_from <= ?)
               AND (effective_to IS NULL OR effective_to >= ?)
             ORDER BY start_time ASC'
        );
        $statement->execute([$courtId, $date, $date]);

        return array_map([self::class, 'hydrateRule'], $statement->fetchAll());
    }

    public static function addPricingRule(int $courtId, array $data): int
    {
        $statement = Database::pdo()->prepare(
            'INSERT INTO pricing_rules (court_id, name, start_time, end_time, hourly_rate,
                                        effective_from, effective_to, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
        );
        $statement->execute([
            $courtId,
            trim((string) ($data['name'] ?? 'Standard')),
            (string) $data['start_time'],
            (string) $data['end_time'],
            (float) $data['hourly_rate'],
            $data['effective_from'] ?? null,
            $data['effective_to'] ?? null,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public static function belongsToOwner(int $courtId, int $ownerId): bool
    {
        $statement = Database::pdo()->prepare(
            'SELECT 1 FROM courts c INNER JOIN venues v ON v.id = c.venue_id
             WHERE c.id = ? AND v.owner_id = ? LIMIT 1'
        );
        $statement->execute([$courtId, $ownerId]);

        return $statement->fetchColumn() !== false;
    }

    private static function hydrate(array $court): array
    {
        $court['id'] = (int) $court['id'];
        $court['venue_id'] = (int) $court['venue_id'];

        if (isset($court['owner_id'])) {
            $court['owner_id'] = (int) $court['owner_id'];
        }

        if (array_key_exists('venue_commission_rate', $court)) {
            $court['venue_commission_rate'] = $court['venue_commission_rate'] !== null
                ? (float) $court['venue_commission_rate']
                : null;
        }

        return $court;
    }

    private static function hydrateRule(array $rule): array
    {
        $rule['id'] = (int) $rule['id'];
        $rule['court_id'] = (int) $rule['court_id'];
        $rule['hourly_rate'] = (float) $rule['hourly_rate'];
        $rule['is_active'] = (bool) $rule['is_active'];

        return $rule;
    }
}
