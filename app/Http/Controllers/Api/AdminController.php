<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Repositories\BookingRepository;
use App\Repositories\SettingRepository;
use App\Repositories\UserRepository;
use App\Repositories\VenueRepository;
use App\Support\ApiAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class AdminController extends ApiController
{
    public function dashboard(Request $request): JsonResponse
    {
        return $this->respond(static function () use ($request): array {
            ApiAuth::require($request, ['admin']);

            return [
                'stats' => BookingRepository::adminStats(),
                'users' => UserRepository::counts(),
                'venues' => VenueRepository::stats(),
                'pending_venues' => VenueRepository::pendingWithOwners(),
                'venue_performance' => BookingRepository::venuePerformance(),
                'recent_bookings' => BookingRepository::recentAll(10),
            ];
        });
    }

    public function venues(Request $request): JsonResponse
    {
        return $this->respond(static function () use ($request): array {
            ApiAuth::require($request, ['admin']);
            $status = trim((string) $request->query('status', ''));

            if (! in_array($status, ['', 'pending', 'approved', 'rejected'], true)) {
                throw new ApiException('VALIDATION_ERROR', 'Unknown venue status filter.', 422);
            }

            $venues = VenueRepository::allWithOwners($status);

            return ['venues' => $venues, 'count' => count($venues)];
        });
    }

    public function approval(Request $request, string $id): JsonResponse
    {
        return $this->respond(static function () use ($request, $id): array {
            ApiAuth::require($request, ['admin']);
            $venue = VenueRepository::findById((int) $id);

            if ($venue === null) {
                throw new ApiException('VENUE_NOT_FOUND', 'Venue not found.', 404);
            }

            $data = $request->all();
            $validator = Validator::make($data, [
                'status' => ['required', 'in:approved,rejected'],
                'rejection_reason' => ['nullable', 'max:500'],
            ]);

            if ($validator->fails()) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Choose approved or rejected.',
                    422,
                    $validator->errors()->toArray()
                );
            }

            if ($data['status'] === 'rejected' && trim((string) ($data['rejection_reason'] ?? '')) === '') {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Add a reason when rejecting a venue.',
                    422,
                    ['rejection_reason' => ['A rejection reason is required.']]
                );
            }

            VenueRepository::setApproval(
                (int) $id,
                (string) $data['status'],
                $data['rejection_reason'] ?? null
            );

            return ['venue' => VenueRepository::findById((int) $id)];
        }, 200, 'Venue application updated.');
    }

    public function users(Request $request): JsonResponse
    {
        return $this->respond(static function () use ($request): array {
            ApiAuth::require($request, ['admin']);

            return ['users' => UserRepository::all(), 'count' => (int) UserRepository::counts()['total']];
        });
    }

    public function updateUserStatus(Request $request, string $id): JsonResponse
    {
        return $this->respond(static function () use ($request, $id): array {
            $admin = ApiAuth::require($request, ['admin']);
            $userId = (int) $id;
            $status = (string) $request->input('status', '');

            if (! in_array($status, ['active', 'suspended'], true)) {
                throw new ApiException('VALIDATION_ERROR', 'Status must be active or suspended.', 422);
            }

            if ($userId === (int) $admin['id']) {
                throw new ApiException('INVALID_ACTION', 'You cannot change your own account status.', 409);
            }

            $user = UserRepository::findById($userId);

            if ($user === null) {
                throw new ApiException('USER_NOT_FOUND', 'User not found.', 404);
            }

            if ($user['role'] === 'admin') {
                throw new ApiException('INVALID_ACTION', 'Administrator accounts cannot be suspended here.', 409);
            }

            UserRepository::updateStatus($userId, $status);

            return ['user' => UserRepository::findById($userId)];
        }, 200, 'User status updated.');
    }

    public function settings(Request $request): JsonResponse
    {
        return $this->respond(static function () use ($request): array {
            ApiAuth::require($request, ['admin']);

            return [
                'settings' => SettingRepository::all(),
                'commission_rate' => SettingRepository::commissionRate(),
                'default_commission_rate' => (float) config('commission.default_rate', 10),
            ];
        });
    }

    public function updateCommission(Request $request): JsonResponse
    {
        return $this->respond(static function () use ($request): array {
            ApiAuth::require($request, ['admin']);
            $data = $request->all();
            $validator = Validator::make($data, [
                'commission_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            ]);

            if ($validator->fails()) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Enter a commission rate between 0 and 50 percent.',
                    422,
                    $validator->errors()->toArray()
                );
            }

            $rate = round((float) $data['commission_rate'], 2);
            SettingRepository::set('platform_commission_rate', number_format($rate, 2, '.', ''));

            return [
                'commission_rate' => SettingRepository::commissionRate(),
                'note' => 'Venue-specific rates override this default. Historical bookings keep the rate stored at the time of payment.',
            ];
        }, 200, 'Commission rate updated.');
    }

    public function updateVenueCommission(Request $request, string $id): JsonResponse
    {
        return $this->respond(static function () use ($request, $id): array {
            ApiAuth::require($request, ['admin']);
            $venue = VenueRepository::findById((int) $id);

            if ($venue === null) {
                throw new ApiException('VENUE_NOT_FOUND', 'Venue not found.', 404);
            }

            $data = $request->all();
            $validator = Validator::make($data, [
                'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            ]);

            if ($validator->fails()) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Enter a venue commission rate between 0 and 50 percent, or leave it blank to use the platform default.',
                    422,
                    $validator->errors()->toArray()
                );
            }

            $raw = $data['commission_rate'] ?? null;
            $rate = ($raw === null || $raw === '') ? null : round((float) $raw, 2);

            VenueRepository::update((int) $id, ['commission_rate' => $rate]);
            $venue = VenueRepository::findById((int) $id);

            return [
                'venue' => $venue !== null ? VenueRepository::details($venue) : null,
                'commission_rate' => $rate,
                'default_rate' => SettingRepository::commissionRate(),
            ];
        }, 200, 'Venue commission rate updated.');
    }
}
