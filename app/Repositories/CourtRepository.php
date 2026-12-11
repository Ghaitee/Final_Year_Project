<?php

declare(strict_types=1);

namespace App\Repositories;

use Illuminate\Support\Facades\DB;

final class CourtRepository
{
    public static function find(int $id): ?array
    {
        $court = DB::selectOne(
            'SELECT c.*, v.name AS venue_name, v.slug AS venue_slug, v.owner_id,
                    v.approval_status AS venue_approval_status, v.commission_rate AS venue_commission_rate
             FROM courts c
             INNER JOIN venues v ON v.id = c.venue_id
             WHERE c.id = ?
             LIMIT 1',
            [$id]
        );

        return $court === null ? null : self::hydrate((array) $court);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forVenue(int $venueId): array
    {
        $rows = DB::select(
            'SELECT * FROM courts WHERE venue_id = ? ORDER BY status = \'active\' DESC, name ASC',
            [$venueId]
        );

        return array_map(static fn (object $row): array => self::hydrate((array) $row), $rows);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(int $venueId, array $data): int
    {
        $court = \App\Models\Court::create([
            'venue_id' => $venueId,
            'name' => trim((string) $data['name']),
            'court_type' => (string) ($data['court_type'] ?? 'indoor'),
            'status' => (string) ($data['status'] ?? 'active'),
        ]);

        return (int) $court->id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function update(int $id, array $data): void
    {
        $allowed = ['name', 'court_type', 'status'];
        $values = array_intersect_key($data, array_flip($allowed));

        if ($values === []) {
            return;
        }

        $values['updated_at'] = now();

        DB::table('courts')->where('id', $id)->update($values);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function pricingRules(int $courtId, ?string $date = null): array
    {
        $date ??= now()->toDateString();

        $rows = DB::select(
            'SELECT id, court_id, name, start_time, end_time, hourly_rate, effective_from, effective_to, is_active
             FROM pricing_rules
             WHERE court_id = ?
               AND is_active = 1
               AND (effective_from IS NULL OR effective_from <= ?)
               AND (effective_to IS NULL OR effective_to >= ?)
             ORDER BY start_time ASC',
            [$courtId, $date, $date]
        );

        return array_map(static fn (object $row): array => self::hydrateRule((array) $row), $rows);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function addPricingRule(int $courtId, array $data): int
    {
        $rule = \App\Models\PricingRule::create([
            'court_id' => $courtId,
            'name' => trim((string) ($data['name'] ?? 'Standard')),
            'start_time' => (string) $data['start_time'],
            'end_time' => (string) $data['end_time'],
            'hourly_rate' => (float) $data['hourly_rate'],
            'effective_from' => $data['effective_from'] ?? null,
            'effective_to' => $data['effective_to'] ?? null,
            'is_active' => true,
        ]);

        return (int) $rule->id;
    }

    public static function belongsToOwner(int $courtId, int $ownerId): bool
    {
        return DB::table('courts')
            ->join('venues', 'venues.id', '=', 'courts.venue_id')
            ->where('courts.id', $courtId)
            ->where('venues.owner_id', $ownerId)
            ->exists();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findPricingRule(int $courtId, int $ruleId): ?array
    {
        $rule = DB::selectOne(
            'SELECT * FROM pricing_rules WHERE id = ? AND court_id = ? LIMIT 1',
            [$ruleId, $courtId]
        );

        return $rule === null ? null : self::hydrateRule((array) $rule);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function updatePricingRule(int $courtId, int $ruleId, array $data): void
    {
        DB::table('pricing_rules')
            ->where('id', $ruleId)
            ->where('court_id', $courtId)
            ->update([
                'name' => trim((string) $data['name']),
                'start_time' => (string) $data['start_time'],
                'end_time' => (string) $data['end_time'],
                'hourly_rate' => (float) $data['hourly_rate'],
                'updated_at' => now(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $court
     * @return array<string, mixed>
     */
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

    /**
     * @param  array<string, mixed>  $rule
     * @return array<string, mixed>
     */
    private static function hydrateRule(array $rule): array
    {
        $rule['id'] = (int) $rule['id'];
        $rule['court_id'] = (int) $rule['court_id'];
        $rule['hourly_rate'] = (float) $rule['hourly_rate'];
        $rule['is_active'] = (bool) $rule['is_active'];

        return $rule;
    }
}
