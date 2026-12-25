<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Repositories\BookingRepository;
use App\Repositories\CourtRepository;
use App\Repositories\VenueRepository;
use App\Services\BookingService;
use App\Support\ApiAuth;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class OwnerController extends ApiController
{
    public function dashboard(Request $request): JsonResponse
    {
        return $this->respond(static function () use ($request): array {
            $user = ApiAuth::require($request, ['owner']);
            $venues = VenueRepository::forOwner((int) $user['id']);
            $bookings = BookingRepository::forOwner((int) $user['id'], 20);

            return [
                'stats' => BookingRepository::ownerStats((int) $user['id']),
                'venues' => $venues,
                'recent_bookings' => $bookings,
            ];
        });
    }

    public function venues(Request $request): JsonResponse
    {
        return $this->respond(static function () use ($request): array {
            $user = ApiAuth::require($request, ['owner']);
            $venues = VenueRepository::forOwner((int) $user['id']);

            return ['venues' => $venues, 'count' => count($venues)];
        });
    }

    public function storeVenue(Request $request): JsonResponse
    {
        return $this->respond(static function () use ($request): array {
            $user = ApiAuth::require($request, ['owner']);
            $data = $request->all();
            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:160'],
                'description' => ['nullable', 'string', 'max:3000'],
                'address' => ['required', 'string', 'max:255'],
                'city' => ['required', 'string', 'max:80'],
                'phone' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:190'],
            ]);

            if ($validator->fails()) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Please complete the venue details.',
                    422,
                    $validator->errors()->toArray()
                );
            }

            $name = trim((string) $data['name']);
            $phone = isset($data['phone']) ? trim((string) $data['phone']) : '';
            $email = isset($data['email']) ? trim((string) $data['email']) : '';
            $description = isset($data['description']) ? trim((string) $data['description']) : '';

            $venueId = VenueRepository::create([
                'owner_id' => (int) $user['id'],
                'name' => $name,
                'slug' => VenueRepository::uniqueSlug($name),
                'description' => $description !== '' ? $description : null,
                'address' => trim((string) $data['address']),
                'city' => trim((string) $data['city']),
                'phone' => $phone !== '' ? $phone : null,
                'email' => $email !== '' ? mb_strtolower($email) : null,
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

    public function updateVenue(Request $request, string $id): JsonResponse
    {
        return $this->respond(static function () use ($request, $id): array {
            $user = ApiAuth::require($request, ['owner']);
            $venue = VenueRepository::findById((int) $id);

            if ($venue === null || (int) $venue['owner_id'] !== (int) $user['id']) {
                throw new ApiException('VENUE_NOT_FOUND', 'Venue not found for this account.', 404);
            }

            $data = $request->all();
            $validator = Validator::make($data, [
                'name' => ['sometimes', 'required', 'string', 'max:160'],
                'description' => ['nullable', 'string', 'max:3000'],
                'address' => ['sometimes', 'required', 'string', 'max:255'],
                'city' => ['sometimes', 'required', 'string', 'max:80'],
                'phone' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:190'],
                'cover_image_url' => ['nullable', 'string', 'max:500'],
            ]);

            if ($validator->fails()) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Some venue details are invalid.',
                    422,
                    $validator->errors()->toArray()
                );
            }

            $update = array_intersect_key($data, array_flip(['name', 'description', 'address', 'city', 'phone', 'email', 'cover_image_url']));

            foreach (['name', 'address', 'city'] as $required) {
                if (array_key_exists($required, $update) && is_string($update[$required])) {
                    $update[$required] = trim($update[$required]);
                }
            }

            foreach (['description', 'phone', 'email', 'cover_image_url'] as $nullable) {
                if (array_key_exists($nullable, $update)) {
                    $value = $update[$nullable];
                    $update[$nullable] = $value === null || trim((string) $value) === '' ? null : trim((string) $value);
                }
            }

            if (isset($update['email']) && $update['email'] !== null) {
                $update['email'] = mb_strtolower($update['email']);
            }

            if (isset($update['name']) && $update['name'] !== '' && $update['name'] !== $venue['name']) {
                $update['slug'] = VenueRepository::uniqueSlug((string) $update['name']);
            }

            VenueRepository::update((int) $id, $update);
            $venue = VenueRepository::findById((int) $id);

            return ['venue' => $venue !== null ? VenueRepository::details($venue) : null];
        }, 200, 'Venue updated.');
    }

    public function storeCourt(Request $request, string $venueId): JsonResponse
    {
        return $this->respond(static function () use ($request, $venueId): array {
            $user = ApiAuth::require($request, ['owner']);
            $venue = VenueRepository::findById((int) $venueId);

            if ($venue === null || (int) $venue['owner_id'] !== (int) $user['id']) {
                throw new ApiException('VENUE_NOT_FOUND', 'Venue not found for this account.', 404);
            }

            $data = $request->all();
            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:100'],
                'court_type' => ['required', 'in:indoor,outdoor'],
                'status' => ['sometimes', 'in:active,inactive'],
            ]);

            if ($validator->fails()) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Please complete the court details.',
                    422,
                    $validator->errors()->toArray()
                );
            }

            try {
                $courtId = CourtRepository::create((int) $venueId, $data);
            } catch (QueryException $exception) {
                if ((string) $exception->getCode() === '23000') {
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

    public function updateCourt(Request $request, string $id): JsonResponse
    {
        return $this->respond(static function () use ($request, $id): array {
            $user = ApiAuth::require($request, ['owner']);

            if (! CourtRepository::belongsToOwner((int) $id, (int) $user['id'])) {
                throw new ApiException('COURT_NOT_FOUND', 'Court not found for this account.', 404);
            }

            $data = $request->all();
            $validator = Validator::make($data, [
                'name' => ['sometimes', 'required', 'string', 'max:100'],
                'court_type' => ['sometimes', 'in:indoor,outdoor'],
                'status' => ['sometimes', 'in:active,inactive'],
            ]);

            if ($validator->fails()) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Some court details are invalid.',
                    422,
                    $validator->errors()->toArray()
                );
            }

            $update = array_intersect_key($data, array_flip(['name', 'court_type', 'status']));

            if (isset($update['name'])) {
                $update['name'] = trim((string) $update['name']);
            }

            try {
                CourtRepository::update((int) $id, $update);
            } catch (QueryException $exception) {
                if ((string) $exception->getCode() === '23000') {
                    throw new ApiException('COURT_EXISTS', 'A court with that name already exists at this venue.', 409);
                }

                throw $exception;
            }

            return ['court' => CourtRepository::find((int) $id)];
        }, 200, 'Court updated.');
    }

    public function storePricing(Request $request, string $courtId): JsonResponse
    {
        return $this->respond(static function () use ($request, $courtId): array {
            $user = ApiAuth::require($request, ['owner']);

            if (! CourtRepository::belongsToOwner((int) $courtId, (int) $user['id'])) {
                throw new ApiException('COURT_NOT_FOUND', 'Court not found for this account.', 404);
            }

            $data = $request->all();
            $validator = Validator::make($data, [
                'name' => ['nullable', 'string', 'max:80'],
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i'],
                'hourly_rate' => ['required', 'numeric', 'min:0', 'max:100000'],
                'effective_from' => ['nullable', 'date'],
                'effective_to' => ['nullable', 'date'],
            ]);

            if ($validator->fails()) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Please complete the pricing rule.',
                    422,
                    $validator->errors()->toArray()
                );
            }

            if (strtotime('1970-01-01 '.$data['end_time']) <= strtotime('1970-01-01 '.$data['start_time'])) {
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

    public function updatePricing(Request $request, string $courtId, string $ruleId): JsonResponse
    {
        return $this->respond(static function () use ($request, $courtId, $ruleId): array {
            $user = ApiAuth::require($request, ['owner']);

            if (! CourtRepository::belongsToOwner((int) $courtId, (int) $user['id'])) {
                throw new ApiException('COURT_NOT_FOUND', 'Court not found for this account.', 404);
            }

            if (CourtRepository::findPricingRule((int) $courtId, (int) $ruleId) === null) {
                throw new ApiException('PRICING_NOT_FOUND', 'Pricing rule not found for this court.', 404);
            }

            $data = $request->all();
            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:80'],
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i'],
                'hourly_rate' => ['required', 'numeric', 'min:0', 'max:100000'],
            ]);

            if ($validator->fails()) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Please complete the pricing rule.',
                    422,
                    $validator->errors()->toArray()
                );
            }

            if (strtotime('1970-01-01 '.$data['end_time']) <= strtotime('1970-01-01 '.$data['start_time'])) {
                throw new ApiException('VALIDATION_ERROR', 'The end time must be after the start time.', 422);
            }

            CourtRepository::updatePricingRule((int) $courtId, (int) $ruleId, $data);

            return [
                'pricing_rule' => CourtRepository::findPricingRule((int) $courtId, (int) $ruleId),
            ];
        }, 200, 'Pricing rule updated.');
    }

    public function updateHours(Request $request, string $id): JsonResponse
    {
        return $this->respond(static function () use ($request, $id): array {
            $user = ApiAuth::require($request, ['owner']);
            $venue = VenueRepository::findById((int) $id);

            if ($venue === null || (int) $venue['owner_id'] !== (int) $user['id']) {
                throw new ApiException('VENUE_NOT_FOUND', 'Venue not found for this account.', 404);
            }

            $data = $request->all();
            $validator = Validator::make($data, [
                'hours' => ['required', 'array', 'size:7'],
                'hours.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
                'hours.*.opens_at' => ['required', 'date_format:H:i'],
                'hours.*.closes_at' => ['required', 'date_format:H:i'],
                'hours.*.is_closed' => ['required', 'boolean'],
            ]);

            if ($validator->fails()) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Please check the opening hours for every day.',
                    422,
                    $validator->errors()->toArray()
                );
            }

            foreach ($data['hours'] as $row) {
                if ((bool) $row['is_closed']) {
                    continue;
                }

                if (strtotime('1970-01-01 '.$row['closes_at']) <= strtotime('1970-01-01 '.$row['opens_at'])) {
                    throw new ApiException(
                        'VALIDATION_ERROR',
                        'Closing time must be after opening time on open days.',
                        422,
                        ['hours' => ['Check the opening and closing times.']]
                    );
                }
            }

            VenueRepository::saveOperatingHours((int) $id, $data['hours']);

            return ['operating_hours' => VenueRepository::operatingHours((int) $id)];
        }, 200, 'Operating hours updated.');
    }

    public function bookings(Request $request): JsonResponse
    {
        return $this->respond(static function () use ($request): array {
            $user = ApiAuth::require($request, ['owner']);
            $status = trim((string) $request->query('status', ''));

            if ($status !== '' && ! in_array($status, ['pending', 'confirmed', 'completed', 'cancelled', 'expired'], true)) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Choose a valid booking status.',
                    422,
                    ['status' => ['The status must be one of: pending, confirmed, completed, cancelled, expired.']]
                );
            }

            $bookings = BookingRepository::forOwner((int) $user['id'], 200, $status);

            return ['bookings' => $bookings, 'count' => count($bookings)];
        });
    }

    public function updateBookingStatus(Request $request, string $id): JsonResponse
    {
        return $this->respond(static function () use ($request, $id): array {
            $user = ApiAuth::require($request, ['owner']);
            $status = (string) $request->input('status', '');

            if (! in_array($status, ['completed', 'cancelled'], true)) {
                throw new ApiException('VALIDATION_ERROR', 'Status must be completed or cancelled.', 422);
            }

            return ['booking' => BookingService::ownerSetStatus($user, (int) $id, $status)];
        }, 200, 'Booking updated.');
    }
}
