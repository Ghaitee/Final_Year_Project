<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Validator;
use App\Repositories\BookingRepository;
use App\Repositories\SettingRepository;
use App\Repositories\UserRepository;
use App\Repositories\VenueRepository;

final class AdminController extends ApiController
{
    public function dashboard(): never
    {
        $this->respond(static function (): array {
            Auth::requireApi(['admin']);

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

    public function venues(): never
    {
        $this->respond(static function (): array {
            Auth::requireApi(['admin']);
            $status = trim((string) Request::query('status', ''));

            if (!in_array($status, ['', 'pending', 'approved', 'rejected'], true)) {
                throw new ApiException('VALIDATION_ERROR', 'Unknown venue status filter.', 422);
            }

            $venues = VenueRepository::allWithOwners($status);

            return ['venues' => $venues, 'count' => count($venues)];
        });
    }

    public function approval(string $id): never
    {
        $this->respond(static function () use ($id): array {
            Auth::requireApi(['admin']);
            $venue = VenueRepository::findById((int) $id);

            if ($venue === null) {
                throw new ApiException('VENUE_NOT_FOUND', 'Venue not found.', 404);
            }

            $data = Request::body();
            $errors = Validator::validate($data, [
                'status' => 'required|in:approved,rejected',
                'rejection_reason' => 'max:500',
            ]);

            if ($errors !== []) {
                throw new ApiException('VALIDATION_ERROR', 'Choose approved or rejected.', 422, $errors);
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

    public function users(): never
    {
        $this->respond(static function (): array {
            Auth::requireApi(['admin']);

            return ['users' => UserRepository::all(), 'count' => (int) UserRepository::counts()['total']];
        });
    }

    public function updateUserStatus(string $id): never
    {
        $this->respond(static function () use ($id): array {
            $admin = Auth::requireApi(['admin']);
            $userId = (int) $id;
            $status = (string) Request::input('status', '');

            if (!in_array($status, ['active', 'suspended'], true)) {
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

    public function settings(): never
    {
        $this->respond(static function (): array {
            Auth::requireApi(['admin']);

            return [
                'settings' => SettingRepository::all(),
                'commission_rate' => SettingRepository::commissionRate(),
                'default_commission_rate' => (float) config('commission.default_rate', 10),
            ];
        });
    }

    public function updateCommission(): never
    {
        $this->respond(static function (): array {
            Auth::requireApi(['admin']);
            $data = Request::body();
            $errors = Validator::validate($data, [
                'commission_rate' => 'required|numeric|min:0|max:50',
            ]);

            if ($errors !== []) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Enter a commission rate between 0 and 50 percent.',
                    422,
                    $errors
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
}
