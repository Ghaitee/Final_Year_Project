<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UserRepository
{
    public static function findById(int $id): ?array
    {
        $user = DB::selectOne(
            'SELECT id, first_name, last_name, email, phone, role, status, created_at
             FROM users WHERE id = ? LIMIT 1',
            [$id]
        );

        return $user === null ? null : self::hydrate((array) $user);
    }

    public static function findByEmail(string $email): ?array
    {
        $user = DB::selectOne('SELECT * FROM users WHERE email = ? LIMIT 1', [mb_strtolower(trim($email))]);

        return $user === null ? null : self::hydrate((array) $user);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(array $data): int
    {
        $phone = $data['phone'] ?? null;

        $user = User::create([
            'first_name' => trim((string) $data['first_name']),
            'last_name' => trim((string) $data['last_name']),
            'email' => mb_strtolower(trim((string) $data['email'])),
            'phone' => $phone !== null && $phone !== '' ? trim((string) $phone) : null,
            'password' => (string) ($data['password'] ?? $data['password_hash']),
            'role' => (string) $data['role'],
            'status' => (string) ($data['status'] ?? 'active'),
        ]);

        return (int) $user->id;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        $rows = DB::select(
            'SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.role, u.status, u.created_at,
                    (SELECT COUNT(*) FROM bookings b WHERE b.customer_id = u.id) AS booking_count,
                    (SELECT COUNT(*) FROM venues v WHERE v.owner_id = u.id) AS venue_count
             FROM users u
             ORDER BY FIELD(u.role, \'admin\', \'owner\', \'customer\'), u.created_at DESC'
        );

        return array_map(static fn (object $row): array => self::hydrate((array) $row), $rows);
    }

    public static function updateStatus(int $id, string $status): void
    {
        DB::table('users')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);
    }

    /**
     * @return array<string, int>
     */
    public static function counts(): array
    {
        $row = (array) DB::selectOne(
            'SELECT COUNT(*) AS total,
                    SUM(role = \'customer\') AS customers,
                    SUM(role = \'owner\') AS owners,
                    SUM(role = \'admin\') AS admins,
                    SUM(status = \'suspended\') AS suspended
             FROM users'
        );

        return [
            'total' => (int) ($row['total'] ?? 0),
            'customers' => (int) ($row['customers'] ?? 0),
            'owners' => (int) ($row['owners'] ?? 0),
            'admins' => (int) ($row['admins'] ?? 0),
            'suspended' => (int) ($row['suspended'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $user
     * @return array<string, mixed>
     */
    private static function hydrate(array $user): array
    {
        $user['id'] = (int) $user['id'];

        if (isset($user['booking_count'])) {
            $user['booking_count'] = (int) $user['booking_count'];
        }

        if (isset($user['venue_count'])) {
            $user['venue_count'] = (int) $user['venue_count'];
        }

        return $user;
    }
}
