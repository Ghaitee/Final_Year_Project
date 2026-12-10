<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Repositories\VenueRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class VenueController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        return $this->respond(static function () use ($request): array {
            $search = trim((string) $request->query('q', ''));
            $city = trim((string) $request->query('city', ''));
            $venues = VenueRepository::publicList($search, $city);

            return [
                'venues' => $venues,
                'count' => count($venues),
                'cities' => VenueRepository::cities(),
                'filters' => ['q' => $search, 'city' => $city],
            ];
        });
    }

    public function show(string $slug): JsonResponse
    {
        return $this->respond(static function () use ($slug): array {
            $venue = VenueRepository::findApprovedBySlug($slug);

            if ($venue === null) {
                throw new ApiException('VENUE_NOT_FOUND', 'That venue could not be found.', 404);
            }

            return ['venue' => VenueRepository::details($venue)];
        });
    }
}
