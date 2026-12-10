<?php

declare(strict_types=1);

namespace App\Repositories;

use Illuminate\Support\Facades\DB;

final class SettingRepository
{
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = DB::table('settings')->where('setting_key', $key)->value('setting_value');

        return $value === null ? $default : (string) $value;
    }

    public static function set(string $key, string $value): void
    {
        DB::table('settings')->updateOrInsert(
            ['setting_key' => $key],
            ['setting_value' => $value, 'updated_at' => now()]
        );
    }

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        $rows = DB::select('SELECT setting_key, setting_value FROM settings ORDER BY setting_key');

        return array_column(array_map(static fn (object $row): array => (array) $row, $rows), 'setting_value', 'setting_key');
    }

    public static function commissionRate(): float
    {
        return (float) self::get('platform_commission_rate', (string) config('commission.default_rate', 10));
    }
}
