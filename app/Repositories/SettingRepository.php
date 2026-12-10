<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class SettingRepository
{
    public static function get(string $key, ?string $default = null): ?string
    {
        $statement = Database::pdo()->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
        $statement->execute([$key]);
        $value = $statement->fetchColumn();

        return $value === false ? $default : (string) $value;
    }

    public static function set(string $key, string $value): void
    {
        $statement = Database::pdo()->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        $statement->execute([$key, $value]);
    }

    public static function all(): array
    {
        $statement = Database::pdo()->query('SELECT setting_key, setting_value FROM settings ORDER BY setting_key');

        return array_column($statement->fetchAll(), 'setting_value', 'setting_key');
    }

    public static function commissionRate(): float
    {
        return (float) self::get('platform_commission_rate', (string) config('commission.default_rate', 10));
    }
}
