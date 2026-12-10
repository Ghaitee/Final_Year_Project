<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Validator;
use App\Repositories\BookingRepository;
use App\Repositories\CourtRepository;
use App\Repositories\VenueRepository;
use App\Services\BookingService;
use PDOException;

final class OwnerController extends ApiController
{
    public function dashboard(): never
    {
        $this->respond(static function (): array {
            $user = Auth::requireApi(['owner']);
            $venues = VenueRepository::forOwner((int) $user['id']);
            $bookings = BookingRepository::forOwner((int) $user['id'], 20);

            return [
                'stats' => BookingRepository::ownerStats((int) $user['id']),
                'venues' => $venues,
                'recent_bookings' => $bookings,
            ];
        });
    }

    public function venues(): never
    {
        $this->respond(static function (): array {
            $user = Auth::requireApi(['owner']);
            $venues = VenueRepository::forOwner((int) $user['id']);

            return ['venues' => $venues, 'count' => count($venues)];
        });
    }

    public function storeVenue(): never
    {
        $this->respond(static function (): array {
            $user = Auth::requireApi(['owner']);
            $data = Request::body();
            $errors = Validator::validate($data, [
                'name' => 'required|string|max:160',
                'description' => 'max:3000',
                'address' => 'required|string|max:255',
                'city' => 'required|string|max:80',
                'phone' => 'max:30',
                'email' => 'email|max:190',
            ]);

            if ($errors !== []) {
                throw new ApiException('VALIDATION_ERROR', 'Please complete the venue details.', 422, $errors);
            }

            $venueId = VenueRepository::create([
                'owner_id' => (int) $user['id'],
                'name' => $data['name'],
                'slug' => VenueRepository::uniqueSlug((string) $data['name']),
                'description' => $data['description'] ?? null,
                'address' => $data['address'],
                'city' => $data['city'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'cover_image_url' => '/assets/img/venue-1.jpg',
                'approval_status' => 'pending',
            ]);

            $venue = VenueRepository::findById($venueId);

            if ($venue === null) {
                throw new ApiException('VENUE_CREATE_FAILED', 'The venue could not be created.', 500);
            }

            return ['venue' => VenueRepository::details($venue)];
        }, 201, 'Venue submitted for admin approval.');
    }

    public function updateVenue(string $id): never
    {
        $this->respond(static function () use ($id): array {
            $user = Auth::requireApi(['owner']);
            $venue = VenueRepository::findById((int) $id);

            if ($venue === null || (int) $venue['owner_id'] !== (int) $user['id']) {
                throw new ApiException('VENUE_NOT_FOUND', 'Venue not found for this account.', 404);
            }

            $data = Request::body();
            $errors = Validator::validate($data, [
                'name' => 'string|max:160',
                'description' => 'max:3000',
                'address' => 'string|max:255',
                'city' => 'string|max:80',
                'phone' => 'max:30',
                'email' => 'email|max:190',
            ]);

            if ($errors !== []) {
                throw new ApiException('VALIDATION_ERROR', 'Some venue details are invalid.', 422, $errors);
            }

            $update = array_intersect_key($data, array_flip(['name', 'description', 'address', 'city', 'phone', 'email']));

            if (isset($update['name']) && trim((string) $update['name']) !== $venue['name']) {
                $update['slug'] = VenueRepository::uniqueSlug((string) $update['name']);
            }

            VenueRepository::update((int) $id, $update);
            $venue = VenueRepository::findById((int) $id);

            return ['venue' => $venue !== null ? VenueRepository::details($venue) : null];
        }, 200, 'Venue updated.');
    }

    public function storeCourt(string $venueId): never
    {
        $this->respond(static function () use ($venueId): array {
            $user = Auth::requireApi(['owner']);
            $venue = VenueRepository::findById((int) $venueId);

            if ($venue === null || (int) $venue['owner_id'] !== (int) $user['id']) {
                throw new ApiException('VENUE_NOT_FOUND', 'Venue not found for this account.', 404);
            }

            $data = Request::body();
            $errors = Validator::validate($data, [
                'name' => 'required|string|max:100',
                'court_type' => 'required|in:indoor,outdoor',
                'status' => 'in:active,inactive',
            ]);

            if ($errors !== []) {
                throw new ApiException('VALIDATION_ERROR', 'Please complete the court details.', 422, $errors);
            }

            try {
                $courtId = CourtRepository::create((int) $venueId, $data);
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    throw new ApiException('COURT_EXISTS', 'A court with that name already exists at this venue.', 409);
                }

                throw $exception;
            }

            $court = CourtRepository::find($courtId);

            if ($court !== null) {
                $court['pricing_rules'] = CourtRepository::pricingRules($courtId);
            }

            return ['court' => $court];
        }, 201, 'Court added. Add a pricing rule before it can be booked.');
    }

