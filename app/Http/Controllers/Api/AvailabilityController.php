<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AvailabilityController extends ApiController
{
    public function show(Request $request, string $courtId): JsonResponse
    {
        return $this->respond(static function () use ($request, $courtId): array {
            $date = trim((string) $request->query('date', now()->toDateString()));

            return BookingService::availability((int) $courtId, $date);
        });
    }
}
