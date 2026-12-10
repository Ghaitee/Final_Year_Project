<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Repositories\UserRepository;
use App\Support\ApiAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

final class AuthController extends ApiController
{
    public function register(Request $request): JsonResponse
    {
        return $this->respond(function () use ($request): array {
            $data = $request->all();
            $validator = Validator::make($data, [
                'first_name' => ['required', 'string', 'max:80'],
                'last_name' => ['required', 'string', 'max:80'],
                'email' => ['required', 'email', 'max:190'],
                'phone' => ['nullable', 'max:30'],
                'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
                'role' => ['required', 'in:customer,owner'],
            ]);

            if ($validator->fails()) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Please correct the highlighted fields.',
                    422,
                    $validator->errors()->toArray()
                );
            }

            if (UserRepository::findByEmail((string) $data['email']) !== null) {
                throw new ApiException(
                    'EMAIL_TAKEN',
                    'An account with that email already exists.',
                    422,
                    ['email' => ['This email is already registered.']]
                );
            }

            $userId = UserRepository::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => (string) $data['password'],
                'role' => $data['role'],
                'status' => 'active',
            ]);

            $user = UserRepository::findById($userId);

            if ($user === null) {
                throw new ApiException('REGISTRATION_FAILED', 'The account could not be created.', 500);
            }

            Auth::loginUsingId($userId);
            $request->session()->regenerate();

            $token = ApiAuth::issueToken($userId);

            return [
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => 7 * 24 * 60 * 60,
                'home' => role_home($user['role']),
            ];
        }, 201, 'Account created successfully.');
    }

    public function login(Request $request): JsonResponse
    {
        return $this->respond(function () use ($request): array {
            $data = $request->all();
            $validator = Validator::make($data, [
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Enter your email and password.',
                    422,
                    $validator->errors()->toArray()
                );
            }

            $user = UserRepository::findByEmail((string) $data['email']);

            if ($user === null || ! Hash::check((string) $data['password'], (string) $user['password'])) {
                throw new ApiException('INVALID_CREDENTIALS', 'Email or password is incorrect.', 401);
            }

            if ($user['status'] === 'suspended') {
                throw new ApiException('ACCOUNT_SUSPENDED', 'This account has been suspended. Contact the platform administrator.', 403);
            }

            if ($user['status'] !== 'active') {
                throw new ApiException('ACCOUNT_INACTIVE', 'This account is not active yet.', 403);
            }

            unset($user['password']);

            Auth::loginUsingId((int) $user['id']);
            $request->session()->regenerate();

            $token = ApiAuth::issueToken((int) $user['id']);

            return [
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => 7 * 24 * 60 * 60,
                'home' => role_home($user['role']),
            ];
        }, 200, 'Welcome back.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->respond(static function () use ($request): array {
            $user = ApiAuth::require($request);

            return [
                'user' => $user,
                'home' => role_home($user['role']),
                'permissions' => [
                    'is_customer' => $user['role'] === 'customer',
                    'is_owner' => $user['role'] === 'owner',
                    'is_admin' => $user['role'] === 'admin',
                ],
            ];
        });
    }

    public function logout(Request $request): JsonResponse
    {
        return $this->respond(function () use ($request): array {
            ApiAuth::require($request);
            ApiAuth::revokeBearer($request);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return ['logged_out' => true];
        }, 200, 'You have been logged out.');
    }
}