    public function updateCourt(string $id): never
    {
        $this->respond(static function () use ($id): array {
            $user = Auth::requireApi(['owner']);

            if (!CourtRepository::belongsToOwner((int) $id, (int) $user['id'])) {
                throw new ApiException('COURT_NOT_FOUND', 'Court not found for this account.', 404);
            }

            $data = Request::body();
            $errors = Validator::validate($data, [
                'name' => 'string|max:100',
                'court_type' => 'in:indoor,outdoor',
                'status' => 'in:active,inactive',
            ]);

            if ($errors !== []) {
                throw new ApiException('VALIDATION_ERROR', 'Some court details are invalid.', 422, $errors);
            }

            CourtRepository::update((int) $id, array_intersect_key($data, array_flip(['name', 'court_type', 'status'])));

            return ['court' => CourtRepository::find((int) $id)];
        }, 200, 'Court updated.');
    }

    public function storePricing(string $courtId): never
    {
        $this->respond(static function () use ($courtId): array {
            $user = Auth::requireApi(['owner']);

            if (!CourtRepository::belongsToOwner((int) $courtId, (int) $user['id'])) {
                throw new ApiException('COURT_NOT_FOUND', 'Court not found for this account.', 404);
            }

            $data = Request::body();
            $errors = Validator::validate($data, [
                'name' => 'string|max:80',
                'start_time' => 'required|time',
                'end_time' => 'required|time',
                'hourly_rate' => 'required|numeric|min:0|max:100000',
                'effective_from' => 'date',
                'effective_to' => 'date',
            ]);

            if ($errors !== []) {
                throw new ApiException('VALIDATION_ERROR', 'Please complete the pricing rule.', 422, $errors);
            }

            if (strtotime('1970-01-01 ' . $data['end_time']) <= strtotime('1970-01-01 ' . $data['start_time'])) {
                throw new ApiException('VALIDATION_ERROR', 'The end time must be after the start time.', 422);
            }

            $pricingId = CourtRepository::addPricingRule((int) $courtId, $data);

            return [
                'pricing_rule' => [
                    'id' => $pricingId,
                    'court_id' => (int) $courtId,
                    'name' => $data['name'] ?? 'Standard',
                    'start_time' => $data['start_time'],
                    'end_time' => $data['end_time'],
                    'hourly_rate' => (float) $data['hourly_rate'],
                ],
            ];
        }, 201, 'Pricing rule added.');
    }

    public function bookings(): never
    {
        $this->respond(static function (): array {
            $user = Auth::requireApi(['owner']);
            $status = trim((string) Request::query('status', ''));
            $bookings = BookingRepository::forOwner((int) $user['id'], 200, $status);

            return ['bookings' => $bookings, 'count' => count($bookings)];
        });
    }

    public function updateBookingStatus(string $id): never
    {
        $this->respond(static function () use ($id): array {
            $user = Auth::requireApi(['owner']);
            $status = (string) Request::input('status', '');

            if (!in_array($status, ['completed', 'cancelled'], true)) {
                throw new ApiException('VALIDATION_ERROR', 'Status must be completed or cancelled.', 422);
            }

            return ['booking' => BookingService::ownerSetStatus($user, (int) $id, $status)];
        }, 200, 'Booking updated.');
    }
}
