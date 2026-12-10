<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Services\BookingService;

final class AvailabilityController extends ApiController
{
    public function show(string $courtId): never
    {
        $this->respond(static function () use ($courtId): array {
            $date = trim((string) Request::query('date', date('Y-m-d')));

            return BookingService::availability((int) $courtId, $date);
        });
    }
}
