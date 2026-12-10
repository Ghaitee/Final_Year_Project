<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class UserRepository
{
    public static function findById(int $id): ?array
    {
        $statement = Database::pdo()->prepare(
            'SELECT id, first_name, last_name, email, phone, role, status, created_at
             FROM users WHERE id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $user = $statement->fetch();

        return $user === false ? null : self::hydrate($user);
    }

    public static function findByEmail(string $email): ?array
    {
        $statement = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $statement->execute([mb_strtolower(trim($email))]);
        $user = $statement->fetch();

        return $user === false ? null : self::hydrate($user);
    }

    public static function create(array $data): int
    {
        $statement = Database::pdo()->prepare(
            'INSERT INTO users (first_name, last_name, email, phone, password_hash, role, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            trim((string) $data['first_name']),
            trim((string) $data['last_name']),
            mb_strtolower(trim((string) $data['email'])),
            $data['phone'] !== null && $data['phone'] !== '' ? trim((string) $data['phone']) : null,
            (string) $data['password_hash'],
            (string) $data['role'],
            (string) ($data['status'] ?? 'active'),
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public static function all(): array
    {
        $statement = Database::pdo()->query(
            'SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.role, u.status, u.created_at,
                    (SELECT COUNT(*) FROM bookings b WHERE b.customer_id = u.id) AS booking_count,
                    (SELECT COUNT(*) FROM venues v WHERE v.owner_id = u.id) AS venue_count
             FROM users u
             ORDER BY FIELD(u.role, \'admin\', \'owner\', \'customer\'), u.created_at DESC'
        );

        return array_map([self::class, 'hydrate'], $statement->fetchAll());
    }

    public static function updateStatus(int $id, string $status): void
    {
        $statement = Database::pdo()->prepare('UPDATE users SET status = ? WHERE id = ?');
        $statement->execute([$status, $id]);
    }

    public static function counts(): array
    {
        $row = Database::pdo()->query(
            'SELECT COUNT(*) AS total,
                    SUM(role = \'customer\') AS customers,
                    SUM(role = \'owner\') AS owners,
                    SUM(role = \'admin\') AS admins,
                    SUM(status = \'suspended\') AS suspended
             FROM users'
        )->fetch();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'customers' => (int) ($row['customers'] ?? 0),
            'owners' => (int) ($row['owners'] ?? 0),
            'admins' => (int) ($row['admins'] ?? 0),
            'suspended' => (int) ($row['suspended'] ?? 0),
        ];
    }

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
