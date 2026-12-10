<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\SettingRepository;

final class CommissionService
{
    public static function rateForVenue(?float $venueRate): float
    {
        $rate = $venueRate ?? SettingRepository::commissionRate();

        return max(0.0, min(100.0, round($rate, 2)));
    }

    /**
     * @return array<string, float>
     */
    public static function breakdown(float $total, ?float $venueRate): array
    {
        $rate = self::rateForVenue($venueRate);
        $commission = round($total * ($rate / 100), 2);
        $net = round($total - $commission, 2);

        return [
            'commission_rate' => $rate,
            'commission_amount' => $commission,
            'venue_net_amount' => $net,
        ];
    }
}
