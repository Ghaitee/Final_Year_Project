<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiException;
use App\Core\Request;
use App\Repositories\VenueRepository;

final class VenueController extends ApiController
{
    public function index(): never
    {
        $this->respond(static function (): array {
            $search = trim((string) Request::query('q', ''));
            $city = trim((string) Request::query('city', ''));
            $venues = VenueRepository::publicList($search, $city);

            return [
                'venues' => $venues,
                'count' => count($venues),
                'cities' => VenueRepository::cities(),
                'filters' => ['q' => $search, 'city' => $city],
            ];
        });
    }

    public function show(string $slug): never
    {
        $this->respond(static function () use ($slug): array {
            $venue = VenueRepository::findApprovedBySlug($slug);

            if ($venue === null) {
                throw new ApiException('VENUE_NOT_FOUND', 'That venue could not be found.', 404);
            }

            $venue = VenueRepository::details($venue);

            return ['venue' => $venue];
        });
    }
}
